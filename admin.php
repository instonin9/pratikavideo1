<?php
require_once 'db.php';
require_login();
$user = current_user();
if ($user['role'] !== 'admin') { http_response_code(403); echo 'Доступ запрещён'; exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['video_id'], $_POST['restriction'])) {
    $allowed = ['none', 'violation', 'shadow', 'ban'];
    if (in_array($_POST['restriction'], $allowed, true)) {
        $stmt = $db->prepare("UPDATE videos SET restriction = ? WHERE id = ?");
        $stmt->execute([$_POST['restriction'], (int)$_POST['video_id']]);
    }
    header('Location: admin.php'); exit;
}

$videos = $db->query("
    SELECT v.*, u.username FROM videos v JOIN users u ON u.id = v.user_id
    ORDER BY v.created_at DESC
")->fetchAll();

ob_start(); ?>
<h1>Админ-панель</h1>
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
<?php
$content = ob_get_clean();
$pageTitle = 'Админ-панель';
include 'layout.php';