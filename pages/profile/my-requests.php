<?php
require __DIR__ . '/../../php/account.php';

$self         = BASE_URL . '/pages/profile/my-requests.php';
$allowedBlood = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$priorities   = ['Normal', 'Urgent', 'Critical'];
$methodLabels = ['whatsapp' => 'WhatsApp', 'email' => 'Email', 'phone' => 'Phone Call', 'website' => 'Website'];

$governorates = $pdo->query('SELECT id, name FROM governorates ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('errors', ['Your session expired. Please try again.']);
        redirect($self);
    }

    $action = $_POST['action'] ?? '';

    // ---------- Delete ----------
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM blood_requests WHERE id = ? AND user_id = ?')
            ->execute([(int)($_POST['id'] ?? 0), $userId]);
        flash_set('success', 'Your request has been deleted.');
        redirect($self);
    }

    // ---------- Mark as fulfilled ----------
    if ($action === 'fulfill') {
        $pdo->prepare("UPDATE blood_requests SET status = 'fulfilled' WHERE id = ? AND user_id = ? AND status = 'open'")
            ->execute([(int)($_POST['id'] ?? 0), $userId]);
        flash_set('success', 'Your request was marked as fulfilled.');
        redirect($self);
    }

    // ---------- Create ----------
    if ($action === 'create') {
        $bloodType     = $_POST['bloodType'] ?? '';
        $units         = (int)($_POST['units'] ?? 0);
        $governorateId = (int)($_POST['governorate'] ?? 0);
        $city          = trim($_POST['city'] ?? '');
        $hospital      = trim($_POST['hospital'] ?? '');
        $priority      = $_POST['priority'] ?? 'Normal';
        $neededBy      = trim($_POST['neededBy'] ?? '');
        $message       = trim($_POST['message'] ?? '');
        $postedMethods = is_array($_POST['contact'] ?? null) ? $_POST['contact'] : [];
        $methods       = array_values(array_intersect(array_keys($methodLabels), $postedMethods));

        $errors = [];

        if (!in_array($bloodType, $allowedBlood, true)) {
            $errors[] = 'Please select a blood type.';
        }
        if ($units < 1 || $units > 20) {
            $errors[] = 'Number of units must be between 1 and 20.';
        }
        $stmt = $pdo->prepare('SELECT id FROM governorates WHERE id = ?');
        $stmt->execute([$governorateId]);
        if (!$stmt->fetch()) {
            $errors[] = 'Please select a governorate.';
        }
        if ($city === '' || mb_strlen($city) > 100) {
            $errors[] = 'Please enter the city (up to 100 characters).';
        }
        if ($hospital === '' || mb_strlen($hospital) > 150) {
            $errors[] = 'Please enter the hospital name (up to 150 characters).';
        }
        if (!in_array($priority, $priorities, true)) {
            $errors[] = 'Please select a valid priority.';
        }
        if (!$methods) {
            $errors[] = 'Please choose at least one contact method.';
        }
        if (mb_strlen($message) > 1000) {
            $errors[] = 'Message must be 1000 characters or fewer.';
        }

        $neededValue = null;
        if ($neededBy !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $neededBy);
            if (!$d || $d->format('Y-m-d') !== $neededBy) {
                $errors[] = 'Please enter a valid "Needed By" date.';
            } elseif ($neededBy < date('Y-m-d')) {
                $errors[] = '"Needed By" date cannot be in the past.';
            } else {
                $neededValue = $neededBy;
            }
        }

        if ($errors) {
            flash_set('errors', $errors);
            flash_set('old', [
                'bloodType' => $bloodType, 'units' => $units, 'governorate' => $governorateId,
                'city' => $city, 'hospital' => $hospital, 'priority' => $priority,
                'neededBy' => $neededBy, 'message' => $message, 'contact' => $methods,
            ]);
            redirect($self);
        }

        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                'INSERT INTO blood_requests
                    (user_id, blood_type, units, governorate_id, city, hospital, priority, needed_by, message)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $userId, $bloodType, $units, $governorateId, $city, $hospital,
                $priority, $neededValue, $message === '' ? null : $message,
            ]);
            $requestId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO request_contact_methods (request_id, method, value) VALUES (?, ?, ?)');
            foreach ($methods as $m) {
                switch ($m) {
                    case 'email':   $value = $user['email']; break;
                    case 'website': $value = '';             break;
                    default:        $value = $user['phone']; break; // whatsapp / phone
                }
                $ins->execute([$requestId, $m, $value]);
            }

            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Create request failed: ' . $ex->getMessage());
            flash_set('errors', ['Something went wrong. Please try again.']);
            redirect($self);
        }

        flash_set('success', 'Your blood request has been created.');
        redirect($self);
    }

    redirect($self);
}

