<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Donora</title>
    <link rel="stylesheet" href="../../css/donation.css" />
    <link rel="stylesheet" href="../../css/layout.css" />
  </head>
  <body>
    <header class="d-header">
      <a class="d-logo" href="../../index.html"
        ><img src="../../images/logo.jpg" alt="Donora logo" /><span
          >Donora</span
        ></a
      >
      <nav class="d-nav">
        <a href="../../index.html">Home</a
        ><a href="../donation/find-donors.html">Find Donors</a
        ><a href="requests.html" class="active">Blood Requests</a
        ><a href="../articles/why-donate.html">Why Donate?</a
        ><a href="../articles/articles.html">Medical Articles</a
        ><a href="../profile/summary.php">My Account</a>
      </nav>
      <div class="d-actions">
        <a class="d-register" href="../auth/create-account.html"
          >Create Account</a
        ><a class="d-login" href="../auth/login.html">Login</a>
      </div>
    </header>

    <main class="container">
      <div class="top-buttons">
        <button class="new-request">Create New Request</button>
        <button
          class="donor-guide"
          onclick="window.location.href = 'donor-guide.html'"
        >
          Donor Guidelines
        </button>
      </div>

      <div class="filters">
        <button class="filter active">Latest</button>
        <button class="filter">Urgent</button>
        <button class="filter">Critical</button>
        <button class="filter">Ongoing Need</button>
      </div>

      <section class="search-section">
        <div class="form-group">
          <label for="blood">Blood Type</label>
          <select id="blood">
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
            <option>Cairo</option>
            <option>Giza</option>
            <option>Qalyubia</option>
            <option>Alexandria</option>
            <option>Sharqia</option>
          </select>
        </div>

        <div class="form-group">
          <label for="city">City</label>
          <select id="city">
            <option>All Cities</option>
            <option>Benha</option>
            <option>Shubra El Kheima</option>
            <option>Qalyub</option>
            <option>Tukh</option>
          </select>
        </div>

        <button class="search-btn">Search</button>
      </section>

      <div class="empty-state">No active requests currently.</div>
    </main>

    <footer class="d-footer">
      <a class="d-logo" href="../../index.html"
        ><img src="../../images/logo.jpg" alt="Donora logo" /><span
          >Donora</span
        ></a
      >
      <p>Connecting donors and patients to save lives.</p>
      <small>© 2026 Donora. All rights reserved.</small>
    </footer>
  </body>
</html>
