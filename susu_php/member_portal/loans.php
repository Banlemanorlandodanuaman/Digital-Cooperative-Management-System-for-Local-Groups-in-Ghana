<?php
// ALL processing BEFORE layout
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/'); exit; }
$uid=(int)$u['id'];

// Auto-create loans tables if missing
try{ db()->query("SELECT 1 FROM loans LIMIT 1"); }
catch(Exception $e){
    db()->exec("CREATE TABLE IF NOT EXISTS loans(id INT AUTO_INCREMENT PRIMARY KEY,member_id INT NOT NULL,group_id INT NULL,amount_requested DECIMAL(10,2) NOT NULL,amount_approved DECIMAL(10,2) NULL,interest_rate DECIMAL(5,2) DEFAULT 0,term_months INT DEFAULT 1,total_repayable DECIMAL(10,2) NULL,purpose TEXT NULL,status ENUM('PENDING','APPROVED','REJECTED','ACTIVE','COMPLETED','DEFAULTED') DEFAULT 'PENDING',admin_notes TEXT NULL,applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,reviewed_at DATETIME NULL,reviewed_by INT NULL,disbursed_at DATETIME NULL,due_date DATE NULL,FOREIGN KEY(member_id) REFERENCES users(id))");
    db()->exec("CREATE TABLE IF NOT EXISTS loan_repayments(id INT AUTO_INCREMENT PRIMARY KEY,loan_id INT NOT NULL,amount DECIMAL(10,2) NOT NULL,method ENUM('MOMO','CASH') DEFAULT 'CASH',momo_reference VARCHAR(100) NULL,recorded_by INT NULL,status ENUM('PENDING','CONFIRMED','FAILED') DEFAULT 'CONFIRMED',notes TEXT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(loan_id) REFERENCES loans(id))");
}

// Handle POST
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])){
    if($_POST['action']==='apply'){
        $amount  = (float)($_POST['amount_requested']??0);
        $purpose = trim($_POST['purpose']??'');
        $gid     = (int)($_POST['group_id']??0) ?: null;
        if($amount<1){ flash('danger','Please enter a valid loan amount.'); }
        else{
            $ex=db()->prepare("SELECT id FROM loans WHERE member_id=? AND status IN ('PENDING','APPROVED','ACTIVE')");
            $ex->execute([$uid]);
            if($ex->fetch()){ flash('warning','You already have an active or pending loan application.'); }
            else{
                db()->prepare("INSERT INTO loans(member_id,group_id,amount_requested,purpose,status) VALUES(?,?,?,?,'PENDING')")
                   ->execute([$uid,$gid,$amount,$purpose]);
                if(function_exists('notify')) notify($uid,'LOAN_SUBMITTED','📋 Loan Application Submitted','Your loan application of '.money($amount).' has been submitted for review.',APP_URL.'/member_portal/loans.php','file-earmark-text','info');
                flash('success','Your loan application has been submitted. The administrator will review it shortly.');
                // Notify ALL admin users immediately
                try {
                    $admins = db()->query("SELECT id,full_name FROM users WHERE role='ADMIN' AND is_active=1");
                    foreach($admins->fetchAll() as $adm){
                        notify($adm['id'],'LOAN_APPLICATION',
                            'New Loan Application Received',
                            $u['full_name'].' has applied for a loan of '.money($amount).'. Please review and approve or reject.',
                            APP_URL.'/admin/loans.php',
                            'bank2','amber');
                    }
                } catch(Exception $e){}
            }
        }
        header('Location:'.APP_URL.'/member_portal/loans.php'); exit;
    }
    if($_POST['action']==='repay'){
        $lid    = (int)$_POST['loan_id'];
        $amount = (float)$_POST['repay_amount'];
        $method = $_POST['repay_method']??'CASH';
        $check  = db()->prepare("SELECT id,total_repayable FROM loans WHERE id=? AND member_id=? AND status IN ('APPROVED','ACTIVE')");
        $check->execute([$lid,$uid]); $loanRow=$check->fetch();
        if(!$loanRow){ flash('danger','Loan not found.'); }
        elseif($amount<0.01){ flash('danger','Invalid amount.'); }
        else{
            if($method === 'MOMO'){
            // ── MoMo payment — send USSD push to member ───────
            try{
                require_once __DIR__.'/../momo/MomoService.php';
                $momo     = new MomoCollectionService();
                $extId    = 'loan-'.$lid.'-'.$uid; // callback.php matches this format
                $res      = $momo->requestToPay($amount, $u['phone'], $extId,
                    'Susu Loan Repayment #'.$lid, 'Loan repayment');
                // Save as PENDING — callback.php will confirm it
                db()->prepare("INSERT INTO loan_repayments(loan_id,amount,method,momo_reference,recorded_by,status,notes) VALUES(?,?,'MOMO',?,?,'PENDING','MoMo payment initiated')")
                   ->execute([$lid,$amount,$res['reference_id'],$uid]);
                flash('success','✅ MoMo prompt sent to your phone. Approve it to complete the repayment.');
            }catch(Exception $e){
                flash('warning','MoMo unavailable: '.$e->getMessage().'. Ask your administrator to record a cash payment.');
            }
        } else {
            // ── Cash payment — confirm immediately ────────────
            db()->prepare("INSERT INTO loan_repayments(loan_id,amount,method,recorded_by,status,notes) VALUES(?,?,'CASH',?,'CONFIRMED','Cash payment by member')")
               ->execute([$lid,$amount,$uid]);
            $paid=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM loan_repayments WHERE loan_id=? AND status='CONFIRMED'");
            $paid->execute([$lid]); $paidTotal=(float)$paid->fetchColumn();
            if($paidTotal>=(float)$loanRow['total_repayable']){
                db()->prepare("UPDATE loans SET status='COMPLETED' WHERE id=?")->execute([$lid]);
                flash('success','🎉 Loan fully repaid! Congratulations.');
            } else {
                db()->prepare("UPDATE loans SET status='ACTIVE' WHERE id=? AND status='APPROVED'")->execute([$lid]);
                flash('success','Cash repayment of '.money($amount).' recorded successfully.');
            }
        }
        }
        header('Location:'.APP_URL.'/member_portal/loans.php'); exit;
    }
}

