/* One adaptive read-only polling loop for the WA connection panel.
   No cached credentials, no retry of actions, no overlap. */
(function(root,factory){
    'use strict';
    const api=factory();
    if(typeof module==='object' && module.exports)module.exports=api;
    else root.KhalifaWaPoll=api;
})(typeof window==='object'?window:globalThis,function(){
    'use strict';
    const fastStates=new Set(['Starting','ScanQR','Connecting','Disconnecting','LogoutSlow','BrowserClosing']);
    function interval(state){
        if(state==='Ready')return 20000;
        if(fastStates.has(state))return 4000;
        return 15000;
    }
    function create({run,visible=()=>true,setTimer=setTimeout,clearTimer=clearTimeout}){
        let state='Starting',timer=null,running=false,paused=false,stopped=false,rerun=false;
        function clear(){
            if(timer!==null){clearTimer(timer);timer=null;}
        }
        function schedule(){
            clear();
            if(!paused&&!stopped&&!running&&visible())timer=setTimer(()=>{
                timer=null;
                void refresh();
            },interval(state));
        }
        async function refresh(){
            clear();
            if(stopped||paused||!visible()||running)return;
            running=true;
            try {
                const next=await run();
                if(typeof next==='string'&&next)state=next;
            }catch{
                state='Offline';
            }finally{
                running=false;
                if(rerun&&!paused&&!stopped&&visible()){
                    rerun=false;
                    void refresh();
                }else{
                    rerun=false;
                    schedule();
                }
            }
        }
        function pause(){
            paused=true;rerun=false;clear();
        }
        function resume(){
            if(stopped)return;
            paused=false;
            if(!visible())return;
            if(running)rerun=true;
            else void refresh();
        }
        function visibilityChanged(){
            if(!visible()){clear();return;}
            void refresh();
        }
        function stop(){
            stopped=true;rerun=false;clear();
        }
        return {refresh,pause,resume,visibilityChanged,stop};
    }
    return {create,interval};
});
