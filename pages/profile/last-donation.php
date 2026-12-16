<?php
require __DIR__ . '/../../php/account.php';

$self = BASE_URL . '/pages/profile/last-donation.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('errors', ['Your session expired. Please try again.']);
        redirect($self);
    }

    $date = trim($_POST['donationDate'] ?? '');
    $d    = DateTime::createFromFormat('Y-m-d', $date);

    if (!$d || $d->format('Y-m-d') !== $date) {
        flash_set('errors', ['Please select your donation date.']);
        redirect($self);
    }
    if ($date > date('Y-m-d')) {
        flash_set('errors', ['Donation date cannot be in the future.']);
        redirect($self);
    }
    if ($date < '1950-01-01') {
        flash_set('errors', ['Please enter a valid donation date.']);
        redirect($self);
    }

    $stmt = $pdo->prepare('SELECT id FROM donations WHERE user_id = ? AND donation_date = ?');
    $stmt->execute([$userId, $date]);
    if ($stmt->fetch()) {
        flash_set('errors', ['You already recorded a donation on this date.']);
        redirect($self);
    }

    try {
        $pdo->beginTransaction();

        $pdo->prepare('INSERT INTO donations (user_id, donation_date) VALUES (?, ?)')
            ->execute([$userId, $date]);

        // الإخفاء 90 يوم بيتحسب من آخر تبرع
        $stmt = $pdo->prepare('SELECT MAX(donation_date) FROM donations WHERE user_id = ?');
        $stmt->execute([$userId]);
        $latest    = $stmt->fetchColumn();
        $hideUntil = (new DateTime($latest))->modify('+90 days')->format('Y-m-d');

        if ($hideUntil > date('Y-m-d')) {
            // لو المستخدم كان موقف نفسه لتاريخ أبعد، سيبي الأبعد
            if ((int)$user['is_available'] === 0 && $user['unavailable_until'] !== null
                && $user['unavailable_until'] > $hideUntil) {
                $hideUntil = $user['unavailable_until'];
            }
            $pdo->prepare('UPDATE users SET is_available = 0, unavailable_until = ? WHERE id = ?')
                ->execute([$hideUntil, $userId]);
        }

        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Donation insert failed: ' . $ex->getMessage());
        flash_set('errors', ['Something went wrong. Please try again.']);
        redirect($self);
    }

    $msg = 'Your last donation has been recorded.';
    if ($hideUntil > date('Y-m-d')) {
        $msg .= ' You will be hidden from donor searches until ' . $hideUntil . '.';
    }
    flash_set('success', $msg);
    redirect($self);
}

