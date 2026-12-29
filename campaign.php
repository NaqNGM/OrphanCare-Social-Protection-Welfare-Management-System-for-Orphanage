<?php
require_once __DIR__ . '/components/auth.php';      // session_start() ada dalam ni
require_once __DIR__ . '/components/connect.php';   // bagi $conn
require_once __DIR__ . '/components/functions.php'; // staff_sidebar()

if (($_SESSION['user_type'] ?? '') !== 'staff') {
    header('Location: login.php');
    exit;
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function esc($v)
{
    return htmlspecialchars((string) $v);
}

$list = $conn->query('SELECT campaign_id, campaign_title FROM campaigns ORDER BY created_at DESC')->fetchAll();
$new = isset($_GET['new']) || !$list;
$id = $_GET['id'] ?? ($list[0]['campaign_id'] ?? '');
$stmt = $conn->prepare("SELECT c.*, u.full_name AS creator_name,
    (SELECT COUNT(DISTINCT d.donor_id) FROM donations d
     WHERE d.campaign_id = c.campaign_id AND d.payment_status = 'success') AS donor_count
    FROM campaigns c LEFT JOIN users u ON c.created_by = u.user_id
    WHERE c.campaign_id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch();
if ($new) {
    $id = '';
    $c = [
        'campaign_id' => '(automatik)',
        'campaign_title' => '',
        'descriptions' => '',
        'target_amount' => '',
        'raised_amount' => 0,
        'donor_count' => 0,
        'start_date' => '',
        'end_date' => '',
        'banner_image_path' => null,
        'creator_name' => $_SESSION['user_name'] ?? '-',
        'created_at' => null,
    ];
} elseif (!$c) {
    exit('Kempen tidak dijumpai.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        exit('Permintaan tidak sah. Sila muat semula halaman.');
    }
    foreach (['campaign_title', 'descriptions', 'target_amount', 'start_date', 'end_date'] as $f) {
        $c[$f] = trim($_POST[$f] ?? '');
    }

    if ($c['campaign_title'] === '' || $c['descriptions'] === '') {
        $error = 'Tajuk dan penerangan diperlukan.';
    } elseif (!is_numeric($c['target_amount']) || $c['target_amount'] < 0) {
        $error = 'Jumlah sasaran tidak sah.';
    } elseif ($c['start_date'] === '' || $c['end_date'] < $c['start_date']) {
        $error = 'Sila semak tarikh kempen.';
    }

    if (($_POST['action'] ?? '') === 'remove') {
        $c['banner_image_path'] = null;
    } elseif (!$error && ($_FILES['banner']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $file = $_FILES['banner'];
        $type = $file['error'] === UPLOAD_ERR_OK ? mime_content_type($file['tmp_name']) : '';

        if (!isset($types[$type]) || $file['size'] > 2 * 1024 * 1024) {
            $error = 'Gambar mestilah JPG, PNG atau WEBP bersaiz bawah 2 MB.';
        } else {
            if (!is_dir(__DIR__ . '/uploads')) {
                mkdir(__DIR__ . '/uploads', 0755);
            }
            $path = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $types[$type];
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) {
                $c['banner_image_path'] = $path;
            } else {
                $error = 'Gagal dimuat naik.';
            }
        }
    }

    if (!$error) {
        if ($new) {
            $today = date('Y-m-d');
            $status = $c['start_date'] > $today ? 'upcoming' : ($c['end_date'] < $today ? 'completed' : 'active');
            $conn->prepare('INSERT INTO campaigns (created_by, campaign_title, descriptions, target_amount, start_date, end_date, banner_image_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$_SESSION['user_id'], $c['campaign_title'], $c['descriptions'], $c['target_amount'], $c['start_date'], $c['end_date'], $c['banner_image_path'], $status]);
            $id = $conn->lastInsertId();
        } else {
            $conn->prepare('UPDATE campaigns SET campaign_title = ?, descriptions = ?, target_amount = ?, start_date = ?, end_date = ?, banner_image_path = ? WHERE campaign_id = ?')
                ->execute([$c['campaign_title'], $c['descriptions'], $c['target_amount'], $c['start_date'], $c['end_date'], $c['banner_image_path'], $id]);
        }
        header('Location: ' . basename($_SERVER['PHP_SELF']) . '?saved=1&id=' . urlencode($id));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sunting Butiran Kempen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css">
</head>

<body class="sd-body">
    <div class="sd">
        <?php staff_sidebar('Campaigns'); ?>

        <main class="sd-main">
            <form id="switch" method="get"></form>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= esc($error) ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= esc($_SESSION['csrf']) ?>">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <h1 class="h3 fw-bold mb-0">Sunting Butiran Kempen</h1>
                    <?php $saved = isset($_GET['saved']) && !$error; ?>
                    <button type="submit" class="btn <?= $saved ? 'btn-light border' : 'btn-warning' ?> fw-semibold"><i class="bi bi-check-circle-fill"></i> <?= $saved ? 'Perubahan Disimpan' : 'Simpan Perubahan' ?></button>
                </div>

                <?php if ($saved): ?>
                    <div class="alert alert-success d-flex align-items-center gap-3" role="status">
                        <i class="bi bi-check-circle-fill fs-3"></i>
                        <div>
                            <div class="fw-bold">Perubahan berjaya disimpan</div>
                            <div class="small">Perubahan kepada <?= esc($c['campaign_title']) ?> telah disimpan.</div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card card-body border-0 shadow-sm mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <label for="initiative" class="small text-secondary text-uppercase text-nowrap">Kempen aktif:</label>
                            <select id="initiative" name="id" form="switch" onchange="this.form.submit()" class="form-select form-select-sm text-bg-dark">
                                <?php if ($new): ?>
                                    <option value="" selected>Kempen baharu</option>
                                <?php endif; ?>
                                <?php foreach ($list as $item): ?>
                                    <option value="<?= esc($item['campaign_id']) ?>" <?= (string) $item['campaign_id'] === (string) $id ? 'selected' : '' ?>><?= esc($item['campaign_title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <a href="?new=1" class="small text-decoration-none"><i class="bi bi-plus-circle"></i> Cipta Kempen Baharu</a>
                    </div>
                </div>

                <!-- Core information -->
                <section class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Maklumat Utama Kempen</h2>
                        <div class="row g-3 bg-primary-subtle rounded small mx-0 mb-3 pb-3">
                            <div class="col-sm-4">
                                <div class="text-secondary">ID KEMPEN</div>
                                <strong><?= esc($c['campaign_id']) ?></strong>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-secondary">DICIPTA OLEH</div>
                                <?= esc($c['creator_name']) ?>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-secondary">TARIKH DIDAFTARKAN</div>
                                <?= $c['created_at'] ? date('d M Y • h:i A', strtotime($c['created_at'])) : '-' ?>
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label for="title" class="form-label small fw-semibold">Tajuk Kempen <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-pencil-square"></i></span>
                                    <input id="title" name="campaign_title" class="form-control bg-light" value="<?= esc($c['campaign_title']) ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <label for="description" class="form-label small fw-semibold">Penerangan Terperinci <span class="text-danger">*</span></label>
                            <span class="small text-secondary">Format Markdown disokong</span>
                        </div>
                        <div class="bg-primary-subtle rounded-top p-1">
                            <button type="button" class="btn btn-sm" aria-label="Tebal"><i class="bi bi-type-bold"></i></button>
                            <button type="button" class="btn btn-sm" aria-label="Condong"><i class="bi bi-type-italic"></i></button>
                            <button type="button" class="btn btn-sm" aria-label="Senarai bulet"><i class="bi bi-list-ul"></i></button>
                            <button type="button" class="btn btn-sm" aria-label="Senarai bernombor"><i class="bi bi-list-ol"></i></button>
                            <button type="button" class="btn btn-sm" aria-label="Pautan"><i class="bi bi-link-45deg"></i></button>
                            <button type="button" class="btn btn-sm" aria-label="Petikan"><i class="bi bi-quote"></i></button>
                        </div>
                        <textarea id="description" name="descriptions" class="form-control bg-light rounded-top-0" rows="4" required><?= esc($c['descriptions']) ?></textarea>
                    </div>
                </section>

                <!-- Financial -->
                <section class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Sasaran Kewangan & Kutipan</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="target" class="form-label small fw-semibold">Sasaran Kutipan</label>
                                <div class="input-group">
                                    <span class="input-group-text">RM</span>
                                    <input type="number" step="0.01" min="0" id="target" name="target_amount" class="form-control bg-light fw-bold" value="<?= esc($c['target_amount']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="raised" class="form-label small fw-semibold">Jumlah Terkumpul</label>
                                <div class="input-group">
                                    <span class="input-group-text">RM</span>
                                    <input id="raised" class="form-control bg-light fw-bold" value="<?= number_format((float) ($c['raised_amount'] ?? 0), 2) ?>" readonly>
                                    <span class="input-group-text small"><i class="bi bi-people me-1"></i> <?= (int) ($c['donor_count'] ?? 0) ?> Penderma</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Banner -->
                <section class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <h2 class="h5">Gambar Sepanduk</h2>
                            <span class="small text-secondary">Grafik Utama Kad Kempen</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <?php if ($c['banner_image_path']): ?>
                                    <img src="<?= esc($c['banner_image_path']) ?>" alt="Sepanduk kempen" class="img-fluid rounded">
                                <?php else: ?>
                                    <div class="bg-light border rounded p-5 text-center text-secondary">Tiada gambar sepanduk</div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <h3 class="h6 fw-bold">Paparan Visual Aktif</h3>
                                <p class="small text-secondary">Sepanduk ini mewakili kempen di halaman utama, portal mudah alih dan resit derma PDF.</p>
                                <div class="bg-primary-subtle rounded small p-2 mb-3 text-break"><?= esc($c['banner_image_path'] ?: '-') ?></div>
                                <label for="banner" class="form-label small fw-semibold"><i class="bi bi-upload"></i> Ganti Gambar</label>
                                <input type="file" id="banner" name="banner" class="form-control form-control-sm mb-2" accept="image/*">
                                <button type="submit" name="action" value="remove" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Buang</button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Schedule -->
                <section class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Jadual & Tempoh Kempen</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="start" class="form-label small fw-semibold">Tarikh Mula</label>
                                <input type="date" id="start" name="start_date" class="form-control bg-light" value="<?= esc($c['start_date']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="end" class="form-label small fw-semibold">Tarikh Tamat</label>
                                <input type="date" id="end" name="end_date" class="form-control bg-light" value="<?= esc($c['end_date']) ?>" required>
                            </div>
                        </div>
                    </div>
                </section>
            </form>
        </main>
    </div>
</body>

</html>
