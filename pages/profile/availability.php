<?php
require __DIR__ . '/../../php/account.php';

$self = BASE_URL . '/pages/profile/availability.php';
$days = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
$timeRe = '/^([01]\d|2[0-3]):[0-5]\d$/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('errors', ['Your session expired. Please try again.']);
        redirect($self);
    }

    $action = $_POST['action'] ?? 'save';

    // ---------- Resume Availability ----------
    if ($action === 'resume') {
        $pdo->prepare('UPDATE users SET is_available = 1, unavailable_until = NULL WHERE id = ?')
            ->execute([$userId]);
        flash_set('success', 'You are visible to donors again.');
        redirect($self);
    }

    // ---------- Stop Availability ----------
    if ($action === 'stop') {
        $until = trim($_POST['unavailableUntil'] ?? '');
        $d     = DateTime::createFromFormat('Y-m-d', $until);

        if (!$d || $d->format('Y-m-d') !== $until) {
            flash_set('errors', ['Please choose the date you will be unavailable until.']);
            redirect($self);
        }
        if ($until <= date('Y-m-d')) {
            flash_set('errors', ['The date must be after today.']);
            redirect($self);
        }

        $pdo->prepare('UPDATE users SET is_available = 0, unavailable_until = ? WHERE id = ?')
            ->execute([$until, $userId]);
        flash_set('success', 'Your availability has been temporarily stopped until ' . $until . '.');
        redirect($self);
    }

    // ---------- Save weekly schedule ----------
    $rows   = [];
    $errors = [];
    $oldDays = [];
    $postDays  = is_array($_POST['days'] ?? null)  ? $_POST['days']  : [];
    $postStart = is_array($_POST['start'] ?? null) ? $_POST['start'] : [];
    $postEnd   = is_array($_POST['end'] ?? null)   ? $_POST['end']   : [];

    foreach ($days as $day) {
        if (empty($postDays[$day])) {
            continue;
        }
        $start = (string)($postStart[$day] ?? '');
        $end   = (string)($postEnd[$day] ?? '');
        $oldDays[$day] = ['start' => $start, 'end' => $end];

        if (!preg_match($timeRe, $start) || !preg_match($timeRe, $end)) {
            $errors[] = ucfirst($day) . ': please enter a valid start and end time.';
        } elseif ($end <= $start) {
            $errors[] = ucfirst($day) . ': end time must be after start time.';
        } else {
            $rows[] = [$day, $start . ':00', $end . ':00'];
        }
    }
    if (!$oldDays) {
        $errors[] = 'Please select at least one day.';
    }

    if ($errors) {
        flash_set('errors', $errors);
        flash_set('old_days', $oldDays);
        redirect($self);
    }

    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM donor_availability WHERE user_id = ?')->execute([$userId]);
        $ins = $pdo->prepare(
            'INSERT INTO donor_availability (user_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)'
        );
        foreach ($rows as $r) {
            $ins->execute([$userId, $r[0], $r[1], $r[2]]);
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Availability update failed: ' . $ex->getMessage());
        flash_set('errors', ['Something went wrong. Please try again.']);
        redirect($self);
    }

    flash_set('success', 'Your availability has been saved.');
    redirect($self);
}

// ---------- GET ----------
$schedule = flash_get('old_days', []);

if (!$schedule) {
    $stmt = $pdo->prepare('SELECT day_of_week, start_time, end_time FROM donor_availability WHERE user_id = ?');
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $r) {
        $schedule[$r['day_of_week']] = [
            'start' => substr($r['start_time'], 0, 5),
            'end'   => substr($r['end_time'], 0, 5),
        ];
    }
}

// أول مرة: كل الأيام مفعّلة من 00:00 لـ 23:59 (زي التصميم الأصلي)
if (!$schedule) {
    foreach ($days as $day) {
        $schedule[$day] = ['start' => '00:00', 'end' => '23:59'];
    }
}

