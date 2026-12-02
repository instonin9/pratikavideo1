<?php
require_once 'db.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($username === '') $errors[] = 'Укажите никнейм.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Некорректный email.';
    if ($password === '') $errors[] = 'Укажите пароль.';
    if ($password !== $password2) $errors[] = 'Пароли не совпадают.';

    if (!$errors) {
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким никнеймом или email уже существует.';
        }
    }

    if (!$errors) {
        $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
        header('Location: login.php');
        exit;
    }
}

ob_start(); ?><div class="stars-bg" id="stars"></div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('stars');
    const count = 50;
    for (let i = 0; i < count; i++) {
        const star = document.createElement('div');
        star.classList.add('star');
        const size = Math.random() * 6 + 2;
        star.style.width = size + 'px';
        star.style.height = size + 'px';
        star.style.left = Math.random() * 100 + 'vw';
        star.style.animationDuration = (Math.random() * 3 + 2) + 's';
        star.style.animationDelay = Math.random() * 2 + 's';
        container.appendChild(star);
    }
});
</script>
<div class="card" style="max-width:480px;margin:40px auto;">
    <h1>Регистрация</h1>
    <?php foreach ($errors as $err): ?><div class="error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post">
        <label>Никнейм<input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>"></label>
        <label>Email<input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Пароль<input type="password" name="password"></label>
        <label>Повтор пароля<input type="password" name="password2"></label>
        <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
    </form>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Регистрация';
include 'layout.php';