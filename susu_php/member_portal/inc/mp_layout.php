<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../../config/db.php';
require_login();
$user    = current_user();
if($user['role'] !== 'MEMBER'){ header('Location:'.APP_URL.'/dashboard/'); exit; }
$uid     = (int)$user['id'];
$pageKey = $pageKey ?? 'home';
$flashes = get_flashes();
$curLang = $_SESSION['lang'] ?? 'en';
try{ $nb=db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");$nb->execute([$uid]);$unreadCount=(int)$nb->fetchColumn(); }catch(Exception $e){ $unreadCount=0; }
try{ $nb=db()->prepare("SELECT COUNT(*) FROM rounds r JOIN cycles cy ON cy.id=r.cycle_id JOIN memberships m ON m.group_id=cy.group_id WHERE m.user_id=? AND m.is_active=1 AND r.status='OPEN' AND NOT EXISTS(SELECT 1 FROM contributions c WHERE c.round_id=r.id AND c.member_id=? AND c.status='CONFIRMED')");$nb->execute([$uid,$uid]);$unpaidCount=(int)$nb->fetchColumn(); }catch(Exception $e){ $unpaidCount=0; }
$navItems=[
    ['key'=>'home',         'icon'=>'bi-grid-1x2-fill',    'label'=>'Dashboard',     'href'=>APP_URL.'/member_portal/'],
    ['key'=>'contributions','icon'=>'bi-cash-stack',       'label'=>'Contributions', 'href'=>APP_URL.'/member_portal/contributions.php'],
    ['key'=>'payouts',      'icon'=>'bi-wallet2',          'label'=>'My Payouts',    'href'=>APP_URL.'/member_portal/payouts.php'],
    ['key'=>'groups',       'icon'=>'bi-people-fill',      'label'=>'My Groups',     'href'=>APP_URL.'/member_portal/groups.php'],
    ['key'=>'statements',   'icon'=>'bi-file-earmark-text','label'=>'Statements',    'href'=>APP_URL.'/member_portal/statements.php'],
    ['key'=>'loans',        'icon'=>'bi-bank2',            'label'=>'My Loans',      'href'=>APP_URL.'/member_portal/loans.php'],
    ['key'=>'notifications','icon'=>'bi-bell-fill',        'label'=>'Notifications', 'href'=>APP_URL.'/member_portal/notifications.php'],
    ['key'=>'help',         'icon'=>'bi-question-circle', 'label'=>'Help & FAQ',    'href'=>APP_URL.'/member_portal/help.php'],
    ['key'=>'profile',      'icon'=>'bi-person-circle',    'label'=>'My Profile',    'href'=>APP_URL.'/member_portal/profile.php'],
];
$sbOpen = isset($_COOKIE['mp_sb']) ? $_COOKIE['mp_sb']==='1' : true;
?>
<!doctype html>
<html lang="<?=e($curLang)?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title><?=e($pageTitle??'My Portal')?> — <?=APP_NAME?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?=APP_URL?>/member_portal/assets/mp.css">
<?php if(isset($extraStylesheet)): ?>
<link rel="stylesheet" href="<?=e($extraStylesheet)?>">
<?php endif; ?>
</head>
<body class="mp-body <?=$sbOpen?'sb-open':''?>">
<div class="mp-overlay" id="mp-overlay"></div>
<aside class="mp-sidebar" id="mp-sidebar">
  <div class="mp-brand">
    <div class="mp-brand-icon">🐷</div>
    <div class="mp-brand-text">
      <div class="mp-brand-name"><?=APP_NAME?></div>
      <div class="mp-brand-tag">Member Portal</div>
    </div>
    <button class="mp-toggle-btn" id="mp-toggle" title="Collapse sidebar"><i class="bi bi-chevrons-left"></i></button>
  </div>
  <nav class="mp-nav">
    <?php foreach($navItems as $item): $active=$pageKey===$item['key']; ?>
    <a href="<?=e($item['href'])?>" class="mp-nav-item<?=$active?' mp-active':''?>" title="<?=e($item['label'])?>">
      <span class="mp-icon-wrap"><i class="bi <?=e($item['icon'])?>"></i><?php if($item['key']==='notifications'&&$unreadCount>0): ?><span class="mp-icon-dot"></span><?php endif; ?><?php if($item['key']==='contributions'&&$unpaidCount>0): ?><span class="mp-icon-dot red"></span><?php endif; ?></span>
      <span class="mp-nav-label"><?=e($item['label'])?></span>
      <?php if($item['key']==='notifications'&&$unreadCount>0): ?><span class="mp-nav-badge"><?=$unreadCount>9?'9+':$unreadCount?></span><?php endif; ?>
      <?php if($item['key']==='contributions'&&$unpaidCount>0): ?><span class="mp-nav-badge red"><?=$unpaidCount?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
    <div class="mp-nav-divider"></div>
    <a href="<?=APP_URL?>/auth/lang.php" class="mp-nav-item" title="Switch language">
      <span class="mp-icon-wrap"><i class="bi bi-translate"></i></span>
      <span class="mp-nav-label"><?=$curLang==='tw'?'🇬🇭 Twi':'🇬🇧 English'?></span>
    </a>
  </nav>
  <div class="mp-user-footer">
    <div class="mp-user-inner">
      <div class="mp-avatar"><?=strtoupper(substr($user['full_name'],0,1))?></div>
      <div class="mp-user-info">
        <div class="mp-user-name"><?=e(substr($user['full_name'],0,18))?></div>
        <div class="mp-user-code"><?=e($user['member_code'])?></div>
      </div>
      <a href="<?=APP_URL?>/auth/logout.php" class="mp-logout-btn" title="Sign out"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>
</aside>
<div class="mp-main" id="mp-main">
  <header class="mp-topbar">
    <button class="mp-hamburger" id="mp-hamburger"><i class="bi bi-list"></i></button>
    <div class="mp-topbar-title"><?=e($pageTitle??'Dashboard')?></div>
    <?php if($unpaidCount>0): ?><a href="<?=APP_URL?>/member_portal/contributions.php" class="mp-due-chip"><i class="bi bi-exclamation-circle-fill"></i> <?=$unpaidCount?> Due</a><?php endif; ?>
    <div class="mp-topbar-right">
      <a href="<?=APP_URL?>/member_portal/notifications.php" class="mp-icon-btn" title="Notifications"><i class="bi bi-bell-fill"></i><?php if($unreadCount>0): ?><span class="mp-bell-dot"></span><?php endif; ?></a>
      <a href="<?=APP_URL?>/auth/lang.php" class="mp-icon-btn mp-lang-pill"><i class="bi bi-translate"></i><span><?=strtoupper($curLang)?></span></a>
    </div>
  </header>
  <?php foreach($flashes as $f): ?>
  <div class="mp-flash mp-flash-<?=e($f['type'])?>">
    <i class="bi bi-<?=$f['type']==='success'?'check-circle-fill':($f['type']==='danger'?'exclamation-triangle-fill':'info-circle-fill')?>"></i>
    <span><?=e($f['message'])?></span>
    <button onclick="this.parentElement.remove()" class="mp-flash-x"><i class="bi bi-x"></i></button>
  </div>
  <?php endforeach; ?>
  <main class="mp-page">
