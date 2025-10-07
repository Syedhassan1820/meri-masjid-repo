<?php
session_start();
require_once 'db_config.php';
if (!isset($_SESSION['masjid_id'])) { header('Location: login.html'); exit; }
$masjid_id = (int)$_SESSION['masjid_id'];

// Messages table is managed by the database setup scripts

$messages = [];
$stmt = $pdo->prepare("SELECT * FROM messages WHERE masjid_id = ? ORDER BY id DESC");
$stmt->execute([$masjid_id]);
$messages = $stmt->fetchAll();

// Fetch masjid details for navbar
$stmt = $pdo->prepare("SELECT * FROM masjids WHERE id = ?");
$stmt->execute([$masjid_id]);
$masjid = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>All Messages</title>
  <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <style>
    /* Sidebar behavior: icons-only by default; expand to show labels */
    #sidebar-wrapper.expanded { width: 220px; }
    #sidebar-wrapper .list-group-item span { display: none; }
    #sidebar-wrapper.expanded .list-group-item span { display: inline; }
    @media (max-width: 768px) {
        #sidebar-wrapper { width: 0; overflow: hidden; }
        #sidebar-wrapper.expanded { width: 220px; }
        #page-content-wrapper { margin-left: 0; }
    }
    .profile-email { font-weight: bold; color: #007bff; }
    .status-dot{width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:6px}
    .dot-green{background:#28a745}.dot-gray{background:#adb5bd}
    .table thead th{background:#f8f9fa;border-bottom:2px solid #dee2e6;color:#495057;font-weight:600;text-align:center;padding:12px 8px;}
    .table tbody td{text-align:center;padding:12px 8px;vertical-align:middle;word-wrap:break-word;max-width:200px;}
    .btn-sm{padding:0.25rem 0.75rem;font-size:0.875rem;}
    .alert{margin-bottom:20px;}
    .table-responsive{overflow-x:auto;}
    .card{border:none;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075);}
    @media (max-width: 768px) {
        .table thead th, .table tbody td { padding: 8px 4px; font-size: 0.8rem; }
        .btn-sm { padding: 0.2rem 0.5rem; font-size: 0.75rem; }
    }
  </style>
</head>
<body class="dashboard-page">
    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <div id="sidebar-wrapper" class="bg-dark">
            <div class="sidebar-heading d-flex align-items-center text-light p-3">
                <img src="img/logo.png" alt="Logo" id="sidebar-logo" class="mr-2" style="width:32px;">
                <span id="sidebar-title">MY MASJID</span>
            </div>
            <div class="list-group list-group-flush">
                <a href="dashboard.php" class="list-group-item list-group-item-action bg-dark text-light">
                    <i class="fas fa-mosque"></i> <span>Masjid</span>
                </a>
                <a href="salah.php" class="list-group-item list-group-item-action bg-dark text-light">
                    <i class="fas fa-praying-hands"></i> <span>Salah</span>
                </a>
                <a href="#" class="list-group-item list-group-item-action bg-dark text-light">
                    <i class="fas fa-tv"></i> <span> Screen Settings</span>
                </a>
                <a href="messages.php" class="list-group-item list-group-item-action bg-dark text-light active">
                    <i class="fas fa-envelope"></i> <span>Messages</span>
                </a>
                <a href="#" class="list-group-item list-group-item-action bg-dark text-light">
                    <i class="fas fa-phone"></i> <span>Service / Contact</span>
                </a>
                <a href="#" class="list-group-item list-group-item-action bg-dark text-light">
                    <i class="fas fa-users-cog"></i> <span>Manage Accounts</span>
                </a>
            </div>
        </div>

        <!-- Page Content -->
        <div id="page-content-wrapper">
            <nav class="navbar navbar-expand-lg navbar-light border-bottom shadow-sm" style="background:#007bff;">
                <button class="btn btn-primary" id="menu-toggle" title="Expand sidebar">
                    <i class="fas fa-ellipsis-h"></i>
                </button>
                <div class="navbar-brand ml-3 text-white"><?php echo htmlspecialchars($masjid['masjid_name']); ?></div>
                <!-- Dropdown for Email/Profile -->
                <div class="dropdown ml-auto">
                    <a class="nav-link dropdown-toggle text-white" href="#" id="profileDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <?php echo htmlspecialchars($masjid['email']); ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="profileDropdown">
                        <a class="dropdown-item" href="#" onclick="showChangePassword()">Change Password</a>
                        <a class="dropdown-item" href="logout.php">Logout</a>
                        <div class="dropdown-divider"></div>
                        <small class="dropdown-item text-muted">Release 06/06/2024 - 3.21</small>
                    </div>
                </div>
            </nav>

            <div class="container-fluid py-4">
                <!-- Success/Error Messages -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php if ($_GET['success'] === 'message_deleted'): ?>
                            Message deleted successfully.
                        <?php endif; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php if ($_GET['error'] === 'message_not_found'): ?>
                            Message not found or access denied.
                        <?php elseif ($_GET['error'] === 'delete_failed'): ?>
                            Failed to delete message. Please try again.
                        <?php elseif ($_GET['error'] === 'invalid_id'): ?>
                            Invalid message ID provided.
                        <?php endif; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>
            
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <h3 class="mb-0 text-primary"><i class="fas fa-envelope mr-2"></i>ALL MESSAGES</h3>
                    <a href="message_form.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus mr-2"></i>Add message
                    </a>
                </div>

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th style="width:80px;">ID</th>
                                    <th>TITLE</th>
                                    <th style="width:120px;">ACTIVE</th>
                                    <th style="width:100px;">TYPE</th>
                                    <th style="width:150px;">EXPIRY DATE</th>
                                    <th style="width:120px;">REACH</th>
                                    <th style="width:160px;">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($messages)): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">No messages yet. Click "Add message" to create one.</td></tr>
                            <?php else: ?>
                                <?php foreach ($messages as $msg): ?>
                                    <tr>
                                        <td class="font-weight-bold"><?= (int)$msg['id'] ?></td>
                                        <td class="text-left"><?= htmlspecialchars($msg['title']) ?></td>
                                        <td>
                                            <?php 
                                            $enabled = isset($msg['enabled']) ? (int)$msg['enabled'] : 1;
                                            $expiry = isset($msg['expiry_date']) ? $msg['expiry_date'] : null;
                                            $active = $enabled === 1 && ($expiry && strtotime($expiry) >= strtotime(date('Y-m-d')));
                                            ?>
                                            <span class="status-dot <?= $active? 'dot-green':'dot-gray'?>"></span>
                                            <?= $active? 'Active':'Inactive' ?>
                                        </td>
                                        <td><?= htmlspecialchars($msg['msg_type'] ?? 'Text') ?></td>
                                        <td>
                                            <?php if (isset($msg['expiry_date']) && $msg['expiry_date']): ?>
                                                <i class="fas fa-clock mr-1"></i><?= date('M j, Y', strtotime($msg['expiry_date'])) ?>
                                            <?php else: ?>
                                                <span class="text-muted">No expiry</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted">No reach</td>
                                        <td>
                                            <a href="message_form.php?id=<?= (int)$msg['id'] ?>" class="btn btn-sm btn-success mr-1" title="Edit message">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="message_delete.php?id=<?= (int)$msg['id'] ?>" class="btn btn-sm btn-danger" title="Delete message" onclick="return confirm('Are you sure you want to delete this message?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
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
    </div>
  </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Sidebar toggle functionality
        document.getElementById("menu-toggle").addEventListener("click", function () {
            const sidebar = document.getElementById("sidebar-wrapper");
            sidebar.classList.toggle("expanded");
        });
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
    </script>
</body>
</html>
