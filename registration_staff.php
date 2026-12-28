<?php
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/alert.php';
if (file_exists(__DIR__ . '/components/functions.php')) {
    require_once __DIR__ . '/components/functions.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = function_exists('get_user_role') ? (string) get_user_role() : (string) ($_SESSION['role'] ?? '');
if ($role !== '' && !in_array(strtolower($role), ['staff', 'admin'], true)) {
    http_response_code(403);
    exit('Akses staf sahaja.');
}

$ref = trim($_GET['ref'] ?? '');
$appId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$errors = [];
$flashMessage = '';

// 1. Handle staff Approve / Reject action (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $remarks = trim($_POST['staff_remarks'] ?? '');
    $postId = (int) ($_POST['application_id'] ?? 0);

    if (!in_array($action, ['approved', 'rejected'], true) || $postId <= 0) {
        $errors[] = 'Tindakan atau ID permohonan tidak sah.';
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE application
                SET status = :status,
                    staff_remarks = :staff_remarks,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':status' => $action,
                ':staff_remarks' => $remarks !== '' ? $remarks : null,
                ':id' => $postId,
            ]);

            $flashMessage = $action === 'approved'
                ? 'Permohonan telah diluluskan.'
                : 'Permohonan telah ditolak.';
            $appId = $postId;
        } catch (Throwable $e) {
            $errors[] = 'Gagal mengemas kini status: ' . $e->getMessage();
        }
    }
}

