<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
if (!function_exists('e')) {
    require_once __DIR__ . '/db.php';
}
$currentUser = current_user();
$pageTitle = $pageTitle ?? 'Видеохостинг';
$content = $content ?? '<p>Страница пуста.</p>';
?>
<!DOCTYPE html>
<html lang="ru" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="Сервис видеохостинга на PHP + SQLite">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="index.php" class="logo">
            <span class="logo-mark">V</span>
            <span class="logo-text">Видеохостинг</span>
        </a>

        <form class="search" action="index.php" method="get" role="search">
            <input type="search" name="q" placeholder="Поиск видео..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Поиск видео">
            <button type="submit" aria-label="Найти">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </button>
        </form>

        <nav class="main-nav">
            <?php if ($currentUser): ?>
                <a href="upload.php" class="btn btn-primary btn-sm">Загрузить</a>
                <a href="my_videos.php" class="nav-link">Мои видео</a>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="admin.php" class="nav-link">Админ</a>
                <?php endif; ?>
                
                <div class="user-menu">
                    <button class="avatar-btn" aria-label="Меню пользователя">
                        <span class="avatar">
                            <?php if (!empty($currentUser['avatar'])): ?>
                                <img src="<?= e($currentUser['avatar']) ?>" alt="Аватар">
                            <?php else: ?>
                                <?= e(mb_strtoupper(mb_substr($currentUser['username'], 0, 1))) ?>
                            <?php endif; ?>
                        </span>
                    </button>
                    <div class="user-dropdown">
                        <div class="dropdown-header">
                            <strong><?= e($currentUser['username']) ?></strong>
                            <small><?= e($currentUser['email']) ?></small>
                        </div>
                        <a href="profile.php?id=<?= $currentUser['id'] ?>">Мой профиль</a>
                        <a href="logout.php">Выйти</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="nav-link">Вход</a>
                <a href="register.php" class="btn btn-primary btn-sm">Регистрация</a>
            <?php endif; ?>
            
            <button class="theme-toggle" aria-label="Переключить тему" title="Тема">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
        </nav>
    </div>
</header>

<main class="container main">
<?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span>© <?= date('Y') ?> Видеохостинг</span>
    </div>
</footer>

<script src="app.js" defer></script>
<script>
// Клиентская валидация форм
document.addEventListener('DOMContentLoaded', () => {
    // Помечаем обязательные поля
    document.querySelectorAll('form input:not([type=hidden]):not([type=file]), form select').forEach(el => {
        if (!['description', 'comment', 'q', 'avatar'].includes(el.name)) {
            el.required = true;
        }
    });
    // Проверка при отправке
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', (e) => {
            let valid = true;
            form.querySelectorAll('[required]').forEach(el => {
                if (!el.value.trim()) {
                    el.style.borderColor = '#dc2626';
                    el.style.boxShadow = '0 0 0 3px rgba(220,38,38,.2)';
                    valid = false;
                } else {
                    el.style.borderColor = '';
                    el.style.boxShadow = '';
                }
            });
            if (!valid) e.preventDefault();
        });
    });
});
</script>
</body>
</html>