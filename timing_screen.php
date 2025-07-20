<?php
// Connect to DB
$host = "localhost";
$user = "root";
$password = "root";
$dbname = "masjid_portal";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get masjid ID from URL
$masjidId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$masjid = null;
$timings = [];

if ($masjidId > 0) {
    // Fetch masjid info
    $sql = "SELECT masjid_name, street_address FROM masjids WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $masjidId);
    $stmt->execute();
    $result = $stmt->get_result();
    $masjid = $result->fetch_assoc();
    $stmt->close();

    // Fetch prayer timings
    $sql = "SELECT prayer_name, azan_time, jamaat_time, tomorrow_time FROM masjid_timings WHERE masjid_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $masjidId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $timings[] = $row;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Jomdeveloper">
    <link rel="stylesheet" href="timing_screen.css">
    <title>Timing Screen</title>
</head>

<body>
    <div class="container">
        <div class="clock-container">
            <div class="mosque-info">
                <h1 id="masjid-name"><?= $masjid ? htmlspecialchars($masjid['masjid_name']) : 'Masjid Not Found' ?></h1>
                <p id="masjid-address"><?= $masjid ? htmlspecialchars($masjid['street_address']) : '' ?></p>
            </div>
              
            <!-- Clock Design -->
            <div class="clock">
                <?php for ($i = 1; $i <= 12; $i++): ?>
                    <div class="number" style="--n:<?= $i ?>"><b><?= $i ?></b></div>
                <?php endfor; ?>
                <div class="hour-hand" id="hour-hand"></div>
                <div class="minute-hand" id="minute-hand"></div>
                <div class="second-hand" id="second-hand"></div>
                <div class="center-dot" id="center-dot"></div>
            </div>
            <div class="digital-clock" id="digital-clock">
                <div id="time">10:40</div>
                <div id="date">20 Muharram (1) 1446 <br> Friday 26 July 2024</div>
            </div>
        </div>
        <div class="salah-time">
            <div class="countdown">
                <h1 id="countdown-timer">Zuhr Azan in 2h 37min</h1>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Namaz</th>
                        <th>Azan</th>
                        <th>Jamaat</th>
                        <th>Tmrw.</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($timings as $row): ?>
    <tr>
        <td><?= htmlspecialchars($row['prayer_name']) ?></td>
        <td><?= date('H:i', strtotime($row['azan_time'])) ?></td>
        <td><?= date('H:i', strtotime($row['jamaat_time'])) ?></td>
        <td><?= date('H:i', strtotime($row['tomorrow_time'])) ?></td>
    </tr>
<?php endforeach; ?>
</tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript" src="timescript.js"></script>    
</body>

</html>