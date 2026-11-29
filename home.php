<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/alert.php';

$user_id = $_SESSION['user_id'] ?? '';
$role = get_user_role();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | PKAYIDJ OrphanCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="css/user_style.css?v=<?php echo time(); ?>">
</head>

<body>

    <?php require_once __DIR__ . '/components/header.php'; ?>

    <!-- Homepage content -->

    <?php require_once __DIR__ . '/components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>

</body>

</html>