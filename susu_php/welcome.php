<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/config/db.php';
$loggedIn = isset($_SESSION['user']);
$userName = $loggedIn ? $_SESSION['user']['full_name'] : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=APP_NAME?> — Save Together, Grow Together</title>
<link rel="icon" type="image/png" href="<?=APP_URL?>/assets/images/logo.png">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  *{margin:0;padding:0;box-sizing:border-box}
  html{scroll-behavior:smooth}
  body{font-family:'DM Sans',sans-serif;color:#0f172a;background:#fff;line-height:1.6;overflow-x:hidden}
  a{text-decoration:none;color:inherit}

  /* ── Navbar ─────────────────────── */
  .navbar{
    position:fixed;top:0;left:0;right:0;z-index:100;
    background:rgba(255,255,255,.85);backdrop-filter:blur(12px);
    border-bottom:1px solid rgba(0,0,0,.06);
    padding:14px 0;transition:all .3s;
  }
  .nav-inner{
    max-width:1200px;margin:0 auto;padding:0 24px;
    display:flex;align-items:center;justify-content:space-between;
  }
  .nav-brand{display:flex;align-items:center;gap:11px}
  .nav-brand img{width:38px;height:38px;border-radius:10px;background:#0a3d1f;padding:3px}
  .nav-brand-text{font-family:'Plus Jakarta Sans';font-weight:800;font-size:18px;color:#0a3d1f;letter-spacing:-.5px}
  .nav-links{display:flex;gap:28px;align-items:center}
  .nav-links a{font-size:14px;font-weight:600;color:#475569;transition:color .15s}
  .nav-links a:hover{color:#0a3d1f}
  .nav-cta{
    display:inline-flex;align-items:center;gap:6px;
    background:#fff;color:#0a3d1f;padding:10px 20px;border:2px solid #fff;
    border-radius:10px;font-weight:700;font-size:14px;
    transition:all .2s;
  }
  .nav-cta:hover{background:#f0fdf4;color:#0a3d1f;border-color:#f0fdf4;transform:translateY(-1px)}

  /* ── Hero ───────────────────────── */
  .hero{
    padding:120px 24px 80px;
    background:linear-gradient(135deg,#f0faf3 0%,#fff 50%,#fef3c7 100%);
    position:relative;overflow:hidden;
  }
  .hero::before{
    content:'';position:absolute;top:-200px;right:-100px;
    width:600px;height:600px;
    background:radial-gradient(circle,rgba(34,130,68,.08) 0%,transparent 70%);
    border-radius:50%;
  }
  .hero::after{
    content:'';position:absolute;bottom:-200px;left:-100px;
    width:500px;height:500px;
    background:radial-gradient(circle,rgba(245,200,66,.1) 0%,transparent 70%);
    border-radius:50%;
  }
  .hero-inner{
    max-width:1200px;margin:0 auto;
    display:grid;grid-template-columns:1.1fr 1fr;gap:60px;
    align-items:center;position:relative;z-index:2;
  }
  .hero-badge{
    display:inline-flex;align-items:center;gap:7px;
    background:rgba(34,130,68,.1);color:#0a3d1f;
    padding:6px 14px;border-radius:999px;
    font-size:12.5px;font-weight:700;
    letter-spacing:.5px;text-transform:uppercase;
    font-family:'Plus Jakarta Sans';
    margin-bottom:20px;
  }
  .hero-title{
    font-family:'Plus Jakarta Sans';
    font-size:56px;font-weight:800;
    line-height:1.05;letter-spacing:-1.5px;
    color:#0a3d1f;margin-bottom:20px;
  }
  .hero-title .accent{color:#d97706;position:relative}
  .hero-title .accent::after{
    content:'';position:absolute;
    bottom:5px;left:0;right:0;height:8px;
    background:rgba(245,200,66,.4);z-index:-1;
  }
  .hero-sub{
    font-size:18px;color:#475569;
    margin-bottom:32px;max-width:520px;line-height:1.7;
  }
  .hero-cta{display:flex;gap:14px;flex-wrap:wrap}
  .btn-primary,.btn-ghost{
    display:inline-flex;align-items:center;gap:8px;
    padding:14px 28px;border-radius:12px;
    font-weight:700;font-size:15px;
    transition:all .2s;border:none;cursor:pointer;
    font-family:'Plus Jakarta Sans';
  }
  .btn-primary{
    background:linear-gradient(135deg,#0a3d1f,#1a6e3a);color:#fff;
    box-shadow:0 8px 24px rgba(10,61,31,.25);
  }
  .btn-primary:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(10,61,31,.35);color:#fff}
  .btn-ghost{background:#fff;color:#0a3d1f;border:2px solid #d1fae5}
  .btn-ghost:hover{border-color:#0a3d1f;transform:translateY(-2px)}
  .hero-meta{display:flex;gap:32px;margin-top:36px;flex-wrap:wrap}
  .hero-meta-item .num{font-family:'Plus Jakarta Sans';font-size:28px;font-weight:800;color:#0a3d1f;line-height:1}
  .hero-meta-item .lbl{font-size:12px;color:#64748b;margin-top:4px;font-weight:600;text-transform:uppercase;letter-spacing:.5px}

  /* ── Hero Visual ────────────────── */
  .hero-visual{position:relative}
  .hero-card{
    background:#fff;border-radius:24px;
    box-shadow:0 25px 60px rgba(10,61,31,.15);
    padding:24px;position:relative;
    animation:float 6s ease-in-out infinite;
  }
  @keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
  .hc-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9}
  .hc-row:last-child{border-bottom:none}
  .hc-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0}
  .hc-text{flex:1}
  .hc-name{font-family:'Plus Jakarta Sans';font-weight:700;font-size:14px;color:#0f172a}
  .hc-sub{font-size:12px;color:#64748b}
  .hc-amt{font-family:'Plus Jakarta Sans';font-weight:800;font-size:14px}
  .hero-float-card{
    position:absolute;background:#fff;border-radius:14px;
    box-shadow:0 12px 30px rgba(0,0,0,.1);padding:14px 18px;
    display:flex;align-items:center;gap:10px;
    animation:float2 5s ease-in-out infinite;
  }
  @keyframes float2{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
  .float-1{top:-20px;right:-30px;animation-delay:.5s}
  .float-2{bottom:-15px;left:-25px;animation-delay:1.5s}

  /* ── Features ───────────────────── */
  .section{padding:80px 24px;max-width:1200px;margin:0 auto}
  .section-head{text-align:center;margin-bottom:60px}
  .section-tag{
    display:inline-block;background:rgba(34,130,68,.1);color:#0a3d1f;
    padding:5px 14px;border-radius:999px;font-size:12px;font-weight:700;
    letter-spacing:.6px;text-transform:uppercase;
    font-family:'Plus Jakarta Sans';margin-bottom:14px;
  }
  .section-title{
    font-family:'Plus Jakarta Sans';font-size:40px;font-weight:800;
    color:#0a3d1f;letter-spacing:-1px;line-height:1.15;margin-bottom:14px;
  }
  .section-sub{font-size:17px;color:#64748b;max-width:600px;margin:0 auto}
  .features-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
  .feature-card{
    background:#fff;border:1.5px solid #e2e8f0;border-radius:20px;
    padding:32px 24px;transition:all .25s;position:relative;
  }
  .feature-card:hover{border-color:#0a3d1f;transform:translateY(-4px);box-shadow:0 20px 40px rgba(10,61,31,.1)}
  .fc-icon{
    width:54px;height:54px;border-radius:14px;
    display:flex;align-items:center;justify-content:center;
    font-size:24px;margin-bottom:18px;
  }
  .feature-card h3{font-family:'Plus Jakarta Sans';font-size:19px;font-weight:800;color:#0a3d1f;margin-bottom:10px}
  .feature-card p{font-size:14.5px;color:#64748b;line-height:1.65}

  /* ── How It Works ───────────────── */
  .how-section{background:linear-gradient(135deg,#f0faf3 0%,#fff 100%);padding:80px 24px}
  .steps-grid{
    max-width:1200px;margin:0 auto;
    display:grid;grid-template-columns:repeat(4,1fr);gap:24px;position:relative;
  }
  .step-card{background:#fff;border-radius:20px;padding:32px 24px;text-align:center;box-shadow:0 8px 24px rgba(10,61,31,.06)}
  .step-num{
    width:48px;height:48px;border-radius:50%;
    background:linear-gradient(135deg,#f5c842,#d97706);color:#fff;
    display:flex;align-items:center;justify-content:center;
    font-family:'Plus Jakarta Sans';font-weight:800;font-size:20px;
    margin:0 auto 20px;
    box-shadow:0 8px 20px rgba(245,200,66,.35);
  }
  .step-card h4{font-family:'Plus Jakarta Sans';font-size:17px;font-weight:800;color:#0a3d1f;margin-bottom:10px}
  .step-card p{font-size:14px;color:#64748b}

  /* ── Stats ──────────────────────── */
  .stats-section{
    background:linear-gradient(135deg,#0a3d1f 0%,#1a6e3a 100%);
    padding:60px 24px;color:#fff;position:relative;overflow:hidden;
  }
  .stats-section::before{
    content:'';position:absolute;inset:0;
    background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='60' height='60' viewBox='0 0 60 60'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='0.04' stroke-width='1'%3E%3Cpath d='M30 0v60M0 30h60'/%3E%3C/g%3E%3C/svg%3E");
  }
  .stats-grid{
    max-width:1200px;margin:0 auto;position:relative;z-index:2;
    display:grid;grid-template-columns:repeat(4,1fr);gap:32px;text-align:center;
  }
  .stat-num{font-family:'Plus Jakarta Sans';font-size:48px;font-weight:900;color:#f5c842;letter-spacing:-2px;line-height:1}
  .stat-lbl{font-size:13px;margin-top:8px;color:rgba(255,255,255,.7);text-transform:uppercase;letter-spacing:1px;font-weight:600}

  /* ── Testimonials ───────────────── */
  .testimonials-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
  .testimonial-card{
    background:#fff;border:1.5px solid #e2e8f0;border-radius:20px;
    padding:28px;position:relative;
  }
  .testimonial-card::before{
    content:'"';position:absolute;top:10px;right:24px;
    font-size:80px;color:#f5c842;font-family:Georgia;line-height:1;opacity:.3;
  }
  .testimonial-text{font-size:15px;color:#374151;line-height:1.7;margin-bottom:20px;position:relative;z-index:2}
  .testimonial-author{display:flex;align-items:center;gap:12px}
  .testimonial-avatar{
    width:42px;height:42px;border-radius:50%;
    background:linear-gradient(135deg,#22c55e,#0a3d1f);
    color:#fff;display:flex;align-items:center;justify-content:center;
    font-family:'Plus Jakarta Sans';font-weight:800;font-size:14px;
  }
  .testimonial-name{font-family:'Plus Jakarta Sans';font-weight:700;font-size:14px;color:#0a3d1f}
  .testimonial-role{font-size:12px;color:#64748b}

  /* ── CTA Final ──────────────────── */
  .cta-section{
    background:linear-gradient(135deg,#0a3d1f 0%,#1a6e3a 50%,#22c55e 100%);
    padding:80px 24px;color:#fff;text-align:center;
    position:relative;overflow:hidden;
  }
  .cta-section h2{
    font-family:'Plus Jakarta Sans';font-size:42px;font-weight:800;
    letter-spacing:-1px;line-height:1.15;margin-bottom:16px;
  }
  .cta-section p{font-size:18px;color:rgba(255,255,255,.85);margin-bottom:32px;max-width:600px;margin-left:auto;margin-right:auto}
  .cta-section .btn-primary{background:#f5c842;color:#0a3d1f;box-shadow:0 12px 32px rgba(245,200,66,.4)}
  .cta-section .btn-primary:hover{background:#fbbf24;color:#0a3d1f}

  /* ── Footer ─────────────────────── */
  .footer{background:#0a1f12;color:#94a3b8;padding:48px 24px 28px;text-align:center}
  .footer-brand{display:inline-flex;align-items:center;gap:11px;margin-bottom:16px}
  .footer-brand img{width:36px;height:36px;border-radius:8px;background:#fff;padding:3px}
  .footer-brand-text{color:#fff;font-family:'Plus Jakarta Sans';font-weight:800;font-size:18px}
  .footer-text{font-size:14px;line-height:1.7;margin-bottom:20px;max-width:600px;margin-left:auto;margin-right:auto}
  .footer-bottom{border-top:1px solid rgba(255,255,255,.08);padding-top:20px;font-size:12.5px;color:#64748b}

  /* ── Responsive ─────────────────── */
  @media(max-width:900px){
    .hero{padding:100px 20px 50px}
    .hero-inner{grid-template-columns:1fr;gap:40px}
    .hero-title{font-size:36px}
    .features-grid,.steps-grid,.testimonials-grid,.stats-grid{grid-template-columns:1fr 1fr;gap:16px}
    .section-title,.cta-section h2{font-size:28px}
    .nav-links a:not(.nav-cta){display:none}
  }
  @media(max-width:560px){
    .features-grid,.steps-grid,.testimonials-grid,.stats-grid{grid-template-columns:1fr}
    .hero-title{font-size:30px}
    .stat-num{font-size:34px}
  }
</style>
</head>
<body>

<?php foreach(get_flashes() as $fl): ?>
<div style="
  background:<?= $fl['type']==='success' ? 'linear-gradient(135deg,#0a3d1f,#1a6e3a)' : 'linear-gradient(135deg,#7f1d1d,#b91c1c)' ?>;
  color:#fff;text-align:center;padding:14px 24px;
  font-family:'Plus Jakarta Sans',sans-serif;font-size:14.5px;font-weight:600;
  display:flex;align-items:center;justify-content:center;gap:10px;
  position:relative;z-index:9999;
">
  <i class="bi bi-<?= $fl['type']==='success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
  <?= e($fl['message']) ?>
  <a href="<?=APP_URL?>/dashboard/" style="
    margin-left:16px;background:rgba(255,255,255,.2);color:#fff;
    padding:5px 14px;border-radius:999px;text-decoration:none;font-size:13px;
    border:1px solid rgba(255,255,255,.4);white-space:nowrap;
  ">Go to Dashboard →</a>
</div>
<?php endforeach; ?>

<!-- ══════ NAVBAR ══════ -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?=APP_URL?>" class="nav-brand">
      <img src="<?=APP_URL?>/assets/images/logo.png" alt="<?=APP_NAME?>">
      <span class="nav-brand-text"><?=APP_NAME?></span>
    </a>
    <div class="nav-links">
      <a href="#features">Features</a>
      <a href="#how">How it Works</a>
      <a href="#testimonials">Stories</a>
      <?php if($loggedIn): ?>
        <a href="<?=APP_URL?>/dashboard/" class="nav-cta">Go to Dashboard <i class="bi bi-arrow-right"></i></a>
      <?php else: ?>
        <a href="<?=APP_URL?>/auth/login.php">Sign In</a>
        <a href="<?=APP_URL?>/auth/signup.php" class="nav-cta">Get Started <i class="bi bi-arrow-right"></i></a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- ══════ HERO ══════ -->
<section class="hero">
  <div class="hero-inner">
    <div>
      <?php if($loggedIn): ?>
        <div class="hero-badge" style="background:rgba(245,200,66,.2);color:#92400e">
          <i class="bi bi-person-check-fill"></i> Signed in as <?=e(explode(' ',$userName)[0])?>
        </div>
      <?php else: ?>
        <div class="hero-badge">
          <i class="bi bi-stars"></i> #1 Digital Susu Platform in Ghana
        </div>
      <?php endif; ?>
      <h1 class="hero-title">Save together,<br><span class="accent">grow together.</span></h1>
      <p class="hero-sub">
        The modern way to manage your Susu savings group. Transparent records,
        automatic rotations, MoMo-powered payments, and USSD access for every
        member — even those without smartphones.
      </p>
      <div class="hero-cta">
        <?php if($loggedIn): ?>
          <a href="<?=APP_URL?>/dashboard/" class="btn-primary">
            <i class="bi bi-grid-1x2-fill"></i> Go to Dashboard
          </a>
          <a href="<?=APP_URL?>/auth/logout.php" class="btn-ghost">
            <i class="bi bi-box-arrow-right"></i> Sign Out
          </a>
        <?php else: ?>
          <a href="<?=APP_URL?>/auth/signup.php" class="btn-primary">
            Get Started Free <i class="bi bi-arrow-right"></i>
          </a>
          <a href="#how" class="btn-ghost">
            <i class="bi bi-play-circle"></i> See How It Works
          </a>
        <?php endif; ?>
      </div>
      <div class="hero-meta">
        <div class="hero-meta-item">
          <div class="num">100%</div>
          <div class="lbl">Transparent</div>
        </div>
        <div class="hero-meta-item">
          <div class="num">4</div>
          <div class="lbl">User Roles</div>
        </div>
        <div class="hero-meta-item">
          <div class="num">24/7</div>
          <div class="lbl">USSD Access</div>
        </div>
      </div>
    </div>

    <!-- Hero visual -->
    <div class="hero-visual">
      <div class="hero-card">
        <div style="display:flex;align-items:center;gap:10px;padding-bottom:16px;border-bottom:1px solid #e2e8f0;margin-bottom:14px">
          <div style="width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#22c55e,#0a3d1f);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px">🐷</div>
          <div>
            <div style="font-family:'Plus Jakarta Sans';font-weight:800;font-size:15px;color:#0a3d1f">MAKOLA MARKET</div>
            <div style="font-size:11.5px;color:#64748b">4 members · Weekly · GHS 100</div>
          </div>
          <div style="margin-left:auto;background:#d1fae5;color:#065f46;font-size:10.5px;padding:3px 9px;border-radius:999px;font-weight:700">ACTIVE</div>
        </div>
        <div class="hc-row">
          <div class="hc-icon" style="background:#d1fae5;color:#065f46"><i class="bi bi-check-circle-fill"></i></div>
          <div class="hc-text"><div class="hc-name">Akua Owusu</div><div class="hc-sub">Round 1 · Paid via MoMo</div></div>
          <div class="hc-amt" style="color:#065f46">+GHS 100</div>
        </div>
        <div class="hc-row">
          <div class="hc-icon" style="background:#d1fae5;color:#065f46"><i class="bi bi-check-circle-fill"></i></div>
          <div class="hc-text"><div class="hc-name">Kofi Mensah</div><div class="hc-sub">Round 1 · Paid in cash</div></div>
          <div class="hc-amt" style="color:#065f46">+GHS 100</div>
        </div>
        <div class="hc-row">
          <div class="hc-icon" style="background:#fef3c7;color:#92400e"><i class="bi bi-clock-fill"></i></div>
          <div class="hc-text"><div class="hc-name">Yaa Darko</div><div class="hc-sub">Round 1 · Pending</div></div>
          <div class="hc-amt" style="color:#92400e">GHS 100</div>
        </div>
      </div>
      <div class="hero-float-card float-1">
        <i class="bi bi-shield-fill-check" style="color:#22c55e;font-size:22px"></i>
        <div>
          <div style="font-family:'Plus Jakarta Sans';font-weight:700;font-size:13px">Trust Score</div>
          <div style="font-family:'Plus Jakarta Sans';font-weight:800;color:#22c55e;font-size:18px">95.5</div>
        </div>
      </div>
      <div class="hero-float-card float-2">
        <i class="bi bi-cash-stack" style="color:#f5c842;font-size:22px"></i>
        <div>
          <div style="font-family:'Plus Jakarta Sans';font-weight:700;font-size:13px">Next Payout</div>
          <div style="font-family:'Plus Jakarta Sans';font-weight:800;color:#0a3d1f;font-size:14px">GHS 400</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════ SUSU ILLUSTRATION ══════ -->
<section class="susu-illus-section">
  <div class="susu-illus-inner">
    <div class="susu-illus-text">
      <div class="hero-badge" style="display:inline-flex;margin-bottom:14px">
        <i class="bi bi-people-fill"></i>&nbsp; Join thousands saving together
      </div>
      <h2 style="font-family:'Plus Jakarta Sans';font-size:34px;font-weight:800;color:#0a3d1f;line-height:1.2;margin-bottom:14px">
        Market traders,<br>saving as one.
      </h2>
      <p style="font-size:15px;color:#64748b;line-height:1.7;max-width:400px;margin-bottom:22px">
        From Kejetia to Makola, thousands of Ghanaians use Susu Connect to pool their contributions, track payouts, and build financial trust — together.
      </p>
      <div style="display:flex;gap:28px;flex-wrap:wrap">
        <div><div style="font-family:'Plus Jakarta Sans';font-size:26px;font-weight:900;color:#1a6e3a">100%</div><div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.5px">Transparent</div></div>
        <div><div style="font-family:'Plus Jakarta Sans';font-size:26px;font-weight:900;color:#1a6e3a">4</div><div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.5px">User Roles</div></div>
        <div><div style="font-family:'Plus Jakarta Sans';font-size:26px;font-weight:900;color:#1a6e3a">24/7</div><div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.5px">USSD Access</div></div>
      </div>
      <?php if(!$loggedIn): ?>
      <div style="margin-top:26px">
        <a href="<?=APP_URL?>/auth/signup.php" class="btn-primary" style="display:inline-flex;align-items:center;gap:8px">
          Join a Susu Group <i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <?php endif; ?>
    </div>
    <div class="susu-illus-svg">
      <svg viewBox="0 0 680 480" xmlns="http://www.w3.org/2000/svg" style="width:100%;max-width:480px;height:auto">
        <ellipse cx="340" cy="430" rx="290" ry="34" fill="#d1fae5"/>
        <g class="lp-pot">
          <ellipse cx="340" cy="372" rx="120" ry="30" fill="#22c55e"/>
          <path d="M220 372 Q220 300 250 280 L430 280 Q460 300 460 372 Z" fill="#F2A623"/>
          <path d="M220 372 Q220 300 250 280 L260 280 Q235 305 235 372 Z" fill="#FAC775"/>
          <ellipse cx="340" cy="280" rx="90" ry="22" fill="#D98C12"/>
          <ellipse cx="340" cy="276" rx="90" ry="22" fill="#FFD66B"/>
          <ellipse cx="340" cy="276" rx="72" ry="16" fill="#E89F1C"/>
          <circle cx="318" cy="270" r="13" fill="#FFE9A8"/><text x="318" y="275" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="13" font-weight="800" fill="#9A6606">&#8373;</text>
          <circle cx="348" cy="278" r="13" fill="#FFE9A8"/><text x="348" y="283" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="13" font-weight="800" fill="#9A6606">&#8373;</text>
          <circle cx="362" cy="268" r="11" fill="#FFE9A8"/><text x="362" y="272" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="11" font-weight="800" fill="#9A6606">&#8373;</text>
          <text x="340" y="345" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="20" font-weight="800" fill="#7A4A06">SUSU</text>
        </g>
        <g class="lp-t1">
          <ellipse cx="150" cy="412" rx="44" ry="9" fill="#a7f3d0"/>
          <path d="M126 360 Q126 326 150 326 Q174 326 174 360 L170 404 L130 404 Z" fill="#E24B4A"/>
          <rect x="135" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
          <rect x="153" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
          <circle cx="150" cy="300" r="26" fill="#8A5A2B"/>
          <path d="M124 296 Q124 270 150 270 Q176 270 176 296 Q176 286 150 286 Q124 286 124 296 Z" fill="#1A1A1A"/>
          <path d="M150 326 Q168 316 186 312" stroke="#E24B4A" stroke-width="15" stroke-linecap="round" fill="none"/>
          <circle cx="192" cy="306" r="9" fill="#8A5A2B"/>
          <circle cx="200" cy="300" r="10" fill="#FFE9A8"/><text x="200" y="305" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="11" font-weight="800" fill="#9A6606">&#8373;</text>
        </g>
        <g class="lp-t2">
          <ellipse cx="530" cy="412" rx="44" ry="9" fill="#a7f3d0"/>
          <path d="M506 360 Q506 326 530 326 Q554 326 554 360 L550 404 L510 404 Z" fill="#185FA5"/>
          <rect x="515" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
          <rect x="533" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
          <circle cx="530" cy="300" r="26" fill="#A56A38"/>
          <path d="M504 302 Q500 268 530 268 Q560 268 556 302 Q556 290 530 288 Q508 290 504 302 Z" fill="#2A1A0A"/>
          <path d="M530 326 Q512 316 494 312" stroke="#185FA5" stroke-width="15" stroke-linecap="round" fill="none"/>
          <circle cx="488" cy="306" r="9" fill="#A56A38"/>
          <circle cx="480" cy="300" r="10" fill="#FFE9A8"/><text x="480" y="305" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="11" font-weight="800" fill="#9A6606">&#8373;</text>
        </g>
        <g class="lp-t3">
          <ellipse cx="250" cy="430" rx="40" ry="8" fill="#a7f3d0"/>
          <path d="M228 388 Q228 356 250 356 Q272 356 272 388 L268 424 L232 424 Z" fill="#5DCAA5"/>
          <rect x="236" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
          <rect x="252" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
          <circle cx="250" cy="334" r="24" fill="#7A4E28"/>
          <path d="M226 332 Q224 304 250 304 Q276 304 274 332 Q274 320 250 318 Q230 320 226 332 Z" fill="#1A1A1A"/>
          <path d="M250 356 Q266 346 282 346" stroke="#5DCAA5" stroke-width="14" stroke-linecap="round" fill="none"/>
          <circle cx="288" cy="342" r="8" fill="#7A4E28"/>
        </g>
        <g class="lp-t4">
          <ellipse cx="430" cy="430" rx="40" ry="8" fill="#a7f3d0"/>
          <path d="M408 388 Q408 356 430 356 Q452 356 452 388 L448 424 L412 424 Z" fill="#7F77DD"/>
          <rect x="416" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
          <rect x="432" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
          <circle cx="430" cy="334" r="24" fill="#96632F"/>
          <path d="M406 336 Q402 306 430 306 Q458 306 454 336 Q454 322 430 320 Q410 322 406 336 Z" fill="#241608"/>
          <path d="M430 356 Q414 346 398 346" stroke="#7F77DD" stroke-width="14" stroke-linecap="round" fill="none"/>
          <circle cx="392" cy="342" r="8" fill="#96632F"/>
        </g>
        <g class="lp-c1"><circle cx="250" cy="210" r="13" fill="#FFD66B"/><text x="250" y="215" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="13" font-weight="800" fill="#9A6606">&#8373;</text></g>
        <g class="lp-c2"><circle cx="340" cy="180" r="15" fill="#FFD66B"/><text x="340" y="186" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="15" font-weight="800" fill="#9A6606">&#8373;</text></g>
        <g class="lp-c3"><circle cx="430" cy="210" r="13" fill="#FFD66B"/><text x="430" y="215" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="13" font-weight="800" fill="#9A6606">&#8373;</text></g>
        <circle cx="150" cy="150" r="6" fill="#22c55e"/>
        <circle cx="540" cy="160" r="7" fill="#22c55e"/>
        <circle cx="600" cy="240" r="5" fill="#22c55e"/>
        <circle cx="90" cy="230" r="5" fill="#22c55e"/>
      </svg>
    </div>
  </div>
</section>

<style>
.susu-illus-section{background:linear-gradient(135deg,#f0faf3 0%,#fff 100%);padding:70px 24px}
.susu-illus-inner{max-width:1180px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center}
.susu-illus-svg{display:flex;justify-content:center;align-items:center}
.lp-pot{animation:susuFloat 3.6s ease-in-out infinite;transform-origin:340px 350px}
.lp-t1{animation:susuFloat 3.2s ease-in-out infinite .2s;transform-origin:150px 370px}
.lp-t2{animation:susuFloat 3.4s ease-in-out infinite .5s;transform-origin:530px 370px}
.lp-t3{animation:susuFloat 3.0s ease-in-out infinite .8s;transform-origin:250px 390px}
.lp-t4{animation:susuFloat 3.5s ease-in-out infinite .35s;transform-origin:430px 390px}
.lp-c1{animation:susuDrop 2.6s ease-in-out infinite;transform-origin:250px 210px}
.lp-c2{animation:susuDrop 2.6s ease-in-out infinite .9s;transform-origin:340px 180px}
.lp-c3{animation:susuDrop 2.6s ease-in-out infinite 1.7s;transform-origin:430px 210px}
@media(max-width:860px){.susu-illus-inner{grid-template-columns:1fr;gap:30px}.susu-illus-svg{order:-1}}
@keyframes susuFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-9px)}}
@keyframes susuDrop{0%{transform:translateY(-10px);opacity:0}25%{opacity:1}75%{opacity:1}100%{transform:translateY(38px);opacity:0}}
</style>

<!-- ══════ FEATURES ══════ -->
<section class="section" id="features">
  <div class="section-head">
    <span class="section-tag">Why Susu Connect</span>
    <h2 class="section-title">Everything your Susu group needs.</h2>
    <p class="section-sub">Built for Ghana, designed for everyone — from market traders in Kejetia to office workers in Accra.</p>
  </div>
  <div class="features-grid">
    <div class="feature-card">
      <div class="fc-icon" style="background:#d1fae5;color:#065f46"><i class="bi bi-phone-fill"></i></div>
      <h3>MoMo Integration</h3>
      <p>Pay contributions and receive payouts directly through MTN Mobile Money. No cash handling, no manual reconciliation.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon" style="background:#dbeafe;color:#1e40af"><i class="bi bi-arrow-repeat"></i></div>
      <h3>Automatic Rotation</h3>
      <p>The system manages the entire cycle automatically — opens rounds, closes them when complete, and schedules payouts.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon" style="background:#fef3c7;color:#92400e"><i class="bi bi-shield-fill-check"></i></div>
      <h3>Trust Score System</h3>
      <p>Every member earns a quantified trust score based on payment behaviour. Reliable members are rewarded.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon" style="background:#f5f3ff;color:#7c3aed"><i class="bi bi-phone"></i></div>
      <h3>USSD Access</h3>
      <p>No smartphone? No problem. Members on basic phones can pay, check balances, and view payouts via USSD shortcode.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon" style="background:#fed7d7;color:#991b1b"><i class="bi bi-journal-check"></i></div>
      <h3>Full Audit Trail</h3>
      <p>Every transaction, every action is logged with timestamps. Complete transparency for treasurers and members alike.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon" style="background:#fce7f3;color:#9f1239"><i class="bi bi-chat-dots-fill"></i></div>
      <h3>Group Chat</h3>
      <p>Built-in messaging keeps your group communicating in one place. No more chasing messages on WhatsApp.</p>
    </div>
  </div>
</section>

<!-- ══════ HOW IT WORKS ══════ -->
<section class="how-section" id="how">
  <div style="max-width:1200px;margin:0 auto">
    <div class="section-head">
      <span class="section-tag">How It Works</span>
      <h2 class="section-title">Four simple steps to start saving.</h2>
      <p class="section-sub">From signup to your first payout in less than 10 minutes.</p>
    </div>
    <div class="steps-grid">
      <div class="step-card">
        <div class="step-num">1</div>
        <h4>Create your group</h4>
        <p>Set the contribution amount, frequency, and rotation order. Takes 2 minutes.</p>
      </div>
      <div class="step-card">
        <div class="step-num">2</div>
        <h4>Invite members</h4>
        <p>Share a link, or add their phone numbers. They get an SMS to join.</p>
      </div>
      <div class="step-card">
        <div class="step-num">3</div>
        <h4>Members contribute</h4>
        <p>Each round, members pay via MoMo, USSD, or cash. System tracks everything.</p>
      </div>
      <div class="step-card">
        <div class="step-num">4</div>
        <h4>Auto payout</h4>
        <p>When all contributions are in, payout is sent directly to the recipient's MoMo.</p>
      </div>
    </div>
  </div>
</section>

<!-- ══════ STATS ══════ -->
<section class="stats-section">
  <div class="stats-grid">
    <div>
      <div class="stat-num">14+</div>
      <div class="stat-lbl">Features Built</div>
    </div>
    <div>
      <div class="stat-num">4</div>
      <div class="stat-lbl">User Roles</div>
    </div>
    <div>
      <div class="stat-num">100%</div>
      <div class="stat-lbl">Transparent</div>
    </div>
    <div>
      <div class="stat-num">24/7</div>
      <div class="stat-lbl">USSD Access</div>
    </div>
  </div>
</section>

<!-- ══════ TESTIMONIALS ══════ -->
<section class="section" id="testimonials">
  <div class="section-head">
    <span class="section-tag">Real Stories</span>
    <h2 class="section-title">Loved by Susu groups across Ghana.</h2>
    <p class="section-sub">From Kejetia to Madina, hear from real members and treasurers.</p>
  </div>
  <div class="testimonials-grid">
    <div class="testimonial-card">
      <p class="testimonial-text">"I used to lose track of who paid and who didn't. Now everyone can see their contributions and there are no more disputes. This system has saved my Susu group."</p>
      <div class="testimonial-author">
        <div class="testimonial-avatar">AO</div>
        <div>
          <div class="testimonial-name">Akua Owusu</div>
          <div class="testimonial-role">Treasurer · Kejetia Market</div>
        </div>
      </div>
    </div>
    <div class="testimonial-card">
      <p class="testimonial-text">"I don't have a smartphone but I can still join my office Susu using USSD. The system sends me SMS when my contribution is due. Very convenient."</p>
      <div class="testimonial-author">
        <div class="testimonial-avatar">KM</div>
        <div>
          <div class="testimonial-name">Kofi Mensah</div>
          <div class="testimonial-role">Member · Tamale</div>
        </div>
      </div>
    </div>
    <div class="testimonial-card">
      <p class="testimonial-text">"As a Susu collector, I now spend half the time on paperwork. Everything is digital. My members trust me more because they can verify their balance anytime."</p>
      <div class="testimonial-author">
        <div class="testimonial-avatar">YD</div>
        <div>
          <div class="testimonial-name">Yaa Darko</div>
          <div class="testimonial-role">Collector · Madina Market</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════ FINAL CTA ══════ -->
<section class="cta-section">
  <?php if($loggedIn): ?>
    <h2>Welcome back, <?=e(explode(' ',$userName)[0])?>! 👋</h2>
    <p>Ready to continue managing your Susu groups? Your dashboard is just one click away.</p>
    <a href="<?=APP_URL?>/dashboard/" class="btn-primary">
      <i class="bi bi-grid-1x2-fill"></i> Open Dashboard
    </a>
  <?php else: ?>
    <h2>Ready to transform your Susu group?</h2>
    <p>Join hundreds of groups already saving smarter with Susu Connect. Free to start, no credit card required.</p>
    <a href="<?=APP_URL?>/auth/signup.php" class="btn-primary">
      Create Your Free Account <i class="bi bi-arrow-right"></i>
    </a>
  <?php endif; ?>
</section>

<!-- ══════ FOOTER ══════ -->
<footer class="footer">
  <div class="footer-brand">
    <img src="<?=APP_URL?>/assets/images/logo.png" alt="<?=APP_NAME?>">
    <span class="footer-brand-text"><?=APP_NAME?></span>
  </div>
  <p class="footer-text">A capstone project by BANLEMAN ORLANDO DANUAMAN, Department of Computer Science, Kumasi Technical University. Built with PHP, MySQL, and a deep understanding of how Ghanaian Susu groups actually work.</p>
  <div class="footer-bottom">
    © <?=date('Y')?> <?=APP_NAME?> · Made in Ghana 🇬🇭
  </div>
</footer>

<script>
// Navbar scroll effect
window.addEventListener('scroll', () => {
  const nav = document.querySelector('.navbar');
  if (window.scrollY > 50) {
    nav.style.boxShadow = '0 2px 20px rgba(0,0,0,.05)';
  } else {
    nav.style.boxShadow = 'none';
  }
});
</script>
</body>
</html>
