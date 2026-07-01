<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/db.php';
$pageTitle='Achievements';
$topbarChip='Badges';
require '../includes/header.php';

$uid = $user['id'];
$badgesBefore = count(user_badges($uid));
check_and_award_badges($uid);
$earnedBadges = user_badges($uid);
$newBadgeEarned = count($earnedBadges) > $badgesBefore;
$earnedCodes = array_column($earnedBadges, 'badge_code');
$earnedMap = [];
foreach($earnedBadges as $b) { $earnedMap[$b['badge_code']] = $b['earned_at']; }
$allBadges = get_badge_definitions();
$earnedCount = count($earnedBadges);
$totalCount = count($allBadges);
$progress = $totalCount > 0 ? round($earnedCount / $totalCount * 100) : 0;
?>

<?php if($newBadgeEarned): ?><div data-confetti style="display:none"></div><?php endif; ?>
<div class="page-header fu1">
  <div>
    <h1>Achievements 🏆</h1>
    <p>Earn badges as you contribute and grow your Susu reputation.</p>
  </div>
</div>

<!-- Hero progress card -->
<div class="badge-hero fu1">
  <div class="badge-hero-content">
    <div class="badge-hero-stats">
      <div class="bh-stat">
        <div class="bh-stat-num"><?=$earnedCount?></div>
        <div class="bh-stat-label">Earned</div>
      </div>
      <div class="bh-divider"></div>
      <div class="bh-stat">
        <div class="bh-stat-num" style="color:#fef3c7"><?=$totalCount?></div>
        <div class="bh-stat-label">Total Available</div>
      </div>
      <div class="bh-divider"></div>
      <div class="bh-stat">
        <div class="bh-stat-num" style="color:#fbbf24"><?=$progress?>%</div>
        <div class="bh-stat-label">Completion</div>
      </div>
    </div>
    <div class="bh-progress">
      <div class="bh-progress-bar" style="width:<?=$progress?>%"></div>
    </div>
    <div class="bh-message">
      <?php if($earnedCount === 0): ?>
        🌱 Start your journey! Make your first contribution to earn your first badge.
      <?php elseif($earnedCount === $totalCount): ?>
        🏆 LEGEND! You have earned every badge available. You are a true Susu champion!
      <?php elseif($earnedCount >= $totalCount * 0.5): ?>
        ⭐ Great progress! You are over halfway through. Keep going!
      <?php else: ?>
        💪 Keep contributing and watch your badge collection grow!
      <?php endif; ?>
    </div>
  </div>

  <!-- Trophy SVG illustration -->
  <div class="badge-hero-art">
    <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <radialGradient id="trophyG" cx="0.3" cy="0.3" r="0.8">
          <stop offset="0%" stop-color="#fde68a"/>
          <stop offset="60%" stop-color="#f5c842"/>
          <stop offset="100%" stop-color="#92400e"/>
        </radialGradient>
      </defs>
      <ellipse cx="100" cy="180" rx="50" ry="6" fill="#000" opacity="0.15"/>
      <rect x="80" y="150" width="40" height="20" rx="3" fill="url(#trophyG)"/>
      <rect x="70" y="165" width="60" height="10" rx="3" fill="#92400e"/>
      <path d="M 60 60 Q 60 120 100 145 Q 140 120 140 60 L 140 50 Q 140 45 135 45 L 65 45 Q 60 45 60 50 Z" fill="url(#trophyG)"/>
      <path d="M 60 60 Q 30 60 30 90 Q 30 105 50 110" fill="none" stroke="url(#trophyG)" stroke-width="6" stroke-linecap="round"/>
      <path d="M 140 60 Q 170 60 170 90 Q 170 105 150 110" fill="none" stroke="url(#trophyG)" stroke-width="6" stroke-linecap="round"/>
      <ellipse cx="80" cy="75" rx="10" ry="20" fill="rgba(255,255,255,.3)"/>
      <text x="100" y="105" text-anchor="middle" font-family="serif" font-size="36" font-weight="bold" fill="#92400e"><?=$earnedCount?></text>
      <g>
        <circle cx="40" cy="30" r="3" fill="#f5c842" opacity="0.6"/>
        <circle cx="170" cy="40" r="2" fill="#f5c842" opacity="0.8"/>
        <circle cx="20" cy="120" r="2" fill="#f5c842" opacity="0.5"/>
        <path d="M 25 25 L 26 28 L 29 28 L 27 30 L 28 33 L 25 31 L 22 33 L 23 30 L 21 28 L 24 28 Z" fill="#f5c842" opacity="0.7"/>
        <path d="M 175 90 L 176 93 L 179 93 L 177 95 L 178 98 L 175 96 L 172 98 L 173 95 L 171 93 L 174 93 Z" fill="#f5c842" opacity="0.7"/>
      </g>
    </svg>
  </div>
</div>

