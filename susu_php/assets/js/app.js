/* Susu Connect v3 — app.js */

// ════════════════════════════════════════════════
//   SIDEBAR — SLIM/EXPAND (DESKTOP) + OVERLAY (MOBILE)
// ════════════════════════════════════════════════
(function(){
  const sidebar    = document.getElementById('sidebar');
  const overlay    = document.getElementById('overlay');
  const hamburger  = document.getElementById('hamburger');
  const toggleBtn  = document.getElementById('sb-toggle');
  const closeBtn   = document.getElementById('sb-close');

  // ── Cookie helpers ───────────────────────────────────────
  function getCookie(name){
    const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : null;
  }
  function setCookie(name, value){
    document.cookie = name + '=' + value + ';path=/;max-age=31536000;SameSite=Lax';
  }

  // ── Desktop: slim / expand ───────────────────────────────
  function isSlim(){ return document.body.classList.contains('sb-slim'); }

  function setSlim(slim){
    if(slim){
      document.body.classList.add('sb-slim');
      setCookie('sb_slim','1');
      const arr = toggleBtn.querySelector('.sb-arrow');
      if(arr) arr.innerHTML = '&#9656;';
    } else {
      document.body.classList.remove('sb-slim');
      setCookie('sb_slim','0');
      const arr2 = toggleBtn.querySelector('.sb-arrow');
      if(arr2) arr2.innerHTML = '&#9666;';
    }
  }

  // Restore state from cookie on page load (desktop only)
  if(window.innerWidth > 768){
    const saved = getCookie('sb_slim');
    if(saved === '1'){
      setSlim(true);
    }
  }

  // Desktop toggle button
  toggleBtn?.addEventListener('click', function(e){
    e.preventDefault();
    setSlim(!isSlim());
  });

  // ── Mobile: open / close overlay ────────────────────────
  function openMobile(){
    sidebar?.classList.add('open');
    overlay?.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
  function closeMobile(){
    sidebar?.classList.remove('open');
    overlay?.classList.remove('active');
    document.body.style.overflow = '';
  }

  hamburger?.addEventListener('click', openMobile);
  closeBtn?.addEventListener('click',  closeMobile);
  overlay?.addEventListener('click',   closeMobile);

  window.addEventListener('resize', function(){
    if(window.innerWidth > 768) closeMobile();
  });
})();

// ── Alert dismiss ──
document.querySelectorAll('.alert-close').forEach(btn => {
  btn.addEventListener('click', () => {
    const el = btn.closest('.alert');
    el.style.transition = 'opacity .2s, transform .2s';
    el.style.opacity = '0'; el.style.transform = 'translateY(-4px)';
    setTimeout(() => el.remove(), 200);
  });
});
document.querySelectorAll('.alert').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .3s'; el.style.opacity = '0';
    setTimeout(() => el.remove(), 300);
  }, 6000);
});

// ── Button loading state ──
// NOTE: Never set btn.disabled=true — it blocks form submission in some browsers
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', function() {
    const btn = this.querySelector('button[type="submit"]');
    if (btn && !btn.dataset.noLoad) {
      // Only add visual loading class — do NOT disable
      btn.classList.add('loading');
      // Re-enable after 8s as safety fallback
      setTimeout(() => {
        btn.classList.remove('loading');
      }, 8000);
    }
  });
});

// ── Modal system ──
document.querySelectorAll('.modal-backdrop').forEach(m => {
  if (m.parentElement !== document.body) document.body.appendChild(m);
});

window.openModal = function(id) {
  const m = document.getElementById(id);
  if (!m) return;
  if (m.parentElement !== document.body) document.body.appendChild(m);
  m.classList.add('active');
  document.body.style.overflow = 'hidden';
};
window.closeModal = function(id) {
  document.getElementById(id)?.classList.remove('active');
  document.body.style.overflow = '';
};
document.querySelectorAll('.modal-backdrop').forEach(m => {
  m.addEventListener('click', function(e) {
    if (e.target === this) { this.classList.remove('active'); document.body.style.overflow=''; }
  });
});

// ── Confirm dialogs ──
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', function(e) {
    if (!confirm(this.dataset.confirm)) e.preventDefault();
  });
});

