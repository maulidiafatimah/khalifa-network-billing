(() => {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const cards = [...document.querySelectorAll('[data-kn-stat]')];
    if (!cards.length) return;
    const dialog = document.createElement('dialog');
    dialog.className = 'kn-stat-dialog';
    dialog.setAttribute('aria-labelledby','kn-stat-title');
    dialog.innerHTML = '<div class="kn-stat-head"><h2 id="kn-stat-title"></h2><button type="button" class="kn-stat-close" aria-label="Tutup">×</button></div><div class="kn-stat-body"><label for="kn-stat-search">Cari data</label><input type="search" id="kn-stat-search" maxlength="120" placeholder="Ketik untuk mencari"><p class="kn-stat-status" role="status" aria-live="polite"></p><div class="kn-stat-table"><table><thead></thead><tbody></tbody></table></div></div><div class="kn-stat-footer"><button type="button" class="kn-stat-prev">Sebelumnya</button><span class="kn-stat-page"></span><button type="button" class="kn-stat-next">Berikutnya</button></div>';
    document.body.append(dialog);
    const find = s => dialog.querySelector(s);
    const input = find('input'), info = find('.kn-stat-status'), prev = find('.kn-stat-prev'), next = find('.kn-stat-next');
    let active, opener, page = 1, last = 1, controller, timer, version = 0;
    function cell(tag, value) { const e = document.createElement(tag); e.textContent = value ?? '—'; return e; }
    async function load() {
      if (!active || !dialog.open) return;
      controller?.abort(); controller = new AbortController();
      const serial = ++version;
      const url = new URL(active.dataset.url, location.origin);
      if (url.origin !== location.origin) return;
      url.searchParams.set('q', input.value.trim()); url.searchParams.set('page',page);
      info.textContent = 'Memuat data…';
      find('thead').replaceChildren(); find('tbody').replaceChildren();
      find('.kn-stat-page').textContent = '';
      prev.disabled = next.disabled = true;
      try {
        const res = await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store',signal:controller.signal});
        if (!res.ok) throw Error('http');
        const data = await res.json();
        if (serial !== version || !dialog.open) return;
        const tr = document.createElement('tr');
        data.columns.forEach(v=>tr.append(cell('th',v))); find('thead').append(tr);
        data.rows.forEach(row=>{const r=document.createElement('tr');row.forEach(v=>r.append(cell('td',v)));find('tbody').append(r);});
        page = data.page; last = data.last;
        info.textContent = data.total ? data.total.toLocaleString('id-ID')+' data ditemukan' : 'Tidak ada data.';
        find('.kn-stat-page').textContent = page+' / '+last;
        prev.disabled = page <= 1; next.disabled = page >= last;
      } catch(e) {
        if (e.name !== 'AbortError' && serial === version) info.textContent = 'Data belum dapat dimuat. Tutup dan coba lagi.';
      }
    }
    cards.forEach(card => {
      let button = card.querySelector('.kn-stat-open');
      if (!button) {button=document.createElement('button');button.type='button';button.className='kn-stat-open';button.textContent='Lihat rincian';card.append(button);}
      const heading = card.querySelector('.kn-kpi-top,.stat-label,.stat-title')?.textContent.trim() || 'Rincian data';
      button.setAttribute('aria-label','Lihat rincian '+heading);
      card.addEventListener('click',e=>{
        if (e.target.closest('a,input,select,button') && !button.contains(e.target)) return;
        if (dialog.open) return;
        active=card; opener=button; page=1; last=1; input.value='';
        find('h2').textContent=heading; dialog.showModal(); input.focus({preventScroll:true}); load();
      });
    });
    input.addEventListener('input',()=>{clearTimeout(timer);controller?.abort();++version;page=1;timer=setTimeout(load,250);});
    prev.addEventListener('click',()=>{if(page>1){page--;load();}});
    next.addEventListener('click',()=>{if(page<last){page++;load();}});
    find('.kn-stat-close').addEventListener('click',()=>dialog.close());
    dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});
    dialog.addEventListener('close',()=>{clearTimeout(timer);controller?.abort();++version;active=null;opener?.focus({preventScroll:true});});
  });
})();
