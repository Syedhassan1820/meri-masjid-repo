<?php
// api_masjid_timings.php

header('Content-Type: application/json');

// Include DB config
require 'db_config.php';

// Get masjid ID from query parameter
$masjidId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($masjidId <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid masjid ID"]);
    exit;
}

try {
    // Fetch masjid info
    $stmt = $pdo->prepare("SELECT id, masjid_name, street_address FROM masjids WHERE id = ?");
    $stmt->execute([$masjidId]);
    $masjid = $stmt->fetch();

    if (!$masjid) {
        echo json_encode(["status" => "error", "message" => "Masjid not found"]);
        exit;
    }

    // Fetch prayer timings
    $stmt2 = $pdo->prepare("SELECT prayer_name, azan_time, jamaat_time, tomorrow_time 
                            FROM masjid_timings 
                            WHERE masjid_id = ? 
                            ORDER BY id ASC");
    $stmt2->execute([$masjidId]);
    $timings = $stmt2->fetchAll();

    // Return JSON response
    echo json_encode([
        "status" => "success",
        "masjid" => $masjid,
        "timings" => $timings
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    exit;
}
?>
