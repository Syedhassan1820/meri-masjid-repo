<?php
// Test script to verify masjid ID mapping
require_once 'db_config.php';

try {
    echo "Testing Masjid ID Mapping...\n\n";
    
    // Get all masjids
    $masjidsStmt = $pdo->query("SELECT id, masjid_name, email FROM masjids");
    $masjids = $masjidsStmt->fetchAll();
    
    echo "📍 Available Masjids:\n";
    foreach ($masjids as $masjid) {
        echo "  ID: {$masjid['id']} | Name: {$masjid['masjid_name']} | Email: {$masjid['email']}\n";
    }
    
    echo "\n📧 Messages per Masjid:\n";
    foreach ($masjids as $masjid) {
        $messagesStmt = $pdo->prepare("SELECT id, title, msg_type, enabled FROM messages WHERE masjid_id = ?");
        $messagesStmt->execute([$masjid['id']]);
        $messages = $messagesStmt->fetchAll();
        
        echo "  Masjid '{$masjid['masjid_name']}' (ID: {$masjid['id']}) has " . count($messages) . " message(s):\n";
        foreach ($messages as $msg) {
            $status = $msg['enabled'] ? 'Active' : 'Inactive';
            echo "    - ID: {$msg['id']} | Title: {$msg['title']} | Type: {$msg['msg_type']} | Status: $status\n";
        }
        echo "\n";
    }
    
    echo "✅ Masjid ID mapping test completed!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>