<?php
require __DIR__ . '/../../php/session.php';
require __DIR__ . '/../../php/db.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$self = BASE_URL . '/pages/articles/articles.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        flash_set('msg', 'Session expired or upload too large. Please try again.');
        redirect($self);
    }

    // مسح مقال: صاحبه أو الأدمن
    if (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare('SELECT id, user_id, image FROM articles WHERE id = ?');
        $stmt->execute([(int)$_POST['delete_id']]);
        $a = $stmt->fetch();

        if ($a && ($isAdmin || (int)$a['user_id'] === $userId)) {
            $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$a['id']]);
            if ($a['image']) {
                @unlink(__DIR__ . '/../../' . $a['image']);
            }
            flash_set('msg', 'Article deleted.');
        }
        redirect($self);
    }

    // إضافة مقال
    $title  = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $body   = trim($_POST['body'] ?? '');

    if (
        $title === '' || $author === '' || $body === ''
        || mb_strlen($title) > 150 || mb_strlen($author) > 60 || strlen($body) > 65000
    ) {
        flash_set('msg', 'Please fill in all fields correctly.');
        redirect($self);
    }

    $image = null;
    $file = $_FILES['image'] ?? null;

    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        $ext = $info ? ($types[$info['mime']] ?? null) : null;

        if (!$ext || $file['size'] > 1024 * 1024) {
            flash_set('msg', 'Image must be JPG, PNG, WEBP or GIF, max 1 MB.');
            redirect($self);
        }

        $dir = __DIR__ . '/../../uploads/articles';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], "$dir/$name")) {
            $image = "uploads/articles/$name";
        }
    }

    $pdo->prepare('INSERT INTO articles (user_id, title, author, body, image) VALUES (?, ?, ?, ?, ?)')
        ->execute([$userId, $title, $author, $body, $image]);

    flash_set('msg', 'Article published.');
    redirect($self);
}

$articles = $pdo->query('SELECT * FROM articles ORDER BY created_at DESC, id DESC')->fetchAll();
$msg = flash_get('msg');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Articles | Donora</title>
    <link rel="stylesheet" href="../../css/main.css">
    <link rel="stylesheet" href="../../css/layout.css">
</head>

<body>
    <header class="d-header">
        <a class="d-logo" href="../../index.php"><img src="../../images/logo.jpg" alt="Donora logo"><span>Donora</span></a>
        <nav class="d-nav">
            <a href="../../index.php">Home</a>
            <a href="../donation/find-donors.php">Find Donors</a>
            <a href="../donation/requests.php">Blood Requests</a>
            <a href="why-donate.html">Why Donate?</a>
            <a href="articles.php" class="active">Medical Articles</a>
            <a href="../profile/summary.php">My Account</a>
        </nav>
        <div class="d-actions">
            <?php if ($userId): ?>
                <a class="d-login" href="../../php/auth/logout.php">Logout</a>
            <?php else: ?>
                <a class="d-register" href="../auth/create-account.php">Create Account</a>
                <a class="d-login" href="../auth/login.php">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="add-article-section">
        <div class="container">
            <?php if ($msg): ?><p style="width:100%"><?= e($msg) ?></p><?php endif; ?>

            <?php if ($userId): ?>
                <button type="button" class="add-article-btn"
                    onclick="const f = document.getElementById('article-form'); f.hidden = !f.hidden;">+ Add Article</button>

                <form class="article-form" id="article-form" method="post" enctype="multipart/form-data" hidden>
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <input name="title" placeholder="Article title" required maxlength="150">
                    <input name="author" placeholder="Author name" required maxlength="60">
                    <textarea name="body" rows="8" placeholder="Article text" required></textarea>
                    <label>Image (optional, max 1 MB) <input type="file" name="image" accept="image/*"></label>
                    <button type="submit" class="read-btn">Publish</button>
                </form>
            <?php else: ?>
                <a class="add-article-btn" href="../auth/login.php">Login to add an article</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="articles-section">
        <div class="container" id="article-list">
            <?php if (!$articles): ?><p>No articles yet.</p><?php endif; ?>

            <?php foreach ($articles as $a): ?>
                <div class="article-card">
                    <div class="article-image">
                        <img src="../../<?= e($a['image'] ?: 'images/article-image.jpg') ?>" alt="<?= e($a['title']) ?>">
                    </div>
                    <div class="article-content">
                        <h2><?= e($a['title']) ?></h2>
                        <div class="article-info">
                            <span class="article-date"><?= date('F j, Y', strtotime($a['created_at'])) ?></span>
                            <span class="article-author"><?= e($a['author']) ?></span>
                        </div>
                        <p class="article-description"><?= e(mb_strimwidth($a['body'], 0, 150, '...')) ?></p>
                        <a href="article-details.php?id=<?= (int)$a['id'] ?>" class="read-btn">Read Article</a>

                        <?php if ($userId && ($isAdmin || (int)$a['user_id'] === $userId)): ?>
                            <form method="post" onsubmit="return confirm('Delete this article?')">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                <input type="hidden" name="delete_id" value="<?= (int)$a['id'] ?>">
                                <button type="submit" class="read-more">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <footer class="d-footer">
        <a class="d-logo" href="../../index.php"><img src="../../images/logo.jpg" alt="Donora logo"><span>Donora</span></a>
        <p>Connecting donors and patients to save lives.</p>
        <small>© 2026 Donora. All rights reserved.</small>
    </footer>
</body>

</html>