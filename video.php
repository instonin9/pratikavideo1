<?php
require_once 'db.php';
$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT v.*, u.username,
           c.name AS category_name,
           (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 1) AS likes_count,
           (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 0) AS dislikes_count
    FROM videos v
    JOIN users u ON u.id = v.user_id
    LEFT JOIN categories c ON c.id = v.category_id
    WHERE v.id = ?
");
$stmt->execute([$id]);
$video = $stmt->fetch();

if (!$video) { http_response_code(404); echo 'Видео не найдено'; exit; }

if ($video['restriction'] === 'ban' && (!$user || $user['role'] !== 'admin')) {
    echo 'Видео недоступно'; exit;
}
if ($video['restriction'] === 'violation' && (!$user || $user['id'] != $video['user_id'])) {
    echo 'Видео недоступно'; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like']) && $user) {
    $isLike = $_POST['like'] === '1' ? 1 : 0;
    $stmt = $db->prepare("INSERT INTO likes (video_id, user_id, is_like) VALUES (?, ?, ?)
        ON CONFLICT(video_id, user_id) DO UPDATE SET is_like = excluded.is_like");
    $stmt->execute([$id, $user['id'], $isLike]);
    header('Location: video.php?id=' . $id); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment']) && $user) {
    $text = trim($_POST['comment']);
    if ($text !== '') {
        $stmt = $db->prepare("INSERT INTO comments (video_id, user_id, text) VALUES (?, ?, ?)");
        $stmt->execute([$id, $user['id'], $text]);
    }
    header('Location: video.php?id=' . $id); exit;
}

$comments = $db->prepare("SELECT c.*, u.username FROM comments c JOIN users u ON u.id = c.user_id WHERE c.video_id = ? ORDER BY c.created_at DESC");
$comments->execute([$id]);
$comments = $comments->fetchAll();

ob_start(); ?>
<div class="watch-layout">
    <div class="watch-main">
        <div class="player">
            <video controls src="<?= e($video['file_path']) ?>"></video>
        </div>
        <h1 class="watch-title"><?= e($video['title']) ?></h1>
        <div class="watch-meta">
            <span><?= e($video['username']) ?></span>
            <span><?= e(date('d.m.Y H:i', strtotime($video['created_at']))) ?></span>
            <?php if ($video['category_name']): ?>
                <span>Категория: <?= e($video['category_name']) ?></span>
            <?php endif; ?>
        </div>
        <div class="watch-actions">
            <?php if ($user): ?>
                <form method="post" style="display:inline">
                    <button name="like" value="1" class="btn btn-secondary">Лайк (<?= $video['likes_count'] ?>)</button>
                </form>
                <form method="post" style="display:inline">
                    <button name="like" value="0" class="btn btn-ghost">Дизлайк (<?= $video['dislikes_count'] ?>)</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="btn btn-secondary">Войдите, чтобы оценить</a>
            <?php endif; ?>
        </div>
        <div class="watch-description"><?= nl2br(e($video['description'])) ?></div>

        <div class="comments">
            <h2>Комментарии (<?= count($comments) ?>)</h2>
            <?php if ($user): ?>
                <form method="post" class="comment-form">
                    <textarea name="comment" rows="3" placeholder="Ваш комментарий..." required></textarea>
                    <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-end;">Отправить</button>
                </form>
            <?php else: ?>
                <p><a href="login.php">Войдите</a>, чтобы оставить комментарий.</p>
            <?php endif; ?>
            <?php foreach ($comments as $c): ?>
                <div class="comment">
                    <div class="comment-avatar"><?= e(mb_strtoupper(mb_substr($c['username'], 0, 1))) ?></div>
                    <div>
                        <div class="comment-author"><?= e($c['username']) ?> <span class="comment-date"><?= e(date('d.m.Y H:i', strtotime($c['created_at']))) ?></span></div>
                        <div class="comment-text"><?= nl2br(e($c['text'])) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = $video['title'];
include 'layout.php';