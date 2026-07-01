<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/db.php';
if(isset($_SESSION['user'])){header('Location:'.APP_URL.'/dashboard/');exit;}
$errors=[];$old=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $old=$_POST;
  $fn=trim($_POST['full_name']??'');$phone=trim($_POST['phone']??'');
  $role=$_POST['role']??'MEMBER';$pw=$_POST['password']??'';$pw2=$_POST['password2']??'';
  if(!$fn)$errors[]='Full name is required.';
  if(strlen($pw)<6)$errors[]='Password must be at least 6 characters.';
  if($pw!==$pw2)$errors[]='Passwords do not match.';
  try{$phone=normalize_phone($phone);}catch(InvalidArgumentException){$errors[]='Enter a valid Ghana phone number (e.g. 0244 123 456).';}
  if(empty($errors)){
    $s=db()->prepare('SELECT id FROM users WHERE phone=?');$s->execute([$phone]);
    if($s->fetch())$errors[]='An account with this phone number already exists.';
  }
  if(empty($errors)){
    $hash=password_hash($pw,PASSWORD_DEFAULT);$code=gen_member_code();$net=detect_network($phone);
    db()->prepare('INSERT INTO users(phone,full_name,password,role,network,member_code)VALUES(?,?,?,?,?,?)')->execute([$phone,$fn,$hash,$role,$net,$code]);
    $id=db()->lastInsertId();
    $_SESSION['user']=['id'=>$id,'phone'=>$phone,'full_name'=>$fn,'role'=>$role,'network'=>$net,'member_code'=>$code];
    flash('success',"Welcome, {$fn}! Your member code is {$code}. You are now part of Susu Connect.");
    header('Location:'.APP_URL.'/welcome.php');exit;
  }
}
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create account — <?=APP_NAME?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/style.css">
</head><body>
<div class="auth-wrap">
  <div class="auth-left">
    <div>
      <div style="display:flex;align-items:center;gap:11px">
        <img src="<?=APP_URL?>/assets/images/logo.png" alt="<?=APP_NAME?>" style="width:44px;height:44px;border-radius:11px;background:#fff;padding:3px;object-fit:contain">
        <div><div style="color:#fff;font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:800"><?=APP_NAME?></div></div>
      </div>
      <div class="auth-headline">Join your<br>Susu group.</div>
      <div class="auth-sub">Register with your Ghana MoMo number and start saving with your group today.</div>

      <div class="auth-illustration">
        <svg viewBox="0 0 680 480" xmlns="http://www.w3.org/2000/svg" style="width:100%;height:auto">
          <ellipse cx="340" cy="430" rx="290" ry="34" fill="#0F5C32"/>
          <g class="susu-pot">
            <ellipse cx="340" cy="372" rx="120" ry="30" fill="#1F7A45"/>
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
          <g class="susu-trader susu-t1">
            <ellipse cx="150" cy="412" rx="44" ry="9" fill="#0A4526"/>
            <path d="M126 360 Q126 326 150 326 Q174 326 174 360 L170 404 L130 404 Z" fill="#E24B4A"/>
            <rect x="135" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
            <rect x="153" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
            <circle cx="150" cy="300" r="26" fill="#8A5A2B"/>
            <path d="M124 296 Q124 270 150 270 Q176 270 176 296 Q176 286 150 286 Q124 286 124 296 Z" fill="#1A1A1A"/>
            <path d="M150 326 Q150 326 186 312" stroke="#E24B4A" stroke-width="15" stroke-linecap="round" fill="none"/>
            <circle cx="192" cy="306" r="9" fill="#8A5A2B"/>
            <circle cx="200" cy="300" r="10" fill="#FFE9A8"/><text x="200" y="305" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="11" font-weight="800" fill="#9A6606">&#8373;</text>
          </g>
          <g class="susu-trader susu-t2">
            <ellipse cx="530" cy="412" rx="44" ry="9" fill="#0A4526"/>
            <path d="M506 360 Q506 326 530 326 Q554 326 554 360 L550 404 L510 404 Z" fill="#185FA5"/>
            <rect x="515" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
            <rect x="533" y="398" width="14" height="20" rx="5" fill="#3D2A1A"/>
            <circle cx="530" cy="300" r="26" fill="#A56A38"/>
            <path d="M504 302 Q500 268 530 268 Q560 268 556 302 Q556 290 530 288 Q508 290 504 302 Z" fill="#2A1A0A"/>
            <path d="M530 326 Q530 326 494 312" stroke="#185FA5" stroke-width="15" stroke-linecap="round" fill="none"/>
            <circle cx="488" cy="306" r="9" fill="#A56A38"/>
            <circle cx="480" cy="300" r="10" fill="#FFE9A8"/><text x="480" y="305" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="11" font-weight="800" fill="#9A6606">&#8373;</text>
          </g>
          <g class="susu-trader susu-t3">
            <ellipse cx="250" cy="430" rx="40" ry="8" fill="#0A4526"/>
            <path d="M228 388 Q228 356 250 356 Q272 356 272 388 L268 424 L232 424 Z" fill="#5DCAA5"/>
            <rect x="236" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
            <rect x="252" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
            <circle cx="250" cy="334" r="24" fill="#7A4E28"/>
            <path d="M226 332 Q224 304 250 304 Q276 304 274 332 Q274 320 250 318 Q230 320 226 332 Z" fill="#1A1A1A"/>
            <path d="M250 356 Q250 356 282 346" stroke="#5DCAA5" stroke-width="14" stroke-linecap="round" fill="none"/>
            <circle cx="288" cy="342" r="8" fill="#7A4E28"/>
          </g>
          <g class="susu-trader susu-t4">
            <ellipse cx="430" cy="430" rx="40" ry="8" fill="#0A4526"/>
            <path d="M408 388 Q408 356 430 356 Q452 356 452 388 L448 424 L412 424 Z" fill="#7F77DD"/>
            <rect x="416" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
            <rect x="432" y="418" width="13" height="18" rx="5" fill="#3D2A1A"/>
            <circle cx="430" cy="334" r="24" fill="#96632F"/>
            <path d="M406 336 Q402 306 430 306 Q458 306 454 336 Q454 322 430 320 Q410 322 406 336 Z" fill="#241608"/>
            <path d="M430 356 Q430 356 398 346" stroke="#7F77DD" stroke-width="14" stroke-linecap="round" fill="none"/>
            <circle cx="392" cy="342" r="8" fill="#96632F"/>
          </g>
          <g class="susu-coin susu-c1"><circle cx="250" cy="210" r="13" fill="#FFD66B"/><text x="250" y="215" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="13" font-weight="800" fill="#9A6606">&#8373;</text></g>
          <g class="susu-coin susu-c2"><circle cx="340" cy="180" r="15" fill="#FFD66B"/><text x="340" y="186" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="15" font-weight="800" fill="#9A6606">&#8373;</text></g>
          <g class="susu-coin susu-c3"><circle cx="430" cy="210" r="13" fill="#FFD66B"/><text x="430" y="215" text-anchor="middle" font-family="'Plus Jakarta Sans',sans-serif" font-size="13" font-weight="800" fill="#9A6606">&#8373;</text></g>
          <circle cx="150" cy="150" r="6" fill="#2E9E63"/>
          <circle cx="540" cy="160" r="7" fill="#2E9E63"/>
          <circle cx="600" cy="240" r="5" fill="#2E9E63"/>
          <circle cx="90" cy="230" r="5" fill="#2E9E63"/>
        </svg>
      </div>
    </div>
    <div class="auth-footer-text">Capstone Project · Ghana</div>
  </div>
  <div class="auth-right">
    <div class="auth-card">
      <div class="auth-card-title">Create your account</div>
      <div class="auth-card-sub">Join and start managing your Susu savings group.</div>
      <?php foreach($errors as $e): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i><span><?=e($e)?></span></div><?php endforeach; ?>
      <form method="post">
        <div class="form-group">
          <label class="form-label">Full Name <span class="req">*</span></label>
          <input type="text" name="full_name" class="form-control" value="<?=e($old['full_name']??'')?>" placeholder="e.g. Ama Owusu" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number (MoMo) <span class="req">*</span></label>
          <div class="input-group"><span class="input-pfx">🇬🇭</span><input type="tel" name="phone" class="form-control" value="<?=e($old['phone']??'')?>" placeholder="0244 123 456" required></div>
          <p class="form-hint">This must be your active Mobile Money number.</p>
        </div>
        <div class="form-group">
          <label class="form-label">I am a&hellip;</label>
          <select name="role" class="form-select">
            <option value="MEMBER" <?=($old['role']??'')==='MEMBER'?'selected':''?>>Group Member</option>
            <option value="TREASURER" <?=($old['role']??'')==='TREASURER'?'selected':''?>>Group Treasurer</option>
            <option value="COLLECTOR" <?=($old['role']??'')==='COLLECTOR'?'selected':''?>>Susu Collector</option>
            <option value="ADMIN" <?=($old['role']??'')==='ADMIN'?'selected':''?>>System Administrator</option>
          </select>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px">
          <div class="form-group" style="margin:0">
            <label class="form-label">Password <span class="req">*</span></label>
            <input type="password" name="password" class="form-control" placeholder="Min. 6 chars" required>
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="password2" class="form-control" placeholder="Repeat" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg"><i class="bi bi-person-check-fill"></i>Create Account</button>
      </form>
      <div class="auth-divider"><span>Already have an account?</span></div>
      <div style="text-align:center"><a href="<?=APP_URL?>/auth/login.php" class="auth-link">Sign in instead</a></div>
    </div>
  </div>
</div>
<script src="<?=APP_URL?>/assets/js/app.js"></script>
</body></html>
