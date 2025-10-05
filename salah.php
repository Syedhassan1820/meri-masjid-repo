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
    <link href="css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css"/>
</head>
<body>
<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <a href="dashboard.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
        <h2 class="mb-0">Edit Salah & Jumah Timings</h2>
    </div>
    <div class="card shadow-sm">
      <div class="card-body">
    <form method="post">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>Namaz</th>
                    <th>Azan</th>
                    <th>Difference (min)</th>
                    <th>Jamaat</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($timings as $row): 
                    $azan = strtotime($row['azan_time']);
                    $diff = isset($row['diff']) ? intval($row['diff']) : 30; // default 30
                    $jamaat = date('H:i', $azan + $diff * 60);
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['prayer_name']) ?></td>
                    <td>
                        <input type="time" name="timings[<?= $row['id'] ?>][azan_time]" value="<?= date('H:i', $azan) ?>" class="form-control" required>
                    </td>
                    <td>
                        <input type="number" name="timings[<?= $row['id'] ?>][diff]" value="<?= $diff ?>" min="0" max="120" class="form-control" required>
                    </td>
                    <td>
                        <input type="time" name="timings[<?= $row['id'] ?>][jamaat_time]" value="<?= $jamaat ?>" class="form-control" readonly>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="text-end">
            <button type="submit" class="btn btn-primary">Update Timings</button>
        </div>
    </form>
      </div>
    </div>
</div>
<script>
document.querySelectorAll('input[name="diff[]"]').forEach((input, idx) => {
    input.addEventListener('input', function() {
        const azanInput = document.querySelectorAll('input[name="azan_time[]"]')[idx];
        const jamaatInput = document.querySelectorAll('input[name="jamaat_time[]"]')[idx];
        const azanTime = azanInput.value.split(':');
        const azanDate = new Date();
        azanDate.setHours(parseInt(azanTime[0]), parseInt(azanTime[1]), 0, 0);
        azanDate.setMinutes(azanDate.getMinutes() + parseInt(this.value));
        jamaatInput.value = azanDate.toTimeString().slice(0,5);
    });
});
</script>
</body>
</html>