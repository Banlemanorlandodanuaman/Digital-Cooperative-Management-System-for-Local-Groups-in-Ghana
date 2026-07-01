<?php
// ── No HTML output before this point ─────────────────────
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';

// Already logged in → go to correct portal
if(isset($_SESSION['user'])){
    $r = $_SESSION['user']['role'] ?? 'MEMBER';
    header('Location:'.APP_URL.($r==='MEMBER'?'/member_portal/':'/dashboard/'));
    exit;
}

$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $phone    = trim($_POST['phone']    ?? '');
    $password = trim($_POST['password'] ?? '');
    try{
        $phone = normalize_phone($phone);
        $s = db()->prepare('SELECT * FROM users WHERE phone=? AND is_active=1');
        $s->execute([$phone]);
        $u = $s->fetch();
        if($u && password_verify($password, $u['password'])){
            // Save session
            $_SESSION['user'] = [
                'id'          => $u['id'],
                'phone'       => $u['phone'],
                'full_name'   => $u['full_name'],
                'role'        => $u['role'],
                'network'     => $u['network'],
                'member_code' => $u['member_code'],
                'profile_pic' => $u['profile_pic'] ?? '',
            ];
            // Update last login silently
            try{ db()->prepare('UPDATE users SET last_login=NOW() WHERE id=?')->execute([$u['id']]); }catch(Exception $e){}
            // Audit log silently
            try{ if(function_exists('audit')) audit('LOGIN','User logged in'); }catch(Exception $e){}
            // ── Route by role ─────────────────────────────────
            $dest = $u['role']==='MEMBER' ? '/member_portal/' : '/dashboard/';
            header('Location:'.APP_URL.$dest);
            exit;
        }
        $error = 'Invalid phone number or password. Please try again.';
    }catch(InvalidArgumentException $e){
        $error = 'Enter a valid Ghana phone number (e.g. 0244 123 456).';
    }catch(Exception $e){
        // DEBUG — show the REAL error instead of hiding it
        $error = 'DEBUG: '.$e->getMessage().' | File: '.$e->getFile().' | Line: '.$e->getLine();
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign In — <?=APP_NAME?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-left">
    <div>
      <!-- Logo -->
      <div style="display:flex;align-items:center;gap:11px;margin-bottom:32px">
        <?php
        $_lp = __DIR__.'/../assets/images/logo.png';
        if(file_exists($_lp)):
          $_ld = base64_encode(file_get_contents($_lp));
        ?><img src="data:image/png;base64,<?=$_ld?>" alt="logo"
               style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,.2);background:#fff;padding:2px"><?php
        else: ?><div style="width:48px;height:48px;background:#EF9F27;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:24px">🐷</div><?php endif; ?>
        <div>
          <div style="color:#fff;font-family:'Plus Jakarta Sans',sans-serif;font-size:17px;font-weight:800"><?=APP_NAME?></div>
          <div style="color:rgba(255,255,255,.35);font-size:10.5px">Digital Cooperative</div>
        </div>
      </div>
      <div class="auth-headline">Save together,<br>grow together.</div>
      <div class="auth-sub">The modern way to manage your Susu savings group — transparent, automated, and always on time.</div>
      <div class="auth-features">
        <?php foreach([
          ['bi-phone',        'Pay contributions via MTN MoMo'],
          ['bi-arrow-repeat', 'Automatic rotation & payout scheduling'],
          ['bi-shield-check', 'Full audit trail for every transaction'],
          ['bi-telephone',    'USSD access for any feature phone'],
        ] as $f): ?>
        <div class="auth-feat">
          <div class="auth-feat-icon"><i class="bi <?=$f[0]?>"></i></div>
          <span class="auth-feat-text"><?=$f[1]?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="auth-footer-text">Capstone Project · KsTU Ghana <?=date('Y')?></div>
  </div>

  <div class="auth-right">
    <div class="auth-card">
      <div class="auth-card-title">Welcome back</div>
      <div class="auth-card-sub">Sign in with your registered Ghana phone number.</div>

      <?php if($error): ?>
      <div class="alert alert-danger" style="margin-bottom:20px">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span><?=e($error)?></span>
      </div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Phone Number</label>
          <div class="input-group">
            <span class="input-pfx">🇬🇭</span>
            <input type="tel" name="phone" class="form-control"
                   style="padding:13px 14px;font-size:15px"
                   placeholder="0244 123 456"
                   value="<?=e($_POST['phone']??'')?>"
                   required autofocus>
          </div>
        </div>
        <div class="form-group" style="margin-bottom:28px">
          <label class="form-label" style="font-size:14px;font-weight:700">Password</label>
          <input type="password" name="password" class="form-control"
                 style="padding:13px 14px;font-size:15px"
                 placeholder="Enter your password" required>
        </div>

        <!-- data-no-load prevents JS from touching this button at all -->
        <button type="submit"
                class="btn btn-primary btn-full"
                data-no-load
                style="padding:16px 24px;font-size:16px;font-weight:800;border-radius:12px;display:flex;align-items:center;justify-content:center;gap:10px">
          <i class="bi bi-arrow-right-circle-fill" style="font-size:18px"></i>
          Sign In
        </button>
      </form>

      <div style="text-align:center;margin-top:14px">
        <a href="<?=APP_URL?>/auth/forgot_password.php"
           style="font-size:13px;color:#64748b;text-decoration:none">
          <i class="bi bi-lock-fill"></i> Forgot your password?
        </a>
      </div>
      <div class="auth-divider"><span>New to <?=APP_NAME?>?</span></div>
      <div style="text-align:center">
        <a href="<?=APP_URL?>/auth/signup.php" class="auth-link">Create a free account</a>
      </div>
    </div>
  </div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js"></script>
</body>
</html>
