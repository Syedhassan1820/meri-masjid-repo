<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['masjid_id'])) {
    header('Location: login.html');
    exit;
}
$masjid_id = $_SESSION['masjid_id'];

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['timings'] as $id => $row) {
        $stmt = $pdo->prepare("UPDATE masjid_timings SET azan_time=?, jamaat_time=?, tomorrow_time=? WHERE id=? AND masjid_id=?");
        $stmt->execute([$row['azan_time'], $row['jamaat_time'], $row['tomorrow_time'], $id, $masjid_id]);
    }
    header("Location: timing_screen.php?id=$masjid_id");
    exit;
}

// Fetch timings
$stmt = $pdo->prepare("SELECT * FROM masjid_timings WHERE masjid_id=?");
$stmt->execute([$masjid_id]);
$timings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Salah Timings</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
    <h2>Edit Salah & Jumah Timings</h2>
    <form method="post">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Prayer</th>
                    <th>Azan Time</th>
                    <th>Jamaat Time</th>
                    <th>Tomorrow Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($timings as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['prayer_name']) ?></td>
                    <td>
                        <input type="time" name="timings[<?= $row['id'] ?>][azan_time]" value="<?= htmlspecialchars($row['azan_time']) ?>" class="form-control" required>
                    </td>
                    <td>
                        <input type="time" name="timings[<?= $row['id'] ?>][jamaat_time]" value="<?= htmlspecialchars($row['jamaat_time']) ?>" class="form-control" required>
                    </td>
                    <td>
                        <input type="time" name="timings[<?= $row['id'] ?>][tomorrow_time]" value="<?= htmlspecialchars($row['tomorrow_time']) ?>" class="form-control" required>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <button type="submit" class="btn btn-primary">Update Timings</button>
    </form>
</div>
</body>
</html>