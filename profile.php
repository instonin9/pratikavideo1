<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';
$user = current_user();
$profileId = (int)($_GET['id'] ?? 0);
if ($profileId <= 0 && $user) $profileId = (int)$user['id'];
if ($profileId <= 0) { header('Location: login.php'); exit; }

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$profileId]);
$profile = $stmt->fetch();
if (!$profile) { http_response_code(404); echo 'Пользователь не найден'; exit; }

$isOwner = $user && $user['id'] == $profile['id'];
$isAdmin = $user && $user['role'] === 'admin';

// Подписка / отписка
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_subscribe']) && $user && !$isOwner) {
    $stmt = $db->prepare("SELECT id FROM subscriptions WHERE subscriber_id = ? AND channel_id = ?");
    $stmt->execute([$user['id'], $profile['id']]);
    if ($stmt->fetch()) {
        $db->prepare("DELETE FROM subscriptions WHERE subscriber_id = ? AND channel_id = ?")
           ->execute([$user['id'], $profile['id']]);
    } else {
        $db->prepare("INSERT INTO subscriptions (subscriber_id, channel_id) VALUES (?, ?)")
           ->execute([$user['id'], $profile['id']]);
    }
    header('Location: profile.php?id=' . $profile['id']); exit;
}

// Вкладки
$tab = $_GET['tab'] ?? 'videos';
$allowedTabs = ['videos', 'liked', 'saved'];
if (!in_array($tab, $allowedTabs, true)) $tab = 'videos';

// Счётчики
$subscribersCount = $db->prepare("SELECT COUNT(*) FROM subscriptions WHERE channel_id = ?");
$subscribersCount->execute([$profile['id']]);
$subscribersCount = $subscribersCount->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM subscriptions WHERE subscriber_id = ? AND channel_id = ?");
$stmt->execute([$user['id'] ?? 0, $profile['id']]);
$isSubscribed = (bool)$stmt->fetchColumn();

// Контент вкладки
$videos = [];
if ($tab === 'videos') {
    $stmt = $db->prepare("SELECT v.*, 
        (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 1) AS likes_count,
        (SELECT COUNT(*) FROM likes l WHERE l.video_id = v.id AND l.is_like = 0) AS dislikes_count
        FROM videos v
        WHERE v.user_id = ? AND (v.restriction != 'ban' OR ? = 1)
        ORDER BY v.created_at DESC");
    $stmt->execute([$profile['id'], $isAdmin ? 1 : 0]);
    $videos = $stmt->fetchAll();
} elseif ($tab === 'liked') {
    if ($isOwner || $isAdmin) {
        $stmt = $db->prepare("SELECT v.*, u.username,
            (SELECT COUNT(*) FROM likes l2 WHERE l2.video_id = v.id AND l2.is_like = 1) AS likes_count,
            (SELECT COUNT(*) FROM likes l2 WHERE l2.video_id = v.id AND l2.is_like = 0) AS dislikes_count
            FROM videos v JOIN users u ON u.id = v.user_id
            JOIN likes l ON l.video_id = v.id AND l.user_id = ? AND l.is_like = 1
            WHERE v.restriction != 'ban'
            ORDER BY l.id DESC");
        $stmt->execute([$profile['id']]);
        $videos = $stmt->fetchAll();
    }
} elseif ($tab === 'saved') {
    if ($isOwner || $isAdmin) {
        $stmt = $db->prepare("SELECT v.*, u.username,
            (SELECT COUNT(*) FROM likes l2 WHERE l2.video_id = v.id AND l2.is_like = 1) AS likes_count,
            (SELECT COUNT(*) FROM likes l2 WHERE l2.video_id = v.id AND l2.is_like = 0) AS dislikes_count
            FROM videos v JOIN users u ON u.id = v.user_id
            JOIN saved s ON s.video_id = v.id AND s.user_id = ?
            WHERE v.restriction != 'ban'
            ORDER BY s.id DESC");
        $stmt->execute([$profile['id']]);
        $videos = $stmt->fetchAll();
    }
}

ob_start(); ?>
<div class="profile-header">
    <?php if ($isOwner): ?>
        <!-- Скрытая форма для аватара (срабатывает по клику на аватар) -->
        <form action="upload_avatar.php" method="post" enctype="multipart/form-data" id="avatarForm" style="display:none;">
            <input type="file" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/webp" onchange="document.getElementById('avatarForm').submit()">
        </form>
        <div class="profile-avatar editable" onclick="document.getElementById('avatarInput').click()" title="Нажмите, чтобы сменить аватар">
            <?php if (!empty($profile['avatar'])): ?>
                <img src="<?= e($profile['avatar']) ?>" alt="Аватар">
            <?php else: ?>
                <?= e(mb_strtoupper(mb_substr($profile['username'], 0, 1))) ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="profile-avatar">
            <?php if (!empty($profile['avatar'])): ?>
                <img src="<?= e($profile['avatar']) ?>" alt="Аватар">
            <?php else: ?>
                <?= e(mb_strtoupper(mb_substr($profile['username'], 0, 1))) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="profile-info">
        <h1><?= e($profile['username']) ?></h1>
        <div class="profile-meta">
            <span><?= $subscribersCount ?> подписчиков</span>
        </div>
        
        <?php if ($user && !$isOwner): ?>
            <form method="post" style="margin-top:10px">
                <button name="toggle_subscribe" class="btn <?= $isSubscribed ? 'btn-secondary' : 'btn-primary' ?>">
                    <?= $isSubscribed ? 'Отписаться' : 'Подписаться' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="tabs">
    <a href="?id=<?= $profile['id'] ?>&tab=videos" class="tab <?= $tab==='videos'?'active':'' ?>">Видео</a>
    <?php if ($isOwner || $isAdmin): ?>
        <a href="?id=<?= $profile['id'] ?>&tab=liked" class="tab <?= $tab==='liked'?'active':'' ?>">Лайкнутые</a>
        <a href="?id=<?= $profile['id'] ?>&tab=saved" class="tab <?= $tab==='saved'?'active':'' ?>">Сохранённые</a>
    <?php endif; ?>
</div>

<?php if (!$videos): ?>
    <div class="card" style="text-align:center;padding:40px">
        <p>Здесь пока пусто.</p>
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
$pageTitle = $profile['username'] . ' — профиль';
include 'layout.php';