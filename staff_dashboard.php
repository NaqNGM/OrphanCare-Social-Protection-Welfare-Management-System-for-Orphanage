<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/functions.php';

// Log out (the sidebar button on every staff page sends it here)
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

$staffName = htmlspecialchars($_SESSION['user_name'] ?? '[staff name]');

date_default_timezone_set('Asia/Kuala_Lumpur');
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

// Sample data
$applications = [
    ['APP-0012', 'Aisyah binti Ali', 'Ali bin Hassan', '27 Nov', 'Pending'],
    ['APP-0011', 'Abu bin Abas', 'Abas bin Yakub', '26 Nov', 'Pending'],
    ['APP-0010', 'Ariff bin Ilyas', 'Ilyas bin Kamal', '25 Nov', 'In assessment'],
    ['APP-0009', 'Fazwan bin Fazri', 'Fazri bin Abdul', '24 Nov', 'Pending'],
];

$appointments = [
    ['10:00 - 11:00', 'Ali bin Hassan · Document submission'],
    ['13:00 - 14:00', 'Guest: Farid Ismail · General enquiry'],
];

$announcements = [
    ['Published [date]', 'Urgent notice', 'red', 'Published', 'green'],
    ['Published [date]', 'Event', 'blue', 'Published', 'green'],
    ['Not published yet', 'Event', 'grey', 'Draft', 'yellow'],
];

$donations = [
    ['Anonymous', 'Online · General', 100],
    ['Nurul Huda', 'Bank transfer · RM35 Sahabat Anak Yatim', 35],
    ['Amir Syafiq', 'Online · RM35 Sahabat Anak Yatim', 35],
];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?php echo time(); ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php staff_sidebar('Dashboard'); ?>

    <main class="sd-main">

        <header class="sd-top">
            <div>
                <h1><?= $greeting ?>, <?= $staffName ?></h1>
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
                            <tr><th>Reference</th><th>Child</th><th>Guardian</th><th>Submitted</th><th>Status</th></tr>
                        </thead>
                        <tbody id="applications">
                            <?php foreach ($applications as [$ref, $child, $guardian, $date, $status]): ?>
                                <tr>
                                    <td><?= $ref ?></td>
                                    <td><?= $child ?></td>
                                    <td><?= $guardian ?></td>
                                    <td><?= $date ?></td>
                                    <td><span class="sd-badge <?= $status === 'Pending' ? 'sd-orange' : 'sd-green' ?>"><?= $status ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="sd-card">
                <div class="sd-card-head">
                    <h2>Today’s appointment</h2>
                    <a href="#">View all</a>
                </div>
                <?php foreach ($appointments as [$time, $detail]): ?>
                    <div class="sd-row">
                        <div>
                            <p><?= $time ?></p>
                            <small><?= $detail ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="sd-card">
                <div class="sd-card-head">
                    <h2>Announcements</h2>
                    <a href="#">View all</a>
                </div>
                <?php foreach ($announcements as [$when, $type, $typeColor, $state, $stateColor]): ?>
                    <div class="sd-row">
                        <div>
                            <p>Announcement title</p>
                            <small><?= $when ?> · Posted by [staff name]</small>
                        </div>
                        <div class="sd-badges">
                            <span class="sd-badge sd-<?= $typeColor ?>"><?= $type ?></span>
                            <span class="sd-badge sd-<?= $stateColor ?>"><?= $state ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="sd-card">
                <div class="sd-card-head">
                    <h2>Recent donations</h2>
                    <a href="#">View all</a>
                </div>
                <?php foreach ($donations as [$donor, $detail, $amount]): ?>
                    <div class="sd-row sd-row-center">
                        <div>
                            <p><?= $donor ?></p>
                            <small><?= $detail ?></small>
                        </div>
                        <span>RM <?= $amount ?></span>
                    </div>
                <?php endforeach; ?>
            </section>

        </div>
    </main>
</div>

<script>
document.getElementById('search').addEventListener('input', function () {
    const term = this.value.trim().toLowerCase();
    document.querySelectorAll('#applications tr').forEach(row => {
        row.hidden = !row.textContent.toLowerCase().includes(term);
    });
});
</script>
</body>

</html>
