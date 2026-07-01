<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];

// ── POST processing BEFORE any HTML ──────────────────────
if($_SERVER['REQUEST_METHOD']==='POST'){
    $fn  = trim($_POST['full_name']??'');
    $pw  = $_POST['password']??'';
    $pw2 = $_POST['password2']??'';

    // Profile picture upload — wrapped in try/catch
    if(!empty($_FILES['profile_pic']['name'])){
        $ext = strtolower(pathinfo($_FILES['profile_pic']['name'],PATHINFO_EXTENSION));
        if(in_array($ext,['jpg','jpeg','png','gif','webp']) && $_FILES['profile_pic']['size'] <= 2*1024*1024){
            $dir = __DIR__.'/../uploads/avatars/';
            if(!is_dir($dir)) mkdir($dir,0755,true);
            $fname = 'avatar_'.$uid.'_'.time().'.'.$ext;
            if(move_uploaded_file($_FILES['profile_pic']['tmp_name'],$dir.$fname)){
                try{
                    db()->prepare("UPDATE users SET profile_pic=? WHERE id=?")
                       ->execute(['uploads/avatars/'.$fname, $uid]);
                    $_SESSION['user']['profile_pic'] = 'uploads/avatars/'.$fname;
                }catch(Exception $e){
                    // profile_pic column may not exist — ignore silently
                }
            }
        }
    }

    if($pw && strlen($pw)<6){
        flash('danger','Password must be at least 6 characters.');
        header('Location:'.$_SERVER['REQUEST_URI']); exit;
    }
    if($pw && $pw!==$pw2){
        flash('danger','Passwords do not match.');
        header('Location:'.$_SERVER['REQUEST_URI']); exit;
    }

    $updates=[]; $params=[];
    if($fn && $fn!==$u['full_name']){ $updates[]="full_name=?"; $params[]=$fn; }
    if($pw){ $updates[]="password=?"; $params[]=password_hash($pw,PASSWORD_DEFAULT); }
    if($updates){
        $params[]=$uid;
        db()->prepare("UPDATE users SET ".implode(',',$updates)." WHERE id=?")->execute($params);
        if($fn) $_SESSION['user']['full_name']=$fn;
    }
    flash('success','Profile updated successfully.');
    header('Location:'.$_SERVER['REQUEST_URI']); exit;
}

// ── Fetch data ────────────────────────────────────────────
$u = current_user();
try{
    $s=db()->prepare("SELECT COUNT(*) FROM memberships WHERE user_id=? AND is_active=1");$s->execute([$uid]);$gc=$s->fetchColumn();
    $s=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE member_id=? AND status='CONFIRMED'");$s->execute([$uid]);$tp=$s->fetchColumn();
    $s=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payouts WHERE recipient_id=? AND status='COMPLETED'");$s->execute([$uid]);$tr=$s->fetchColumn();
}catch(Exception $e){ $gc=$tp=$tr=0; }

// Safe profile_pic read — won't crash if column missing
$picPath = '';
try{
    $s=db()->prepare("SELECT profile_pic FROM users WHERE id=?");
    $s->execute([$uid]); $row=$s->fetch();
    $picPath = $row['profile_pic']??'';
}catch(Exception $e){ $picPath=''; }

$curLang  = $_SESSION['lang']??'en';
$pageTitle = 'My Profile';
$pageKey   = 'profile';
require __DIR__.'/inc/mp_layout.php';
?>