// ---------- GET ----------
$old        = flash_get('old', []);
$showCreate = !empty($old);

$form = [
    'bloodType'   => $old['bloodType']   ?? '',
    'units'       => $old['units']       ?? 1,
    'governorate' => (int)($old['governorate'] ?? 0),
    'city'        => $old['city']        ?? '',
    'hospital'    => $old['hospital']    ?? '',
    'priority'    => $old['priority']    ?? 'Normal',
    'neededBy'    => $old['neededBy']    ?? '',
    'message'     => $old['message']     ?? '',
    'contact'     => $old['contact']     ?? ($old ? [] : ['whatsapp', 'email']),
];

$stmt = $pdo->prepare(
    'SELECT r.*, g.name AS governorate_name
       FROM blood_requests r
       JOIN governorates g ON g.id = r.governorate_id
      WHERE r.user_id = ?
      ORDER BY r.created_at DESC, r.id DESC'
);
$stmt->execute([$userId]);
$requests = $stmt->fetchAll();

$requestMethods = [];
if ($requests) {
    $ids = array_column($requests, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT request_id, method FROM request_contact_methods WHERE request_id IN ($in)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $requestMethods[$row['request_id']][] = $methodLabels[$row['method']] ?? $row['method'];
    }
}

$statusLabels = ['open' => 'Pending', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donora | My Blood Requests</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary: #1554a5;
            --primary-dark: #1554a5;
            --primary-light: #fff1f2;
            --text: #1554a5;
            --muted: #64748b;
            --background: #fafaf8;
            --border: #e4e0d8;
            --success-bg: #eefaf7;
            --success-text: #087c70;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: var(--background);
            color: var(--text);
            margin: 0;
        }

        /* NAVBAR */

        .main-navbar {
            background-color: var(--background);
            border-bottom: 1px solid var(--border);
            padding: 20px 0;
        }

        .navbar-container {
            max-width: 1520px;
            margin: auto;
            padding: 0 35px;
        }

        .navbar-brand {
            font-size: 26px;
            font-weight: 800;
            color: #252d35;
        }

        .brand-icon {
            color: var(--primary);
            font-size: 28px;
        }

        .nav-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .nav-button {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 11px 15px;
            color: var(--text);
            font-weight: 600;
            font-size: 15px;
            text-decoration: none;
            transition: 0.2s;
        }

        .nav-button:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .nav-button.active {
            color: var(--primary);
            border-color: #f0a0a5;
            box-shadow: 0 0 0 3px rgba(185, 31, 43, 0.08);
        }

        .nav-button i {
            color: var(--primary);
            margin-left: 5px;
        }

        /* PAGE */

        .page-container {
            max-width: 1280px;
            margin: auto;
            padding: 30px 25px 70px;
            min-height: 650px;
        }

        /* ACCOUNT TABS */

        .account-tabs {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 30px;
        }

        .account-tab {
            background: white;
            border: 1px solid var(--border);
            border-radius: 30px;
            padding: 10px 17px;
            font-size: 14px;
            color: var(--text);
            text-decoration: none;
            transition: 0.2s;
        }

        .account-tab:hover {
            color: var(--primary);
            border-color: var(--primary);
        }

        .account-tab.active {
            background: var(--primary-light);
            color: var(--primary);
            border-color: var(--primary);
        }

        /* BUTTONS */

        .btn-red {
            background-color: var(--primary);
            border: 1px solid var(--primary);
            color: white;
            font-weight: 700;
            border-radius: 8px;
            padding: 12px 20px;
            transition: 0.2s;
        }

        .btn-red:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            color: white;
        }

        .btn-outline-red {
            background: white;
            border: 1px solid var(--primary);
            color: var(--primary);
            border-radius: 8px;
            font-weight: 600;
            padding: 10px 18px;
        }

        .btn-outline-red:hover {
            background: var(--primary-light);
            color: var(--primary);
        }

        /* CARD */

        .custom-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(25, 35, 45, 0.08);
        }

        /* EMPTY STATE */

        .empty-state {
            padding: 45px 25px;
            text-align: center;
            color: var(--muted);
            border: 1px dashed var(--border);
            border-radius: 10px;
            background: #fff;
        }

        .empty-state i {
            font-size: 45px;
            color: #d7d3cc;
            margin-bottom: 15px;
            display: block;
        }

        /* REQUEST CARD */

        .request-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 8px 25px rgba(25, 35, 45, 0.05);
        }

        .blood-badge {
            background: var(--primary-light);
            color: var(--primary);
            padding: 8px 14px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 18px;
        }

        .status-badge {
            background: #fff3cd;
            color: #856404;
            border-radius: 20px;
            padding: 6px 13px;
            font-size: 13px;
            font-weight: 700;
        }

        .request-info {
            color: var(--muted);
            font-size: 14px;
        }

        .request-info i {
            color: var(--primary);
            margin-right: 7px;
        }

        /* FORM */

        .form-card {
            max-width: 800px;
            margin: auto;
            padding: 30px;
        }

        .form-title {
            color: var(--text);
            font-size: 25px;
            font-weight: 800;
            margin-bottom: 25px;
        }

        .form-label {
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text);
        }

        .form-control,
        .form-select {
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px 14px;
            min-height: 48px;
            font-size: 15px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(185, 31, 43, 0.08);
        }

        textarea.form-control {
            min-height: 120px;
        }

        .contact-box {
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            background: white;
        }

        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .info-alert {
            background-color: var(--success-bg);
            color: var(--success-text);
            border: 1px solid #ccece5;
            border-radius: 8px;
            padding: 15px;
            font-size: 14px;
        }

        /* FOOTER */

        .main-footer {
            border-top: 1px solid var(--border);
            background: var(--background);
            padding: 35px 0;
        }

        .footer-container {
            max-width: 1520px;
            margin: auto;
            padding: 0 35px;
        }

        .footer-logo {
            font-size: 24px;
            font-weight: 800;
            color: #252d35;
        }

        .footer-logo i {
            color: var(--primary);
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .footer-link {
            background: white;
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 10px 14px;
            color: var(--text);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .footer-link:hover {
            color: var(--primary);
            border-color: var(--primary);
        }

        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--primary);
            margin-left: 5px;
            text-decoration: none;
        }

        .copyright {
            border-top: 1px solid var(--border);
            margin-top: 30px;
            padding-top: 20px;
            text-align: center;
            color: var(--muted);
        }

        /* RESPONSIVE */

        @media (max-width: 992px) {
            .navbar-container {
                padding: 0 20px;
            }

            .nav-buttons {
                justify-content: center;
                margin-top: 15px;
            }

            .page-container {
                padding: 25px 15px 50px;
            }

            .footer-container {
                padding: 0 20px;
            }
        }

        @media (max-width: 576px) {
            .nav-button {
                font-size: 12px;
                padding: 8px 10px;
            }

            .account-tab {
                font-size: 12px;
                padding: 8px 12px;
            }

            .form-card {
                padding: 20px;
            }

            .form-title {
                font-size: 21px;
            }

            .request-card {
                padding: 18px;
            }
        }

        /* PAGE SWITCHING */

        .page-view {
            display: none;
        }

        .page-view.active {
            display: block;
        }
        
