<section class="kn-card" aria-label="Monitor GenieACS">
    <div class="kn-card-title"><h2>Monitoring jaringan</h2><a href="{{ route('genieacs.index') }}">Perangkat</a></div>
    <div class="kn-card-body">
        <div id="acsDashboardStatus" role="status" class="kn-status">Memeriksa GenieACS…</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(85px,1fr));gap:9px;margin-top:16px">
            @foreach(['total'=>'Perangkat','recent'=>'Inform ≤15 mnt','other'=>'Inform lainnya'] as $metric=>$label)
                <div style="border:1px solid #e4eaf4;border-radius:11px;padding:13px 10px;background:#f7f9fd;min-width:0"><small class="kn-muted" style="font-size:11px">{{ $label }}</small><div id="acsMetric-{{ $metric }}" style="font-size:25px;font-weight:800;margin-top:5px">—</div></div>
            @endforeach
        </div>
        <p class="kn-muted" style="font-size:11px;margin:15px 0 0">Waktu komunikasi terakhir (Inform), bukan status internet real-time.</p>
    </div>
</section>
<script>
(function(){
 const status=document.getElementById('acsDashboardStatus');
 fetch(@json(route('genieacs.summary')),{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin'})
 .then(r=>{if(!r.ok)throw Error(); return r.json();})
 .then(data=>{if(!data.connected)throw Error();status.textContent=data.total===0?'Terhubung · Belum ada perangkat':'GenieACS terhubung';status.classList.add('green');['total','recent','other'].forEach(k=>{document.getElementById('acsMetric-'+k).textContent=Number.isInteger(data[k])?data[k].toLocaleString('id-ID'):'—'});})
 .catch(()=>{status.textContent='GenieACS belum terhubung';status.classList.add('amber');});
})();
</script>
