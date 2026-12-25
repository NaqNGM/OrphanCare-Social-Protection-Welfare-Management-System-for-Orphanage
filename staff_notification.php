<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/functions.php';

// if (get_user_role() !== 'staff') {
//     header('Location: login.php');
//     exit;
// }

// Sample data: name, email, application ID, approved?, read?, day, time
$notifications = [
    ['Nur Aisyah', 'nur.aisyah@example.com', 'APP-2026-0142', true, false, 'Today', '10:42 AM'],
    ['Siti Aminah', 'siti.aminah@example.com', 'APP-2026-0141', true, true, 'Today', '9:18 AM'],
    ['Ahmad Hakim', 'ahmad.hakim@example.com', 'APP-2026-0140', false, false, 'Today', '8:55 AM'],
    ['Tan Mei Ling', 'mei.ling@example.com', 'APP-2026-0139', true, false, '29 Nov', '4:30 PM'],
    ['Kumar Rajan', 'kumar.rajan@example.com', 'APP-2026-0138', true, true, '29 Nov', '2:15 PM'],
    ['Farah Nadia', 'farah.nadia@example.com', 'APP-2026-0137', false, false, '29 Nov', '11:05 AM'],
];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?php echo time(); ?>">
</head>

<body class="sd-body">
<div class="sd nt">

    <?php staff_sidebar('Notifications'); ?>

    <main class="sd-main">
        <h1>Notifications</h1>

        <div class="nt-filters">
            <input type="search" id="search" placeholder="Search guardian, email or application ID" aria-label="Search">
            <select id="type" aria-label="Type">
                <option value="">Type: All types</option>
                <option value="application_update">Type: application_update</option>
            </select>
            <select id="status" aria-label="Read status">
                <option value="">Read status: All</option>
                <option value="Read">Read status: Read</option>
                <option value="Unread">Read status: Unread</option>
            </select>
            <span id="results">6 results</span>
        </div>

        <div class="nt-grid">

            <section class="nt-card">
                <div class="nt-head">
                    <h2>Guardian notification log</h2>
                    <p>2 read · 4 unread by guardians</p>
                </div>

                <div class="nt-row nt-columns">
                    <span>Guardian</span><span>Notification</span><span>Read status</span><span>Created</span>
                </div>

                <?php foreach ($notifications as $i => [$name, $email, $id, $approved, $read, $day, $time]):
                    $title = $approved ? 'Application approved' : 'Application not approved';
                    $status = $read ? 'Read' : 'Unread';
                ?>
                    <button type="button" class="nt-row nt-item <?= $i === 0 ? 'selected' : '' ?>"
                        data-name="<?= $name ?>"
                        data-email="<?= $email ?>"
                        data-id="<?= $id ?>"
                        data-title="<?= $title ?>"
                        data-result="<?= $approved ? 'approved' : 'declined' ?>"
                        data-trigger="<?= $approved ? 'approval' : 'rejection' ?>"
                        data-status="<?= $status ?>"
                        data-when="<?= "$day, $time" ?>">
                        <span><b><?= $name ?></b><small><?= $id ?></small></span>
                        <span><?= $i === 0 ? "<b>$title</b>" : $title ?><small>application_update</small></span>
                        <span><em class="<?= strtolower($status) ?>"><?= $status ?></em></span>
                        <span class="nt-date"><?= $day ?><br><?= $time ?></span>
                    </button>
                <?php endforeach; ?>

                <p class="nt-foot" id="showing">Showing 1–6 of 6 notifications</p>
            </section>

            <aside class="nt-card nt-details">
                <h2>Notification details</h2>
                <span class="nt-tag">application_update</span>
                <hr>
                <small>Recipient</small>
                <h3 id="dName">Nur Aisyah</h3>
                <p id="dEmail">nur.aisyah@example.com</p>

                <h4 id="dTrigger">Triggered by application approval</h4>
                <p>S. Devi · <span id="dWhen">Today, 10:42 AM</span></p>

                <div class="nt-message">
                    <h3 id="dTitle">Application approved</h3>
                    <p id="dMessage">Your application APP-2026-0142 has been approved. Sign in to your guardian account to view the details.</p>
                </div>

                <h4>Guardian read status</h4>
                <p id="dStatus">Unread · is_read = false</p>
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
    get('dName').textContent = d.name;
    get('dEmail').textContent = d.email;
    get('dTrigger').textContent = `Triggered by application ${d.trigger}`;
    get('dWhen').textContent = d.when;
    get('dTitle').textContent = d.title;
    get('dMessage').textContent = `Your application ${d.id} has been ${d.result}. Sign in to your guardian account to view the details.`;
    get('dStatus').textContent = `${d.status} · is_read = ${d.status === 'Read'}`;
}));

// Search and filters
function filter() {
    const term = get('search').value.trim().toLowerCase();
    const type = get('type').value;
    const status = get('status').value;
    let shown = 0;

    items.forEach(item => {
        const d = item.dataset;
        item.hidden = !(`${d.name} ${d.email} ${d.id}`.toLowerCase().includes(term)
            && (!type || type === 'application_update')
            && (!status || d.status === status));
        if (!item.hidden) shown++;
    });

    get('results').textContent = `${shown} results`;
    get('showing').textContent = `Showing ${shown ? 1 : 0}–${shown} of ${shown} notifications`;
}

['search', 'type', 'status'].forEach(id => get(id).addEventListener('input', filter));
</script>
</body>

</html>
