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

$children = [];
$db_error = '';

if (isset($conn) && $userId > 0) {
    try {
        // Fetch children linked to this guardian 
        $stmt = $conn->prepare("
            SELECT
                child_id,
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
        $stmt->execute([$userId]);
        $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Children | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd">

    <?php guardian_sidebar('My children'); ?>

    <main class="sd-main gd">

        <a href="guardian_dashboard.php">Back to dashboard</a>

        <!-- Temporary error message while testing -->
        <?php if ($db_error !== ''): ?>
            <p style="color: red; padding: 10px 0;">
                Database error: <?= e($db_error) ?>
            </p>
        <?php endif; ?>

        <header class="gd-title">
            <h1>My children</h1>
            <p class="gd-muted">Your child’s care and education information.</p>
        </header>

        <div class="gd-grid gd-children">

            <section class="gd-card">
                <div class="gd-head">
                    <h2>My children</h2>
                </div>

                <?php if (!empty($children)): ?>
                    <?php foreach ($children as $index => $child): ?>
                        <?php
                        $metaParts = array_filter([
                            $child['relationship_to_guardian'] ?? '',
                            child_age_text($child['dob'] ?? ''),
                        ]);
                        $relationText = !empty($metaParts) ? implode(' · ', $metaParts) : 'Linked child';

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
                        <p class="gd-muted"><?= e($relationText) ?></p>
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