// ---------- GET ----------
$stmt = $pdo->prepare(
    'SELECT donation_date FROM donations WHERE user_id = ? ORDER BY donation_date DESC LIMIT 5'
);
$stmt->execute([$userId]);
$history = $stmt->fetchAll(PDO::FETCH_COLUMN);
$lastDonation = $history[0] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donora | Last Donation</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">


    <style>

        /* ================= GENERAL ================= */

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f8ff;
            color: #1e293b;
            margin: 0;
            min-height: 100vh;
        }


        /* ================= MAIN CONTAINER ================= */

        .donation-container {
            max-width: 1100px;
            margin: 35px auto;
            padding: 0 15px;
        }

        .donation-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 10px 35px rgba(15, 23, 42, 0.05);
        }


        /* ================= TITLE ================= */

        .page-title {
            color: #1554a5;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 25px;
        }


        /* ================= FORM ================= */

        .form-label {
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 10px;
        }

        .form-control {
            height: 50px;
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            font-size: 16px;
            padding: 12px;
        }

        .form-control:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
        }


        /* ================= CONFIRM BUTTON ================= */

        .confirm-btn {
            width: 100%;
            height: 50px;
            background-color: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            transition: 0.2s;
        }

        .confirm-btn:hover {
            background-color: #1d4ed8;
        }


        /* ================= INFO ALERT ================= */

        .info-alert {
            background-color: #eaf8f4;
            border: 1px solid #d5e8df;
            border-radius: 8px;
            padding: 16px;
            color: #155e52;
            font-size: 15px;
            line-height: 1.7;
            margin-top: 15px;
        }


        /* ================= SUCCESS ALERT ================= */

        .success-alert {
            background-color: #eaf8f4;
            border: 1px solid #b7e8dc;
            color: #155e52;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            font-size: 16px;
        }

        .success-alert i {
            margin-right: 8px;
        }


        /* ================= LAST DONATION CARD ================= */

        .last-donation-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .last-donation-label {
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
        }

        .last-donation-date {
            font-size: 16px;
            color: #1554a5;
            font-weight: 600;
        }


        /* ================= FOOTER ================= */

        .footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 35px 6%;
            margin-top: 100px;
        }

        .footer-logo {
            font-size: 26px;
            font-weight: 700;
            color: #1554a5;
        }

        .footer-logo i {
            color: #2563eb;
        }

        .footer p {
            color: #64748b;
            font-size: 16px;
        }

        .footer-links a {
            text-decoration: none;
            color: #64748b;
            margin: 0 10px;
            font-size: 16px;
        }

        .footer-links a:hover {
            color: #2563eb;
        }

        .social-links a {
            color: #64748b;
            font-size: 22px;
            margin: 0 8px;
            text-decoration: none;
        }

        .social-links a:hover {
            color: #2563eb;
        }

        .footer-bottom {
            border-top: 1px solid #cbd5e1;
            padding-top: 20px;
            margin-top: 25px;
            text-align: center;
            color: #64748b;
            font-size: 16px;
        }


        /* ================= RESPONSIVE ================= */

        @media (max-width: 768px) {

            .donation-container {
                margin: 25px auto;
            }

            .donation-card {
                padding: 18px;
            }

            .page-title {
                font-size: 23px;
            }

            .last-donation-card {
                margin-bottom: 20px;
            }

            .footer {
                text-align: center;
            }

            .footer-links,
            .social-links {
                margin-top: 20px;
            }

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
<?php account_header(); account_tabs('last-donation'); ?>

<!-- ================= MAIN CONTENT ================= -->
<main class="donation-container">

    <?= flash_box() ?>

    <div class="row g-4">

        <!-- ================= LAST DONATION DATE ================= -->
        <div class="col-lg-4 col-md-5">
            <div class="last-donation-card">
                <span class="last-donation-label">Last Donation Date</span>
                <span class="last-donation-date" id="lastDonationDate">
                    <?= $lastDonation ? e($lastDonation) : 'No donation recorded' ?>
                </span>
            </div>
        </div>

        <!-- ================= DONATION FORM ================= -->
        <div class="col-lg-8 col-md-7">
            <div class="donation-card">

                <h2 class="page-title">Last Donation</h2>

                <form action="last-donation.php" method="post" id="donationForm">
                    <?= csrf_field() ?>

                    <!-- Donation Date -->
                    <div class="mb-3">
                        <label for="donationDate" class="form-label">Donation Date</label>
                        <input type="date" id="donationDate" name="donationDate"
                               class="form-control" max="<?= e(date('Y-m-d')) ?>" required>
                    </div>

                    <!-- Confirm Button -->
                    <button type="submit" class="confirm-btn">
                        <i class="bi bi-check-circle"></i>
                        Confirm Donation
                    </button>

                    <!-- Information -->
                    <div class="info-alert">
                        After recording your last donation, your name will be hidden
                        from donors for 90 days from your donation date.
                    </div>
                </form>

                <?php if (count($history) > 1): ?>
                    <div style="margin-top:20px;font-size:14px;color:#64748B;">
                        <strong style="color:#263238;">Previous donations</strong>
                        <ul style="margin:8px 0 0;padding-left:18px;">
                            <?php foreach (array_slice($history, 1) as $h): ?>
                                <li><?= e($h) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </div>
</main>

<?php account_footer(); ?>
</body>
</html>