<div class="mp-page-hdr mp-fu1">
  <h1>My Profile</h1>
  <p>Manage your account details and password.</p>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;align-items:start" class="mp-fu2">

  <!-- ── Identity Card ─────────────────────────────────── -->
  <div>
    <div class="mp-card mp-mb">
      <div style="background:linear-gradient(135deg,#412402,#633806);padding:28px 20px;text-align:center">
        <!-- Avatar -->
        <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#EF9F27,#412402);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:800;color:#fff;font-family:var(--fh);margin:0 auto 12px;border:3px solid rgba(255,255,255,.2);overflow:hidden">
          <?php if($picPath && file_exists(__DIR__.'/../'.ltrim($picPath,'/'))): ?>
          <img src="<?=APP_URL.'/'.e(ltrim($picPath,'/'))?>" style="width:100%;height:100%;object-fit:cover" alt="avatar">
          <?php else: echo strtoupper(substr($u['full_name'],0,1)); endif; ?>
        </div>
        <div style="color:#fff;font-family:var(--fh);font-weight:800;font-size:17px;margin-bottom:3px"><?=e($u['full_name'])?></div>
        <div style="color:rgba(255,255,255,.6);font-size:12px"><?=e($u['phone'])?></div>
        <div style="margin-top:10px;display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
          <span style="background:rgba(255,255,255,.12);color:#fff;padding:3px 10px;border-radius:999px;font-size:10.5px;font-weight:700">MEMBER</span>
          <span style="background:rgba(239,159,39,.2);color:#FAC775;padding:3px 10px;border-radius:999px;font-size:10.5px;font-weight:700"><?=e($u['network'])?></span>
        </div>
      </div>
      <!-- Info rows -->
      <div style="padding:4px 0">
        <?php foreach([
          ['Member Code', $u['member_code'],   'code'],
          ['Groups',      $gc,                 ''],
          ['Total Saved', money($tp),          'green'],
          ['Received',    money($tr),          'amber'],
        ] as $row): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 18px;border-bottom:1px solid #f3f4f6">
          <span style="font-size:12px;color:#9ca3af;font-weight:600"><?=$row[0]?></span>
          <?php if($row[2]==='code'): ?>
            <span class="mp-code"><?=e($row[1])?></span>
          <?php elseif($row[2]==='green'): ?>
            <span style="font-weight:700;font-size:13px;color:#059669"><?=$row[1]?></span>
          <?php elseif($row[2]==='amber'): ?>
            <span style="font-weight:700;font-size:13px;color:#BA7517"><?=$row[1]?></span>
          <?php else: ?>
            <span style="font-weight:700;font-size:13px"><?=$row[1]?></span>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 18px">
          <span style="font-size:12px;color:#9ca3af;font-weight:600">Language</span>
          <a href="<?=APP_URL?>/auth/lang.php" class="mp-btn mp-btn-outline mp-btn-sm">
            <i class="bi bi-translate"></i><?=$curLang==='tw'?'🇬🇭 Twi':'🇬🇧 English'?>
          </a>
        </div>
      </div>
    </div>

    <!-- Security card -->
    <div class="mp-card">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-shield-check"></i>Security</div></div>
      <div class="mp-card-body">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
          <i class="bi bi-check-circle-fill" style="color:#EF9F27;font-size:18px"></i>
          <span style="font-size:13.5px;color:#374151">Password protected</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
          <i class="bi bi-check-circle-fill" style="color:#EF9F27;font-size:18px"></i>
          <span style="font-size:13.5px;color:#374151">Session secured</span>
        </div>
        <div style="font-size:11.5px;color:#9ca3af;margin-top:10px">
          Last visit: <?=date('M j, Y g:ia')?>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Edit Form ──────────────────────────────────────── -->
  <div class="mp-card">
    <div class="mp-card-header">
      <div class="mp-card-title"><i class="bi bi-pencil-square"></i>Edit Profile</div>
    </div>
    <div class="mp-card-body">
      <form method="post" enctype="multipart/form-data">

        <!-- Profile picture -->
        <div class="mp-form-group">
          <label class="mp-label">Profile Picture</label>
          <div style="display:flex;align-items:center;gap:14px">
            <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#EF9F27,#412402);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;color:#fff;overflow:hidden;flex-shrink:0">
              <?php if($picPath && file_exists(__DIR__.'/../'.ltrim($picPath,'/'))): ?>
              <img src="<?=APP_URL.'/'.e(ltrim($picPath,'/'))?>" style="width:100%;height:100%;object-fit:cover">
              <?php else: echo strtoupper(substr($u['full_name'],0,1)); endif; ?>
            </div>
            <div>
              <input type="file" name="profile_pic" accept="image/*" style="font-size:13px;color:#6b7280">
              <p class="mp-hint">JPG, PNG or GIF · Max 2MB</p>
            </div>
          </div>
        </div>

        <div class="mp-divider"></div>

        <div class="mp-form-group">
          <label class="mp-label">Full Name</label>
          <input type="text" name="full_name" class="mp-input" value="<?=e($u['full_name'])?>" required>
        </div>
        <div class="mp-form-group">
          <label class="mp-label">Phone Number <span style="color:#9ca3af;font-weight:400">(cannot change)</span></label>
          <input type="text" class="mp-input" value="<?=e($u['phone'])?>" disabled style="background:#f9fafb;color:#9ca3af">
        </div>

        <div class="mp-divider"></div>
        <div style="font-family:var(--fh);font-size:13px;font-weight:700;color:#6b7280;margin-bottom:14px">
          Change Password <span style="font-weight:400">(leave blank to keep current)</span>
        </div>
        <div class="mp-g2">
          <div class="mp-form-group" style="margin:0">
            <label class="mp-label">New Password</label>
            <input type="password" name="password" class="mp-input" placeholder="Min. 6 characters">
          </div>
          <div class="mp-form-group" style="margin:0">
            <label class="mp-label">Confirm Password</label>
            <input type="password" name="password2" class="mp-input" placeholder="Repeat">
          </div>
        </div>

        <div style="margin-top:24px;display:flex;gap:10px">
          <button type="submit" class="mp-btn mp-btn-primary" style="padding:14px 28px;font-size:15px;font-weight:800">
            <i class="bi bi-check-circle-fill" style="font-size:17px"></i>Save Changes
          </button>
          <a href="<?=APP_URL?>/member_portal/" class="mp-btn mp-btn-ghost">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__.'/inc/mp_end.php'; ?>
