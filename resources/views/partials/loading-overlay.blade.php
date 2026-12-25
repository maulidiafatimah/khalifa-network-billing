@once
@php
    $knLoadingMessage = \App\Support\PagePerformance::setting('loading_message') ?: 'Loading, sabar ya...';
@endphp
<style>
.kn-loading-overlay{position:fixed;inset:0;z-index:999999;display:none;align-items:center;justify-content:center;padding:20px;background:#f3f6fbf2;font-family:Inter,"Segoe UI",system-ui,sans-serif}
.kn-loading-overlay.is-visible{display:flex}
.kn-loading-overlay,.kn-loading-overlay *,.kn-loading-overlay *::before,.kn-loading-overlay *::after{box-sizing:border-box}
.kn-loader-content{width:min(100%,350px);max-height:calc(100vh - 40px);overflow:auto;text-align:center;padding:24px 22px 26px;background:#fff;border:1px solid #dfe5ef;border-radius:22px;box-shadow:0 16px 50px #152d7020}
.kn-loader-logo{width:min(100%,142px);height:auto;object-fit:contain;display:block;margin:0 auto 7px}
.kn-loading-message{color:#18233e;font-size:14px;font-weight:650;line-height:1.6;overflow-wrap:anywhere}
.kn-loading-track{width:110px;height:4px;margin:19px auto 0;overflow:hidden;background:#e8efff;border-radius:99px}
.kn-loading-track i{display:block;height:100%;width:38%;background:linear-gradient(90deg,#1247cf,#66d5ed);border-radius:99px;animation:kn-load-slide 1s ease-in-out infinite}
@keyframes kn-load-slide{0%{transform:translateX(-100%)}100%{transform:translateX(365%)}}
@media(prefers-reduced-motion:reduce){.kn-loading-track i{animation:none!important;width:100%}}
@media print{.kn-loading-overlay{display:none!important}}
.knl-scene{width:min(100%,310px);aspect-ratio:660/360;position:relative;container-type:inline-size;isolation:isolate;margin:0 auto 4px;overflow:hidden}
.knl-scene-glow{position:absolute;left:15%;right:15%;top:6%;bottom:4%;background:radial-gradient(ellipse,#e6f0ff 0,rgba(238,245,255,.2) 59%,transparent 75%);border-radius:50%;z-index:-1}



.knl-orbit{position:absolute;border:1px solid #d7e6fa;border-radius:50%;z-index:-1}
.knl-orbit-1{left:24%;top:3%;width:50%;height:90%;transform:rotate(-20deg)}
.knl-orbit-2{left:29%;top:8%;width:39%;height:78%;transform:rotate(35deg);border-style:dashed}
.knl-spark{position:absolute;width:1.2%;aspect-ratio:1;background:#72a6f7;border-radius:50%;animation:knl-sparkle 1.4s ease-in-out 3 alternate}
.knl-spark-1{left:27%;top:20%}.knl-spark-2{right:20%;top:26%;width:1.6%;background:#f0af3c;animation-delay:.15s}
.knl-spark-3{left:20%;bottom:26%;background:#b3cef9;animation-delay:.2s}.knl-spark-4{right:25%;bottom:20%;animation-delay:.35s}
.knl-ground{position:absolute;left:27%;bottom:10%;width:46%;height:9%;background:radial-gradient(ellipse,#244f962b 0%,transparent 72%);border-radius:50%;animation:knl-shadow 1.5s ease-in-out 3}
.knl-router{position:absolute;left:31%;top:25%;width:39%;height:59%;animation:knl-float 1.5s ease-in-out 3}
.knl-antenna{position:absolute;width:6%;height:47%;top:-13%;border:1px solid #143881;background:linear-gradient(90deg,#092d81,#5e98f3 45%,#2468db);border-radius:999px;transform-origin:bottom center;z-index:1;box-shadow:inset 0 0 0 1px #81b5ff33}
.knl-antenna-left{left:16%;transform:rotate(-17deg)}.knl-antenna-right{right:16%;transform:rotate(17deg)}
.knl-antenna::before{content:"";position:absolute;top:-5%;left:-22%;width:144%;aspect-ratio:1;background:#75b0ff;border:1px solid #1c4f9d;border-radius:50%}
.knl-signal{position:absolute;left:30%;top:-36%;width:40%;aspect-ratio:1;overflow:hidden}
.knl-signal i{position:absolute;left:50%;bottom:0;width:98%;aspect-ratio:1;border:clamp(3px,.9cqw,6px) solid transparent;border-top-color:#2468db;border-radius:50%;transform:translate(-50%,50%);animation:knl-signal 1.3s ease-in-out 3}
.knl-signal i:nth-child(2){width:74%;animation-delay:.13s}.knl-signal i:nth-child(3){width:48%;animation-delay:.26s}
.knl-signal b{position:absolute;left:45%;bottom:0;width:10%;aspect-ratio:1;background:#2468db;border-radius:50%}

.knl-router-body{position:absolute;inset:19% 1% 8%;border:clamp(2px,.46cqw,3px) solid #153b87;border-radius:24% 24% 23% 23% / 29% 29% 30% 30%;background:linear-gradient(151deg,#9ed4ff 0%,#4b91f4 29%,#2260d8 72%,#1646a8 100%);box-shadow:0 4px 0 #173e93,0 8px 12px #245aaf25,inset 0 3px 0 #c3e5ff;z-index:3}
.knl-router-top{position:absolute;left:11%;right:11%;top:6%;height:5%;border-radius:100px;background:#cdf0ff;opacity:.7;filter:none}
.knl-router-face{position:absolute;left:20%;right:20%;top:26%;bottom:24%;border-radius:35% / 48%;background:linear-gradient(180deg,#f9fdff,#deedff);border:clamp(1px,.3cqw,2px) solid #2859ac;box-shadow:inset 0 5px 9px #6a9de524}
.knl-eye{position:absolute;top:27%;width:14%;height:33%;border-radius:50%;background:#16356a;transform-origin:center;animation:knl-blink 1.8s ease-in-out 2}
.knl-eye::after{content:"";position:absolute;top:9%;left:20%;width:38%;aspect-ratio:1;border-radius:50%;background:white}
.knl-eye-left{left:22%}.knl-eye-right{right:22%}
.knl-mouth{position:absolute;left:41%;top:63%;width:18%;height:16%;border:clamp(1px,.36cqw,2px) solid #16356a;border-top:0;border-left-color:transparent;border-right-color:transparent;border-radius:0 0 50% 50%}

.knl-router-lights{position:absolute;left:13%;bottom:9%;width:17%;display:flex;gap:11%}
.knl-router-lights i{width:25%;aspect-ratio:1;border-radius:50%;background:#a7f8ce;box-shadow:0 0 5px #a7f8ce90}

.knl-router-vents{position:absolute;bottom:9%;right:12%;width:17%;display:flex;gap:13%}
.knl-router-vents i{width:23%;aspect-ratio:1/2;border-radius:3px;background:#1c438d}
.knl-foot{position:absolute;bottom:1%;height:11%;width:14%;border-radius:0 0 35% 35%;background:#173e93;z-index:2}
.knl-foot-left{left:16%}.knl-foot-right{right:16%}
.knl-arm{position:absolute;top:50%;width:14%;height:30%;background:#5b9df4;border:1.5px solid #183e87;border-radius:45%;z-index:2;transform-origin:top}
.knl-arm-left{left:-6%;transform:rotate(26deg)}.knl-arm-right{right:-6%;transform:rotate(-26deg)}

@keyframes knl-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-2cqw)}}
@keyframes knl-shadow{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(.88);opacity:.7}}
@keyframes knl-signal{0%,100%{opacity:1}50%{opacity:.4}}
@keyframes knl-blink{0%,38%,48%,100%{transform:scaleY(1)}43%{transform:scaleY(.09)}}
@keyframes knl-sparkle{0%,100%{opacity:1;scale:1}50%{opacity:.4;scale:.65}}
.knl-scene .knl-signal i{border-top-color:#2468db}
@media(prefers-reduced-motion:reduce){.knl-scene,.knl-scene *{animation:none!important;transition:none!important}}
</style>
<div id="knLoadingOverlay" class="kn-loading-overlay" role="status" aria-live="polite" aria-hidden="true">
    <div class="kn-loader-content">
        <img class="kn-loader-logo" src="{{ asset('khalifa/logo.webp') }}" width="192" height="76" alt="Khalifa Network">
        <div class="knl-scene" aria-hidden="true">
            <div class="knl-scene-glow"></div>
            <div class="knl-orbit knl-orbit-1"></div><div class="knl-orbit knl-orbit-2"></div>
            <div class="knl-spark knl-spark-1"></div><div class="knl-spark knl-spark-2"></div>
            <div class="knl-spark knl-spark-3"></div><div class="knl-spark knl-spark-4"></div>
            <div class="knl-ground"></div>
            <div class="knl-router">
                <div class="knl-antenna knl-antenna-left"></div><div class="knl-antenna knl-antenna-right"></div>
                <div class="knl-signal"><i></i><i></i><i></i><b></b></div>
                <div class="knl-router-body">
                    <div class="knl-router-top"></div>
                    <div class="knl-router-face"><i class="knl-eye knl-eye-left"></i><i class="knl-eye knl-eye-right"></i><i class="knl-mouth"></i></div>
                    <div class="knl-router-lights"><i></i><i></i><i></i></div>
                    <div class="knl-router-vents"><i></i><i></i><i></i></div>
                </div>
                <div class="knl-foot knl-foot-left"></div><div class="knl-foot knl-foot-right"></div>
                <div class="knl-arm knl-arm-left"></div><div class="knl-arm knl-arm-right"></div>
            </div>
        </div>
        <div class="kn-loading-message">{{ $knLoadingMessage }}</div>
        <div class="kn-loading-track" aria-hidden="true"><i></i></div>
    </div>
</div>
<script>
(function(){
    const overlay = document.getElementById('knLoadingOverlay');
    if (!overlay) return;
    let delay = null, recovery = null;
    function hide(){
        clearTimeout(delay); clearTimeout(recovery); delay = recovery = null;
        overlay.classList.remove('is-visible'); overlay.setAttribute('aria-hidden','true');
    }
    function show(){
        if (delay !== null || overlay.classList.contains('is-visible')) return;
        // Avoid a distracting flash on fast page changes; never impose a fake wait.
        delay = setTimeout(function(){
            delay = null;
            overlay.classList.add('is-visible'); overlay.setAttribute('aria-hidden','false');
            // A download or a cancelled navigation can keep the old page alive.
            recovery = setTimeout(hide, 15000);
        }, 140);
    }
    document.addEventListener('click', function(event){
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || link.hasAttribute('data-no-loading') || (link.target && link.target !== '_self')) return;
        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#')) return;
        try {
            const to = new URL(link.href, location.href);
            if (to.origin !== location.origin || !/^https?:$/.test(to.protocol)) return;
            if (to.pathname === location.pathname && to.search === location.search) return;
            // PDF/export endpoints may return an attachment instead of navigation.
            if (/(?:^|\/)(?:download|export|print)(?:\/|$)/i.test(to.pathname)) return;
            queueMicrotask(function(){ if (!event.defaultPrevented) show(); });
        } catch (_) {}
    });
    document.addEventListener('submit', function(event){
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.hasAttribute('data-no-loading') || (form.target && form.target !== '_self')) return;
        if (event.submitter && event.submitter.formTarget && event.submitter.formTarget !== '_self') return;
        queueMicrotask(function(){ if (!event.defaultPrevented) show(); });
    });
    window.addEventListener('pageshow', hide);
    window.addEventListener('pagehide', hide);
    document.addEventListener('keydown',function(event){ if(event.key==='Escape') hide(); });
})();
</script>
@endonce
