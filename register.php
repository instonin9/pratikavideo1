<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Валидация
    if ($username === '') {
        $errors[] = 'Укажите никнейм.';
    } elseif (mb_strlen($username) < 3) {
        $errors[] = 'Никнейм должен содержать минимум 3 символа.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный email.';
    }

    if ($password === '') {
        $errors[] = 'Укажите пароль.';
    } elseif (mb_strlen($password) < 6) {
        $errors[] = 'Пароль должен содержать минимум 6 символов.';
    }

    if ($password !== $password2) {
        $errors[] = 'Пароли не совпадают.';
    }

    // Проверка на дубликат
    if (!$errors) {
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким никнеймом или email уже существует.';
        }
    }

    // Сохранение
    if (!$errors) {
        try {
            $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([
                $username,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Ошибка при создании пользователя: ' . $e->getMessage();
        }
    }
}

ob_start(); ?>
<div class="card" style="max-width:480px;margin:40px auto;">
    <h1>Регистрация</h1>
    
    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $err): ?>
            <div class="error"><?= e($err) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="post" novalidate>
        <label>Никнейм
            <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required minlength="3">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </label>
        <label>Пароль
            <input type="password" name="password" required minlength="6">
        </label>
        <label>Повтор пароля
            <input type="password" name="password2" required minlength="6">
        </label>
        <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
    </form>

    <p style="margin-top:16px; text-align:center;">
        Уже есть аккаунт? <a href="login.php">Войти</a>
    </p>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Регистрация';
include 'layout.php';