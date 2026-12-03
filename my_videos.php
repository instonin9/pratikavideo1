<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';
require_login();
$user = current_user();

$stmt = $db->prepare("
    SELECT v.*, 
           (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 1) AS likes_count,
           (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 0) AS dislikes_count
    FROM videos v
    WHERE v.user_id = ?
    ORDER BY (likes_count + dislikes_count) DESC, v.created_at DESC
");
$stmt->execute([$user['id']]);
$videos = $stmt->fetchAll();

ob_start(); ?>
<h1>Мои видео</h1>
<?php if (!$videos): ?>
    <div class="card" style="text-align:center;padding:40px;">
        <p>Вы ещё не загрузили ни одного видео.</p>
        <a href="upload.php" class="btn btn-primary">Загрузить первое видео</a>
    </div>
<?php else: ?>
    <div class="video-grid">
    <?php foreach ($videos as $v): ?>
        <a href="video.php?id=<?= $v['id'] ?>" class="video-card">
            <div class="video-thumb">
                <video src="<?= e($v['file_path']) ?>" preload="metadata" muted></video>
                <span class="badge"><?= e($v['restriction']) ?></span>
            </div>
            <div class="video-body">
                <div class="video-title"><?= e($v['title']) ?></div>
                <div class="video-meta"><?= e(date('d.m.Y H:i', strtotime($v['created_at']))) ?></div>
                <div class="video-stats">
                    <span>▲ <?= $v['likes_count'] ?></span>
                    <span>▼ <?= $v['dislikes_count'] ?></span>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
$pageTitle = 'Мои видео';
include 'layout.php';