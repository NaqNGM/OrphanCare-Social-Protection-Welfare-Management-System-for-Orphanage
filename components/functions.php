<?php

function unique_id()
{
    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charLength = strlen($chars);
    $randomString = '';
    for ($i = 0; $i < 20; $i++) {
        $randomString .= $chars[random_int(0, $charLength - 1)];
    }
    return $randomString;
}

function redirect($url) {
    header("Location: . $url");
    exit();
}

function e($value) {
    return(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
}

function staff_sidebar($active)
{
    $name = htmlspecialchars($_SESSION['user_name'] ?? 'Staff name');
    $position = htmlspecialchars($_SESSION['staff_position'] ?? 'staff_position');
    $department = htmlspecialchars($_SESSION['department'] ?? 'department');

    $menu = [
        'Dashboard' => 'staff_dashboard.php',
        'Applications' => '#',
        'Interviews' => 'staff_interview.php',
        'Appointments' => '#',
        'Appointment slots' => '#',
        'Donations' => '#',
        'Campaigns' => '#',
        'Announcements' => '#',
        'Requirements' => '#',
        'Notifications' => 'notifications.php',
    ];
    ?>
    <aside class="sd-sidebar">
        <img src="image/logo.png" alt="PKAYIDJ logo" class="sd-logo">
        <nav class="sd-nav">
            <?php foreach ($menu as $label => $link): ?>
                <a href="<?= $link ?>" class="<?= $label === $active ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sd-user">
            <strong><?= $name ?></strong>
            <span><?= $position ?> · <?= $department ?></span>
            <form method="post" action="staff_dashboard.php">
                <button type="submit" name="logout">Log out</button>
            </form>
        </div>
    </aside>
    <?php
}


?>
