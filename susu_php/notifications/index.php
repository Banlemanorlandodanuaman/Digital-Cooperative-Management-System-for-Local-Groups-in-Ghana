<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/db.php';
$pageTitle='Notifications';
require '../includes/header.php';

$uid = $user['id'];

// Mark all as read
if(isset($_GET['mark_all_read'])) {
    db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);
    flash('success','All notifications marked as read.');
    header('Location:'.APP_URL.'/notifications/');
    exit;
}

// Mark single as read, then go straight to its link (if any)
if(isset($_GET['read'])) {
    $nid = (int)$_GET['read'];
    db()->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$nid,$uid]);

    $target = db()->prepare("SELECT link FROM notifications WHERE id=? AND user_id=?");
    $target->execute([$nid,$uid]);
    $link = $target->fetchColumn();

    if ($link) {
        header('Location:'.$link);
        exit;
    }
    header('Location:'.APP_URL.'/notifications/');
    exit;
}

$all = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$all->execute([$uid]); $all = $all->fetchAll();

$unread = unread_count($uid);
?>

<div class="page-header fu1">
  <div>
    <h1>Notifications</h1>
    <p>Your activity feed — payments, badges, and group updates.</p>
  </div>
  <?php if($unread>0): ?>
  <a href="?mark_all_read=1" class="btn btn-outline btn-sm">
    <i class="bi bi-check-all"></i> Mark all read (<?=$unread?>)
  </a>
  <?php endif; ?>
</div>

<div class="card fu2">
  <?php if($all): ?>
    <?php foreach($all as $n): ?>
    <a href="?read=<?=$n['id']?>" class="notif-item <?=!$n['is_read']?'notif-unread':''?>">
      <div class="notif-icon notif-<?=e($n['color'])?>">
        <i class="bi bi-<?=e($n['icon'])?>"></i>
      </div>
      <div class="notif-body">
        <div class="notif-title"><?=e($n['title'])?></div>
        <?php if($n['message']): ?>
          <div class="notif-msg"><?=e($n['message'])?></div>
        <?php endif; ?>
        <div class="notif-time"><i class="bi bi-clock"></i> <?=date('M j, Y · g:i A', strtotime($n['created_at']))?></div>
      </div>
      <?php if(!$n['is_read']): ?>
        <div class="notif-dot"></div>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon"><i class="bi bi-bell-slash"></i></div>
      <h3>No notifications yet</h3>
      <p>You'll see notifications here when something happens in your groups.</p>
    </div>
  <?php endif; ?>
</div>

<style>
.notif-item {
  display:flex; align-items:flex-start; gap:14px;
  padding:16px 24px; border-bottom:1px solid var(--n100);
  transition:background .15s; color:inherit; cursor:pointer;
  position:relative;
}
.notif-item:hover { background:#f8fffe; }
.notif-item.notif-unread { background:linear-gradient(90deg,#f0faf3,#fff); }
.notif-item:last-child { border-bottom:none; }

.notif-icon {
  width:42px; height:42px; border-radius:12px;
  display:flex; align-items:center; justify-content:center;
  font-size:19px; flex-shrink:0;
}
.notif-blue   { background:#dbeafe; color:#1e40af; }
.notif-green  { background:#d1fae5; color:#065f46; }
.notif-amber  { background:#fef3c7; color:#92400e; }
.notif-red    { background:#fed7d7; color:#991b1b; }
.notif-pink   { background:#fce7f3; color:#9f1239; }
.notif-purple { background:#f5f3ff; color:#7c3aed; }

.notif-body { flex:1; min-width:0; }
.notif-title { font-family:var(--fh); font-weight:700; font-size:14px; color:var(--n900); margin-bottom:3px; }
.notif-msg { font-size:13px; color:var(--n600); margin-bottom:6px; line-height:1.5; }
.notif-time { font-size:11.5px; color:var(--n400); display:flex; align-items:center; gap:4px; }

.notif-dot {
  width:8px; height:8px; border-radius:50%;
  background:#22c55e; flex-shrink:0; margin-top:8px;
  animation:pulse 2s infinite;
}
</style>

<?php require '../includes/footer.php'; ?>
