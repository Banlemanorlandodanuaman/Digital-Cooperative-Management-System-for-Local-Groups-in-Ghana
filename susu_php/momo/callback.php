<?php
// ═══════════════════════════════════════════════════════════════
//  momo/callback.php — MTN MoMo Webhook Callback Handler
//  MTN calls this URL automatically after a payment succeeds or fails.
//
//  IMPORTANT: This URL must be publicly accessible.
//  → On localhost, MTN CANNOT reach it. Use ngrok for local testing:
//       ngrok http 80
//       Then set callback to: https://xxxx.ngrok.io/susu_php/momo/callback.php
//  → On InfinityFree, it works automatically once deployed.
//
//  You also need to update contribute.php — change the X-Callback-Url line to:
//       'X-Callback-Url: ' . APP_URL . '/momo/callback.php',
// ═══════════════════════════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/MomoService.php';
require_once __DIR__ . '/../includes/cycle_engine.php';

// Only accept POST requests from MTN
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Read the raw JSON body MTN sends
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

// Always log the raw callback so you can debug in phpMyAdmin
try {
    db()->prepare("INSERT INTO momo_transactions (type, request_payload, response_payload, status) VALUES (?,?,?,?)")
        ->execute(['CALLBACK_RECEIVED', $raw, '', 'RECEIVED']);
} catch (Exception) {}

// Validate the payload has what we need
if (!$data || !isset($data['externalId'], $data['status'])) {
    http_response_code(400);
    exit('Bad Request — missing externalId or status');
}

$externalId = $data['externalId'];              // Our format: "contrib-{roundId}-{memberId}"
$mtStatus   = strtoupper($data['status']);       // SUCCESSFUL or FAILED
$finTxnId   = $data['financialTransactionId'] ?? '';
$reason     = $data['reason'] ?? 'Unknown';

