<div class="header navbar navbar-expand-lg" data-bs-theme="dark">

    <section class="container py-3 ">

        <a href="home.php" class="logo">
            <img src="image/logo.png" width="130" alt="PKAYIDJ Logo">
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu"
            aria-controls="navbarMenu"
            aria-expanded="false"
            aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <nav class="collapse navbar-collapse justify-content-center" id="navbarMenu">
            <div class="navbar-nav gap-3 mx-auto">
                <a class="text-white text-decoration-none" href="home.php">Home</a>
                <a class="text-white text-decoration-none" href="home.php#requirement">Requirement</a>
                <a class="text-white text-decoration-none" href="application.php">Application</a>
                <a class="text-white text-decoration-none" href="appointments.php">Appointment</a>
                <a class="text-white text-decoration-none" href="donation.php">Donation</a>
            </div>


            <div class="profile mt-3 mt-lg-0">
                <?php if (is_logged_in()): ?>

                    <div class="dropdown">
                        <button type="button" class="btn btn-warning dropdown-toggle"
                            data-bs-toggle="dropdown" aria-expanded="false" id="profile-btn">
                            Profile
                        </button>

                        <div class="dropdown-menu dropdown-menu-end" id="dropdown-menu">
                            <a class="dropdown-item" href="profile.php">My Profile</a>
                            <a class="dropdown-item" href="logout.php">Logout</a>
                        </div>

                    </div>
                <?php else: ?>

                    <a class="btn btn-warning" href="login.php">Login</a>

                <?php endif; ?>
            </div>
        </nav>
    </section>

</div>