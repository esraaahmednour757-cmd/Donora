<?php
require_once __DIR__ . '/php/session.php';
require_once __DIR__ . '/php/db.php';
$loggedIn = !empty($_SESSION['user_id']);

$bloodTypes   = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$governorates = $pdo->query('SELECT id, name FROM governorates ORDER BY name')->fetchAll();
$totalDonors      = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalRequests    = (int)$pdo->query('SELECT COUNT(*) FROM blood_requests')->fetchColumn();
$completedRequests = (int)$pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'fulfilled'")->fetchColumn();

?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <title>Donora</title>

    <link rel="stylesheet" href="css/main.css" />
    <link rel="stylesheet" href="css/layout.css" />
      <style>
        .search-form .form-group input { width:100%; padding:12px; border:1px solid var(--border); border-radius:8px; background-color:var(--white); color:var(--text); font-size:15px; outline:none; }
      </style>
  </head>

  <body>
    <!-- Header Section -->

    <header class="d-header">
      <a class="d-logo" href="index.php"
        ><img src="images/logo.jpg" alt="Donora logo" /><span>Donora</span></a
      >
      <nav class="d-nav">
        <a href="index.php" class="active">Home</a
        ><a href="index.php#find-donors">Find Donors</a
        ><a href="pages/donation/requests.php">Blood Requests</a
        ><a href="pages/articles/why-donate.php">Why Donate?</a
        ><a href="pages/articles/articles.php">Medical Articles</a
        ><a href="pages/profile/summary.php">My Account</a>
      </nav>
      <div class="d-actions">
        <?php if ($loggedIn): ?>
          <a class="d-login" href="php/auth/logout.php">Logout</a>
        <?php else: ?>
          <a class="d-register" href="pages/auth/create-account.php">Create Account</a>
          <a class="d-login" href="pages/auth/login.php">Login</a>
        <?php endif; ?>
      </div>
    </header>

    <!-- Main Content -->

    <main>
      <!-- Hero Section -->

      <section class="hero" id="home">
        <div class="container">
          <!-- Hero Content -->

          <div class="hero-content">
            <h1>
              Donate Blood,<br />
              Save Lives
            </h1>

            <p>
              Your blood donation can save lives. Be a hero and make a
              difference today.
            </p>

            <!-- Hero Buttons -->

            <div class="hero-buttons">
              <?php if ($loggedIn): ?>
                <a href="pages/profile/summary.php" class="btn-donate">My Account</a>
                <a href="pages/profile/my-requests.php" class="btn-request">Create Blood Request</a>
              <?php else: ?>
                <a href="pages/auth/create-account.php" class="btn-donate">Register as a Donor</a>
                <a href="pages/auth/login.php" class="btn-request">Create Blood Request</a>
              <?php endif; ?>
              <a href="#" id="shareBtn" class="btn-share">Share Donora with Friends</a>
            </div>
          </div>
        </div>
      </section>

      <!-- Find Donors Section -->

      <section class="donors-section" id="find-donors">
        <div class="container">
          <h2 class="section-title">Find Blood Donors</h2>

                    <form class="search-form" method="get" action="pages/donation/find-donors.php">
            <div class="form-group">
              <label for="blood-type">Blood Type</label>
              <select id="blood-type" name="bloodType">
                <option value="">All Blood Types</option>
                <?php foreach ($bloodTypes as $b): ?>
                  <option value="<?= e($b) ?>"><?= e($b) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="governorate">Governorate</label>
              <select id="governorate" name="governorate">
                <option value="">All Governorates</option>
                <?php foreach ($governorates as $g): ?>
                  <option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="city">City</label>
              <input type="text" id="city" name="city" placeholder="Any city">
            </div>
            <button type="submit" class="search-btn">Search</button>
          </form>
        </div>
      </section>

      <!-- Latest Blood Requests Section -->

      <section class="requests-section" id="requests">
        <div class="container">
          <div class="section-heading">
            <h2 class="section-title">Latest Blood Requests</h2>

            <a href="pages/donation/requests.php" class="view-all-btn">
              View All
            </a>
          </div>

          <div class="empty-requests">
            No active blood requests at the moment.
          </div>
        </div>
      </section>

      <!-- Statistics Section -->

      <section class="statistics-section">
        <div class="container">
          <div class="stat-card">
            <div class="stat-icon">👥</div>

            <div class="stat-info">
             <h3><?= $totalDonors ?></h3>
              <p>Total Donors</p>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-icon">🩸</div>

            <div class="stat-info">
              <h3><?= $totalRequests ?></h3>
              <p>Registered Requests</p>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-icon">✓</div>

            <div class="stat-info">
              <h3><?= $completedRequests ?></h3>
              <p>Completed Requests</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Contact Suggestions Section -->

      <section class="contact-section" id="contact">
        <div class="container">
          <h3>Have any suggestions? Contact us!</h3>

          <a href="mailto:info@donora.com" class="contact-btn"> Contact Us </a>
        </div>
      </section>
    </main>

    <!-- Footer -->

    <footer class="d-footer">
      <a class="d-logo" href="index.php"
        ><img src="images/logo.jpg" alt="Donora logo" /><span>Donora</span></a
      >
      <p>Connecting donors and patients to save lives.</p>
      <small>© 2026 Donora. All rights reserved.</small>
    </footer>
          <script>
                document.getElementById('shareBtn').addEventListener('click', function (e) {
                  e.preventDefault();
                  var url = window.location.origin + window.location.pathname;
                  if (navigator.share) {
                    navigator.share({ title: 'Donora', text: 'Donate blood, save lives.', url: url });
                  } else if (navigator.clipboard) {
                    navigator.clipboard.writeText(url).then(function () { alert('Link copied!'); });
                  } else {
                    prompt('Copy this link:', url);
                  }
                });
          </script>
  </body>
</html>
