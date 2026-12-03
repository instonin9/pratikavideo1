<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$userId = $_SESSION['user_id'];
$type = $_POST['type'] ?? '';
$targetId = (int)($_POST['target_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');
$videoId = (int)($_POST['video_id'] ?? 0);

if (in_array($type, ['video', 'comment'], true) && $targetId > 0) {
    $stmt = $db->prepare("SELECT id FROM reports WHERE user_id = ? AND target_type = ? AND target_id = ?");
    $stmt->execute([$userId, $type, $targetId]);
    if (!$stmt->fetch()) {
        $stmt = $db->prepare("INSERT INTO reports (user_id, target_type, target_id, reason) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $type, $targetId, $reason]);
    }
}

if ($type === 'video') {
    header('Location: video.php?id=' . $targetId);
} elseif ($type === 'comment' && $videoId > 0) {
    header('Location: video.php?id=' . $videoId);
} else {
    header('Location: index.php');
}
exit;