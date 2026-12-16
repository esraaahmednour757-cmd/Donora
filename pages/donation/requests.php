<?php
require __DIR__ . '/../../php/session.php';
require __DIR__ . '/../../php/db.php';

$loggedIn     = !empty($_SESSION['user_id']);
$bloodTypes   = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$governorates = $pdo->query('SELECT id, name FROM governorates ORDER BY name')->fetchAll();

// المدن اللي عليها طلبات مفتوحة (لقايمة City)
$cities = $pdo->query(
    "SELECT DISTINCT city FROM blood_requests WHERE status = 'open' ORDER BY city"
)->fetchAll(PDO::FETCH_COLUMN);

// بيحوّل وسيلة تواصل للينك جاهز
if (!function_exists('contact_link')) {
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
                    return null;
                }
                $digits = preg_replace('/\D/', '', $value);
                if ($digits === '') {
                    return null;
                }
                if ($digits[0] === '0') {
                    $digits = '20' . substr($digits, 1);
                }
                return ['WhatsApp', 'https://wa.me/' . $digits];
            case 'phone':
                return ['Call', 'tel:' . $value];
            case 'email':
                return ['Email', 'mailto:' . $value];
        }
        return null;
    }
}

// ---------- الفلاتر ----------
$filters = ['latest' => 'Latest', 'urgent' => 'Urgent', 'critical' => 'Critical', 'ongoing' => 'Ongoing Need'];
$filter  = $_GET['filter'] ?? 'latest';
if (!isset($filters[$filter])) {
    $filter = 'latest';
}
$bt   = $_GET['bloodType'] ?? '';
$gov  = (int)($_GET['governorate'] ?? 0);
$city = trim($_GET['city'] ?? '');

// الطلبات المفتوحة بس، ومعدّاش تاريخ الاحتياج
$where  = ["r.status = 'open'", '(r.needed_by IS NULL OR r.needed_by >= CURDATE())'];
$params = [];

if ($filter === 'urgent')       { $where[] = 'r.priority = ?'; $params[] = 'Urgent'; }
elseif ($filter === 'critical') { $where[] = 'r.priority = ?'; $params[] = 'Critical'; }
elseif ($filter === 'ongoing')  { $where[] = 'r.needed_by IS NULL'; }

if (in_array($bt, $bloodTypes, true)) { $where[] = 'r.blood_type = ?';     $params[] = $bt; }
if ($gov > 0)                         { $where[] = 'r.governorate_id = ?'; $params[] = $gov; }
if ($city !== '')                     { $where[] = 'r.city = ?';           $params[] = $city; }

$stmt = $pdo->prepare(
    'SELECT r.id, r.blood_type, r.units, r.city, r.hospital, r.priority,
            r.needed_by, r.message, r.created_at,
            g.name AS governorate_name, u.name AS requester_name
       FROM blood_requests r
       JOIN governorates g ON g.id = r.governorate_id
       JOIN users u        ON u.id = r.user_id
      WHERE ' . implode(' AND ', $where) . '
      ORDER BY r.created_at DESC, r.id DESC
      LIMIT 50'
);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// وسائل التواصل (للمسجّل بس)
$contacts = [];
if ($requests && $loggedIn) {
    $ids  = array_column($requests, 'id');
    $in   = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT request_id, method, value FROM request_contact_methods WHERE request_id IN ($in)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $contacts[$row['request_id']][$row['method']] = $row['value'];
    }
}

