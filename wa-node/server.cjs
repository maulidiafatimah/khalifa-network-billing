'use strict';
const path = require('node:path');
const fs = require('node:fs');
const http = require('node:http');
const crypto = require('node:crypto');
require('dotenv').config({path:path.resolve(__dirname,'..','.env')});
const {Client,LocalAuth,MessageMedia} = require('whatsapp-web.js');
const QRCode = require('qrcode');
const {Ledger,validKey} = require('./ledger.cjs');

const secret = String(process.env.WA_GATEWAY_TOKEN || '');
const port = Number(process.env.WA_GATEWAY_PORT || 3210);
const testMode = !/^false$/i.test(String(process.env.WA_TEST_MODE || 'true'));
if (!/^[a-f0-9]{64}$/i.test(secret)) {
    console.error('WA_GATEWAY_TOKEN belum diatur. Jalankan SETUP-WA.ps1 di project Laravel.');
    process.exit(1);
}
if (!Number.isInteger(port) || port<1024 || port>65535) throw Error('Port gateway tidak valid.');
const bind = String(process.env.WA_GATEWAY_BIND || '127.0.0.1');
if (!['127.0.0.1','0.0.0.0'].includes(bind)) throw Error('Bind gateway tidak valid.');
const privateDir = process.env.WA_GATEWAY_DATA_DIR
    ? path.resolve(process.env.WA_GATEWAY_DATA_DIR) : path.join(__dirname,'.wa-local');
