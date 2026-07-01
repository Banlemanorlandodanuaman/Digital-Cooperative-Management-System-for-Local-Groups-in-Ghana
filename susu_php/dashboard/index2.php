<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/db.php';
$pageTitle='Dashboard';
$topbarChip='Active';
$topbarActions=[['href'=>APP_URL.'/groups/create.php','icon'=>'plus-lg','label'=>'New Group']];
require '../includes/header.php';

// ── Pending loan applications alert ──────────────────────
$_pendingLoanApps = 0;
$_pendingLoanList = [];
if($user['role']==='ADMIN'){
    try{
        $s=db()->query("SELECT COUNT(*) FROM loans WHERE status='PENDING'");
        $_pendingLoanApps=(int)$s->fetchColumn();
        if($_pendingLoanApps>0){
            $s=db()->prepare("SELECT l.*,u.full_name,u.member_code FROM loans l JOIN users u ON u.id=l.member_id WHERE l.status='PENDING' ORDER BY l.applied_at DESC LIMIT 5");
            $s->execute(); $_pendingLoanList=$s->fetchAll();
        }
    }catch(Exception $e){ $_pendingLoanApps=0; }
}
$uid=$user['id'];
$stmt=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE member_id=? AND status='CONFIRMED'");$stmt->execute([$uid]);$totalIn=$stmt->fetchColumn();
$stmt=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payouts WHERE recipient_id=? AND status='COMPLETED'");$stmt->execute([$uid]);$totalOut=$stmt->fetchColumn();
$stmt=db()->prepare("SELECT COUNT(DISTINCT g.id) FROM groups_ g WHERE g.treasurer_id=? OR g.collector_id=? OR EXISTS(SELECT 1 FROM memberships m WHERE m.group_id=g.id AND m.user_id=?)");$stmt->execute([$uid,$uid,$uid]);$gCount=$stmt->fetchColumn();
$stmt=db()->prepare("SELECT COUNT(*) FROM rounds WHERE recipient_id=? AND status IN ('PENDING','OPEN','CLOSED')");$stmt->execute([$uid]);$upCount=$stmt->fetchColumn();
$stmt=db()->prepare("SELECT g.*,(SELECT COUNT(*) FROM memberships m WHERE m.group_id=g.id AND m.is_active=1) AS mc FROM groups_ g WHERE g.treasurer_id=? OR g.collector_id=? ORDER BY g.created_at DESC LIMIT 6");$stmt->execute([$uid,$uid]);$managed=$stmt->fetchAll();
$stmt=db()->prepare("SELECT g.*,m.rotation_position FROM groups_ g JOIN memberships m ON m.group_id=g.id WHERE m.user_id=? AND m.is_active=1 AND g.treasurer_id!=? ORDER BY g.created_at DESC LIMIT 5");$stmt->execute([$uid,$uid]);$member=$stmt->fetchAll();
$stmt=db()->prepare("SELECT r.*,g.name AS gname,g.contribution_amount,cy.total_rounds FROM rounds r JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id WHERE r.recipient_id=? AND r.status IN ('PENDING','OPEN','CLOSED') ORDER BY r.due_date LIMIT 6");$stmt->execute([$uid]);$upcoming=$stmt->fetchAll();
$stmt=db()->prepare("SELECT c.*,g.name AS gname FROM contributions c JOIN rounds r ON r.id=c.round_id JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id WHERE c.member_id=? ORDER BY c.created_at DESC LIMIT 5");$stmt->execute([$uid]);$recent=$stmt->fetchAll();
?>
<div class="page-header fu1">
  <div><h1>Akwaaba, <?=e(explode(' ',$user['full_name'])[0])?> 👋</h1><p>Here's your Susu overview for today — <?=date('l, F j, Y')?></p></div>
</div>

