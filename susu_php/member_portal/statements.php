<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];
if(isset($_GET['download'])&&$_GET['download']==='pdf'){
  try{
    $s=db()->prepare("SELECT c.*,g.name AS gname,r.round_number FROM contributions c JOIN rounds r ON r.id=c.round_id JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id WHERE c.member_id=? AND c.status='CONFIRMED' ORDER BY c.created_at DESC");
    $s->execute([$uid]);$rows=$s->fetchAll();
    $total=array_sum(array_column($rows,'amount'));
  }catch(Exception $e){ $rows=[];$total=0; }
  ob_end_clean();
  echo '<!DOCTYPE html><html><head><title>Savings Statement</title><style>body{font-family:Arial,sans-serif;padding:40px;color:#111}h1{color:#412402}h2{color:#633806;margin-top:0}table{width:100%;border-collapse:collapse;margin-top:20px}th,td{border:1px solid #ddd;padding:10px;text-align:left;font-size:14px}th{background:#412402;color:#fff}.total{font-weight:bold;font-size:18px;margin:16px 0;color:#412402}.info{display:flex;gap:40px;margin:16px 0;font-size:14px}.info div{line-height:1.8}@media print{.no-print{display:none}}</style></head><body>';
  echo '<h1>🐷 '.APP_NAME.' — Savings Statement</h1>';
  echo '<div class="info"><div><strong>Member Name:</strong> '.htmlspecialchars($u['full_name']).'<br><strong>Member Code:</strong> '.htmlspecialchars($u['member_code']).'<br><strong>Phone:</strong> '.htmlspecialchars('0'.substr(preg_replace('/[^0-9]/','',$u['phone']),-9)).'</div><div><strong>Generated:</strong> '.date('F j, Y g:i A').'<br><strong>Period:</strong> All time<br><strong>Status:</strong> Active</div></div>';
  echo '<div class="total">Total Confirmed Savings: GHS '.number_format($total,2).'</div>';
  echo '<table><thead><tr><th>Date</th><th>Group</th><th>Round</th><th>Method</th><th>Amount (GHS)</th></tr></thead><tbody>';
  foreach($rows as $c) echo '<tr><td>'.date('M j, Y',strtotime($c['confirmed_at'])).'</td><td>'.htmlspecialchars($c['gname']).'</td><td>Round '.$c['round_number'].'</td><td>'.htmlspecialchars($c['method']??'CASH').'</td><td>'.number_format($c['amount'],2).'</td></tr>';
  echo '</tbody></table><br><div class="no-print"><button onclick="window.print()" style="background:#412402;color:#fff;padding:10px 20px;border:none;border-radius:8px;font-size:14px;cursor:pointer">🖨️ Print / Save PDF</button> &nbsp; <button onclick="window.close()" style="padding:10px 20px;border:1px solid #ccc;border-radius:8px;font-size:14px;cursor:pointer">Close</button></div></body></html>';
  exit;
}
try{
  $s=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE member_id=? AND status='CONFIRMED'");$s->execute([$uid]);$totalSaved=$s->fetchColumn();
  $s=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payouts WHERE recipient_id=? AND status='COMPLETED'");$s->execute([$uid]);$totalRec=$s->fetchColumn();
  $s=db()->prepare("SELECT COUNT(*) FROM contributions WHERE member_id=? AND status='CONFIRMED'");$s->execute([$uid]);$txnCount=$s->fetchColumn();
  $s=db()->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') AS mo,COALESCE(SUM(amount),0) AS total,COUNT(*) AS cnt FROM contributions WHERE member_id=? AND status='CONFIRMED' GROUP BY mo ORDER BY mo DESC LIMIT 12");$s->execute([$uid]);$monthly=$s->fetchAll();
}catch(Exception $e){ $totalSaved=$totalRec=$txnCount=0;$monthly=[]; }
$pageTitle='Statements'; $pageKey='statements';
require __DIR__.'/inc/mp_layout.php';
?>
<div class="mp-page-hdr mp-fu1"><h1>Statements</h1><p>Download your savings and contribution reports.</p></div>
<div class="mp-g3 mp-mb mp-fu2">
  <div class="mp-stat amber" style="border-radius:16px"><div class="mp-stat-icon amber"><i class="bi bi-piggy-bank-fill"></i></div><div><div class="mp-stat-label">Total Saved</div><div class="mp-stat-value sm"><?=money($totalSaved)?></div></div></div>
  <div class="mp-stat green" style="border-radius:16px"><div class="mp-stat-icon green"><i class="bi bi-wallet2"></i></div><div><div class="mp-stat-label">Total Received</div><div class="mp-stat-value sm"><?=money($totalRec)?></div></div></div>
  <div class="mp-stat blue" style="border-radius:16px"><div class="mp-stat-icon blue"><i class="bi bi-list-check"></i></div><div><div class="mp-stat-label">Transactions</div><div class="mp-stat-value"><?=$txnCount?></div></div></div>
</div>
<div class="mp-g2 mp-fu3">
  <div class="mp-card">
    <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-file-earmark-text"></i>Download Reports</div></div>
    <div class="mp-card-body" style="display:flex;flex-direction:column;gap:12px">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:#FDF6EC;border-radius:10px;border:1px solid #FAC775">
        <div>
          <div style="font-family:var(--fh);font-weight:700;font-size:13.5px;color:#111827">Savings Statement</div>
          <div style="font-size:12px;color:#6b7280;margin-top:2px">All confirmed contributions · Opens print-ready PDF</div>
        </div>
        <a href="?download=pdf" target="_blank" class="mp-btn mp-btn-primary mp-btn-sm">
          <i class="bi bi-file-earmark-arrow-down"></i>Download PDF
        </a>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:#f9fafb;border-radius:10px;border:1px solid #e5e7eb">
        <div>
          <div style="font-family:var(--fh);font-weight:700;font-size:13.5px;color:#111827">Payout Report</div>
          <div style="font-size:12px;color:#6b7280;margin-top:2px">All received payouts · View online</div>
        </div>
        <a href="<?=APP_URL?>/member_portal/payouts.php" class="mp-btn mp-btn-outline mp-btn-sm"><i class="bi bi-eye"></i>View</a>
      </div>
    </div>
  </div>
  <div class="mp-card">
    <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-bar-chart-fill"></i>Monthly Breakdown</div></div>
    <?php if($monthly): ?>
    <div class="mp-tbl-wrap"><table class="mp-tbl">
      <thead><tr><th>Month</th><th>Payments</th><th>Total</th></tr></thead>
      <tbody>
      <?php foreach($monthly as $m): ?>
      <tr><td class="mp-fw"><?=date('F Y',strtotime($m['mo'].'-01'))?></td><td><?=$m['cnt']?></td><td class="mp-fw" style="color:#059669"><?=money($m['total'])?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?><div class="mp-empty"><p>No data yet.</p></div><?php endif; ?>
  </div>
</div>
<?php require __DIR__.'/inc/mp_end.php'; ?>
