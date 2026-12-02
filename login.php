<?php
require_once 'db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header('Location: index.php');
        exit;
    }
    $error = 'Неверный email или пароль.';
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
    <h1>Вход</h1>
    <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <label>Email<input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Пароль<input type="password" name="password"></label>
        <button type="submit" class="btn btn-primary">Войти</button>
    </form>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Вход';
include 'layout.php';