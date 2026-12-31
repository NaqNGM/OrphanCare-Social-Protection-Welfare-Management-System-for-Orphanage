<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/functions.php';

// if (get_user_role() !== 'guardian') {
//     header('Location: login.php');
//     exit;
// }

date_default_timezone_set('Asia/Kuala_Lumpur');
$today = date('Y-m-d');

// Logged-in guardian's user_id from session.
// testing without login.php
$userId = (int) ($_SESSION['user_id'] ?? 0);

$appointment = null;
$relatedApp = null;
$reminder = 'Once an appointment is booked, your visit details and reminders will appear here.';
$db_error = '';

if (isset($conn) && $userId > 0) {
    try {
        // 1. get guardian's upcoming appointment (pending or confirmed)
        $apptStmt = $conn->prepare("
            SELECT
                ap.appointment_id,
                ap.reference_no,
                ap.purpose,
                ap.status,
                ap.staff_remarks,
                s.slot_date,
                s.start_time,
                s.end_time
            FROM appointment ap
            JOIN appointment_slots s ON ap.slot_id = s.slot_id
            WHERE ap.user_id = ?
              AND ap.status IN ('pending', 'confirmed')
              AND s.slot_date >= ?
            ORDER BY s.slot_date ASC, s.start_time ASC
            LIMIT 1
        ");
        $apptStmt->execute([$userId, $today]);
        $apptRow = $apptStmt->fetch(PDO::FETCH_ASSOC);

        // 2. get guardian's application (appointment has no application_id FK in ophansystem.sql)
        $appStmt = $conn->prepare("
            SELECT
                a.reference_no,
                a.status,
                COALESCE(c.full_name, a.child_name, a.applicant_name) AS child_name
            FROM application a
            LEFT JOIN children c ON a.child_id = c.child_id
            WHERE a.user_id = ?
            ORDER BY
                CASE
                    WHEN a.status = 'pending' THEN 0
                    WHEN a.status = 'passed' THEN 1
                    ELSE 2
                END,
                a.submitted_at DESC
            LIMIT 1
        ");
        $appStmt->execute([$userId]);
        $appRow = $appStmt->fetch(PDO::FETCH_ASSOC);

        if ($appRow) {
            $relatedApp = [
                'reference_no' => $appRow['reference_no'],
                'child_name'   => $appRow['child_name'] ?? '-',
            ];
        }

        if ($apptRow) {
            $startTime = !empty($apptRow['start_time']) ? substr($apptRow['start_time'], 0, 5) : '--:--';
            $endTime   = !empty($apptRow['end_time']) ? substr($apptRow['end_time'], 0, 5) : '--:--';

            $appointment = [
                'reference' => $apptRow['reference_no'] ?? '-',
                'date'      => !empty($apptRow['slot_date']) ? date('d M Y', strtotime($apptRow['slot_date'])) : '-',
                'time'      => "$startTime – $endTime",
                'purpose'   => $apptRow['purpose'] ?? 'Visit',
                'status'    => ucfirst($apptRow['status'] ?? 'pending'),
            ];

            $staffRemarks = trim($apptRow['staff_remarks'] ?? '');
            if ($staffRemarks !== '') {
                $reminder = $staffRemarks;
            } elseif ($relatedApp && stripos($appointment['purpose'], 'document') !== false) {
                $reminder = 'Bring the original documents for ' . $relatedApp['reference_no'] . '.';
            } elseif ($relatedApp) {
                $reminder = 'Please arrive 10 minutes early and bring any required documents for ' . $relatedApp['reference_no'] . '.';
            } else {
                $reminder = 'Please arrive 10 minutes before your scheduled visit.';
            }
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php guardian_sidebar('Appointments'); ?>

    <main class="sd-main gd">

        <a href="guardian_dashboard.php">Back to dashboard</a>

        <!-- Temporary error message while testings -->
        <?php if ($db_error !== ''): ?>
            <p style="color: red; padding: 10px 0;">
                Database error: <?= e($db_error) ?>
            </p>
        <?php endif; ?>

        <header class="gd-title">
            <h1>Appointments</h1>
            <p class="gd-muted">Review your upcoming visit and what to bring.</p>
        </header>

        <div class="gd-grid gd-appointment">

            <section class="gd-card">
                <div class="gd-head">
                    <h2>Upcoming appointment</h2>
                </div>

                <?php if ($appointment): ?>
                    <div class="gd-date">
                        <b><?= e($appointment['date']) ?></b>
                        <span><?= e($appointment['time']) ?></span>
                    </div>

                    <h3><?= e($appointment['purpose']) ?></h3>
                    <p class="gd-muted">
                        Reference <?= e($appointment['reference']) ?> · <?= e($appointment['status']) ?><br>
                        <?= e($reminder) ?>
                    </p>
                <?php else: ?>
                    <h3>No upcoming appointment</h3>
                    <p class="gd-muted">You do not have any upcoming visits scheduled right now.</p>
                <?php endif; ?>
            </section>

            <section class="gd-card">
                <div class="gd-head">
                    <h2>Before your visit</h2>
                </div>

                <p class="gd-muted">Appointment reference</p>
                <p class="gd-value"><?= e($appointment['reference'] ?? '-') ?></p>

                <p class="gd-muted">Related application</p>
                <p class="gd-value">
                    <?= $relatedApp ? e($relatedApp['reference_no'] . ' · ' . $relatedApp['child_name']) : 'No application linked yet' ?>
                </p>

                <p class="gd-reminder"><?= e($reminder) ?></p>

                <?php if ($relatedApp): ?>
                    <a class="gd-btn dark" href="guardian_my_applications.php?ref=<?= e(urlencode($relatedApp['reference_no'])) ?>">View related application</a>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>
</body>

</html>
