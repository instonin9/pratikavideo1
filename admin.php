<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';
require_login();
$user = current_user();
if ($user['role'] !== 'admin') { http_response_code(403); echo 'Доступ запрещён'; exit; }

// Смена статуса видео
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['video_id'], $_POST['restriction'])) {
    $allowed = ['none', 'violation', 'shadow', 'ban'];
    if (in_array($_POST['restriction'], $allowed, true)) {
        $stmt = $db->prepare("UPDATE videos SET restriction = ? WHERE id = ?");
        $stmt->execute([$_POST['restriction'], (int)$_POST['video_id']]);
    }
    header('Location: admin.php'); exit;
}

// Удаление жалобы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_report'])) {
    $db->prepare("DELETE FROM reports WHERE id = ?")->execute([(int)$_POST['delete_report']]);
    header('Location: admin.php?tab=reports'); exit;
}

// Вкладка
$tab = $_GET['tab'] ?? 'videos';
$allowedTabs = ['videos', 'reports'];
if (!in_array($tab, $allowedTabs, true)) $tab = 'videos';

// Видео
$videos = $db->query("
    SELECT v.*, u.username FROM videos v JOIN users u ON u.id = v.user_id
    ORDER BY v.created_at DESC
")->fetchAll();

// Жалобы (с подтягиванием названия видео/текста комментария)
$reports = $db->query("
    SELECT r.*, u.username AS reporter,
        CASE 
            WHEN r.target_type = 'video' THEN (SELECT title FROM videos WHERE id = r.target_id)
            WHEN r.target_type = 'comment' THEN (SELECT text FROM comments WHERE id = r.target_id)
        END AS target_preview
    FROM reports r
    JOIN users u ON u.id = r.user_id
    ORDER BY r.created_at DESC
")->fetchAll();

ob_start(); ?>
<h1>Админ-панель</h1>

<div class="tabs">
    <a href="?tab=videos" class="tab <?= $tab === 'videos' ? 'active' : '' ?>">Видео</a>
    <a href="?tab=reports" class="tab <?= $tab === 'reports' ? 'active' : '' ?>">Жалобы (<?= count($reports) ?>)</a>
</div>

<?php if ($tab === 'videos'): ?>
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr><th>ID</th><th>Название</th><th>Автор</th><th>Статус</th><th>Действие</th></tr>
            </thead>
            <tbody>
            <?php foreach ($videos as $v): ?>
                <tr>
                    <td><?= $v['id'] ?></td>
                    <td><a href="video.php?id=<?= $v['id'] ?>"><?= e($v['title']) ?></a></td>
                    <td><?= e($v['username']) ?></td>
                    <td><span class="status status-<?= e($v['restriction']) ?>"><?= e($v['restriction']) ?></span></td>
                    <td>
                        <form method="post" style="display:flex;gap:6px;">
                            <input type="hidden" name="video_id" value="<?= $v['id'] ?>">
                            <select name="restriction">
                                <option value="none" <?= $v['restriction']=='none'?'selected':'' ?>>Нет ограничений</option>
                                <option value="violation" <?= $v['restriction']=='violation'?'selected':'' ?>>Нарушение</option>
                                <option value="shadow" <?= $v['restriction']=='shadow'?'selected':'' ?>>Теневой бан</option>
                                <option value="ban" <?= $v['restriction']=='ban'?'selected':'' ?>>Бан</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">Применить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'reports'): ?>
    <?php if (!$reports): ?>
        <div class="card" style="text-align:center;padding:40px;">
            <p>Жалоб пока нет.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>Дата</th><th>Кто пожаловался</th><th>На что</th><th>Причина</th><th>Просмотр</th><th>Действие</th></tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td><?= e(date('d.m.Y H:i', strtotime($r['created_at']))) ?></td>
                        <td><?= e($r['reporter']) ?></td>
                        <td>
                            <?= $r['target_type'] === 'video' ? 'Видео' : 'Комментарий' ?>
                        </td>
                        <td><?= e($r['reason']) ?></td>
                        <td>
                            <?php if ($r['target_type'] === 'video'): ?>
                                <a href="video.php?id=<?= $r['target_id'] ?>" class="btn btn-sm btn-secondary">Открыть видео</a>
                            <?php else: ?>
                                <a href="video.php?id=<?= $r['target_id'] ?>" class="btn btn-sm btn-secondary">Открыть коммент.</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" style="margin:0;">
                                <input type="hidden" name="delete_report" value="<?= $r['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Удалить жалобу</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
$pageTitle = 'Админ-панель';
include 'layout.php';