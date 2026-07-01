<?php
// ── STEP 1: Load config — NO HTML output yet ─────────────
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();

$uid  = (int)$_SESSION['user']['id'];
$errors = [];

// ── STEP 2: Handle POST — redirect before any HTML ───────
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $full_name = trim($_POST['full_name'] ?? '');
    $birthday  = trim($_POST['birthday']  ?? '');
    $bio       = trim($_POST['bio']       ?? '');
    $new_pass  = $_POST['new_password']   ?? '';
    $conf_pass = $_POST['confirm_password'] ?? '';
    $language  = in_array($_POST['language']??'en',['en','tw']) ? $_POST['language'] : 'en';

    if(!$full_name) $errors[] = 'Full name is required.';
    if($new_pass){
        if(strlen($new_pass) < 6)          $errors[] = 'Password must be at least 6 characters.';
        if($new_pass !== $conf_pass)        $errors[] = 'Passwords do not match.';
    }

    if(empty($errors)){
        $_SESSION['lang'] = $language;
        $bDate = $birthday ?: null;
        if($new_pass){
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            db()->prepare('UPDATE users SET full_name=?,birthday=?,bio=?,password=? WHERE id=?')
               ->execute([$full_name,$bDate,$bio,$hash,$uid]);
        } else {
            db()->prepare('UPDATE users SET full_name=?,birthday=?,bio=? WHERE id=?')
               ->execute([$full_name,$bDate,$bio,$uid]);
        }
        $_SESSION['user']['full_name'] = $full_name;
        flash('success','Profile updated successfully.');
        // ✅ Redirect BEFORE any HTML is output
        header('Location:'.APP_URL.'/members/profile.php');
        exit;
    }
}

// ── STEP 3: Fetch data ────────────────────────────────────
$stmt = db()->prepare('SELECT * FROM users WHERE id=?');
$stmt->execute([$uid]); $profile = $stmt->fetch();

$s=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE member_id=? AND status='CONFIRMED'");$s->execute([$uid]);$totalIn=$s->fetchColumn();
$s=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payouts WHERE recipient_id=? AND status='COMPLETED'");$s->execute([$uid]);$totalOut=$s->fetchColumn();
$s=db()->prepare("SELECT COUNT(*) FROM memberships WHERE user_id=? AND is_active=1");$s->execute([$uid]);$groupCount=$s->fetchColumn();
$s=db()->prepare("SELECT COUNT(*) FROM contributions WHERE member_id=? AND status='CONFIRMED'");$s->execute([$uid]);$txnCount=$s->fetchColumn();
$curLang = $_SESSION['lang'] ?? 'en';

// ── STEP 4: Set page vars, THEN open HTML ─────────────────
$pageTitle  = 'My Profile';
$topbarChip = 'Account';
require '../includes/header.php';
?>

<!-- ══ PAGE HEADER ══════════════════════════════════════ -->
<div class="page-header fu1">
  <div>
    <h1 style="font-size:26px">My Profile</h1>
    <p>Manage your personal details and account security.</p>
  </div>
  <div style="display:flex;align-items:center;gap:10px">
    <span class="badge badge-<?=strtolower($profile['role'])?>"><?=e($profile['role'])?></span>
    <span class="net net-<?=strtolower($profile['network'])?>"><?=e($profile['network'])?></span>
  </div>
</div>

<!-- ══ ERRORS ════════════════════════════════════════════ -->
<?php foreach($errors as $err): ?>
<div class="alert alert-danger fu1">
  <i class="bi bi-exclamation-triangle-fill"></i>
  <span><?=e($err)?></span>
  <button class="alert-close">&times;</button>
</div>
<?php endforeach; ?>

