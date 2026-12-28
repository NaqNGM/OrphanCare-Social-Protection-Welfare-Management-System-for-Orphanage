<?php
session_start();
require_once __DIR__ . '/components/connect.php'; // bagi $conn

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$error = '';
$invalid = false;
$email = $_COOKIE['remember_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        try {
            $stmt = $conn->prepare("SELECT user_id, full_name, password_hash, user_type FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_type'] = $user['user_type'];

                setcookie('remember_email', isset($_POST['remember']) ? $email : '', [
                    'expires' => isset($_POST['remember']) ? time() + 60 * 60 * 24 * 30 : time() - 3600,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);

                header('Location: ' . ($user['user_type'] === 'staff' ? 'staff_dashboard.php' : 'guardian_dashboard.php'));
                exit;
            }
            $error = 'Incorrect email or password.';
            $invalid = true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Something went wrong. Please try again later.';
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | Pkayidj</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>

<body class="bg-dark d-flex align-items-center min-vh-100 p-3">
    <main class="card border-0 rounded-4 mx-auto w-100" style="max-width: 500px;">
        <div class="card-body p-4 p-sm-5">
            <p class="small fw-semibold text-primary-emphasis"><i class="bi bi-unlock me-1"></i> AKAUN PKAYIDJ ANDA</p>
            <h1 class="fw-bold">SELAMAT DATANG</h1>
            <p class="text-secondary mb-4">Log masuk untuk meneruskan perjalanan anda bersama kami.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger small" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                <label for="email" class="form-label small fw-semibold">Alamat e-mel</label>
                <div class="input-group input-group-lg mb-3">
                    <span class="input-group-text bg-white"><i class="bi bi-envelope"></i></span>
                    <input type="email" class="form-control fs-6 <?= $invalid ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="Masukkan alamat e-mel anda" autocomplete="email" required>
                </div>

                <label for="password" class="form-label small fw-semibold">Kata laluan</label>
                <div class="input-group input-group-lg mb-3">
                    <span class="input-group-text bg-white"><i class="bi bi-unlock"></i></span>
                    <input type="password" class="form-control fs-6 <?= $invalid ? 'is-invalid' : '' ?>" id="password" name="password" placeholder="Masukkan kata laluan anda" autocomplete="current-password" required>
                    <button type="button" class="btn btn-outline-secondary" id="toggle" aria-label="Show password"><i class="bi bi-eye"></i></button>
                </div>

                <div class="d-flex justify-content-between small mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" <?= isset($_COOKIE['remember_email']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>
                    <a href="#" class="fw-semibold text-decoration-none">Lupa kata laluan?</a>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 fs-6 fw-semibold">Log masuk <i class="bi bi-arrow-right ms-1"></i></button>
            </form>

            <p class="text-center text-secondary small mt-4 mb-0"><i class="bi bi-shield-check me-1"></i> Maklumat peribadi anda kekal terlindung.</p>
        </div>
    </main>

    <script>
        const input = document.getElementById('password');
        const toggle = document.getElementById('toggle');
        toggle.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    </script>
</body>

</html>
