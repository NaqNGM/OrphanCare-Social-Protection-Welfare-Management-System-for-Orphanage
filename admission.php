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

date_default_timezone_set('Asia/Kuala_Lumpur');
$admissionDate = date('Y-m-d');

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}

// Same temporary password for every new guardian account
define('DEFAULT_TEMP_PASSWORD', 'Abcd@1234');

// ---- Simple helpers ----
function clean_ic($value)
{
    return preg_replace('/[\s-]+/', '', trim($value));
}

function valid_date($date)
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt && $dt->format('Y-m-d') === $date;
}

function find_existing_guardian($conn, $app)
{
    $stmt = $conn->prepare("
        SELECT u.user_id, u.full_name, u.ic_number, u.phone, u.email, u.status
        FROM guardians g
        JOIN users u ON g.user_id = u.user_id
        WHERE u.user_type = 'guardian'
          AND (u.user_id = ? OR u.ic_number = ? OR u.email = ?)
        LIMIT 1
    ");
    $stmt->execute([
        !empty($app['user_id']) ? (int) $app['user_id'] : 0,
        clean_ic($app['applicant_ic'] ?? ''),
        trim($app['applicant_email'] ?? ''),
    ]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function upload_child_photo($file)
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => ''];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Photo upload failed.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['path' => null, 'error' => 'Photo must be 2MB or smaller.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return ['path' => null, 'error' => 'Photo must be JPG, PNG, or WEBP.'];
    }
    $dir = __DIR__ . '/uploads/children';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['path' => null, 'error' => 'Could not create uploads/children folder.'];
    }
    $fileName = 'child_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $fileName)) {
        return ['path' => null, 'error' => 'Could not save uploaded photo.'];
    }
    return ['path' => 'uploads/children/' . $fileName, 'error' => ''];
}

function read_and_validate_child($conn, $genders, $keepPhoto = null)
{
    $data = [
        'child_name'     => trim($_POST['child_name'] ?? ''),
        'cert'           => trim($_POST['cert'] ?? ''),
        'dob'            => trim($_POST['dob'] ?? ''),
        'gender'         => strtolower(trim($_POST['gender'] ?? '')),
        'relationship'   => trim($_POST['relationship'] ?? ''),
        'school'         => trim($_POST['school'] ?? ''),
        'level'          => trim($_POST['level'] ?? ''),
        'parent_status'  => trim($_POST['parent_status'] ?? ''),
        'admission_date' => trim($_POST['admission_date'] ?? ''),
        'health'         => trim($_POST['health'] ?? ''),
        'photo_path'     => $keepPhoto,
    ];

    if ($data['child_name'] === '' || $data['cert'] === '' || !valid_date($data['dob'])) {
        return [$data, 'Child full name, birth certificate number, and date of birth are required.'];
    }
    if (strlen($data['cert']) > 20) {
        return [$data, 'Birth certificate number must be 20 characters or fewer.'];
    }
    if (!array_key_exists($data['gender'], $genders)) {
        return [$data, 'Please select a gender.'];
    }
    if (!valid_date($data['admission_date'])) {
        return [$data, 'Please enter a valid admission date.'];
    }

    $dup = $conn->prepare("SELECT child_id FROM children WHERE birth_certificate_no = ? LIMIT 1");
    $dup->execute([$data['cert']]);
    if ($dup->fetchColumn()) {
        return [$data, 'That birth certificate number is already registered.'];
    }

    $upload = upload_child_photo($_FILES['photo'] ?? []);
    if ($upload['error'] !== '') {
        return [$data, $upload['error']];
    }
    if ($upload['path'] !== null) {
        $data['photo_path'] = $upload['path'];
    }

    return [$data, ''];
}

