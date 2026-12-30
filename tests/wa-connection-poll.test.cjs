const test=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const root=path.resolve(__dirname,'..');
const pollContext={window:{},setTimeout,clearTimeout};
require('node:vm').runInNewContext(fs.readFileSync(path.join(root,'public/khalifa/wa-connection-poll.js'),'utf8'),pollContext);
const {create,interval}=pollContext.window.KhalifaWaPoll;
const drain=async()=>{for(let i=0;i<8;i++)await Promise.resolve();};
function clock(){
    let timer,sequence=0;
    return {
        setTimer:(fn,ms)=>{
            assert.equal(timer,undefined,'one timer only');
            timer={fn,ms,id:++sequence};return timer.id;
        },
        clearTimer:id=>{if(timer?.id===id)timer=undefined;},
        delay:()=>timer?.ms,
        fire:async()=>{assert.ok(timer);const {fn}=timer;timer=undefined;fn();await drain();}
    };
}
test('ready polls every 20 seconds, QR and logout stay responsive, failures back off',async()=>{
    const c=clock(); let calls=0;
    const states=['Ready','Ready','Ready','Ready','ScanQR','Disconnecting','ProfileBusy','Offline','Ready'];
    const p=create({...c,run:async()=>{calls++;return states.shift();}});
    await p.refresh();assert.equal(c.delay(),20000);
    for(let i=0;i<3;i++){await c.fire();assert.equal(c.delay(),20000);}
    assert.equal(calls,4,'initial + three reads in 60s');
    await c.fire();assert.equal(c.delay(),4000);
    await c.fire();assert.equal(c.delay(),4000);
    await c.fire();assert.equal(c.delay(),15000);
    await c.fire();assert.equal(c.delay(),15000);
    await c.fire();assert.equal(c.delay(),20000);
    p.stop();assert.equal(c.delay(),undefined);
    assert.equal(interval('AuthTimeout'),15000);
});
test('hidden tabs suspend polling, focus/manual checks refresh without duplicate timers',async()=>{
    const c=clock(); let shown=true,calls=0;
    const p=create({...c,visible:()=>shown,run:async()=>{calls++;return 'Ready';}});
    await p.refresh();
    shown=false;p.visibilityChanged();assert.equal(c.delay(),undefined);
    await p.refresh();assert.equal(calls,1);
    shown=true;p.visibilityChanged();await drain();assert.equal(calls,2);
    await p.refresh();assert.equal(calls,3);assert.equal(c.delay(),20000);
    p.stop();
});
test('logout pause suppresses polling and resume queues exactly one fresh check while an old read finishes',async()=>{
    const c=clock();let pending,calls=0;
    const p=create({...c,run:()=>{calls++;return calls===1?new Promise(r=>pending=r):Promise.resolve('ScanQR');}});
    const a=p.refresh();assert.equal(calls,1);
    await p.refresh();assert.equal(calls,1);
    p.pause();assert.equal(c.delay(),undefined);
    p.resume();p.resume();assert.equal(calls,1);
    pending('Ready');await a;await drain();assert.equal(calls,2);
    assert.equal(c.delay(),4000);
    p.stop();
});
test('dashboard uses one status endpoint, retains due date notice and POST logout checks',()=>{
    const blade=fs.readFileSync(path.join(root,'resources/views/whatsapp/index.blade.php'),'utf8');
    const controller=fs.readFileSync(path.join(root,'app/Http/Controllers/WhatsAppGatewayController.php'),'utf8');
    const node=fs.readFileSync(path.join(root,'app/Services/WhatsAppNodeClient.php'),'utf8');
    assert.match(blade,/route\('whatsapp\.connection'/);
    assert.doesNotMatch(blade,/route\('whatsapp\.due-date'\)|setInterval\(refresh|setInterval\(checkDate/);
    assert.match(blade,/dueDateNotice.hidden = data.due_date === String\(initialDueDate\)/);
    assert.match(blade,/revision\+\+; poll\.pause\(\)/);
    assert.match(blade,/poll\.resume\(\)/);
    assert.match(controller,/\$status\s*=\s*\$node->panelStatus\(\)/);
    assert.match(controller,/'due_date'\s*=>/);
    assert.match(node,/return \$this->call\('GET', '\/status', \[\], 2, 1\);/);
    assert.match(node,/return \$this->call\('POST', '\/send', \$payload, 90\);/);
});
test('panel integration: Ready, guarded logout, new QR, reconnected, due-date notice',async()=>{
    const vm=require('node:vm');
    const blade=fs.readFileSync(path.join(root,'resources/views/whatsapp/index.blade.php'),'utf8');
    let source=blade.split('<script>\n(function () {')[1].split('\n(function () {')[0];
    source='(function () {'+source;
    source=source.replace(/@json\(route\('whatsapp\.connection', \[\], false\)\)/g, '"/wa/status"')
      .replace(/@json\(\$globalDueDate\)/g,'"22"');
    class Element {
        constructor(){this.handlers={};this.hidden=true;this.disabled=false;this.value='';this.attrs={};this.textContent='';this.className='';}
        addEventListener(name,fn){this.handlers[name]=fn;}
        getAttribute(name){return this.attrs[name]??null;}
        removeAttribute(name){delete this.attrs[name];}
        set src(value){this.attrs.src=value;}
        get src(){return this.attrs.src;}
        focus(){}
        reset(){}
        showModal(){this.open=true;}
        close(){this.open=false;this.handlers.close?.();}
    }
    const elements=new Map();
    const get=id=>{if(!elements.has(id))elements.set(id,new Element());return elements.get(id);};
    const c=clock();
    let next=0, posts=0;
    const id='00000000-0000-4000-8000-000000000001';
    const data=[
        {state:'Ready',connection_id:id,can_disconnect:true,disconnect_supported:true,auto_send:true,due_date:'22'},
        {state:'ScanQR',qr:'data:image/png;base64,AAAA',auto_send:false,due_date:'23'},
        {state:'Ready',connection_id:id,can_disconnect:true,disconnect_supported:true,auto_send:false,due_date:'23'}
    ];
    const events={};
    const win={KhalifaWaPoll:{create:o=>create({...o,...c})},addEventListener:(name,fn)=>{events[name]=fn;}};
    const doc={hidden:false,getElementById:get,querySelector:()=>null,addEventListener:(name,fn)=>{events[name]=fn;}};
    get('waDisconnectForm').action='/wa/disconnect';
    const ctx={window:win,document:doc,AbortController,FormData:class{},setTimeout:()=>1,clearTimeout:()=>{},
        fetch:async(url,opts)=>{
            if(opts.method==='POST'){
                posts++;return {ok:true,json:async()=>({ok:true,auto_send:false,message:'Diterima'})};
            }
            assert.equal(url,'/wa/status');
            const v=data[Math.min(next++,data.length-1)];
            return {ok:true,json:async()=>({...v,gateway_online:true,worker_online:true,test_mode:true,test_policy:'dashboard-v1'})};
        }
    };
    vm.runInNewContext(source,ctx);
    await drain();
    assert.equal(get('waConnectionBadge').textContent,'Terhubung');
    assert.equal(get('waDisconnectButton').disabled,false);
    get('waDisconnectButton').handlers.click();
    assert.equal(get('waDisconnectDialog').open,true);
    assert.equal(get('waDisconnectId').value,id);
    await get('waDisconnectForm').handlers.submit({preventDefault(){}});
    await drain();
    assert.equal(posts,1);
    assert.equal(get('waQrContainer').hidden,false);
    assert.equal(get('waQrImage').src,'data:image/png;base64,AAAA');
    assert.equal(get('dueDateNotice').hidden,false);
    assert.equal(c.delay(),4000);
    await c.fire();
    assert.equal(get('waQrContainer').hidden,true);
    assert.equal(get('waConnectionBadge').textContent,'Terhubung');
    assert.equal(get('waAutoSendBadge').textContent,'Nonaktif');
    assert.equal(c.delay(),20000);
    events.pagehide();
    assert.equal(c.delay(),undefined);
});
