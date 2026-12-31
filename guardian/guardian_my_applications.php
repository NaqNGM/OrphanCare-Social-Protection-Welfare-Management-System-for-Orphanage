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
// While testing without login.php
$userId = (int) ($_SESSION['user_id'] ?? 0);

$applications = [];
$upcomingAppointment = null;
$interview = null;
$db_error = '';

if (isset($conn) && $userId > 0) {
    try {
        // get applications linked to this guardian
        $stmt = $conn->prepare("
            SELECT
                a.application_id,
                a.reference_no,
                a.status,
                a.submitted_at,
                a.reviewed_at,
                a.staff_remarks,
                a.child_id,
                COALESCE(c.full_name, a.child_name, a.applicant_name) AS child_display,
                c.residency_status,
                c.admission_date
            FROM application a
            LEFT JOIN children c ON a.child_id = c.child_id
            WHERE a.user_id = ?
            ORDER BY a.submitted_at DESC, a.application_id DESC
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $refKey = $row['reference_no'];
            $statusLabel = ucfirst($row['status'] ?? 'pending');

            $applications[$refKey] = [
                'application_id'   => (int) $row['application_id'],
                'child'            => $row['child_display'] ?? '-',
                'submitted'        => !empty($row['submitted_at']) ? date('d M Y', strtotime($row['submitted_at'])) : '-',
                'reviewed'         => !empty($row['reviewed_at']) ? date('d M Y', strtotime($row['reviewed_at'])) : '',
                'status'           => $statusLabel,
                'staff_remarks'    => trim($row['staff_remarks'] ?? ''),
                'child_id'         => $row['child_id'],
                'residency_status' => $row['residency_status'] ?? '',
                'admission_date'   => !empty($row['admission_date']) ? date('d M Y', strtotime($row['admission_date'])) : '',
            ];
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// No reference in the link
$ref = $_GET['ref'] ?? '';
$application = $applications[$ref] ?? null;

// get details only when viewing application
if ($application && isset($conn)) {
    try {
        if ($application['status'] === 'Pending') {
            // Next upcoming appointment for this guardian
            $apptStmt = $conn->prepare("
                SELECT
                    ap.purpose,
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

            if ($apptRow) {
                $startTime = !empty($apptRow['start_time']) ? substr($apptRow['start_time'], 0, 5) : '--:--';
                $endTime   = !empty($apptRow['end_time']) ? substr($apptRow['end_time'], 0, 5) : '--:--';
                $dateText  = !empty($apptRow['slot_date']) ? date('d M Y', strtotime($apptRow['slot_date'])) : '-';
                $remarks   = trim($apptRow['staff_remarks'] ?? '');

                $upcomingAppointment = [
                    'purpose' => $apptRow['purpose'] ?? 'Document submission',
                    'when'    => "$dateText · $startTime – $endTime",
                    'note'    => $remarks !== '' ? $remarks : "Bring the original documents for $ref.",
                ];
            }
        } elseif ($application['status'] === 'Passed' && empty($application['child_id'])) {
            // Passed but not admitted to children yet
            $intStmt = $conn->prepare("
                SELECT interview_date, status, result
                FROM interviews
                WHERE application_id = ?
                ORDER BY interview_date DESC
                LIMIT 1
            ");
            $intStmt->execute([$application['application_id']]);
            $intRow = $intStmt->fetch(PDO::FETCH_ASSOC);

            if ($intRow) {
                $intTs = !empty($intRow['interview_date']) ? strtotime($intRow['interview_date']) : false;
                $resultLabel = '';
                if ($intRow['result'] === 'passed') {
                    $resultLabel = 'Passed';
                } elseif ($intRow['result'] === 'failed') {
                    $resultLabel = 'Not passed';
                }

                $interview = [
                    'when'   => $intTs !== false ? date('d M Y · g:i A', $intTs) : '-',
                    'status' => ucfirst($intRow['status'] ?? 'scheduled'),
                    'result' => $resultLabel,
                ];
            }
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

if (!function_exists('badge')) {
    function badge($status)
    {
        if ($status === 'Pending') {
            $colour = 'orange';
        } elseif ($status === 'Passed') {
            $colour = 'green';
        } else {
            $colour = 'red';
        }
        echo '<span class="gd-badge ' . $colour . '">' . e($status) . '</span>';
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php guardian_sidebar('My applications'); ?>

    <main class="sd-main gd">

        <a href="guardian_dashboard.php">Back to dashboard</a>

        <!-- Temporary error message while testing -->
        <?php if ($db_error !== ''): ?>
            <p style="color: red; padding: 10px 0;">
                Database error: <?= e($db_error) ?>
            </p>
        <?php endif; ?>

        <header class="gd-title">
            <?php if ($application): ?>
                <h1>Application <?= e($ref) ?></h1>
                <p class="gd-muted">Submitted application details for <?= e($application['child']) ?>.</p>
            <?php else: ?>
                <h1>My applications</h1>
                <p class="gd-muted">Track your submitted applications and review their current status.</p>
            <?php endif; ?>
        </header>

        <div class="gd-grid gd-application">

            <?php if (!$application): ?>

                <!-- List of applications -->
                <section class="gd-card">
                    <div class="gd-head">
                        <h2>My applications</h2>
                    </div>

                    <div class="gd-row gd-labels">
                        <span>Child / reference</span>
                        <span class="gd-status">Status</span>
                        <span class="gd-action">Action</span>
                    </div>

                    <?php if (!empty($applications)): ?>
                        <?php foreach ($applications as $key => $item): ?>
                            <div class="gd-row">
                                <div>
                                    <strong><?= e($item['child']) ?></strong>
                                    <small><?= e($key . ' · ' . $item['submitted']) ?></small>
                                </div>
                                <span class="gd-status"><?php badge($item['status']); ?></span>
                                <span class="gd-action"><a href="?ref=<?= e(urlencode($key)) ?>">View details</a></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="gd-muted">No applications submitted yet.</p>
                    <?php endif; ?>

                    <p class="gd-muted gd-hint">🗎 &nbsp;Manage supporting documents in application details.</p>
                </section>

            <?php else: ?>

                <!-- One application -->
                <section class="gd-card">
                    <div class="gd-head">
                        <h2>Application overview</h2>
                    </div>

                    <?php badge($application['status']); ?>

                    <p class="gd-muted gd-first">Child</p>
                    <p class="gd-value"><?= e($application['child']) ?></p>

                    <p class="gd-muted">Application reference</p>
                    <p class="gd-value"><?= e($ref) ?></p>

                    <p class="gd-muted">Submitted</p>
                    <p class="gd-value"><?= e($application['submitted']) ?></p>

                    <a class="gd-btn dark" href="guardian_my_applications.php">Back to my applications</a>
                </section>

                <section class="gd-card">
                    <?php if ($application['status'] === 'Pending'): ?>

                        <div class="gd-head">
                            <h2>Upcoming appointment</h2>
                        </div>

                        <?php if ($upcomingAppointment): ?>
                            <p class="gd-muted"><?= e($upcomingAppointment['purpose']) ?></p>
                            <p class="gd-value"><?= e($upcomingAppointment['when']) ?></p>
                            <p class="gd-muted gd-gap"><?= e($upcomingAppointment['note']) ?></p>
                        <?php else: ?>
                            <p class="gd-muted gd-gap">No upcoming appointment scheduled yet.</p>
                        <?php endif; ?>

                        <a class="gd-btn dark" href="guardian_appointment.php">View appointment</a>

                    <?php elseif ($application['status'] === 'Passed'): ?>

                        <?php if (!empty($application['child_id'])): ?>
                            <div class="gd-head">
                                <h2>Child in care</h2>
                            </div>

                            <p class="gd-muted"><?= e($application['residency_status'] === 'current' ? 'Current resident' : 'Left') ?></p>
                            <p class="gd-value"><?= e($application['child']) ?></p>

                            <p class="gd-muted">Admitted</p>
                            <p class="gd-value"><?= e($application['admission_date'] !== '' ? $application['admission_date'] : 'Not recorded yet') ?></p>

                            <a class="gd-btn dark" href="guardian_my_children.php">View child profile</a>
                        <?php elseif ($interview): ?>
                            <div class="gd-head">
                                <h2>Interview details</h2>
                            </div>

                            <p class="gd-muted">Status</p>
                            <p class="gd-value"><?= e($interview['status'] . ($interview['result'] !== '' ? ' · ' . $interview['result'] : '')) ?></p>

                            <p class="gd-muted">Date and time</p>
                            <p class="gd-value"><?= e($interview['when']) ?></p>

                            <a class="gd-btn dark" href="guardian_notifications.php">View notifications</a>
                        <?php else: ?>
                            <div class="gd-head">
                                <h2>Next step</h2>
                            </div>

                            <p class="gd-muted gd-gap">Your application has passed initial review. Our staff will schedule an interview and notify you here.</p>

                            <a class="gd-btn dark" href="guardian_notifications.php">View notifications</a>
                        <?php endif; ?>

                    <?php else: ?>

                        <div class="gd-head">
                            <h2>Application outcome</h2>
                        </div>

                        <?php if ($application['reviewed'] !== ''): ?>
                            <p class="gd-muted">Reviewed</p>
                            <p class="gd-value"><?= e($application['reviewed']) ?></p>
                        <?php endif; ?>

                        <p class="gd-muted">Remarks</p>
                        <p class="gd-value"><?= e($application['staff_remarks'] !== '' ? $application['staff_remarks'] : 'Please contact the centre if you need further information about this decision.') ?></p>

                        <a class="gd-btn dark" href="guardian_notifications.php">View notifications</a>

                    <?php endif; ?>
                </section>

            <?php endif; ?>

        </div>
    </main>
</div>
</body>

</html>
