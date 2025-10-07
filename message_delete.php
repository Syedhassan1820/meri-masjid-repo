<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['masjid_id'])) {
    header('Location: login.html');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: messages.php?error=invalid_id');
    exit;
}

$message_id = intval($_GET['id']);
$masjid_id = intval($_SESSION['masjid_id']);

try {
    // First, check if the message exists and belongs to this masjid
    $stmt = $pdo->prepare("SELECT image_url FROM messages WHERE id = ? AND masjid_id = ?");
    $stmt->execute([$message_id, $masjid_id]);
    $message = $stmt->fetch();
    
    if (!$message) {
        header('Location: messages.php?error=message_not_found');
        exit;
    }
    
    // Delete the message from database
    $deleteStmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND masjid_id = ?");
    $deleteStmt->execute([$message_id, $masjid_id]);
    
    // If there was an associated image, delete the file
    if (!empty($message['image_url']) && file_exists($message['image_url'])) {
        unlink($message['image_url']);
    }
    
    header('Location: messages.php?success=message_deleted');
    
} catch (PDOException $e) {
    error_log("Delete message error: " . $e->getMessage());
    header('Location: messages.php?error=delete_failed');
}
?>