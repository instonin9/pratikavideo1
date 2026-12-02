<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';

$error = '';
$registered = isset($_GET['registered']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный email.';
    } elseif ($password === '') {
        $error = 'Введите пароль.';
    } else {
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Защита от session fixation
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Неверный email или пароль.';
            }
        } catch (PDOException $e) {
            $error = 'Ошибка авторизации. Попробуйте позже.';
        }
    }
}

ob_start(); ?>
<div class="card" style="max-width:480px;margin:40px auto;">
    <h1>Вход</h1>
    
    <?php if ($registered): ?>
        <div class="success">Регистрация прошла успешно. Войдите в аккаунт.</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <label>Email
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </label>
        <label>Пароль
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn btn-primary">Войти</button>
    </form>

    <p style="margin-top:16px; text-align:center;">
        Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
    </p>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Вход';
include 'layout.php';