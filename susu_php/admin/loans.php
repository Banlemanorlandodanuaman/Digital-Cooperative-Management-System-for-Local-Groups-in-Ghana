<?php
// ═══════════════════════════════════════════════════════
//  ADMIN LOANS — All processing BEFORE header.php
// ═══════════════════════════════════════════════════════
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$user = current_user();

// Block non-admins BEFORE any HTML
if($user['role'] !== 'ADMIN'){
    flash('danger','Access denied. Administrator only.');
    header('Location:'.APP_URL.'/dashboard/'); exit;
}

// ── Auto-create loans tables if missing ──────────────────
try {
    db()->query("SELECT 1 FROM loans LIMIT 1");
} catch(Exception $e) {
    db()->exec("CREATE TABLE IF NOT EXISTS loans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        group_id INT NULL,
        amount_requested DECIMAL(10,2) NOT NULL,
        amount_approved DECIMAL(10,2) NULL,
        interest_rate DECIMAL(5,2) DEFAULT 0.00,
        term_months INT DEFAULT 1,
        total_repayable DECIMAL(10,2) NULL,
        purpose TEXT NULL,
        status ENUM('PENDING','APPROVED','REJECTED','ACTIVE','COMPLETED','DEFAULTED') DEFAULT 'PENDING',
        admin_notes TEXT NULL,
        applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        reviewed_at DATETIME NULL,
        reviewed_by INT NULL,
        disbursed_at DATETIME NULL,
        due_date DATE NULL,
        FOREIGN KEY (member_id) REFERENCES users(id)
    )");
    db()->exec("CREATE TABLE IF NOT EXISTS loan_repayments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loan_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        method ENUM('MOMO','CASH') DEFAULT 'CASH',
        momo_reference VARCHAR(100) NULL,
        recorded_by INT NULL,
        status ENUM('PENDING','CONFIRMED','FAILED') DEFAULT 'CONFIRMED',
        notes TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (loan_id) REFERENCES loans(id)
    )");
}

// ── Handle POST BEFORE header.php ────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])){
    $action = $_POST['action'];
    $lid    = (int)($_POST['loan_id'] ?? 0);

    if($action==='approve' && $lid){
        $approved = (float)$_POST['amount_approved'];
        $rate     = (float)$_POST['interest_rate'];
        $term     = (int)$_POST['term_months'];
        $notes    = trim($_POST['admin_notes']??'');
        $total    = $approved + ($approved * $rate / 100);
        $due      = date('Y-m-d', strtotime("+{$term} months"));
        db()->prepare("UPDATE loans SET status='APPROVED',amount_approved=?,interest_rate=?,term_months=?,total_repayable=?,admin_notes=?,reviewed_at=NOW(),reviewed_by=?,disbursed_at=NOW(),due_date=? WHERE id=?")
           ->execute([$approved,$rate,$term,$total,$notes,$user['id'],$due,$lid]);
        $mid = db()->prepare("SELECT member_id FROM loans WHERE id=?"); $mid->execute([$lid]); $mid=$mid->fetchColumn();
        if(function_exists('notify')) notify($mid,'LOAN_APPROVED','✅ Loan Approved!','Your loan of '.money($approved).' has been approved. Due: '.$due.'.',APP_URL.'/member_portal/loans.php','cash-coin','success');
        flash('success','Loan approved successfully. Member has been notified.');
    }
    elseif($action==='reject' && $lid){
        $notes = trim($_POST['admin_notes']??'');
        db()->prepare("UPDATE loans SET status='REJECTED',admin_notes=?,reviewed_at=NOW(),reviewed_by=? WHERE id=?")->execute([$notes,$user['id'],$lid]);
        $mid=db()->prepare("SELECT member_id FROM loans WHERE id=?");$mid->execute([$lid]);$mid=$mid->fetchColumn();
        if(function_exists('notify')) notify($mid,'LOAN_REJECTED','❌ Loan Rejected','Your loan application could not be approved at this time.',APP_URL.'/member_portal/loans.php','x-circle','danger');
        flash('warning','Loan application rejected.');
    }
    elseif($action==='repayment' && $lid){
        $amount = (float)$_POST['repay_amount'];
        $method = $_POST['repay_method']??'CASH';
        $notes  = trim($_POST['repay_notes']??'');
        db()->prepare("INSERT INTO loan_repayments(loan_id,amount,method,recorded_by,status,notes) VALUES(?,?,?,?,?,?)")
           ->execute([$lid,$amount,$method,$user['id'],'CONFIRMED',$notes]);
        $paidQ=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM loan_repayments WHERE loan_id=? AND status='CONFIRMED'");$paidQ->execute([$lid]);$paidTotal=(float)$paidQ->fetchColumn();
        $loanQ=db()->prepare("SELECT total_repayable,member_id FROM loans WHERE id=?");$loanQ->execute([$lid]);$loanRow=$loanQ->fetch();
        if($loanRow && $paidTotal>=(float)$loanRow['total_repayable']){
            db()->prepare("UPDATE loans SET status='COMPLETED' WHERE id=?")->execute([$lid]);
            if(function_exists('notify')) notify($loanRow['member_id'],'LOAN_COMPLETE','🎉 Loan Fully Repaid!','Congratulations! Your loan has been fully repaid.',APP_URL.'/member_portal/loans.php','check-circle','success');
        } else {
            db()->prepare("UPDATE loans SET status='ACTIVE' WHERE id=? AND status='APPROVED'")->execute([$lid]);
        }
        flash('success','Repayment of '.money($amount).' recorded successfully.');
    }
    elseif($action==='mark_defaulted' && $lid){
        db()->prepare("UPDATE loans SET status='DEFAULTED' WHERE id=?")->execute([$lid]);
        flash('warning','Loan marked as defaulted.');
    }
    header('Location:'.APP_URL.'/admin/loans.php'.($lid&&$action!=='repayment'?'':($lid?'?view='.$lid:''))); exit;
}

