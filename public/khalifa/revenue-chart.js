/* Native canvas: real data, no CDN dependency, zero months preserved. */
(() => {
 const canvas = document.getElementById('knRevenueChart'), wrap = document.getElementById('knChartWrap');
 if (!canvas || !wrap || !Array.isArray(window.knRevenueData)) return;
 const values=window.knRevenueData, months=window.knRevenueMonths;
 const ctx=canvas.getContext('2d'), hover=document.getElementById('knChartHover');
 if(!ctx) return;
 const rupiah=n=>'Rp '+Number(n).toLocaleString('id-ID');
 let points=[], selected=-1;
 function draw(){
   const size=wrap.getBoundingClientRect(); if(size.width<5||size.height<5)return;
   const w=size.width,h=size.height,dpr=Math.min(window.devicePixelRatio||1,2);
   canvas.width=Math.round(w*dpr);canvas.height=Math.round(h*dpr);ctx.setTransform(dpr,0,0,dpr,0,0);
   const l=w<390?39:53,r=11,t=12,b=h-26,span=Math.max(1,w-l-r);
   const max=Math.max(0,...values.filter(v=>v!==null)), power=10**Math.floor(Math.log10(max||10000));
   const top=Math.ceil((max||10000)/power/4)*power*4;
   const compact=n=>n>=1e9?(n/1e9).toLocaleString('id-ID')+' M':n>=1e6?(n/1e6).toLocaleString('id-ID')+' jt':n>=1e3?(n/1e3).toLocaleString('id-ID')+' rb':String(n);
   ctx.font='10px Inter, Segoe UI, sans-serif';ctx.textAlign='right';ctx.textBaseline='middle';
   for(let i=0;i<=4;i++){const y=b-(b-t)*i/4;ctx.strokeStyle='rgba(224,235,255,.20)';ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(l,y);ctx.lineTo(w-r,y);ctx.stroke();ctx.fillStyle='#d1dcff';ctx.fillText(compact(top*i/4),l-6,y);}
   points=values.map((v,i)=>v===null?null:{x:l+span*i/11,y:b-(b-t)*v/top,i});
   ctx.textAlign='center';ctx.textBaseline='top';ctx.fillStyle='#d1dcff';
   months.forEach((m,i)=>{if(w>460||i%2===0||i===11)ctx.fillText(m,l+span*i/11,b+9);});
   const segments=[];let part=[];points.forEach(p=>{if(p)part.push(p);else if(part.length){segments.push(part);part=[];}});if(part.length)segments.push(part);
   function path(p){ctx.moveTo(p[0].x,p[0].y);for(let i=1;i<p.length;i++){const a=p[i-1],z=p[i],mid=(a.x+z.x)/2;ctx.bezierCurveTo(mid,a.y,mid,z.y,z.x,z.y);}}
   for(const p of segments){
     if(p.length>1){const grad=ctx.createLinearGradient(0,t,0,b);grad.addColorStop(0,'rgba(98,224,251,.35)');grad.addColorStop(1,'rgba(98,224,251,0)');ctx.beginPath();path(p);ctx.lineTo(p[p.length-1].x,b);ctx.lineTo(p[0].x,b);ctx.closePath();ctx.fillStyle=grad;ctx.fill();ctx.beginPath();path(p);ctx.lineWidth=2.8;ctx.strokeStyle='#7ee0f6';ctx.stroke();}
     p.forEach(v=>{ctx.beginPath();ctx.arc(v.x,v.y,v.i===selected?5:2.8,0,Math.PI*2);ctx.fillStyle=v.i===selected?'#ffacb1':'#bcf4ff';ctx.fill();});
   }
   if(points[selected]){const p=points[selected];ctx.strokeStyle='#ffffff60';ctx.setLineDash([4,4]);ctx.beginPath();ctx.moveTo(p.x,t);ctx.lineTo(p.x,b);ctx.stroke();ctx.setLineDash([]);ctx.beginPath();ctx.arc(p.x,p.y,5,0,Math.PI*2);ctx.fillStyle='#ffacb1';ctx.fill();ctx.strokeStyle='#fff';ctx.lineWidth=1.5;ctx.stroke();}
 }
 function move(e){if(!points.length)return;const x=e.clientX-canvas.getBoundingClientRect().left;const valid=points.filter(Boolean);if(!valid.length)return;const p=valid.reduce((a,b)=>Math.abs(a.x-x)<Math.abs(b.x-x)?a:b);selected=p.i;hover.textContent=months[p.i]+': '+rupiah(values[p.i]);draw();}
 canvas.addEventListener('pointermove',move);canvas.addEventListener('pointerleave',()=>{selected=-1;hover.textContent='';draw();});
 if('ResizeObserver' in window)new ResizeObserver(draw).observe(wrap);else window.addEventListener('resize',draw);draw();
 const privacy=document.getElementById('knPrivacy'), amount=document.getElementById('knRevenue'), details=document.getElementById('knChartDetails'), hidden=document.getElementById('knChartHidden');
 privacy?.addEventListener('click',()=>{const hide=privacy.getAttribute('aria-pressed')!=='true';privacy.setAttribute('aria-pressed',String(hide));privacy.setAttribute('aria-label',hide?'Tampilkan nominal pemasukan':'Sembunyikan nominal pemasukan');amount.textContent=hide?'••••••':amount.dataset.value;document.querySelectorAll('.kn-finance-private').forEach(el=>el.hidden=hide);details.hidden=hide;hover.hidden=hide;hidden.hidden=!hide;if(!hide)draw();});
})();
