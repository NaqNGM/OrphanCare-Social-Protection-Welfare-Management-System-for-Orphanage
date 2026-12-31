<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/functions.php';

// if (get_user_role() !== 'guardian') {
//     header('Location: login.php');
//     exit;
// }

date_default_timezone_set('Asia/Kuala_Lumpur');

// Logged-in guardian's user_id from session.
// testing without login.php
$userId = (int) ($_SESSION['user_id'] ?? 0);

$guardian = null;
$children = [];
$db_error = '';

if (isset($conn) && $userId > 0) {
    try {
        // 1. Fetch guardian account details from users
        $stmt = $conn->prepare("
            SELECT full_name, user_type, email, phone, address
            FROM users
            WHERE user_id = ? AND user_type = 'guardian'
        ");
        $stmt->execute([$userId]);
        $guardian = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        // 2. Fetch children linked to this guardian (current residents first)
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
        ");
        $childStmt->execute([$userId]);
        $children = $childStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

$guardianName = $guardian['full_name'] ?? ($_SESSION['user_name'] ?? 'Guardian');
$accountType  = 'Guardian account';

// Small helper to calculate age from dob (e.g. "10 years old")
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

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php guardian_sidebar('My profile'); ?>

    <main class="sd-main gd">

        <a href="guardian_dashboard.php">Back to dashboard</a>

        <!-- Temporary error message while testing (remove after it works) -->
        <?php if ($db_error !== ''): ?>
            <p style="color: red; padding: 10px 0;">
                Database error: <?= e($db_error) ?>
            </p>
        <?php endif; ?>

        <header class="gd-title">
            <h1>My profile</h1>
            <p class="gd-muted">Your guardian account and linked family information.</p>
        </header>

        <div class="gd-grid gd-profile">

            <section class="gd-card">
                <div class="gd-head">
                    <h2>Account details</h2>
                </div>

                <p class="gd-muted">Name</p>
                <p class="gd-value"><?= e($guardianName) ?></p>

                <p class="gd-muted">Account type</p>
                <p class="gd-value"><?= e($accountType) ?></p>
            </section>

            <section class="gd-card">
                <div class="gd-head">
                    <h2>My children</h2>
                    <a href="guardian_my_children.php">View profile</a>
                </div>

                <?php if (!empty($children)): ?>
                    <?php foreach ($children as $index => $child): ?>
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
                        <?php if ($index > 0): ?>
                            <hr>
                        <?php endif; ?>

                        <h3><?= e($child['full_name']) ?></h3>
                        <p class="gd-muted"><?= e($metaText) ?></p>
                        <span class="<?= $badgeClass ?>"><?= e($statusLabel) ?></span>

                        <hr>

                        <strong><?= e($schoolText) ?></strong>
                        <p class="gd-muted"><?= e($admissionText) ?></p>
                    <?php endforeach; ?>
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
