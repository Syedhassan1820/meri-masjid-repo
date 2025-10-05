<?php
session_start();
header('Content-Type: application/json');
require_once 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['status'=>'error','message'=>'Invalid request']);
  exit;
}

$masjid_id = intval($_POST['masjid_id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$type = trim($_POST['type'] ?? 'Event');
$body = trim($_POST['body'] ?? '');
$start = $_POST['start_time'] ?? '';
$end = $_POST['end_time'] ?? '';
$priority = $_POST['priority'] ?? 'Normal';
$show = isset($_POST['show_on_screens']) ? 1 : 0;

if (!$masjid_id || $title === '' || $body === '' || $start === '' || $end === '') {
  echo json_encode(['status'=>'error','message'=>'Missing required fields']);
  exit;
}

try {
  // Create table if it doesn't exist (idempotent)
  $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    masjid_id INT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'Event',
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    priority VARCHAR(20) NOT NULL DEFAULT 'Normal',
    show_on_screens TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  $stmt = $pdo->prepare("INSERT INTO messages (masjid_id, type, title, body, start_time, end_time, priority, show_on_screens) VALUES (?,?,?,?,?,?,?,?)");
  $stmt->execute([$masjid_id, $type, $title, $body, $start, $end, $priority, $show]);

  echo json_encode(['status'=>'success','message'=>'Message saved successfully']);
} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