$isHidden = (int)$user['is_available'] === 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Donora | Availability Settings</title>

    <!-- Bootstrap CSS -->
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

        .availability-container {
            width: 100%;
            max-width: 1000px;
            margin: 32px auto;
            padding: 0 15px;
        }

        .availability-card {
            background-color: #ffffff;
            padding: 25px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 10px 35px rgba(15, 23, 42, 0.05);
        }


        /* ================= TITLE ================= */

        .section-title {
            color: #1554a5;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 25px;
        }

        .section-subtitle {
            color: #64748b;
            font-size: 15px;
            margin-bottom: 25px;
        }


        /* ================= WEEKLY SCHEDULE ================= */

        .schedule-section {
            margin-bottom: 35px;
        }

        .schedule-header {
            display: grid;
            grid-template-columns: 1.2fr 1fr 1fr;
            gap: 15px;
            padding: 0 15px;
            margin-bottom: 15px;
        }

        .schedule-header span {
            font-size: 15px;
            font-weight: 600;
            color: #64748b;
        }

        .schedule-row {
            display: grid;
            grid-template-columns: 1.2fr 1fr 1fr;
            align-items: center;
            gap: 15px;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 12px;
            background-color: #ffffff;
            transition: 0.2s;
        }

        .schedule-row:hover {
            background-color: #f8fbff;
            border-color: #cbd5e1;
        }


        /* Day Checkbox */

        .day-checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .day-checkbox input {
            width: 18px;
            height: 18px;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .day-checkbox label {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
            cursor: pointer;
        }


        /* Time Inputs */

        .time-input {
            width: 100%;
            height: 45px;
            padding: 8px 12px;
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            font-size: 15px;
            color: #1e293b;
            background-color: #ffffff;
            outline: none;
        }

        .time-input:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
        }

        .time-input:disabled {
            background-color: #f1f5f9;
            color: #94a3b8;
            cursor: not-allowed;
        }


        /* ================= TEMPORARY UNAVAILABILITY ================= */

        .temporary-section {
            background-color: #f8fbff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 30px;
        }

        .temporary-section h3 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 15px;
        }

        .temporary-section p {
            font-size: 15px;
            color: #64748b;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .temporary-section label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .temporary-section input {
            width: 100%;
            height: 48px;
            padding: 10px 13px;
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            font-size: 16px;
            margin-bottom: 15px;
            outline: none;
        }

        .temporary-section input:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
        }


        /* Stop Availability Button */

        .stop-btn {
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 12px 20px;
            font-size: 15px;
            font-weight: 600;
            transition: 0.2s;
        }

        .stop-btn:hover {
            background-color: #1d4ed8;
        }


        /* ================= SAVE BUTTON ================= */

        .save-btn {
            width: 100%;
            height: 48px;
            background-color: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .save-btn:hover {
            background-color: #1d4ed8;
        }


        /* ================= FOOTER ================= */

        .footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 35px 6%;
            margin-top: 50px;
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

            .availability-container {
                margin: 25px auto;
            }

            .availability-card {
                padding: 18px;
            }

            .section-title {
                font-size: 23px;
            }

            .schedule-header {
                display: none;
            }

            .schedule-row {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                padding: 15px;
            }

            .day-checkbox {
                grid-column: 1 / -1;
                margin-bottom: 5px;
            }

            .schedule-row .time-input {
                width: 100%;
            }

            .temporary-section {
                padding: 18px;
            }

            .footer {
                text-align: center;
            }

            .footer-links,
            .social-links {
                margin-top: 20px;
            }

        }
        /* ================= AVAILABILITY STATUS ================= */

.availability-alert {
    background-color: #eafaf6;
    border: 1px solid #b7e8dc;
    color: #155e52;
    padding: 16px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 16px;
}

.availability-alert i {
    margin-right: 8px;
}

.status-container {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 20px;
}

.status-badge {
    background-color: #dff5f1;
    color: #0f766e;
    padding: 8px 18px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
}


/* ================= HIDDEN STATE ================= */

.hidden-state {
    background-color: #f8fbff;
}

.hidden-state h3 {
    font-size: 22px;
    color: #1e293b;
}

.hidden-state p {
    color: #64748b;
    line-height: 1.7;
}


/* ================= RESUME BUTTON ================= */

.resume-btn {
    background-color: #dc2626;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px 20px;
    font-size: 15px;
    font-weight: 600;
    transition: 0.2s;
}

.resume-btn:hover {
    background-color: #b91c1c;
}


/* ================= STOP BUTTON ================= */

.stop-btn {
    background-color: #0f766e;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px 20px;
    font-size: 15px;
    font-weight: 600;
    transition: 0.2s;
}

