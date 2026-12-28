<?php

require_once __DIR__ . '/../components/auth.php';
require_once __DIR__ . '/../components/connect.php';
require_once __DIR__ . '/../components/functions.php';
require_role('staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: donation_staff.php');
    exit;
}

$donationId = $_POST['donation_id'] ?? '';

if (!ctype_digit((string)$donationId) || (int)$donationId <= 0) {
    header('Location: donation_staff.php');
    exit;
}

$action = $_POST['action'] ?? '';

if (!in_array($action, ['approve', 'reject'], true)) {
    header('Location: donation_staff.php');
    exit;
}

try {
    $checksql = "SELECT donation_id, payment_method, payment_status
    FROM donations
    WHERE donation_id = :donation_id
    LIMIT 1";

    $checkStmt = $conn->prepare($checksql);
    $checkStmt->execute([
        'donation_id' => (int)$donationId
    ]);

    $donation = $checkStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Donation verification error: " . $e->getMessage());
    header('Location: donation_staff.php');
    exit;
}

if (!$donation) {
    header('Location: donation_staff.php');
    exit;
}

if (
    $donation['payment_method'] !== 'QR Payment' ||
    $donation['payment_status'] !== 'pending'
) {
    header('Location: donation_view.php?id=' . (int)$donationId);
    exit;
}

$newStatus = ($action === 'approve') ? 'success' : 'failed';

try {
    $updateSql = "UPDATE donations
                  SET payment_status = :payment_status
                  WHERE donation_id = :donation_id
                  AND payment_status = 'pending'
                  AND payment_method = 'QR Payment'";

    $updateStmt = $conn->prepare($updateSql);

    $updateStmt->execute([
        'payment_status' => $newStatus,
        'donation_id' => (int)$donationId
    ]);

    if ($updateStmt->rowCount() === 0) {
        header('Location: donation_view.php?id=' . (int)$donationId);
        exit;
    }
} catch (PDOException $e) {
    error_log("Donation update error: " . $e->getMessage());
    header('Location: donation_view.php?id=' . (int)$donationId);
    exit;
}

header('Location: donation_view.php?id=' . (int)$donationId);
exit;
