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
    <link href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;500;600&family=Roboto:wght@400;500&family=Source+Serif+4:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/user_style.css?v=<?php echo time(); ?>">
</head>

<body>

    <?php require_once __DIR__ . '/components/header.php'; ?>

    <main class="home">

        <!-- Hero -->
        <section class="hm-section hm-hero">
            <div class="hm-hero-text">
                <p class="hm-eyebrow">Berikan peluang, bina masa depan.</p>
                <h1>A safe home and a fair start for every orphan in Jasin.</h1>
                <p class="hm-lead">Pertubuhan Kebajikan Anak-anak Yatim Islam Daerah Jasin has cared for orphans since 1995. Apply for a place, book a meeting with our staff, or give to a campaign online.</p>
                <div class="hm-actions">
                    <a href="application.php" class="hm-btn hm-btn-solid">Apply for admission</a>
                    <a href="donation.php" class="hm-btn hm-btn-outline">Support a campaign</a>
                </div>
            </div>

            <aside class="hm-about">
                <h2>About us</h2>
                <dl>
                    <dt>Founded</dt>     <dd>26 September 1995</dd>
                    <dt>Location</dt>    <dd>Jasin, Melaka</dd>
                    <dt>We provided</dt> <dd>Hostel, schooling support and guidance</dd>
                    <dt>Contact</dt>     <dd>pkayidj@gmail.com</dd>
                </dl>
            </aside>
        </section>

        <!-- Cards and requirements -->
        <section class="hm-section hm-apply" id="requirement">
            <div class="hm-features">
                <article class="hm-feature hm-yellow">
                    <h3>Apply online</h3>
                    <p>Submit an application, upload documents and track its status with reference number.</p>
                    <a href="application.php" class="hm-btn">Start application</a>
                </article>
                <article class="hm-feature hm-green">
                    <h3>Book an appointment</h3>
                    <p>Pick an available slots to meet the administration. No account needed for first inquiry.</p>
                    <a href="appointments.php" class="hm-btn">See available slots</a>
                </article>
                <article class="hm-feature hm-red">
                    <h3>Donate</h3>
                    <p>Choose a campaign, transfer to our bank account and upload your receipt.</p>
                    <a href="donation.php" class="hm-btn">View campaigns</a>
                </article>
            </div>

            <div class="hm-who">
                <div class="hm-who-text">
                    <h2>Who can apply</h2>
                    <p>Check the entry requirements before you register. Staff review every application and may contact you for a welfare assessment.</p>
                </div>
                <ul class="hm-requirements">
                    <li>Boys only, aged 10 to 14 years old, who are physically and mentally healthy.</li>
                    <li>Orphans or children who require welfare care.</li>
                    <li>Children whose mother or father belongs to the asnaf group.</li>
                    <li>Facing financial difficulties.</li>
                </ul>
            </div>
        </section>

        <!-- Appointment -->
        <section class="hm-section hm-meet">
            <h2>Meet the administration</h2>
            <p>Book a time to discuss admission, donations or visits. Staff will confirm, reschedule or decline your request, and you will see the result in your account.</p>
            <a href="appointments.php" class="hm-btn">Book an appointment</a>
        </section>

        <!-- Campaigns -->
        <section class="hm-section hm-campaigns" id="campaigns">
            <h2>Active campaigns</h2>
            <p>Make a lasting difference by supporting our current fundraising initiatives dedicated to child welfare and empowerment.</p>

            <div class="hm-campaign-grid">
                <article class="hm-campaign">
                    <img src="image/donations.jpg" alt="Donation box">
                    <div class="hm-campaign-body">
                        <span>Daily needs</span>
                        <h3>RM35 Sahabat Anak Yatim</h3>
                        <p>Monthly giving to cover daily welfare and schooling.</p>
                        <a href="donation.php" class="hm-btn">Learn more</a>
                    </div>
                </article>
                <article class="hm-campaign">
                    <img src="image/school-supplies.jpg" alt="School supplies">
                    <div class="hm-campaign-body">
                        <span>Education</span>
                        <h3>School Supplies Drive</h3>
                        <p>Prepare students for academic success by providing essential school uniforms, textbooks, stationery, and shoes ahead of the new school year to start learning with confidence.</p>
                        <a href="donation.php" class="hm-btn">Learn more</a>
                    </div>
                </article>
                <article class="hm-campaign">
                    <img src="image/motivation-talk.jpg" alt="Motivation talk">
                    <div class="hm-campaign-body">
                        <span>Guidance and personal development</span>
                        <h3>Motivation Talk</h3>
                        <p>Empower resident children with life skills, dynamic mentorship, dynamic career guidance, and soft-skill workshops to foster self-confidence, personal growth, and ambition for bright futures.</p>
                        <a href="donation.php" class="hm-btn">Learn more</a>
                    </div>
                </article>
            </div>
        </section>

        <!-- Donate -->
        <section class="hm-section hm-donate">
            <h2>Your donation means more to us</h2>
            <p>Transfer to the official PKAYIDJ account, then upload your receipt so we can record and thank you. We do not take payments through the website.</p>
            <a href="donation.php" class="hm-btn">Upload receipt</a>
        </section>

        <!-- News -->
        <section class="hm-section hm-news" id="news">
            <h2>News and Announcements</h2>
            <p>Upcoming programmes, events and urgent notices from PKAYIDJ.</p>

            <article class="hm-post">
                <div class="hm-date"><strong>15</strong><span>Nov</span></div>
                <div>
                    <span class="hm-label hm-label-green">Event</span>
                    <h3>Community gathering with donors</h3>
                    <p>Sample announcement. Staff post here.</p>
                </div>
            </article>
            <article class="hm-post">
                <div class="hm-date"><strong>01</strong><span>Nov</span></div>
                <div>
                    <span class="hm-label hm-label-red">Urgent notice</span>
                    <h3>Office hour change this week</h3>
                    <p>Sample announcement. Staff post here.</p>
                </div>
            </article>
            <article class="hm-post">
                <div class="hm-date"><strong>20</strong><span>Oct</span></div>
                <div>
                    <span class="hm-label hm-label-green">News</span>
                    <h3>Community Clean-Up</h3>
                    <p>Sample announcement. Staff post here.</p>
                </div>
            </article>
        </section>

    </main>

    <?php require_once __DIR__ . '/components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>

</body>

</html>