function insert_child_and_link_app($conn, $guardianId, $appId, $c)
{
    $stmt = $conn->prepare("
        INSERT INTO children (
            user_id, full_name, birth_certificate_no, dob, gender,
            school_name, education_level, health_notes, photo_path,
            relationship_to_guardian, residency_status, admission_date, parent_status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'current', ?, ?)
    ");
    $stmt->execute([
        $guardianId,
        $c['child_name'],
        $c['cert'],
        $c['dob'],
        $c['gender'],
        $c['school'] !== '' ? $c['school'] : null,
        $c['level'] !== '' ? $c['level'] : null,
        $c['health'] !== '' ? $c['health'] : null,
        $c['photo_path'],
        $c['relationship'] !== '' ? $c['relationship'] : null,
        $c['admission_date'],
        $c['parent_status'] !== '' ? $c['parent_status'] : null,
    ]);
    $childId = (int) $conn->lastInsertId();

    $upd = $conn->prepare("UPDATE application SET child_id = ?, user_id = ? WHERE application_id = ?");
    $upd->execute([$childId, $guardianId, $appId]);

    return $childId;
}

// ---- Page setup ----
$genders        = ['male' => 'Male', 'female' => 'Female'];
$levels         = ['Preschool', 'Primary', 'Secondary'];
$parentStatuses = ['Father deceased', 'Mother deceased', 'Both deceased'];
$allowedPages   = ['list', 'account', 'child', 'check', 'created', 'add', 'profile'];

$page = $_GET['page'] ?? 'list';
if (!in_array($page, $allowedPages, true)) {
    $page = 'list';
}

$appId      = (int) ($_GET['app'] ?? 0);
$guardianId = (int) ($_GET['id'] ?? 0);

$readyList        = [];
$app              = null;
$existingGuardian = null;
$guardian         = null;
$guardianChildren = [];
$created          = null;
$db_error         = '';

if (isset($conn)) {
    // Load the selected application for registration pages
    if ($appId > 0 && in_array($page, ['account', 'child', 'check', 'add'], true)) {
        try {
            $stmt = $conn->prepare("
                SELECT a.application_id, a.reference_no, a.user_id, a.applicant_name,
                       a.applicant_ic, a.applicant_email, a.applicant_phone,
                       a.child_name, a.child_dob, a.child_gender, a.child_birth_cert_no
                FROM application a
                WHERE a.application_id = ?
                  AND a.status = 'passed'
                  AND a.child_id IS NULL
                  AND EXISTS (
                      SELECT 1 FROM interviews i
                      WHERE i.application_id = a.application_id
                        AND i.status = 'completed'
                        AND i.result = 'passed'
                  )
            ");
            $stmt->execute([$appId]);
            $app = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($app) {
                $existingGuardian = find_existing_guardian($conn, $app);
            } else {
                $_SESSION['admission_msg'] = 'Application not found, not ready, or already registered.';
                header('Location: admission.php');
                exit;
            }
        } catch (PDOException $e) {
            $db_error = $e->getMessage();
        }
    }

    // Handle POST forms
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $action = $_POST['action'] ?? '';

        // Step 1: Save guardian fields in session
        if ($action === 'save_account' && $app) {
            $name     = trim($_POST['name'] ?? '');
            $ic       = clean_ic($_POST['ic'] ?? '');
            $phone    = trim($_POST['phone'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $address  = trim($_POST['address'] ?? '');
            $password = DEFAULT_TEMP_PASSWORD;

            $error = '';
            if ($name === '' || $ic === '' || $email === '') {
                $error = 'Full name, IC number, and email are required.';
            } elseif (strlen($ic) > 12) {
                $error = 'IC number must be 12 characters or fewer (no dashes).';
            } elseif (strlen($phone) > 15) {
                $error = 'Phone number must be 15 characters or fewer.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                try {
                    $dup = $conn->prepare("SELECT user_id FROM users WHERE ic_number = ? OR email = ? LIMIT 1");
                    $dup->execute([$ic, $email]);
                    if ($dup->fetchColumn()) {
                        $error = 'An account with this IC number or email already exists.';
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }

            if ($error !== '') {
                $_SESSION['admission_msg'] = $error;
                header('Location: admission.php?page=account&app=' . $appId);
                exit;
            }

            $_SESSION['admission'][$appId]['guardian'] = compact('name', 'ic', 'phone', 'email', 'address', 'password');
            header('Location: admission.php?page=child&app=' . $appId);
            exit;
        }

        // Step 2: Save child fields in session
        if ($action === 'save_child' && $app) {
            $prevPhoto = $_SESSION['admission'][$appId]['child']['photo_path'] ?? null;
            try {
                [$childData, $error] = read_and_validate_child($conn, $genders, $prevPhoto);
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }

            if ($error !== '') {
                $_SESSION['admission_msg'] = $error;
                header('Location: admission.php?page=child&app=' . $appId);
                exit;
            }

            $_SESSION['admission'][$appId]['child'] = $childData;
            header('Location: admission.php?page=check&app=' . $appId);
            exit;
        }

        // Step 3: Save new guardian + child + link application
        if ($action === 'create_account' && $app) {
            $gData = $_SESSION['admission'][$appId]['guardian'] ?? null;
            $cData = $_SESSION['admission'][$appId]['child'] ?? null;

            if (!$gData || !$cData) {
                $_SESSION['admission_msg'] = 'Please complete guardian and child details first.';
                header('Location: admission.php?page=account&app=' . $appId);
                exit;
            }

            try {
                // Only set created_by if a valid staff user_id exists in the session
                $createdBy = null;
                $sessUserId = (int) ($_SESSION['user_id'] ?? 0);
                if ($sessUserId > 0) {
                    $chk = $conn->prepare("SELECT user_id FROM users WHERE user_id = ? LIMIT 1");
                    $chk->execute([$sessUserId]);
                    if ($chk->fetchColumn()) {
                        $createdBy = $sessUserId;
                    }
                }

                $conn->beginTransaction();

                $insUser = $conn->prepare("
                    INSERT INTO users (
                        full_name, ic_number, email, phone, address,
                        password_hash, status, user_type, created_by, must_change_password
                    ) VALUES (?, ?, ?, ?, ?, ?, 'active', 'guardian', ?, 1)
                ");
                $insUser->execute([
                    $gData['name'],
                    $gData['ic'],
                    $gData['email'],
                    $gData['phone'] !== '' ? $gData['phone'] : null,
                    $gData['address'] !== '' ? $gData['address'] : null,
                    password_hash($gData['password'], PASSWORD_DEFAULT),
                    $createdBy,
                ]);
                $newGuardianId = (int) $conn->lastInsertId();

                $insGuardian = $conn->prepare("INSERT INTO guardians (user_id) VALUES (?)");
                $insGuardian->execute([$newGuardianId]);

                insert_child_and_link_app($conn, $newGuardianId, $appId, $cData);

                $conn->commit();

                $_SESSION['admission_created'] = [
                    'guardian_id'   => $newGuardianId,
                    'guardian_name' => $gData['name'],
                    'child_name'    => $cData['child_name'],
                    'email'         => $gData['email'],
                    'password'      => $gData['password'],
                ];
                unset($_SESSION['admission'][$appId]);

                header('Location: admission.php?page=created');
                exit;
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $isDup = $e->getCode() === '23000' || (($e->errorInfo[1] ?? 0) === 1062);
                $_SESSION['admission_msg'] = $isDup
                    ? 'Could not create: IC number, email, or birth certificate number already exists.'
                    : 'Database error: ' . $e->getMessage();
                header('Location: admission.php?page=check&app=' . $appId);
                exit;
            }
        }

        // Existing guardian: add child + link application + ensure account is active
        if ($action === 'add_child' && $app && $existingGuardian) {
            try {
                [$childData, $error] = read_and_validate_child($conn, $genders, null);
                if ($error !== '') {
                    $_SESSION['admission_msg'] = $error;
                    header('Location: admission.php?page=add&app=' . $appId);
                    exit;
                }

                $conn->beginTransaction();

                $gid = (int) $existingGuardian['user_id'];
                insert_child_and_link_app($conn, $gid, $appId, $childData);

                $reactivate = $conn->prepare("UPDATE users SET status = 'active' WHERE user_id = ? AND user_type = 'guardian'");
                $reactivate->execute([$gid]);

                $conn->commit();

                $_SESSION['admission_added_name'] = $childData['child_name'];
                header('Location: admission.php?page=profile&id=' . $gid . '&added=1');
                exit;
            } catch (PDOException $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $isDup = $e->getCode() === '23000' || (($e->errorInfo[1] ?? 0) === 1062);
                $_SESSION['admission_msg'] = $isDup
                    ? 'Could not save: that birth certificate number is already registered.'
                    : 'Database error: ' . $e->getMessage();
                header('Location: admission.php?page=add&app=' . $appId);
                exit;
            }
        }
    }

    // Load data for list or profile view
    try {
        if ($page === 'list') {
            $listStmt = $conn->query("
                SELECT a.application_id, a.reference_no, a.user_id, a.applicant_name,
                       a.applicant_ic, a.applicant_email, a.applicant_phone, a.child_name
                FROM application a
                WHERE a.status = 'passed'
                  AND a.child_id IS NULL
                  AND EXISTS (
                      SELECT 1 FROM interviews i
                      WHERE i.application_id = a.application_id
                        AND i.status = 'completed'
                        AND i.result = 'passed'
                  )
                ORDER BY a.submitted_at ASC
            ");
            foreach ($listStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $row['existing'] = find_existing_guardian($conn, $row);
                $readyList[] = $row;
            }
        } elseif ($page === 'profile' && $guardianId > 0) {
            $gStmt = $conn->prepare("
                SELECT u.user_id, u.full_name, u.ic_number, u.phone, u.email, u.status
                FROM guardians g
                JOIN users u ON g.user_id = u.user_id
                WHERE g.user_id = ? AND u.user_type = 'guardian'
            ");
            $gStmt->execute([$guardianId]);
            $guardian = $gStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($guardian) {
                $cStmt = $conn->prepare("
                    SELECT child_id, full_name, dob, residency_status
                    FROM children
                    WHERE user_id = ?
                    ORDER BY residency_status ASC, admission_date DESC, full_name ASC
                ");
                $cStmt->execute([$guardianId]);
                $guardianChildren = $cStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

if ($page === 'account' && $app && $existingGuardian) {
    header('Location: admission.php?page=add&app=' . $appId);
    exit;
}

if ($page === 'created') {
    $created = $_SESSION['admission_created'] ?? null;
    unset($_SESSION['admission_created']);
}

$added     = isset($_GET['added']);
$addedName = $_SESSION['admission_added_name'] ?? '';
unset($_SESSION['admission_added_name']);

$message = $_SESSION['admission_msg'] ?? '';
unset($_SESSION['admission_msg']);

$savedGuardian = ($appId > 0) ? ($_SESSION['admission'][$appId]['guardian'] ?? []) : [];
$savedChild    = ($appId > 0) ? ($_SESSION['admission'][$appId]['child'] ?? []) : [];

$gForm = [
    'name'     => $savedGuardian['name']     ?? ($app['applicant_name']  ?? ''),
    'ic'       => $savedGuardian['ic']       ?? ($app['applicant_ic']    ?? ''),
    'phone'    => $savedGuardian['phone']    ?? ($app['applicant_phone'] ?? ''),
    'email'    => $savedGuardian['email']    ?? ($app['applicant_email'] ?? ''),
    'address'  => $savedGuardian['address']  ?? '',
    'password' => DEFAULT_TEMP_PASSWORD,
];

$cForm = [
    'child_name'     => $savedChild['child_name']     ?? ($app['child_name']          ?? ''),
    'cert'           => $savedChild['cert']           ?? ($app['child_birth_cert_no'] ?? ''),
    'dob'            => $savedChild['dob']            ?? ($app['child_dob']           ?? ''),
    'gender'         => $savedChild['gender']         ?? strtolower($app['child_gender'] ?? ''),
    'relationship'   => $savedChild['relationship']   ?? '',
    'school'         => $savedChild['school']         ?? '',
    'level'          => $savedChild['level']          ?? '',
    'parent_status'  => $savedChild['parent_status']  ?? '',
    'admission_date' => $savedChild['admission_date'] ?? $admissionDate,
    'health'         => $savedChild['health']         ?? '',
];

$appRef = $app['reference_no'] ?? '';
$titles = [
    'list'    => ['Admissions', 'Register families who passed their interview.'],
    'account' => ['Create guardian account', 'Filled in from application ' . $appRef . '. Check against the IC.'],
    'child'   => ['Add the child', 'Details from the application are already filled in.'],
    'check'   => ['Check and create', 'Nothing is saved until you press Create account.'],
    'created' => ['Account created', 'Give these login details to the guardian now.'],
    'add'     => ['Add a child for ' . ($existingGuardian['full_name'] ?? 'guardian'), 'Filled in from application ' . $appRef . '. No new account needed.'],
    'profile' => ['Guardian profile', 'See this guardian’s children or admit another.'],
];

$steps = ['account' => 1, 'child' => 2, 'check' => 3];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission | PKAYIDJ OrphanCare</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?= time() ?>">
</head>

<body class="sd-body">
    <div class="sd adm">

        <?php staff_sidebar('Admission'); ?>

        <main class="sd-main ad">

            <!-- Temporary error message while testing (remove after it works) -->
            <?php if ($db_error !== ''): ?>
                <p style="color: red; padding: 10px 0;">
                    Database error: <?= e($db_error) ?>
                </p>
            <?php endif; ?>

            <h1><?= e($titles[$page][0]) ?></h1>
            <p class="ad-sub"><?= e($titles[$page][1]) ?></p>

            <?php if ($message !== ''): ?>
                <p class="ad-alert"><?= e($message) ?></p>
            <?php endif; ?>

            <?php if (isset($steps[$page])): ?>
                <ol class="ad-steps">
                    <?php foreach (['Guardian account', 'Child details', 'Check and create'] as $i => $label): ?>
                        <li class="<?= $i < $steps[$page] ? 'done' : '' ?> <?= $i + 1 === $steps[$page] ? 'now' : '' ?>"><?= ($i + 1) . '. ' . $label ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <?php if ($page === 'list'): ?>

                <section class="ad-card">
                    <h2>Ready to register</h2>
                    <label>Search by name, IC number or phone
                        <input type="search" id="search" placeholder="For example, 900215045124">
                    </label>

                    <?php if (!empty($readyList)): ?>
                        <?php foreach ($readyList as $row): ?>
                            <?php
                            $isExisting  = !empty($row['existing']);
                            $displayName = $isExisting ? $row['existing']['full_name'] : $row['applicant_name'];
                            $searchText  = $displayName . ' ' . $row['applicant_ic'] . ' ' . $row['applicant_phone'] . ' ' . ($row['child_name'] ?? '') . ' ' . $row['reference_no'];
                            $childLabel  = !empty($row['child_name']) ? $row['child_name'] : 'Child';
                            ?>
                            <div class="ad-row ad-family" data-search="<?= e($searchText) ?>">
                                <div>
                                    <strong><?= e($displayName) ?></strong>
                                    <span><?= e(($isExisting ? 'Existing guardian. New child: ' : 'New guardian. Child: ') . $childLabel . '. Application ' . $row['reference_no']) ?></span>
                                </div>
                                <a class="ad-btn blue" href="?page=<?= $isExisting ? 'add' : 'account' ?>&amp;app=<?= (int) $row['application_id'] ?>"><?= $isExisting ? 'Add child' : 'Create account' ?></a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="ad-muted">No families are waiting for registration right now.</p>
                    <?php endif; ?>

                    <p class="ad-muted" id="no-result" hidden>No family found.</p>
                </section>

            <?php elseif ($page === 'account' && $app): ?>

                <form method="post" action="?page=account&amp;app=<?= $appId ?>">
                    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                    <input type="hidden" name="action" value="save_account">
                    <section class="ad-card">
                        <h2>Guardian</h2>
                        <label>Full name <input name="name" maxlength="100" value="<?= e($gForm['name']) ?>" required></label>
                        <div class="ad-two">
                            <label>IC number <input name="ic" maxlength="14" placeholder="e.g. 900215045124" value="<?= e($gForm['ic']) ?>" required></label>
                            <label>Phone <input name="phone" maxlength="15" value="<?= e($gForm['phone']) ?>" required></label>
                        </div>
                        <label>Email (used to log in) <input type="email" name="email" maxlength="100" value="<?= e($gForm['email']) ?>" required></label>
                        <label>Address <input name="address" value="<?= e($gForm['address']) ?>" placeholder="House number, street, town, postcode"></label>
                    </section>
                    <section class="ad-card">
                        <h2>Temporary password</h2>
                        <div class="ad-password">
                            <label>Password <input id="password" name="password" value="<?= e($gForm['password']) ?>" readonly></label>
                        </div>
                        <p class="ad-muted">The guardian must change it at first login.</p>
                    </section>
                    <div class="ad-actions">
                        <a class="ad-btn" href="admission.php">Cancel</a>
                        <button class="ad-btn blue">Next: child details</button>
                    </div>
                </form>

            <?php elseif (($page === 'child' || $page === 'add') && $app): ?>

                <form method="post" enctype="multipart/form-data" action="?page=<?= e($page) ?>&amp;app=<?= $appId ?>">
                    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                    <input type="hidden" name="action" value="<?= $page === 'add' ? 'add_child' : 'save_child' ?>">
                    <section class="ad-card">
                        <h2>About the child</h2>
                        <label>Full name <input name="child_name" maxlength="100" value="<?= e($cForm['child_name']) ?>" required></label>
                        <div class="ad-two">
                            <label>Birth certificate number <input name="cert" maxlength="20" value="<?= e($cForm['cert']) ?>" required></label>
                            <label>Date of birth <input type="date" name="dob" value="<?= e($cForm['dob']) ?>" required></label>
                            <label>Gender
                                <select name="gender" required>
                                    <option value="">Select</option>
                                    <?php foreach ($genders as $val => $label): ?>
                                        <option value="<?= e($val) ?>" <?= $cForm['gender'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Relationship to guardian <input name="relationship" maxlength="50" value="<?= e($cForm['relationship']) ?>" placeholder="For example, mother"></label>
                        </div>
                    </section>
                    <section class="ad-card">
                        <h2>School, health and admission</h2>
                        <div class="ad-two">
                            <label>School name <input name="school" maxlength="150" value="<?= e($cForm['school']) ?>"></label>
                            <label>Education level
                                <select name="level">
                                    <option value="">Select</option>
                                    <?php foreach ($levels as $lvl): ?>
                                        <option value="<?= e($lvl) ?>" <?= $cForm['level'] === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Parent status
                                <select name="parent_status">
                                    <option value="">Select</option>
                                    <?php foreach ($parentStatuses as $ps): ?>
                                        <option value="<?= e($ps) ?>" <?= $cForm['parent_status'] === $ps ? 'selected' : '' ?>><?= e($ps) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Admission date <input type="date" name="admission_date" value="<?= e($cForm['admission_date']) ?>" required></label>
                        </div>
                        <label>Health notes <input name="health" value="<?= e($cForm['health']) ?>" placeholder="Allergies, medication, conditions"></label>
                        <div class="ad-photo">
                            <span id="photo-label">Child photo (optional)</span>
                            <input type="file" name="photo" accept="image/*" id="photo" hidden>
                            <button type="button" class="ad-btn" onclick="document.getElementById('photo').click()">Upload photo</button>
                        </div>
                    </section>
                    <div class="ad-actions">
                        <a class="ad-btn" href="<?= $page === 'add' ? 'admission.php' : '?page=account&amp;app=' . $appId ?>"><?= $page === 'add' ? 'Cancel' : 'Back' ?></a>
                        <button class="ad-btn blue"><?= $page === 'add' ? 'Save child' : 'Next: check details' ?></button>
                    </div>
                </form>

            <?php elseif ($page === 'check' && $app && !empty($savedGuardian) && !empty($savedChild)): ?>

                <section class="ad-card">
                    <h2>Guardian</h2>
                    <div class="ad-two ad-info">
                        <p>Full name <strong><?= e($savedGuardian['name']) ?></strong></p>
                        <p>IC number <strong><?= e($savedGuardian['ic']) ?></strong></p>
                        <p>Email <strong><?= e($savedGuardian['email']) ?></strong></p>
                        <p>Phone <strong><?= e($savedGuardian['phone'] !== '' ? $savedGuardian['phone'] : '-') ?></strong></p>
                    </div>
                    <a class="ad-btn" href="?page=account&amp;app=<?= $appId ?>">Edit guardian</a>
                </section>
                <section class="ad-card">
                    <h2>Child</h2>
                    <div class="ad-two ad-info">
                        <p>Full name <strong><?= e($savedChild['child_name']) ?></strong></p>
                        <p>Date of birth <strong><?= e(date('d/m/Y', strtotime($savedChild['dob']))) ?></strong></p>
                        <p>Birth certificate <strong><?= e($savedChild['cert']) ?></strong></p>
                        <p>Admission date <strong><?= e(date('d/m/Y', strtotime($savedChild['admission_date']))) ?></strong></p>
                    </div>
                    <a class="ad-btn" href="?page=child&amp;app=<?= $appId ?>">Edit child</a>
                </section>
                <form method="post" action="?page=check&amp;app=<?= $appId ?>" class="ad-actions">
                    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                    <input type="hidden" name="action" value="create_account">
                    <a class="ad-btn" href="?page=child&amp;app=<?= $appId ?>">Back</a>
                    <button class="ad-btn blue">Create account</button>
                </form>

            <?php elseif ($page === 'created'): ?>

                <?php if ($created): ?>
                    <p class="ad-alert"><?= e($created['guardian_name']) ?> is now a guardian, and <?= e($created['child_name']) ?> is added under their account.</p>
                    <section class="ad-card">
                        <h2>Login details</h2>
                        <div class="ad-two ad-info">
                            <p>Email <strong><?= e($created['email']) ?></strong></p>
                            <p>Temporary password <strong><?= e($created['password']) ?></strong></p>
                        </div>
                        <p class="ad-text">This is the default password. It must be changed at first login.</p>
                        <button type="button" class="ad-btn" id="copy">Copy details</button>
                        <button type="button" class="ad-btn" id="download">Download login slip</button>
                    </section>
                    <div class="ad-actions">
                        <a class="ad-btn" href="admission.php">Back to admissions</a>
                        <a class="ad-btn blue" href="?page=profile&amp;id=<?= (int) $created['guardian_id'] ?>">Open guardian profile</a>
                    </div>
                <?php else: ?>
                    <section class="ad-card">
                        <p class="ad-muted">No new login slip to display. Temporary passwords are shown only once right after creating an account.</p>
                        <a class="ad-btn blue" href="admission.php">Back to admissions</a>
                    </section>
                <?php endif; ?>

            <?php elseif ($page === 'profile' && $guardian): ?>

                <?php if ($added): ?>
                    <p class="ad-alert"><?= e($addedName !== '' ? $addedName : 'The child') ?> has been added. The login stays the same.</p>
                <?php endif; ?>
                <section class="ad-card">
                    <h2><?= e($guardian['full_name']) ?></h2>
                    <div class="ad-two ad-info">
                        <p>IC number <strong><?= e($guardian['ic_number']) ?></strong></p>
                        <p>Phone <strong><?= e($guardian['phone'] ?? '-') ?></strong></p>
                        <p>Email <strong><?= e($guardian['email']) ?></strong></p>
                        <p>Account <strong><?= e(($guardian['status'] ?? 'active') === 'active' ? 'Active' : 'Deactivated') ?></strong></p>
                    </div>
                </section>
                <section class="ad-card">
                    <h2>Children</h2>
                    <?php if (!empty($guardianChildren)): ?>
                        <?php foreach ($guardianChildren as $c): ?>
                            <?php
                            $dobText    = !empty($c['dob']) ? date('d/m/Y', strtotime($c['dob'])) : '-';
                            $statusText = ($c['residency_status'] ?? 'current') === 'current' ? 'Current resident' : 'Left the orphanage';
                            $justAdded  = $added && $addedName !== '' && $c['full_name'] === $addedName;
                            ?>
                            <div class="ad-row">
                                <div>
                                    <strong><?= e($c['full_name']) ?></strong>
                                    <span>Born <?= e($dobText) ?>. <?= e($statusText) ?>.<?= $justAdded ? ' Just added' : '' ?></span>
                                </div>
                                <a class="ad-btn" href="guardians.php?id=<?= (int) $guardian['user_id'] ?>">View</a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="ad-muted">No children linked to this guardian yet.</p>
                    <?php endif; ?>
                </section>

            <?php else: ?>

                <section class="ad-card">
                    <p class="ad-muted">Please return to the admissions list to select an application or guardian.</p>
                    <a class="ad-btn blue" href="admission.php">Back to admissions</a>
                </section>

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

        const photo = document.getElementById('photo');
        if (photo) {
            photo.onchange = () => {
                const label = document.getElementById('photo-label');
                if (photo.files.length > 0 && label) {
                    label.textContent = photo.files[0].name;
                }
            };
        }

        const copy = document.getElementById('copy');
        if (copy) {
            const slip = <?= json_encode($created ? ('Email: ' . $created['email'] . "\nTemporary password: " . $created['password']) : '', JSON_HEX_TAG) ?>;
            copy.onclick = () => navigator.clipboard.writeText(slip).then(() => copy.textContent = 'Copied');
            document.getElementById('download').onclick = () => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(new Blob([slip], {
                    type: 'text/plain'
                }));
                a.download = 'login-slip.txt';
                a.click();
            };
        }
    </script>
</body>

</html>