// لينك الفلتر بيحافظ على باقي خيارات البحث
function filter_url(string $key): string
{
    $q = $_GET;
    $q['filter'] = $key;
    return 'requests.php?' . http_build_query($q);
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Donora</title>
    <link rel="stylesheet" href="../../css/donation.css" />
    <link rel="stylesheet" href="../../css/layout.css" />
    <style>
      .filter { text-decoration: none; display: inline-block; }
      .requests-list { margin-top: 40px; display: flex; flex-direction: column; gap: 18px; }
      .request-card {
        display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap;
        background: var(--white); border: 1px solid var(--border);
        border-radius: 12px; padding: 22px;
      }
      .request-card.priority-urgent { border-left: 5px solid #f59e0b; }
      .request-card.priority-critical { border-left: 5px solid var(--red); }
      .request-blood {
        min-width: 70px; height: 70px; border-radius: 50%; background: var(--red);
        color: var(--white); display: flex; align-items: center; justify-content: center;
        font-size: 22px; font-weight: bold;
      }
      .request-info { flex: 1; min-width: 220px; }
      .request-info h3 { margin: 0 0 8px; }
      .request-info p { margin: 4px 0; }
      .request-message { color: var(--muted); }
      .request-priority {
        font-size: 13px; padding: 3px 10px; border-radius: 20px; margin-left: 8px;
        background: var(--blue-light); color: var(--blue-dark); vertical-align: middle;
      }
      .request-actions { display: flex; gap: 8px; flex-wrap: wrap; }
      .request-contact {
        padding: 10px 16px; border-radius: 8px; background: var(--blue);
        color: var(--white); text-decoration: none; font-weight: bold;
      }
      .request-contact:hover { background: var(--blue-dark); }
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
        <a href="../../index.php">Home</a
        ><a href="../donation/find-donors.php">Find Donors</a
        ><a href="requests.php" class="active">Blood Requests</a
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

    <main class="container">
      <div class="top-buttons">
        <button
          class="new-request"
          onclick="window.location.href = '<?= $loggedIn ? '../profile/my-requests.php' : '../auth/login.php' ?>'"
        >
          Create New Request
        </button>
        <button
          class="donor-guide"
          onclick="window.location.href = 'donor-guide.php'"
        >
          Donor Guidelines
        </button>
      </div>

      <div class="filters">
        <?php foreach ($filters as $key => $label): ?>
          <a class="filter<?= $filter === $key ? ' active' : '' ?>" href="<?= e(filter_url($key)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>

      <form class="search-section" method="get" action="requests.php">
        <input type="hidden" name="filter" value="<?= e($filter) ?>" />

        <div class="form-group">
          <label for="blood">Blood Type</label>
          <select id="blood" name="bloodType">
            <option value="">All Blood Types</option>
            <?php foreach ($bloodTypes as $b): ?>
              <option value="<?= e($b) ?>" <?= $bt === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="governorate">Governorate</label>
          <select id="governorate" name="governorate">
            <option value="">All Governorates</option>
            <?php foreach ($governorates as $g): ?>
              <option value="<?= (int)$g['id'] ?>" <?= $gov === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="city">City</label>
          <select id="city" name="city">
            <option value="">All Cities</option>
            <?php foreach ($cities as $c): ?>
              <option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="search-btn">Search</button>
      </form>

      <?php if (!$requests): ?>
        <div class="empty-state">No active requests currently.</div>
      <?php else: ?>
        <div class="requests-list">
          <?php foreach ($requests as $r): ?>
            <article class="request-card priority-<?= e(strtolower($r['priority'])) ?>">
              <div class="request-blood"><?= e($r['blood_type']) ?></div>
              <div class="request-info">
                <h3>
                  <?= (int)$r['units'] ?> unit(s) needed
                  <span class="request-priority"><?= e($r['priority']) ?></span>
                </h3>
                <p><strong>Hospital:</strong> <?= e($r['hospital']) ?></p>
                <p><strong>Location:</strong> <?= e($r['city']) ?>, <?= e($r['governorate_name']) ?></p>
                <p><strong>Needed by:</strong> <?= $r['needed_by'] ? e(date('M j, Y', strtotime($r['needed_by']))) : 'Ongoing need' ?></p>
                <?php if (!empty($r['message'])): ?>
                  <p class="request-message"><?= nl2br(e($r['message'])) ?></p>
                <?php endif; ?>
                <small>Posted by <?= e($r['requester_name']) ?> on <?= e(date('M j, Y', strtotime($r['created_at']))) ?></small>
              </div>
              <div class="request-actions">
                <?php if (!$loggedIn): ?>
                  <a class="request-contact" href="../auth/login.php">Login to contact</a>
                <?php else: ?>
                  <?php foreach (($contacts[$r['id']] ?? []) as $method => $value):
                      $link = contact_link($method, $value);
                      if (!$link) { continue; } ?>
                    <a class="request-contact" href="<?= e($link[1]) ?>"><?= e($link[0]) ?></a>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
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