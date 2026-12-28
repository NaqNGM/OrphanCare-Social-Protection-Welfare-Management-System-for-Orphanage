<?php

require_once __DIR__ . '/../components/auth.php';
require_once __DIR__ . '/../components/connect.php';
require_once __DIR__ . '/../components/functions.php';

// if (get_user_role() !== 'staff') {
//     header('Location: login.php');
//     exit;
// }

date_default_timezone_set('Asia/Kuala_Lumpur');

$all = [];
$applicants = [];
$staffList = [];
$db_error = '';

if (isset($conn)) {
    try {
        // 1. Load all interviews joined with application, and staff name
        $sql = "SELECT
                    i.interview_id,
                    i.application_id,
                    i.handled_by,
                    i.interview_date,
                    i.status,
                    i.result,
                    a.reference_no,
                    a.user_id AS applicant_user_id,
                    a.applicant_name,
                    a.applicant_email,
                    COALESCE(c.full_name, a.child_name, a.applicant_name) AS display_name,
                    u.full_name AS staff_name
                FROM interviews i
                JOIN application a ON i.application_id = a.application_id
                LEFT JOIN children c ON a.child_id = c.child_id
                JOIN staff st ON i.handled_by = st.user_id
                JOIN users u ON st.user_id = u.user_id
                ORDER BY i.interview_date ASC";

        foreach ($conn->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $ts = strtotime($r['interview_date']);

            // Match lowercase DB enum values to page labels
            $resultLabel = '';
            if ($r['result'] === 'passed') {
                $resultLabel = 'Passed';
            } elseif ($r['result'] === 'failed') {
                $resultLabel = 'Not passed';
            }

            $all[$r['reference_no']] = [
                'interview_id'      => (int) $r['interview_id'],
                'application_id'    => (int) $r['application_id'],
                'applicant_user_id' => $r['applicant_user_id'],
                'applicant_name'    => $r['applicant_name'] ?? '',
                'applicant_email'   => $r['applicant_email'] ?? '',
                'name'              => $r['display_name'] ?? 'Unknown applicant',
                'date'              => $ts ? date('Y-m-d', $ts) : '',
                'start'             => $ts ? date('H:i', $ts) : '--:--',
                'end'               => $ts ? date('H:i', $ts + 45 * 60) : '--:--',
                'staff'             => $r['staff_name'] ?? 'Unassigned',
                'status'            => ucfirst($r['status'] ?? 'scheduled'),
                'result'            => $resultLabel,
            ];
        }

        // 2. Load applications that do not have an interview scheduled yet
        $appSql = "SELECT
                       a.application_id,
                       a.reference_no,
                       a.user_id,
                       COALESCE(c.full_name, a.child_name, a.applicant_name) AS display_name
                   FROM application a
                   LEFT JOIN children c ON a.child_id = c.child_id
                   LEFT JOIN interviews i ON a.application_id = i.application_id
                   WHERE i.interview_id IS NULL
                     AND a.status = 'passed'
                   ORDER BY a.application_id DESC";

        foreach ($conn->query($appSql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $applicants[$r['reference_no']] = [
                'application_id' => (int) $r['application_id'],
                'user_id'        => $r['user_id'],
                'name'           => $r['display_name'] ?? 'Unknown applicant',
            ];
        }

        // 3. Load staff members
        $staffSql = "SELECT st.user_id, u.full_name
                     FROM staff st
                     JOIN users u ON st.user_id = u.user_id
                     ORDER BY u.full_name ASC";

        foreach ($conn->query($staffSql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $staffList[(int) $r['user_id']] = $r['full_name'];
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// ===== Form actions =====

$action = $_POST['action'] ?? '';
$ref    = $_POST['ref'] ?? $_GET['ref'] ?? '';
$view   = $_GET['view'] ?? 'schedule';

// Confirm and save a new interview into the database
if ($action === 'confirm' && isset($conn, $_SESSION['draft'])) {
    $d = $_SESSION['draft'];
    $draftRef = $d['ref'] ?? '';
    $draftStaffId = (int) ($d['staff_id'] ?? 0);

    if (isset($applicants[$draftRef], $staffList[$draftStaffId])) {
        try {
            $app = $applicants[$draftRef];
            $dtTs = strtotime(($d['date'] ?? '') . ' ' . ($d['time'] ?? ''));
            $interviewDateTime = date('Y-m-d H:i:s', $dtTs ?: time());

            $stmt = $conn->prepare("
                INSERT INTO interviews (application_id, handled_by, interview_date, status)
                VALUES (?, ?, ?, 'scheduled')
            ");
            $stmt->execute([$app['application_id'], $draftStaffId, $interviewDateTime]);

            // Send notification if the application is linked to a registered user account
            if (!empty($app['user_id'])) {
                $prettyDate = date('j F Y', $dtTs ?: time());
                $prettyTime = date('g:i A', $dtTs ?: time());
                $msg = "Your interview for {$draftRef} is scheduled on {$prettyDate} at {$prettyTime} with {$staffList[$draftStaffId]}.";
                $stmt = $conn->prepare("
                    INSERT INTO notifications (user_id, message, is_read, type)
                    VALUES (?, ?, 0, 'interview_invitation')
                ");
                $stmt->execute([(int) $app['user_id'], $msg]);
            }

            unset($_SESSION['draft']);
            header('Location: staff_interview.php?view=scheduled&ref=' . urlencode($draftRef));
            exit;
        } catch (PDOException $e) {
            $db_error = $e->getMessage();
        }
    }
}

// Save interview outcome
$outcomeMap = [
    'Passed'     => 'passed',
    'Not passed' => 'failed',
    'Pending'    => null,
];

if ($action === 'save' && isset($conn, $all[$ref]) && array_key_exists($_POST['outcome'] ?? '', $outcomeMap)) {
    try {
        $dbResult = $outcomeMap[$_POST['outcome']];
        $stmt = $conn->prepare("
            UPDATE interviews
            SET result = ?, status = 'completed'
            WHERE interview_id = ?
        ");
        $stmt->execute([$dbResult, $all[$ref]['interview_id']]);

        header('Location: staff_interview.php?view=saved&ref=' . urlencode($ref));
        exit;
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// Save draft before showing the review screen
if ($action === 'review') {
    $staffId = (int) ($_POST['staff'] ?? 0);
    if (isset($applicants[$ref], $staffList[$staffId])) {
        $_SESSION['draft'] = [
            'ref'      => $ref,
            'date'     => $_POST['date'] ?: date('Y-m-d'),
            'time'     => $_POST['time'] ?: '10:00',
            'staff_id' => $staffId,
            'staff'    => $staffList[$staffId],
        ];
        $view = 'review';
    }
}

$one = $all[$ref] ?? null;
if (!$one && in_array($view, ['details', 'record', 'saved', 'scheduled', 'confirmation'], true)) {
    $view = 'schedule';
}
if ($view === 'review' && (!isset($_SESSION['draft']) || !isset($applicants[$_SESSION['draft']['ref']]))) {
    $view = 'schedule';
}

// ===== Schedule page data =====

$selected = (isset($_GET['date']) && strtotime($_GET['date']))
    ? date('Y-m-d', strtotime($_GET['date']))
    : date('Y-m-d');

// Calculate Monday of the selected week (ISO week: 1 = Mon ... 7 = Sun)
$selectedDow = (int) date('N', strtotime($selected));
$monday = strtotime('-' . ($selectedDow - 1) . ' day', strtotime($selected));
$sunday = strtotime('+6 day', $monday);
$weekStart = date('Y-m-d', $monday);
$weekEnd   = date('Y-m-d', $sunday);

$counts = [0, 0, 0, 0, 0, 0, 0];
$weekInterviews = [];

foreach ($all as $key => $i) {
    if (!$i['date']) {
        continue;
    }
    $n = (int) round((strtotime($i['date']) - $monday) / 86400);
    if ($n >= 0 && $n < 7) {
        $counts[$n]++;
        $weekInterviews[$key] = $i;
    }
}

$list = array_filter($all, fn($i) => $i['date'] === $selected);
uasort($list, fn($a, $b) => strcmp($a['start'], $b['start']));

// Current real calendar week
$todayDow = (int) date('N');
$thisMonday = strtotime('-' . ($todayDow - 1) . ' day', strtotime(date('Y-m-d')));
$thisSunday = strtotime('+6 day', $thisMonday);
$thisWeekStart = date('Y-m-d', $thisMonday);
$thisWeekEnd   = date('Y-m-d', $thisSunday);

$weekTotal = array_sum($counts);
$weekLabel = date('j F', $monday) . ' – ' . date('j F Y', $sunday);

// ===== Page headings =====

$titles = [
    'schedule'     => ['Interviews', 'Plan conversations. Track outcomes. Support every application.'],
    'confirmation' => ['Interview confirmation', 'Your booking details and invitation status, in one place.'],
    'weekly'       => ['Weekly interview overview', $weekLabel . ' · ' . $weekTotal . ' interview' . ($weekTotal === 1 ? '' : 's')],
    'details'      => ['Interview details', ($one['name'] ?? '') . ' · ' . $ref],
    'record'       => ['Record interview result', ($one['name'] ?? '') . ' · ' . $ref],
    'saved'        => ['Interview result saved', 'The completed interview record has been updated.'],
    'review'       => ['Review interview invitation', 'Confirm the details before scheduling the interview.'],
    'scheduled'    => ['Interview scheduled', 'The interview has been added to the schedule.'],
];
if (!isset($titles[$view])) {
    $view = 'schedule';
}
[$title, $subtitle] = $titles[$view];
$top = in_array($view, ['schedule', 'confirmation'], true);

function field($label, $value)
{
    echo '<div class="iv-field"><small>' . e($label) . '</small><p>' . e($value) . '</p></div>';
}

function long_date($date)
{
    return $date ? date('j F Y', strtotime($date)) : '-';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
    <div class="sd">

        <?php staff_sidebar('Interviews'); ?>

        <main class="sd-main iv">

            <!-- Temporary error message while testing -->
            <?php if ($db_error !== ''): ?>
                <p style="color: red; padding: 10px 0;">
                    Database error: <?= e($db_error) ?>
                </p>
            <?php endif; ?>

            <?php if (!$top): ?>
                <a class="iv-btn" href="staff_interview.php<?= ($view === 'scheduled' && !empty($one['date'])) ? '?date=' . e($one['date']) : '' ?>">Back to interviews</a>
            <?php endif; ?>

            <header class="iv-top">
                <div>
                    <small class="iv-crumb">STAFF PORTAL &nbsp;/&nbsp; ADMISSIONS</small>
                    <h1><?= e($title) ?></h1>
                    <p><?= e($subtitle) ?></p>
                </div>
                <?php if ($top): ?>
                    <div class="iv-tools">
                        <span class="iv-date">🗓 <?= long_date($view === 'confirmation' ? ($one['date'] ?? $selected) : $selected) ?></span>
                        <a class="iv-mail" href="staff_notification.php" aria-label="Notifications">✉</a>
                    </div>
                <?php endif; ?>
            </header>

            <?php if ($view === 'schedule'): ?>

                <div class="iv-cols">
                    <section class="iv-card">
                        <h2>Interview schedule</h2>
                        <p class="iv-muted"><?= date('l, j F', strtotime($selected)) ?></p>

                        <div class="iv-days">
                            <?php foreach ($counts as $n => $count): $day = strtotime("+$n day", $monday); ?>
                                <a href="?date=<?= date('Y-m-d', $day) ?>" class="<?= date('Y-m-d', $day) === $selected ? 'active' : '' ?>">
                                    <small><?= strtoupper(date('D', $day)) ?></small>
                                    <b><?= date('j', $day) ?></b>
                                    <small><?= $count ?> interview<?= $count === 1 ? '' : 's' ?></small>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="iv-line">
                            <h3>Today’s interviews <span class="iv-badge"><?= count($list) ?></span></h3>
                            <input type="search" id="search" placeholder="Search applicant or reference" aria-label="Search">
                        </div>

                        <div class="iv-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th>TIME</th>
                                        <th>APPLICANT</th>
                                        <th>INTERVIEWER</th>
                                        <th>STATUS / OUTCOME</th>
                                    </tr>
                                </thead>
                                <tbody id="rows">
                                    <?php if (!empty($list)): ?>
                                        <?php foreach ($list as $key => $i): ?>
                                            <tr>
                                                <td><b><?= e($i['start']) ?></b><small>to <?= e($i['end']) ?></small></td>
                                                <td>
                                                    <a href="?view=details&ref=<?= e($key) ?>"><b><?= e($i['name']) ?></b></a>
                                                    <small><?= e($key) ?></small>
                                                </td>
                                                <td><?= e($i['staff']) ?></td>
                                                <td>
                                                    <span class="iv-badge <?= $i['status'] === 'Completed' ? 'green' : '' ?>"><?= e($i['status']) ?></span>
                                                    <?php if ($i['status'] === 'Scheduled'): ?>
                                                        <small><a href="?view=record&ref=<?= e($key) ?>">Record result</a></small>
                                                    <?php elseif ($i['result']): ?>
                                                        <small><?= e($i['result']) ?></small>
                                                    <?php else: ?>
                                                        <small><a href="?view=record&ref=<?= e($key) ?>">Record result</a></small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="iv-muted">No interviews scheduled for <?= e(date('j F Y', strtotime($selected))) ?>.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="iv-line iv-muted">
                            <span>Showing <?= count($list) ?> interview<?= count($list) === 1 ? '' : 's' ?> for <?= date('j M', strtotime($selected)) ?></span>
                            <a href="?view=weekly&date=<?= e($selected) ?>">View full week &nbsp;→</a>
                        </div>
                    </section>

                    <form class="iv-card iv-form" method="post" action="staff_interview.php">
                        <div class="iv-form-head">
                            <h2>Schedule an interview</h2>
                            <p>Choose an applicant and reserve a time.</p>
                        </div>
                        <div class="iv-form-body">
                            <label>Application
                                <select name="ref" required>
                                    <?php if (!empty($applicants)): ?>
                                        <?php foreach ($applicants as $key => $app): ?>
                                            <option value="<?= e($key) ?>"><?= e("$key · {$app['name']}") ?></option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">No applications waiting for interview</option>
                                    <?php endif; ?>
                                </select>
                            </label>
                            <div class="iv-two">
                                <label>Interview date <input type="date" name="date" value="<?= e($selected) ?>" required></label>
                                <label>Time <input type="time" name="time" value="10:00" required></label>
                            </div>
                            <label>Assigned interviewer
                                <select name="staff" required>
                                    <?php if (!empty($staffList)): ?>
                                        <?php foreach ($staffList as $id => $name): ?>
                                            <option value="<?= (int) $id ?>"><?= e($name) ?></option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">No staff found</option>
                                    <?php endif; ?>
                                </select>
                            </label>
                            <div class="iv-note">
                                <strong>✉ &nbsp;Keep the guardian informed</strong>
                                <p>An invitation with the interview details will be sent when you schedule (if the applicant has a registered account).</p>
                            </div>
                            <button class="iv-btn dark" name="action" value="review" <?= (empty($applicants) || empty($staffList)) ? 'disabled' : '' ?>>＋ &nbsp;Schedule &amp; send invitation</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($view === 'confirmation'): ?>

                <div class="iv-success">
                    <i>✓</i>
                    <div>
                        <h2>Interview scheduled.</h2>
                        <p>The interview for <?= e($one['name']) ?> is booked<?= !empty($one['applicant_user_id']) ? ', and the guardian has been notified.' : '.' ?></p>
                    </div>
                </div>

                <div class="iv-cols">
                    <section class="iv-card">
                        <div class="iv-line">
                            <h2>Interview details</h2><span class="iv-badge"><?= e($one['status']) ?></span>
                        </div>
                        <hr>
                        <small class="iv-crumb">APPLICANT</small>
                        <h2 class="iv-big"><?= e($one['name']) ?></h2>
                        <p class="iv-muted">Application reference · <?= e($ref) ?></p>
                        <div class="iv-two">
                            <div class="iv-box"><?php field('Interview date', date('l, j F Y', strtotime($one['date']))); ?></div>
                            <div class="iv-box"><?php field('Start time', $one['start']); ?></div>
                        </div>
                        <?php field('Assigned interviewer', $one['staff']); ?>
                        <p class="iv-muted">The booking is now included in the interview schedule.</p>
                    </section>

                    <section class="iv-card">
                        <h2>Guardian invitation</h2>
                        <p><span class="iv-badge green">✓ &nbsp;<?= !empty($one['applicant_user_id']) ? 'Invitation sent' : 'No account linked' ?></span></p>
                        <?php field('Recipient', trim($one['applicant_name'] . ($one['applicant_email'] ? ' · ' . $one['applicant_email'] : '')) ?: "Guardian linked to $ref"); ?>
                        <div class="iv-box">
                            <p><strong>✉ &nbsp;Interview invitation</strong></p>
                            <p><?= e($one['name']) ?></p>
                            <p class="iv-muted">
                                <?= date('l, j F Y', strtotime($one['date'])) ?> at <?= e($one['start']) ?><br>
                                Interviewer: <?= e($one['staff']) ?>
                            </p>
                        </div>
                        <p class="iv-muted">
                            <?= !empty($one['applicant_user_id'])
                                ? 'The interview details have been saved in the notifications table.'
                                : 'This application has no linked user account, so no portal notification was created.' ?>
                        </p>
                        <a href="staff_notification.php">View notification &nbsp;→</a>
                    </section>
                </div>

                <div class="iv-actions">
                    <a class="iv-btn" href="staff_interview.php">＋ &nbsp;Schedule another</a>
                    <a class="iv-btn dark" href="?date=<?= e($one['date']) ?>">→ &nbsp;Back to interviews</a>
                </div>

            <?php elseif ($view === 'weekly'): ?>

                <div class="iv-cols week">
                    <section class="iv-card">
                        <h2>This week at a glance</h2>
                        <?php foreach ($counts as $n => $count): $day = strtotime("+$n day", $monday); ?>
                            <?php field(date('l, j F', $day), $count . ($count === 1 ? ' interview' : ' interviews')); ?>
                        <?php endforeach; ?>
                    </section>

                    <section class="iv-card">
                        <h2><?= e(date('j F', $monday) . ' – ' . date('j F', $sunday)) ?></h2>
                        <p>Select an interview to view its details.</p>
                        <?php if (!empty($weekInterviews)): ?>
                            <?php foreach ($weekInterviews as $key => $i): ?>
                                <?php $label = $i['status'] === 'Scheduled' ? 'Invitation sent' : ($i['result'] ?: 'Record result'); ?>
                                <a class="iv-item" href="?view=<?= $label === 'Record result' ? 'record' : 'details' ?>&ref=<?= e($key) ?>">
                                    <b><?= e($i['start'] . ' – ' . $i['end']) ?></b>
                                    <span><strong><?= e($i['name']) ?></strong><small><?= e(date('j M', strtotime($i['date'])) . ' · ' . $key . ' · ' . $i['staff']) ?></small></span>
                                    <b><?= e($label) ?></b>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="iv-muted">No interviews scheduled during this week.</p>
                        <?php endif; ?>
                    </section>
                </div>

            <?php else: ?>

                <div class="iv-cols side">
                    <section class="iv-card">
                        <?php if ($view === 'review'): $d = $_SESSION['draft']; ?>

                            <h2><?= e($applicants[$d['ref']]['name']) ?></h2>
                            <?php field('Application reference', $d['ref']); ?>
                            <?php field('Interview date', long_date($d['date'])); ?>
                            <?php field('Time', $d['time']); ?>
                            <?php field('Assigned interviewer', $d['staff']); ?>
                            <form method="post" action="staff_interview.php">
                                <button class="iv-btn dark" name="action" value="confirm">Confirm &amp; send invitation</button>
                                <a class="iv-btn" href="staff_interview.php">Cancel</a>
                            </form>

                        <?php elseif ($view === 'scheduled'): ?>

                            <h2><?= !empty($one['applicant_user_id']) ? 'Invitation sent' : 'Interview scheduled' ?></h2>
                            <?php field('Applicant', $one['name'] . ' · ' . $ref); ?>
                            <?php field('Date and time', long_date($one['date']) . ' · ' . $one['start']); ?>
                            <?php field('Interviewer', $one['staff']); ?>
                            <p class="iv-muted">
                                <?= !empty($one['applicant_user_id'])
                                    ? 'The guardian invitation has been saved in notifications.'
                                    : 'No linked guardian account was found, so only the interview row was saved.' ?>
                            </p>
                            <div class="iv-stack">
                                <a class="iv-btn dark" href="?date=<?= e($one['date']) ?>">Return to interviews</a>
                                <a class="iv-btn" href="?view=confirmation&ref=<?= e($ref) ?>">View confirmation</a>
                            </div>

                        <?php elseif ($view === 'saved'): ?>

                            <h2><?= e($one['name']) ?></h2>
                            <?php field('Application reference', $ref); ?>
                            <?php field('Recorded outcome', $one['result'] ?: 'Pending'); ?>
                            <?php field('Assigned interviewer', $one['staff']); ?>
                            <div class="iv-stack">
                                <a class="iv-btn dark" href="staff_interview.php?date=<?= e($one['date']) ?>">Return to interviews</a>
                                <a class="iv-btn" href="?view=record&ref=<?= e($ref) ?>">Edit result</a>
                            </div>

                        <?php else: ?>

                            <h2><?= e($one['name']) ?></h2>
                            <?php field('Application reference', $ref); ?>
                            <div class="iv-two">
                                <?php field('Interview date', long_date($one['date'])); ?>
                                <?php field('Time', $one['start'] . ' – ' . $one['end']); ?>
                            </div>
                            <?php field('Assigned interviewer', $one['staff']); ?>
                            <?php field('Interview status', $one['status']); ?>

                            <?php if ($view === 'details'): ?>
                                <?php field('Outcome', $one['status'] === 'Scheduled' ? 'Invitation sent' : ($one['result'] ?: 'Pending')); ?>
                                <div class="iv-stack">
                                    <a class="iv-btn dark" href="?view=record&ref=<?= e($ref) ?>">Record / edit result</a>
                                    <a class="iv-btn" href="?view=confirmation&ref=<?= e($ref) ?>">View confirmation</a>
                                </div>
                            <?php else: ?>
                                <form method="post" action="staff_interview.php">
                                    <input type="hidden" name="ref" value="<?= e($ref) ?>">
                                    <h3>Select an outcome</h3>
                                    <div class="iv-choices">
                                        <?php foreach (['Passed', 'Not passed', 'Pending'] as $option): ?>
                                            <label>
                                                <input type="radio" name="outcome" value="<?= $option ?>" <?= $option === ($one['result'] ?: 'Passed') ? 'checked' : '' ?>>
                                                <span><?= $option ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="iv-field"><small>Selected outcome</small>
                                        <p id="chosen"><?= e($one['result'] ?: 'Passed') ?></p>
                                    </div>
                                    <button class="iv-btn dark" name="action" value="save">Save interview result</button>
                                </form>
                            <?php endif; ?>

                        <?php endif; ?>
                    </section>

                    <?php
                    $notes = [
                        'record'    => ['Record the decision', 'Choose an outcome, then save it to update the interview record.'],
                        'review'    => ['Keep the guardian informed', 'An invitation with the interview details will be sent when you confirm.'],
                        'scheduled' => ['Outside the current week', 'This interview is on ' . date('j F', strtotime($one['date'] ?? 'now')) . '. The current week covers ' . date('j F', $thisMonday) . ' – ' . date('j F', $thisSunday) . '.'],
                    ];
                    if ($view === 'scheduled' && ($one['date'] ?? '') >= $thisWeekStart && ($one['date'] ?? '') <= $thisWeekEnd) {
                        unset($notes['scheduled']);
                    }
                    ?>
                    <?php if (isset($notes[$view])): ?>
                        <aside class="iv-card">
                            <h2><?= e($notes[$view][0]) ?></h2>
                            <p class="iv-muted"><?= e($notes[$view][1]) ?></p>
                            <?php if ($view === 'record'): ?>
                                <a class="iv-btn" href="?view=weekly&date=<?= e($one['date'] ?? $selected) ?>">View weekly overview</a>
                            <?php endif; ?>
                        </aside>
                    <?php endif; ?>
                </div>

            <?php endif; ?>

        </main>
    </div>

    <script>
        // Search the table
        document.getElementById('search')?.addEventListener('input', e => {
            const term = e.target.value.trim().toLowerCase();
            document.querySelectorAll('#rows tr').forEach(tr => tr.hidden = !tr.textContent.toLowerCase().includes(term));
        });

        // Show the chosen outcome
        document.querySelectorAll('[name="outcome"]').forEach(radio => {
            radio.addEventListener('change', () => document.getElementById('chosen').textContent = radio.value);
        });
    </script>
</body>

</html>