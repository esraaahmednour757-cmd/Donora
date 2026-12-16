<?php
require __DIR__ . '/../../php/account.php';

$self         = BASE_URL . '/pages/profile/profile.php';
$allowedBlood = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

$governorates = $pdo->query('SELECT id, name FROM governorates ORDER BY name')->fetchAll();

// ---------- حفظ التعديلات ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('errors', ['Your session expired. Please try again.']);
        redirect($self);
    }

    $name          = trim($_POST['displayName'] ?? '');
    $bloodType     = $_POST['bloodType'] ?? '';
    $gender        = $_POST['gender'] ?? '';
    $governorateId = (int)($_POST['governorate'] ?? 0);
    $city          = trim($_POST['city'] ?? '');
    $dob           = trim($_POST['dateOfBirth'] ?? '');
    $bio           = trim($_POST['bio'] ?? '');
    $lastActive    = $_POST['lastActive'] ?? 'private';

    $errors = [];

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter your display name (up to 100 characters).';
    }
    if (!in_array($bloodType, $allowedBlood, true)) {
        $errors[] = 'Please select a valid blood type.';
    }
    if (!in_array($gender, ['', 'female', 'male'], true)) {
        $errors[] = 'Please select a valid gender.';
    }
    if ($city === '' || mb_strlen($city) > 100) {
        $errors[] = 'Please enter your city (up to 100 characters).';
    }
    if (mb_strlen($bio) > 1000) {
        $errors[] = 'Bio must be 1000 characters or fewer.';
    }

    $stmt = $pdo->prepare('SELECT id FROM governorates WHERE id = ?');
    $stmt->execute([$governorateId]);
    if (!$stmt->fetch()) {
        $errors[] = 'Please select a valid governorate.';
    }

    $dobValue = null;
    if ($dob !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$d || $d->format('Y-m-d') !== $dob) {
            $errors[] = 'Please enter a valid date of birth.';
        } elseif ($dob > date('Y-m-d')) {
            $errors[] = 'Date of birth cannot be in the future.';
        } else {
            $dobValue = $dob;
        }
    }

    // ---------- الصورة (اختيارية) ----------
    $newPhoto  = null;
    $newPath   = null;
    $uploadDir = __DIR__ . '/../../uploads/profiles';

    if (!$errors && isset($_FILES['profilePicture']) && $_FILES['profilePicture']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profilePicture'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Could not upload the profile picture. Please try again.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Profile picture must be 2MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

            if (!isset($allowedTypes[$mime]) || @getimagesize($file['tmp_name']) === false) {
                $errors[] = 'Profile picture must be a JPG, PNG or WEBP image.';
            } else {
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newPhoto = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                $newPath  = $uploadDir . '/' . $newPhoto;
                if (!move_uploaded_file($file['tmp_name'], $newPath)) {
                    $errors[] = 'Could not save the profile picture.';
                    $newPhoto = $newPath = null;
                }
            }
        }
    }

    if ($errors) {
        if ($newPath && is_file($newPath)) {
            unlink($newPath);
        }
        flash_set('errors', $errors);
        flash_set('old', [
            'displayName' => $name,
            'bloodType'   => $bloodType,
            'gender'      => $gender,
            'governorate' => $governorateId,
            'city'        => $city,
            'dateOfBirth' => $dob,
            'bio'         => $bio,
            'lastActive'  => $lastActive,
        ]);
        redirect($self);
    }

    // ---------- UPDATE ----------
    try {
        $pdo->prepare(
            'UPDATE users
                SET name = ?, blood_type = ?, gender = ?, governorate_id = ?, city = ?,
                    date_of_birth = ?, bio = ?, photo = ?, show_last_active = ?
              WHERE id = ?'
        )->execute([
            $name,
            $bloodType,
            $gender === '' ? null : $gender,
            $governorateId,
            $city,
            $dobValue,
            $bio === '' ? null : $bio,
            $newPhoto ?? $user['photo'],
            $lastActive === 'public' ? 1 : 0,
            $userId,
        ]);

        // امسحي الصورة القديمة بعد نجاح الحفظ
        if ($newPhoto && !empty($user['photo'])) {
            $oldFile = $uploadDir . '/' . basename($user['photo']);
            if (is_file($oldFile)) {
                unlink($oldFile);
            }
        }
    } catch (PDOException $ex) {
        if ($newPath && is_file($newPath)) {
            unlink($newPath);
        }
        error_log('Profile update failed: ' . $ex->getMessage());
        flash_set('errors', ['Something went wrong. Please try again.']);
        redirect($self);
    }

    flash_set('success', 'Your profile has been updated successfully.');
    redirect($self);
}

