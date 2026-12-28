<?php

require_once __DIR__ . '/../components/auth.php';
require_once __DIR__ . '/../components/connect.php';
require_once __DIR__ . '/../components/functions.php';

// Log out 
if (isset($_POST['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// if (get_user_role() !== 'staff') {
//     header('Location: login.php');
//     exit;
// }

date_default_timezone_set('Asia/Kuala_Lumpur');
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$today = date('Y-m-d');

$staffName = $_SESSION['user_name'] ?? '[staff name]';

// Empty arrays first so the page still loads if there is an error
$applications = [];
$appointments = [];
$announcements = [];
$donations = [];
$db_error = '';

if (isset($conn)) {
    try {
        // Get staff name 
        if (empty($_SESSION['user_name']) && !empty($_SESSION['user_id'])) {
            $stmt = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
            $stmt->execute([(int) $_SESSION['user_id']]);
            $foundName = $stmt->fetchColumn();
            if ($foundName) {
                $staffName = $foundName;
            }
        }

        // 1. Applications waiting for review (latest 5 pending)
        $appSql = "SELECT
                       a.reference_no,
                       a.submitted_at,
                       a.status,
                       COALESCE(c.full_name, a.child_name, '-') AS child_display,
                       COALESCE(u.full_name, a.applicant_name, '-') AS guardian_display
                   FROM application a
                   LEFT JOIN children c ON a.child_id = c.child_id
                   LEFT JOIN users u ON a.user_id = u.user_id
                   WHERE a.status = 'pending'
                   ORDER BY a.submitted_at DESC
                   LIMIT 5";
        $applications = $conn->query($appSql)->fetchAll(PDO::FETCH_ASSOC);

        // 2. Today's appointments
        $apptSql = "SELECT
                        ap.purpose,
                        ap.status,
                        ap.guest_name,
                        u.full_name AS guardian_name,
                        s.start_time,
                        s.end_time
                    FROM appointment ap
                    JOIN appointment_slots s ON ap.slot_id = s.slot_id
                    LEFT JOIN users u ON ap.user_id = u.user_id
                    WHERE s.slot_date = ?
                      AND ap.status != 'cancelled'
                    ORDER BY s.start_time ASC
                    LIMIT 5";
        $stmt = $conn->prepare($apptSql);
        $stmt->execute([$today]);
        $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Latest 3 announcements
        $annSql = "SELECT
                       an.title,
                       an.post_type,
                       an.published_at,
                       an.status,
                       an.created_at,
                       u.full_name AS staff_name
                   FROM announcements an
                   LEFT JOIN users u ON an.posted_by = u.user_id
                   ORDER BY COALESCE(an.published_at, an.created_at) DESC
                   LIMIT 3";
        $announcements = $conn->query($annSql)->fetchAll(PDO::FETCH_ASSOC);

        // 4. Recent successful donations (latest 3; remove WHERE if also want pending donations)
        $donSql = "SELECT
                       d.amount,
                       d.donation_type,
                       d.payment_method,
                       dn.donor_name,
                       c.campaign_title
                   FROM donations d
                   LEFT JOIN donors dn ON d.donor_id = dn.donor_id
                   LEFT JOIN campaigns c ON d.campaign_id = c.campaign_id
                   WHERE d.payment_status = 'success'
                   ORDER BY d.donation_date DESC
                   LIMIT 3";
        $donations = $conn->query($donSql)->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Staff Dashboard | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/user_style.css?v=<?php echo time(); ?>">
</head>

<body class="sd-body">
    <div class="sd">

        <?php staff_sidebar('Dashboard'); ?>

        <main class="sd-main">

            <!-- Temporary error message while testing (remove after it works) -->
            <?php if ($db_error !== ''): ?>
                <p style="color: red; padding: 10px 0;">
                    Database error: <?= htmlspecialchars($db_error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <header class="sd-top">
                <div>
                    <h1><?= $greeting ?>, <?= htmlspecialchars($staffName, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p>Here is what needs your attention today.</p>
                </div>
                <label class="sd-search">
                    <input type="search" id="search" placeholder="Search by reference no. or name" aria-label="Search applications">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="M16 16l5 5"></path>
                    </svg>
                </label>
            </header>

            <div class="sd-grid">

                <section class="sd-card">
                    <div class="sd-card-head">
                        <h2>Applications waiting for review</h2>
                        <a href="#">View all</a>
                    </div>
                    <div class="sd-table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Child</th>
                                    <th>Guardian</th>
                                    <th>Submitted</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="applications">
                                <?php if (!empty($applications)): ?>
                                    <?php foreach ($applications as $row): ?>
                                        <?php
                                        $statusRaw = $row['status'] ?? 'pending';
                                        $statusLabel = ucfirst($statusRaw);
                                        $badgeClass = $statusRaw === 'pending' ? 'sd-orange' : ($statusRaw === 'passed' ? 'sd-green' : 'sd-red');
                                        $submitted = !empty($row['submitted_at']) ? date('j M', strtotime($row['submitted_at'])) : '-';
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['reference_no'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($row['child_display'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($row['guardian_display'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($submitted, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="sd-badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5">No pending applications right now.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="sd-card">
                    <div class="sd-card-head">
                        <h2>Today’s appointment</h2>
                        <a href="#">View all</a>
                    </div>
                    <?php if (!empty($appointments)): ?>
                        <?php foreach ($appointments as $row): ?>
                            <?php
                            $timeRange = substr($row['start_time'] ?? '', 0, 5) . ' - ' . substr($row['end_time'] ?? '', 0, 5);
                            if (!empty($row['guardian_name'])) {
                                $who = $row['guardian_name'];
                            } elseif (!empty($row['guest_name'])) {
                                $who = 'Guest: ' . $row['guest_name'];
                            } else {
                                $who = 'Visitor';
                            }
                            $detail = $who . ' · ' . ($row['purpose'] ?? '');
                            ?>
                            <div class="sd-row">
                                <div>
                                    <p><?= htmlspecialchars($timeRange, ENT_QUOTES, 'UTF-8') ?></p>
                                    <small><?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="sd-row">
                            <div>
                                <p>No appointments today</p>
                                <small>Bookings for <?= htmlspecialchars(date('j M Y', strtotime($today)), ENT_QUOTES, 'UTF-8') ?> will appear here.</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="sd-card">
                    <div class="sd-card-head">
                        <h2>Announcements</h2>
                        <a href="#">View all</a>
                    </div>
                    <?php if (!empty($announcements)): ?>
                        <?php foreach ($announcements as $row): ?>
                            <?php
                            $statusRaw = $row['status'] ?? 'draft';
                            $isPublished = ($statusRaw === 'published');

                            if ($isPublished) {
                                $dateSource = !empty($row['published_at']) ? $row['published_at'] : ($row['created_at'] ?? '');
                                $when = $dateSource !== '' ? 'Published ' . date('j M', strtotime($dateSource)) : 'Published';
                                $stateLabel = 'Published';
                                $stateColor = 'green';
                            } else {
                                $when = 'Not published yet';
                                $stateLabel = 'Draft';
                                $stateColor = 'yellow';
                            }

                            $postType = $row['post_type'] ?? 'news';
                            if ($postType === 'urgent_notice') {
                                $typeLabel = 'Urgent notice';
                                $typeColor = $isPublished ? 'red' : 'grey';
                            } elseif ($postType === 'event') {
                                $typeLabel = 'Event';
                                $typeColor = $isPublished ? 'blue' : 'grey';
                            } else {
                                $typeLabel = 'News';
                                $typeColor = $isPublished ? 'blue' : 'grey';
                            }

                            $postedBy = $row['staff_name'] ?? 'Staff';
                            ?>
                            <div class="sd-row">
                                <div>
                                    <p><?= htmlspecialchars($row['title'] ?? 'Untitled announcement', ENT_QUOTES, 'UTF-8') ?></p>
                                    <small><?= htmlspecialchars("$when · Posted by $postedBy", ENT_QUOTES, 'UTF-8') ?></small>
                                </div>
                                <div class="sd-badges">
                                    <span class="sd-badge sd-<?= $typeColor ?>"><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="sd-badge sd-<?= $stateColor ?>"><?= htmlspecialchars($stateLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="sd-row">
                            <div>
                                <p>No announcements yet</p>
                                <small>New posts and drafts will appear here.</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="sd-card">
                    <div class="sd-card-head">
                        <h2>Recent donations</h2>
                        <a href="#">View all</a>
                    </div>
                    <?php if (!empty($donations)): ?>
                        <?php foreach ($donations as $row): ?>
                            <?php
                            $donor = !empty($row['donor_name']) ? $row['donor_name'] : 'Anonymous';
                            $method = !empty($row['payment_method']) ? $row['payment_method'] : 'Donation';
                            $target = !empty($row['campaign_title']) ? $row['campaign_title'] : (!empty($row['donation_type']) ? $row['donation_type'] : 'General');
                            $detail = $method . ' · ' . $target;
                            $amount = number_format((float) ($row['amount'] ?? 0), 2);
                            ?>
                            <div class="sd-row sd-row-center">
                                <div>
                                    <p><?= htmlspecialchars($donor, ENT_QUOTES, 'UTF-8') ?></p>
                                    <small><?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?></small>
                                </div>
                                <span>RM <?= $amount ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="sd-row sd-row-center">
                            <div>
                                <p>No donations recorded yet</p>
                                <small>Completed donations will appear here.</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>

            </div>
        </main>
    </div>

    <script>
        document.getElementById('search').addEventListener('input', function() {
            const term = this.value.trim().toLowerCase();
            document.querySelectorAll('#applications tr').forEach(row => {
                row.hidden = !row.textContent.toLowerCase().includes(term);
            });
        });
    </script>
</body>

</html>