<?php
require __DIR__ . '/../../php/session.php';
require __DIR__ . '/../../php/db.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ?');
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) {
    redirect(BASE_URL . '/pages/articles/articles.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    $valid = hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))
        && $name !== '' && mb_strlen($name) <= 100
        && $comment !== '' && mb_strlen($comment) <= 2000
        && ($email === '' || (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 150))
        && !empty($_POST['not_robot']);

    if ($valid) {
        $pdo->prepare('INSERT INTO article_comments (article_id, name, email, comment) VALUES (?, ?, ?, ?)')
            ->execute([$id, $name, $email ?: null, $comment]);
        flash_set('msg', 'Thank you! Your comment was sent for review.');
    } else {
        flash_set('msg', 'Please check your comment and try again.');
    }
    redirect(BASE_URL . '/pages/articles/article-details.php?id=' . $id);
}

// التعليقات بتظهر للأدمن بس عشان يراجعها
$comments = [];
if (($_SESSION['role'] ?? '') === 'admin') {
    $stmt = $pdo->prepare('SELECT * FROM article_comments WHERE article_id = ? ORDER BY created_at');
    $stmt->execute([$id]);
    $comments = $stmt->fetchAll();
}
$msg = flash_get('msg');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($article['title']) ?> | Donora</title>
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
            <a href="articles.php">Medical Articles</a>
            <a href="../profile/summary.php">My Account</a>
        </nav>
    </header>

    <section class="article-details">
        <div class="article-container">
            <a href="articles.php" class="back-btn">Back to Articles</a>
            <img src="../../<?= e($article['image'] ?: 'images/article-image.jpg') ?>" alt="<?= e($article['title']) ?>" class="article-main-image">

            <div class="article-heading">
                <h1><?= e($article['title']) ?></h1>
                <div class="article-info">
                    <span class="article-author"><?= e($article['author']) ?></span>
                    <span class="article-date"><?= date('F j, Y', strtotime($article['created_at'])) ?></span>
                </div>
            </div>

            <div class="article-body">
                <p><?= nl2br(e($article['body'])) ?></p>
            </div>

            <section class="comments-section">
                <div class="comments-header">
                    <h2>Comments</h2>
                    <p>Comments will appear after admin review.</p>
                </div>

                <?php if ($msg): ?><p><?= e($msg) ?></p><?php endif; ?>

                <div class="comments-list">
                    <?php if (!$comments): ?><p>No comments published yet.</p><?php endif; ?>
                    <?php foreach ($comments as $c): ?>
                        <p><strong><?= e($c['name']) ?>:</strong> <?= e($c['comment']) ?></p>
                    <?php endforeach; ?>
                </div>

                <form class="comment-form" method="post">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <div class="comment-inputs">
                        <div class="form-group">
                            <label for="comment-email">Email (Optional)</label>
                            <input type="email" id="comment-email" name="email" maxlength="150">
                        </div>
                        <div class="form-group">
                            <label for="comment-name">Name</label>
                            <input type="text" id="comment-name" name="name" required maxlength="100">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="comment-text">Your Comment</label>
                        <textarea id="comment-text" name="comment" required maxlength="2000"></textarea>
                    </div>
                    <div class="captcha-container">
                        <div class="captcha-box">
                            <div class="captcha-logo"><span>↻</span><small>reCAPTCHA</small></div>
                            <label for="captcha-check">I'm not a robot</label>
                            <input type="checkbox" id="captcha-check" name="not_robot" value="1" required>
                        </div>
                    </div>
                    <button type="submit" class="comment-submit">Submit Comment for Review</button>
                </form>
            </section>
        </div>
    </section>

    <footer class="d-footer">
        <a class="d-logo" href="../../index.php"><img src="../../images/logo.jpg" alt="Donora logo"><span>Donora</span></a>
        <p>Connecting donors and patients to save lives.</p>
        <small>© 2026 Donora. All rights reserved.</small>
    </footer>
</body>

</html>