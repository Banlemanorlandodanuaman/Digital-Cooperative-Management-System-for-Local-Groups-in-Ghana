<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];
$gid=(int)($_GET['view']??0);

try{
  $s=db()->prepare("SELECT g.*,m.rotation_position,m.joined_at,(SELECT COUNT(*) FROM memberships mx WHERE mx.group_id=g.id AND mx.is_active=1) AS mc FROM groups_ g JOIN memberships m ON m.group_id=g.id WHERE m.user_id=? AND m.is_active=1 ORDER BY m.joined_at DESC");
  $s->execute([$uid]);$groups=$s->fetchAll();
}catch(Exception $e){ $groups=[]; }

$viewGroup=null;$members=[];$rounds=[];$myContribMap=[];$cycle=null;$unpaidHere=null;
if($gid){
  try{
    $q=db()->prepare("SELECT m.*,g.* FROM memberships m JOIN groups_ g ON g.id=m.group_id WHERE m.user_id=? AND m.group_id=? AND m.is_active=1");
    $q->execute([$uid,$gid]);$viewGroup=$q->fetch();
    if($viewGroup){
      $q=db()->prepare("SELECT u.full_name,u.phone,u.network,m.rotation_position,u.id AS uid FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.group_id=? AND m.is_active=1 ORDER BY m.rotation_position");
      $q->execute([$gid]);$members=$q->fetchAll();
      $q=db()->prepare("SELECT * FROM cycles WHERE group_id=? AND status='ACTIVE' LIMIT 1");$q->execute([$gid]);$cycle=$q->fetch();
      if($cycle){
        $q=db()->prepare("SELECT r.*,u.full_name AS rn,u.id AS recip_uid FROM rounds r JOIN users u ON u.id=r.recipient_id WHERE r.cycle_id=? ORDER BY r.round_number");$q->execute([$cycle['id']]);$rounds=$q->fetchAll();
        $q=db()->prepare("SELECT c.*,r.round_number FROM contributions c JOIN rounds r ON r.id=c.round_id WHERE r.cycle_id=? AND c.member_id=?");$q->execute([$cycle['id'],$uid]);
        foreach($q->fetchAll() as $c) $myContribMap[$c['round_number']]=$c;
        $q=db()->prepare("SELECT r.id,r.round_number,r.due_date FROM rounds r WHERE r.cycle_id=? AND r.status='OPEN' AND NOT EXISTS(SELECT 1 FROM contributions c WHERE c.round_id=r.id AND c.member_id=? AND c.status='CONFIRMED') LIMIT 1");
        $q->execute([$cycle['id'],$uid]);$unpaidHere=$q->fetch();
      }
    }
  }catch(Exception $e){ $viewGroup=null; }
}
$pageTitle=$viewGroup?e($viewGroup['name']):'My Groups'; $pageKey='groups';
require __DIR__.'/inc/mp_layout.php';
?>
<?php if($viewGroup): ?>
<div style="margin-bottom:16px"><a href="<?=APP_URL?>/member_portal/groups.php" style="color:#6b7280;font-size:13.5px;display:inline-flex;align-items:center;gap:5px"><i class="bi bi-arrow-left"></i> Back to My Groups</a></div>
<div class="mp-hero mp-fu1" style="margin-bottom:20px;flex-wrap:wrap;gap:16px">
  <div style="position:relative;z-index:1">
    <div class="mp-hero-greet"><span class="mp-hero-chip"><?=e($viewGroup['code'])?></span></div>
    <div class="mp-hero-name"><?=e($viewGroup['name'])?></div>
    <div class="mp-hero-chips">
      <span class="mp-hero-chip gold"><i class="bi bi-cash"></i><?=money($viewGroup['contribution_amount'])?>/<?=strtolower($viewGroup['frequency'])?></span>
      <span class="mp-hero-chip"><i class="bi bi-people-fill"></i><?=count($members)?> members</span>
      <span class="mp-hero-chip gold"><i class="bi bi-wallet2"></i>Pool: <?=money($viewGroup['contribution_amount']*count($members))?></span>
    </div>
  </div>
  <div class="mp-hero-right">
    <div><div class="mp-hero-stat-label">My Position</div><div class="mp-hero-stat-val">#<?=$viewGroup['rotation_position']?></div></div>
    <div><div class="mp-hero-stat-label">Cycle</div><div class="mp-hero-stat-val"><?=$cycle?'#'.$cycle['cycle_number']:'—'?></div></div>
  </div>
  <div class="mp-hero-emoji">🏦</div>
</div>
<?php if($unpaidHere): ?>
<div class="mp-due-alert mp-fu1">
  <div class="mp-due-icon"><i class="bi bi-exclamation-lg"></i></div>
  <div style="flex:1"><div class="mp-due-title">Contribution Due — Round <?=$unpaidHere['round_number']?></div><div class="mp-due-sub">Due <?=e($unpaidHere['due_date'])?> · <strong><?=money($viewGroup['contribution_amount'])?></strong></div></div>
  <a href="<?=APP_URL?>/rounds/detail.php?id=<?=$unpaidHere['id']?>" class="mp-btn mp-btn-primary mp-btn-sm"><i class="bi bi-phone-fill"></i>Pay Now</a>
