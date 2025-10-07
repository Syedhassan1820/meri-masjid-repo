<?php
// Simple database setup script
require_once 'db_config.php';

try {
    echo "Setting up database tables...\n";

    // Create messages table
    $createMessagesTable = "CREATE TABLE IF NOT EXISTS messages (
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
    echo "✅ Messages table created successfully!\n";

    // Check if masjids table exists
    $checkMasjids = "SHOW TABLES LIKE 'masjids'";
    $result = $pdo->query($checkMasjids);
    
    if ($result->rowCount() == 0) {
        // Create basic masjids table if it doesn't exist
        $createMasjidsTable = "CREATE TABLE IF NOT EXISTS masjids (
            id INT AUTO_INCREMENT PRIMARY KEY,
            masjid_name VARCHAR(200) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            street_address VARCHAR(300),
            city VARCHAR(100),
            country VARCHAR(100),
            postal_code VARCHAR(20),
            logo_path VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $pdo->exec($createMasjidsTable);
        echo "✅ Masjids table created successfully!\n";
        
        // Insert a sample masjid for testing
        $sampleMasjid = "INSERT INTO masjids (masjid_name, email, password, street_address, city, country, postal_code) 
                        VALUES ('Test Masjid', 'test@masjid.com', '" . password_hash('password123', PASSWORD_DEFAULT) . "', 
                               '123 Test Street', 'Test City', 'Test Country', '12345')";
        $pdo->exec($sampleMasjid);
        echo "✅ Sample masjid created (email: test@masjid.com, password: password123)\n";
    } else {
        echo "✅ Masjids table already exists\n";
    }

    echo "\n🎉 Database setup completed successfully!\n";
    echo "You can now:\n";
    echo "1. Access your app at: http://localhost:8000\n";
    echo "2. Login with: test@masjid.com / password123\n";
    echo "3. Create messages and see them rotate on time screen\n";

} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    echo "Make sure your database 'masjid_portal' exists and credentials in db_config.php are correct.\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>