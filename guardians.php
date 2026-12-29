<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Turn this on once login works
// if (get_user_role() !== 'staff') {
//     header('Location: login.php');
//     exit;
// }

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}

$statuses = [
    'current' => 'Current resident',
    'left'    => 'Left the orphanage',
];

$genders = [
    'male'   => 'Male',
    'female' => 'Female',
];

$id = (int) ($_GET['id'] ?? 0);
$guardians = [];
$guardian = null;
$guardianChildren = [];
$db_error = '';

if (isset($conn)) {
    // Load the selected guardian
    if ($id > 0) {
        try {
            $stmt = $conn->prepare("
                SELECT u.user_id, u.full_name, u.ic_number, u.phone, u.email, u.status
                FROM guardians g
                JOIN users u ON g.user_id = u.user_id
                WHERE g.user_id = ? AND u.user_type = 'guardian'
            ");
            $stmt->execute([$id]);
            $guardian = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            $db_error = $e->getMessage();
        }
    }

    // Handle form submissions only from valid guardian
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $guardian && hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $action = $_POST['action'] ?? '';
        $message = 'Changes saved.';

        try {
            if ($action === 'guardian') {
                $name  = trim($_POST['name'] ?? '');
                $ic    = preg_replace('/[\s-]+/', '', trim($_POST['ic'] ?? ''));
                $phone = trim($_POST['phone'] ?? '');
                $email = trim($_POST['email'] ?? '');

                if ($name === '' || $ic === '' || $email === '') {
                    $message = 'Full name, IC number, and email are required.';
                } elseif (strlen($ic) > 12) {
                    $message = 'IC number must be 12 characters or fewer (no dashes).';
                } elseif (strlen($phone) > 15) {
                    $message = 'Phone number must be 15 characters or fewer.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $message = 'Please enter a valid email address.';
                } else {
                    $upd = $conn->prepare("
                        UPDATE users
                        SET full_name = ?, ic_number = ?, phone = ?, email = ?
                        WHERE user_id = ? AND user_type = 'guardian'
                    ");
                    $upd->execute([
                        $name,
                        $ic,
                        $phone !== '' ? $phone : null,
                        $email,
                        $id,
                    ]);
                    $message = 'Guardian details saved.';
                }
            } elseif ($action === 'child') {
                $childId = (int) ($_POST['child_id'] ?? 0);

                // Make sure this child belongs to the guardian
                $checkChild = $conn->prepare("
                    SELECT child_id
                    FROM children
                    WHERE child_id = ? AND user_id = ?
                ");
                $checkChild->execute([$childId, $id]);

                if (!$checkChild->fetchColumn()) {
                    $message = 'Child record not found for this guardian.';
                } else {
                    $name     = trim($_POST['name'] ?? '');
                    $cert     = trim($_POST['cert'] ?? '');
                    $dob      = trim($_POST['dob'] ?? '');
                    $gender   = strtolower(trim($_POST['gender'] ?? ''));
                    $school   = trim($_POST['school'] ?? '');
                    $admitted = trim($_POST['admitted'] ?? '');
                    $status   = trim($_POST['status'] ?? 'current');
                    $health   = trim($_POST['health'] ?? '');

                    if (!array_key_exists($status, $statuses)) {
                        $status = 'current';
                    }

                    $dobObj = $dob !== '' ? DateTime::createFromFormat('Y-m-d', $dob) : false;
                    $dobValid = $dobObj && $dobObj->format('Y-m-d') === $dob;

                    $admObj = $admitted !== '' ? DateTime::createFromFormat('Y-m-d', $admitted) : null;
                    $admValid = ($admitted === '') || ($admObj && $admObj->format('Y-m-d') === $admitted);

                    if ($name === '' || $cert === '' || !$dobValid) {
                        $message = 'Full name, birth certificate number, and a valid date of birth are required.';
                    } elseif (strlen($cert) > 20) {
                        $message = 'Birth certificate number must be 20 characters or fewer.';
                    } elseif (!array_key_exists($gender, $genders)) {
                        $message = 'Please select a valid gender.';
                    } elseif (!$admValid) {
                        $message = 'Please enter a valid admission date.';
                    } else {
                        $updChild = $conn->prepare("
                            UPDATE children
                            SET
                                full_name = ?,
                                birth_certificate_no = ?,
                                dob = ?,
                                gender = ?,
                                school_name = ?,
                                health_notes = ?,
                                residency_status = ?,
                                admission_date = ?
                            WHERE child_id = ? AND user_id = ?
                        ");
                        $updChild->execute([
                            $name,
                            $cert,
                            $dob,
                            $gender,
                            $school !== '' ? $school : null,
                            $health !== '' ? $health : null,
                            $status,
                            $admitted !== '' ? $admitted : null,
                            $childId,
                            $id,
                        ]);

                        // reactivate guardian acc if a child is set back to current resident
                        if ($status === 'current') {
                            $reactivate = $conn->prepare("
                                UPDATE users
                                SET status = 'active'
                                WHERE user_id = ? AND user_type = 'guardian'
                            ");
                            $reactivate->execute([$id]);
                        }

                        $message = 'Child details saved.';
                    }
                }
            } elseif ($action === 'deactivate') {
                // account can deactivate when no child is staying
                $countStmt = $conn->prepare("
                    SELECT COUNT(*)
                    FROM children
                    WHERE user_id = ? AND residency_status = 'current'
                ");
                $countStmt->execute([$id]);
                $stayingCount = (int) $countStmt->fetchColumn();

                if ($stayingCount > 0) {
                    $message = 'Cannot deactivate. Set every child to "Left the orphanage" first.';
                } else {
                    $deact = $conn->prepare("
                        UPDATE users
                        SET status = 'suspended'
                        WHERE user_id = ? AND user_type = 'guardian'
                    ");
                    $deact->execute([$id]);
                    $message = 'Account deactivated.';
                }
            } elseif ($action === 'activate') {
                $act = $conn->prepare("
                    UPDATE users
                    SET status = 'active'
                    WHERE user_id = ? AND user_type = 'guardian'
                ");
                $act->execute([$id]);
                $message = 'Account reactivated.';
            }
        } catch (PDOException $e) {
            $isDuplicate = $e->getCode() === '23000' || (($e->errorInfo[1] ?? 0) === 1062);
            if ($isDuplicate && $action === 'guardian') {
                $message = 'Could not save: that IC number or email is already used by another account.';
            } elseif ($isDuplicate && $action === 'child') {
                $message = 'Could not save: that birth certificate number is already registered to another child.';
            } else {
                $message = 'Database error: ' . $e->getMessage();
            }
        }

        $_SESSION['message'] = $message;
        header('Location: guardians.php?id=' . $id);
        exit();
    }

    // Load data for the view (list or selected guardian's children)
    try {
        if (!$guardian) {
            $listStmt = $conn->query("
                SELECT u.user_id, u.full_name, u.ic_number, u.phone, u.email, u.status
                FROM guardians g
                JOIN users u ON g.user_id = u.user_id
                WHERE u.user_type = 'guardian'
                ORDER BY u.full_name ASC
            ");
            $guardianRows = $listStmt->fetchAll(PDO::FETCH_ASSOC);

            $childStmt = $conn->query("
                SELECT user_id, full_name
                FROM children
                WHERE user_id IS NOT NULL
                ORDER BY full_name ASC
            ");
            $childMap = [];
            foreach ($childStmt->fetchAll(PDO::FETCH_ASSOC) as $cRow) {
                $childMap[(int) $cRow['user_id']][] = $cRow['full_name'];
            }

            foreach ($guardianRows as $gRow) {
                $gid = (int) $gRow['user_id'];
                $guardians[$gid] = [
                    'name'     => $gRow['full_name'] ?? '',
                    'ic'       => $gRow['ic_number'] ?? '',
                    'phone'    => $gRow['phone'] ?? '',
                    'email'    => $gRow['email'] ?? '',
                    'account'  => ($gRow['status'] ?? 'active') === 'active' ? 'Active' : 'Deactivated',
                    'children' => $childMap[$gid] ?? [],
                ];
            }
        } else {
            $childStmt = $conn->prepare("
                SELECT
                    child_id,
                    full_name,
                    birth_certificate_no,
                    dob,
                    gender,
                    school_name,
                    health_notes,
                    residency_status,
                    admission_date
                FROM children
                WHERE user_id = ?
                ORDER BY residency_status ASC, admission_date DESC, full_name ASC
            ");
            $childStmt->execute([$id]);
            $guardianChildren = $childStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

$accountLabel = $guardian ? (($guardian['status'] ?? 'active') === 'active' ? 'Active' : 'Deactivated') : '';
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guardians | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
<div class="sd adm">

    <?php staff_sidebar('Guardians'); ?>

    <main class="sd-main ad">

    <!-- Temporary error message while testing -->
    <?php if ($db_error !== ''): ?>
        <p style="color: red; padding: 10px 0;">
            Database error: <?= e($db_error) ?>
        </p>
    <?php endif; ?>

    <?php if (!$guardian): ?>

        <h1>Guardians</h1>
        <p class="ad-sub">View guardian accounts and their children.</p>

        <section class="ad-card">
            <label>Search by guardian name, child name, IC number or phone
                <input type="search" id="search" placeholder="For example, Aiman">
            </label>

            <?php if (!empty($guardians)): ?>
                <?php foreach ($guardians as $key => $g): ?>
                    <?php
                    $childrenText = !empty($g['children']) ? implode(', ', $g['children']) : 'None linked yet';
                    $searchText   = $g['name'] . ' ' . $g['ic'] . ' ' . $g['phone'] . ' ' . implode(' ', $g['children']);
                    ?>
                    <div class="ad-row ad-family" data-search="<?= e($searchText) ?>">
                        <div>
                            <strong><?= e($g['name']) ?></strong>
                            <span>Children: <?= e($childrenText) ?></span>
                            <span><?= e(($g['phone'] !== '' ? $g['phone'] : 'No phone') . ' · Account: ' . $g['account']) ?></span>
                        </div>
                        <a class="ad-btn" href="?id=<?= $key ?>">Open profile</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="ad-muted">No guardian accounts found.</p>
            <?php endif; ?>

            <p class="ad-muted" id="no-result" hidden>No guardian or child found.</p>
        </section>

    <?php else: ?>

        <p><a href="guardians.php">Back to guardians</a></p>
        <h1><?= e($guardian['full_name']) ?></h1>
        <p class="ad-sub">Account: <strong><?= e($accountLabel) ?></strong></p>

        <?php if ($message !== ''): ?>
            <p class="ad-alert"><?= e($message) ?></p>
        <?php endif; ?>

        <form method="post" class="ad-card">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <input type="hidden" name="action" value="guardian">
            <h2>Guardian details</h2>
            <label>Full name <input name="name" maxlength="100" value="<?= e($guardian['full_name']) ?>" required></label>
            <div class="ad-two">
                <label>IC number <input name="ic" maxlength="14" placeholder="e.g. 880412045566" value="<?= e($guardian['ic_number']) ?>" required></label>
                <label>Phone <input name="phone" maxlength="15" value="<?= e($guardian['phone'] ?? '') ?>" required></label>
            </div>
            <label>Email <input type="email" name="email" maxlength="100" value="<?= e($guardian['email']) ?>" required></label>
            <button class="ad-btn blue">Save guardian</button>
        </form>

        <?php if (!empty($guardianChildren)): ?>
            <?php foreach ($guardianChildren as $c): ?>
                <form method="post" class="ad-card">
                    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                    <input type="hidden" name="action" value="child">
                    <input type="hidden" name="child_id" value="<?= (int) $c['child_id'] ?>">
                    <h2><?= e($c['full_name']) ?></h2>
                    <label>Full name <input name="name" maxlength="100" value="<?= e($c['full_name']) ?>" required></label>
                    <div class="ad-two">
                        <label>Birth certificate number <input name="cert" maxlength="20" value="<?= e($c['birth_certificate_no']) ?>" required></label>
                        <label>Date of birth <input type="date" name="dob" value="<?= e($c['dob']) ?>" required></label>
                        <label>Gender
                            <select name="gender" required>
                                <option value="">Select</option>
                                <?php foreach ($genders as $val => $label): ?>
                                    <option value="<?= e($val) ?>" <?= strtolower($c['gender'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>School name <input name="school" maxlength="150" value="<?= e($c['school_name'] ?? '') ?>"></label>
                        <label>Admission date <input type="date" name="admitted" value="<?= e($c['admission_date'] ?? '') ?>"></label>
                        <label>Resident status
                            <select name="status">
                                <?php foreach ($statuses as $val => $label): ?>
                                    <option value="<?= e($val) ?>" <?= ($c['residency_status'] ?? 'current') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <label>Health notes <input name="health" value="<?= e($c['health_notes'] ?? '') ?>"></label>
                    <button class="ad-btn blue">Save child</button>
                </form>
            <?php endforeach; ?>
        <?php else: ?>
            <section class="ad-card">
                <h2>Children</h2>
                <p class="ad-muted">No children linked to this guardian yet.</p>
            </section>
        <?php endif; ?>

        <form method="post" class="ad-card" onsubmit="return confirm('Change this account status?')">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <h2>Account access</h2>
            <p class="ad-text">Deactivate only when the guardian’s children are no longer in the orphanage.</p>
            <?php if ($accountLabel === 'Active'): ?>
                <button class="ad-btn" name="action" value="deactivate">Deactivate account</button>
            <?php else: ?>
                <button class="ad-btn" name="action" value="activate">Reactivate account</button>
            <?php endif; ?>
        </form>

    <?php endif; ?>

    </main>
</div>

<script>
const search = document.getElementById('search');
if (search) {
    search.oninput = () => {
        const words = search.value.trim().toLowerCase();
        let found = 0;
        document.querySelectorAll('.ad-family').forEach(row => {
            const match = row.dataset.search.toLowerCase().includes(words);
            row.style.display = match ? '' : 'none';
            if (match) found++;
        });
        document.getElementById('no-result').hidden = found > 0;
    };
}
</script>
</body>

</html>