<!-- Badges grid -->
<div class="card fu2 mt-24">
  <div class="card-header">
    <div class="card-title"><i class="bi bi-collection"></i> Badge Collection</div>
  </div>
  <div class="badges-grid">
    <?php foreach($allBadges as $code => $b):
      $earned = in_array($code, $earnedCodes);
    ?>
    <div class="badge-card <?=$earned?'badge-earned':'badge-locked'?>">
      <div class="badge-icon-wrap">
        <?php if($earned): ?>
          <div class="badge-icon-bg" style="background:linear-gradient(135deg,<?=$b['color']?>,<?=$b['color']?>cc)">
            <i class="bi bi-<?=$b['icon']?>"></i>
          </div>
          <div class="badge-shine"></div>
        <?php else: ?>
          <div class="badge-icon-bg" style="background:#e5e7eb;color:#9ca3af;filter:grayscale(1)">
            <i class="bi bi-lock-fill"></i>
          </div>
        <?php endif; ?>
      </div>
      <div class="badge-name"><?=e($b['name'])?></div>
      <div class="badge-desc"><?=e($b['desc'])?></div>
      <?php if($earned): ?>
        <div class="badge-earned-date">
          <i class="bi bi-check-circle-fill"></i>
          Earned <?=date('M j, Y', strtotime($earnedMap[$code]))?>
        </div>
      <?php else: ?>
        <div class="badge-locked-text">🔒 Locked</div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<style>
.badge-hero {
  background: linear-gradient(135deg, #92400e 0%, #d97706 50%, #f59e0b 100%);
  border-radius: 24px;
  padding: 32px 40px;
  display: flex;
  align-items: center;
  gap: 32px;
  position: relative;
  overflow: hidden;
  box-shadow: 0 20px 50px rgba(146,64,14,.3);
}
.badge-hero::before {
  content:''; position:absolute; inset:0;
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='0.05' stroke-width='1'%3E%3Ccircle cx='40' cy='40' r='2'/%3E%3Ccircle cx='10' cy='10' r='2'/%3E%3Ccircle cx='70' cy='70' r='2'/%3E%3C/g%3E%3C/svg%3E");
}
.badge-hero-content { flex:1; position:relative; z-index:2; }
.badge-hero-stats { display:flex; align-items:center; gap:24px; margin-bottom:20px; }
.bh-stat-num { font-family:var(--fh); font-size:36px; font-weight:900; color:#fff; line-height:1; }
.bh-stat-label { font-size:11px; color:rgba(255,255,255,.7); text-transform:uppercase; letter-spacing:.5px; margin-top:6px; font-weight:700; }
.bh-divider { width:1px; height:40px; background:rgba(255,255,255,.2); }
.bh-progress { height:10px; background:rgba(255,255,255,.15); border-radius:6px; overflow:hidden; margin-bottom:16px; }
.bh-progress-bar { height:100%; background:linear-gradient(90deg,#fbbf24,#fef3c7); border-radius:6px; transition:width .8s ease; }
.bh-message { font-size:14.5px; color:rgba(255,255,255,.95); font-weight:600; }
.badge-hero-art { width:200px; flex-shrink:0; position:relative; z-index:1; }
.badge-hero-art svg { width:100%; filter:drop-shadow(0 10px 30px rgba(0,0,0,.2)); }

.badges-grid {
  display:grid;
  grid-template-columns:repeat(4, 1fr);
  gap:20px;
  padding:24px;
}

.badge-card {
  background:#fff; border:2px solid #e2e8f0;
  border-radius:18px; padding:24px 16px; text-align:center;
  transition:all .25s; position:relative; overflow:hidden;
}
.badge-card.badge-earned {
  border-color:#fbbf24;
  background:linear-gradient(135deg,#fffbeb,#fff);
  box-shadow:0 8px 20px rgba(245,200,66,.15);
}
.badge-card.badge-earned:hover {
  transform:translateY(-4px) scale(1.02);
  box-shadow:0 20px 40px rgba(245,200,66,.25);
}
.badge-card.badge-locked {
  opacity:.65;
}

.badge-icon-wrap { position:relative; width:80px; height:80px; margin:0 auto 14px; }
.badge-icon-bg {
  width:80px; height:80px; border-radius:50%;
  display:flex; align-items:center; justify-content:center;
  font-size:36px; color:#fff;
  box-shadow:0 8px 20px rgba(0,0,0,.15);
}
.badge-shine {
  position:absolute; top:8px; left:14px;
  width:24px; height:24px; border-radius:50%;
  background:rgba(255,255,255,.4);
  filter:blur(8px);
}

.badge-name {
  font-family:var(--fh); font-weight:800; font-size:14px;
  color:#0a3d1f; margin-bottom:6px;
}
.badge-desc {
  font-size:12px; color:#64748b; line-height:1.5;
  margin-bottom:10px; min-height:36px;
}
.badge-earned-date {
  font-size:11px; color:#065f46; font-weight:700;
  font-family:var(--fh);
  display:inline-flex; align-items:center; gap:4px;
  background:#d1fae5; padding:4px 10px; border-radius:999px;
}
.badge-locked-text {
  font-size:11px; color:#9ca3af; font-weight:600;
  font-family:var(--fh);
}

@media(max-width:900px){
  .badges-grid{grid-template-columns:repeat(3,1fr)}
  .badge-hero{flex-direction:column;text-align:center;padding:24px}
  .badge-hero-art{width:140px}
}
@media(max-width:560px){
  .badges-grid{grid-template-columns:repeat(2,1fr);padding:14px;gap:12px}
  .badge-icon-wrap,.badge-icon-bg{width:64px;height:64px}
  .badge-icon-bg{font-size:28px}
  .bh-stat-num{font-size:26px}
}
</style>

<?php require '../includes/footer.php'; ?>