fs.mkdirSync(privateDir,{recursive:true,mode:0o700});
const ledger = new Ledger(path.join(privateDir,'receipts'));
let state='Starting', qr=null, qrVersion=0, sender=null, busy=false, lastSend=0;
let client, retryTimer, retries=0, stopping=false, pause=null, disconnecting=false, connectionId=null, retiring=false;
const delayMs=ms=>new Promise(resolve=>setTimeout(resolve,ms));
const closing=new WeakMap();
function isPaused() {
    if (pause && Date.now() >= pause.until) pause=null;
    return pause !== null;
}
// whatsapp-web.js 1.34.8 still calls isConnected(), which newer Puppeteer
// replaces with the connected getter. Adapt this instance, not node_modules.
function compatibleBrowser(instance) {
    const browser=instance?.pupBrowser;
    if(browser && typeof browser.isConnected!=='function' && typeof browser.connected==='boolean') {
        try {Object.defineProperty(browser,'isConnected',{configurable:true,value:()=>browser.connected});}catch{}
    }
    return browser;
}
function alive(child) {
    return !!child && child.exitCode===null && child.signalCode===null;
}
async function bounded(action,ms) {
    let timer;
    try {
        return await Promise.race([
            Promise.resolve().then(action).then(()=>true,()=>false),
            new Promise(resolve=>{timer=setTimeout(()=>resolve(false),ms);})
        ]);
    }finally{clearTimeout(timer);}
}
// A retry must retire the old browser before opening the same profile.
// Never remove local sessions, receipts, or lock files here.
async function closeOwnedBrowser(instance) {
    if(!instance)return true;
    if(closing.has(instance))return closing.get(instance);
    const task=(async()=>{
        const browser=compatibleBrowser(instance);
        let child;
        try{child=browser?.process?.();}catch{}
        await bounded(()=>instance.destroy(),10000);
        if(browser && (browser.connected!==false || alive(child))) {
            await bounded(()=>browser.close(),10000);
        }
        if(alive(child)) {
            // Only the ChildProcess handle owned by this Client, never a global
            // kill by executable name or a PID found on the machine.
            try{child.kill('SIGTERM');}catch{}
            for(let i=0;i<12 && alive(child);i++)await delayMs(250);
            if(alive(child)){
                try{child.kill('SIGKILL');}catch{}
                for(let i=0;i<12 && alive(child);i++)await delayMs(250);
            }
        }
        if(alive(child) || (browser && !child && browser.connected!==false))return false;
        // Give Windows a short time to release the Chromium profile lock.
        if(browser)await delayMs(1000);
        return true;
    })();
    closing.set(instance,task);
    try{return await task;}finally{if(closing.get(instance)===task)closing.delete(instance);}
}
function initFailure(error) {
    const message=String(error?.message||(typeof error==='string'?error:''));
    if(/browser is already running|userDataDir|profile.{0,20}(in use|lock)/i.test(message)) {
        console.warn('Profil browser WA masih terkunci. Hentikan gateway lain yang memakai profil ini.');
        return 'ProfileBusy';
    }
    if(error?.name==='TimeoutError'||/waiting failed|timed out|timeout/i.test(message)) {
        console.warn('WhatsApp belum siap sebelum batas tunggu. Gateway menutup browser lama sebelum mencoba lagi.');
        return 'AuthTimeout';
    }
    console.warn('Inisialisasi WhatsApp gagal. Gateway akan memeriksa ulang koneksi.');
    return 'AuthFailed';
}
function scheduleRetry(instance) {
    if (stopping || disconnecting || retiring || retryTimer || client!==instance) return;
    const delay=Math.min(60000,10000*Math.pow(2,Math.min(retries++,3)));
    retryTimer=setTimeout(async()=>{
        retryTimer=null;
        if(stopping || disconnecting || client!==instance || state==='Ready') return;
        if(busy || isPaused()){scheduleRetry(instance);return;}
        retiring=true;qr=null;sender=null;connectionId=null;
        let closed=false;
        try{closed=await closeOwnedBrowser(instance);}catch{}
        if(stopping||client!==instance)return;
        retiring=false;
        if(closed)startClient();
        else{
            state='BrowserClosing';
            console.warn('Browser lama belum berhenti. Gateway menunda pembukaan profil baru.');
            scheduleRetry(instance);
        }
    },delay);
}
function startClient() {
    clearTimeout(retryTimer);retryTimer=null;
    if(stopping)return;
    state='Starting';qr=null;sender=null;connectionId=null;
    const instance = new Client({
        authStrategy:new LocalAuth({dataPath:path.join(privateDir,'session')}),
        authTimeoutMs:120000,
        puppeteer:{headless:true}
    });
    client=instance;
    const current=()=>client===instance&&!stopping&&!disconnecting&&!retiring;
    instance.on('qr', async value => {
        if(!current()) return;
        compatibleBrowser(instance);
        clearTimeout(retryTimer);retryTimer=null;
        const version = ++qrVersion;
        state='ScanQR'; qr=null; sender=null;
        try {
            const data=await QRCode.toDataURL(value,{width:280,margin:2});
            if(current() && state==='ScanQR' && version===qrVersion) qr=data;
        } catch { /* next QR event */ }
    });
    instance.on('authenticated', () => { if(current()){compatibleBrowser(instance);clearTimeout(retryTimer);retryTimer=null;state='Connecting';qr=null;} });
    instance.on('ready', () => {
        if(!current()) return;
        compatibleBrowser(instance);
        clearTimeout(retryTimer);retryTimer=null;retries=0;
        state='Ready';qr=null;
        sender=instance.info?.wid?.user || null;
        connectionId=crypto.randomUUID();
        console.log('WhatsApp siap (Ready).');
    });
    function disconnected(next) {
        if(!current()) return;
        state=next;qr=null;sender=null;connectionId=null;
        console.log('Koneksi WA terputus. Gateway mencoba kembali tanpa logout paksa.');
        scheduleRetry(instance);
    }
    instance.on('auth_failure', () => disconnected('AuthFailed'));
    instance.on('disconnected', () => disconnected('Disconnected'));
    Promise.resolve().then(()=>instance.initialize()).catch(error=>{
        if(current())disconnected(initFailure(error));
    });
}

// Explicit operator logout is separate from automatic connection recovery.
// Never delete receipts or retry a logout implicitly.
async function finishDisconnect(instance) {
    let watchdog;
    try {
        watchdog=setTimeout(()=>{
            if(client===instance && disconnecting && !stopping) {
                state='LogoutSlow';
                console.warn('Logout WA belum selesai. Jangan mengulang atau mengirim pesan.');
            }
        },45000);
        compatibleBrowser(instance);
        await instance.logout();
        // Even after logout, wait for the old browser/profile to be released.
        const closed=await closeOwnedBrowser(instance);
        clearTimeout(watchdog);
        if(stopping || client!==instance)return;
        disconnecting=false;
        if(!closed){state='BrowserClosing';scheduleRetry(instance);return;}
        console.log('Perangkat WA dilepas atas permintaan admin. Menyiapkan QR baru.');
        startClient();
    } catch {
        clearTimeout(watchdog);
        if(stopping || client!==instance)return;
        disconnecting=false;
        state='LogoutFailed';qr=null;sender=null;connectionId=null;
        console.warn('Logout WA belum dapat dipastikan. Memeriksa kembali koneksi; auto-send tetap harus nonaktif.');
        scheduleRetry(instance);
    }
}
async function disconnect(req,res) {
    let body;
    try { body=await readJson(req); } catch { return respond(res,400,{state:'rejected'}); }
    if(typeof body?.connectionId!=='string' || body.connectionId!==connectionId
        || state!=='Ready' || busy || isPaused() || disconnecting || stopping) {
        return respond(res,409,{state:'waiting'});
    }
    const instance=client;
    disconnecting=true;state='Disconnecting';qr=null;sender=null;connectionId=null;
    clearTimeout(retryTimer);retryTimer=null;
    // Acknowledge acceptance, not a successful logout. Status polling reports
    // the result and guards against sending while the operation is in flight.
    respond(res,202,{state:'disconnecting'});
    void finishDisconnect(instance);
}

