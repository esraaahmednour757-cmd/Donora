<?php
require __DIR__ . '/../session.php';
require __DIR__ . '/../db.php';

$backUrl = BASE_URL . '/pages/auth/create-account.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($backUrl);
}

// ---------- قراءة البيانات ----------
$name          = trim($_POST['name'] ?? '');
$email         = strtolower(trim($_POST['email'] ?? ''));
$password      = $_POST['password'] ?? '';
$confirm       = $_POST['confirmPassword'] ?? '';
$phone         = preg_replace('/[\s\-]/', '', $_POST['phone'] ?? '');
$bloodType     = $_POST['bloodType'] ?? '';
$governorateId = (int)($_POST['governorate'] ?? 0);
$city          = trim($_POST['city'] ?? '');
$methodsInput  = $_POST['contactMethod'] ?? [];
if (!is_array($methodsInput)) {
    $methodsInput = [];
}

// الفورم بيبعت WhatsApp / Email / Phone Call، والداتابيس عايزة whatsapp / email / phone
$methodMap = ['WhatsApp' => 'whatsapp', 'Email' => 'email', 'Phone Call' => 'phone'];
$methods = [];
foreach ($methodsInput as $m) {
    if (isset($methodMap[$m])) {
        $methods[$methodMap[$m]] = true;
    }
}
$methods = array_keys($methods);

// ---------- التحقق ----------
$errors = [];

if ($name === '' || mb_strlen($name) > 100) {
    $errors[] = 'Please enter your full name (up to 100 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $errors[] = 'Please enter a valid email address.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}
if ($password !== $confirm) {
    $errors[] = 'Passwords do not match.';
}
if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
    $errors[] = 'Please enter a valid phone number.';
}
$allowedBlood = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
if (!in_array($bloodType, $allowedBlood, true)) {
    $errors[] = 'Please select your blood type.';
}
if ($city === '' || mb_strlen($city) > 100) {
    $errors[] = 'Please enter your city or center.';
}
if (empty($_POST['terms']) || empty($_POST['privacy'])) {
    $errors[] = 'You must agree to the Terms and the Privacy Policy.';
}

if ($governorateId > 0) {
    $stmt = $pdo->prepare('SELECT id FROM governorates WHERE id = ?');
    $stmt->execute([$governorateId]);
    if (!$stmt->fetch()) {
        $errors[] = 'Please select a valid governorate.';
    }
} else {
    $errors[] = 'Please select your governorate.';
}

// إيميل أو تليفون متسجل قبل كده (اللوجن بيقبل الاتنين فلازم يبقوا مميزين)
if (!$errors) {
    $stmt = $pdo->prepare('SELECT email, phone FROM users WHERE email = ? OR phone = ?');
    $stmt->execute([$email, $phone]);
    foreach ($stmt->fetchAll() as $row) {
        if (strcasecmp($row['email'], $email) === 0) {
            $errors[] = 'This email is already registered.';
        }
        if ($row['phone'] === $phone) {
            $errors[] = 'This phone number is already registered.';
        }
    }
    $errors = array_unique($errors);
}

// ---------- الصورة (اختيارية) ----------
$photoName = null;
$photoPath = null;

if (!$errors && isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['photo'];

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
            $dir = __DIR__ . '/../../uploads/profiles';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $photoName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
            $photoPath = $dir . '/' . $photoName;
            if (!move_uploaded_file($file['tmp_name'], $photoPath)) {
                $errors[] = 'Could not save the profile picture.';
                $photoName = $photoPath = null;
            }
        }
    }
}

// ---------- لو فيه أخطاء ارجعي للفورم ----------
function back_with_errors(array $errors, array $old, string $url)
{
    flash_set('errors', $errors);
    flash_set('old', $old);
    redirect($url);
}

$old = [
    'name'          => $name,
    'email'         => $email,
    'phone'         => $phone,
    'bloodType'     => $bloodType,
    'governorate'   => $governorateId,
    'city'          => $city,
    'contactMethod' => $methodsInput,
];

if ($errors) {
    if ($photoPath && is_file($photoPath)) {
        unlink($photoPath);
    }
    back_with_errors($errors, $old, $backUrl);
}

// ---------- الحفظ ----------
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, phone, blood_type, governorate_id, city, photo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $name,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $phone,
        $bloodType,
        $governorateId,
        $city,
        $photoName,
    ]);
    $userId = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO user_contact_methods (user_id, method, value) VALUES (?, ?, ?)');
    foreach ($methods as $method) {
        $value = ($method === 'email') ? $email : $phone;
        $ins->execute([$userId, $method, $value]);
    }

    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($photoPath && is_file($photoPath)) {
        unlink($photoPath);
    }
    error_log('Register failed: ' . $ex->getMessage());

    $msg = ($ex->getCode() === '23000')
        ? 'This email is already registered.'
        : 'Something went wrong. Please try again.';
    back_with_errors([$msg], $old, $backUrl);
}

flash_set('success', 'Account created successfully. You can log in now.');
redirect(BASE_URL . '/pages/auth/login.php');