<?php if($user['role']==='ADMIN' && $_pendingLoanApps>0): ?>
<!-- ── PENDING LOAN ALERT ─────────────────────────────── -->
<div style="background:linear-gradient(135deg,#fef3c7,#fffbeb);border:2px solid #f59e0b;border-radius:16px;padding:18px 22px;margin-bottom:20px;display:flex;align-items:center;gap:16px;animation:pulse 2s infinite" class="fu1">
  <div style="width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;box-shadow:0 4px 12px rgba(245,158,11,.4)">
    <i class="bi bi-bank2"></i>
  </div>
  <div style="flex:1">
    <div style="font-family:var(--fh);font-weight:800;font-size:15px;color:#92400e;margin-bottom:4px">
      <?=$_pendingLoanApps?> Loan Application<?=$_pendingLoanApps>1?'s':''?> Waiting for Review
    </div>
    <div style="font-size:13px;color:#78350f;display:flex;flex-wrap:wrap;gap:8px">
      <?php foreach($_pendingLoanList as $la): ?>
      <span style="background:rgba(245,158,11,.15);padding:2px 10px;border-radius:999px;font-weight:600">
        <?=e($la['full_name'])?> — <?=money($la['amount_requested'])?>
      </span>
      <?php endforeach; ?>
      <?php if($_pendingLoanApps>5): ?><span style="color:#92400e;font-weight:600">+<?=$_pendingLoanApps-5?> more</span><?php endif; ?>
    </div>
  </div>
  <a href="<?=APP_URL?>/admin/loans.php?status=pending"
     style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#d97706,#92400e);color:#fff;padding:12px 22px;border-radius:10px;font-family:var(--fh);font-weight:800;font-size:14px;text-decoration:none;white-space:nowrap;box-shadow:0 4px 12px rgba(217,119,6,.35);transition:all .2s"
     onmouseover="this.style.transform='translateY(-1px)'"
     onmouseout="this.style.transform='none'">
    <i class="bi bi-bank2" style="font-size:16px"></i>
    Review Now
  </a>
</div>
<?php endif; ?>

<div class="stats-grid fu2">
  <div class="stat-card green"><div class="stat-icon green"><i class="bi bi-people-fill"></i></div><div><div class="stat-label">Groups</div><div class="stat-value" data-countup><?=$gCount?></div><div class="stat-sub">Active memberships</div></div></div>
  <div class="stat-card blue"><div class="stat-icon blue"><i class="bi bi-arrow-up-circle-fill"></i></div><div><div class="stat-label">Total Contributed</div><div class="stat-value" style="font-size:19px" data-countup><?=money($totalIn)?></div><div class="stat-sub">Confirmed payments</div></div></div>
  <div class="stat-card amber"><div class="stat-icon amber"><i class="bi bi-arrow-down-circle-fill"></i></div><div><div class="stat-label">Total Received</div><div class="stat-value" style="font-size:19px" data-countup><?=money($totalOut)?></div><div class="stat-sub">Payouts received</div></div></div>
  <div class="stat-card purple"><div class="stat-icon purple"><i class="bi bi-calendar-event-fill"></i></div><div><div class="stat-label">Upcoming Payouts</div><div class="stat-value" data-countup><?=$upCount?></div><div class="stat-sub">Scheduled rounds</div></div></div>
</div>

<!-- ═══ USSD Promo Banner ═══ -->
<a href="<?=APP_URL?>/ussd/simulator.php" class="ussd-promo fu2" style="text-decoration:none">
  <div class="ussd-promo-bg"></div>
  <div class="ussd-promo-left">
    <div class="ussd-promo-tag"><i class="bi bi-stars"></i> NO INTERNET? NO PROBLEM</div>
    <div class="ussd-promo-title">Access your Susu on <span>any phone</span></div>
    <div class="ussd-promo-text">Dial the code below from any phone — even a basic feature phone — to check balances, contribute, and view payouts. No app, no data needed.</div>
    <div class="ussd-promo-networks">
      <span class="net-pill net-mtn">MTN</span>
      <span class="net-pill net-telecel">Telecel</span>
      <span class="net-pill net-at">AirtelTigo</span>
    </div>
  </div>
  <div class="ussd-promo-right">
    <div class="ussd-phone">
      <div class="ussd-phone-notch"></div>
      <div class="ussd-phone-screen">
        <div class="ussd-code" id="ussdCode">*384*12345#</div>
        <div class="ussd-cursor"></div>
      </div>
      <div class="ussd-dial-btn"><i class="bi bi-telephone-fill"></i></div>
    </div>
    <div class="ussd-ring ussd-ring1"></div>
    <div class="ussd-ring ussd-ring2"></div>
  </div>