</div>
<?php endif; ?>
<div class="mp-g2 mp-fu2">
  <div class="mp-card mp-mb">
    <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-123"></i>Rotation Order</div><span class="mp-muted"><?=count($members)?> members</span></div>
    <?php foreach($members as $m): $isMe=$m['uid']==$uid; ?>
    <div style="display:flex;align-items:center;gap:12px;padding:11px 18px;border-bottom:1px solid #f3f4f6;background:<?=$isMe?'#fffbf5':'transparent'?>">
      <div style="width:27px;height:27px;border-radius:50%;background:<?=$isMe?'linear-gradient(135deg,#EF9F27,#412402)':'linear-gradient(135deg,#34d399,#059669)'?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;font-family:var(--fh);flex-shrink:0"><?=$m['rotation_position']?></div>
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:13.5px;color:#111827;font-family:var(--fh)"><?=e($m['full_name'])?><?php if($isMe): ?><span class="mp-you-tag">You</span><?php endif; ?></div>
        <div style="font-size:11.5px;color:#9ca3af"><?=e($m['phone'])?></div>
      </div>
      <span class="mp-net mp-net-<?=e($m['network'])?>"><?=e($m['network'])?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="mp-card">
    <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-receipt"></i>My Payment History</div></div>
    <?php if($cycle&&$rounds): foreach($rounds as $r): $myC=$myContribMap[$r['round_number']]??null;$isMyPayout=$r['recip_uid']==$uid; ?>
    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid #f3f4f6;<?=$isMyPayout?'background:#fffbeb;border-left:3px solid #EF9F27;':''?>">
      <div>
        <div style="font-family:var(--fh);font-weight:700;font-size:13px">Round <?=$r['round_number']?><?php if($isMyPayout): ?><span class="mp-you-tag">🎯 Payout</span><?php endif; ?></div>
        <div style="font-size:11.5px;color:#9ca3af;margin-top:1px">Recipient: <?=e($r['rn'])?> · <?=e($r['due_date'])?></div>
      </div>
      <div style="text-align:right;flex-shrink:0">
        <?php if($isMyPayout&&!($myC&&$myC['status']==='CONFIRMED')): ?>
          <span class="mp-badge" style="background:#FDF6EC;color:#854F0B;border-color:#FAC775">🎯 Your turn</span>
        <?php elseif($myC&&$myC['status']==='CONFIRMED'): ?>
          <div style="font-size:13px;font-weight:700;color:#059669"><?=money($myC['amount'])?></div>
          <span class="mp-badge mp-badge-confirmed">Paid</span>
        <?php elseif($r['status']==='OPEN'): ?>
          <a href="<?=APP_URL?>/rounds/detail.php?id=<?=$r['id']?>" class="mp-btn mp-btn-primary mp-btn-sm"><i class="bi bi-phone-fill"></i>Pay Now</a>
        <?php else: ?>
          <span class="mp-badge mp-badge-<?=strtolower($r['status'])?>"><?=e($r['status'])?></span>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach;
    else: ?><div class="mp-empty" style="padding:32px"><p>No active cycle yet.</p></div><?php endif; ?>
  </div>
</div>
<?php else: ?>
<div class="mp-page-hdr mp-fu1"><h1>My Groups</h1><p>All Susu groups you are currently a member of.</p></div>
<?php if($groups): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px" class="mp-fu2">
  <?php foreach($groups as $g): $pool=$g['contribution_amount']*$g['mc'];$pct=$g['max_members']>0?min(100,round($g['mc']/$g['max_members']*100)):0; ?>
  <a href="<?=APP_URL?>/member_portal/groups.php?view=<?=$g['id']?>" class="mp-group-card">
    <div class="mp-group-top"><div class="mp-group-icon">🏦</div><div class="mp-pos-badge">#<?=$g['rotation_position']?></div></div>
    <div class="mp-group-name"><?=e($g['name'])?></div>
    <div class="mp-group-meta"><span class="mp-code"><?=e($g['code'])?></span> · <?=$g['mc']?>/<?=$g['max_members']?> members · <?=strtolower($g['frequency'])?></div>
    <div class="mp-group-stats">
      <div><div class="mp-group-stat-label">Contribution</div><div class="mp-group-stat-val"><?=money($g['contribution_amount'])?></div></div>
      <div style="text-align:center"><div class="mp-group-stat-label">Pool</div><div class="mp-group-stat-val amber"><?=money($pool)?></div></div>
      <div style="text-align:right"><div class="mp-group-stat-label">Status</div><span class="mp-badge mp-badge-<?=strtolower($g['status'])?>" style="font-size:10px"><?=e($g['status'])?></span></div>
    </div>
    <div class="mp-prog"><div class="mp-prog-fill" style="width:<?=$pct?>%"></div></div>
  </a>
  <?php endforeach; ?>
</div>
<?php else: ?><div class="mp-card mp-fu2"><div class="mp-empty"><div class="mp-empty-icon"><i class="bi bi-people"></i></div><h3>Not in any groups yet</h3><p>Ask your treasurer to add your phone number to a group.</p></div></div><?php endif; ?>
<?php endif; ?>
<?php require __DIR__.'/inc/mp_end.php'; ?>
