<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/functions.php';

// if (get_user_role() !== 'guardian') {
//     header('Location: login.php');
//     exit;
// }

date_default_timezone_set('Asia/Kuala_Lumpur');

// Logged-in guardian's user_id from session.
// While testing without login.php, temporarily replace 0 with your test guardian's user_id from phpMyAdmin.
$userId = (int) ($_SESSION['user_id'] ?? 0);

$rows = [];
$notifications = [];
$db_error = '';

if (isset($conn) && $userId > 0) {
    try {
        // 1. Fetch this guardian's notifications (newest first)
        $stmt = $conn->prepare("
            SELECT notification_id, message, is_read, created_at, type
            FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Mark unread notifications as read now that the guardian has viewed them
        if (!empty($rows)) {
            $updateStmt = $conn->prepare("
                UPDATE notifications
                SET is_read = 1
                WHERE user_id = ? AND is_read = 0
            ");
            $updateStmt->execute([$userId]);
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// Format each database row into [title, detail, button, link] for the HTML below
foreach ($rows as $row) {
    $type    = $row['type'] ?? '';
    $message = $row['message'] ?? '';
    $isNew   = ((int) ($row['is_read'] ?? 0)) === 0;

    $createdAt = $row['created_at'] ?? '';
    $timestamp = $createdAt !== '' ? strtotime($createdAt) : false;
    $when      = $timestamp !== false ? date('d M Y, g:i A', $timestamp) : '';

    switch ($type) {
        case 'application_update':
            $title  = 'Application update';
            $button = 'View application';
            $link   = '#';
            break;
        case 'interview_invitation':
            $title  = 'Interview invitation';
            $button = 'View application';
            $link   = '#';
            break;
        case 'appointment_reminder':
            $title  = 'Appointment reminder';
            $button = 'View appointment';
            $link   = 'guardian_appointment.php';
            break;
        case 'announcement':
            $title  = 'Announcement';
            $button = 'View dashboard';
            $link   = 'guardian_dashboard.php';
            break;
        case 'donation_receipt':
            $title  = 'Donation receipt';
            $button = 'View dashboard';
            $link   = 'guardian_dashboard.php';
            break;
        default:
            $title  = 'Notification';
            $button = 'View dashboard';
            $link   = 'guardian_dashboard.php';
            break;
    }

    if ($isNew) {
        $title .= ' (New)';
    }

    $detail = $when !== '' ? "$when · $message" : $message;
    $notifications[] = [$title, $detail, $button, $link];
}

$total = count($notifications);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php guardian_sidebar('Notifications'); ?>

    <main class="sd-main gd">

        <a href="guardian_dashboard.php">Back to dashboard</a>

        <!-- Temporary error message while testing (remove after it works) -->
        <?php if ($db_error !== ''): ?>
            <p style="color: red; padding: 10px 0;">
                Database error: <?= e($db_error) ?>
            </p>
        <?php endif; ?>

        <header class="gd-title">
            <h1>Notifications</h1>
            <p class="gd-muted">Updates about your applications and appointments.</p>
        </header>

        <div class="gd-grid">

            <section class="gd-card">
                <h2><?= $total ?> <?= $total === 1 ? 'update' : 'updates' ?></h2>

                <?php if (!empty($notifications)): ?>
                    <?php foreach ($notifications as [$title, $detail, $button, $link]): ?>
                        <div class="gd-notice">
                            <h3><?= e($title) ?></h3>
                            <p class="gd-muted"><?= e($detail) ?></p>
                            <a class="gd-btn dark" href="<?= e($link) ?>"><?= e($button) ?></a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="gd-muted">No notifications yet.</p>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>
</body>

</html>
