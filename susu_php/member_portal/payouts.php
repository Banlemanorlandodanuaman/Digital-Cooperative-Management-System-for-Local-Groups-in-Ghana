<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];
try{
  $s=db()->prepare("SELECT p.*,g.name AS gname,g.id AS gid,r.round_number,r.id AS rid,cy.cycle_number FROM payouts p JOIN rounds r ON r.id=p.round_id JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id WHERE p.recipient_id=? ORDER BY p.created_at DESC");
  $s->execute([$uid]);$all=$s->fetchAll();
}catch(Exception $e){ $all=[]; }
$totalRec=array_sum(array_column(array_filter($all,fn($p)=>$p['status']==='COMPLETED'),'amount'));
$completed=count(array_filter($all,fn($p)=>$p['status']==='COMPLETED'));
$upcoming=count(array_filter($all,fn($p)=>in_array($p['status'],['PENDING','PROCESSING'])));
$pageTitle='My Payouts'; $pageKey='payouts';
require __DIR__.'/inc/mp_layout.php';
?>
<div class="mp-page-hdr mp-fu1"><h1>My Payouts</h1><p>All Susu payouts you have received or are scheduled to receive.</p></div>
<div class="mp-g3 mp-mb mp-fu2">
  <div class="mp-stat green" style="border-radius:16px"><div class="mp-stat-icon green"><i class="bi bi-wallet2"></i></div><div><div class="mp-stat-label">Total Received</div><div class="mp-stat-value sm"><?=money($totalRec)?></div></div></div>
  <div class="mp-stat amber" style="border-radius:16px"><div class="mp-stat-icon amber"><i class="bi bi-check-circle-fill"></i></div><div><div class="mp-stat-label">Completed</div><div class="mp-stat-value"><?=$completed?></div></div></div>
  <div class="mp-stat blue" style="border-radius:16px"><div class="mp-stat-icon blue"><i class="bi bi-calendar-event-fill"></i></div><div><div class="mp-stat-label">Upcoming</div><div class="mp-stat-value"><?=$upcoming?></div></div></div>
</div>
<div class="mp-card mp-fu3">
  <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-wallet2"></i>All Payouts (<?=count($all)?>)</div></div>
  <?php if($all): ?>
  <div class="mp-tbl-wrap"><table class="mp-tbl">
    <thead><tr><th>Group</th><th>Cycle</th><th>Round</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach($all as $p): ?>
    <tr data-date="<?=e($p['created_at'])?>">
      <td><a href="<?=APP_URL?>/member_portal/groups.php?view=<?=$p['gid']?>" style="color:#BA7517;font-weight:700;font-family:var(--fh)"><?=e($p['gname'])?></a></td>
      <td class="mp-muted">Cycle <?=$p['cycle_number']?></td>
      <td class="mp-fw">Round <?=$p['round_number']?></td>
      <td class="mp-fw" style="color:#059669"><?=money($p['amount'])?></td>
      <td><span class="mp-badge mp-badge-<?=strtolower($p['status'])?>"><?=e($p['status'])?></span></td>
      <td class="mp-muted"><?=$p['paid_at']?date('M j, Y',strtotime($p['paid_at'])):($p['created_at']?date('M j, Y',strtotime($p['created_at'])):'—')?></td>
      <td>
          <a href="<?=APP_URL?>/member_portal/groups.php?view=<?=$p['gid']?>"
             class="mp-btn mp-btn-ghost mp-btn-sm"
             title="View Group">
            <i class="bi bi-eye"></i>
          </a>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?>
  <div class="mp-empty"><div class="mp-empty-icon"><i class="bi bi-wallet2"></i></div><h3>No payouts yet</h3><p>When it is your turn to receive the pool, it will appear here.</p></div>
  <?php endif; ?>
</div>
<?php require __DIR__.'/inc/mp_end.php'; ?>
