<?php
session_start();
header('Content-Type: application/json');
require_once 'db_config.php';

if (!isset($_SESSION['masjid_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$masjid_id = intval($_SESSION['masjid_id']);
$message_id = isset($_POST['message_id']) ? intval($_POST['message_id']) : 0;
$title = trim($_POST['title'] ?? '');
$msg_type = trim($_POST['msg_type'] ?? 'Text');
$duration_sec = intval($_POST['duration_sec'] ?? 10);
$expiry_date = $_POST['expiry_date'] ?? '';
$event_start_date = $_POST['event_start_date'] ?? null;
$event_end_date = $_POST['event_end_date'] ?? null;
$content = trim($_POST['content'] ?? '');
$enabled = isset($_POST['enabled']) ? intval($_POST['enabled']) : 0;
$enabled = $enabled ? 1 : 0; // ensure 0 or 1
$image_url = $_POST['existing_image'] ?? null;

// Validate required fields
if (!$title) {
    echo json_encode(['status' => 'error', 'message' => 'Title is required']);
    exit;
}

if (!$expiry_date) {
    echo json_encode(['status' => 'error', 'message' => 'Expiry date is required']);
    exit;
}

// Validate message type and content
// normalize msg_type and validate
$msg_type = ($msg_type === 'Image') ? 'Image' : 'Text';
if ($msg_type === 'Text' && !$content) {
    echo json_encode(['status' => 'error', 'message' => 'Content is required for text messages']);
    exit;
}

// Validate dates
if ($event_start_date === '') $event_start_date = null;
if ($event_end_date === '') $event_end_date = null;

// expiry_date must be a valid date
if ($expiry_date && !strtotime($expiry_date)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid expiry date']);
    exit;
}

// Handle image upload for Image type messages
if ($msg_type === 'Image' && isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/messages/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileExtension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid image format']);
        exit;
    }
    
    $fileName = uniqid('msg_') . '.' . $fileExtension;
    $uploadPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
        $image_url = $uploadPath;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to upload image']);
        exit;
    }
}

try {
    // Ensure messages table exists with proper schema
    $createTableSQL = "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        masjid_id INT NOT NULL,
        title VARCHAR(200) NOT NULL,
        msg_type ENUM('Text','Image') NOT NULL DEFAULT 'Text',
        duration_sec INT NOT NULL DEFAULT 10,
        expiry_date DATE NOT NULL,
        event_start_date DATE NULL,
        event_end_date DATE NULL,
        content TEXT NULL,
        image_url VARCHAR(500) NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_masjid (masjid_id),
        INDEX idx_expiry (expiry_date),
        INDEX idx_enabled (enabled)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($createTableSQL);

    if ($message_id > 0) {
        // Update existing message
        $sql = "UPDATE messages SET 
                title = ?, 
                msg_type = ?, 
                duration_sec = ?, 
                expiry_date = ?, 
                event_start_date = ?, 
                event_end_date = ?, 
                content = ?, 
                image_url = ?, 
                enabled = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = ? AND masjid_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $title, $msg_type, $duration_sec, $expiry_date, 
            $event_start_date, $event_end_date, $content, $image_url, 
            $enabled, $message_id, $masjid_id
        ]);
        
        echo json_encode(['status' => 'success', 'message' => 'Message updated successfully']);
    } else {
        // Insert new message
        $sql = "INSERT INTO messages 
                (masjid_id, title, msg_type, duration_sec, expiry_date, 
                 event_start_date, event_end_date, content, image_url, enabled) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $masjid_id, $title, $msg_type, $duration_sec, $expiry_date,
            $event_start_date, $event_end_date, $content, $image_url, $enabled
        ]);
        
        echo json_encode(['status' => 'success', 'message' => 'Message created successfully']);
    }
    
} catch (PDOException $e) {
    error_log("Save message database error: " . $e->getMessage());
    error_log("SQL State: " . $e->getCode());
    echo json_encode([
        'status' => 'error', 
        'message' => 'Database error: ' . $e->getMessage(),
        'debug' => [
            'code' => $e->getCode(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
} catch (Exception $e) {
    error_log("General error in save_message_new.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
?>