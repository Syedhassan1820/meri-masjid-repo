<?php
header('Content-Type: application/json');
require_once '../db_config.php';

$masjid_id = isset($_GET['masjid_id']) ? intval($_GET['masjid_id']) : 0;

if ($masjid_id <= 0) {
    echo json_encode(['error' => 'Invalid masjid ID']);
    exit;
}

try {
    // Get active messages that haven't expired
    $stmt = $pdo->prepare("
        SELECT id, title, msg_type, duration_sec, content, image_url, 
               event_start_date, event_end_date
        FROM messages 
        WHERE masjid_id = ? 
        AND enabled = 1 
        AND expiry_date >= CURDATE()
        ORDER BY created_at DESC
    ");
    
    $stmt->execute([$masjid_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Filter messages further based on event dates if they exist
    $activeMessages = [];
    $today = date('Y-m-d');
    
    foreach ($messages as $message) {
        $includeMessage = true;
        
        // If message has event dates, check if today falls within the range
        if (!empty($message['event_start_date']) || !empty($message['event_end_date'])) {
            $startDate = $message['event_start_date'] ?: '1970-01-01';
            $endDate = $message['event_end_date'] ?: '2099-12-31';
            
            if ($today < $startDate || $today > $endDate) {
                $includeMessage = false;
            }
        }
        
        if ($includeMessage) {
            $activeMessages[] = [
                'id' => (int)$message['id'],
                'title' => $message['title'],
                'type' => $message['msg_type'],
                'duration' => (int)$message['duration_sec'],
                'content' => $message['content'],
                'image_url' => $message['image_url'],
                'event_start_date' => $message['event_start_date'],
                'event_end_date' => $message['event_end_date']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $activeMessages,
        'count' => count($activeMessages)
    ]);
    
} catch (PDOException $e) {
    error_log("Get active messages error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error occurred']);
}
?>