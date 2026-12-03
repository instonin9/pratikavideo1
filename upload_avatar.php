<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';
require_login();
$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Ошибка при загрузке файла.';
    } else {
        $info = getimagesize($file['tmp_name']);
        if ($info === false) {
            $error = 'Файл не является изображением.';
        } else {
            $mime = $info['mime'];
            $allowed = ['image/jpeg', 'image/png', 'image/webp'];
            
            if (!in_array($mime, $allowed)) {
                $error = 'Допустимы только JPG, PNG или WEBP.';
            } else {
                // Создаем изображение из файла
                switch ($mime) {
                    case 'image/jpeg': $src = imagecreatefromjpeg($file['tmp_name']); break;
                    case 'image/png':  $src = imagecreatefrompng($file['tmp_name']); break;
                    case 'image/webp': $src = imagecreatefromwebp($file['tmp_name']); break;
                }
                
                // Обрезаем в квадрат (по центру) и уменьшаем до 150x150
                $size = min(imagesx($src), imagesy($src));
                $srcX = (imagesx($src) - $size) / 2;
                $srcY = (imagesy($src) - $size) / 2;
                
                $dst = imagecreatetruecolor(150, 150);
                
                // Сохраняем прозрачность для PNG
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                
                imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, 150, 150, $size, $size);
                
                // Уникальное имя файла
                $filename = 'avatar_' . $user['id'] . '_' . time() . '.png';
                $target = __DIR__ . '/avatars/' . $filename;
                
                imagepng($dst, $target);
                imagedestroy($src);
                imagedestroy($dst);
                
                // Удаляем старый аватар, если был
                if ($user['avatar'] && file_exists(__DIR__ . '/' . $user['avatar'])) {
                    unlink(__DIR__ . '/' . $user['avatar']);
                }
                
                // Обновляем БД
                $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute(['avatars/' . $filename, $user['id']]);
                
                header('Location: profile.php?id=' . $user['id']);
                exit;
            }
        }
    }
}

// Если ошибка - возвращаем в профиль с сообщением 
if ($error) {
    echo "<script>alert('" . addslashes($error) . "'); window.location.href='profile.php';</script>";
    exit;
}