// ---------- GET: القيم اللي هتتعرض في الفورم ----------
$old = flash_get('old', []);

$form = [
    'displayName' => $old['displayName'] ?? $user['name'],
    'bloodType'   => $old['bloodType']   ?? $user['blood_type'],
    'gender'      => $old['gender']      ?? ($user['gender'] ?? ''),
    'governorate' => (int)($old['governorate'] ?? $user['governorate_id']),
    'city'        => $old['city']        ?? $user['city'],
    'dateOfBirth' => $old['dateOfBirth'] ?? ($user['date_of_birth'] ?? ''),
    'bio'         => $old['bio']         ?? ($user['bio'] ?? ''),
    'lastActive'  => $old['lastActive']  ?? ($user['show_last_active'] ? 'public' : 'private'),
];

$photoUrl = !empty($user['photo'])
    ? BASE_URL . '/uploads/profiles/' . rawurlencode(basename($user['photo']))
    : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donora | Edit Profile</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        :root {
            --blue: #1565C0;
            --blue-dark: #0D47A1;
            --blue-light: #E3F2FD;
            --blue-pale: #F5F9FF;
            --text: #263238;
            --muted: #64748B;
            --border: #E2E8F0;
            --white: #FFFFFF;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: var(--blue-pale);
            color: var(--text);
            min-height: 100vh;
            padding: 32px 15px;
        }

        /* Form Container */
        .profile-container {
            max-width: 740px;
            margin: 0 auto;
            padding: 24px 20px 20px;
            background-color: var(--white);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 12px 35px rgba(13, 71, 161, 0.08);
        }

        /* Form Labels */
        .form-label {
            display: block;
            margin-bottom: 7px;
            color: var(--text);
            font-size: 15px;
            font-weight: 700;
        }

        /* Form Inputs */
        .form-control,
        .form-select {
            min-height: 44px;
            border: 1px solid #D8DEE8;
            border-radius: 8px;
            color: var(--text);
            background-color: var(--white);
            font-size: 15px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(21, 101, 192, 0.13);
        }

        input[type="file"].form-control {
            padding: 6px 10px;
        }

        textarea.form-control {
            min-height: 110px;
            resize: vertical;
        }

        /* Save Button */
        .save-btn {
            width: 100%;
            min-height: 47px;
            margin-top: 14px;
            border: none;
            border-radius: 8px;
            background-color: var(--blue);
            color: var(--white);
            font-size: 16px;
            font-weight: 700;
            transition: background-color 0.2s ease;
        }

        .save-btn:hover {
            background-color: var(--blue-dark);
            color: var(--white);
        }

        /* Optional Section Heading */
        .page-title {
            margin-bottom: 22px;
            color: var(--blue-dark);
            font-size: 23px;
            font-weight: 700;
        }


        .alert-box { margin-bottom: 18px; padding: 12px 16px; border-radius: 8px; font-size: 14px; }
        .alert-error { background: #FDECEA; color: #B71C1C; border: 1px solid #F5C6CB; }
        .alert-success { background: #E8F5E9; color: #1B5E20; border: 1px solid #C8E6C9; }
        .alert-error ul { margin: 0; padding-left: 18px; }
        .current-photo { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
        .current-photo img { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid var(--blue-light); }

        @media (max-width: 576px) {
            body {
                padding: 16px 10px;
            }

            .profile-container {
                padding: 20px 15px;
            }

            .page-title {
                font-size: 21px;
            }
        }
    </style>
<link rel="stylesheet" href="../../css/layout.css">
<style>.d-header{margin:-32px -15px 32px;width:calc(100% + 30px)}.d-footer{margin:40px -15px -32px;width:calc(100% + 30px)}@media(max-width:576px){.d-header{margin:-16px -10px 16px;width:calc(100% + 20px)}.d-footer{margin:24px -10px -16px;width:calc(100% + 20px)}}</style>
<style>
        .flash{margin:0 0 18px;padding:12px 16px;border-radius:8px;font-size:14px;line-height:1.5;font-family:Arial,Helvetica,sans-serif}
        .flash-error{background:#FDECEA;color:#B71C1C;border:1px solid #F5C6CB}
        .flash-success{background:#E8F5E9;color:#1B5E20;border:1px solid #C8E6C9}
        .flash ul{margin:0;padding-left:18px}
</style>
</head>

<body>
<?php account_header(); account_tabs('profile'); ?>

    <main class="container">
        <section class="profile-container">

            <h1 class="page-title">Edit Profile</h1>

            <?= flash_box() ?>

            <form action="profile.php" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <!-- Display Name -->
                <div class="mb-3">
                    <label for="displayName" class="form-label">Display Name</label>
                    <input type="text" class="form-control" id="displayName" name="displayName"
                           value="<?= e($form['displayName']) ?>" maxlength="100"
                           placeholder="Enter your display name" required>
                </div>

                <!-- Profile Picture -->
                <div class="mb-3">
                    <label for="profilePicture" class="form-label">Profile Picture (Optional)</label>

                    <?php if ($photoUrl): ?>
                        <div class="current-photo">
                            <img src="<?= e($photoUrl) ?>" alt="Current profile picture">
                            <small class="text-muted">Choose a new file to replace it.</small>
                        </div>
                    <?php endif; ?>

                    <input type="file" class="form-control" id="profilePicture" name="profilePicture"
                           accept="image/jpeg,image/png,image/webp">
                    <small class="text-muted">JPG, PNG or WEBP, up to 2MB.</small>
                </div>

                <!-- Blood Type and Gender -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="bloodType" class="form-label">Blood Type</label>
                        <select class="form-select" id="bloodType" name="bloodType" required>
                            <option value="A+" <?= $form['bloodType'] === 'A+' ? 'selected' : '' ?>>A+</option>
                            <option value="A-" <?= $form['bloodType'] === 'A-' ? 'selected' : '' ?>>A-</option>
                            <option value="B+" <?= $form['bloodType'] === 'B+' ? 'selected' : '' ?>>B+</option>
                            <option value="B-" <?= $form['bloodType'] === 'B-' ? 'selected' : '' ?>>B-</option>
                            <option value="AB+" <?= $form['bloodType'] === 'AB+' ? 'selected' : '' ?>>AB+</option>
                            <option value="AB-" <?= $form['bloodType'] === 'AB-' ? 'selected' : '' ?>>AB-</option>
                            <option value="O+" <?= $form['bloodType'] === 'O+' ? 'selected' : '' ?>>O+</option>
                            <option value="O-" <?= $form['bloodType'] === 'O-' ? 'selected' : '' ?>>O-</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="gender" class="form-label">Gender</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="" <?= $form['gender'] === '' ? 'selected' : '' ?>>Prefer not to say</option>
                            <option value="female" <?= $form['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                            <option value="male" <?= $form['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                        </select>
                    </div>
                </div>

                <!-- Governorate and City -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="governorate" class="form-label">Governorate</label>
                        <select class="form-select" id="governorate" name="governorate" required>
                            <?php foreach ($governorates as $g): ?>
                                <option value="<?= (int)$g['id'] ?>" <?= $form['governorate'] === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="city" class="form-label">City / Center</label>
                        <input type="text" class="form-control" id="city" name="city"
                               value="<?= e($form['city']) ?>" maxlength="100"
                               placeholder="Enter your city or center" required>
                    </div>
                </div>

                <!-- Date of Birth -->
                <div class="mb-3">
                    <label for="dateOfBirth" class="form-label">Date of Birth</label>
                    <input type="date" class="form-control" id="dateOfBirth" name="dateOfBirth"
                           value="<?= e($form['dateOfBirth']) ?>" max="<?= date('Y-m-d') ?>">
                </div>

                <!-- Short Bio -->
                <div class="mb-3">
                    <label for="bio" class="form-label">Short Bio</label>
                    <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="1000"
                              placeholder="Tell us a little about yourself..."><?= e($form['bio']) ?></textarea>
                </div>

                <!-- Last Active Status -->
                <div class="mb-3">
                    <label for="lastActive" class="form-label">Last Active Status</label>
                    <select class="form-select" id="lastActive" name="lastActive">
                        <option value="private" <?= $form['lastActive'] === 'private' ? 'selected' : '' ?>>Private</option>
                        <option value="public" <?= $form['lastActive'] === 'public' ? 'selected' : '' ?>>Public</option>
                    </select>
                </div>

                <!-- Save Button -->
                <button type="submit" class="btn save-btn">Save Changes</button>

            </form>
        </section>
    </main>

    <!-- Bootstrap 5 JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php account_footer(); ?>
</body>
</html>