<div class="g2 fu2" style="align-items:start">

  <!-- ══ LEFT — Identity Card ════════════════════════════ -->
  <div style="display:flex;flex-direction:column;gap:18px">

    <div class="card">
      <!-- Gradient header -->
      <div style="background:linear-gradient(135deg,#0f2d1a 0%,#1a6e3a 60%,#228244 100%);padding:32px 24px;text-align:center;border-radius:16px 16px 0 0;position:relative;overflow:hidden">
        <div style="position:absolute;top:-40px;right:-40px;width:180px;height:180px;background:rgba(255,255,255,.04);border-radius:50%"></div>
        <div style="width:84px;height:84px;border-radius:50%;background:linear-gradient(135deg,var(--g400),var(--g700));display:flex;align-items:center;justify-content:center;font-size:34px;font-weight:800;color:#fff;margin:0 auto 14px;font-family:var(--fh);border:4px solid rgba(255,255,255,.2);box-shadow:0 8px 24px rgba(0,0,0,.2)">
          <?=strtoupper(substr($profile['full_name'],0,1))?>
        </div>
        <div style="color:#fff;font-family:var(--fh);font-size:19px;font-weight:800;margin-bottom:4px"><?=e($profile['full_name'])?></div>
        <div style="color:rgba(255,255,255,.6);font-size:13px;margin-bottom:10px"><?=e($profile['phone'])?></div>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
          <span style="background:rgba(255,255,255,.15);color:#fff;padding:4px 12px;border-radius:999px;font-size:11.5px;font-weight:700;border:1px solid rgba(255,255,255,.15)"><?=e($profile['role'])?></span>
          <span style="background:rgba(255,255,255,.15);color:#fff;padding:4px 12px;border-radius:999px;font-size:11.5px;font-weight:700;border:1px solid rgba(255,255,255,.15)"><?=e($profile['network'])?></span>
        </div>
      </div>
      <!-- Info rows -->
      <div style="padding:4px 0">
        <?php foreach([
          ['bi-person-badge','Member Code','<code style="background:var(--g50);color:var(--g700);padding:3px 10px;border-radius:6px;font-size:12px;font-weight:700">'.e($profile['member_code']).'</code>'],
          ['bi-telephone','Phone',e($profile['phone'])],
          ['bi-calendar3','Joined',date('F j, Y',strtotime($profile['created_at']))],
        ] as $r): ?>
        <div style="display:flex;align-items:center;gap:12px;padding:13px 20px;border-bottom:1px solid var(--n100)">
          <i class="bi <?=$r[0]?>" style="color:var(--g500);font-size:17px;width:20px;text-align:center;flex-shrink:0"></i>
          <span style="color:var(--n500);font-size:13px;flex:1"><?=$r[1]?></span>
          <span style="font-weight:700;font-size:13px"><?=$r[2]?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Stats -->
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="bi bi-bar-chart-fill"></i>My Statistics</div></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:0">
        <?php foreach([
          ['Total Paid In',    money($totalIn),  '#f0fdf4','var(--g700)',  'bi-arrow-up-circle-fill'],
          ['Total Received',   money($totalOut), '#fffaf0','#c05621',      'bi-arrow-down-circle-fill'],
          ['Groups Joined',    $groupCount,      'var(--blue-light)','var(--blue)','bi-people-fill'],
          ['Contributions',    $txnCount,        '#f5f3ff','#7c3aed',      'bi-list-check'],
        ] as $s): ?>
        <div style="padding:16px;background:<?=$s[2]?>;border-right:1px solid var(--n100);border-bottom:1px solid var(--n100);text-align:center">
          <i class="bi <?=$s[4]?>" style="font-size:20px;color:<?=$s[3]?>;margin-bottom:6px;display:block"></i>
          <div style="font-family:var(--fh);font-weight:800;font-size:17px;color:<?=$s[3]?>;margin-bottom:3px"><?=$s[1]?></div>
          <div style="font-size:11px;color:var(--n500);font-weight:600;text-transform:uppercase;letter-spacing:.5px"><?=$s[0]?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Security -->
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="bi bi-shield-check"></i>Account Security</div></div>
      <div class="card-body">
        <?php foreach([
          ['bi-lock-fill',  'Password Protected', 'Secured with a strong password'],
          ['bi-phone-fill', 'MoMo Linked',        'Phone verified and linked to MoMo'],
          ['bi-key-fill',   'Session Active',      'You are logged in securely'],
        ] as $s): ?>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
          <div style="width:36px;height:36px;border-radius:9px;background:var(--g50);display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="bi <?=$s[0]?>" style="font-size:16px;color:var(--g600)"></i>
          </div>
          <div>
            <div style="font-weight:700;font-size:13px"><?=$s[1]?></div>
            <div style="font-size:12px;color:var(--n500)"><?=$s[2]?></div>
          </div>
          <i class="bi bi-check-circle-fill" style="color:var(--g500);font-size:18px;margin-left:auto"></i>
        </div>
        <?php endforeach; ?>
        <div style="font-size:12px;color:var(--n400);padding-top:8px;border-top:1px solid var(--n100)">
          <i class="bi bi-clock"></i> Current session: <?=date('M j, Y \a\t g:ia')?>
        </div>
      </div>
    </div>
  </div>

  <!-- ══ RIGHT — Edit Form ══════════════════════════════ -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="bi bi-pencil-square"></i>Edit Profile Information</div>
    </div>
    <div class="card-body" style="padding:28px">
      <form method="post">

        <!-- Personal Info -->
        <div style="font-family:var(--fh);font-size:11px;font-weight:800;color:var(--n400);text-transform:uppercase;letter-spacing:1px;margin-bottom:18px;display:flex;align-items:center;gap:8px">
          <i class="bi bi-person-fill" style="font-size:14px"></i> PERSONAL INFORMATION
        </div>

        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Full Name <span class="req">*</span></label>
          <input type="text" name="full_name" class="form-control"
                 style="padding:14px 16px;font-size:15px;border-radius:10px;border:2px solid var(--n200)"
                 value="<?=e($profile['full_name'])?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Phone Number</label>
          <input type="text" class="form-control"
                 style="padding:14px 16px;font-size:15px;border-radius:10px;border:2px solid var(--n200);background:var(--n50);color:var(--n400)"
                 value="<?=e($profile['phone'])?>" disabled>
          <p class="form-hint" style="font-size:13px"><i class="bi bi-info-circle"></i> Phone number cannot be changed — it is linked to your MoMo wallet.</p>
        </div>

        <div class="g2" style="gap:14px">
          <div class="form-group" style="margin:0">
            <label class="form-label" style="font-size:14px;font-weight:700">Date of Birth</label>
            <input type="date" name="birthday" class="form-control"
                   style="padding:14px 16px;font-size:15px;border-radius:10px;border:2px solid var(--n200)"
                   value="<?=e($profile['birthday']??'')?>">
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label" style="font-size:14px;font-weight:700">Language</label>
            <select name="language" class="form-select"
                    style="padding:14px 16px;font-size:15px;border-radius:10px;border:2px solid var(--n200)">
              <option value="en" <?=$curLang==='en'?'selected':''?>>🇬🇧 English</option>
              <option value="tw" <?=$curLang==='tw'?'selected':''?>>🇬🇭 Twi</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Short Bio (optional)</label>
          <textarea name="bio" class="form-control"
                    style="padding:14px 16px;font-size:15px;border-radius:10px;border:2px solid var(--n200);resize:vertical"
                    rows="3"
                    placeholder="A short note about yourself…"><?=e($profile['bio']??'')?></textarea>
        </div>

        <!-- Divider -->
        <div style="height:1px;background:var(--n100);margin:24px 0"></div>

        <!-- Change Password -->
        <div style="font-family:var(--fh);font-size:11px;font-weight:800;color:var(--n400);text-transform:uppercase;letter-spacing:1px;margin-bottom:18px;display:flex;align-items:center;gap:8px">
          <i class="bi bi-shield-lock-fill" style="font-size:14px"></i> CHANGE PASSWORD
        </div>
        <div style="background:var(--n50);border-radius:12px;padding:18px;border:1px solid var(--n200)">
          <p style="font-size:13px;color:var(--n500);margin-bottom:16px">
            <i class="bi bi-info-circle"></i> Leave both fields blank to keep your current password.
          </p>
          <div class="g2" style="gap:14px">
            <div class="form-group" style="margin:0">
              <label class="form-label" style="font-size:14px;font-weight:700">New Password</label>
              <input type="password" name="new_password" class="form-control"
                     style="padding:14px 16px;font-size:15px;border-radius:10px;border:2px solid var(--n200)"
                     placeholder="Min. 6 characters">
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label" style="font-size:14px;font-weight:700">Confirm Password</label>
              <input type="password" name="confirm_password" class="form-control"
                     style="padding:14px 16px;font-size:15px;border-radius:10px;border:2px solid var(--n200)"
                     placeholder="Repeat new password">
            </div>
          </div>
        </div>

        <!-- Divider -->
        <div style="height:1px;background:var(--n100);margin:28px 0"></div>

        <!-- BIG SAVE BUTTON -->
        <button type="submit" class="btn btn-primary"
                style="width:100%;padding:18px 24px;font-size:17px;font-weight:800;border-radius:12px;display:flex;align-items:center;justify-content:center;gap:10px;box-shadow:0 4px 16px rgba(34,130,68,.35)">
          <i class="bi bi-check-circle-fill" style="font-size:20px"></i>
          Save All Changes
        </button>

        <a href="<?=APP_URL?>/dashboard/"
           style="display:flex;align-items:center;justify-content:center;gap:8px;margin-top:12px;padding:14px;border-radius:12px;border:2px solid var(--n200);color:var(--n600);font-weight:700;font-size:15px;transition:all .2s"
           onmouseover="this.style.background='var(--n50)'"
           onmouseout="this.style.background='transparent'">
          <i class="bi bi-arrow-left-circle" style="font-size:18px"></i>
          Back to Dashboard
        </a>
      </form>
    </div>
  </div>
</div>

<?php require '../includes/footer.php'; ?>
