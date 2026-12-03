<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';
require_login();
$user = current_user();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$errors = [];

// Увеличиваем лимиты на время выполнения скрипта
set_time_limit(300);
ini_set('upload_max_filesize', '500M');
ini_set('post_max_size', '500M');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);

    if ($title === '') $errors[] = 'Укажите название.';
    if ($categoryId <= 0) $errors[] = 'Выберите категорию.';

    // Проверка на ошибки загрузки файла
    if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        $code = $_FILES['video']['error'] ?? -1;
        $map = [
            UPLOAD_ERR_INI_SIZE   => 'Файл слишком большой (превышен лимит сервера).',
            UPLOAD_ERR_FORM_SIZE  => 'Файл слишком большой (превышен лимит формы).',
            UPLOAD_ERR_PARTIAL    => 'Файл загружен только частично.',
            UPLOAD_ERR_NO_FILE    => 'Файл не был выбран.',
            UPLOAD_ERR_NO_TMP_DIR => 'На сервере нет временной папки.',
            UPLOAD_ERR_CANT_WRITE => 'Ошибка записи файла на диск.',
            UPLOAD_ERR_EXTENSION  => 'Загрузка остановлена расширением PHP.',
        ];
        $errors[] = $map[$code] ?? ('Неизвестная ошибка загрузки (код: ' . $code . ').');
    } else {
        $ext = strtolower(pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'mp4') $errors[] = 'Допустим только формат mp4.';
    }

    if (!$errors) {
        $filename = time() . '_' . bin2hex(random_bytes(4)) . '.mp4';
        $target = __DIR__ . '/uploads/' . $filename;
        
        if (!is_dir(__DIR__ . '/uploads')) {
            mkdir(__DIR__ . '/uploads', 0775, true);
        }

        if (!move_uploaded_file($_FILES['video']['tmp_name'], $target)) {
            $errors[] = 'Не удалось сохранить файл на сервере. Проверьте права на папку uploads/.';
        } else {
            $stmt = $db->prepare("INSERT INTO videos (user_id, category_id, title, description, file_path) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user['id'], $categoryId, $title, $description, 'uploads/' . $filename]);
            header('Location: my_videos.php');
            exit;
        }
    }
}

ob_start(); ?>
<div class="card" style="max-width:600px;margin:40px auto;">
    <h1>Загрузить видео</h1>
    
    <?php foreach ($errors as $err): ?>
        <div class="error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
        <label>Название<input type="text" name="title" value="<?= e($_POST['title'] ?? '') ?>"></label>
        <label>Описание<textarea name="description" rows="3"><?= e($_POST['description'] ?? '') ?></textarea></label>
        <label>Категория
            <select name="category_id">
                <option value="">-- выберите --</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (($_POST['category_id'] ?? '') == $c['id'] ? 'selected' : '') ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Видеофайл (.mp4)<input type="file" name="video" accept="video/mp4"></label>
        <button type="submit" class="btn btn-primary">Загрузить</button>
    </form>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Загрузка видео';
include 'layout.php';