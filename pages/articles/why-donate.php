<?php
require __DIR__ . '/../../php/session.php';
$loggedIn = !empty($_SESSION['user_id']);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Donora | Why Donate?</title>
    <link rel="stylesheet" href="../../css/why-donate.css" />
    <link rel="stylesheet" href="../../css/layout.css" />
  </head>
  <body>
    <!-- Replace the logo src with the path to your team's original logo file. -->
    <header class="d-header">
      <a class="d-logo" href="../../index.php"
        ><img src="../../images/logo.jpg" alt="Donora logo" /><span
          >Donora</span
        ></a
      >
      <nav class="d-nav">
        <a href="../../index.php">Home</a
        ><a href="../donation/find-donors.php">Find Donors</a
        ><a href="../donation/requests.php">Blood Requests</a
        ><a href="why-donate.php" class="active">Why Donate?</a
        ><a href="articles.php">Medical Articles</a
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

    <main class="page">
      <h1>Why donate?</h1>

      <blockquote>
        “And whoever saves one life, it is as if they saved all of humanity.”
      </blockquote>

      <p class="intro">
        Blood donation is more than a medical procedure. It is a practical act
        of mercy and solidarity. A few minutes of your time may help a patient
        waiting for surgery, a mother in need of transfusion, a child receiving
        treatment, or an emergency case arriving at a critical moment.
      </p>

      <hr />

      <section>
        <h2>The Need For Blood Never Stops</h2>
        <ul class="boxed-list">
          <li>
            Some cases need blood urgently after accidents or severe bleeding.
          </li>
          <li>
            Surgery, childbirth, and emergency care may require blood units
            quickly.
          </li>
          <li>
            Some patients need repeated transfusions because of chronic illness
            or long treatment journeys.
          </li>
          <li>
            Available donors help families reach support faster and with
            dignity.
          </li>
        </ul>
      </section>

      <hr />

      <section>
        <h2>Donation Is Support And Mercy</h2>
        <p>
          Helping people and relieving hardship are among the noblest acts.
          Blood donation is a direct way to stand beside someone at a difficult
          moment.
        </p>
      </section>

      <hr />

      <section>
        <h2>The Impact Of One Donation</h2>
        <ul class="boxed-list">
          <li>
            It may reassure a worried family searching for a suitable donor.
          </li>
          <li>It may help a doctor complete urgent treatment on time.</li>
          <li>It may reduce pressure on blood banks and hospitals.</li>
          <li>It may inspire others to register and help.</li>
        </ul>
      </section>

      <hr />

      <section>
        <h2>Donation With Medical Guidance</h2>
        <p>
          Blood donation is valuable, but it is not suitable for everyone at
          every time. Donors are usually accepted when they meet appropriate
          age, weight, and general health requirements, have no acute illness or
          infection symptoms, and have no medical condition or medicine that
          requires deferral. Donation must be handled by a qualified medical
          body after checking vital signs, hemoglobin, and medical history.
          Donora helps with coordination only; final donor eligibility and blood
          compatibility remain the responsibility of the hospital or blood bank.
        </p>
      </section>

      <hr />

      <section>
        <h2>Health Benefits</h2>
        <p>
          For eligible donors, blood donation is generally safe when performed
          under medical supervision. It includes a brief pre-donation health
          check such as pulse, blood pressure, and hemoglobin, and donated blood
          is screened according to blood bank procedures. The body replaces
          fluids quickly and gradually replaces blood cells. Regular donors
          should drink enough fluids and eat iron-rich foods.
        </p>
      </section>

      <hr />

      <section>
        <h2>Religious Ruling</h2>
        <p>
          Scholars have mentioned that blood donation is permissible when
          needed, provided it brings benefit and does not harm the donor.
          Medical instructions should always be followed.
        </p>
        <div class="video-frame">
          <iframe
            src="https://www.youtube.com/embed/M1vbS2k81ME"
            title="Religious ruling on blood donation"
            frameborder="0"
            allow="
              accelerometer;
              autoplay;
              clipboard-write;
              encrypted-media;
              gyroscope;
              picture-in-picture;
              web-share;
            "
            referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen
          ></iframe>
        </div>
      </section>

      <hr />

      <section>
        <h2>How Donora Helps</h2>
        <ul class="boxed-list">
          <li>
            You can register as a donor while controlling what contact details
            appear.
          </li>
          <li>
            You can choose your preferred contact methods: site messages,
            WhatsApp, phone, or email.
          </li>
          <li>
            Blood request owners can create clear requests and choose suitable
            contact methods.
          </li>
          <li>
            Once a donor is found, the request owner can mark the request
            complete so it no longer appears in active lists.
          </li>
        </ul>
        <p class="closing">
          Start with a good intention, follow medical guidance, and let your
          presence bring reassurance to someone in need.
        </p>
      </section>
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
