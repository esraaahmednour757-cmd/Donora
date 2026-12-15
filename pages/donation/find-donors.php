<?php
require __DIR__ . '/../../php/session.php';
require __DIR__ . '/../../php/db.php';

$bloodTypes   = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$governorates = $pdo->query('SELECT id, name FROM governorates ORDER BY name')->fetchAll();
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Donora | Find Donors</title>
    <link rel="stylesheet" href="../../css/main.css" />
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
        <a href="../../index.php">Home</a>
        <a href="find-donors.php" class="active">Find Donors</a>
        <a href="requests.php">Blood Requests</a>
        <a href="../articles/why-donate.php">Why Donate?</a>
        <a href="../articles/articles.php">Medical Articles</a>
        <a href="../profile/summary.php">My Account</a>
      </nav>
      <div class="d-actions">
        <a class="d-register" href="../auth/create-account.php"
          >Create Account</a
        >
        <a class="d-login" href="../auth/login.php">Login</a>
      </div>
    </header>

    <main>
      <section class="donors-section">
        <div class="container">
          <h2 class="section-title">Find Blood Donors</h2>
          <form class="search-form">
            <div class="form-group">
              <label for="blood-type">Blood Type</label>
              <select id="blood-type">
                <option>All Blood Types</option>
                <option>A+</option>
                <option>A-</option>
                <option>B+</option>
                <option>B-</option>
                <option>AB+</option>
                <option>AB-</option>
                <option>O+</option>
                <option>O-</option>
              </select>
            </div>
            <div class="form-group">
              <label for="governorate">Governorate</label>
              <select id="governorate">
                <option>All Governorates</option>
              </select>
            </div>
            <div class="form-group">
              <label for="city">City</label>
              <select id="city">
                <option>All Cities</option>
              </select>
            </div>
            <button type="submit" class="search-btn">Search</button>
          </form>
          <div id="donors-results" class="donors-results">
            <p class="empty-state">No donors found. Use the search above.</p>
          </div>
        </div>
      </section>
    </main>

    <footer class="d-footer">
      <p>Connecting donors and patients to save lives.</p>
      <small>© 2026 Donora. All rights reserved.</small>
    </footer>
  </body>
</html>