// 2. Fetch application + sambungkan dgn record budak yg dah ada
$record = null;
try {
    if ($appId > 0) {
        $stmt = $conn->prepare("
            SELECT a.*,
                   c.full_name AS child_full_name,
                   c.birth_certificate_no AS child_bc_no,
                   c.dob AS child_dob_db,
                   c.gender AS child_gender_db,
                   c.health_notes,
                   c.photo_path,
                   c.relationship_to_guardian
            FROM application a
            LEFT JOIN children c ON c.id = a.child_id
            WHERE a.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $appId]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } elseif ($ref !== '') {
        $stmt = $conn->prepare("
            SELECT a.*,
                   c.full_name AS child_full_name,
                   c.birth_certificate_no AS child_bc_no,
                   c.dob AS child_dob_db,
                   c.gender AS child_gender_db,
                   c.health_notes,
                   c.photo_path,
                   c.relationship_to_guardian
            FROM application a
            LEFT JOIN children c ON c.id = a.child_id
            WHERE a.reference_no = :ref
            LIMIT 1
        ");
        $stmt->execute([':ref' => $ref]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } else {
        // Fallback: latest pending/submitted record for staff queue
        $stmt = $conn->query("
            SELECT a.*,
                   c.full_name AS child_full_name,
                   c.birth_certificate_no AS child_bc_no,
                   c.dob AS child_dob_db,
                   c.gender AS child_gender_db,
                   c.health_notes,
                   c.photo_path,
                   c.relationship_to_guardian
            FROM application a
            LEFT JOIN children c ON c.id = a.child_id
            ORDER BY a.id DESC
            LIMIT 1
        ");
        $record = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Throwable $e) {
    $errors[] = 'Gagal memuatkan rekod permohonan: ' . $e->getMessage();
}

$remarksData = [];
if (!empty($record['staff_remarks'])) {
    $decoded = json_decode($record['staff_remarks'], true);
    if (is_array($decoded)) {
        $remarksData = $decoded;
    }
}

$healthData = [];
if (!empty($record['health_notes'])) {
    $decodedHealth = json_decode($record['health_notes'], true);
    if (is_array($decodedHealth)) {
        $healthData = $decodedHealth;
    }
}

$e = static fn($v): string => htmlspecialchars((string) ($v ?? '-'), ENT_QUOTES, 'UTF-8');
$status = strtolower((string) ($record['status'] ?? 'pending'));
?>

<!-- this code for registration result for staff only (anis') -->
<!DOCTYPE html>
<html lang="mel">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=0.10">
    <title>PKAYIDJ OrphanCare</title>
    <link rel="stylesheet" href="registration_staff_style.css">
</head>

<body>
    <div id="wrapper">
        <header>
            <a href="home.html" class="logo-link">
                <svg class="logo" width="190" height="60" viewbox="0 0 190 60">
                    <title>PKAYIDJ OrphanCare Logo</title>
                    <circle cx="30" cy="30" r="27" fill="seagreen" stroke="#14532d" stroke-width="3" />
                </svg>
            </a>
            
            <nav>
                <ul>
                    <li><a href="home.html">Papan Utama</a></li>
                    <li><a href="registration.html">Permohonan</a></li>
                    <li><a href="appointment.html">Temu Janji</a></li>
                    <li><a href="slotAppointment.html">Slot Temu Janji</a></li>
                    <li><a href="donation.html">Sumbangan</a></li>
                    <li><a href="campaign.html">Kempen Semasa</a></li>
                    <li><a href="announcements.html">Pengumuman</a></li>
                    <li><a href="qualifications.html">Syarat & Kelayakan</a></li>
                    <li><a href="notifications.html">Notifikasi</a></li>
                </ul>
            </nav>
        </header>
    </div>
</body>

<main>
    <header>
        <h1 class="center">Borang Pendaftaran Maklumat Pelajar</h1>
        <h2 id="pageHeading">Permohonan Pendaftaran</h2>
        <p id="refSearch">RUJUKAN: -</p>
    </header>

    <section>
        <p>
            <strong>RUJUKAN:</strong>
            <span id="refCode">APP-0001 / PKAYIDJ-2026</span>
            <span id="approveBadge" hidden> - Diluluskan</span>
            <span id="rejectBadge" hidden> - Ditolak</span>
        </p>
        <button type="button" id="approveBtn">Luluskan Pendaftaran</button>
        <button type="button" id="rejectBtn">Menolak Permohonan</button>
    </section>

    <p class="center">
        <a href="#biodatapelajar">Biodata Pelajar</a>
        <a href="#ibubapapenjaga">Ibu / Bapa / Penjaga</a>
        <a href="#tanggungan">Tanggungan</a>
        <a href="#laporankesihatan">Laporan Kesihatan</a>
    </p>

    <hr>

    <section>
        <h2>Seksyen A: Biodata Pelajar</h2>
        <p>Maklumat asas peribadi dan status kelahiran</p>
        
        <div id="passportSlot">Tiada Gambar</div>
        <table border="1" cellpadding="6">

            <h3 id="biodatapelajar">Biodata Pelajar</h3>
            <ol class="orderedList">
                <tr>
                    <th>Nama Penuh</th>
                    <td id="r_fname">-</td>
                </tr>
                <tr>
                    <th>No. Kad Pengenalan</th>
                    <td id="r_icno">-</td>
                </tr>
                <tr>
                    <th>Tarikh Lahir</th>
                    <td id="r_birthday">-</td>
                </tr>
                <tr>
                    <th>Bangsa</th>
                    <td id="r_races">-</td>
                </tr>
                <tr>
                    <th>Tempat Lahir</th>
                    <td id="r_locbirth">-</td>
                </tr>
                <tr>
                    <th>Agama</th>
                    <td id="r_religion">-</td>
                </tr>
                <tr>
                    <th>Alamat Kediaman Tetap</th>
                    <td id="r_address">-</td>
                </tr>
                <tr>
                    <th>No. Telefon Rumah / Bimbit</th>
                    <td id="r_phones">-</td>
                </tr>
                <tr>
                    <th>Kedudukan &amp; Penjaga Sekarang</th>
                    <td id="r_family">-</td>
                </tr>
                <tr>
                    <th>No. Sijil Lahir</th>
                    <td>
                        <span id="r_nosijil">-</span>
                        (<a href="#" id="downloadJsonLink">Simpan JSON</a>)
                    </td>
                </tr>
        </table>
    </section>

    <hr>

    <section>
        <h2>Seksyen B: Butiran Ibu / Bapa / Penjaga</h2>
        <p>Maklumat penjaga pertama dan penjaga kedua</p>
        <table border="1" cellpadding="6">

            <h3 id="ibubapapenjaga">Ibu / Bapa / Penjaga</h3>
            <ol class="orderedList">
                <tr>
                    <th>Penjaga Pertama</th>
                    <td>
                        <strong id="r_g1_nama">-</strong><br>
                        <span id="r_g1_meta">-</span>
                    </td>
                </tr>
                <tr>
                    <th>Penjaga Ke-2</th>
                    <td>
                        <strong id="r_g2_nama">-</strong><br>
                        <span id="r_g2_meta">-</span>
                    </td>
                </tr>
                <tr>
                    <th>Lampiran Dokumen Penjaga</th>
                    <td id="r_guardian_doc">Tiada fail</td>
                </tr>
        </table>
    </section>

    <hr>

    <section>
        <h2>Seksyen C: Tanggungan Bawah 18 Tahun</h2>
        <p>Senarai anak/tanggungan yang direkodkan</p>
        <table border="1" cellpadding="6">

            <h3 id="tanggungan">Tanggungan</h3>
            <ol class="orderedList">
                <thead>
                    <tr>
                        <th>Bil.</th>
                        <th>Nama Tanggungan</th>
                        <th>No. MyKid / KP</th>
                        <th>Tahun / Ting.</th>
                        <th>Sekolah</th>
                    </tr>
                </thead>
                <tbody id="r_dependents"></tbody>
        </table>
    </section>

    <hr>

    <section>
        <h2>Seksyen D: Laporan Kesihatan Pelajar</h2>
        <p>Status saringan penyakit dan rekod kesihatan</p>
        <table border="1" cellpadding="6">

            <h3 id="laporankesihatan">Laporan Kesihatan</h3>
            <ol class="orderedList">
                <tbody id="r_health_grid"></tbody>
        </table>
        <p id="r_health_doc">Rekod kesihatan KKM: Tiada fail</p>
    </section>

    <hr>

    <div>
        
        <button type="button" onclick="window.print()">Cetak / PDF</button>
    </div>
</main>

<script src="registration_staff.js" defer></script>

</body>

</html>
