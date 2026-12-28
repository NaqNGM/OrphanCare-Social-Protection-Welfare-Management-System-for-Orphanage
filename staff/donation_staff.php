<?php

require_once __DIR__ . '/../components/auth.php';
require_once __DIR__ . '/../components/connect.php';
require_once __DIR__ . '/../components/functions.php';

// Donation summary
try {


    // Get available campaigns for the filter
    $campaignSql = "SELECT campaign_id, campaign_title
                FROM campaigns
                ORDER BY campaign_title ASC";

    $campaigns = $conn->query($campaignSql)->fetchAll(PDO::FETCH_ASSOC);

    // Total amount received from successful donations
    $totalSql = "SELECT COALESCE(SUM(amount), 0)
                 FROM donations
                 WHERE payment_status = 'success'";

    $totalReceived = $conn->query($totalSql)->fetchColumn();

    // Count successful donations
    $successSql = "SELECT COUNT(*)
                   FROM donations
                   WHERE payment_status = 'success'";

    $successfulDonations = $conn->query($successSql)->fetchColumn();

    // Count donations pending verification
    $pendingSql = "SELECT COUNT(*)
                   FROM donations
                   WHERE payment_status = 'pending'";

    $pendingDonations = $conn->query($pendingSql)->fetchColumn();
} catch (PDOException $e) {
    $campaigns = [];
    $totalReceived = 0;
    $successfulDonations = 0;
    $pendingDonations = 0;

    error_log("Donation summary error: " . $e->getMessage());
}

// Donation records and filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$where = [];
$params = [];

// Search donor name or receipt number
if ($search !== '') {
    $where[] = "(dn.donor_name LIKE :search OR d.receipt_no LIKE :search)";
    $params['search'] = "%$search%";
}

// Filter by payment status
if (in_array($status, ['success', 'pending', 'failed'], true)) {
    $where[] = "d.payment_status = :status";
    $params['status'] = $status;
}

// Filter by campaign
$campaignId = $_GET['campaign'] ?? '';
if ($campaignId !== '' && ctype_digit((string)$campaignId)) {
    $where[] = "d.campaign_id = :campaign_id";
    $params['campaign_id'] = (int)$campaignId;
}

// Filter by payment method
$method = $_GET['method'] ?? '';
if (in_array($method, ['FPX', 'QR Payment'], true)) {
    $where[] = "d.payment_method = :method";
    $params['method'] = $method;
}

// Filter by starting date
if ($dateFrom !== '') {
    $where[] = "d.donation_date >= :date_from";
    $params['date_from'] = $dateFrom . " 00:00:00";
}

// Filter by ending date
if ($dateTo !== '') {
    $where[] = "d.donation_date <= :date_to";
    $params['date_to'] = $dateTo . " 23:59:59";
}

// Build the SQL query
$donationSql = "SELECT
                    d.donation_id,
                    d.receipt_no,
                    d.amount,
                    d.donation_date,
                    d.donation_type,
                    d.payment_method,
                    d.payment_status,
                    d.payment_receipt_file_path,
                    dn.donor_name,
                    c.campaign_title
                FROM donations d
                LEFT JOIN donors dn ON d.donor_id = dn.donor_id
                LEFT JOIN campaigns c ON d.campaign_id = c.campaign_id";

if (!empty($where)) {
    $donationSql .= " WHERE " . implode(" AND ", $where);
}

$donationSql .= " ORDER BY d.donation_date DESC";

$donationStmt = $conn->prepare($donationSql);
$donationStmt->execute($params);

$donationRecords = $donationStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donation Management | PKAYIDJ OrphanCare</title>
    <link rel="stylesheet" href="../css/user_style.css?v=<?php echo time(); ?>">

</head>

