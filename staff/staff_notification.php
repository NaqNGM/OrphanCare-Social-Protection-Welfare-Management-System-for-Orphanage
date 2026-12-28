<?php

require_once __DIR__ . '/../components/auth.php';
require_once __DIR__ . '/../components/connect.php';
require_once __DIR__ . '/../components/functions.php';

// if (get_user_role() !== 'staff') {
//     header('Location: login.php');
//     exit;
// }

// Empty list and counters first so the page still loads cleanly if there is an error
$rows = [];
$notifications = [];
$read_count = 0;
$unread_count = 0;
$db_error = '';

if (isset($conn)) {
    try {
        // Get notifications joined with the guardian's name and email from users.
        // Add "WHERE u.role = 'guardian'" before ORDER BY if only want guardian accounts.
        $sql = "SELECT
                    n.notification_id,
                    n.user_id,
                    n.message,
                    n.is_read,
                    n.created_at,
                    u.full_name,
                    u.email
                FROM notifications n
                LEFT JOIN users u ON n.user_id = u.user_id
                ORDER BY n.created_at DESC";

        $stmt = $conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// Format each database 
$today = date('Y-m-d');

foreach ($rows as $row) {
    $notif_id = (int) ($row['notification_id'] ?? 0);
    $name     = $row['full_name'] ?? 'Unknown user';
    $email    = $row['email'] ?? '-';
    $message  = $row['message'] ?? '';
    $is_read  = ((int) ($row['is_read'] ?? 0)) === 1;

    if ($is_read) {
        $status = 'Read';
        $read_count++;
    } else {
        $status = 'Unread';
        $unread_count++;
    }

    // Format date and time
    $created_at = $row['created_at'] ?? '';
    $timestamp  = $created_at !== '' ? strtotime($created_at) : false;

    if ($timestamp !== false) {
        $day  = (date('Y-m-d', $timestamp) === $today) ? 'Today' : date('d M', $timestamp);
        $time = date('g:i A', $timestamp);
    } else {
        $day  = '-';
        $time = '';
    }


    if (stripos($message, 'not approved') !== false || stripos($message, 'declined') !== false || stripos($message, 'rejected') !== false) {
        $title   = 'Application not approved';
        $type    = 'application_update';
        $trigger = 'Triggered by application rejection';
    } elseif (stripos($message, 'approved') !== false) {
        $title   = 'Application approved';
        $type    = 'application_update';
        $trigger = 'Triggered by application approval';
    } elseif (stripos($message, 'appointment') !== false) {
        $title   = 'Appointment update';
        $type    = 'appointment_update';
        $trigger = 'Triggered by appointment update';
    } else {
        $title   = 'Guardian notification';
        $type    = 'general';
        $trigger = 'Sent to guardian account';
    }

    $notifications[] = [
        'ref'     => 'NOTIF-' . $notif_id,
        'name'    => $name,
        'email'   => $email,
        'title'   => $title,
        'type'    => $type,
        'trigger' => $trigger,
        'message' => $message,
        'status'  => $status,
        'is_read' => $is_read ? 'true' : 'false',
        'day'     => $day,
        'time'    => $time,
        'when'    => $time !== '' ? "$day, $time" : $day,
    ];
}

$total = count($notifications);
$first = $notifications[0] ?? null;

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/user_style.css?v=<?php echo time(); ?>">
</head>

<body class="sd-body">
    <div class="sd nt">

        <?php staff_sidebar('Notifications'); ?>

        <main class="sd-main">
            <h1>Notifications</h1>

            <!-- Temporary error message while testing -->
            <?php if ($db_error !== ''): ?>
                <p style="color: red; padding: 10px 0;">
                    Database error: <?php echo htmlspecialchars($db_error, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>

            <div class="nt-filters">
                <input type="search" id="search" placeholder="Search guardian, email or message" aria-label="Search">
                <select id="type" aria-label="Type">
                    <option value="">Type: All types</option>
                    <option value="application_update">Type: application_update</option>
                    <option value="appointment_update">Type: appointment_update</option>
                    <option value="general">Type: general</option>
                </select>
                <select id="status" aria-label="Read status">
                    <option value="">Read status: All</option>
                    <option value="Read">Read status: Read</option>
                    <option value="Unread">Read status: Unread</option>
                </select>
                <span id="results"><?= $total ?> results</span>
            </div>

            <div class="nt-grid">

                <section class="nt-card">
                    <div class="nt-head">
                        <h2>Guardian notification log</h2>
                        <p><?= $read_count ?> read · <?= $unread_count ?> unread by guardians</p>
                    </div>

                    <div class="nt-row nt-columns">
                        <span>Guardian</span><span>Notification</span><span>Read status</span><span>Created</span>
                    </div>

                    <?php if ($total > 0): ?>
                        <?php foreach ($notifications as $i => $n): ?>
                            <button type="button" class="nt-row nt-item <?= $i === 0 ? 'selected' : '' ?>"
                                data-name="<?= htmlspecialchars($n['name'], ENT_QUOTES, 'UTF-8') ?>"
                                data-email="<?= htmlspecialchars($n['email'], ENT_QUOTES, 'UTF-8') ?>"
                                data-ref="<?= htmlspecialchars($n['ref'], ENT_QUOTES, 'UTF-8') ?>"
                                data-title="<?= htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') ?>"
                                data-type="<?= htmlspecialchars($n['type'], ENT_QUOTES, 'UTF-8') ?>"
                                data-trigger="<?= htmlspecialchars($n['trigger'], ENT_QUOTES, 'UTF-8') ?>"
                                data-message="<?= htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8') ?>"
                                data-status="<?= htmlspecialchars($n['status'], ENT_QUOTES, 'UTF-8') ?>"
                                data-is-read="<?= htmlspecialchars($n['is_read'], ENT_QUOTES, 'UTF-8') ?>"
                                data-when="<?= htmlspecialchars($n['when'], ENT_QUOTES, 'UTF-8') ?>">
                                <span><b><?= htmlspecialchars($n['name'], ENT_QUOTES, 'UTF-8') ?></b><small><?= htmlspecialchars($n['ref'], ENT_QUOTES, 'UTF-8') ?></small></span>
                                <span><?= $i === 0 ? '<b>' . htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') . '</b>' : htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars($n['type'], ENT_QUOTES, 'UTF-8') ?></small></span>
                                <span><em class="<?= strtolower($n['status']) ?>"><?= htmlspecialchars($n['status'], ENT_QUOTES, 'UTF-8') ?></em></span>
                                <span class="nt-date"><?= htmlspecialchars($n['day'], ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars($n['time'], ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="nt-foot">No notifications found in the database yet.</p>
                    <?php endif; ?>

                    <p class="nt-foot" id="showing">Showing <?= $total ? 1 : 0 ?>–<?= $total ?> of <?= $total ?> notifications</p>
                </section>

                <aside class="nt-card nt-details">
                    <h2>Notification details</h2>
                    <span class="nt-tag" id="dTag"><?= $first ? htmlspecialchars($first['type'], ENT_QUOTES, 'UTF-8') : '-' ?></span>
                    <hr>
                    <small>Recipient</small>
                    <h3 id="dName"><?= $first ? htmlspecialchars($first['name'], ENT_QUOTES, 'UTF-8') : 'No notification selected' ?></h3>
                    <p id="dEmail"><?= $first ? htmlspecialchars($first['email'], ENT_QUOTES, 'UTF-8') : '-' ?></p>

                    <h4 id="dTrigger"><?= $first ? htmlspecialchars($first['trigger'], ENT_QUOTES, 'UTF-8') : '-' ?></h4>
                    <p><span id="dWhen"><?= $first ? htmlspecialchars($first['when'], ENT_QUOTES, 'UTF-8') : '-' ?></span></p>

                    <div class="nt-message">
                        <h3 id="dTitle"><?= $first ? htmlspecialchars($first['title'], ENT_QUOTES, 'UTF-8') : 'Empty log' ?></h3>
                        <p id="dMessage"><?= $first ? htmlspecialchars($first['message'], ENT_QUOTES, 'UTF-8') : 'When a notification is added to the notifications table, it will appear here.' ?></p>
                    </div>

                    <h4>Guardian read status</h4>
                    <p id="dStatus"><?= $first ? htmlspecialchars($first['status'] . ' · is_read = ' . $first['is_read'], ENT_QUOTES, 'UTF-8') : '-' ?></p>
                    <p class="nt-note">Only the guardian reading this notification sets is_read to true. Viewing it here does not mark it as read.</p>
                </aside>

            </div>
        </main>
    </div>

    <script>
        const items = document.querySelectorAll('.nt-item');
        const get = id => document.getElementById(id);

        // Show details of the clicked row
        items.forEach(item => item.addEventListener('click', () => {
            items.forEach(i => i.classList.remove('selected'));
            item.classList.add('selected');

            const d = item.dataset;
            get('dTag').textContent = d.type;
            get('dName').textContent = d.name;
            get('dEmail').textContent = d.email;
            get('dTrigger').textContent = d.trigger;
            get('dWhen').textContent = d.when;
            get('dTitle').textContent = d.title;
            get('dMessage').textContent = d.message;
            get('dStatus').textContent = `${d.status} · is_read = ${d.isRead}`;
        }));

        // Search and filters
        function filter() {
            const term = get('search').value.trim().toLowerCase();
            const type = get('type').value;
            const status = get('status').value;
            let shown = 0;

            items.forEach(item => {
                const d = item.dataset;
                const text = `${d.name} ${d.email} ${d.ref} ${d.message}`.toLowerCase();
                item.hidden = !(text.includes(term) &&
                    (!type || d.type === type) &&
                    (!status || d.status === status));
                if (!item.hidden) shown++;
            });

            get('results').textContent = `${shown} results`;
            get('showing').textContent = `Showing ${shown ? 1 : 0}–${shown} of ${shown} notifications`;
        }

        ['search', 'type', 'status'].forEach(id => get(id).addEventListener('input', filter));
    </script>
</body>

</html>