// Fetch data
try{
    $loans=db()->prepare("SELECT l.*,COALESCE(g.name,'—') AS gname,
        (SELECT COALESCE(SUM(r.amount),0) FROM loan_repayments r WHERE r.loan_id=l.id AND r.status='CONFIRMED') AS paid_amount
        FROM loans l LEFT JOIN groups_ g ON g.id=l.group_id WHERE l.member_id=? ORDER BY l.applied_at DESC");
    $loans->execute([$uid]); $loans=$loans->fetchAll();
}catch(Exception $e){ $loans=[]; }

$activeLoan=null; $pendingLoan=null;
foreach($loans as $l){
    if(!$activeLoan && in_array($l['status'],['APPROVED','ACTIVE'])) $activeLoan=$l;
    if(!$pendingLoan && $l['status']==='PENDING') $pendingLoan=$l;
}
try{
    $myGroups=db()->prepare("SELECT g.id,g.name FROM groups_ g JOIN memberships m ON m.group_id=g.id WHERE m.user_id=? AND m.is_active=1");
    $myGroups->execute([$uid]); $myGroups=$myGroups->fetchAll();
}catch(Exception $e){ $myGroups=[]; }

$totalBorrowed=array_sum(array_column(array_filter($loans,fn($l)=>$l['amount_approved']>0),'amount_approved'));
$totalRepaid=array_sum(array_column($loans,'paid_amount'));

$pageTitle='My Loans'; $pageKey='loans';
require __DIR__.'/inc/mp_layout.php';
?>

<div class="mp-page-hdr mp-fu1">
  <h1>My Loans</h1>
  <p>Apply for a loan, track your application and manage repayments.</p>
</div>

<!-- Stats -->
<div class="mp-stats mp-fu2">
  <div class="mp-stat amber">
    <div class="mp-stat-icon amber"><i class="bi bi-bank2"></i></div>
    <div><div class="mp-stat-label">Applications</div><div class="mp-stat-value"><?=count($loans)?></div></div>
  </div>
  <div class="mp-stat blue">
    <div class="mp-stat-icon blue"><i class="bi bi-cash-coin"></i></div>
    <div><div class="mp-stat-label">Total Borrowed</div><div class="mp-stat-value sm"><?=money($totalBorrowed)?></div></div>
  </div>
  <div class="mp-stat green">
    <div class="mp-stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
    <div><div class="mp-stat-label">Total Repaid</div><div class="mp-stat-value sm"><?=money($totalRepaid)?></div></div>
  </div>
  <div class="mp-stat <?=$activeLoan?'red':'amber'?>">
    <div class="mp-stat-icon <?=$activeLoan?'red':'amber'?>"><i class="bi bi-exclamation-circle"></i></div>
    <div><div class="mp-stat-label">Outstanding</div>
    <div class="mp-stat-value sm"><?=money($activeLoan?max(0,($activeLoan['total_repayable']??0)-$activeLoan['paid_amount']):0)?></div></div>
  </div>
</div>

<div class="mp-g2 mp-fu3">
  <div>
    <!-- Active loan -->
    <?php if($activeLoan): $outstanding=max(0,($activeLoan['total_repayable']??0)-$activeLoan['paid_amount']); $pct=$activeLoan['total_repayable']>0?min(100,round($activeLoan['paid_amount']/$activeLoan['total_repayable']*100)):0; ?>
    <div class="mp-card mp-mb" style="border:2px solid #FAC775">
      <div class="mp-card-header" style="background:#FDF6EC">
        <div class="mp-card-title" style="color:#854F0B"><i class="bi bi-bank2"></i>Active Loan #<?=$activeLoan['id']?></div>
        <span class="mp-badge mp-badge-<?=strtolower($activeLoan['status'])?>"><?=e($activeLoan['status'])?></span>
      </div>
      <div class="mp-card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
          <?php foreach([['Approved',money($activeLoan['amount_approved']??0)],['Interest',$activeLoan['interest_rate'].'%'],['Term',$activeLoan['term_months'].' month'.($activeLoan['term_months']!=1?'s':'')],['Total Repayable',money($activeLoan['total_repayable']??0)],['Repaid',money($activeLoan['paid_amount'])],['Outstanding',money($outstanding)]] as $d): ?>
          <div style="background:#f9fafb;border-radius:8px;padding:10px 12px">
            <div style="font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px"><?=$d[0]?></div>
            <div style="font-family:var(--fh);font-weight:800;font-size:14px;color:#111827"><?=$d[1]?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <!-- Progress -->
        <div style="margin-bottom:14px">
          <div style="display:flex;justify-content:space-between;font-size:12px;color:#6b7280;margin-bottom:5px">
            <span>Repayment Progress</span>
            <span style="font-weight:700;color:<?=$pct>=100?'#059669':'#BA7517'?>"><?=$pct?>%</span>
          </div>
          <div class="mp-progress"><div class="mp-progress-fill" style="width:<?=$pct?>%"></div></div>
          <div style="display:flex;justify-content:space-between;font-size:11px;color:#9ca3af;margin-top:4px">
            <span>Paid: <?=money($activeLoan['paid_amount'])?></span>
            <span>Due: <?=$activeLoan['due_date']?date('M j, Y',strtotime($activeLoan['due_date'])):'—'?></span>
          </div>
        </div>
        <!-- Repay form -->
        <?php if($outstanding>0): ?>
        <div style="background:#FDF6EC;border-radius:10px;padding:14px;border:1px solid #FAC775">
          <div style="font-family:var(--fh);font-weight:700;font-size:13.5px;color:#633806;margin-bottom:12px"><i class="bi bi-cash-coin"></i> Make a Repayment</div>
          <form method="post">
            <input type="hidden" name="action" value="repay">
            <input type="hidden" name="loan_id" value="<?=$activeLoan['id']?>">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
              <div>
                <label style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:5px;font-family:var(--fh)">Amount (GHS)</label>
                <div class="mp-input-group"><span class="mp-input-pfx">GHS</span>
                <input type="number" name="repay_amount" step="0.01" class="mp-input" placeholder="0.00" min="0.01" max="<?=round($outstanding,2)?>" required></div>
              </div>
              <div>
                <label style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:5px;font-family:var(--fh)">Method</label>
                <select name="repay_method" class="mp-select">
                  <option value="MOMO">📱 MoMo</option>
                  <option value="CASH">💵 Cash</option>
                </select>
              </div>
            </div>
            <button type="submit" class="mp-btn mp-btn-primary mp-btn-full" style="padding:14px;font-size:15px;font-weight:800">
              <i class="bi bi-cash-coin" style="font-size:17px"></i> Submit Repayment
            </button>
          </form>
        </div>
        <?php else: ?>
        <div class="mp-flash mp-flash-success" style="margin:0;border-radius:8px">
          <i class="bi bi-check-circle-fill"></i><span>Loan fully repaid! 🎉</span>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Pending notice -->
    <?php if($pendingLoan): ?>
    <div class="mp-card mp-mb" style="border:1.5px solid #fde68a">
      <div class="mp-card-header" style="background:#fffbeb">
        <div class="mp-card-title" style="color:#92400e"><i class="bi bi-hourglass-split"></i>Application Under Review</div>
        <span class="mp-badge mp-badge-pending">PENDING</span>
      </div>
      <div class="mp-card-body">
        <p style="font-size:13.5px;color:#6b7280;margin-bottom:10px">Your loan application of <strong style="color:#854F0B"><?=money($pendingLoan['amount_requested'])?></strong> is being reviewed by the administrator.</p>
        <div style="font-size:12.5px;color:#9ca3af"><i class="bi bi-calendar3"></i> Applied: <?=date('M j, Y',strtotime($pendingLoan['applied_at']))?></div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Loan history -->
    <?php if($loans): ?>
    <div class="mp-card">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-clock-history"></i>Loan History</div></div>
      <div class="mp-tbl-wrap"><table class="mp-tbl">
        <thead><tr><th>#</th><th>Requested</th><th>Approved</th><th>Repaid</th><th>Status</th><th>Applied</th></tr></thead>
        <tbody>
        <?php foreach($loans as $l): ?>
        <tr>
          <td class="mp-muted">#<?=$l['id']?></td>
          <td class="mp-fw"><?=money($l['amount_requested'])?></td>
          <td class="mp-fw" style="color:#059669"><?=$l['amount_approved']?money($l['amount_approved']):'—'?></td>
          <td><?=money($l['paid_amount'])?></td>
          <td><span class="mp-badge mp-badge-<?=strtolower($l['status'])?>"><?=e($l['status'])?></span></td>
          <td class="mp-muted"><?=date('M j, Y',strtotime($l['applied_at']))?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Apply / Info column -->
  <div>
    <?php if(!$activeLoan && !$pendingLoan): ?>
    <div class="mp-card mp-mb">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-plus-circle-fill"></i>Apply for a Loan</div></div>
      <div class="mp-card-body">
        <div style="background:#FDF6EC;border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:13px;color:#633806;border:1px solid #FAC775">
          <i class="bi bi-info-circle-fill"></i> Loans are reviewed by the Administrator. You will be notified of the decision.
        </div>
        <form method="post">
          <input type="hidden" name="action" value="apply">
          <div class="mp-form-group">
            <label class="mp-label">Loan Amount (GHS) <span style="color:red">*</span></label>
            <div class="mp-input-group"><span class="mp-input-pfx">GHS</span>
            <input type="number" name="amount_requested" class="mp-input" placeholder="e.g. 500" step="0.01" min="10" required></div>
          </div>
          <?php if($myGroups): ?>
          <div class="mp-form-group">
            <label class="mp-label">Related Group (optional)</label>
            <select name="group_id" class="mp-select">
              <option value="">— Select group —</option>
              <?php foreach($myGroups as $g): ?><option value="<?=$g['id']?>"><?=e($g['name'])?></option><?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="mp-form-group">
            <label class="mp-label">Purpose <span style="color:red">*</span></label>
            <textarea name="purpose" class="mp-input" rows="3" placeholder="Briefly explain why you need this loan…" required style="padding:10px 13px;resize:vertical"></textarea>
          </div>
          <button type="submit" class="mp-btn mp-btn-primary mp-btn-full" style="padding:14px;font-size:15px;font-weight:800" data-confirm="Submit this loan application?">
            <i class="bi bi-send-fill" style="font-size:16px"></i> Submit Application
          </button>
        </form>
      </div>
    </div>
    <?php else: ?>
    <div class="mp-card mp-mb">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-plus-circle-fill"></i>Apply for a Loan</div></div>
      <div class="mp-card-body">
        <div style="background:#fff5f5;border-radius:10px;padding:14px;border:1px solid #fecaca;font-size:13.5px;color:#991b1b">
          <i class="bi bi-exclamation-triangle-fill"></i>
          You <?=$pendingLoan?'have a pending application':'currently have an active loan'?>.
          You can apply again once it is <?=$pendingLoan?'reviewed':'fully repaid'?>.
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- How it works -->
    <div class="mp-card">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-question-circle"></i>How Loans Work</div></div>
      <div class="mp-card-body">
        <?php foreach([
          ['1','Submit Application','Fill the form and submit. The admin reviews your request.'],
          ['2','Admin Reviews','The administrator approves or rejects and sets the terms.'],
          ['3','Get Notified','You receive a notification with the decision.'],
          ['4','Repay on Schedule','Make repayments via MoMo or cash as agreed.'],
        ] as $s): ?>
        <div style="display:flex;gap:12px;margin-bottom:14px">
          <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,#EF9F27,#854F0B);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;font-family:var(--fh);flex-shrink:0"><?=$s[0]?></div>
          <div><div style="font-family:var(--fh);font-weight:700;font-size:13px;color:#111827"><?=$s[1]?></div><div style="font-size:12px;color:#6b7280;margin-top:2px"><?=$s[2]?></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__.'/inc/mp_end.php'; ?>
