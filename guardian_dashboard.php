<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/functions.php';

// Turn this on once login works
// if (get_user_role() !== 'guardian') {
//     header('Location: login.php');
//     exit;
// }

date_default_timezone_set('Asia/Kuala_Lumpur');
$today = date('Y-m-d');
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

// Logged-in guardian's user_id from session.
// testing without login.php
$userId = (int) ($_SESSION['user_id'] ?? 0);

$guardianName = $_SESSION['user_name'] ?? 'Guardian';
$unreadCount = 0;
$applications = [];
$appointment = null;
$appointmentReminder = '';
$announcements = [];
$child = null;
$db_error = '';

if (isset($conn)) {
    try {
        if ($userId > 0) {
            // 1. Guardian name from users
            $userStmt = $conn->prepare("
                SELECT full_name
                FROM users
                WHERE user_id = ? AND user_type = 'guardian'
            ");
            $userStmt->execute([$userId]);
            $userRow = $userStmt->fetch(PDO::FETCH_ASSOC);
            if ($userRow && !empty($userRow['full_name'])) {
                $guardianName = $userRow['full_name'];
            }

            // 2. Unread notifications count
            $notifStmt = $conn->prepare("
                SELECT COUNT(*)
                FROM notifications
                WHERE user_id = ? AND is_read = 0
            ");
            $notifStmt->execute([$userId]);
            $unreadCount = (int) $notifStmt->fetchColumn();

            // 3. Recent applications
            $appStmt = $conn->prepare("
                SELECT
                    a.reference_no,
                    a.status,
                    a.submitted_at,
                    COALESCE(c.full_name, a.child_name, a.applicant_name) AS child_display
                FROM application a
                LEFT JOIN children c ON a.child_id = c.child_id
                WHERE a.user_id = ?
                ORDER BY a.submitted_at DESC, a.application_id DESC
                LIMIT 3
            ");
            $appStmt->execute([$userId]);
            $appRows = $appStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($appRows as $row) {
                $statusRaw = strtolower($row['status'] ?? 'pending');
                $submitted = !empty($row['submitted_at']) ? date('d M Y', strtotime($row['submitted_at'])) : '-';

                $applications[] = [
                    'ref'        => $row['reference_no'] ?? '-',
                    'child'      => $row['child_display'] ?? '-',
                    'detail'     => ($row['reference_no'] ?? '-') . ' · ' . $submitted,
                    'status_raw' => $statusRaw,
                    'status'     => ucfirst($statusRaw),
                ];
            }

            // 4. Next upcoming appointment (pending / confirmed)
            $apptStmt = $conn->prepare("
                SELECT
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

            if ($apptRow) {
                $startTime = !empty($apptRow['start_time']) ? substr($apptRow['start_time'], 0, 5) : '--:--';
                $endTime   = !empty($apptRow['end_time']) ? substr($apptRow['end_time'], 0, 5) : '--:--';

                $appointment = [
                    'reference' => $apptRow['reference_no'] ?? '-',
                    'date'      => !empty($apptRow['slot_date']) ? date('d M Y', strtotime($apptRow['slot_date'])) : '-',
                    'time'      => "$startTime – $endTime",
                    'purpose'   => $apptRow['purpose'] ?? 'Visit',
                ];

                $staffRemarks = trim($apptRow['staff_remarks'] ?? '');
                if ($staffRemarks !== '') {
                    $appointmentReminder = $staffRemarks;
                } else {
                    $pendingStmt = $conn->prepare("
                        SELECT reference_no
                        FROM application
                        WHERE user_id = ? AND status = 'pending'
                        ORDER BY submitted_at DESC, application_id DESC
                        LIMIT 1
                    ");
                    $pendingStmt->execute([$userId]);
                    $pendingRef = $pendingStmt->fetchColumn();

                    if ($pendingRef && stripos($appointment['purpose'], 'document') !== false) {
                        $appointmentReminder = 'Bring the original documents for ' . $pendingRef . '.';
                    } elseif ($pendingRef) {
                        $appointmentReminder = 'Please arrive 10 minutes early and bring any required documents for ' . $pendingRef . '.';
                    } else {
                        $appointmentReminder = 'Please arrive 10 minutes before your scheduled visit.';
                    }
                }
            }

            // 5. linked child (current resident first)
            $childStmt = $conn->prepare("
                SELECT
                    full_name,
                    dob,
                    relationship_to_guardian,
                    school_name,
                    education_level,
                    residency_status,
                    admission_date
                FROM children
                WHERE user_id = ?
                ORDER BY residency_status ASC, admission_date DESC, full_name ASC
                LIMIT 1
            ");
            $childStmt->execute([$userId]);
            $child = $childStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        // 6. Latest 3 published announcements shared across all guardians
        $annStmt = $conn->query("
            SELECT title, post_type, event_date, published_at, created_at
            FROM announcements
            WHERE status = 'published'
            ORDER BY COALESCE(published_at, created_at) DESC
            LIMIT 3
        ");
        $annRows = $annStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($annRows as $row) {
            $postType = $row['post_type'] ?? 'news';

            if ($postType === 'event') {
                $typeLabel = 'Event';
            } elseif ($postType === 'urgent_notice') {
                $typeLabel = 'Urgent notice';
            } else {
                $typeLabel = 'News';
            }

            if ($postType === 'event' && !empty($row['event_date'])) {
                $dateText = date('d M Y', strtotime($row['event_date']));
            } else {
                $pubDate  = !empty($row['published_at']) ? $row['published_at'] : ($row['created_at'] ?? '');
                $dateText = $pubDate !== '' ? 'Published ' . date('d M Y', strtotime($pubDate)) : 'Published';
            }

            $announcements[] = [
                'title'  => $row['title'] ?? 'Untitled announcement',
                'detail' => "$typeLabel · $dateText",
            ];
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// helper to calculate age
if (!function_exists('child_age_text')) {
    function child_age_text($dob)
    {
        if (empty($dob)) {
            return '';
        }
        try {
            $birthDate = new DateTime($dob);
            $today     = new DateTime('today');
            $years     = $birthDate->diff($today)->y;

            if ($years < 1) {
                return 'Under 1 year old';
            }
            return $years === 1 ? '1 year old' : $years . ' years old';
        } catch (Exception $e) {
            return '';
        }
    }
}

// helper to pick  application status color 
if (!function_exists('app_badge_colour')) {
    function app_badge_colour($statusRaw)
    {
        if ($statusRaw === 'pending') {
            return 'orange';
        }
        if ($statusRaw === 'passed') {
            return 'green';
        }
        return 'red';
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guardian Dashboard | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php guardian_sidebar('Dashboard'); ?>

    <main class="sd-main gd">

        <!-- Temporary error message while testing -->
        <?php if ($db_error !== ''): ?>
            <p style="color: red; padding: 10px 0;">
                Database error: <?= e($db_error) ?>
            </p>
        <?php endif; ?>

        <header class="gd-top">
            <div>
                <h1><?= $greeting ?>, <?= e($guardianName) ?></h1>
                <p>Keep track of your children, applications and upcoming visits.</p>
            </div>
            <div class="gd-buttons">
                <a class="gd-btn" href="guardian_notification.php">Notifications (<?= $unreadCount ?>)</a>
                <a class="gd-btn dark" href="application.php">New application</a>
            </div>
        </header>

        <div class="gd-grid">

            <section class="gd-card">
                <div class="gd-head">
                    <h2>My applications</h2>
                    <a href="guardian_my_applications.php">View all</a>
                </div>

                <div class="gd-row gd-labels">
                    <span>Child / reference</span>
                    <span class="gd-status">Status</span>
                </div>

                <?php if (!empty($applications)): ?>
                    <?php foreach ($applications as $app): ?>
                        <div class="gd-row">
                            <div>
                                <strong><?= e($app['child']) ?></strong>
                                <small><?= e($app['detail']) ?></small>
                            </div>
                            <span class="gd-status">
                                <span class="gd-badge <?= app_badge_colour($app['status_raw']) ?>"><?= e($app['status']) ?></span>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="gd-muted">No applications submitted yet.</p>
                <?php endif; ?>

                <p class="gd-muted gd-hint">🗎 &nbsp;Manage supporting documents in application details.</p>
            </section>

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
                    <p class="gd-muted">Reference <?= e($appointment['reference']) ?><br><?= e($appointmentReminder) ?></p>
                <?php else: ?>
                    <h3>No upcoming appointment</h3>
                    <p class="gd-muted">You do not have any upcoming visits scheduled right now.</p>
                <?php endif; ?>

                <div class="gd-buttons">
                    <a class="gd-btn" href="guardian_appointment.php">View details</a>
                    <a class="gd-btn" href="appointments.php">Book appointment</a>
                </div>
            </section>

            <section class="gd-card">
                <div class="gd-head">
                    <h2>Announcements</h2>
                    <a href="guardian_announcement.php">View all</a>
                </div>

                <?php if (!empty($announcements)): ?>
                    <?php foreach ($announcements as $item): ?>
                        <div class="gd-news">
                            <strong><?= e($item['title']) ?></strong>
                            <small><?= e($item['detail']) ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="gd-muted">No announcements published yet.</p>
                <?php endif; ?>
            </section>

            <section class="gd-card">
                <div class="gd-head">
                    <h2>My children</h2>
                    <a href="guardian_my_children.php">View profile</a>
                </div>

                <?php if ($child): ?>
                    <?php
                    $metaParts = array_filter([
                        $child['relationship_to_guardian'] ?? '',
                        child_age_text($child['dob'] ?? ''),
                    ]);
                    $metaText = !empty($metaParts) ? implode(' · ', $metaParts) : 'Linked child';

                    $isCurrent   = ($child['residency_status'] ?? 'current') === 'current';
                    $badgeClass  = $isCurrent ? 'gd-badge green' : 'gd-badge';
                    $statusLabel = $isCurrent ? 'Current resident' : 'Left';

                    $schoolParts = array_filter([
                        $child['school_name'] ?? '',
                        $child['education_level'] ?? '',
                    ]);
                    $schoolText = !empty($schoolParts) ? implode(' · ', $schoolParts) : 'School details not added yet';

                    $admissionText = !empty($child['admission_date'])
                        ? 'Admitted ' . date('d M Y', strtotime($child['admission_date']))
                        : 'Admission date not recorded yet';
                    ?>

                    <h3><?= e($child['full_name']) ?></h3>
                    <p class="gd-muted"><?= e($metaText) ?></p>
                    <span class="<?= $badgeClass ?>"><?= e($statusLabel) ?></span>

                    <hr>

                    <strong><?= e($schoolText) ?></strong>
                    <p class="gd-muted"><?= e($admissionText) ?></p>
                    <p class="gd-muted">Keep your child’s details up to date.</p>
                <?php else: ?>
                    <p class="gd-muted">No children linked to your account yet.</p>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>
</body>

</html>
