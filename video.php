<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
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

// Лайк / дизлайк
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like']) && $user) {
    $isLike = $_POST['like'] === '1' ? 1 : 0;
    $stmt = $db->prepare("INSERT INTO likes (video_id, user_id, is_like) VALUES (?, ?, ?)
        ON CONFLICT(video_id, user_id) DO UPDATE SET is_like = excluded.is_like");
    $stmt->execute([$id, $user['id'], $isLike]);
    header('Location: video.php?id=' . $id); exit;
}

// Комментарий
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment']) && $user) {
    $text = trim($_POST['comment']);
    if ($text !== '') {
        $stmt = $db->prepare("INSERT INTO comments (video_id, user_id, text) VALUES (?, ?, ?)");
        $stmt->execute([$id, $user['id'], $text]);
    }
    header('Location: video.php?id=' . $id); exit;
}

// Удаление комментария (только админ)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_comment']) && $user && $user['role'] === 'admin') {
    $commentId = (int)$_POST['delete_comment'];
    $db->prepare("DELETE FROM comments WHERE id = ?")->execute([$commentId]);
    header('Location: video.php?id=' . $id); exit;
}

// Комментарии
$comments = $db->prepare("SELECT c.*, u.username, u.avatar FROM comments c JOIN users u ON u.id = c.user_id WHERE c.video_id = ? ORDER BY c.created_at DESC");
$comments->execute([$id]);
$comments = $comments->fetchAll();

// Рекомендации (последние 5 видео, кроме текущего)
$recs = $db->prepare("SELECT v.*, u.username FROM videos v JOIN users u ON u.id = v.user_id WHERE v.id != ? AND v.restriction = 'none' ORDER BY RANDOM() LIMIT 5");
$recs->execute([$id]);
$recs = $recs->fetchAll();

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
                <button class="btn btn-ghost" onclick="reportItem('video', <?= $video['id'] ?>)">Пожаловаться</button>
                <?php if ($user['role'] === 'admin'): ?>
                    <form method="post" action="admin.php" style="display:inline">
                        <input type="hidden" name="video_id" value="<?= $video['id'] ?>">
                        <input type="hidden" name="restriction" value="ban">
                        <button class="btn btn-danger">Забанить</button>
                    </form>
                <?php endif; ?>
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
                    <div class="comment-avatar">
                        <?php if (!empty($c['avatar'])): ?>
                            <img src="<?= e($c['avatar']) ?>" alt="Аватар">
                        <?php else: ?>
                            <?= e(mb_strtoupper(mb_substr($c['username'], 0, 1))) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="comment-author"><?= e($c['username']) ?> <span class="comment-date"><?= e(date('d.m.Y H:i', strtotime($c['created_at']))) ?></span></div>
                        <div class="comment-text"><?= nl2br(e($c['text'])) ?></div>
                        
                        <!-- Кнопки под комментарием -->
                        <div style="margin-top:8px; font-size:13px; display:flex; gap:10px;">
                            <?php if ($user): ?>
                                <button onclick="reportItem('comment', <?= $c['id'] ?>)" style="background:none; border:none; color:var(--text-muted); cursor:pointer; padding:0; font-size:13px;">Пожаловаться</button>
                            <?php endif; ?>
                            <?php if ($user && $user['role'] === 'admin'): ?>
                                <form method="post" style="margin:0">
                                    <input type="hidden" name="delete_comment" value="<?= $c['id'] ?>">
                                    <button type="submit" style="background:none; border:none; color:var(--danger); cursor:pointer; padding:0; font-size:13px;">Удалить</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Блок рекомендаций -->
    <aside class="sidebar">
        <div class="sidebar-title">Рекомендации</div>
        <?php if (!$recs): ?>
            <p class="meta">Пока нет других видео.</p>
        <?php else: ?>
            <?php foreach ($recs as $r): ?>
                <a href="video.php?id=<?= $r['id'] ?>" class="video-card">
                    <div class="video-thumb">
                        <video src="<?= e($r['file_path']) ?>" preload="metadata" muted></video>
                    </div>
                    <div class="video-body">
                        <div class="video-title"><?= e($r['title']) ?></div>
                        <div class="video-meta"><?= e($r['username']) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>
</div>

<!-- Модальное окно для жалобы -->
<div id="reportModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div class="card" style="max-width:400px; width:100%;">
        <button onclick="reportItem('comment', <?= $c['id'] ?>, <?= $video['id'] ?>)" style="background:none; border:none; color:var(--text-muted); cursor:pointer; padding:0; font-size:13px;">Пожаловаться</button>
        <form action="report.php" method="post" id="reportForm">
            <input type="hidden" name="type" id="reportType">
            <input type="hidden" name="target_id" id="reportTargetId">
            <label>Причина
                <select name="reason" style="width:100%; margin-top:6px;">
                    <option value="Спам">Спам</option>
                    <option value="Оскорбления">Оскорбления</option>
                    <option value="Нарушение авторских прав">Нарушение авторских прав</option>
                    <option value="Другое">Другое</option>
                </select>
            </label>
            <div style="margin-top:15px; display:flex; gap:10px; justify-content:flex-end;">
                <button type="button" class="btn btn-secondary" onclick="closeReport()">Отмена</button>
                <button type="submit" class="btn btn-primary">Отправить</button>
            </div>
        </form>
    </div>
</div>

<script>
function reportItem(type, id, videoId = 0) {
    document.getElementById('reportType').value = type;
    document.getElementById('reportTargetId').value = id;
    // добавляем скрытое поле для video_id
    let vInput = document.getElementById('reportVideoId');
    if (!vInput) {
        vInput = document.createElement('input');
        vInput.type = 'hidden';
        vInput.name = 'video_id';
        vInput.id = 'reportVideoId';
        document.getElementById('reportForm').appendChild(vInput);
    }
    vInput.value = videoId;
    document.getElementById('reportModal').style.display = 'flex';
}
function closeReport() {
    document.getElementById('reportModal').style.display = 'none';
}
</script>
<?php
$content = ob_get_clean();
$pageTitle = $video['title'];
include 'layout.php';