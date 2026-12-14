<?php
require __DIR__ . '/../../php/account.php';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM blood_requests WHERE user_id = ?');
$stmt->execute([$userId]);
$requestsCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT MAX(donation_date) FROM donations WHERE user_id = ?');
$stmt->execute([$userId]);
$lastDonation = $stmt->fetchColumn();

$isAvailable = (int)$user['is_available'] === 1;
$initial     = mb_strtoupper(mb_substr($user['name'], 0, 1));
$photoUrl    = !empty($user['photo'])
    ? BASE_URL . '/uploads/profiles/' . rawurlencode(basename($user['photo']))
    : null;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donora | My Account</title>
    <link rel="stylesheet" href="../../css/summary.css">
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

    <main class="page">

        <nav class="account-nav">
            <a href="summary.php" class="selected">Overview</a>
            <a href="profile.php">Profile</a>
            <a href="password.php">Password</a>
            <a href="privacy.php">Privacy</a>
            <a href="availability.php">Availability</a>
            <a href="last-donation.php">Last Donation</a>
            <a href="my-requests.php">My Requests</a>
            <a href="#">Site Messages</a>
            <a href="#">Bookmarks</a>
            <a href="#">Blocked Users</a>
            <a href="#">Notifications</a>
        </nav>

        <?= flash_box() ?>

        <section class="stats">
            <article class="stat-card">
                <span class="stat-number"><?= $requestsCount ?></span>
                <span>Blood Requests</span>
            </article>

            <article class="stat-card">
                <span class="stat-number">0</span>
                <span>Incoming Messages</span>
            </article>

            <article class="stat-card">
                <span class="stat-number">0</span>
                <span>Sent Messages</span>
            </article>
        </section>

        <section class="dashboard-grid">

            <section class="donation-data">
                <h1>Donation Information</h1>

                <div class="info-card">
                    <span class="info-label">Name</span>
                    <strong class="profile-name">
                        <span class="avatar" style="overflow:hidden;">
                            <?php if ($photoUrl): ?>
                                <img src="<?= e($photoUrl) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <?= e($initial) ?>
                            <?php endif; ?>
                        </span>
                        <?= e($user['name']) ?>
                    </strong>
                </div>

                <div class="info-card">
                    <span class="info-label">Availability Status</span>
                    <strong>
                        <?php if ($isAvailable): ?>
                            <span class="status">Available</span>
                        <?php else: ?>
                            <span class="status" style="background:#FDECEA;color:#B71C1C;">
                                Unavailable<?= $user['unavailable_until'] ? ' until ' . e($user['unavailable_until']) : '' ?>
                            </span>
                        <?php endif; ?>
                    </strong>
                </div>

                <div class="info-card">
                    <span class="info-label">Blood Type</span>
                    <strong><?= e($user['blood_type']) ?></strong>
                </div>

                <div class="info-card">
                    <span class="info-label">Location</span>
                    <strong><?= e($user['city']) ?>, <?= e($user['governorate_name']) ?></strong>
                </div>

                <div class="info-card">
                    <span class="info-label">Last Donation</span>
                    <strong><?= $lastDonation ? e($lastDonation) : 'No donation recorded' ?></strong>
                </div>

                <div class="info-card">
                    <span class="info-label">Registration Date</span>
                    <strong><?= e($user['created_at']) ?></strong>
                </div>

                <a href="profile.php" class="edit-button" style="display:inline-block;text-decoration:none;text-align:center;">Edit My Information</a>
            </section>

            <aside class="notifications">
                <h2>Latest Notifications</h2>
                <div class="empty-state">
                    You have no new notifications.
                </div>
            </aside>

        </section>
    </main>

<?php account_footer(); ?>
</body>
</html>
