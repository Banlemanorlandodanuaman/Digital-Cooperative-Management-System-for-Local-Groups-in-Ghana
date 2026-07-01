<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];

// ── Fetch ALL data before layout ──────────────────────────
try{
$totalSaved   = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE member_id=? AND status='CONFIRMED'");$totalSaved->execute([$uid]);$totalSaved=$totalSaved->fetchColumn();
$totalReceived= db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payouts WHERE recipient_id=? AND status='COMPLETED'");$totalReceived->execute([$uid]);$totalReceived=$totalReceived->fetchColumn();
$groupCount   = db()->prepare("SELECT COUNT(DISTINCT g.id) FROM groups_ g JOIN memberships m ON m.group_id=g.id WHERE m.user_id=? AND m.is_active=1");$groupCount->execute([$uid]);$groupCount=$groupCount->fetchColumn();
$pendingN     = db()->prepare("SELECT COUNT(*) FROM contributions WHERE member_id=? AND status IN ('PENDING','PROCESSING')");$pendingN->execute([$uid]);$pendingN=$pendingN->fetchColumn();
$nextDue      = db()->prepare("SELECT r.due_date,g.name AS gname,r.id FROM rounds r JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id JOIN memberships m ON m.group_id=g.id WHERE m.user_id=? AND m.is_active=1 AND r.status='OPEN' AND NOT EXISTS(SELECT 1 FROM contributions c WHERE c.round_id=r.id AND c.member_id=? AND c.status='CONFIRMED') ORDER BY r.due_date LIMIT 1");$nextDue->execute([$uid,$uid]);$nextDue=$nextDue->fetch();
$unpaidRounds = db()->prepare("SELECT r.*,g.name AS gname,g.contribution_amount FROM rounds r JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id JOIN memberships m ON m.group_id=g.id WHERE m.user_id=? AND m.is_active=1 AND r.status='OPEN' AND NOT EXISTS(SELECT 1 FROM contributions c WHERE c.round_id=r.id AND c.member_id=? AND c.status='CONFIRMED') ORDER BY r.due_date");$unpaidRounds->execute([$uid,$uid]);$unpaidRounds=$unpaidRounds->fetchAll();
$myGroups     = db()->prepare("SELECT g.*,m.rotation_position,(SELECT COUNT(*) FROM memberships mx WHERE mx.group_id=g.id AND mx.is_active=1) AS mc FROM groups_ g JOIN memberships m ON m.group_id=g.id WHERE m.user_id=? AND m.is_active=1 ORDER BY g.created_at DESC LIMIT 4");$myGroups->execute([$uid]);$myGroups=$myGroups->fetchAll();
$myPayouts    = db()->prepare("SELECT r.*,g.name AS gname,g.contribution_amount,cy.total_rounds FROM rounds r JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id WHERE r.recipient_id=? AND r.status IN ('PENDING','OPEN','CLOSED') ORDER BY r.due_date LIMIT 4");$myPayouts->execute([$uid]);$myPayouts=$myPayouts->fetchAll();
$recent       = db()->prepare("SELECT c.*,g.name AS gname,r.round_number FROM contributions c JOIN rounds r ON r.id=c.round_id JOIN cycles cy ON cy.id=r.cycle_id JOIN groups_ g ON g.id=cy.group_id WHERE c.member_id=? ORDER BY c.created_at DESC LIMIT 6");$recent->execute([$uid]);$recent=$recent->fetchAll();
}catch(Exception $e){ $totalSaved=$totalReceived=$groupCount=$pendingN=0;$nextDue=null;$unpaidRounds=$myGroups=$myPayouts=$recent=[]; }

