<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/db.php';
if(isset($_SESSION['user'])){ header('Location:'.APP_URL.'/dashboard/'); exit; }

$step   = $_SESSION['pw_reset_step'] ?? 1;
$errors = [];
$success = '';

// ── STEP 1: Enter phone number ──────────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['step']) && $_POST['step']==='1'){
    $phone = trim($_POST['phone'] ?? '');
    try {
        $phone = normalize_phone($phone);
    } catch(InvalidArgumentException $e){
        $errors[] = 'Please enter a valid Ghana phone number (e.g. 0244 123 456).';
    }
    if(empty($errors)){
        $stmt = db()->prepare('SELECT id, full_name FROM users WHERE phone=? AND is_active=1');
        $stmt->execute([$phone]);
        $found = $stmt->fetch();
        if($found){
            $_SESSION['pw_reset_phone'] = $phone;
            $_SESSION['pw_reset_name']  = $found['full_name'];
            $_SESSION['pw_reset_step']  = 2;
            header('Location:'.$_SERVER['REQUEST_URI']); exit;
        } else {
            $errors[] = 'No active account found with that phone number. Please check and try again.';
        }
    }
}

// ── STEP 2: Enter new password ──────────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['step']) && $_POST['step']==='2'){
    $newPass  = $_POST['new_password']  ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    if(strlen($newPass) < 6){
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if($newPass !== $confirm){
        $errors[] = 'Passwords do not match. Please try again.';
    }
    if(empty($errors)){
        $hash  = password_hash($newPass, PASSWORD_DEFAULT);
        $phone = $_SESSION['pw_reset_phone'];
        db()->prepare('UPDATE users SET password=? WHERE phone=?')->execute([$hash, $phone]);
        audit('PASSWORD_RESET', 'Password reset for phone: '.$phone);
        // Clear reset session
        unset($_SESSION['pw_reset_step'], $_SESSION['pw_reset_phone'], $_SESSION['pw_reset_name']);
        flash('success', 'Password reset successfully! Please log in with your new password.');
        header('Location:'.APP_URL.'/auth/login.php'); exit;
    }
}

// Cancel reset
if(isset($_GET['cancel'])){
    unset($_SESSION['pw_reset_step'], $_SESSION['pw_reset_phone'], $_SESSION['pw_reset_name']);
    header('Location:'.APP_URL.'/auth/login.php'); exit;
}

$step = $_SESSION['pw_reset_step'] ?? 1;
$name = $_SESSION['pw_reset_name'] ?? '';
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password — <?=APP_NAME?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css">
</head><body>

