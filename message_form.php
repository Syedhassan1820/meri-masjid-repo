<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['masjid_id'])) {
    header('Location: login.html');
    exit;
}

$masjid_id = $_SESSION['masjid_id'];
$message = null;
$editing = false;

// Check if editing existing message
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ? AND masjid_id = ?");
    $stmt->execute([$_GET['id'], $masjid_id]);
    $message = $stmt->fetch();
    if ($message) {
        $editing = true;
    }
}

// Fetch masjid details for sidebar
$stmt = $pdo->prepare("SELECT * FROM masjids WHERE id = ?");
$stmt->execute([$masjid_id]);
$masjid = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $editing ? 'Edit message' : 'Add message' ?></title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        #sidebar-wrapper.expanded { width: 220px; }
        #sidebar-wrapper .list-group-item span { display: none; }
        #sidebar-wrapper.expanded .list-group-item span { display: inline; }
        @media (max-width: 768px) {
            #sidebar-wrapper { width: 0; overflow: hidden; }
            #sidebar-wrapper.expanded { width: 220px; }
            #page-content-wrapper { margin-left: 0; }
        }
        .profile-email { font-weight: bold; color: #007bff; }
        .message-content { min-height: 120px; }
        .form-section { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .section-title { font-size: 1rem; font-weight: 600; color: #495057; margin-bottom: 10px; }
        .form-group { margin-bottom: 1rem; }
        .container-fluid { max-width: 1200px; }
        .form-row { margin-bottom: 0; }
        #imagePreview { max-width: 200px; max-height: 200px; object-fit: cover; }
        .toggle-switch { position: relative; display: inline-block; width: 60px; height: 34px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 26px; width: 26px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #2196F3; }
        input:checked + .slider:before { transform: translateX(26px); }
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
                    <i class="fas fa-tv"></i> <span>Screen Settings</span>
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
                <div class="dropdown ml-auto">
                    <a class="nav-link dropdown-toggle text-white" href="#" id="profileDropdown" role="button" data-toggle="dropdown">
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

            <div class="container-fluid py-3">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3><?= $editing ? 'Edit message' : 'Add message' ?></h3>
                    <a href="messages.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Messages
                    </a>
                </div>

                <div id="msg"></div>

                <form id="messageForm" enctype="multipart/form-data">
                    <?php if ($editing): ?>
                        <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                    <?php endif; ?>
                    <input type="hidden" name="masjid_id" value="<?= $masjid_id ?>">

                    <!-- Basic Information -->
                    <div class="form-section">
                        <h5 class="section-title">Basic Information</h5>
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="title">Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?= htmlspecialchars($message['title'] ?? '') ?>" required maxlength="200">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="msg_type">Select type</label>
                                    <select class="form-control" id="msg_type" name="msg_type" onchange="toggleMessageType()">
                                        <option value="Text" <?= ($message['msg_type'] ?? 'Text') == 'Text' ? 'selected' : '' ?>>Text</option>
                                        <option value="Image" <?= ($message['msg_type'] ?? '') == 'Image' ? 'selected' : '' ?>>Image</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="duration_sec">Message duration (sec)</label>
                                    <input type="number" class="form-control" id="duration_sec" name="duration_sec" 
                                           value="<?= $message['duration_sec'] ?? 10 ?>" min="1" max="300">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="expiry_date">Expiry Date</label>
                                    <input type="date" class="form-control" id="expiry_date" name="expiry_date" 
                                           value="<?= $message['expiry_date'] ?? date('Y-m-d', strtotime('+30 days')) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Event Dates -->
                    <div class="form-section">
                        <h5 class="section-title">
                            <label class="toggle-switch">
                                <input type="checkbox" id="addEventDate" name="add_event_date" 
                                       <?= (!empty($message['event_start_date']) || !empty($message['event_end_date'])) ? 'checked' : '' ?>>
                                <span class="slider"></span>
                            </label>
                            Add Event Date
                        </h5>
                        <div id="eventDates" style="<?= (!empty($message['event_start_date']) || !empty($message['event_end_date'])) ? '' : 'display:none;' ?>">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="event_start_date">Event Start Date</label>
                                        <input type="date" class="form-control" id="event_start_date" name="event_start_date" 
                                               value="<?= $message['event_start_date'] ?? '' ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="event_end_date">Event End Date</label>
                                        <input type="date" class="form-control" id="event_end_date" name="event_end_date" 
                                               value="<?= $message['event_end_date'] ?? '' ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Message Content -->
                    <div class="form-section">
                        <h5 class="section-title">Message Content</h5>
                        
                        <!-- Text Content -->
                        <div id="textContent" style="<?= ($message['msg_type'] ?? 'Text') == 'Text' ? '' : 'display:none;' ?>">
                            <div class="form-group">
                                <textarea class="form-control message-content" id="content" name="content" 
                                          placeholder="Enter your message content here..."><?= htmlspecialchars($message['content'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- Image Content -->
                        <div id="imageContent" style="<?= ($message['msg_type'] ?? 'Text') == 'Image' ? '' : 'display:none;' ?>">
                            <div class="form-group">
                                <label for="image">Upload Image</label>
                                <input type="file" class="form-control-file" id="image" name="image" accept="image/*" onchange="previewImage()">
                                <?php if ($editing && $message['msg_type'] == 'Image' && !empty($message['image_url'])): ?>
                                    <div class="mt-2">
                                        <img src="<?= htmlspecialchars($message['image_url']) ?>" id="imagePreview" class="img-thumbnail">
                                        <input type="hidden" name="existing_image" value="<?= htmlspecialchars($message['image_url']) ?>">
                                    </div>
                                <?php else: ?>
                                    <img id="imagePreview" class="img-thumbnail mt-2" style="display:none;">
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Enable Message -->
                    <div class="form-section">
                        <h5 class="section-title">
                            <!-- Hidden field ensures a value is always sent when checkbox is unchecked -->
                            <input type="hidden" name="enabled" value="0">
                            <label class="toggle-switch" for="enabled">
                                <input type="checkbox" id="enabled" name="enabled" value="1"
                                       <?= (isset($message['enabled']) ? (intval($message['enabled']) ? 'checked' : '') : 'checked') ?>>
                                <span class="slider"></span>
                            </label>
                            <span style="margin-left:12px;">Enable message</span>
                        </h5>
                    </div>

                    <div class="text-right">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save"></i> Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Sidebar toggle
        document.getElementById("menu-toggle").addEventListener("click", function () {
            const sidebar = document.getElementById("sidebar-wrapper");
            sidebar.classList.toggle("expanded");
        });

        // Toggle message type content
        function toggleMessageType() {
            const type = document.getElementById('msg_type').value;
            const textContent = document.getElementById('textContent');
            const imageContent = document.getElementById('imageContent');
            
            if (type === 'Text') {
                textContent.style.display = '';
                imageContent.style.display = 'none';
            } else {
                textContent.style.display = 'none';
                imageContent.style.display = '';
            }
        }

        // Toggle event dates
        document.getElementById('addEventDate').addEventListener('change', function() {
            const eventDates = document.getElementById('eventDates');
            eventDates.style.display = this.checked ? '' : 'none';
        });

        // Image preview
        function previewImage() {
            const input = document.getElementById('image');
            const preview = document.getElementById('imagePreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = '';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Form submission
        document.getElementById('messageForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('save_message_new.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const msgDiv = document.getElementById('msg');
                msgDiv.className = data.status === 'success' ? 'alert alert-success' : 'alert alert-danger';
                msgDiv.textContent = data.message;
                
                if (data.status === 'success') {
                    setTimeout(() => {
                        window.location.href = 'messages.php';
                    }, 1500);
                }
            })
            .catch(error => {
                const msgDiv = document.getElementById('msg');
                msgDiv.className = 'alert alert-danger';
                msgDiv.textContent = 'An error occurred. Please try again.';
            });
        });
    </script>
</body>
</html>