// ── Check if this is a LOAN REPAYMENT callback ────────────
if (preg_match('/^loan-(\d+)-(\d+)$/', $externalId, $lmatch)) {
    $loanId   = (int)$lmatch[1];
    $memberId = (int)$lmatch[2];

    // Find the PENDING loan repayment
    $lrStmt = db()->prepare("SELECT lr.*, l.total_repayable, l.member_id
        FROM loan_repayments lr
        JOIN loans l ON l.id = lr.loan_id
        WHERE lr.loan_id = ? AND lr.status = 'PENDING'
        ORDER BY lr.id DESC LIMIT 1");
    $lrStmt->execute([$loanId]);
    $repayment = $lrStmt->fetch();

    if ($repayment) {
        if ($mtStatus === 'SUCCESSFUL') {
            // Mark repayment as CONFIRMED
            db()->prepare("UPDATE loan_repayments SET status='CONFIRMED', momo_reference=? WHERE id=?")
               ->execute([$finTxnId, $repayment['id']]);

            // Check total paid
            $paidQ = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM loan_repayments WHERE loan_id=? AND status='CONFIRMED'");
            $paidQ->execute([$loanId]); $paidTotal = (float)$paidQ->fetchColumn();

            if ($paidTotal >= (float)$repayment['total_repayable']) {
                db()->prepare("UPDATE loans SET status='COMPLETED' WHERE id=?")->execute([$loanId]);
                if (function_exists('notify'))
                    notify($memberId, 'LOAN_COMPLETE', '🎉 Loan Fully Repaid!',
                        'Congratulations! Your loan has been fully repaid via MoMo.',
                        APP_URL.'/member_portal/loans.php', 'check-circle-fill', 'green');
            } else {
                db()->prepare("UPDATE loans SET status='ACTIVE' WHERE id=? AND status='APPROVED'")->execute([$loanId]);
                if (function_exists('notify'))
                    notify($memberId, 'LOAN_PAYMENT', '✅ Loan Repayment Confirmed',
                        'Your MoMo repayment of GHS '.number_format($repayment['amount'],2).' has been confirmed.',
                        APP_URL.'/member_portal/loans.php', 'cash-coin', 'green');
            }
            audit('LOAN_MOMO_CONFIRMED', "Loan #$loanId repayment confirmed via MoMo — GHS {$repayment['amount']} — TxnID: $finTxnId");
        } else {
            // Payment failed
            db()->prepare("UPDATE loan_repayments SET status='FAILED' WHERE id=?")->execute([$repayment['id']]);
            if (function_exists('notify'))
                notify($memberId, 'LOAN_PAYMENT_FAILED', '❌ MoMo Repayment Failed',
                    'Your MoMo loan repayment could not be completed. Please try again.',
                    APP_URL.'/member_portal/loans.php', 'x-circle-fill', 'red');
        }
    }
    http_response_code(200);
    echo json_encode(['status' => 'received']);
    exit;
}

// ── Parse contribution externalId ─────────────────────────
// Parse our externalId to get roundId and memberId
if (!preg_match('/^contrib-(\d+)-(\d+)$/', $externalId, $match)) {
    // Not our transaction — acknowledge and ignore
    http_response_code(200);
    echo json_encode(['status' => 'ignored']);
    exit;
}

$roundId  = (int)$match[1];
$memberId = (int)$match[2];

// Find the PENDING contribution this callback is about
$stmt = db()->prepare("
    SELECT c.*, r.round_number, r.cycle_id, cy.group_id, g.name AS group_name
    FROM contributions c
    JOIN rounds r  ON r.id  = c.round_id
    JOIN cycles cy ON cy.id = r.cycle_id
    JOIN groups_ g ON g.id  = cy.group_id
    WHERE c.round_id = ? AND c.member_id = ? AND c.status = 'PENDING'
    ORDER BY c.id DESC LIMIT 1
");
$stmt->execute([$roundId, $memberId]);
$contrib = $stmt->fetch();

if (!$contrib) {
    // Already processed or not found — still send 200 so MTN stops retrying
    http_response_code(200);
    echo json_encode(['status' => 'already_processed']);
    exit;
}

// Get member details for notifications
$mStmt = db()->prepare("SELECT id, full_name, phone FROM users WHERE id = ?");
$mStmt->execute([$memberId]);
$member = $mStmt->fetch();

// ── PAYMENT SUCCESSFUL ─────────────────────────────────────────
if ($mtStatus === 'SUCCESSFUL') {

    // 1. Mark contribution as CONFIRMED
    db()->prepare("
        UPDATE contributions
        SET status = 'CONFIRMED',
            financial_transaction_id = ?,
            paid_at = NOW()
        WHERE id = ?
    ")->execute([$finTxnId, $contrib['id']]);

    // 2. Recalculate trust score for this member
    calculate_trust_score($memberId);

    // 3. Check and award any badges earned
    check_and_award_badges($memberId);

    // 4. Notify the member that their payment is confirmed
    if ($member) {
        notify(
            $memberId,
            'PAYMENT',
            'Payment Confirmed — ' . money($contrib['amount']),
            "Your MoMo contribution for Round {$contrib['round_number']} in {$contrib['group_name']} has been confirmed.",
            APP_URL . '/rounds/detail.php?id=' . $roundId,
            'check-circle-fill',
            'green'
        );
    }

    // 5. Check if ALL active members have now contributed to this round
    $totalStmt = db()->prepare("SELECT COUNT(*) FROM memberships WHERE group_id = ? AND is_active = 1");
    $totalStmt->execute([$contrib['group_id']]);
    $totalMembers = (int)$totalStmt->fetchColumn();

    $doneStmt = db()->prepare("SELECT COUNT(*) FROM contributions WHERE round_id = ? AND status = 'CONFIRMED'");
    $doneStmt->execute([$roundId]);
    $confirmedCount = (int)$doneStmt->fetchColumn();

    if ($confirmedCount >= $totalMembers) {
        // Close the round — everyone has paid
        db()->prepare("UPDATE rounds SET status = 'CLOSED', closed_at = NOW() WHERE id = ? AND status = 'OPEN'")
            ->execute([$roundId]);

        // Notify every group member that the round is complete
        $allMembers = db()->prepare("SELECT user_id FROM memberships WHERE group_id = ? AND is_active = 1");
        $allMembers->execute([$contrib['group_id']]);
        foreach ($allMembers->fetchAll() as $m) {
            notify(
                $m['user_id'],
                'ROUND_CLOSED',
                "Round {$contrib['round_number']} Complete!",
                "All contributions received for Round {$contrib['round_number']} in {$contrib['group_name']}. Round is now closed.",
                APP_URL . '/rounds/detail.php?id=' . $roundId,
                'check2-circle',
                'green'
            );
        }

        audit('ROUND_AUTO_CLOSED', "Round {$roundId} automatically closed after all {$totalMembers} contributions confirmed.");
    }

    audit(
        'MOMO_CALLBACK_SUCCESS',
        "Payment confirmed for {$member['full_name']} (ID:{$memberId}) — " .
        "Round {$contrib['round_number']} — {$contrib['group_name']} — " .
        "GHS {$contrib['amount']} — TxnID: {$finTxnId}"
    );

// ── PAYMENT FAILED ─────────────────────────────────────────────
} else {

    // Mark contribution as FAILED
    db()->prepare("UPDATE contributions SET status = 'FAILED' WHERE id = ?")
        ->execute([$contrib['id']]);

    // Notify the member so they know to try again
    if ($member) {
        notify(
            $memberId,
            'PAYMENT_FAILED',
            'Payment Failed — Please Try Again',
            "Your MoMo payment for Round {$contrib['round_number']} in {$contrib['group_name']} could not be completed. Reason: {$reason}.",
            APP_URL . '/rounds/detail.php?id=' . $roundId,
            'x-circle-fill',
            'red'
        );
    }

    audit(
        'MOMO_CALLBACK_FAILED',
        "Payment failed for member {$memberId} — Round {$contrib['round_number']} — Reason: {$reason}"
    );
}

// Always respond 200 so MTN does not keep retrying
http_response_code(200);
echo json_encode(['status' => 'received']);