.stop-btn:hover {
    background-color: #115e59;
}


/* ================= SAVE BUTTON ================= */

.save-btn {
    margin-top: 10px;
}


/* Bootstrap display helper */

.d-none {
    display: none !important;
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
<?php account_header(); account_tabs('availability'); ?>

<!-- ================= AVAILABILITY SETTINGS ================= -->
<main class="availability-container">

    <?= flash_box() ?>

    <!-- Availability Status Alert -->
    <div class="availability-alert <?= $isHidden ? '' : 'd-none' ?>">
        <i class="bi bi-check-circle"></i>
        Your availability has been temporarily stopped<?= $isHidden && $user['unavailable_until'] ? ' until ' . e($user['unavailable_until']) : '' ?>.
    </div>

    <!-- Availability Status -->
    <div class="status-container <?= $isHidden ? '' : 'd-none' ?>">
        <span class="status-badge">Unavailable</span>
    </div>

    <div class="availability-card">

        <h2 class="section-title">Availability Settings</h2>
        <p class="section-subtitle">
            Select the days and times you are available to donate blood.
        </p>

        <form action="availability.php" method="post">
            <?= csrf_field() ?>

            <!-- زرار مخفي عشان الـ Enter يعمل Save مش Stop -->
            <button type="submit" name="action" value="save" class="d-none" tabindex="-1" aria-hidden="true"></button>

            <!-- ================= WEEKLY SCHEDULE ================= -->
            <section class="schedule-section">

                <div class="schedule-header">
                    <span>Day</span>
                    <span>Start Time</span>
                    <span>End Time</span>
                </div>

            <!-- Saturday -->
            <?php $on = isset($schedule['saturday']); ?>
            <div class="schedule-row">
                <div class="day-checkbox">
                    <input type="checkbox" id="saturday" name="days[saturday]" value="1" <?= $on ? 'checked' : '' ?>>
                    <label for="saturday">Saturday</label>
                </div>
                <input type="time" class="time-input" name="start[saturday]"
                       value="<?= e($schedule['saturday']['start'] ?? '00:00') ?>" <?= $on ? '' : 'disabled' ?>>
                <input type="time" class="time-input" name="end[saturday]"
                       value="<?= e($schedule['saturday']['end'] ?? '23:59') ?>" <?= $on ? '' : 'disabled' ?>>
            </div>

            <!-- Sunday -->
            <?php $on = isset($schedule['sunday']); ?>
            <div class="schedule-row">
                <div class="day-checkbox">
                    <input type="checkbox" id="sunday" name="days[sunday]" value="1" <?= $on ? 'checked' : '' ?>>
                    <label for="sunday">Sunday</label>
                </div>
                <input type="time" class="time-input" name="start[sunday]"
                       value="<?= e($schedule['sunday']['start'] ?? '00:00') ?>" <?= $on ? '' : 'disabled' ?>>
                <input type="time" class="time-input" name="end[sunday]"
                       value="<?= e($schedule['sunday']['end'] ?? '23:59') ?>" <?= $on ? '' : 'disabled' ?>>
            </div>

            <!-- Monday -->
            <?php $on = isset($schedule['monday']); ?>
            <div class="schedule-row">
                <div class="day-checkbox">
                    <input type="checkbox" id="monday" name="days[monday]" value="1" <?= $on ? 'checked' : '' ?>>
                    <label for="monday">Monday</label>
                </div>
                <input type="time" class="time-input" name="start[monday]"
                       value="<?= e($schedule['monday']['start'] ?? '00:00') ?>" <?= $on ? '' : 'disabled' ?>>
                <input type="time" class="time-input" name="end[monday]"
                       value="<?= e($schedule['monday']['end'] ?? '23:59') ?>" <?= $on ? '' : 'disabled' ?>>
            </div>

            <!-- Tuesday -->
            <?php $on = isset($schedule['tuesday']); ?>
            <div class="schedule-row">
                <div class="day-checkbox">
                    <input type="checkbox" id="tuesday" name="days[tuesday]" value="1" <?= $on ? 'checked' : '' ?>>
                    <label for="tuesday">Tuesday</label>
                </div>
                <input type="time" class="time-input" name="start[tuesday]"
                       value="<?= e($schedule['tuesday']['start'] ?? '00:00') ?>" <?= $on ? '' : 'disabled' ?>>
                <input type="time" class="time-input" name="end[tuesday]"
                       value="<?= e($schedule['tuesday']['end'] ?? '23:59') ?>" <?= $on ? '' : 'disabled' ?>>
            </div>

            <!-- Wednesday -->
            <?php $on = isset($schedule['wednesday']); ?>
            <div class="schedule-row">
                <div class="day-checkbox">
                    <input type="checkbox" id="wednesday" name="days[wednesday]" value="1" <?= $on ? 'checked' : '' ?>>
                    <label for="wednesday">Wednesday</label>
                </div>
                <input type="time" class="time-input" name="start[wednesday]"
                       value="<?= e($schedule['wednesday']['start'] ?? '00:00') ?>" <?= $on ? '' : 'disabled' ?>>
                <input type="time" class="time-input" name="end[wednesday]"
                       value="<?= e($schedule['wednesday']['end'] ?? '23:59') ?>" <?= $on ? '' : 'disabled' ?>>
            </div>

            <!-- Thursday -->
            <?php $on = isset($schedule['thursday']); ?>
            <div class="schedule-row">
                <div class="day-checkbox">
                    <input type="checkbox" id="thursday" name="days[thursday]" value="1" <?= $on ? 'checked' : '' ?>>
                    <label for="thursday">Thursday</label>
                </div>
                <input type="time" class="time-input" name="start[thursday]"
                       value="<?= e($schedule['thursday']['start'] ?? '00:00') ?>" <?= $on ? '' : 'disabled' ?>>
                <input type="time" class="time-input" name="end[thursday]"
                       value="<?= e($schedule['thursday']['end'] ?? '23:59') ?>" <?= $on ? '' : 'disabled' ?>>
            </div>

            <!-- Friday -->
            <?php $on = isset($schedule['friday']); ?>
            <div class="schedule-row">
                <div class="day-checkbox">
                    <input type="checkbox" id="friday" name="days[friday]" value="1" <?= $on ? 'checked' : '' ?>>
                    <label for="friday">Friday</label>
                </div>
                <input type="time" class="time-input" name="start[friday]"
                       value="<?= e($schedule['friday']['start'] ?? '00:00') ?>" <?= $on ? '' : 'disabled' ?>>
                <input type="time" class="time-input" name="end[friday]"
                       value="<?= e($schedule['friday']['end'] ?? '23:59') ?>" <?= $on ? '' : 'disabled' ?>>
            </div>

            </section>

            <!-- ================= TEMPORARY UNAVAILABILITY ================= -->
            <?php if (!$isHidden): ?>
                <section class="temporary-section" id="temporarySection">
                    <h3>Temporary Unavailability</h3>
                    <p>You can hide your availability from the website until a specific date.</p>

                    <label for="unavailableUntil">Unavailable Until</label>
                    <input type="date" id="unavailableUntil" name="unavailableUntil"
                           min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>">

                    <button type="submit" name="action" value="stop" class="stop-btn">
                        <i class="bi bi-pause-circle"></i>
                        Stop Availability
                    </button>
                </section>
            <?php else: ?>
                <!-- Hidden State -->
                <section class="temporary-section hidden-state" id="hiddenSection">
                    <h3>You are currently hidden from the website</h3>
                    <p>If you want to become visible to donors again, click the button below.</p>

                    <button type="submit" name="action" value="resume" class="resume-btn">
                        <i class="bi bi-arrow-clockwise"></i>
                        Resume Availability
                    </button>
                </section>
            <?php endif; ?>

            <!-- ================= SAVE BUTTON ================= -->
            <button type="submit" name="action" value="save" class="save-btn">
                <i class="bi bi-check-circle"></i>
                Save Changes
            </button>

        </form>
    </div>
</main>

<?php account_footer(); ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Disable time inputs when day is unchecked -->
<script>
document.querySelectorAll('.day-checkbox input[type="checkbox"]').forEach(function (checkbox) {
    checkbox.addEventListener('change', function () {
        checkbox.closest('.schedule-row').querySelectorAll('.time-input').forEach(function (input) {
            input.disabled = !checkbox.checked;
        });
    });
});
</script>
</body>
</html>
