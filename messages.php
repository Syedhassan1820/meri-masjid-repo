<?php
session_start();
require_once 'db_config.php';
if (!isset($_SESSION['masjid_id'])) { header('Location: login.html'); exit; }
$masjid_id = (int)$_SESSION['masjid_id'];

// Ensure messages table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  masjid_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  language VARCHAR(30) NOT NULL DEFAULT 'English',
  msg_type ENUM('Text','Image') NOT NULL DEFAULT 'Text',
  duration_sec INT NOT NULL DEFAULT 10,
  expiry_date DATE NOT NULL,
  event_start_date DATE NULL,
  event_end_date DATE NULL,
  content TEXT NULL,
  image_url VARCHAR(500) NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (masjid_id), INDEX(expiry_date), INDEX(enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$messages = [];
$stmt = $pdo->prepare("SELECT * FROM messages WHERE masjid_id = ? ORDER BY id DESC");
$stmt->execute([$masjid_id]);
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>All Messages</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
  <style>
    .status-dot{width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:6px}
    .dot-green{background:#28a745}.dot-gray{background:#adb5bd}
    .table thead th{background:#f8fafc;border-bottom:1px solid #e5e7eb;color:#334155}
  </style>
</head>
<body class="dashboard-page">
  <div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h3 class="mb-0">All Messages</h3>
      <a href="message_form.php" class="btn btn-primary">Add message</a>
    </div>

    <div class="card shadow-sm">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th style="width:60px;">ID</th>
                <th>Title</th>
                <th style="width:120px;">Active</th>
                <th style="width:100px;">Type</th>
                <th style="width:140px;">Expiry Date</th>
                <th style="width:120px;">Reach</th>
                <th style="width:160px;">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($messages)): ?>
              <tr><td colspan="7" class="text-center py-4">No messages yet. Click "Add message" to create one.</td></tr>
            <?php else: ?>
              <?php foreach ($messages as $msg): ?>
                <tr>
                  <td><?= (int)$msg['id'] ?></td>
                  <td><?= htmlspecialchars($msg['title']) ?></td>
                  <td>
                    <?php $active = (int)$msg['enabled'] === 1 && strtotime($msg['expiry_date']) >= strtotime(date('Y-m-d')); ?>
                    <span class="status-dot <?= $active? 'dot-green':'dot-gray'?>"></span>
                    <?= $active? 'Active':'Inactive' ?>
                  </td>
                  <td><?= htmlspecialchars($msg['msg_type']) ?></td>
                  <td><?= htmlspecialchars(date('M j, Y', strtotime($msg['expiry_date']))) ?></td>
                  <td>No reach</td>
                  <td>
                    <a href="message_form.php?id=<?= (int)$msg['id'] ?>" class="btn btn-sm btn-success">Edit</a>
                    <a href="message_delete.php?id=<?= (int)$msg['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this message?');">Delete</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