function respond(res, status, body) {
    res.writeHead(status, {'Content-Type':'application/json; charset=utf-8','Cache-Control':'no-store','X-Content-Type-Options':'nosniff'});
    res.end(JSON.stringify(body));
}
function authorized(req) {
    const a=Buffer.from(String(req.headers.authorization||''));
    const b=Buffer.from('Bearer '+secret);
    return a.length===b.length && crypto.timingSafeEqual(a,b);
}
async function readJson(req) {
    let chunks=[], length=0;
    for await (const c of req) {
        length+=c.length;
        if(length>8*1024*1024) { throw Error('Request too large'); }
        chunks.push(c);
    }
    return JSON.parse(Buffer.concat(chunks).toString('utf8'));
}
function validPhone(number) { return typeof number==='string' && /^628\d{7,11}$/.test(number); }
// Authorization comes from Laravel's current dashboard approval, not a
// mutable phone list in this process. Bind the grant to this exact request.
function allowRequest(p) {
    if (!testMode) return true;
    const grant = p.testGrant;
    const now = Math.floor(Date.now()/1000);
    if (!grant || !Number.isSafeInteger(grant.expires) || grant.expires < now
        || grant.expires > now+125 || typeof grant.signature !== 'string'
        || !/^[a-f0-9]{64}$/.test(grant.signature)) return false;
    const sha = value => crypto.createHash('sha256').update(value,'utf8').digest('hex');
    const input = ['dashboard-v1',p.key,p.phone,String(grant.expires),sha(p.text),
        sha(typeof p.pdf==='string'?p.pdf:''),typeof p.filename==='string'?p.filename:''].join('\n');
    const expected=crypto.createHmac('sha256',secret).update(input,'utf8').digest();
    return crypto.timingSafeEqual(expected,Buffer.from(grant.signature,'hex'));
}
async function send(req,res) {
    if(!String(req.headers['content-type']||'').startsWith('application/json')) return respond(res,415,{state:'rejected',reason:'JSON required'});
    let p;
    try { p=await readJson(req); }
    catch { return respond(res,400,{state:'rejected',reason:'Request invalid'}); }
    if(!p || !validKey(p.key) || !validPhone(p.phone) || typeof p.text!=='string' || p.text.length<1 || p.text.length>12000) {
        return respond(res,400,{state:'rejected',reason:'Data pesan tidak valid.'});
    }
    const previous=ledger.get(p.key);
    if(previous) return respond(res,200,previous);
    if(!allowRequest(p)) return respond(res,403,{state:'rejected',reason:'Izin testing dari dashboard tidak tersedia atau tidak valid.'});
    if(state!=='Ready' || busy || isPaused() || Date.now()-lastSend<20000) return respond(res,409,{state:'waiting',reason:'Gateway belum siap / sedang memproses.'});
    let media=null;
    if(p.pdf!==undefined && p.pdf!==null) {
        if(typeof p.pdf!=='string' || p.pdf.length>7000000 || !/^[a-zA-Z0-9+/]+={0,2}$/.test(p.pdf) || !/^INV-\d+\.pdf$/.test(String(p.filename||''))) {
            return respond(res,400,{state:'rejected',reason:'Dokumen invoice tidak valid.'});
        }
        const pdf=Buffer.from(p.pdf,'base64');
        if(pdf.length>5*1024*1024 || pdf.subarray(0,5).toString()!=='%PDF-') return respond(res,400,{state:'rejected',reason:'Dokumen bukan PDF atau terlalu besar.'});
        media=new MessageMedia('application/pdf',p.pdf,p.filename,pdf.length);
    }
    busy=true;
    try {
        let contact;
        try { contact=await client.getNumberId(p.phone); }
        catch { return respond(res,409,{state:'waiting',reason:'Pemeriksaan nomor belum berhasil.'}); }
        if(!contact?._serialized) return respond(res,422,{state:'rejected',reason:'Nomor WA tidak terdaftar.'});
        if(state!=='Ready' || isPaused()) return respond(res,409,{state:'waiting',reason:'WhatsApp terputus.'});
        if(!allowRequest(p)) return respond(res,409,{state:'waiting',reason:'Izin pengiriman kedaluwarsa. Worker akan memeriksa lagi.'});
        const attempt=ledger.begin(p.key);
        if(!attempt.new) return respond(res,200,attempt.record);
        lastSend=Date.now();
        try {
            const message=media
                ? await client.sendMessage(contact._serialized, media,{caption:p.text,sendMediaAsDocument:true,waitUntilMsgSent:true})
                : await client.sendMessage(contact._serialized,p.text,{waitUntilMsgSent:true});
            const id=message?.id?._serialized;
            if(!id) return respond(res,200,{state:'uncertain',reason:'WA tidak memberikan ID pesan. Cek chat.'});
            return respond(res,200,ledger.sent(p.key,id));
        } catch {
            return respond(res,200,{state:'uncertain',reason:'Pengiriman tidak dapat dipastikan. Cek chat sebelum mengirim lagi.'});
        }
    } finally { busy=false; }
}
const server=http.createServer(async(req,res)=>{
    if(!authorized(req)) return respond(res,401,{state:'rejected',reason:'Unauthorized'});
    try {
        if(req.method==='GET' && req.url==='/status') return respond(res,200,{state,qr,sender,testMode,testPolicy:testMode?'dashboard-v1':'production',busy:busy||isPaused()||disconnecting,disconnectSupported:true,connectionId,canDisconnect:state==='Ready'&&!busy&&!isPaused()&&!disconnecting&&!!connectionId});
        if(req.method==='GET' && req.url.startsWith('/receipt/')){
            const key=req.url.slice('/receipt/'.length);
            if(!validKey(key)) return respond(res,400,{state:'rejected'});
            return respond(res,200,ledger.get(key)||{state:'missing'});
        }
        if(req.method==='POST' && (req.url==='/quiesce' || req.url==='/resume')){
            let body;
            try{body=await readJson(req);}catch{return respond(res,400,{state:'rejected'});}
            const lease=body?.lease;
            if(typeof lease!=='string'||! /^[a-f0-9]{64}$/.test(lease))return respond(res,400,{state:'rejected'});
            if(req.url==='/quiesce'){
                if(busy || disconnecting || (isPaused() && pause.lease!==lease))return respond(res,409,{state:'waiting'});
                pause={lease,until:Date.now()+600000};
                return respond(res,200,{state:'paused'});
            }
            if(isPaused() && pause.lease!==lease)return respond(res,409,{state:'waiting'});
            pause=null;
            return respond(res,200,{state:'resumed'});
        }
        if(req.method==='POST' && req.url==='/disconnect') return await disconnect(req,res);
        if(req.method==='POST' && req.url==='/send') return await send(req,res);
        return respond(res,404,{state:'rejected'});
    } catch { if(!res.headersSent) respond(res,500,{state:'uncertain',reason:'Kesalahan gateway. Cek status chat.'}); }
});
server.on('error',()=>{ console.error('Port gateway tidak dapat dibuka. Cek apakah gateway lain sudah berjalan.'); process.exit(1); });
server.listen(port,bind,()=>{
    console.log('Gateway aktif pada '+bind+':'+port);
    if(testMode) console.log('Mode testing aktif. Penerima otomatis ditentukan melalui izin testing di dashboard Admin.');
    startClient();
});
async function stop(){
    if(stopping)return;
    stopping=true;clearTimeout(retryTimer);server.close();
    try{
        if(!await closeOwnedBrowser(client))console.warn('Browser WA belum sepenuhnya berhenti. Periksa proses profil ini sebelum restart.');
    }catch{}
    process.exit(0);
}
process.on('SIGINT',stop);process.on('SIGTERM',stop);
