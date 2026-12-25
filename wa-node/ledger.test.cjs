const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const os=require('node:os');
const path=require('node:path');
const {randomUUID}=require('node:crypto');
const {Ledger}=require('./ledger.cjs');
test('uncertain attempt is not automatically repeated, even after restart',()=>{
 const dir=fs.mkdtempSync(path.join(os.tmpdir(),'wa-ledger-'));
 try{
  const key=randomUUID(),l=new Ledger(dir);
  assert.equal(l.get(key),null);
  assert.equal(l.begin(key).new,true);
  const restart=new Ledger(dir);
  assert.equal(restart.begin(key).new,false);
  assert.equal(restart.get(key).state,'uncertain');
  restart.sent(key,'test-message-id');
  assert.equal(new Ledger(dir).begin(key).record.messageId,'test-message-id');
  assert.throws(()=>l.get('../unsafe'));
 }finally{fs.rmSync(dir,{recursive:true,force:true});}
});
