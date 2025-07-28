<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once 'db_config.php'; // $pdo

$email = $_POST['email'] ?? '';
$new_password = $_POST['new_password'] ?? '';

if (!$email || !$new_password) {
    echo json_encode(['status'=>'error', 'message'=>'All fields are required.']);
    exit;
}

if (strlen($new_password) < 8) {
    echo json_encode(['status'=>'error', 'message'=>'Password must be at least 8 characters.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM masjids WHERE email = ?");
$stmt->execute([$email]);
if (!$stmt->fetch()) {
    echo json_encode(['status'=>'error', 'message'=>'Email not found.']);
    exit;
}

$hashed = password_hash($new_password, PASSWORD_DEFAULT);
$update = $pdo->prepare("UPDATE masjids SET password = ? WHERE email = ?");
if ($update->execute([$hashed, $email])) {
    echo json_encode(['status'=>'success', 'message'=>'Password updated successfully!']);
} else {
    echo json_encode(['status'=>'error', 'message'=>'Failed to update password.']);
}
?>