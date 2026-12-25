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
const privateDir = path.join(__dirname,'.wa-local');
fs.mkdirSync(privateDir,{recursive:true,mode:0o700});
const ledger = new Ledger(path.join(privateDir,'receipts'));
let state='Starting', qr=null, qrVersion=0, sender=null, busy=false, lastSend=0;
const client = new Client({
    authStrategy:new LocalAuth({dataPath:path.join(privateDir,'session')}),
    puppeteer:{headless:true}
});
client.on('qr', async value => {
    const version = ++qrVersion;
    state='ScanQR'; qr=null; sender=null;
    try {
        const data=await QRCode.toDataURL(value,{width:280,margin:2});
        if(state==='ScanQR' && version===qrVersion) qr=data;
    } catch { /* next QR event */ }
});
client.on('authenticated', () => { state='Connecting'; qr=null; });
client.on('ready', () => {
    state='Ready'; qr=null;
    sender=client.info?.wid?.user || null;
    console.log('WhatsApp siap (Ready).');
});
client.on('auth_failure', () => { state='AuthFailed'; qr=null; sender=null; console.log('Autentikasi gagal. Restart gateway dan cek perangkat tertaut.'); });
client.on('disconnected', () => { state='Disconnected'; qr=null; sender=null; console.log('WhatsApp terputus. Restart gateway jika tidak tersambung kembali.'); });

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
    if(state!=='Ready' || busy || Date.now()-lastSend<20000) return respond(res,409,{state:'waiting',reason:'Gateway belum siap / sedang memproses.'});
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
        if(state!=='Ready') return respond(res,409,{state:'waiting',reason:'WhatsApp terputus.'});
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
        if(req.method==='GET' && req.url==='/status') return respond(res,200,{state,qr,sender,testMode,testPolicy:testMode?'dashboard-v1':'production',busy});
        if(req.method==='GET' && req.url.startsWith('/receipt/')){
            const key=req.url.slice('/receipt/'.length);
            if(!validKey(key)) return respond(res,400,{state:'rejected'});
            return respond(res,200,ledger.get(key)||{state:'missing'});
        }
        if(req.method==='POST' && req.url==='/send') return await send(req,res);
        return respond(res,404,{state:'rejected'});
    } catch { if(!res.headersSent) respond(res,500,{state:'uncertain',reason:'Kesalahan gateway. Cek status chat.'}); }
});
server.on('error',()=>{ console.error('Port gateway tidak dapat dibuka. Cek apakah gateway lain sudah berjalan.'); process.exit(1); });
server.listen(port,'127.0.0.1',()=>{
    console.log('Gateway lokal aktif: http://127.0.0.1:'+port);
    if(testMode) console.log('Mode testing aktif. Penerima otomatis ditentukan melalui izin testing di dashboard Admin.');
    client.initialize().catch(()=>{state='AuthFailed';qr=null;console.error('Inisialisasi WA gagal. Cek Chromium, internet, lalu restart.');});
});
async function stop(){ server.close(); try{await client.destroy();}catch{} process.exit(0); }
process.on('SIGINT',stop);process.on('SIGTERM',stop);
