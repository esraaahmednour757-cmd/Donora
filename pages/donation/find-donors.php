<?php
require __DIR__ . '/../../php/session.php';
require __DIR__ . '/../../php/db.php';

$bloodTypes   = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$governorates = $pdo->query('SELECT id, name FROM governorates ORDER BY name')->fetchAll();
$loggedIn     = !empty($_SESSION['user_id']);

function contact_link(string $method, ?string $value): ?array
{
    if ($value === null || $value === '') {
        return null;
    }
    switch ($method) {
        case 'whatsapp':
            if (preg_match('#^https://(wa\.me|api\.whatsapp\.com)/#i', $value)) {
                return ['WhatsApp', $value];
            }
            if ($value[0] === '@') {
                return null; // username مفيش له لينك مباشر
            }
            $digits = preg_replace('/\D/', '', $value);
            if ($digits === '') {
                return null;
            }
            if ($digits[0] === '0') {
                $digits = '20' . substr($digits, 1); // 010... -> 2010...
            }
            return ['WhatsApp', 'https://wa.me/' . $digits];
        case 'phone':
            return ['Call', 'tel:' . $value];
        case 'email':
            return ['Email', 'mailto:' . $value];
    }
    return null; // website وأي حاجة تانية: بنتجاهلها
}

$searched = !empty($_GET);
$donors   = [];
$contacts = [];

if ($searched) {
    $bt   = $_GET['bloodType'] ?? '';
    $gov  = (int)($_GET['governorate'] ?? 0);
    $city = trim($_GET['city'] ?? '');

    $where  = ['(u.is_available = 1 OR (u.unavailable_until IS NOT NULL AND u.unavailable_until < CURDATE()))'];
    $params = [];

    if (in_array($bt, $bloodTypes, true)) {
        $where[]  = 'u.blood_type = ?';
        $params[] = $bt;
    }
    if ($gov > 0) {
        $where[]  = 'u.governorate_id = ?';
        $params[] = $gov;
    }
    if ($city !== '') {
        $where[]  = 'u.city LIKE ?';
        $params[] = '%' . $city . '%';
    }
    if ($loggedIn) {
        $where[]  = 'u.id <> ?';
        $params[] = (int)$_SESSION['user_id'];
    }

    $sql = 'SELECT u.id, u.name, u.blood_type, u.city,
                   u.show_last_active, u.last_active_at,
                   g.name AS governorate_name
              FROM users u
              JOIN governorates g ON g.id = u.governorate_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY u.name
             LIMIT 50';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $donors = $stmt->fetchAll();

    if ($donors && $loggedIn) {
          $ids  = array_column($donors, 'id');
        $in   = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT user_id, method, value FROM user_contact_methods WHERE user_id IN ($in)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $contacts[$row['user_id']][$row['method']] = $row['value'];
        }
    }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Donora | Find Donors</title>
    <link rel="stylesheet" href="../../css/main.css" />
    <link rel="stylesheet" href="../../css/layout.css" />
    <style>
      .search-form .form-group input {
        width: 100%;
        padding: 12px;
        border: 1px solid var(--border);
        border-radius: 8px;
        background-color: var(--white);
        color: var(--text);
        font-size: 15px;
        outline: none;
      }
      .donor-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    </style>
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
        <a href="../articles/why-donate.html">Why Donate?</a>
        <a href="../articles/articles.html">Medical Articles</a>
        <a href="../profile/summary.php">My Account</a>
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

    <main>
      <section class="donors-section">
        <div class="container">
          <h2 class="section-title">Find Blood Donors</h2>

          <form class="search-form" method="get" action="find-donors.php">
            <div class="form-group">
              <label for="blood-type">Blood Type</label>
              <select id="blood-type" name="bloodType">
                <option value="">All Blood Types</option>
                <?php foreach ($bloodTypes as $b): ?>
                  <option value="<?= e($b) ?>" <?= ($_GET['bloodType'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="governorate">Governorate</label>
              <select id="governorate" name="governorate">
                <option value="">All Governorates</option>
                <?php foreach ($governorates as $g): ?>
                  <option value="<?= (int)$g['id'] ?>" <?= (int)($_GET['governorate'] ?? 0) === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="city">City</label>
              <input type="text" id="city" name="city" placeholder="Any city" value="<?= e($_GET['city'] ?? '') ?>" />
            </div>

            <button type="submit" class="search-btn">Search</button>
          </form>

          <div id="donors-results" class="donors-results">
            <?php if (!$searched): ?>
              <p class="empty-state">No donors found. Use the search above.</p>
            <?php elseif (!$donors): ?>
              <p class="empty-state">No donors match your search.</p>
            <?php else: ?>
              <?php foreach ($donors as $d): ?>
                <article class="donor-card">
                  <div class="donor-blood"><?= e($d['blood_type']) ?></div>
                  <div class="donor-info">
                    <h3 class="donor-name"><?= e($d['name']) ?></h3>
                    <p class="donor-location"><?= e($d['city']) ?>, <?= e($d['governorate_name']) ?></p>
                    <?php if ($d['show_last_active'] && $d['last_active_at']): ?>
                      <p class="donor-location">Last active: <?= e(date('M j, Y', strtotime($d['last_active_at']))) ?></p>
                    <?php endif; ?>
                  </div>
                  <div class="donor-actions">
                    <?php if (!$loggedIn): ?>
                      <a class="donor-contact" href="../auth/login.php">Login to contact</a>
                    <?php else: ?>
                      <?php foreach (($contacts[$d['id']] ?? []) as $method => $value):
                          $link = contact_link($method, $value);
                          if (!$link) { continue; } ?>
                        <a class="donor-contact" href="<?= e($link[1]) ?>"><?= e($link[0]) ?></a>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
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