<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];
try{
  $s=db()->prepare("SELECT c.*,g.name AS gname,g.id AS gid,r.round_number,r.due_date,r.id AS rid FROM contributions c JOIN rounds r ON r.id=c.round_id JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id WHERE c.member_id=? ORDER BY c.created_at DESC");
  $s->execute([$uid]);$all=$s->fetchAll();
}catch(Exception $e){ $all=[]; }
$totalPaid=array_sum(array_column(array_filter($all,fn($c)=>$c['status']==='CONFIRMED'),'amount'));
$pending=count(array_filter($all,fn($c)=>in_array($c['status'],['PENDING','PROCESSING'])));
$pageTitle='My Contributions'; $pageKey='contributions';
require __DIR__.'/inc/mp_layout.php';
?>
<div class="mp-page-hdr mp-fu1"><h1>My Contributions</h1><p>All your contribution payments across all groups.</p></div>
<div class="mp-g3 mp-mb mp-fu2">
  <div class="mp-stat green" style="border-radius:16px"><div class="mp-stat-icon green"><i class="bi bi-cash-stack"></i></div><div><div class="mp-stat-label">Total Paid</div><div class="mp-stat-value sm"><?=money($totalPaid)?></div></div></div>
  <div class="mp-stat amber" style="border-radius:16px"><div class="mp-stat-icon amber"><i class="bi bi-list-check"></i></div><div><div class="mp-stat-label">Transactions</div><div class="mp-stat-value"><?=count($all)?></div></div></div>
  <div class="mp-stat <?=$pending>0?'red':'amber'?>" style="border-radius:16px"><div class="mp-stat-icon <?=$pending>0?'red':'amber'?>"><i class="bi bi-clock"></i></div><div><div class="mp-stat-label">Pending</div><div class="mp-stat-value"><?=$pending?></div></div></div>
</div>
<div class="mp-card mp-fu3">
  <div class="mp-card-header">
    <div class="mp-card-title"><i class="bi bi-receipt"></i>All Contributions (<?=count($all)?>)</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <div class="mp-filter-bar" style="margin:0">
        <button class="mp-filter-btn active" data-filter="all" data-group="t">All</button>
        <button class="mp-filter-btn" data-filter="week" data-group="t">Week</button>
        <button class="mp-filter-btn" data-filter="month" data-group="t">Month</button>
        <button class="mp-filter-btn" data-filter="year" data-group="t">Year</button>
      </div>
      <input type="text" id="mp-search" placeholder="Search…" style="border:1.5px solid #e5e7eb;border-radius:8px;padding:6px 12px;font-size:13px;outline:none;width:150px">
    </div>
  </div>
  <?php if($all): ?>
  <div class="mp-tbl-wrap"><table class="mp-tbl">
    <thead><tr><th>Group</th><th>Round</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach($all as $c): ?>
    <tr data-sr data-date="<?=e($c['created_at'])?>">
      <td><a href="<?=APP_URL?>/member_portal/groups.php?view=<?=$c['gid']?>" style="color:#BA7517;font-weight:700;font-family:var(--fh)"><?=e($c['gname'])?></a></td>
      <td class="mp-fw">Round <?=$c['round_number']?></td>
      <td class="mp-fw" style="color:#059669"><?=money($c['amount'])?></td>
      <td><span class="mp-net mp-net-<?=e($c['method']??'CASH')?>"><?=e($c['method']??'CASH')?></span></td>
      <td><span class="mp-badge mp-badge-<?=strtolower($c['status'])?>"><?=e($c['status'])?></span></td>
      <td class="mp-muted"><?=$c['confirmed_at']?date('M j, Y',strtotime($c['confirmed_at'])):date('M j, Y',strtotime($c['created_at']))?></td>
      <td>
          <a href="<?=APP_URL?>/member_portal/groups.php?view=<?=$c['gid']?>"
             class="mp-btn mp-btn-ghost mp-btn-sm"
             title="View Group — Round <?=$c['round_number']?>">
            <i class="bi bi-eye"></i>
          </a>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?>
  <div class="mp-empty"><div class="mp-empty-icon"><i class="bi bi-inbox"></i></div><h3>No contributions yet</h3><p>When you pay into a round it will appear here.</p></div>
  <?php endif; ?>
</div>
<?php require __DIR__.'/inc/mp_end.php'; ?>