<div class="auth-wrap">
  <div class="auth-left">
    <div>
      <div style="display:flex;align-items:center;gap:11px;margin-bottom:32px">
        <img src="<?=APP_URL?>/assets/images/logo.png" alt="<?=APP_NAME?>" style="width:44px;height:44px;border-radius:11px;background:#fff;padding:3px;object-fit:contain">
        <div style="color:#fff;font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:800"><?=APP_NAME?></div>
      </div>
      <div class="auth-headline">Reset your<br>password.</div>
      <div class="auth-sub">
        <?php if($step===1): ?>
          Enter your registered Ghana MoMo phone number and we will let you create a new password.
        <?php else: ?>
          Hi <strong style="color:#fff"><?=e($name)?></strong>, choose a strong new password for your account.
        <?php endif; ?>
      </div>

      <!-- Progress indicator -->
      <div style="display:flex;align-items:center;gap:10px;margin-top:32px">
        <div style="display:flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:<?=$step>=1?'#22c55e':'rgba(255,255,255,.2)'?>;color:#fff;font-family:'Plus Jakarta Sans';font-weight:800;font-size:14px">1</div>
        <div style="flex:1;height:2px;background:<?=$step>=2?'#22c55e':'rgba(255,255,255,.2)'?>"></div>
        <div style="display:flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:<?=$step>=2?'#22c55e':'rgba(255,255,255,.2)'?>;color:#fff;font-family:'Plus Jakarta Sans';font-weight:800;font-size:14px">2</div>
        <div style="flex:1;height:2px;background:rgba(255,255,255,.2)"></div>
        <div style="display:flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.2);color:rgba(255,255,255,.5);font-family:'Plus Jakarta Sans';font-weight:800;font-size:14px">✓</div>
      </div>
      <div style="display:flex;justify-content:space-between;margin-top:6px">
        <div style="font-size:11px;color:rgba(255,255,255,.5)">Verify phone</div>
        <div style="font-size:11px;color:rgba(255,255,255,.5);margin-right:4px">New password</div>
        <div style="font-size:11px;color:rgba(255,255,255,.5)">Done</div>
      </div>
    </div>
    <div class="auth-footer-text">Capstone Project · Ghana</div>
  </div>

  <div class="auth-right">
    <div class="auth-card">

      <?php if($step===1): ?>
      <!-- ── Step 1: Phone number ── -->
      <div class="auth-card-title">
        <i class="bi bi-phone-fill" style="color:#1a6e3a;margin-right:8px"></i>Verify Your Phone
      </div>
      <div class="auth-card-sub">Enter the phone number linked to your Susu Connect account.</div>

      <?php foreach($errors as $e): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i><span><?=e($e)?></span></div>
      <?php endforeach; ?>

      <form method="post" autocomplete="off">
        <input type="hidden" name="step" value="1">
        <div class="form-group">
          <label class="form-label">Phone Number (MoMo) <span class="req">*</span></label>
          <div style="display:flex;align-items:center;gap:0">
            <span style="background:#f1f5f9;border:1.5px solid #e2e8f0;border-right:none;padding:0 14px;height:48px;display:flex;align-items:center;border-radius:10px 0 0 10px;font-weight:700;font-size:13px;color:#64748b">GH</span>
            <input type="tel" name="phone" class="form-control" placeholder="0244 123 456" required autofocus
              style="border-radius:0 10px 10px 0;border-left:none"
              value="<?=e($_POST['phone']??'')?>">
          </div>
          <div class="form-text">Enter your registered Ghana mobile number.</div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px">
          <i class="bi bi-arrow-right-circle-fill"></i> Continue
        </button>
      </form>

      <?php else: ?>
      <!-- ── Step 2: New password ── -->
      <div class="auth-card-title">
        <i class="bi bi-shield-lock-fill" style="color:#1a6e3a;margin-right:8px"></i>Create New Password
      </div>
      <div class="auth-card-sub">Choose a strong password for <strong><?=e($name)?></strong>.</div>

      <?php foreach($errors as $e): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i><span><?=e($e)?></span></div>
      <?php endforeach; ?>

      <form method="post" autocomplete="off">
        <input type="hidden" name="step" value="2">
        <div class="form-group">
          <label class="form-label">New Password <span class="req">*</span></label>
          <div style="position:relative">
            <input type="password" name="new_password" id="newPwd" class="form-control" placeholder="Minimum 6 characters" required autofocus style="padding-right:44px">
            <button type="button" onclick="togglePwd('newPwd','eyeNew')" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#94a3b8;cursor:pointer;font-size:16px"><i class="bi bi-eye-fill" id="eyeNew"></i></button>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm New Password <span class="req">*</span></label>
          <div style="position:relative">
            <input type="password" name="confirm_password" id="confPwd" class="form-control" placeholder="Repeat your new password" required style="padding-right:44px">
            <button type="button" onclick="togglePwd('confPwd','eyeConf')" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#94a3b8;cursor:pointer;font-size:16px"><i class="bi bi-eye-fill" id="eyeConf"></i></button>
          </div>
        </div>

        <!-- Password strength indicator -->
        <div style="margin-bottom:18px">
          <div style="display:flex;gap:4px;margin-bottom:4px">
            <div class="pwd-bar" id="bar1"></div>
            <div class="pwd-bar" id="bar2"></div>
            <div class="pwd-bar" id="bar3"></div>
            <div class="pwd-bar" id="bar4"></div>
          </div>
          <div id="pwdLabel" style="font-size:12px;color:#94a3b8"></div>
        </div>

        <button type="submit" class="btn btn-primary btn-full btn-lg">
          <i class="bi bi-check-circle-fill"></i> Reset Password
        </button>
      </form>
      <?php endif; ?>

      <div style="text-align:center;margin-top:16px">
        <a href="?cancel=1" class="auth-link" style="font-size:13px;color:#94a3b8">
          <i class="bi bi-arrow-left"></i> Back to Login
        </a>
      </div>

    </div>
  </div>
</div>

<style>
.pwd-bar{flex:1;height:4px;border-radius:999px;background:#e2e8f0;transition:background .3s}
</style>

<script>
function togglePwd(id, iconId){
  const f = document.getElementById(id);
  const ico = document.getElementById(iconId);
  if(f.type==='password'){ f.type='text'; ico.className='bi bi-eye-slash-fill'; }
  else { f.type='password'; ico.className='bi bi-eye-fill'; }
}

// Password strength
const pwd = document.getElementById('newPwd');
if(pwd){
  pwd.addEventListener('input', function(){
    const v = this.value;
    let score = 0;
    if(v.length >= 6) score++;
    if(v.length >= 10) score++;
    if(/[A-Z]/.test(v) && /[0-9]/.test(v)) score++;
    if(/[^A-Za-z0-9]/.test(v)) score++;
    const colors = ['','#ef4444','#f97316','#22c55e','#16a34a'];
    const labels = ['','Weak','Fair','Good','Strong'];
    for(let i=1;i<=4;i++){
      document.getElementById('bar'+i).style.background = i<=score ? colors[score] : '#e2e8f0';
    }
    document.getElementById('pwdLabel').textContent = v.length>0 ? labels[score]||'Weak' : '';
    document.getElementById('pwdLabel').style.color = colors[score]||'#94a3b8';
  });
}
</script>
<script src="<?=APP_URL?>/assets/js/app.js"></script>
</body></html>
