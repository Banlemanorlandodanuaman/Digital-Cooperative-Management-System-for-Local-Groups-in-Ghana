/* Susu Connect — Member Portal JS */
(function(){
  const sidebar   = document.getElementById('mp-sidebar');
  const main      = document.getElementById('mp-main');
  const overlay   = document.getElementById('mp-overlay');
  const toggle    = document.getElementById('mp-toggle');
  const hamburger = document.getElementById('mp-hamburger');

  function isOpen(){ return document.body.classList.contains('sb-open'); }
  function open(){
    document.body.classList.add('sb-open');
    document.cookie='mp_sb=1;path=/;max-age=31536000';
  }
  function close(){
    document.body.classList.remove('sb-open');
    document.cookie='mp_sb=0;path=/;max-age=31536000';
  }

  // Desktop toggle (arrow button inside sidebar)
  toggle?.addEventListener('click', ()=>{ isOpen()?close():open(); });

  // Mobile hamburger
  hamburger?.addEventListener('click', ()=>{
    open();
    overlay?.classList.add('show');
    document.body.style.overflow='hidden';
  });
  overlay?.addEventListener('click', ()=>{
    close();
    overlay.classList.remove('show');
    document.body.style.overflow='';
  });
  window.addEventListener('resize', ()=>{
    if(window.innerWidth>768){
      overlay?.classList.remove('show');
      document.body.style.overflow='';
    }
  });

  // Flash auto-dismiss
  document.querySelectorAll('.mp-flash').forEach(el=>{
    setTimeout(()=>{
      el.style.transition='opacity .4s';
      el.style.opacity='0';
      setTimeout(()=>el?.remove(),420);
    },6000);
  });

  // Form submit loading
  document.querySelectorAll('form').forEach(form=>{
    form.addEventListener('submit',function(){
      const btn=this.querySelector('button[type="submit"]');
      if(btn&&!btn.dataset.noLoad){ btn.disabled=true; btn.style.opacity='.7'; }
    });
  });

  // Confirm dialogs
  document.querySelectorAll('[data-confirm]').forEach(el=>{
    el.addEventListener('click',function(e){
      if(!confirm(this.dataset.confirm)) e.preventDefault();
    });
  });

  // Live table search
  const si=document.getElementById('mp-search');
  if(si) si.addEventListener('input',function(){
    const q=this.value.toLowerCase();
    document.querySelectorAll('[data-sr]').forEach(r=>{
      r.style.display=r.textContent.toLowerCase().includes(q)?'':'none';
    });
  });

  // Filter buttons (week/month/year)
  document.querySelectorAll('.mp-filter-btn').forEach(btn=>{
    btn.addEventListener('click',function(){
      const grp=this.dataset.group||'g';
      document.querySelectorAll(`.mp-filter-btn[data-group="${grp}"]`).forEach(b=>b.classList.remove('active'));
      this.classList.add('active');
      filterRows(this.dataset.filter);
    });
  });
  function filterRows(f){
    const rows=document.querySelectorAll('[data-date]');
    if(!rows.length) return;
    const now=new Date();
    rows.forEach(r=>{
      const d=new Date(r.dataset.date);
      let show=true;
      if(f==='week'){ const w=new Date(now);w.setDate(w.getDate()-7);show=d>=w; }
      else if(f==='month'){ show=d.getMonth()===now.getMonth()&&d.getFullYear()===now.getFullYear(); }
      else if(f==='year'){ show=d.getFullYear()===now.getFullYear(); }
      r.style.display=show?'':'none';
    });
  }

  // FAQ accordion
  document.querySelectorAll('.mp-faq-q').forEach(q=>{
    q.addEventListener('click',function(){
      const a=this.nextElementSibling;
      const wasOpen=a.classList.contains('show');
      document.querySelectorAll('.mp-faq-a').forEach(x=>x.classList.remove('show'));
      document.querySelectorAll('.mp-faq-q').forEach(x=>x.classList.remove('open'));
      if(!wasOpen){ a.classList.add('show');this.classList.add('open'); }
    });
  });
})();