:root {
    --primary-color: #2563eb;
    --primary-dark: #1d4ed8;
    --primary-light: #eff6ff;
    --background-color: #f4f8ff;
    --border-color: #dbe5f2;
    --text-color: #1e293b;
    --secondary-text: #64748b;
}

/* Page Background */
body {
    background-color: #f4f8ff;
    color: #1e293b;
    font-family: Arial, sans-serif;
}

/* Main Cards */
.card,
.request-card,
.form-card {
    background-color: #ffffff;
    border: 1px solid #dbe5f2;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(37, 99, 235, 0.08);
}

/* Primary Buttons */
.btn-primary,
button[type="submit"],
.create-request-btn {
    background-color: #2563eb !important;
    border-color: #2563eb !important;
    color: #ffffff !important;
    border-radius: 8px;
}

.btn-primary:hover,
button[type="submit"]:hover,
.create-request-btn:hover {
    background-color: #1d4ed8 !important;
    border-color: #1d4ed8 !important;
}

/* Navigation Active Item */
.nav-link.active,
.active-tab {
    background-color: #eff6ff;
    color: #2563eb;
    border-color: #2563eb;
}

/* Inputs */
.form-control,
.form-select {
    border: 1px solid #dbe5f2;
    border-radius: 8px;
}

.form-control:focus,
.form-select:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
}

