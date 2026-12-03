<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once 'db.php';
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$videoId = (int)($_POST['video_id'] ?? 0);
if ($videoId > 0) {
    $stmt = $db->prepare("SELECT id FROM saved WHERE user_id = ? AND video_id = ?");
    $stmt->execute([$_SESSION['user_id'], $videoId]);
    if ($stmt->fetch()) {
        $db->prepare("DELETE FROM saved WHERE user_id = ? AND video_id = ?")
           ->execute([$_SESSION['user_id'], $videoId]);
    } else {
        $db->prepare("INSERT INTO saved (user_id, video_id) VALUES (?, ?)")
           ->execute([$_SESSION['user_id'], $videoId]);
    }
}
header('Location: video.php?id=' . $videoId); exit;