<?php
require_once __DIR__ . '/db.php';

$passed = 0;
$failed = 0;
$total = 0;

function assert_true($condition, $message) {
    global $passed, $failed, $total;
    $total++;
    if ($condition) {
        $passed++;
        echo "[OK]   {$message}\n";
    } else {
        $failed++;
        echo "[FAIL] {$message}\n";
    }
}

function assert_equals($expected, $actual, $message) {
    assert_true($expected === $actual, $message . " (ожидалось: " . var_export($expected, true) . ", получено: " . var_export($actual, true) . ")");
}

echo "Юнит-тесты сервиса видеохостинга \n\n";

// 1. Подключение к БД 
assert_true($db instanceof PDO, "Подключение к SQLite установлено");

// 2. Таблицы созданы
$tables = $db->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
foreach (['users', 'videos', 'comments', 'likes', 'categories', 'subscriptions', 'saved', 'reports'] as $t) {
    assert_true(in_array($t, $tables), "Таблица '{$t}' существует");
}

//3. Админ создан
$admin = $db->query("SELECT * FROM users WHERE username = 'admin'")->fetch();
assert_true($admin !== false, "Учётная запись admin существует");
assert_equals('admin', $admin['role'], "Роль admin = 'admin'");
assert_true(password_verify('oiSD$83s4Fda23d_S23', $admin['password']), "Пароль администратора корректный (password_verify)");

// 4. Категории созданы
$cats = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
assert_true($cats >= 5, "Создано минимум 5 категорий (сейчас: {$cats})");

// 5. Регистрация пользователя
$testUser = 'test_user_' . time();
$testEmail = $testUser . '@test.local';
$stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
$stmt->execute([$testUser, $testEmail, password_hash('test123', PASSWORD_DEFAULT)]);
$newUser = $db->prepare("SELECT * FROM users WHERE username = ?");
$newUser->execute([$testUser]);
$u = $newUser->fetch();
assert_true($u !== false, "Пользователь '{$testUser}' успешно зарегистрирован");
assert_equals('user', $u['role'], "Новый пользователь получает роль 'user'");
assert_true(password_verify('test123', $u['password']), "Пароль нового пользователя хэшируется корректно");

// 6. Уникальность никнейма
$duplicate = false;
try {
    $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->execute([$testUser, 'other_' . $testEmail, 'x']);
} catch (PDOException $e) {
    $duplicate = true;
}
assert_true($duplicate, "Повторная регистрация с тем же никнеймом невозможна");

// 7. Создание видео
$stmt = $db->prepare("INSERT INTO videos (user_id, category_id, title, description, file_path) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$u['id'], 1, 'Тестовое видео', 'Описание', 'uploads/test.mp4']);
$videoId = $db->lastInsertId();
$video = $db->prepare("SELECT * FROM videos WHERE id = ?");
$video->execute([$videoId]);
$v = $video->fetch();
assert_true($v !== false, "Видео успешно создано");
assert_equals('none', $v['restriction'], "По умолчанию restriction = 'none'");

// 8. Лайк и дизлайк
$stmt = $db->prepare("INSERT INTO likes (video_id, user_id, is_like) VALUES (?, ?, 1)");
$stmt->execute([$videoId, $u['id']]);
$likes = $db->query("SELECT COUNT(*) FROM likes WHERE video_id = {$videoId} AND is_like = 1")->fetchColumn();
assert_equals(1, (int)$likes, "Лайк добавляется");

$stmt = $db->prepare("UPDATE likes SET is_like = 0 WHERE video_id = ? AND user_id = ?");
$stmt->execute([$videoId, $u['id']]);
$dislikes = $db->query("SELECT COUNT(*) FROM likes WHERE video_id = {$videoId} AND is_like = 0")->fetchColumn();
assert_equals(1, (int)$dislikes, "Лайк меняется на дизлайк");

// 9. Комментарий
$stmt = $db->prepare("INSERT INTO comments (video_id, user_id, text) VALUES (?, ?, ?)");
$stmt->execute([$videoId, $u['id'], 'Тестовый комментарий']);
$commentId = $db->lastInsertId();
$comment = $db->prepare("SELECT * FROM comments WHERE id = ?");
$comment->execute([$commentId]);
assert_true($comment->fetch() !== false, "Комментарий создан");

//10. Жалоба
$stmt = $db->prepare("INSERT INTO reports (user_id, target_type, target_id, reason) VALUES (?, 'comment', ?, 'Спам')");
$stmt->execute([$u['id'], $commentId]);
$report = $db->query("SELECT COUNT(*) FROM reports WHERE target_type = 'comment' AND target_id = {$commentId}")->fetchColumn();
assert_equals(1, (int)$report, "Жалоба на комментарий сохранена");

// 11. Бан видео 
$stmt = $db->prepare("UPDATE videos SET restriction = 'ban' WHERE id = ?");
$stmt->execute([$videoId]);
$banned = $db->query("SELECT restriction FROM videos WHERE id = {$videoId}")->fetchColumn();
assert_equals('ban', $banned, "Видео забанить (restriction = 'ban')");

// 12. Подписка
$stmt = $db->prepare("INSERT INTO subscriptions (subscriber_id, channel_id) VALUES (?, ?)");
$stmt->execute([$u['id'], $admin['id']]);
$sub = $db->query("SELECT COUNT(*) FROM subscriptions WHERE subscriber_id = {$u['id']} AND channel_id = {$admin['id']}")->fetchColumn();
assert_equals(1, (int)$sub, "Подписка на канал создана");

// 13. Сохранённое видео
$stmt = $db->prepare("INSERT INTO saved (user_id, video_id) VALUES (?, ?)");
$stmt->execute([$u['id'], $videoId]);
$saved = $db->query("SELECT COUNT(*) FROM saved WHERE user_id = {$u['id']} AND video_id = {$videoId}")->fetchColumn();
assert_equals(1, (int)$saved, "Видео сохранено в закладки");

//14. Удаление комментария админом
$db->prepare("DELETE FROM comments WHERE id = ?")->execute([$commentId]);
$deleted = $db->query("SELECT COUNT(*) FROM comments WHERE id = {$commentId}")->fetchColumn();
assert_equals(0, (int)$deleted, "Комментарий удалён");

// 15. Очистка тестовых данных
$db->prepare("DELETE FROM reports WHERE user_id = ?")->execute([$u['id']]);
$db->prepare("DELETE FROM likes WHERE user_id = ?")->execute([$u['id']]);
$db->prepare("DELETE FROM saved WHERE user_id = ?")->execute([$u['id']]);
$db->prepare("DELETE FROM subscriptions WHERE subscriber_id = ?")->execute([$u['id']]);
$db->prepare("DELETE FROM comments WHERE user_id = ?")->execute([$u['id']]);
$db->prepare("DELETE FROM videos WHERE user_id = ?")->execute([$u['id']]);
$db->prepare("DELETE FROM users WHERE id = ?")->execute([$u['id']]);

echo "\nИтог: {$passed} из {$total} тестов пройдено, провалено: {$failed}\n";
exit($failed === 0 ? 0 : 1);