// ── Load data ─────────────────────────────────────────────
$filter = $_GET['status'] ?? 'all';
$search = trim($_GET['q'] ?? '');
$where  = "WHERE 1=1"; $params = [];
if($filter!=='all'){ $where.=" AND l.status=?"; $params[]=strtoupper($filter); }
if($search){ $where.=" AND (u.full_name LIKE ? OR u.phone LIKE ? OR u.member_code LIKE ?)"; $params=array_merge($params,["%$search%","%$search%","%$search%"]); }

try{
    $loans=db()->prepare("SELECT l.*,u.full_name,u.phone,u.member_code,u.network,
        COALESCE(g.name,'—') AS gname,
        (SELECT COALESCE(SUM(r.amount),0) FROM loan_repayments r WHERE r.loan_id=l.id AND r.status='CONFIRMED') AS paid_amount
        FROM loans l JOIN users u ON u.id=l.member_id LEFT JOIN groups_ g ON g.id=l.group_id $where ORDER BY l.applied_at DESC");
    $loans->execute($params); $loans=$loans->fetchAll();
}catch(Exception $e){ $loans=[]; }

try{
    $stats=[
        'total'    =>db()->query("SELECT COUNT(*) FROM loans")->fetchColumn(),
        'pending'  =>db()->query("SELECT COUNT(*) FROM loans WHERE status='PENDING'")->fetchColumn(),
        'active'   =>db()->query("SELECT COUNT(*) FROM loans WHERE status='ACTIVE'")->fetchColumn(),
        'approved' =>db()->query("SELECT COUNT(*) FROM loans WHERE status='APPROVED'")->fetchColumn(),
        'completed'=>db()->query("SELECT COUNT(*) FROM loans WHERE status='COMPLETED'")->fetchColumn(),
        'defaulted'=>db()->query("SELECT COUNT(*) FROM loans WHERE status='DEFAULTED'")->fetchColumn(),
        'disbursed'=>db()->query("SELECT COALESCE(SUM(amount_approved),0) FROM loans WHERE status IN ('APPROVED','ACTIVE','COMPLETED')")->fetchColumn(),
        'repaid'   =>db()->query("SELECT COALESCE(SUM(amount),0) FROM loan_repayments WHERE status='CONFIRMED'")->fetchColumn(),
    ];
}catch(Exception $e){ $stats=array_fill_keys(['total','pending','active','approved','completed','defaulted','disbursed','repaid'],0); }

// Detail view
$viewLoan=null; $viewRepayments=[];
if(isset($_GET['view'])){
    $vid=(int)$_GET['view'];
    try{
        $q=db()->prepare("SELECT l.*,u.full_name,u.phone,u.member_code,u.network,COALESCE(g.name,'—') AS gname,
            (SELECT COALESCE(SUM(r.amount),0) FROM loan_repayments r WHERE r.loan_id=l.id AND r.status='CONFIRMED') AS paid_amount
            FROM loans l JOIN users u ON u.id=l.member_id LEFT JOIN groups_ g ON g.id=l.group_id WHERE l.id=?");
        $q->execute([$vid]); $viewLoan=$q->fetch();
        if($viewLoan){
            $q2=db()->prepare("SELECT lr.*,u.full_name AS rbn FROM loan_repayments lr LEFT JOIN users u ON u.id=lr.recorded_by WHERE lr.loan_id=? ORDER BY lr.created_at DESC");
            $q2->execute([$vid]); $viewRepayments=$q2->fetchAll();
        }
    }catch(Exception $e){ $viewLoan=null; }
}

// ── Now open HTML ─────────────────────────────────────────
$pageTitle  = 'Loan Management';
$topbarChip = 'Admin';
require '../includes/header.php';
?>

<!-- Back nav -->
<div class="page-nav fu1">
  <a href="<?=APP_URL?>/dashboard/" class="btn-back">
    <i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard
  </a>
</div>

<!-- Hero banner -->
<div style="background:linear-gradient(135deg,#1a1a2e 0%,#16213e 50%,#0f3460 100%);border-radius:20px;padding:28px 32px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;position:relative;overflow:hidden" class="fu1">
  <div style="position:relative;z-index:1">
    <div style="display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.1);color:rgba(255,255,255,.8);padding:5px 13px;border-radius:999px;font-size:11.5px;font-weight:700;font-family:var(--fh);border:1px solid rgba(255,255,255,.12);margin-bottom:10px">
      <i class="bi bi-bank2"></i> Loan Management
    </div>
    <h1 style="color:#fff;font-family:var(--fh);font-size:24px;font-weight:800;letter-spacing:-.4px;margin-bottom:6px">Member Loan Applications</h1>
    <p style="color:rgba(255,255,255,.6);font-size:13.5px">Review, approve and monitor all loan applications.</p>
  </div>
  <div style="display:flex;gap:24px;position:relative;z-index:1;flex-shrink:0">
    <?php foreach([['Pending',$stats['pending'],'#f59e0b'],['Active',$stats['active'],'#22c55e'],['Disbursed',money($stats['disbursed']),'#60a5fa']] as $s): ?>
    <div style="text-align:center">
      <div style="color:rgba(255,255,255,.5);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px"><?=$s[0]?></div>
      <div style="color:<?=$s[2]?>;font-family:var(--fh);font-weight:800;font-size:20px"><?=$s[1]?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="position:absolute;right:-20px;top:-20px;width:200px;height:200px;background:rgba(255,255,255,.03);border-radius:50%"></div>
</div>

<!-- Stats -->
<div class="stats-grid fu2" style="grid-template-columns:repeat(5,1fr);margin-bottom:24px">
  <?php foreach([
    ['Total',     $stats['total'],    'blue',  'bi-file-earmark-text'],
    ['Pending',   $stats['pending'],  'amber', 'bi-hourglass-split'],
    ['Active',    $stats['active'],   'green', 'bi-check-circle'],
    ['Completed', $stats['completed'],'purple','bi-trophy'],
    ['Defaulted', $stats['defaulted'],'red',   'bi-exclamation-triangle'],
  ] as $c): ?>
  <div class="stat-card <?=$c[2]?>">
    <div class="stat-icon <?=$c[2]?>"><i class="bi <?=$c[3]?>"></i></div>
    <div><div class="stat-label"><?=$c[0]?></div><div class="stat-value"><?=$c[1]?></div></div>
  </div>
  <?php endforeach; ?>
</div>

<?php if($viewLoan): ?>
<!-- ═══ LOAN DETAIL ════════════════════════════════════════ -->
<div style="margin-bottom:16px">
  <a href="<?=APP_URL?>/admin/loans.php" class="btn-back">
    <i class="bi bi-arrow-left-circle-fill"></i> Back to All Loans
  </a>
</div>
<div class="g2 fu2">
  <div>
    <div class="card mb-16">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-file-earmark-text"></i>Loan #<?=$viewLoan['id']?></div>
        <span class="badge badge-<?=strtolower($viewLoan['status'])?>"><?=e($viewLoan['status'])?></span>
      </div>
      <div class="card-body">
        <!-- Member info -->
        <div style="display:flex;align-items:center;gap:12px;padding:14px;background:var(--n50);border-radius:10px;margin-bottom:16px">
          <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--g400),var(--g700));display:flex;align-items:center;justify-content:center;font-size:17px;font-weight:800;color:#fff;font-family:var(--fh);flex-shrink:0">
            <?=strtoupper(substr($viewLoan['full_name'],0,1))?>
          </div>
          <div>
            <div style="font-family:var(--fh);font-weight:800;font-size:14px"><?=e($viewLoan['full_name'])?></div>
            <div style="font-size:12px;color:var(--n500)"><?=e($viewLoan['phone'])?> · <?=e($viewLoan['member_code'])?> · <?=e($viewLoan['gname'])?></div>
          </div>
        </div>
        <!-- Details grid -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0;border:1px solid var(--n100);border-radius:10px;overflow:hidden;margin-bottom:14px">
          <?php foreach([
            ['Requested',money($viewLoan['amount_requested'])],
            ['Approved',$viewLoan['amount_approved']?money($viewLoan['amount_approved']):'—'],
            ['Interest Rate',$viewLoan['interest_rate'].'%'],
            ['Term',$viewLoan['term_months'].' month'.($viewLoan['term_months']!=1?'s':'')],
            ['Total Repayable',$viewLoan['total_repayable']?money($viewLoan['total_repayable']):'—'],
            ['Repaid',money($viewLoan['paid_amount'])],
            ['Outstanding',money(max(0,($viewLoan['total_repayable']??0)-$viewLoan['paid_amount']))],
            ['Due Date',$viewLoan['due_date']?date('M j, Y',strtotime($viewLoan['due_date'])):'—'],
          ] as $d): ?>
          <div style="padding:10px 14px;border-bottom:1px solid var(--n100);border-right:1px solid var(--n100)">
            <div style="font-size:10.5px;font-weight:700;color:var(--n400);text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px"><?=$d[0]?></div>
            <div style="font-family:var(--fh);font-weight:700;font-size:14px"><?=$d[1]?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if($viewLoan['purpose']): ?>
        <div style="padding:12px 14px;background:var(--n50);border-radius:8px;border-left:3px solid var(--g400);margin-bottom:10px">
          <div style="font-size:11px;font-weight:700;color:var(--n400);text-transform:uppercase;margin-bottom:4px">Purpose</div>
          <div style="font-size:13.5px;color:var(--n700)"><?=e($viewLoan['purpose'])?></div>
        </div>
        <?php endif; ?>
        <?php if($viewLoan['total_repayable']>0):$pct=min(100,round($viewLoan['paid_amount']/$viewLoan['total_repayable']*100)); ?>
        <div style="margin-top:12px">
          <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--n500);margin-bottom:5px">
            <span>Repayment Progress</span><span style="font-weight:700;color:<?=$pct>=100?'var(--g600)':'var(--amber)'?>"><?=$pct?>%</span>
          </div>
          <div class="progress"><div class="progress-bar" style="width:<?=$pct?>%;background:<?=$pct>=100?'var(--g500)':'linear-gradient(90deg,#60a5fa,#2563eb)'?>"></div></div>
          <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--n400);margin-top:4px">
            <span>Paid: <?=money($viewLoan['paid_amount'])?></span>
            <span>Remaining: <?=money(max(0,($viewLoan['total_repayable']??0)-$viewLoan['paid_amount']))?></span>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <!-- Repayment history -->
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="bi bi-clock-history"></i>Repayment History</div></div>
      <?php if($viewRepayments): ?>
      <div class="tbl-wrap"><table class="data-table">
        <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Recorded By</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach($viewRepayments as $r): ?>
        <tr>
          <td class="text-sm"><?=date('M j, Y',strtotime($r['created_at']))?></td>
          <td class="fw7" style="color:var(--g600)"><?=money($r['amount'])?></td>
          <td><span class="net net-<?=strtolower($r['method'])?>"><?=e($r['method'])?></span></td>
          <td class="text-sm"><?=e($r['rbn']??'—')?></td>
          <td class="text-sm text-muted"><?=e($r['notes']??'—')?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?>
      <div class="empty-state" style="padding:28px"><p>No repayments recorded yet.</p></div>
      <?php endif; ?>
    </div>
  </div>
  <!-- Actions -->
  <div style="display:flex;flex-direction:column;gap:16px">
    <?php if($viewLoan['status']==='PENDING'): ?>
    <!-- Approve -->
    <div class="card" style="border:2px solid var(--g200)">
      <div class="card-header" style="background:var(--g50)">
        <div class="card-title" style="color:var(--g700)"><i class="bi bi-check-circle-fill"></i>Approve Loan</div>
      </div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="action" value="approve">
          <input type="hidden" name="loan_id" value="<?=$viewLoan['id']?>">
          <div class="form-group">
            <label class="form-label" style="font-size:14px;font-weight:700">Approved Amount (GHS) <span class="req">*</span></label>
            <div class="input-group"><span class="input-pfx">GHS</span>
            <input type="number" name="amount_approved" step="0.01" class="form-control" style="padding:13px 14px;font-size:15px" value="<?=$viewLoan['amount_requested']?>" required min="1"></div>
          </div>
          <div class="g2" style="gap:12px">
            <div class="form-group">
              <label class="form-label" style="font-size:14px;font-weight:700">Interest Rate (%)</label>
              <div class="input-group"><input type="number" name="interest_rate" step="0.1" class="form-control" style="padding:13px 14px;font-size:15px" value="5" min="0" max="100"><span class="input-pfx">%</span></div>
            </div>
            <div class="form-group">
              <label class="form-label" style="font-size:14px;font-weight:700">Term (Months)</label>
              <select name="term_months" class="form-select" style="padding:13px 14px;font-size:15px">
                <?php foreach([1,2,3,6,12] as $m): ?><option value="<?=$m?>" <?=$m==3?'selected':''?>><?=$m?> Month<?=$m!=1?'s':''?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" style="font-size:14px;font-weight:700">Admin Notes</label>
            <textarea name="admin_notes" class="form-control" rows="2" style="padding:13px 14px;font-size:14px" placeholder="Approval conditions or notes…"></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-full" style="padding:14px;font-size:15px;font-weight:800;border-radius:10px" data-confirm="Approve this loan application?">
            <i class="bi bi-check-circle-fill" style="font-size:17px"></i> Approve &amp; Disburse
          </button>
        </form>
      </div>
    </div>
    <!-- Reject -->
    <div class="card" style="border:2px solid var(--red3)">
      <div class="card-header" style="background:var(--red2)">
        <div class="card-title" style="color:var(--red)"><i class="bi bi-x-circle-fill"></i>Reject Application</div>
      </div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="action" value="reject">
          <input type="hidden" name="loan_id" value="<?=$viewLoan['id']?>">
          <div class="form-group">
            <label class="form-label" style="font-size:14px;font-weight:700">Reason for Rejection <span class="req">*</span></label>
            <textarea name="admin_notes" class="form-control" rows="3" style="padding:13px 14px;font-size:14px" placeholder="Explain why the loan is being rejected…" required></textarea>
          </div>
          <button type="submit" class="btn btn-danger btn-full" style="padding:14px;font-size:15px;font-weight:800;border-radius:10px" data-confirm="Reject this loan? This cannot be undone.">
            <i class="bi bi-x-circle-fill" style="font-size:17px"></i> Reject Application
          </button>
        </form>
      </div>
    </div>
    <?php endif; ?>
    <?php if(in_array($viewLoan['status'],['APPROVED','ACTIVE'])): ?>
    <!-- Record Repayment -->
    <div class="card">
      <div class="card-header"><div class="card-title"><i class="bi bi-cash-coin"></i>Record Repayment</div></div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="action" value="repayment">
          <input type="hidden" name="loan_id" value="<?=$viewLoan['id']?>">
          <div class="form-group">
            <label class="form-label" style="font-size:14px;font-weight:700">Amount (GHS) <span class="req">*</span></label>
            <div class="input-group"><span class="input-pfx">GHS</span>
            <input type="number" name="repay_amount" step="0.01" class="form-control" style="padding:13px 14px;font-size:15px" placeholder="0.00" required min="0.01"></div>
          </div>
          <div class="form-group">
            <label class="form-label" style="font-size:14px;font-weight:700">Payment Method</label>
            <select name="repay_method" class="form-select" style="padding:13px 14px;font-size:15px">
              <option value="CASH">💵 Cash</option>
              <option value="MOMO">📱 MoMo</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" style="font-size:14px;font-weight:700">Notes (optional)</label>
            <input type="text" name="repay_notes" class="form-control" style="padding:13px 14px;font-size:14px" placeholder="Reference or note…">
          </div>
          <button type="submit" class="btn btn-primary btn-full" style="padding:14px;font-size:15px;font-weight:800;border-radius:10px">
            <i class="bi bi-cash-coin" style="font-size:17px"></i> Record Repayment
          </button>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="action" value="mark_defaulted">
          <input type="hidden" name="loan_id" value="<?=$viewLoan['id']?>">
          <button type="submit" class="btn btn-danger btn-full" style="padding:12px;font-size:14px;font-weight:700;border-radius:10px" data-confirm="Mark this loan as defaulted?">
            <i class="bi bi-exclamation-triangle"></i> Mark as Defaulted
          </button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php else: ?>
