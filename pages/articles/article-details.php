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

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$loggedIn = !empty($_SESSION['user_id']);
$self    = BASE_URL . '/pages/articles/article-details.php?id=' . $id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfOk = hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));

    // الأدمن: موافقة على تعليق أو مسحه
    if (isset($_POST['comment_id'])) {
        if ($isAdmin && $csrfOk) {
            $cid = (int)$_POST['comment_id'];
            if (($_POST['do'] ?? '') === 'approve') {
                $pdo->prepare('UPDATE article_comments SET approved = 1 WHERE id = ? AND article_id = ?')
                    ->execute([$cid, $id]);
                flash_set('msg', 'Comment approved.');
            } elseif (($_POST['do'] ?? '') === 'delete') {
                $pdo->prepare('DELETE FROM article_comments WHERE id = ? AND article_id = ?')
                    ->execute([$cid, $id]);
                flash_set('msg', 'Comment deleted.');
            }
        }
        redirect($self);
    }

    // زائر: تعليق جديد
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    // حقل مخفي: لو اتملى يبقى بوت
    if (($_POST['website'] ?? '') !== '') {
        flash_set('msg', 'Thank you! Your comment was sent for review.');
        redirect($self);
    }

    $valid = $csrfOk
        && $name !== '' && mb_strlen($name) <= 100
        && $comment !== '' && mb_strlen($comment) <= 2000
        && ($email === '' || (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 150));

    if ($valid) {
        $pdo->prepare('INSERT INTO article_comments (article_id, name, email, comment) VALUES (?, ?, ?, ?)')
            ->execute([$id, $name, $email ?: null, $comment]);
        flash_set('msg', 'Thank you! Your comment was sent for review.');
    } else {
        flash_set('msg', 'Please check your comment and try again.');
    }
    redirect($self);
}

// الزوار بيشوفوا التعليقات المعتمدة بس، والأدمن بيشوف الكل
$sql = 'SELECT * FROM article_comments WHERE article_id = ?' . ($isAdmin ? '' : ' AND approved = 1') . ' ORDER BY created_at';
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$comments = $stmt->fetchAll();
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
            <a href="why-donate.php">Why Donate?</a>
            <a href="articles.php">Medical Articles</a>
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
                        <div>
                            <strong><?= e($c['name']) ?>:</strong> <?= e($c['comment']) ?>
                            <?php if ($isAdmin): ?>
                                <?= $c['approved'] ? '' : '<em>(pending)</em>' ?>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="comment_id" value="<?= (int)$c['id'] ?>">
                                    <?php if (!$c['approved']): ?>
                                        <button type="submit" name="do" value="approve">Approve</button>
                                    <?php endif; ?>
                                    <button type="submit" name="do" value="delete" onclick="return confirm('Delete this comment?')">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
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
                    <div style="position:absolute;left:-9999px" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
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