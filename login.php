<?php
session_start();
require_once 'db_config.php';

$email = $_POST['loginEmail'] ?? '';
$password = $_POST['loginPassword'] ?? '';

if (!empty($email) && !empty($password)) {
    $stmt = $pdo->prepare("SELECT id, password FROM masjids WHERE email = ?");
    $stmt->execute([$email]);
    $masjid = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($masjid && password_verify($password, $masjid['password'])) {
        $_SESSION['masjid_id'] = $masjid['id'];

        // ✅ Login success → 200 OK
        http_response_code(200);
        echo json_encode(["status" => "success"]);
        exit;
    } else {
        // ❌ Invalid credentials → 401 Unauthorized
        http_response_code(401);
        echo json_encode(["status" => "fail", "message" => "Invalid email or password"]);
        exit;
    }
} else {
    // ❌ Bad request → 400
    http_response_code(400);
    echo json_encode(["status" => "fail", "message" => "Missing email or password"]);
    exit;
}
?>