// ── Check for unread loan notifications ──────────────────
$_loanAlerts = [];
try{
    $s=db()->prepare("SELECT * FROM notifications
        WHERE user_id=? AND is_read=0
        AND type IN ('LOAN_APPROVED','LOAN_REJECTED','LOAN_COMPLETE')
        ORDER BY created_at DESC LIMIT 3");
    $s->execute([$uid]);
    $_loanAlerts = $s->fetchAll();
    // Mark them as read now that member has seen them
    if($_loanAlerts){
        $ids = implode(',', array_column($_loanAlerts,'id'));
        db()->exec("UPDATE notifications SET is_read=1 WHERE id IN ($ids)");
    }
}catch(Exception $e){ $_loanAlerts=[]; }

$hour=(int)date('H');
$greet=$hour<12?'Good Morning':($hour<17?'Good Afternoon':'Good Evening');
$pageTitle='Dashboard'; $pageKey='home';
require __DIR__.'/inc/mp_layout.php';
?>

<!-- Hero -->
<div class="mp-hero mp-fu1">
  <div style="position:relative;z-index:1">
    <div class="mp-hero-greet"><?=$greet?> 👋</div>
    <div class="mp-hero-name"><?=e(explode(' ',$user['full_name'])[0])?></div>
    <div class="mp-hero-chips">
      <span class="mp-hero-chip"><i class="bi bi-person-badge"></i><?=e($user['member_code'])?></span>
      <span class="mp-hero-chip green"><i class="bi bi-check-circle-fill"></i>Active</span>
      <span class="mp-hero-chip gold"><i class="bi bi-people-fill"></i><?=$groupCount?> Group<?=$groupCount!=1?'s':''?></span>
    </div>
  </div>
  <div class="mp-hero-right">
    <div><div class="mp-hero-stat-label">Total Saved</div><div class="mp-hero-stat-val"><?=money($totalSaved)?></div></div>
    <div><div class="mp-hero-stat-label">Total Received</div><div class="mp-hero-stat-val"><?=money($totalReceived)?></div></div>
  </div>
  <div class="mp-hero-emoji">🐷</div>
</div>

<!-- Loan decision alerts -->
<?php foreach($_loanAlerts as $_la): ?>
<?php
$_isApproved = $_la['type']==='LOAN_APPROVED';
$_isComplete = $_la['type']==='LOAN_COMPLETE';
$_isRejected = $_la['type']==='LOAN_REJECTED';
?>
<div style="background:<?=$_isApproved?'linear-gradient(135deg,#f0fdf4,#dcfce7)':($_isComplete?'linear-gradient(135deg,#eff6ff,#dbeafe)':'linear-gradient(135deg,#fff5f5,#fee2e2)')?>;
            border:2px solid <?=$_isApproved?'#22c55e':($_isComplete?'#3b82f6':'#f87171')?>;
            border-radius:14px;padding:16px 20px;margin-bottom:14px;
            display:flex;align-items:center;gap:14px" class="mp-fu1">
  <div style="width:46px;height:46px;border-radius:12px;flex-shrink:0;
              background:<?=$_isApproved?'linear-gradient(135deg,#22c55e,#16a34a)':($_isComplete?'linear-gradient(135deg,#3b82f6,#2563eb)':'linear-gradient(135deg,#f87171,#dc2626)')?>;
              color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;
              box-shadow:0 4px 12px rgba(0,0,0,.15)">
    <i class="bi bi-<?=$_isApproved?'check-circle-fill':($_isComplete?'trophy-fill':'x-circle-fill')?>"></i>
  </div>
  <div style="flex:1">
    <div style="font-family:var(--fh);font-weight:800;font-size:14.5px;color:<?=$_isApproved?'#166534':($_isComplete?'#1e40af':'#991b1b')?>;margin-bottom:3px">
      <?=e($_la['title'])?>
    </div>
    <div style="font-size:13px;color:<?=$_isApproved?'#15803d':($_isComplete?'#1d4ed8':'#b91c1c')?>">
      <?=e($_la['message'])?>
    </div>
  </div>
  <a href="<?=APP_URL?>/member_portal/loans.php"
     style="display:inline-flex;align-items:center;gap:7px;
            background:<?=$_isApproved?'linear-gradient(135deg,#16a34a,#166534)':($_isComplete?'linear-gradient(135deg,#2563eb,#1e40af)':'linear-gradient(135deg,#dc2626,#991b1b)')?>;
            color:#fff;padding:10px 18px;border-radius:10px;
            font-family:var(--fh);font-weight:800;font-size:13.5px;
            text-decoration:none;white-space:nowrap;
            box-shadow:0 3px 10px rgba(0,0,0,.2);transition:all .2s"
     onmouseover="this.style.transform='translateY(-1px)'"
     onmouseout="this.style.transform='none'">
    <i class="bi bi-bank2" style="font-size:15px"></i>
    View Loan
  </a>
</div>
<?php endforeach; ?>

<!-- Due alerts -->
<?php foreach($unpaidRounds as $ur): ?>
<div class="mp-due-alert mp-fu1">
  <div class="mp-due-icon"><i class="bi bi-exclamation-lg"></i></div>
  <div style="flex:1">
    <div class="mp-due-title">Contribution Due — <?=e($ur['gname'])?></div>
    <div class="mp-due-sub">Round <?=$ur['round_number']?> · <strong><?=money($ur['contribution_amount'])?></strong> · Due <?=e($ur['due_date'])?></div>
  </div>
  <a href="<?=APP_URL?>/rounds/detail.php?id=<?=$ur['id']?>" class="mp-btn mp-btn-primary mp-btn-sm">
    <i class="bi bi-phone-fill"></i>Pay Now
  </a>
</div>
<?php endforeach; ?>

<!-- Stats -->
<div class="mp-stats mp-fu2">
  <div class="mp-stat amber">
    <div class="mp-stat-icon amber"><i class="bi bi-piggy-bank-fill"></i></div>
    <div><div class="mp-stat-label">Total Savings</div><div class="mp-stat-value sm"><?=money($totalSaved)?></div><div class="mp-stat-sub">confirmed contributions</div></div>
  </div>
  <div class="mp-stat green">
    <div class="mp-stat-icon green"><i class="bi bi-arrow-down-circle-fill"></i></div>
    <div><div class="mp-stat-label">Total Received</div><div class="mp-stat-value sm"><?=money($totalReceived)?></div><div class="mp-stat-sub">completed payouts</div></div>
  </div>
  <div class="mp-stat blue">
    <div class="mp-stat-icon blue"><i class="bi bi-people-fill"></i></div>
    <div><div class="mp-stat-label">My Groups</div><div class="mp-stat-value"><?=$groupCount?></div><div class="mp-stat-sub">active memberships</div></div>
  </div>
  <div class="mp-stat <?=$pendingN>0?'red':'amber'?>">
    <div class="mp-stat-icon <?=$pendingN>0?'red':'amber'?>"><i class="bi bi-calendar-event-fill"></i></div>
    <div>
      <div class="mp-stat-label">Next Due</div>
      <?php if($nextDue): ?>
        <div class="mp-stat-value sm" style="font-size:13px"><?=date('M j, Y',strtotime($nextDue['due_date']))?></div>
        <div class="mp-stat-sub"><?=e($nextDue['gname'])?></div>
      <?php else: ?><div class="mp-stat-value">—</div><div class="mp-stat-sub">all paid up</div><?php endif; ?>
    </div>
  </div>
</div>

<!-- Main grid -->
<div class="mp-g73 mp-fu3">
  <div>
    <!-- My Groups -->
    <div class="mp-card mp-mb">
      <div class="mp-card-header">
        <div class="mp-card-title"><i class="bi bi-people-fill"></i>My Groups</div>
        <a href="<?=APP_URL?>/member_portal/groups.php" class="mp-see-all">See all →</a>
      </div>
      <?php if($myGroups): ?>
      <div class="mp-group-grid">
        <?php foreach($myGroups as $g): $pool=$g['contribution_amount']*$g['mc'];$pct=$g['max_members']>0?min(100,round($g['mc']/$g['max_members']*100)):0; ?>
        <a href="<?=APP_URL?>/member_portal/groups.php?view=<?=$g['id']?>" class="mp-group-card">
          <div class="mp-group-top"><div class="mp-group-icon">🏦</div><div class="mp-pos-badge">#<?=$g['rotation_position']?></div></div>
          <div class="mp-group-name"><?=e($g['name'])?></div>
          <div class="mp-group-meta"><span class="mp-code"><?=e($g['code'])?></span> · <?=$g['mc']?> members</div>
          <div class="mp-group-stats">
            <div><div class="mp-group-stat-label">Contribution</div><div class="mp-group-stat-val"><?=money($g['contribution_amount'])?></div></div>
            <div style="text-align:right"><div class="mp-group-stat-label">Pool</div><div class="mp-group-stat-val amber"><?=money($pool)?></div></div>
          </div>
          <div class="mp-prog"><div class="mp-prog-fill" style="width:<?=$pct?>%"></div></div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="mp-empty"><div class="mp-empty-icon"><i class="bi bi-people"></i></div><h3>No groups yet</h3><p>Ask your treasurer to add your phone number to a Susu group.</p></div>
      <?php endif; ?>
    </div>

    <!-- Upcoming payouts -->
    <div class="mp-card">
      <div class="mp-card-header">
        <div class="mp-card-title"><i class="bi bi-wallet2"></i>Upcoming Payouts</div>
        <a href="<?=APP_URL?>/member_portal/payouts.php" class="mp-see-all">See all →</a>
      </div>
      <?php if($myPayouts): foreach($myPayouts as $r): $pool=$r['contribution_amount']*$r['total_rounds']; ?>
      <a href="<?=APP_URL?>/rounds/detail.php?id=<?=$r['id']?>" class="mp-row">
        <div><div class="mp-row-title"><?=e($r['gname'])?></div><div class="mp-row-sub">Round <?=$r['round_number']?> of <?=$r['total_rounds']?> · Due <?=e($r['due_date'])?></div></div>
        <div style="text-align:right"><div class="mp-row-amt"><?=money($pool)?></div><span class="mp-badge mp-badge-<?=strtolower($r['status'])?>"><?=e($r['status'])?></span></div>
      </a>
      <?php endforeach; else: ?>
      <div class="mp-empty" style="padding:28px"><div class="mp-empty-icon" style="width:44px;height:44px;font-size:20px"><i class="bi bi-calendar-x"></i></div><p>No upcoming payouts yet.</p></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Right: recent activity -->
  <div>
    <div class="mp-card">
      <div class="mp-card-header">
        <div class="mp-card-title"><i class="bi bi-clock-history"></i>Recent Activity</div>
        <a href="<?=APP_URL?>/member_portal/contributions.php" class="mp-see-all">See all →</a>
      </div>
      <?php if($recent): foreach($recent as $c): ?>
      <div class="mp-row">
        <div style="width:32px;height:32px;border-radius:9px;background:<?=$c['status']==='CONFIRMED'?'#f0fdf4':'#FDF6EC'?>;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;color:<?=$c['status']==='CONFIRMED'?'#059669':'#BA7517'?>">
          <i class="bi bi-<?=$c['status']==='CONFIRMED'?'check-circle-fill':'clock'?>"></i>
        </div>
        <div style="flex:1;min-width:0;margin-left:10px">
          <div class="mp-row-title" style="font-size:12.5px"><?=e($c['gname'])?></div>
          <div class="mp-row-sub">Round <?=$c['round_number']?> · <?=date('M j',strtotime($c['created_at']))?></div>
        </div>
        <div style="text-align:right;flex-shrink:0">
          <div class="mp-row-amt" style="font-size:12.5px"><?=money($c['amount'])?></div>
          <span class="mp-badge mp-badge-<?=strtolower($c['status'])?>" style="font-size:9.5px"><?=e($c['status'])?></span>
        </div>
      </div>
      <?php endforeach; else: ?>
      <div class="mp-empty" style="padding:28px"><p>No activity yet.</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__.'/inc/mp_end.php'; ?>
