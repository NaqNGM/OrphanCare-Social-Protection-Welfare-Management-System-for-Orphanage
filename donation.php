<?php

require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/alert.php';

$user_id = $_SESSION['user_id'] ?? '';
$role = get_user_role();

if (isset($_POST['donate_btn'])) {
    // Retrieve donation information
    $amount = $_POST['donation_amount'] ?? '';
    $name = $_POST['donor_name'] ?? '';
    $email = $_POST['donor_email'] ?? '';
    $phone = $_POST['donor_phone'] ?? '';
    $bank = $_POST['bank'] ?? '';
    $consent = $_POST['privacy_policy'] ?? '0';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation | PKAYIDJ OrphanCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="css/user_style.css?v=<?php echo time(); ?>">
</head>

<body>

    <?php require_once __DIR__ . '/components/header.php'; ?>

    <main>

        <section class="donation-hero text-white py-5">
            <div class="container">
                <div class="row align-items-center">

                    <div class="col-md-8">
                        <!-- Donation introduction -->
                        <h1 class="display-4 fw-bold">A small gift can make a lasting difference</h1>
                        <p>Your generosity helps provide care, education and a brighter future for our children.</p>
                    </div>

                    <div class="col-md-4">
                        <div class="bg-warning text-dark rounded-3 p-4 text-center">
                            <!-- QR card content -->
                            <h4>Scan to Donate </h4>
                            <img src="image/donation_qr.png" class="img-fluid rounded bg-white p-2 mb-3"
                                width="200" alt="PKAYIDJ QR Code">
                            <p>Point your camera towards the QR Code to open the Google Forms</p>
                            <a class="btn btn-dark w-100" href="https://docs.google.com/forms/d/e/1FAIpQLSch0i4kISs3u6zv0V91MUXYCfwEsi2HkOvYzckcDI8AcgYOKg/viewform?usp=dialog" target="_blank"
                                rel="noopener noreferrer">Open Donation Form</a>

                        </div>
                    </div>

                </div>
            </div>
        </section>

        <section class="donation-payment py-5">
            <div class="container">

                <div class="text-center mb-4">
                    <span class="badge rounded-pill bg-dark text-warning">
                        DONATION FORM
                    </span>
                </div>

                <div class="row justify-content-center">
                    <div class="col-12 col-md-8 col-lg-6">
                        <div class="card shadow-sm p-4">

                            <small>GIVE ONCE. MAKE A DIFFERENCE.</small>

                            <h2>Support our community</h2>

                            <p class="text-muted">
                                Donate directly with FPX online banking.
                            </p>

                            <hr>

                            <form method="post">

                                <!-- 01 Your donation amount -->
                                <div class="mb-4">
                                    <h5>01 — Your donation amount</h5>

                                    <div class="input-group">
                                        <span class="input-group-text">RM</span>

                                        <input type="number" class="form-control" name="donation_amount"
                                            placeholder="0.00" min="0.01" step="0.01" required>

                                    </div>

                                    <small class="text-muted">
                                        Enter your own amount in Malaysian Ringgit (RM).
                                    </small>
                                </div>

                                <!-- 02 Your details -->
                                <div class="mb-4">
                                    <h5>02 — Your details</h5>

                                    <div class="mb-3">
                                        <label for="donor_name" class="form-label">Full name</label>

                                        <input type="text" class="form-control"
                                            id="donor_name" name="donor_name"
                                            placeholder="Name as per your bank account" required>
                                    </div>

                                    <!-- Email and phone number -->
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <!-- Email input -->
                                            <label for="donor_email" class="form-label">Email</label>

                                            <input type="email" class="form-control"
                                                id="donor_email" name="donor_email" required>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <!-- Phone input -->
                                            <label for="donor_phone" class="form-label">Phone Number</label>

                                            <input type="tel" class="form-control"
                                                id="donor_phone" name="donor_phone"
                                                placeholder="012 345 6789">
                                        </div>
                                        <small class="text-muted">
                                            We'll use your email to send your donation confirmation.
                                        </small>
                                    </div>

                                </div>

                                <!-- 03 Pay with FPX -->
                                <div class="mb-4">
                                    <h5>03 — Pay with FPX</h5>

                                    <label for="bank" class="form-label">Your bank</label>

                                    <select class="form-select" id="bank" name="bank" required>
                                        <option value="" selected disabled>Select your bank</option>

                                        <!-- Bank options -->
                                        <option value="maybank">Maybank</option>
                                        <option value="cimb">CIMB Bank</option>
                                        <option value="rhb">RHB</option>
                                        <option value="bank_islam">Bank Islam</option>
                                        <option value="public_bank">Public Bank</option>
                                        <option value="bank_rakyat">Bank Rakyat</option>
                                        <option value="hong_leong">Hong Leong Bank</option>
                                        <option value="bsn">BSN</option>

                                    </select>

                                    <div class="form-check mt-3 mb-4">

                                        <!-- Checkbox input -->
                                        <input type="checkbox" class="form-check-input"
                                            id="privacy_policy" name="privacy_policy"
                                            value="1" required>

                                        <!-- Checkbox label -->
                                        <label class="form-check-label" for="privacy_policy">
                                            I agree to the Privacy Policy and consent to my details being used to process this donation and send a confirmation.
                                        </label>

                                    </div>

                                </div>

                                <button type="submit" class="btn btn-warning w-100 py-3 fw-bold" name="donate_btn">Continue to FPX payment</button>

                            </form>

                        </div>
                    </div>
                </div>

            </div>
        </section>

    </main>

    <?php require_once __DIR__ . '/components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>

</body>

</html>