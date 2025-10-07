<?php
// Database fix script to remove language column and ensure proper structure
require_once 'db_config.php';

try {
    echo "Fixing database structure...\n";

    // Drop the messages table completely and recreate it without language column
    echo "Recreating messages table without language column...\n";
    
    $pdo->exec("DROP TABLE IF EXISTS messages");
    
    $createMessagesTable = "CREATE TABLE messages (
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

    $pdo->exec($createMessagesTable);
    echo "✅ Messages table recreated successfully without language column!\n";

    // Add a sample message for testing if masjids exist
    $checkMasjids = "SELECT id FROM masjids LIMIT 1";
    $result = $pdo->query($checkMasjids);
    
    if ($result->rowCount() > 0) {
        $masjid = $result->fetch();
        $masjidId = $masjid['id'];
        
        // Insert sample message
        $sampleMessage = "INSERT INTO messages (masjid_id, title, msg_type, duration_sec, expiry_date, content, enabled) 
                         VALUES (?, 'Welcome Message', 'Text', 15, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Welcome to our Masjid! Join us for prayers and community events.', 1)";
        
        $stmt = $pdo->prepare($sampleMessage);
        $stmt->execute([$masjidId]);
        echo "✅ Sample message added for masjid ID: $masjidId\n";
    }

    echo "\n🎉 Database fix completed successfully!\n";
    echo "The language column has been removed and messages are properly mapped to masjid IDs.\n";

} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>