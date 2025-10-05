<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

if (isset($_POST['otp'])) {
    $userOtp = $_POST['otp'];

    if (isset($_SESSION['otp']) && time() <= $_SESSION['otp_expiry']) {
        if ($userOtp == $_SESSION['otp']) {
            unset($_SESSION['otp']);
            echo json_encode(["status" => "success", "message" => "OTP verified"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid OTP"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "OTP expired"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "OTP required"]);
}