/* Information Messages */
.alert-success {
    background-color: #eff6ff;
    color: #1e40af;
    border-color: #bfdbfe;
}

/* Empty State */
.empty-state {
    background-color: #ffffff;
    border: 1px dashed #cbd5e1;
    color: #64748b;
}

/* Request Status */
.status-badge {
    background-color: #dbeafe;
    color: #1d4ed8;
}

/* Delete Button */
.btn-danger {
    background-color: #ef4444;
    border-color: #ef4444;
}
    </style>
<link rel="stylesheet" href="../../css/layout.css">
<style>
        .flash{margin:0 0 18px;padding:12px 16px;border-radius:8px;font-size:14px;line-height:1.5;font-family:Arial,Helvetica,sans-serif}
        .flash-error{background:#FDECEA;color:#B71C1C;border:1px solid #F5C6CB}
        .flash-success{background:#E8F5E9;color:#1B5E20;border:1px solid #C8E6C9}
        .flash ul{margin:0;padding-left:18px}
</style>
</head>

<body>
<?php account_header(); ?>

<!-- ================= MAIN CONTENT ================= -->
<main class="page-container">

    <!-- Account Tabs -->
    <div class="account-tabs">
        <a href="summary.php" class="account-tab">Overview</a>
        <a href="profile.php" class="account-tab">Profile</a>
        <a href="password.php" class="account-tab">Password</a>
        <a href="privacy.php" class="account-tab">Privacy</a>
        <a href="availability.php" class="account-tab">Availability</a>
        <a href="last-donation.php" class="account-tab">Last Donation</a>
        <a href="my-requests.php" class="account-tab active">My Requests</a>
        <a href="#" class="account-tab">Site Messages</a>
        <a href="#" class="account-tab">Bookmarks</a>
        <a href="#" class="account-tab">Blocked Users</a>
        <a href="#" class="account-tab">Notifications</a>
    </div>

    <?= flash_box() ?>

    <!-- ================= PAGE 1: REQUESTS LIST ================= -->
    <section id="requestsPage" class="page-view <?= $showCreate ? '' : 'active' ?>">

        <div class="d-flex justify-content-end mb-4">
            <button class="btn btn-red" onclick="showCreatePage()">
                <i class="bi bi-plus-circle me-1"></i>
                Create New Request
            </button>
        </div>

        <div class="custom-card p-4">
            <div id="requestsContainer">

                <?php if (!$requests): ?>
                    <div id="emptyState" class="empty-state">
                        <i class="bi bi-droplet"></i>
                        <p class="mb-0">No blood requests yet.</p>
                    </div>
                <?php endif; ?>

                <?php foreach ($requests as $r): ?>
                    <div class="request-card">

                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                            <div>
                                <span class="blood-badge"><?= e($r['blood_type']) ?></span>
                                <span class="ms-2 fw-bold fs-5">Blood Request</span>
                            </div>
                            <span class="status-badge"><?= e($statusLabels[$r['status']] ?? $r['status']) ?></span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <p class="request-info mb-2">
                                    <i class="bi bi-droplet-fill"></i>
                                    <strong><?= (int)$r['units'] ?></strong> Blood Unit(s)
                                </p>
                                <p class="request-info mb-2">
                                    <i class="bi bi-geo-alt-fill"></i>
                                    <?= e($r['city']) ?>, <?= e($r['governorate_name']) ?>
                                </p>
                                <p class="request-info mb-2">
                                    <i class="bi bi-hospital"></i>
                                    <?= e($r['hospital']) ?>
                                </p>
                            </div>

                            <div class="col-md-6">
                                <p class="request-info mb-2">
                                    <i class="bi bi-exclamation-circle"></i>
                                    Priority: <strong><?= e($r['priority']) ?></strong>
                                </p>
                                <p class="request-info mb-2">
                                    <i class="bi bi-calendar"></i>
                                    Needed By: <?= $r['needed_by'] ? e($r['needed_by']) : 'Not specified' ?>
                                </p>
                                <p class="request-info mb-2">
                                    <i class="bi bi-chat-dots"></i>
                                    Contact: <?= !empty($requestMethods[$r['id']]) ? e(implode(', ', $requestMethods[$r['id']])) : 'Not specified' ?>
                                </p>
                            </div>
                        </div>

                        <?php if (!empty($r['message'])): ?>
                            <div class="mt-3 p-3 rounded" style="background:#fafaf8; border:1px solid var(--border);">
                                <strong>Message:</strong>
                                <p class="mb-0 mt-2"><?= nl2br(e($r['message'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="border-top mt-4 pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <small class="text-secondary">
                                <i class="bi bi-clock me-1"></i>
                                Created <?= e(date('Y-m-d H:i', strtotime($r['created_at']))) ?>
                            </small>

                            <div class="d-flex gap-2">
                                <?php if ($r['status'] === 'open'): ?>
                                    <form action="my-requests.php" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="fulfill">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-outline-red btn-sm">
                                            <i class="bi bi-check2-circle me-1"></i>
                                            Mark Fulfilled
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form action="my-requests.php" method="post"
                                      onsubmit="return confirm('Delete this request?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-outline-red btn-sm">
                                        <i class="bi bi-trash me-1"></i>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>

            </div>
        </div>
    </section>

    <!-- ================= PAGE 2: CREATE REQUEST ================= -->
    <section id="createPage" class="page-view <?= $showCreate ? 'active' : '' ?>">

        <div class="mb-4">
            <button class="btn btn-outline-red" onclick="showRequestsPage()">
                <i class="bi bi-arrow-left me-1"></i>
                Back to My Requests
            </button>
        </div>

        <div class="custom-card form-card">

            <h2 class="form-title">
                <i class="bi bi-droplet-fill me-2" style="color: var(--primary);"></i>
                New Blood Request
            </h2>

            <form action="my-requests.php" method="post" id="requestForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">

                <!-- Blood Type and Units -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="bloodType">Blood Type</label>
                        <select class="form-select" id="bloodType" name="bloodType" required>
                            <option value="">Select Blood Type</option>
                                <option <?= $form['bloodType'] === 'A+' ? 'selected' : '' ?>>A+</option>
                                <option <?= $form['bloodType'] === 'A-' ? 'selected' : '' ?>>A-</option>
                                <option <?= $form['bloodType'] === 'B+' ? 'selected' : '' ?>>B+</option>
                                <option <?= $form['bloodType'] === 'B-' ? 'selected' : '' ?>>B-</option>
                                <option <?= $form['bloodType'] === 'AB+' ? 'selected' : '' ?>>AB+</option>
                                <option <?= $form['bloodType'] === 'AB-' ? 'selected' : '' ?>>AB-</option>
                                <option <?= $form['bloodType'] === 'O+' ? 'selected' : '' ?>>O+</option>
                                <option <?= $form['bloodType'] === 'O-' ? 'selected' : '' ?>>O-</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="units">Number of Units</label>
                        <input type="number" class="form-control" id="units" name="units"
                               min="1" max="20" value="<?= (int)$form['units'] ?>" required>
                    </div>
                </div>

                <!-- Governorate and City -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="governorate">Governorate</label>
                        <select class="form-select" id="governorate" name="governorate" required>
                            <option value="">Select Governorate</option>
                            <?php foreach ($governorates as $g): ?>
                                <option value="<?= (int)$g['id'] ?>" <?= $form['governorate'] === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="city">City</label>
                        <input type="text" class="form-control" id="city" name="city" maxlength="100"
                               placeholder="Enter city" value="<?= e($form['city']) ?>" required>
                    </div>
                </div>

                <!-- Hospital -->
                <div class="mb-3">
                    <label class="form-label" for="hospital">Hospital</label>
                    <input type="text" class="form-control" id="hospital" name="hospital" maxlength="150"
                           placeholder="Enter hospital name" value="<?= e($form['hospital']) ?>" required>
                </div>

                <!-- Contact Methods -->
                <div class="mb-3">
                    <label class="form-label">Contact Methods</label>
                    <div class="contact-box">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="whatsapp" name="contact[]" value="whatsapp"
                                           <?= in_array('whatsapp', $form['contact'], true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="whatsapp">WhatsApp</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="email" name="contact[]" value="email"
                                           <?= in_array('email', $form['contact'], true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="email">Email</label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="phone" name="contact[]" value="phone"
                                           <?= in_array('phone', $form['contact'], true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="phone">Phone Call</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="website" name="contact[]" value="website"
                                           <?= in_array('website', $form['contact'], true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="website">Through Website</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Priority -->
                <div class="mb-3">
                    <label class="form-label" for="priority">Priority</label>
                    <select class="form-select" id="priority" name="priority" required>
                            <option value="Normal" <?= $form['priority'] === 'Normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="Urgent" <?= $form['priority'] === 'Urgent' ? 'selected' : '' ?>>Urgent</option>
                            <option value="Critical" <?= $form['priority'] === 'Critical' ? 'selected' : '' ?>>Critical</option>
                    </select>
                </div>

                <!-- Needed By -->
                <div class="mb-3">
                    <label class="form-label" for="neededBy">Needed By</label>
                    <input type="date" class="form-control" id="neededBy" name="neededBy"
                           min="<?= e(date('Y-m-d')) ?>" value="<?= e($form['neededBy']) ?>">
                </div>

                <!-- Message -->
                <div class="mb-4">
                    <label class="form-label" for="message">Message</label>
                    <textarea class="form-control" id="message" name="message" maxlength="1000"
                              placeholder="Write additional information..."><?= e($form['message']) ?></textarea>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn btn-red w-100">
                    <i class="bi bi-check-circle me-2"></i>
                    Create Request
                </button>

            </form>
        </div>
    </section>

</main>

<?php account_footer(); ?>

<!-- ================= JAVASCRIPT ================= -->
<script>
// Switch to Create Request Page
function showCreatePage() {
    document.getElementById("requestsPage").classList.remove("active");
    document.getElementById("createPage").classList.add("active");
    window.scrollTo({ top: 0, behavior: "smooth" });
}

// Switch to My Requests Page
function showRequestsPage() {
    document.getElementById("createPage").classList.remove("active");
    document.getElementById("requestsPage").classList.add("active");
    window.scrollTo({ top: 0, behavior: "smooth" });
}
</script>
</body>
</html>
