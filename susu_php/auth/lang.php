<?php
/**
 * Language Switcher
 * Toggles between English (en) and Twi (tw)
 * Called from any page via a link to /auth/lang.php
 */
if(session_status()===PHP_SESSION_NONE) session_start();

// Toggle: if currently English → switch to Twi, and vice versa
$current = $_SESSION['lang'] ?? 'en';
$_SESSION['lang'] = ($current === 'en') ? 'tw' : 'en';

// Go back to where the user came from
$back = $_SERVER['HTTP_REFERER'] ?? '';

// Safety check — only redirect to our own site
if(empty($back) || strpos($back, $_SERVER['HTTP_HOST']) === false){
    // Fallback based on role
    require_once __DIR__.'/../config/db.php';
    $role = $_SESSION['user']['role'] ?? 'MEMBER';
    $back = APP_URL . ($role === 'MEMBER' ? '/member_portal/' : '/dashboard/');
}

header('Location: '.$back);
exit;
