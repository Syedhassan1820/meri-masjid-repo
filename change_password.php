<?php
session_start();
require_once 'db_config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['masjid_id'])) {
    echo json_encode(['status'=>'error', 'message'=>'Not logged in.']);
    exit;
}

$new_password = $_POST['new_password'] ?? '';
if (strlen($new_password) < 8) {
    echo json_encode(['status'=>'error', 'message'=>'Password must be at least 8 characters.']);
    exit;
}

$hashed = password_hash($new_password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE masjids SET password=? WHERE id=?");
if ($stmt->execute([$hashed, $_SESSION['masjid_id']])) {
    echo json_encode(['status'=>'success', 'message'=>'Password updated!']);
} else {
    echo json_encode(['status'=>'error', 'message'=>'Failed to update password.']);
}
?>