</a>

<style>
.ussd-promo{
  position:relative;display:flex;align-items:center;gap:24px;
  background:linear-gradient(135deg,#0a3d1f 0%,#1a6e3a 60%,#22c55e 130%);
  border-radius:20px;padding:28px 32px;margin-bottom:20px;
  overflow:hidden;box-shadow:0 14px 36px rgba(10,61,31,.28);
  transition:transform .25s ease,box-shadow .25s ease;
}
.ussd-promo:hover{transform:translateY(-3px);box-shadow:0 20px 46px rgba(10,61,31,.36)}
.ussd-promo-bg{
  position:absolute;inset:0;opacity:.5;
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='52' height='52'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='0.05' stroke-width='1'%3E%3Ccircle cx='26' cy='26' r='2'/%3E%3C/g%3E%3C/svg%3E");
}
.ussd-promo-left{position:relative;z-index:2;flex:1;min-width:0}
.ussd-promo-tag{
  display:inline-flex;align-items:center;gap:6px;
  background:rgba(245,200,66,.22);color:#f5c842;
  font-family:var(--fh);font-size:11px;font-weight:800;
  letter-spacing:.7px;padding:5px 12px;border-radius:999px;margin-bottom:12px;
}
.ussd-promo-title{
  font-family:var(--fh);font-size:25px;font-weight:800;
  color:#fff;line-height:1.2;margin-bottom:8px;
}
.ussd-promo-title span{color:#f5c842}
.ussd-promo-text{
  color:rgba(255,255,255,.82);font-size:13.5px;
  line-height:1.6;max-width:440px;margin-bottom:14px;
}
.ussd-promo-networks{display:flex;gap:8px;flex-wrap:wrap}
.net-pill{
  font-family:var(--fh);font-size:10.5px;font-weight:800;
  padding:4px 11px;border-radius:6px;background:#fff;
}
.net-mtn{color:#000;background:#ffd000}
.net-telecel{color:#fff;background:#e2231a}
.net-at{color:#fff;background:#005baa}

/* Phone */
.ussd-promo-right{position:relative;z-index:2;flex-shrink:0;
  display:flex;align-items:center;justify-content:center;width:150px;height:170px}
.ussd-phone{
  position:relative;width:118px;height:170px;
  background:#0a0a0a;border-radius:20px;
  padding:11px 9px;box-shadow:0 12px 26px rgba(0,0,0,.4);
  display:flex;flex-direction:column;align-items:center;
  animation:ussdFloat 3.5s ease-in-out infinite;z-index:3;
}
@keyframes ussdFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-9px)}}
.ussd-phone-notch{
  width:34px;height:5px;background:#0a0a0a;
  border:1px solid #2a2a2a;border-radius:0 0 7px 7px;
  margin-bottom:6px;
}
.ussd-phone-screen{
  flex:1;width:100%;background:linear-gradient(160deg,#fff,#f1f5f9);
  border-radius:11px;display:flex;align-items:center;justify-content:center;
  gap:2px;padding:6px;
}
.ussd-code{
  font-family:var(--fh);font-weight:800;font-size:13px;
  color:#0a3d1f;letter-spacing:.5px;
}
.ussd-cursor{
  width:2px;height:15px;background:#1a6e3a;
  animation:ussdBlink 1s step-end infinite;
}
@keyframes ussdBlink{0%,100%{opacity:1}50%{opacity:0}}
.ussd-dial-btn{
  width:34px;height:34px;border-radius:50%;
  background:linear-gradient(135deg,#22c55e,#16a34a);
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-size:15px;margin-top:8px;
  box-shadow:0 4px 12px rgba(34,197,94,.5);
  animation:ussdPulse 1.8s ease-in-out infinite;
}
@keyframes ussdPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.12)}}
/* Ripple rings behind phone */
.ussd-ring{
  position:absolute;border:2px solid rgba(245,200,66,.4);
  border-radius:50%;top:50%;left:50%;
}
.ussd-ring1{width:120px;height:120px;animation:ussdRipple 2.6s ease-out infinite}
.ussd-ring2{width:120px;height:120px;animation:ussdRipple 2.6s ease-out infinite 1.3s}
@keyframes ussdRipple{
  0%{transform:translate(-50%,-50%) scale(.5);opacity:.8}
  100%{transform:translate(-50%,-50%) scale(1.7);opacity:0}
}
@media(max-width:680px){
  .ussd-promo{flex-direction:column;text-align:center;padding:24px}
  .ussd-promo-text{margin-left:auto;margin-right:auto}
  .ussd-promo-networks{justify-content:center}
}
</style>

<div class="g75 fu3" style="margin-bottom:20px">
  <div>
    <div class="card mb-16">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-shield-check"></i>Groups You Manage</div>
        <a href="<?=APP_URL?>/groups/create.php" class="btn btn-outline btn-sm"><i class="bi bi-plus"></i>New</a>
      </div>
      <?php if($managed): ?>
      <div class="tbl-wrap"><table class="data-table">
        <thead><tr><th>Group</th><th>Contribution</th><th>Members</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach($managed as $g): ?>
        <tr data-searchable>
          <td><div class="fw7"><?=e($g['name'])?></div><div class="text-sm text-muted"><?=e($g['code'])?></div></td>
          <td><?=money($g['contribution_amount'])?><span class="text-xs text-muted">/<?=strtolower($g['frequency'])?></span></td>
          <td><?=$g['mc']?>/<?=$g['max_members']?></td>
          <td><span class="badge badge-<?=strtolower($g['status'])?>"><?=e($g['status'])?></span></td>
          <td><a href="<?=APP_URL?>/groups/detail.php?id=<?=$g['id']?>" class="btn btn-ghost btn-sm">View</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?>
      <div class="empty-state"><div class="empty-icon"><i class="bi bi-people"></i></div><h3>No groups yet</h3><p>Create your first Susu group.</p><a href="<?=APP_URL?>/groups/create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus"></i>Create Group</a></div>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-header"><div class="card-title"><i class="bi bi-person-badge"></i>Groups You Belong To</div></div>
      <?php if($member): ?>
      <div class="tbl-wrap"><table class="data-table">
        <thead><tr><th>Group</th><th>Amount</th><th>Position</th><th></th></tr></thead>
        <tbody>
        <?php foreach($member as $g): ?>
        <tr>
          <td><div class="fw7"><?=e($g['name'])?></div><div class="text-sm text-muted"><?=e($g['code'])?></div></td>
          <td><?=money($g['contribution_amount'])?></td>
          <td><span class="rot-num"><?=$g['rotation_position']?></span></td>
          <td><a href="<?=APP_URL?>/groups/detail.php?id=<?=$g['id']?>" class="btn btn-ghost btn-sm">View</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?>
      <div class="empty-state"><div class="empty-icon"><i class="bi bi-person-plus"></i></div><p>Ask your treasurer to add you to a group.</p></div>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:16px">
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="bi bi-calendar-check"></i>Upcoming Payouts</div></div>
      <?php if($upcoming): ?>
        <?php foreach($upcoming as $r): ?>
        <a href="<?=APP_URL?>/rounds/detail.php?id=<?=$r['id']?>" style="display:flex;align-items:center;justify-content:space-between;padding:13px 20px;border-bottom:1px solid var(--n100);color:inherit;transition:background .15s" onmouseover="this.style.background='#f0faf3'" onmouseout="this.style.background=''">
          <div><div class="fw7 text-sm"><?=e($r['gname'])?></div><div class="text-xs text-muted">Round <?=$r['round_number']?> · Due <?=e($r['due_date'])?></div></div>
          <div class="fw7" style="color:var(--g600);font-size:14px"><?=money($r['contribution_amount']*$r['total_rounds'])?></div>
        </a>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state" style="padding:28px"><div class="empty-icon" style="width:44px;height:44px;font-size:20px"><i class="bi bi-calendar-x"></i></div><p>No upcoming payouts.</p></div>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-header"><div class="card-title"><i class="bi bi-clock-history"></i>Recent Activity</div></div>
      <?php if($recent): ?>
        <?php foreach($recent as $c): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 20px;border-bottom:1px solid var(--n100)">
          <div><div class="fw7 text-sm"><?=e($c['gname'])?></div><div class="text-xs text-muted"><?=date('M j',strtotime($c['created_at']))?></div></div>
          <div style="text-align:right"><div class="fw7 text-sm" style="color:var(--g600)"><?=money($c['amount'])?></div><span class="badge badge-<?=strtolower($c['status'])?>"><?=e($c['status'])?></span></div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state" style="padding:28px"><p>No recent activity.</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Charts Section -->
<div class="g2 fu4 mt-24">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="bi bi-bar-chart-line"></i>Monthly Contributions</div>
    </div>
    <div class="card-body">
      <canvas id="contribChart" height="180"></canvas>
    </div>
  </div>
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="bi bi-pie-chart"></i>Payment Methods</div>
    </div>
    <div class="card-body">
      <canvas id="methodChart" height="180"></canvas>
    </div>
  </div>
</div>

<?php
// Chart data: contributions per month (last 6 months)
$chartData = [];
for($i=5;$i>=0;$i--){
  $month = date('Y-m', strtotime("-$i months"));
  $label = date('M Y', strtotime("-$i months"));
  $stmt2 = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE member_id=? AND status='CONFIRMED' AND DATE_FORMAT(confirmed_at,'%Y-%m')=?");
  $stmt2->execute([$uid,$month]); $amt=$stmt2->fetchColumn();
  $chartData[] = ['label'=>$label,'amount'=>(float)$amt];
}

// Payment method breakdown
$methods = db()->prepare("SELECT method, COUNT(*) as cnt FROM contributions WHERE member_id=? AND status='CONFIRMED' GROUP BY method");
$methods->execute([$uid]); $methods=$methods->fetchAll();
?>

<script>
// Monthly contributions chart
const ctx1 = document.getElementById('contribChart').getContext('2d');
new Chart(ctx1, {
  type: 'bar',
  data: {
    labels: <?=json_encode(array_column($chartData,'label'))?>,
    datasets: [{
      label: 'GHS Contributed',
      data: <?=json_encode(array_column($chartData,'amount'))?>,
      backgroundColor: 'rgba(34,130,68,.7)',
      borderColor: '#1a6e3a',
      borderWidth: 2,
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.05)' } },
      x: { grid: { display: false } }
    }
  }
});

// Method chart
const ctx2 = document.getElementById('methodChart').getContext('2d');
new Chart(ctx2, {
  type: 'doughnut',
  data: {
    labels: <?=json_encode(array_column($methods,'method'))?>,
    datasets: [{
      data: <?=json_encode(array_column($methods,'cnt'))?>,
      backgroundColor: ['#2e9e56','#3182ce','#f59e0b'],
      borderWidth: 0,
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { position: 'bottom', labels: { padding: 16, font: { size: 12 } } }
    }
  }
});
</script>

<?php require '../includes/footer.php'; ?>
