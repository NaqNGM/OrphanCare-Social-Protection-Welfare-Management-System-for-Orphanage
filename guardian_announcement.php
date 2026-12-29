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

$announcements = [];
$upcomingEvents = [];
$db_error = '';

if (isset($conn)) {
    try {
        // 1. Fetch all published announcements (newest first)
        $annStmt = $conn->query("
            SELECT post_id, title, content, post_type, event_date, image_path, published_at, created_at
            FROM announcements
            WHERE status = 'published'
            ORDER BY COALESCE(published_at, created_at) DESC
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
                $pubDate = !empty($row['published_at']) ? $row['published_at'] : ($row['created_at'] ?? '');
                $dateText = $pubDate !== '' ? 'Published ' . date('d M Y', strtotime($pubDate)) : 'Published';
            }

            $announcements[] = [
                'title' => $row['title'] ?? 'Untitled announcement',
                'type'  => $typeLabel,
                'date'  => $dateText,
            ];
        }

        // 2. Fetch published upcoming events (soonest first)
        $eventStmt = $conn->prepare("
            SELECT post_id, title, event_date
            FROM announcements
            WHERE status = 'published'
              AND post_type = 'event'
              AND event_date IS NOT NULL
              AND event_date >= ?
            ORDER BY event_date ASC
        ");
        $eventStmt->execute([$today]);
        $eventRows = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($eventRows as $row) {
            $upcomingEvents[] = [
                'title' => $row['title'] ?? 'Untitled event',
                'date'  => date('d M Y', strtotime($row['event_date'])),
            ];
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
    <title>Announcements | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php guardian_sidebar('Announcements'); ?>

    <main class="sd-main gd">

        <a href="guardian_dashboard.php">Back to dashboard</a>

        <!-- Temporary error message while testing (remove after it works) -->
        <?php if ($db_error !== ''): ?>
            <p style="color: red; padding: 10px 0;">
                Database error: <?= e($db_error) ?>
            </p>
        <?php endif; ?>

        <header class="gd-title">
            <h1>Announcements</h1>
            <p class="gd-muted">Events and updates for guardians.</p>
        </header>

        <div class="gd-grid gd-announce">

            <section class="gd-card">
                <div class="gd-head">
                    <h2>Announcements</h2>
                </div>

                <?php if (!empty($announcements)): ?>
                    <?php foreach ($announcements as $item): ?>
                        <div class="gd-news">
                            <strong><?= e($item['title']) ?></strong>
                            <small><?= e($item['type'] . ' · ' . $item['date']) ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="gd-muted">No announcements published yet.</p>
                <?php endif; ?>
            </section>

            <section class="gd-card">
                <div class="gd-head">
                    <h2>Upcoming events</h2>
                </div>

                <?php if (!empty($upcomingEvents)): ?>
                    <?php foreach ($upcomingEvents as $event): ?>
                        <p class="gd-muted"><?= e($event['date']) ?></p>
                        <p class="gd-value"><?= e($event['title']) ?></p>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="gd-muted">No upcoming events scheduled.</p>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>
</body>

</html>
