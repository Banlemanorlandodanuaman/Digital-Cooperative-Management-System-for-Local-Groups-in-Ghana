<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/db.php';
// ═══════════════════════════════════════════════════════════════
//  momo/check_status.php — Poll MTN for payment status (AJAX)
//
//  Called by JavaScript after a MoMo payment is initiated.
//  Asks MTN directly if the member entered their PIN yet.
//
//  Usage: GET /momo/check_status.php?round_id=X&member_id=Y
//  Returns: JSON { "status": "CONFIRMED|FAILED|PENDING|error", "message": "..." }
//
//  How to trigger from your rounds/detail.php page:
//  After a successful MoMo button click, start polling this endpoint
//  every 3 seconds until status is CONFIRMED or FAILED.
//  See the JavaScript snippet at the bottom of this file.
// ═══════════════════════════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_login();
require_once __DIR__ . '/MomoService.php';
require_once __DIR__ . '/../includes/cycle_engine.php';

header('Content-Type: application/json');

$user     = current_user();
$roundId  = (int)($_GET['round_id']  ?? 0);
$memberId = (int)($_GET['member_id'] ?? $user['id']);

// Only a manager can check status for another member
// Regular members can only check their own
$isManager = false;
if ($memberId !== $user['id']) {
    $chk = db()->prepare("SELECT treasurer_id, collector_id FROM groups_ g
        JOIN cycles cy ON cy.group_id = g.id
        JOIN rounds r ON r.cycle_id = cy.id
        WHERE r.id = ? LIMIT 1");
    $chk->execute([$roundId]);
    $grp = $chk->fetch();
    $isManager = $grp && ($grp['treasurer_id'] == $user['id'] || $grp['collector_id'] == $user['id']);
    if (!$isManager) {
        echo json_encode(['status' => 'error', 'message' => 'Not authorised.']);
        exit;
    }
}

if (!$roundId) {
    echo json_encode(['status' => 'error', 'message' => 'Missing round_id.']);
    exit;
}

// Find the most recent contribution for this member + round
$stmt = db()->prepare("
    SELECT c.*, r.round_number, cy.group_id, g.name AS group_name
    FROM contributions c
    JOIN rounds r  ON r.id  = c.round_id
    JOIN cycles cy ON cy.id = r.cycle_id
    JOIN groups_ g ON g.id  = cy.group_id
    WHERE c.round_id = ? AND c.member_id = ?
    ORDER BY c.id DESC LIMIT 1
");
$stmt->execute([$roundId, $memberId]);
$contrib = $stmt->fetch();

if (!$contrib) {
    echo json_encode(['status' => 'not_found', 'message' => 'No contribution record found.']);
    exit;
}

// Already in a final state — just return it
if (in_array($contrib['status'], ['CONFIRMED', 'FAILED', 'CASH'])) {
    $msg = match($contrib['status']) {
        'CONFIRMED' => 'Payment confirmed successfully.',
        'CASH'      => 'Cash payment already recorded.',
        default     => 'This payment failed. Please try again.',
    };
    echo json_encode(['status' => $contrib['status'], 'message' => $msg]);
    exit;
}

// Still PENDING — check with MTN
if (empty($contrib['momo_reference'])) {
    echo json_encode(['status' => 'PENDING', 'message' => 'Waiting for payment confirmation.']);
    exit;
}

try {
    $momo   = new MomoCollectionService();
    $result = $momo->getPaymentStatus($contrib['momo_reference']);
    $mtStatus = strtoupper($result['status'] ?? 'PENDING');

    // ── CONFIRMED ──────────────────────────────────────────────
    if ($mtStatus === 'SUCCESSFUL') {
        $finTxnId = $result['financialTransactionId'] ?? '';

        db()->prepare("
            UPDATE contributions
            SET status = 'CONFIRMED', financial_transaction_id = ?, paid_at = NOW()
            WHERE id = ?
        ")->execute([$finTxnId, $contrib['id']]);

        calculate_trust_score($memberId);
        check_and_award_badges($memberId);

        notify(
            $memberId,
            'PAYMENT',
            'Payment Confirmed — ' . money($contrib['amount']),
            "Your contribution for Round {$contrib['round_number']} in {$contrib['group_name']} has been confirmed.",
            APP_URL . '/rounds/detail.php?id=' . $roundId,
            'check-circle-fill',
            'green'
        );

        // Check if round is now complete
        $t1 = db()->prepare("SELECT COUNT(*) FROM memberships WHERE group_id = ? AND is_active = 1");
        $t1->execute([$contrib['group_id']]);
        $totalMembers = (int)$t1->fetchColumn();

        $t2 = db()->prepare("SELECT COUNT(*) FROM contributions WHERE round_id = ? AND status = 'CONFIRMED'");
        $t2->execute([$roundId]);
        $confirmedCount = (int)$t2->fetchColumn();

        if ($confirmedCount >= $totalMembers) {
            db()->prepare("UPDATE rounds SET status = 'CLOSED', closed_at = NOW() WHERE id = ? AND status = 'OPEN'")
                ->execute([$roundId]);

            $all = db()->prepare("SELECT user_id FROM memberships WHERE group_id = ? AND is_active = 1");
            $all->execute([$contrib['group_id']]);
            foreach ($all->fetchAll() as $m) {
                notify($m['user_id'], 'ROUND_CLOSED',
                    "Round {$contrib['round_number']} Complete!",
                    "All contributions received for Round {$contrib['round_number']} in {$contrib['group_name']}.",
                    APP_URL . '/rounds/detail.php?id=' . $roundId,
                    'check2-circle', 'green'
                );
            }
        }

        audit('MOMO_POLL_CONFIRMED', "Polled confirmation — Round {$contrib['round_number']} — Member {$memberId}");

        echo json_encode([
            'status'  => 'CONFIRMED',
            'message' => 'Payment confirmed! Your contribution has been recorded.',
        ]);

    // ── FAILED ─────────────────────────────────────────────────
    } elseif ($mtStatus === 'FAILED') {
        db()->prepare("UPDATE contributions SET status = 'FAILED' WHERE id = ?")
            ->execute([$contrib['id']]);

        notify(
            $memberId,
            'PAYMENT_FAILED',
            'Payment Failed — Please Try Again',
            "Your MoMo payment for Round {$contrib['round_number']} in {$contrib['group_name']} could not be completed.",
            APP_URL . '/rounds/detail.php?id=' . $roundId,
            'x-circle-fill',
            'red'
        );

        audit('MOMO_POLL_FAILED', "Polled failure — Round {$contrib['round_number']} — Member {$memberId}");

        echo json_encode([
            'status'  => 'FAILED',
            'message' => 'Payment was not completed. Please try the MoMo button again.',
        ]);

    // ── STILL PENDING ───────────────────────────────────────────
    } else {
        echo json_encode([
            'status'  => 'PENDING',
            'message' => 'Waiting for you to approve on your phone. Check your MoMo prompt.',
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Could not check status: ' . $e->getMessage(),
    ]);
}

/*
════════════════════════════════════════════════════════════════
  JAVASCRIPT — Add this to your rounds/detail.php page
  Paste this block just before the closing </body> tag.

  It starts polling automatically after a MoMo button is clicked.
  Shows a live status banner so the member knows what is happening.
════════════════════════════════════════════════════════════════

<div id="momo-status-banner" style="display:none"
     class="alert alert-info d-flex align-items-center gap-2 mt-3" role="alert">
  <div class="spinner-border spinner-border-sm" role="status"></div>
  <span id="momo-status-text">Waiting for your MoMo PIN...</span>
</div>

<script>
(function () {
  let pollTimer = null;
  let pollCount = 0;
  const MAX_POLLS = 20;   // stop after 60 seconds (20 × 3s)

  function startPolling(roundId, memberId) {
    const banner = document.getElementById('momo-status-banner');
    const text   = document.getElementById('momo-status-text');
    if (!banner || !text) return;

    banner.style.display = 'flex';
    banner.className = 'alert alert-info d-flex align-items-center gap-2 mt-3';
    text.textContent = 'Waiting for your MoMo PIN...';
    pollCount = 0;

    pollTimer = setInterval(function () {
      pollCount++;

      fetch(`<?= APP_URL ?>/momo/check_status.php?round_id=${roundId}&member_id=${memberId}`)
        .then(r => r.json())
        .then(function (data) {
          if (data.status === 'CONFIRMED') {
            clearInterval(pollTimer);
            banner.className = 'alert alert-success d-flex align-items-center gap-2 mt-3';
            text.innerHTML = '<strong>✓ Payment confirmed!</strong> Reloading...';
            setTimeout(() => location.reload(), 2000);

          } else if (data.status === 'FAILED') {
            clearInterval(pollTimer);
            banner.className = 'alert alert-danger d-flex align-items-center gap-2 mt-3';
            text.innerHTML = '<strong>✗ Payment failed.</strong> ' + data.message;

          } else if (pollCount >= MAX_POLLS) {
            clearInterval(pollTimer);
            banner.className = 'alert alert-warning d-flex align-items-center gap-2 mt-3';
            text.textContent = 'No response yet. Check your MoMo app or try again.';

          } else {
            text.textContent = data.message || 'Waiting for MoMo PIN...';
          }
        })
        .catch(function () {
          text.textContent = 'Checking payment status...';
        });

    }, 3000); // poll every 3 seconds
  }

  // Hook into every MoMo form on the page
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-momo]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        const roundId  = form.querySelector('[name="round_id"]')?.value;
        const memberId = form.querySelector('[name="member_id"]')?.value
                      || '<?= $_SESSION["user"]["id"] ?? 0 ?>';
        if (roundId) {
          // Small delay so the form submits first, then we start polling
          setTimeout(() => startPolling(roundId, memberId), 1500);
        }
      });
    });
  });
})();
</script>

  HOW TO ADD data-momo TO YOUR FORM:
  In rounds/detail.php, find your MoMo button form and add data-momo:

  <form method="post" action="<?= APP_URL ?>/momo/contribute.php" data-momo>
    <input type="hidden" name="round_id" value="<?= $round['id'] ?>">
    <input type="hidden" name="member_id" value="<?= $member['id'] ?>">
    <button type="submit" ...>MoMo</button>
  </form>

════════════════════════════════════════════════════════════════
  ONE MORE FIX NEEDED — In momo/contribute.php, change this line:
       'X-Callback-Url: https://webhook.site/momo-callback',
  To:
       'X-Callback-Url: ' . APP_URL . '/momo/callback.php',

  Also for localhost testing, in MomoService.php change:
       CURLOPT_SSL_VERIFYPEER => true,
  To:
       CURLOPT_SSL_VERIFYPEER => false,
════════════════════════════════════════════════════════════════
*/
