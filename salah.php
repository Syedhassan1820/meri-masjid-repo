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
        // Compute jamaat server-side as a safety net if diff is provided
        $azan = $row['azan_time'];
        if (isset($row['diff']) && $row['diff'] !== '') {
            [$h,$m] = array_map('intval', explode(':', $azan));
            $base = mktime($h,$m,0);
            $jamaat_time = date('H:i', $base + (intval($row['diff']) * 60));
        } else {
            $jamaat_time = $row['jamaat_time'] ?? $azan;
        }
        // Only update azan_time and jamaat_time; keep tomorrow_time unchanged
        $stmt = $pdo->prepare("UPDATE masjid_timings SET azan_time=?, jamaat_time=? WHERE id=? AND masjid_id=?");
        $stmt->execute([$azan, $jamaat_time, $id, $masjid_id]);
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
                    // Use the stored jamaat_time to back-calc a diff for display
                    $jamaatStored = strtotime($row['jamaat_time']);
                    $diff = intval(($jamaatStored - $azan) / 60);
                    if ($diff < 0) { $diff = 0; }
                    $jamaat = date('H:i', $jamaatStored);
                ?>
                <tr data-rowid="<?= $row['id'] ?>">
                    <td><?= htmlspecialchars($row['prayer_name']) ?></td>
                    <td>
                        <input type="time" name="timings[<?= $row['id'] ?>][azan_time]" value="<?= date('H:i', $azan) ?>" class="form-control azan-input" data-rowid="<?= $row['id'] ?>" required>
                    </td>
                    <td>
                        <input type="number" name="timings[<?= $row['id'] ?>][diff]" value="<?= $diff ?>" min="0" max="180" class="form-control diff-input" data-rowid="<?= $row['id'] ?>" required>
                    </td>
                    <td>
                        <input type="time" name="timings[<?= $row['id'] ?>][jamaat_time]" value="<?= $jamaat ?>" class="form-control jamaat-input" data-rowid="<?= $row['id'] ?>" readonly>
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
(function(){
  function calcJamaat(azanStr, diffMin){
    if(!azanStr) return '';
    const [h,m] = azanStr.split(':').map(Number);
    const d = new Date();
    d.setHours(h||0, m||0, 0, 0);
    d.setMinutes(d.getMinutes() + (parseInt(diffMin||0)));
    const hh = String(d.getHours()).padStart(2,'0');
    const mm = String(d.getMinutes()).padStart(2,'0');
    return `${hh}:${mm}`;
  }

  function wireRow(rowId){
    const az = document.querySelector(`.azan-input[data-rowid="${rowId}"]`);
    const df = document.querySelector(`.diff-input[data-rowid="${rowId}"]`);
    const jm = document.querySelector(`.jamaat-input[data-rowid="${rowId}"]`);
    if(!az || !df || !jm) return;
    const update = ()=>{ jm.value = calcJamaat(az.value, df.value); };
    az.addEventListener('change', update);
    az.addEventListener('input', update);
    df.addEventListener('input', update);
  }

  document.querySelectorAll('tr[data-rowid]').forEach(tr=>wireRow(tr.getAttribute('data-rowid')));
})();
</script>
</body>
</html>