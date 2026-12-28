<?php

require_once __DIR__ . '/../components/auth.php';
require_once __DIR__ . '/../components/connect.php';
require_once __DIR__ . '/../components/functions.php';

// Get donation ID from URL
$donationId = $_GET['id'] ?? '';

if (!ctype_digit((string)$donationId) || (int)$donationId <= 0) {
    header('Location: donation_staff.php');
    exit;
}

// Retrieve selected donation
try {
    $donationSql = "SELECT
                        d.*,
                        dn.donor_name,
                        dn.phone,
                        dn.email,
                        dn.address,
                        c.campaign_title
                    FROM donations d
                    LEFT JOIN donors dn ON d.donor_id = dn.donor_id
                    LEFT JOIN campaigns c ON d.campaign_id = c.campaign_id
                    WHERE d.donation_id = :donation_id
                    LIMIT 1";

    $donationStmt = $conn->prepare($donationSql);
    $donationStmt->execute([
        'donation_id' => (int)$donationId
    ]);

    $donation = $donationStmt->fetch(PDO::FETCH_ASSOC);

    if (!$donation) {
        header('Location: donation_staff.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Donation details error: " . $e->getMessage());
    header('Location: donation_staff.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donation Details | PKAYIDJ OrphanCare</title>
    <link rel="stylesheet" href="../css/user_style.css?v=<?php echo time(); ?>">
</head>

<body class="sd-body">

    <div class="sd">

        <?php staff_sidebar('Donations'); ?>

        <main class="sd-main">

            <header class="sd-top">
                <div>
                    <h1>Donation Details</h1>
                    <p>View detailed information about this donation.</p>
                </div>
            </header>

            <section class="sd-content">

                <div class="sd-table-section">

                    <div class="sd-section-heading">
                        <h2>Donation Information</h2>
                        <p>Receipt No: <?php echo htmlspecialchars($donation['receipt_no'] ?? '-'); ?></p>
                    </div>

                    <table class="sd-table">

                        <tbody>

                            <tr>
                                <th>Donor Name</th>
                                <td><?php echo htmlspecialchars($donation['donor_name'] ?? 'Unknown'); ?></td>
                            </tr>

                            <tr>
                                <th>Phone</th>
                                <td><?php echo htmlspecialchars($donation['phone'] ?? '-'); ?></td>
                            </tr>

                            <tr>
                                <th>Email</th>
                                <td><?php echo htmlspecialchars($donation['email'] ?? '-'); ?></td>
                            </tr>

                            <tr>
                                <th>Address</th>
                                <td><?php echo htmlspecialchars($donation['address'] ?? '-'); ?></td>
                            </tr>

                            <tr>
                                <th>Campaign</th>
                                <td><?php echo htmlspecialchars($donation['campaign_title'] ?? '-'); ?></td>
                            </tr>

                            <tr>
                                <th>Amount</th>
                                <td>RM <?php echo number_format((float)$donation['amount'], 2); ?></td>
                            </tr>

                            <tr>
                                <th>Payment Method</th>
                                <td><?php echo htmlspecialchars($donation['payment_method'] ?? '-'); ?></td>
                            </tr>

                            <tr>
                                <th>Payment Status</th>
                                <td><?php echo htmlspecialchars(ucfirst($donation['payment_status'])); ?></td>
                            </tr>

                            <tr>
                                <th>Donation Date</th>
                                <td><?php echo date('d M Y, h:i A', strtotime($donation['donation_date'])); ?></td>
                            </tr>

                            <tr>
                                <th>Transaction Reference</th>
                                <td><?php echo htmlspecialchars($donation['transaction_ref'] ?? '-'); ?></td>
                            </tr>

                            <tr>
                                <th>Payment Receipt</th>
                                <td>
                                    <?php if (!empty($donation['payment_receipt_file_path'])): ?>
                                        <a href="../<?php echo htmlspecialchars($donation['payment_receipt_file_path']); ?>"
                                            target="_blank">
                                            View Uploaded Receipt
                                        </a>
                                    <?php else: ?>
                                        No receipt uploaded.
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Notes</th>
                                <td><?php echo htmlspecialchars($donation['notes'] ?? '-'); ?></td>
                            </tr>

                        </tbody>

                    </table>

                    <div style="margin-top: 20px;">
                        <a href="donation_staff.php">Back to Donations</a> <?php if ($donation['payment_method'] === 'QR Payment' && $donation['payment_status'] === 'pending'): ?>

                            <div style="margin-top: 20px;">

                                <p>Verify the payment with the organisation's bank records before approving.</p>

                                <form method="post" action="donation_verify.php">

                                    <input type="hidden" name="donation_id" value="<?php echo (int)$donation['donation_id']; ?>">
                                    <button type="submit" name="action" value="approve">Approve</button>
                                    <button type="submit" name="action" value="reject">Reject</button>


                                </form>

                            </div>

                        <?php endif; ?>

                        <div style="margin-top: 20px;">
                            <a href="donation_staff.php">Back to Donations</a>
                        </div>

                    </div>

                </div>

            </section>

        </main>

    </div>

</body>

</html>