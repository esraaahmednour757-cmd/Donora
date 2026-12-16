<?php
require __DIR__ . '/../../php/session.php';
$loggedIn = !empty($_SESSION['user_id']);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Donor Guidelines - Donora</title>
    <link rel="stylesheet" href="../../css/donation.css" />
    <link rel="stylesheet" href="../../css/donor-guide.css" />
    <link rel="stylesheet" href="../../css/layout.css" />
  </head>
  <body>
    <header class="d-header">
      <a class="d-logo" href="../../index.php"
        ><img src="../../images/logo.jpg" alt="Donora logo" /><span
          >Donora</span
        ></a
      >
      <nav class="d-nav">
        <a href="../../index.php">Home</a
        ><a href="../donation/find-donors.php">Find Donors</a
        ><a href="requests.php">Blood Requests</a
        ><a href="../articles/why-donate.php">Why Donate?</a
        ><a href="../articles/articles.php">Medical Articles</a
        ><a href="../profile/summary.php">My Account</a>
      </nav>
      <div class="d-actions">
        <?php if ($loggedIn): ?>
          <a class="d-login" href="../../php/auth/logout.php">Logout</a>
        <?php else: ?>
          <a class="d-register" href="../auth/create-account.php">Create Account</a>
          <a class="d-login" href="../auth/login.php">Login</a>
        <?php endif; ?>
      </div>
    </header>

    <main class="guide-wrapper">
      <article class="guide-card">
        <h1 class="guide-title">Donor Guidelines</h1>
        <p class="guide-subtitle">
          These brief guidelines help you donate comfortably and safely, while
          always following the instructions of your doctor or blood bank.
        </p>

        <section class="guide-section">
          <h2 class="section-title">
            <span class="dot"></span>Before Donating
          </h2>
          <ul class="guide-list">
            <li>
              Get a good night's sleep the night before, and avoid extreme
              fatigue.
            </li>
            <li>
              Eat a light or balanced meal before donating, and don't come
              fasting or exhausted.
            </li>
            <li>Drink plenty of water and fluids.</li>
            <li>
              Tell the medical team about any chronic illness, regular
              medication, fever, signs of infection, or a recent previous
              donation.
            </li>
          </ul>
        </section>

        <section class="guide-section">
          <h2 class="section-title"><span class="dot"></span>After Donating</h2>
          <ul class="guide-list">
            <li>
              Rest for a few minutes after donating and don't stand up quickly.
            </li>
            <li>Drink fluids and eat a good meal rich in iron.</li>
            <li>
              Avoid strenuous activity or heavy lifting for the rest of the day.
            </li>
            <li>
              If you feel dizzy or unusually tired, tell the medical team
              immediately.
            </li>
          </ul>
        </section>

        <div class="guide-note">
          The decision to accept a donor and complete the donation is the
          responsibility of the relevant medical authority.
        </div>
      </article>
    </main>

    <footer class="d-footer">
      <a class="d-logo" href="../../index.php"
        ><img src="../../images/logo.jpg" alt="Donora logo" /><span
          >Donora</span
        ></a
      >
      <p>Connecting donors and patients to save lives.</p>
      <small>© 2026 Donora. All rights reserved.</small>
    </footer>
  </body>
</html>
