<?php
session_start();
require_once 'db_config.php';  // This will create $pdo

$email = $_POST['loginEmail'] ?? '';
$password = $_POST['loginPassword'] ?? '';

if (!empty($email) && !empty($password)) {
    $stmt = $pdo->prepare("SELECT id, password FROM masjids WHERE email = ?");
    $stmt->execute([$email]);
    $masjid = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($masjid && password_verify($password, $masjid['password'])) {
        $_SESSION['masjid_id'] = $masjid['id'];
        echo "success";
    } else {
        echo "fail"; // wrong password
    }
} else {
    echo "fail"; // missing fields
}
?>
