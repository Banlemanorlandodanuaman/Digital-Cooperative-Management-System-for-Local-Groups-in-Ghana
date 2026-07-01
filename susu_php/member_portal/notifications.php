<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['mark_read'])){
  try{ db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]); }catch(Exception $e){}
  flash('success','All notifications marked as read.');
  header('Location:'.$_SERVER['REQUEST_URI']);exit;
}
try{
  $s=db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
  $s->execute([$uid]);$notifs=$s->fetchAll();
  $unread=count(array_filter($notifs,fn($n)=>!$n['is_read']));
}catch(Exception $e){ $notifs=[];$unread=0; }
$pageTitle='Notifications'; $pageKey='notifications';
require __DIR__.'/inc/mp_layout.php';
?>
<div class="mp-page-hdr mp-fu1">
  <h1>Notifications</h1>
  <p><?=$unread?> unread notification<?=$unread!=1?'s':''?>.</p>
</div>
<div class="mp-card mp-fu2">
  <div class="mp-card-header">
    <div class="mp-card-title"><i class="bi bi-bell-fill"></i>All Notifications</div>
    <?php if($unread>0): ?>
    <form method="post" style="margin:0">
      <button type="submit" name="mark_read" class="mp-btn mp-btn-ghost mp-btn-sm" data-no-load>
        <i class="bi bi-check2-all"></i>Mark all read
      </button>
    </form>
    <?php endif; ?>
  </div>
  <?php if($notifs): ?>
  <?php foreach($notifs as $n): ?>
  <div class="mp-notif <?=!$n['is_read']?'unread':''?>">
    <div class="mp-notif-icon">
      <i class="bi bi-<?=e($n['icon']??'bell-fill')?>"></i>
    </div>
    <div style="flex:1;min-width:0">
      <div class="mp-notif-title"><?=e($n['title'])?></div>
      <div class="mp-notif-msg"><?=e($n['message'])?></div>
      <div class="mp-notif-time"><?=date('M j, Y g:ia',strtotime($n['created_at']))?></div>
    </div>
    <?php if(!$n['is_read']): ?><div style="width:8px;height:8px;border-radius:50%;background:#EF9F27;flex-shrink:0;margin-top:4px"></div><?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php else: ?>
  <div class="mp-empty">
    <div class="mp-empty-icon"><i class="bi bi-bell-slash"></i></div>
    <h3>No notifications</h3>
    <p>You will receive alerts for contributions, payouts, and announcements here.</p>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__.'/inc/mp_end.php'; ?>
