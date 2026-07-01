<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$user = current_user();

// ── POST before any HTML ──────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST'){
    $name   = trim($_POST['name']??'');
    $desc   = trim($_POST['description']??'');
    $loc    = trim($_POST['location']??'');
    $amount = (float)($_POST['contribution_amount']??0);
    $freq   = $_POST['frequency']??'WEEKLY';
    $maxm   = (int)($_POST['max_members']??20);

    if(!$name || $amount<=0){
        flash('danger','Group name and contribution amount are required.');
    } else {
        try{
            $code = gen_group_code();
            // Check which columns exist and build query dynamically
            $cols = db()->query("SHOW COLUMNS FROM groups_")->fetchAll(PDO::FETCH_COLUMN);

            $fields = ['code','name','treasurer_id','contribution_amount','frequency','max_members','status'];
            $values = [$code,$name,$user['id'],$amount,$freq,$maxm,'PENDING'];
            $placeholders = ['?','?','?','?','?','?','?'];

            if(in_array('description',$cols)){ $fields[]='description'; $values[]=$desc; $placeholders[]='?'; }
            if(in_array('location',$cols)){    $fields[]='location';    $values[]=$loc;  $placeholders[]='?'; }

            $sql = "INSERT INTO groups_(".implode(',',$fields).") VALUES(".implode(',',$placeholders).")";
            db()->prepare($sql)->execute($values);
            $gid = db()->lastInsertId();

            // Add creator as first member
            db()->prepare("INSERT INTO memberships(group_id,user_id,rotation_position) VALUES(?,?,1)")
               ->execute([$gid,$user['id']]);

            flash('success',"Group \"{$name}\" created successfully! Code: {$code}");
            header('Location:'.APP_URL.'/groups/detail.php?id='.$gid); exit;
        }catch(Exception $e){
            flash('danger','Error creating group: '.$e->getMessage());
        }
    }
}

$pageTitle  = 'Create New Group';
$topbarChip = 'Groups';
require '../includes/header.php';
?>

<!-- Back Navigation -->
<div class="page-nav fu1">
  <a href="<?=APP_URL?>/groups/" class="btn-back">
    <i class="bi bi-arrow-left-circle-fill"></i> Back to All Groups
  </a>
</div>

<!-- Page Header -->
<div class="page-header fu1">
  <div>
    <h1>Create New Group</h1>
    <p>Set up a new Susu savings group and invite members.</p>
  </div>
</div>

<div style="max-width:680px" class="fu2">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="bi bi-people-fill"></i>Group Details</div>
    </div>
    <div class="card-body" style="padding:28px">
      <form method="post">

        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Group Name <span class="req">*</span></label>
          <input type="text" name="name" class="form-control"
                 style="padding:13px 14px;font-size:15px;border-radius:10px;border:2px solid var(--n200)"
                 placeholder="e.g. Makola Market Susu"
                 value="<?=e($_POST['name']??'')?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Description (optional)</label>
          <textarea name="description" class="form-control"
                    style="padding:13px 14px;font-size:14px;border-radius:10px;border:2px solid var(--n200);resize:vertical"
                    rows="3"
                    placeholder="Briefly describe the purpose of this group…"><?=e($_POST['description']??'')?></textarea>
        </div>

        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Location (optional)</label>
          <input type="text" name="location" class="form-control"
                 style="padding:13px 14px;font-size:15px;border-radius:10px;border:2px solid var(--n200)"
                 placeholder="e.g. Accra, Ghana"
                 value="<?=e($_POST['location']??'')?>">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
          <div class="form-group" style="margin:0">
            <label class="form-label" style="font-size:14px;font-weight:700">Contribution Amount (GHS) <span class="req">*</span></label>
            <div class="input-group">
              <span class="input-pfx">GHS</span>
              <input type="number" name="contribution_amount" class="form-control"
                     style="padding:13px 14px;font-size:15px"
                     placeholder="0.00" step="0.01" min="1"
                     value="<?=e($_POST['contribution_amount']??'')?>" required>
            </div>
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label" style="font-size:14px;font-weight:700">Frequency</label>
            <select name="frequency" class="form-select" style="padding:13px 14px;font-size:15px;border-radius:10px;border:2px solid var(--n200)">
              <option value="DAILY">Daily</option>
              <option value="WEEKLY" selected>Weekly</option>
              <option value="BIWEEKLY">Bi-weekly</option>
              <option value="MONTHLY">Monthly</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" style="font-size:14px;font-weight:700">Maximum Members</label>
          <input type="number" name="max_members" class="form-control"
                 style="padding:13px 14px;font-size:15px;border-radius:10px;border:2px solid var(--n200)"
                 placeholder="e.g. 10" min="2" max="50"
                 value="<?=e($_POST['max_members']??'10')?>">
          <p class="form-hint">Number of members determines the number of rounds per cycle.</p>
        </div>

        <!-- Form Actions -->
        <div style="display:flex;gap:12px;margin-top:28px;padding-top:20px;border-top:1px solid var(--n100)">
          <button type="submit" class="btn btn-primary"
                  style="padding:14px 32px;font-size:15px;font-weight:800;border-radius:10px;flex:1;display:flex;align-items:center;justify-content:center;gap:8px">
            <i class="bi bi-check-circle-fill" style="font-size:17px"></i>
            Create Group
          </button>
          <a href="<?=APP_URL?>/groups/"
             class="btn-cancel"
             style="padding:14px 24px;font-size:15px;font-weight:700;border-radius:10px;display:flex;align-items:center;gap:8px;border:2px solid var(--n200);color:var(--n600);text-decoration:none;transition:all .2s">
            <i class="bi bi-x-circle"></i> Cancel
          </a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require '../includes/footer.php'; ?>
