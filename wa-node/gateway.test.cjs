// Offline integration test. The fake client and simulated clock never contact WhatsApp.
const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const os=require('node:os');
const path=require('node:path');
const net=require('node:net');
const {spawn}=require('node:child_process');
const {randomUUID,randomBytes,createHash,createHmac}=require('node:crypto');

async function port(){
 const s=net.createServer();
 await new Promise((resolve,reject)=>s.once('error',reject).listen(0,'127.0.0.1',resolve));
 const p=s.address().port;
 await new Promise(resolve=>s.close(resolve));
 return p;
}

test('timeout retires locked profile; QR, restore pause, permitted send, retry, guarded logout and receipts preserved',async()=>{
 const root=fs.mkdtempSync(path.join(os.tmpdir(),'wa-dashboard-'));
 let child;
 try {
  for(const file of ['server.cjs','ledger.cjs'])fs.copyFileSync(path.join(__dirname,file),path.join(root,file));
  const clock=path.join(root,'clock.txt'), log=path.join(root,'sent.txt');
  fs.writeFileSync(clock,'0');
  const modules=path.join(root,'node_modules');
  const fake={
   'dotenv':"exports.config=()=>({});",
   'qrcode':"exports.toDataURL=async()=> 'data:image/png;base64,AAAA';",
   'whatsapp-web.js':`const {EventEmitter}=require('events');
      const fs=require('fs');const realNow=Date.now;
      const realTimer=setTimeout;global.setTimeout=(fn,ms,...args)=>realTimer(fn,ms>=10000?100:ms===1000?30:ms,...args);
      const profile=process.env.FAKE_PROFILE;
      let starts=0;
      Date.now=()=>realNow()+Number(fs.readFileSync(process.env.FAKE_CLOCK,'utf8'));
      class Client extends EventEmitter {
       constructor(options){super();if(options.authTimeoutMs!==120000)throw Error('Expected extended auth timeout');}
       async initialize(){
        if(fs.existsSync(profile))throw Error('The browser is already running for this profile. Use a different userDataDir');
        fs.writeFileSync(profile,'locked');
        // Model Puppeteer 26: no isConnected() method.
        this.pupBrowser={connected:true,async close(){this.connected=false;fs.rmSync(profile,{force:true});}};
        if(++starts===1){await new Promise(r=>setTimeout(r,150));throw Object.assign(Error('Waiting failed: 120000ms exceeded'),{name:'TimeoutError'});}
        this.info={wid:{user:'628000000000'}};this.emit('qr','fake-qr');
        await new Promise(r=>setTimeout(r,250));
        if(!fs.existsSync(process.env.FAKE_LOGOUT))this.emit('ready');
       }
       async logout(){
        await new Promise(r=>setTimeout(r,60));
        await this.pupBrowser.close();
        if(this.pupBrowser.isConnected())throw Error('Expected disconnected browser');
        fs.writeFileSync(process.env.FAKE_LOGOUT,'unlinked');this.emit('disconnected','LOGOUT');
       }
       async getNumberId(phone){return {_serialized:phone+'@c.us'}}
       async sendMessage(to,media,opt){
        if(media==='slow-send'){await new Promise(r=>setTimeout(r,350));setTimeout(()=>this.emit('disconnected'),30);}
        const kind=typeof media==='string'?'text':'pdf';
        if(kind==='pdf' && (opt.sendMediaAsDocument!==true || media.mimetype!=='application/pdf' || !opt.caption))throw Error('Expected PDF caption');
        fs.appendFileSync(process.env.FAKE_LOG,to+' '+kind+'\\n');
        return {id:{_serialized:'fake-'+to+'-'+kind}};
       }
       async destroy(){if(this.pupBrowser?.isConnected?.())await this.pupBrowser.close();}
      }
      class LocalAuth{constructor(){}}
      class MessageMedia{constructor(mimetype,data,filename){Object.assign(this,{mimetype,data,filename})}}
      module.exports={Client,LocalAuth,MessageMedia};`,
  };
  for(const [n,code] of Object.entries(fake)){
   fs.mkdirSync(path.join(modules,n),{recursive:true});
   fs.writeFileSync(path.join(modules,n,'index.js'),code);
  }
  const p=await port(), token=randomBytes(32).toString('hex');
  const recipients=['6281234567890','6281234567891','6281234567892'];
  child=spawn(process.execPath,[path.join(root,'server.cjs')],{
   env:{...process.env,WA_GATEWAY_TOKEN:token,WA_GATEWAY_PORT:String(p),WA_TEST_MODE:'true',
        WA_GATEWAY_BIND:'127.0.0.1',WA_GATEWAY_DATA_DIR:path.join(root,'.wa-local'),
        WA_TEST_PHONE:recipients[0],FAKE_CLOCK:clock,FAKE_LOG:log,FAKE_LOGOUT:path.join(root,'logout.txt'),FAKE_PROFILE:path.join(root,'profile.lock')},stdio:['ignore','pipe','pipe']
  });
  const base='http://127.0.0.1:'+p;
  const headers={authorization:'Bearer '+token,'content-type':'application/json'};
  let status, sawQr=false, sawTimeout=false;
  for(let i=0;i<50;i++){
   await new Promise(r=>setTimeout(r,50));
   try{const r=await fetch(base+'/status',{headers});status=await r.json();if(status.state==='AuthTimeout')sawTimeout=true;if(status.state==='ScanQR'&&status.qr?.startsWith('data:image/png;base64,'))sawQr=true;if(status.state==='Ready')break;}catch{}
  }
  assert.equal(status.state,'Ready');
  assert.equal(sawQr,true);
  assert.equal(sawTimeout,true);
  assert.equal(status.qr,null);
  assert.equal(status.testPolicy,'dashboard-v1');
  assert.equal(status.testPhone,undefined);
  assert.equal(status.disconnectSupported,true);
  assert.equal(status.canDisconnect,true);
  assert.equal(typeof status.connectionId,'string');
  const firstConnection=status.connectionId;
  const logout=(connectionId,auth=headers)=>fetch(base+'/disconnect',{method:'POST',headers:auth,body:JSON.stringify({connectionId})});
  assert.equal((await logout(firstConnection,{'content-type':'application/json'})).status,401);
  assert.equal((await logout(randomUUID())).status,409);
  assert.equal((await fetch(base+'/status')).status,401);
  const sha=v=>createHash('sha256').update(v,'utf8').digest('hex');
  function grant(body, expires=Math.floor(Date.now()/1000)+120+Number(fs.readFileSync(clock,'utf8'))/1000){
   expires=Math.floor(expires);
   const input=['dashboard-v1',body.key,body.phone,String(expires),sha(body.text),sha(body.pdf||''),body.filename||''].join('\n');
   return {...body,testGrant:{expires,signature:createHmac('sha256',token).update(input,'utf8').digest('hex')}};
  }
  async function send(payload){return fetch(base+'/send',{method:'POST',headers,body:JSON.stringify(payload)});}
  const a={key:randomUUID(),phone:recipients[0],text:'Invoice pembayaran lunas',pdf:Buffer.from('%PDF-1.4\n%%EOF').toString('base64'),filename:'INV-00001.pdf'};
  const b={key:randomUUID(),phone:recipients[1],text:'Reminder jatuh tempo'};
  const c={...a,key:randomUUID(),phone:recipients[2],filename:'INV-00002.pdf'};
  assert.equal((await send(a)).status,403); // even old terminal phone must get dashboard approval
  assert.equal((await send({...grant(a),phone:'6289876543210'})).status,403);
  assert.equal((await send({...grant(a),text:'tampered'})).status,403);
  assert.equal((await send({...grant(a),pdf:Buffer.from('%PDF-1.5\n%%EOF').toString('base64')})).status,403);
  assert.equal((await send(grant(a,Math.floor(Date.now()/1000)-1))).status,403);
  const lease=randomBytes(32).toString('hex'), other=randomBytes(32).toString('hex');
  const hold=(route,key,auth=headers)=>fetch(base+route,{method:'POST',headers:auth,body:JSON.stringify({lease:key})});
  assert.equal((await hold('/quiesce',lease,{'content-type':'application/json'})).status,401);
  assert.equal((await (await hold('/quiesce',lease)).json()).state,'paused');
  assert.equal((await (await fetch(base+'/status',{headers})).json()).busy,true);
  assert.equal((await logout(firstConnection)).status,409);
  assert.equal((await (await send(grant(a))).json()).state,'waiting');
  assert.equal((await hold('/resume',other)).status,409);
  assert.equal((await (await hold('/resume',lease)).json()).state,'resumed');
  const result=await (await send(grant(a))).json();
  assert.equal(result.state,'sent');
  assert.equal(result.messageId,'fake-'+a.phone+'@c.us-pdf');
  assert.equal((await (await send(grant(a))).json()).messageId,result.messageId);
  assert.equal((await (await send(grant(b))).json()).state,'waiting'); // unchanged 20s gate
  fs.writeFileSync(clock,'21000');
  assert.equal((await (await send(grant(b))).json()).state,'sent');
  fs.writeFileSync(clock,'42000');
  assert.equal((await (await send(grant(c))).json()).state,'sent');
  assert.equal((await send({key:randomUUID(),phone:'6281234567893',text:'Unapproved'})).status,403);
  assert.equal((await (await fetch(base+'/receipt/'+a.key,{headers})).json()).state,'sent');
  assert.deepEqual(fs.readFileSync(log,'utf8').trim().split('\n'),[
   a.phone+'@c.us pdf',b.phone+'@c.us text',c.phone+'@c.us pdf'
  ]);
  fs.writeFileSync(clock,'63000');
  const outstanding=send(grant({key:randomUUID(),phone:a.phone,text:'slow-send'}));
  for(let i=0;i<30;i++){
   if((await (await fetch(base+'/status',{headers})).json()).busy)break;
   await new Promise(r=>setTimeout(r,15));
  }
  assert.equal((await hold('/quiesce',lease)).status,409); // never interrupt an in-flight send
  assert.equal((await logout(firstConnection)).status,409);
  assert.equal((await (await outstanding).json()).state,'sent');
  let disconnected=false,reconnected=false;
  for(let i=0;i<80;i++){
   const next=await (await fetch(base+'/status',{headers})).json();
   if(next.state==='Disconnected'||next.state==='ScanQR'||next.state==='Starting')disconnected=true;
   if(disconnected&&next.state==='Ready'){reconnected=true;break;}
   await new Promise(r=>setTimeout(r,25));
  }
  assert.equal(reconnected,true);
  const latest=await (await fetch(base+'/status',{headers})).json();
  assert.notEqual(latest.connectionId,firstConnection);
  assert.equal((await logout(firstConnection)).status,409);
  const answer=await logout(latest.connectionId);
  assert.equal(answer.status,202);
  assert.equal((await answer.json()).state,'disconnecting');
  let loggedOut=false;
  for(let i=0;i<80;i++){
   const next=await (await fetch(base+'/status',{headers})).json();
   if(next.state==='ScanQR' && next.qr){loggedOut=true;assert.equal(next.canDisconnect,false);assert.equal(next.connectionId,null);break;}
   await new Promise(r=>setTimeout(r,25));
  }
  assert.equal(loggedOut,true);
  assert.equal(fs.readFileSync(path.join(root,'logout.txt'),'utf8'),'unlinked');
  // Repeated requests cannot logout a different account; receipt history survives.
  assert.equal((await logout(latest.connectionId)).status,409);
  fs.writeFileSync(clock,'84000');
  assert.equal((await (await send(grant({key:randomUUID(),phone:a.phone,text:'after logout'}))).json()).state,'waiting');
  assert.equal((await (await fetch(base+'/receipt/'+a.key,{headers})).json()).state,'sent');
 }finally{
  if(child&&child.exitCode===null){child.kill('SIGTERM');await new Promise(resolve=>child.once('exit',resolve));}
  fs.rmSync(root,{recursive:true,force:true});
 }
});
