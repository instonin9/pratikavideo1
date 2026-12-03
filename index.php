<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$sql = "SELECT v.*, u.username,
    (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 1) AS likes_count,
    (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 0) AS dislikes_count
    FROM videos v JOIN users u ON u.id = v.user_id
    WHERE v.restriction = 'none'";
$params = [];
if ($q !== '') {
    $sql .= " AND v.title LIKE ?";
    $params[] = '%' . $q . '%';
}
$sql .= " ORDER BY v.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$videos = $stmt->fetchAll();

$countSql = "SELECT COUNT(*) FROM videos WHERE restriction = 'none'";
$countParams = [];
if ($q !== '') {
    $countSql .= " AND title LIKE ?";
    $countParams[] = '%' . $q . '%';
}
$stmt = $db->prepare($countSql);
$stmt->execute($countParams);
$totalVideos = $stmt->fetchColumn();
$totalPages = max(1, ceil($totalVideos / $perPage));

ob_start(); ?>
<h1><?= $q ? 'Результаты поиска: ' . e($q) : 'Последние видео' ?></h1>

<?php if (!$videos): ?>
    <div class="card" style="text-align:center;padding:40px;">
        <p>Пока нет видео<?= $q ? ' по запросу' : '' ?>.</p>
    </div>
<?php else: ?>
    <div class="video-grid">
    <?php foreach ($videos as $v): ?>
        <a href="video.php?id=<?= $v['id'] ?>" class="video-card">
            <div class="video-thumb">
                <video src="<?= e($v['file_path']) ?>" preload="metadata" muted></video>
            </div>
            <div class="video-body">
                <div class="video-title"><?= e($v['title']) ?></div>
                <div class="video-meta"><?= e($v['username']) ?> · <?= e(date('d.m.Y H:i', strtotime($v['created_at']))) ?></div>
                <div class="video-stats">
                    <span>▲ <?= $v['likes_count'] ?></span>
                    <span>▼ <?= $v['dislikes_count'] ?></span>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
    </div>

    <!-- Пагинация -->
    <?php if ($totalPages > 1): ?>
    <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: center; align-items: center;">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?><?= $q ? '&q=' . urlencode($q) : '' ?>" class="btn btn-secondary">Назад</a>
        <?php endif; ?>
        <span>Страница <?= $page ?> из <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page + 1 ?><?= $q ? '&q=' . urlencode($q) : '' ?>" class="btn btn-secondary">Вперед</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
$pageTitle = 'Главная';
include 'layout.php';