<body class="sd-body">
    <div class="sd">

        <?php staff_sidebar('Donations'); ?>
        <main class="sd-main">

            <header class="sd-top">
                <div>
                    <h1>Donation Management</h1>
                    <p>Manage and track donations for PKAYIDJ.</p>
                </div>
            </header>

            <section class="sd-content">

                <div class="sd-stats">

                    <div class="sd-stat-card">
                        <div class="sd-stat-info">
                            <p>Total Received</p>
                            <h2>RM <?php echo number_format((float)$totalReceived, 2); ?></h2>
                        </div>
                    </div>

                    <div class="sd-stat-card">
                        <div class="sd-stat-info">
                            <p>Successful Donations</p>
                            <h2><?php echo number_format((int)$successfulDonations); ?></h2>
                        </div>
                    </div>

                    <div class="sd-stat-card">
                        <div class="sd-stat-info">
                            <p>Pending Verification</p>
                            <h2><?php echo number_format((int)$pendingDonations); ?></h2>
                        </div>
                    </div>

                </div>

                <div class="sd-filter-section">

                    <div class="sd-section-heading">
                        <h2>Donation Records</h2>
                        <p>Search and filter donation transactions.</p>
                    </div>

                    <form method="GET" action="">

                        <div class="sd-filter-group">

                            <input
                                type="text"
                                name="search"
                                placeholder="Search donor name or receipt number..."
                                value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">

                            <select name="status">
                                <option value="">All Statuses</option>
                                <option value="success" <?php echo (($_GET['status'] ?? '') === 'success') ? 'selected' : ''; ?>>Successful</option>
                                <option value="pending" <?php echo (($_GET['status'] ?? '') === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="failed" <?php echo (($_GET['status'] ?? '') === 'failed') ? 'selected' : ''; ?>>Failed</option>
                            </select>

                            <select name="campaign">
                                <option value="">All Campaigns</option>

                                <?php foreach ($campaigns as $campaign): ?>
                                    <option value="<?php echo (int)$campaign['campaign_id']; ?>"
                                        <?php echo (($_GET['campaign'] ?? '') == $campaign['campaign_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($campaign['campaign_title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <select name="method">
                                <option value="">All Payment Methods</option>
                                <option value="FPX" <?php echo (($_GET['method'] ?? '') === 'FPX') ? 'selected' : ''; ?>>FPX</option>
                                <option value="QR Payment" <?php echo (($_GET['method'] ?? '') === 'QR Payment') ? 'selected' : ''; ?>>QR Payment</option>
                            </select>

                            <input
                                type="date"
                                name="date_from"
                                value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>">

                            <input
                                type="date"
                                name="date_to"
                                value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>">

                            <button type="submit">Apply Filters</button>

                            <a href="donation_staff.php">Reset</a>

                        </div>

                    </form>

                </div>

                <div class="sd-table-section">

                    <div class="sd-section-heading">
                        <h2>Donation Transactions</h2>
                        <p><?php echo count($donationRecords); ?> donation(s) found.</p>
                    </div>

                    <div class="sd-table-wrapper">
                        <table class="sd-table">

                            <thead>
                                <tr>
                                    <th>Receipt No.</th>
                                    <th>Donor</th>
                                    <th>Campaign</th>
                                    <th>Amount</th>
                                    <th>Payment Method</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($donationRecords)): ?>

                                    <?php foreach ($donationRecords as $donation): ?>

                                        <tr>
                                            <td><?php echo htmlspecialchars($donation['receipt_no'] ?? '-'); ?></td>

                                            <td><?php echo htmlspecialchars($donation['donor_name'] ?? 'Unknown'); ?></td>

                                            <td><?php echo htmlspecialchars($donation['campaign_title'] ?? '-'); ?></td>

                                            <td>RM <?php echo number_format((float)$donation['amount'], 2); ?></td>

                                            <td><?php echo htmlspecialchars($donation['payment_method']); ?></td>

                                            <td>
                                                <?php echo date('d M Y', strtotime($donation['donation_date'])); ?>
                                            </td>

                                            <td>
                                                <span class="sd-badge <?php echo htmlspecialchars($donation['payment_status']); ?>">
                                                    <?php echo ucfirst(htmlspecialchars($donation['payment_status'])); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <a href="donation_view.php?id=<?php echo (int)$donation['donation_id']; ?>">
                                                    View
                                                </a>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="8">No donation records found.</td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>

            </section>

        </main>
    </div>

</body>

</html>