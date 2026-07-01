<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$user = current_user();

$uid = $user['id'];
$gid = (int)($_GET['group_id'] ?? 0);

// Get user's groups
$myGroups = db()->prepare("
    SELECT DISTINCT g.id, g.name, g.code
    FROM groups_ g
    LEFT JOIN memberships m ON m.group_id=g.id AND m.user_id=? AND m.is_active=1
    WHERE g.treasurer_id=? OR g.collector_id=? OR m.id IS NOT NULL
    ORDER BY g.created_at DESC
");
$myGroups->execute([$uid, $uid, $uid]); $myGroups = $myGroups->fetchAll();

if (!$gid && $myGroups) { $gid = $myGroups[0]['id']; }

// Verify access
$canAccess = false;
$currentGroup = null;
foreach($myGroups as $g) {
    if($g['id'] == $gid) { $canAccess = true; $currentGroup = $g; break; }
}

// Handle message send
if($_SERVER['REQUEST_METHOD']==='POST' && $canAccess) {
    $msg = trim($_POST['message'] ?? '');
    if($msg && strlen($msg) <= 500) {
        db()->prepare("INSERT INTO group_messages (group_id, sender_id, message) VALUES (?,?,?)")
            ->execute([$gid, $uid, $msg]);
        // Notify other group members
        $members = db()->prepare("SELECT user_id FROM memberships WHERE group_id=? AND is_active=1 AND user_id!=?");
        $members->execute([$gid, $uid]);
        foreach($members->fetchAll() as $m) {
            notify($m['user_id'], 'MESSAGE', '💬 New message in '.$currentGroup['name'], substr($msg, 0, 80), APP_URL.'/messages/?group_id='.$gid, 'chat-dots-fill', 'pink');
        }
    }
    header('Location:'.APP_URL.'/messages/?group_id='.$gid);
    exit;
}

// Load messages
$messages = [];
if($canAccess) {
    $stmt = db()->prepare("
        SELECT m.*, u.full_name, u.role, u.phone
        FROM group_messages m
        JOIN users u ON u.id=m.sender_id
        WHERE m.group_id=?
        ORDER BY m.created_at ASC
        LIMIT 100
    ");
    $stmt->execute([$gid]);
    $messages = $stmt->fetchAll();
}

// Now safe to output HTML
$pageTitle='Group Chat';
require '../includes/header.php';
?>

<div class="page-header fu1">
  <div>
    <h1>Group Chat</h1>
    <p>Stay connected with your Susu group members.</p>
  </div>
</div>

<?php if(!$myGroups): ?>
  <div class="card fu2">
    <div class="empty-state">
      <div class="empty-icon"><i class="bi bi-chat-dots"></i></div>
      <h3>No groups yet</h3>
      <p>Join or create a group to start chatting.</p>
      <a href="<?=APP_URL?>/groups/create.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Create Group</a>
    </div>
  </div>
<?php else: ?>

<div class="chat-layout fu2">
  <!-- Sidebar: group list -->
  <div class="chat-sidebar">
    <div class="chat-sidebar-header">
      <i class="bi bi-people-fill"></i> Your Groups
    </div>
    <?php foreach($myGroups as $g): ?>
    <a href="?group_id=<?=$g['id']?>" class="chat-group-item <?=$g['id']==$gid?'active':''?>">
      <div class="cg-avatar"><?=strtoupper(substr($g['name'],0,2))?></div>
      <div class="cg-info">
        <div class="cg-name"><?=e($g['name'])?></div>
        <div class="cg-code"><?=e($g['code'])?></div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Chat window -->
  <div class="chat-window">
    <?php if($currentGroup): ?>
    <div class="chat-header">
      <div class="cg-avatar" style="width:44px;height:44px"><?=strtoupper(substr($currentGroup['name'],0,2))?></div>
      <div>
        <div class="chat-title"><?=e($currentGroup['name'])?></div>
        <div class="chat-sub">Group chat · <?=e($currentGroup['code'])?></div>
      </div>
    </div>

    <div class="chat-messages" id="chatMessages">
      <?php if($messages): ?>
        <?php $lastDate = ''; foreach($messages as $m):
          $msgDate = date('M j, Y', strtotime($m['created_at']));
          $isMe = $m['sender_id'] == $uid;
        ?>
        <?php if($msgDate !== $lastDate): ?>
          <div class="chat-date-divider"><span><?=$msgDate?></span></div>
          <?php $lastDate = $msgDate; ?>
        <?php endif; ?>
        <div class="chat-msg <?=$isMe?'msg-me':'msg-other'?>">
          <?php if(!$isMe): ?>
          <div class="msg-avatar"><?=strtoupper(substr($m['full_name'],0,1))?></div>
          <?php endif; ?>
          <div class="msg-bubble">
            <?php if(!$isMe): ?>
            <div class="msg-sender">
              <?=e($m['full_name'])?>
              <?php if($m['role']!=='MEMBER'): ?>
                <span class="msg-role-badge"><?=e($m['role'])?></span>
              <?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="msg-text"><?=nl2br(e($m['message']))?></div>
            <div class="msg-time"><?=date('g:i A', strtotime($m['created_at']))?></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="chat-empty">
          <i class="bi bi-chat-square-dots"></i>
          <p>No messages yet. Start the conversation!</p>
        </div>
      <?php endif; ?>
    </div>

    <form method="post" class="chat-input-area">
      <input type="text" name="message" class="chat-input" placeholder="Type your message..." maxlength="500" required autocomplete="off">
      <button type="submit" class="chat-send-btn">
        <i class="bi bi-send-fill"></i>
      </button>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php endif; ?>

<style>
.chat-layout {
  display:grid; grid-template-columns:280px 1fr;
  background:#fff; border-radius:20px;
  border:1px solid var(--n200); box-shadow:var(--sh-sm);
  overflow:hidden; height:calc(100vh - 200px); min-height:500px;
}
.chat-sidebar {
  border-right:1px solid var(--n200);
  background:#fafbfc; overflow-y:auto;
}
.chat-sidebar-header {
  padding:18px 20px; font-family:var(--fh);
  font-weight:800; font-size:13px; color:var(--n700);
  text-transform:uppercase; letter-spacing:.5px;
  border-bottom:1px solid var(--n200);
  display:flex; align-items:center; gap:8px;
}
.chat-group-item {
  display:flex; align-items:center; gap:12px;
  padding:13px 16px; border-bottom:1px solid var(--n100);
  transition:background .15s; color:inherit;
}
.chat-group-item:hover { background:#f0faf3; }
.chat-group-item.active {
  background:linear-gradient(90deg,#d1fae5,#fff);
  border-left:3px solid #1a6e3a;
}
.cg-avatar {
  width:38px; height:38px; border-radius:50%;
  background:linear-gradient(135deg,#22c55e,#0a3d1f);
  color:#fff; display:flex; align-items:center; justify-content:center;
  font-family:var(--fh); font-weight:800; font-size:13px;
  flex-shrink:0;
}
.cg-info { flex:1; min-width:0; }
.cg-name { font-family:var(--fh); font-weight:700; font-size:14px; color:var(--n900); }
.cg-code { font-size:11.5px; color:var(--n400); margin-top:2px; }

.chat-window { display:flex; flex-direction:column; }
.chat-header {
  padding:16px 20px; border-bottom:1px solid var(--n200);
  display:flex; align-items:center; gap:12px;
  background:#fafbfc;
}
.chat-title { font-family:var(--fh); font-weight:800; font-size:15px; color:var(--n900); }
.chat-sub { font-size:12px; color:var(--n500); margin-top:2px; }

.chat-messages {
  flex:1; overflow-y:auto; padding:20px;
  background:linear-gradient(135deg,#f8fffe 0%,#fff 100%);
  display:flex; flex-direction:column; gap:8px;
}
.chat-date-divider {
  text-align:center; margin:12px 0;
  position:relative;
}
.chat-date-divider::before {
  content:''; position:absolute; top:50%; left:0; right:0;
  height:1px; background:var(--n200);
}
.chat-date-divider span {
  background:#fff; padding:2px 14px;
  font-size:11.5px; color:var(--n400); font-weight:600;
  position:relative; border-radius:10px;
  border:1px solid var(--n200);
}

.chat-msg { display:flex; gap:8px; max-width:75%; }
.msg-me { align-self:flex-end; flex-direction:row-reverse; }
.msg-other { align-self:flex-start; }
.msg-avatar {
  width:32px; height:32px; border-radius:50%;
  background:linear-gradient(135deg,#22c55e,#0a3d1f);
  color:#fff; display:flex; align-items:center; justify-content:center;
  font-family:var(--fh); font-weight:800; font-size:12px;
  flex-shrink:0; align-self:flex-end;
}
.msg-bubble {
  padding:10px 14px; border-radius:16px;
  position:relative;
}
.msg-me .msg-bubble {
  background:linear-gradient(135deg,#1a6e3a,#0a3d1f);
  color:#fff; border-bottom-right-radius:4px;
}
.msg-other .msg-bubble {
  background:#fff; border:1px solid var(--n200);
  border-bottom-left-radius:4px;
}
.msg-sender {
  font-family:var(--fh); font-weight:800; font-size:12px;
  color:#0a3d1f; margin-bottom:4px;
  display:flex; align-items:center; gap:6px;
}
.msg-role-badge {
  background:#f5c842; color:#0a3d1f;
  font-size:9px; padding:1px 6px; border-radius:4px;
}
.msg-text { font-size:14px; line-height:1.5; }
.msg-time { font-size:10.5px; opacity:.7; margin-top:4px; text-align:right; }

.chat-input-area {
  padding:14px 16px; border-top:1px solid var(--n200);
  display:flex; gap:10px; background:#fff;
}
.chat-input {
  flex:1; padding:11px 16px; border:1.5px solid var(--n200);
  border-radius:24px; font-size:14px; outline:none;
  transition:border .15s;
}
.chat-input:focus { border-color:#1a6e3a; }
.chat-send-btn {
  width:44px; height:44px; border-radius:50%;
  background:linear-gradient(135deg,#1a6e3a,#0a3d1f);
  color:#fff; border:none; cursor:pointer;
  display:flex; align-items:center; justify-content:center;
  font-size:16px; transition:transform .15s;
}
.chat-send-btn:hover { transform:scale(1.08); }

.chat-empty {
  text-align:center; padding:60px 20px; color:var(--n400);
}
.chat-empty i { font-size:48px; margin-bottom:14px; display:block; opacity:.5; }

@media(max-width:768px){
  .chat-layout{grid-template-columns:1fr;height:calc(100vh - 150px)}
  .chat-sidebar{max-height:140px;display:flex;overflow-x:auto;overflow-y:hidden;flex-direction:row}
  .chat-sidebar-header{display:none}
  .chat-group-item{flex-direction:column;min-width:90px;padding:10px;text-align:center;border-bottom:none;border-right:1px solid var(--n100)}
  .cg-info{text-align:center}
}
</style>

<script>
// Auto-scroll to bottom
const msgs = document.getElementById('chatMessages');
if (msgs) msgs.scrollTop = msgs.scrollHeight;
</script>

<?php require '../includes/footer.php'; ?>