// ── Search filter ──
const searchInput = document.getElementById('table-search');
if (searchInput) {
  searchInput.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('[data-searchable]').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// ════════════════════════════════════════════════
//   COUNT-UP NUMBERS
// ════════════════════════════════════════════════
function animateCountUp(el) {
  const text = el.textContent.trim();
  const match = text.match(/^([^\d]*)([\d,]+\.?\d*)(.*)$/);
  if (!match) return;
  const prefix = match[1];
  const rawNum = parseFloat(match[2].replace(/,/g, ''));
  const suffix = match[3];
  const hasDecimal = match[2].includes('.');
  const duration = 1200;
  const startTime = performance.now();
  function tick(now) {
    const progress = Math.min((now - startTime) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    const current = rawNum * eased;
    let display = hasDecimal ? current.toFixed(2) : Math.floor(current).toString();
    display = display.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    el.textContent = prefix + display + suffix;
    if (progress < 1) requestAnimationFrame(tick);
    else el.textContent = text;
  }
  requestAnimationFrame(tick);
}
document.querySelectorAll('[data-countup]').forEach(el => {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) { animateCountUp(entry.target); observer.unobserve(entry.target); }
    });
  }, { threshold: 0.3 });
  observer.observe(el);
});

// ════════════════════════════════════════════════
//   CONFETTI
// ════════════════════════════════════════════════
window.fireConfetti = function() {
  const colors = ['#f5c842', '#22c55e', '#1a6e3a', '#fbbf24', '#3b82f6', '#ef4444'];
  const count = 90;
  const container = document.createElement('div');
  container.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:99999;overflow:hidden';
  document.body.appendChild(container);
  for (let i = 0; i < count; i++) {
    const piece = document.createElement('div');
    const color = colors[Math.floor(Math.random() * colors.length)];
    const size = 6 + Math.random() * 8;
    const startX = Math.random() * 100;
    const isCircle = Math.random() > 0.5;
    const rotation = Math.random() * 360;
    const fall = 2.5 + Math.random() * 2;
    const drift = (Math.random() - 0.5) * 200;
    piece.style.cssText = `position:absolute;top:-20px;left:${startX}%;width:${size}px;height:${size}px;background:${color};border-radius:${isCircle?'50%':'2px'};opacity:1;transform:rotate(${rotation}deg);`;
    container.appendChild(piece);
    piece.animate([
      { transform:`translate(0,0) rotate(${rotation}deg)`, opacity:1 },
      { transform:`translate(${drift}px,${window.innerHeight+40}px) rotate(${rotation+720}deg)`, opacity:0.9 }
    ], { duration:fall*1000, easing:'cubic-bezier(.4,.05,.5,1)', delay:Math.random()*400 });
  }
  setTimeout(() => container.remove(), 5500);
};
document.addEventListener('DOMContentLoaded', () => {
  if (document.querySelector('[data-confetti]')) setTimeout(() => window.fireConfetti(), 400);
});

// ════════════════════════════════════════════════
//   TRUST GAUGE FILL
// ════════════════════════════════════════════════
document.querySelectorAll('[data-gauge-fill]').forEach(circle => {
  const target = parseFloat(circle.getAttribute('data-gauge-fill'));
  const circumference = 502.4;
  const finalDash = (target / 100) * circumference;
  circle.style.strokeDasharray = `0 ${circumference}`;
  circle.style.transition = 'none';
  setTimeout(() => {
    circle.style.transition = 'stroke-dasharray 1.6s cubic-bezier(.34,1.2,.64,1)';
    circle.style.strokeDasharray = `${finalDash} ${circumference}`;
  }, 300);
});

// ════════════════════════════════════════════════
//   USSD TYPING ANIMATION
// ════════════════════════════════════════════════
(function() {
  const codeEl = document.getElementById('ussdCode');
  if (!codeEl) return;
  const fullCode = codeEl.textContent;
  function typeCode() {
    codeEl.textContent = '';
    let i = 0;
    const timer = setInterval(() => {
      codeEl.textContent = fullCode.slice(0, i + 1);
      i++;
      if (i >= fullCode.length) { clearInterval(timer); setTimeout(typeCode, 3000); }
    }, 130);
  }
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) { typeCode(); observer.unobserve(entry.target); }
    });
  }, { threshold: 0.5 });
  observer.observe(codeEl);
})();