<!-- ═══ LOAN LIST ══════════════════════════════════════════ -->
<div class="card fu3">
  <div class="card-header">
    <div class="card-title"><i class="bi bi-bank2"></i>All Loan Applications (<?=count($loans)?>)</div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <?php foreach(['all'=>'All','pending'=>'Pending','approved'=>'Approved','active'=>'Active','completed'=>'Completed','rejected'=>'Rejected','defaulted'=>'Defaulted'] as $k=>$v): ?>
        <a href="?status=<?=$k?>" style="padding:5px 14px;border-radius:999px;font-size:12px;font-weight:700;font-family:var(--fh);text-decoration:none;border:1.5px solid <?=$filter===$k?'var(--g700)':'var(--n200)'?>;background:<?=$filter===$k?'var(--g700)':'var(--white)'?>;color:<?=$filter===$k?'#fff':'var(--n500)'?>;transition:all .2s"><?=$v?></a>
        <?php endforeach; ?>
      </div>
      <form method="get" style="display:flex;gap:6px">
        <input type="hidden" name="status" value="<?=e($filter)?>">
        <input type="text" name="q" value="<?=e($search)?>" class="form-control" placeholder="Search member…" style="width:180px;padding:8px 12px;font-size:13px">
        <button type="submit" class="btn btn-ghost btn-sm"><i class="bi bi-search"></i></button>
      </form>
    </div>
  </div>
  <?php if($loans): ?>
  <div class="tbl-wrap"><table class="data-table">
    <thead><tr><th>#</th><th>Member</th><th>Group</th><th>Requested</th><th>Approved</th><th>Repaid</th><th>Due</th><th>Status</th><th>Applied</th><th></th></tr></thead>
    <tbody>
    <?php foreach($loans as $l):
      $outstanding=max(0,($l['total_repayable']??0)-$l['paid_amount']);
      $pct=$l['total_repayable']>0?min(100,round($l['paid_amount']/$l['total_repayable']*100)):0;
    ?>
    <tr data-searchable>
      <td class="text-sm text-muted">#<?=$l['id']?></td>
      <td>
        <div class="fw7"><?=e($l['full_name'])?></div>
        <div class="text-xs text-muted"><?=e($l['phone'])?></div>
        <span class="net net-<?=strtolower($l['network'])?>"><?=e($l['network'])?></span>
      </td>
      <td class="text-sm"><?=e($l['gname'])?></td>
      <td class="fw7"><?=money($l['amount_requested'])?></td>
      <td class="fw7" style="color:var(--g600)"><?=$l['amount_approved']?money($l['amount_approved']):'—'?></td>
      <td>
        <div class="fw7"><?=money($l['paid_amount'])?></div>
        <?php if($l['total_repayable']>0): ?><div class="progress" style="width:80px;margin-top:4px"><div class="progress-bar" style="width:<?=$pct?>%"></div></div><?php endif; ?>
      </td>
      <td class="text-sm <?=($l['due_date']&&$l['due_date']<date('Y-m-d')&&in_array($l['status'],['APPROVED','ACTIVE']))?'text-danger':''?>">
        <?=$l['due_date']?date('M j, Y',strtotime($l['due_date'])):'—'?>
      </td>
      <td><span class="badge badge-<?=strtolower($l['status'])?>"><?=e($l['status'])?></span></td>
      <td class="text-sm text-muted"><?=date('M j',strtotime($l['applied_at']))?></td>
      <td>
        <a href="?view=<?=$l['id']?>" class="btn btn-ghost btn-sm" style="padding:6px 12px;font-size:13px;font-weight:700">
          <i class="bi bi-eye"></i> Review
        </a>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?>
  <div class="empty-state">
    <div class="empty-icon"><i class="bi bi-bank2"></i></div>
    <h3>No loan applications<?=$filter!=='all'?' with status "'.$filter.'"':''?></h3>
    <p>Member loan applications will appear here once submitted.</p>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require '../includes/footer.php'; ?>
