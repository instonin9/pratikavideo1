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

ob_start(); ?>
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