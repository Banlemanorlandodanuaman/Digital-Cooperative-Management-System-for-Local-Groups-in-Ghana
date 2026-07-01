<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_login();
$u=current_user();
if($u['role']!=='MEMBER'){ header('Location:'.APP_URL.'/dashboard/');exit; }
$uid=(int)$u['id'];
$faqs=[
  ['What is Susu?','Susu is a traditional Ghanaian rotating savings scheme. A group of people agree to contribute a fixed amount regularly. Each time contributions are collected, one member receives the full pool. This continues until everyone has received once — completing one cycle.'],
  ['How does the rotation work?','When a group starts, each member is assigned a position number. The member in position 1 receives the pool first, then position 2, and so on. Your position is shown on your group card. The treasurer manages and confirms this order.'],
  ['How do I pay my contribution?','When a round is open you will see a "Pay Now" alert on your dashboard. Click it to go to the round page and choose Pay with MoMo to send payment directly from your phone. Your treasurer can also record cash payments on your behalf.'],
  ['When will I receive my payout?','Your payout is scheduled based on your rotation position. You can see your upcoming payout date on your Dashboard and in My Payouts. The treasurer sends the payment via MoMo once all members have contributed for that round.'],
  ['Can I see other members details?','No. Your portal shows only your own data — your contributions, your payouts, your groups. Other members cannot see your records. Only the treasurer and administrator have full access to group records.'],
  ['What does Pending status mean?','A contribution showing "Pending" means payment was initiated but not yet confirmed. For MoMo payments, the PIN prompt was sent to your phone but you have not approved it yet. Approve it on your phone to confirm the payment.'],
  ['How do I download my savings statement?','Go to Statements in the sidebar. Click "Download PDF" to generate a print-ready statement of all your confirmed contributions which you can save as a PDF.'],
  ['What if I miss a contribution?','Missing a contribution does not close the round — the treasurer can still record your payment later. The round cannot close until all members have contributed. Consistent payment ensures your payout is also received on time.'],
  ['How do I change my password?','Go to My Profile in the sidebar. You will find a Change Password section. Enter your new password twice and click Save Changes.'],
  ['Who do I contact if there is a problem?','Contact your group treasurer directly. They have full access to manage contributions, payouts, and member records for your group.'],
];
$pageTitle='Help & FAQ'; $pageKey='help';
require __DIR__.'/inc/mp_layout.php';
?>
<div class="mp-page-hdr mp-fu1"><h1>Help & FAQ</h1><p>Frequently asked questions about Susu Connect.</p></div>
<div class="mp-g2 mp-fu2">
  <div>
    <div class="mp-card">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-question-circle-fill"></i>Frequently Asked Questions</div></div>
      <?php foreach($faqs as [$q,$a]): ?>
      <div class="mp-faq-item">
        <div class="mp-faq-q"><span><?=$q?></span><i class="bi bi-chevron-down"></i></div>
        <div class="mp-faq-a"><?=$a?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div>
    <div class="mp-card mp-mb">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-headset"></i>Contact & Support</div></div>
      <div class="mp-card-body">
        <p style="font-size:13.5px;color:#6b7280;margin-bottom:16px;line-height:1.6">For issues with your account or contributions, contact your group treasurer directly. They can assist with payments, disputes, and account changes.</p>
        <a href="<?=APP_URL?>/member_portal/profile.php" class="mp-btn mp-btn-outline mp-btn-full"><i class="bi bi-person-circle"></i>View My Profile</a>
      </div>
    </div>
    <div class="mp-card">
      <div class="mp-card-header"><div class="mp-card-title"><i class="bi bi-shield-check"></i>Security Tips</div></div>
      <div class="mp-card-body">
        <?php foreach(['Never share your password with anyone','Always log out on shared computers','Only approve MoMo prompts you personally initiated','Report suspicious activity to your treasurer immediately'] as $tip): ?>
        <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:12px">
          <i class="bi bi-check-circle-fill" style="color:#EF9F27;font-size:17px;margin-top:1px;flex-shrink:0"></i>
          <span style="font-size:13.5px;color:#374151"><?=$tip?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__.'/inc/mp_end.php'; ?>
