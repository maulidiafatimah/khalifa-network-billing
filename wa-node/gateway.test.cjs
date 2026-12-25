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

test('dashboard testing grants allow three selected recipients; missing, changed and expired grants are blocked; pacing and PDF dedupe preserved',async()=>{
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
      Date.now=()=>realNow()+Number(fs.readFileSync(process.env.FAKE_CLOCK,'utf8'));
      class Client extends EventEmitter {
       async initialize(){this.info={wid:{user:'628000000000'}};this.emit('ready');}
       async getNumberId(phone){return {_serialized:phone+'@c.us'}}
       async sendMessage(to,media,opt){
        const kind=typeof media==='string'?'text':'pdf';
        if(kind==='pdf' && (opt.sendMediaAsDocument!==true || media.mimetype!=='application/pdf' || !opt.caption))throw Error('Expected PDF caption');
        fs.appendFileSync(process.env.FAKE_LOG,to+' '+kind+'\\n');
        return {id:{_serialized:'fake-'+to+'-'+kind}};
       }
       async destroy(){}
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
        WA_TEST_PHONE:recipients[0],FAKE_CLOCK:clock,FAKE_LOG:log},stdio:['ignore','pipe','pipe']
  });
  const base='http://127.0.0.1:'+p;
  const headers={authorization:'Bearer '+token,'content-type':'application/json'};
  let status;
  for(let i=0;i<50;i++){
   await new Promise(r=>setTimeout(r,50));
   try{const r=await fetch(base+'/status',{headers});status=await r.json();if(status.state==='Ready')break;}catch{}
  }
  assert.equal(status.state,'Ready');
  assert.equal(status.testPolicy,'dashboard-v1');
  assert.equal(status.testPhone,undefined);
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
 }finally{
  if(child&&child.exitCode===null){child.kill('SIGTERM');await new Promise(resolve=>child.once('exit',resolve));}
  fs.rmSync(root,{recursive:true,force:true});
 }
});
