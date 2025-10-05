<?php
session_start();
require_once 'db_config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['masjid_id'])) {
    header('Location: login.html');
    exit;
}

// Fetch masjid details
$stmt = $pdo->prepare("SELECT * FROM masjids WHERE id = ?");
$stmt->execute([$_SESSION['masjid_id']]);
$masjid = $stmt->fetch();

if (!$masjid) {
    echo "Masjid not found.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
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
        .img-thumbnail { object-fit: cover; }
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
                <a href="messages.php" class="list-group-item list-group-item-action bg-dark text-light">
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
<nav class="navbar navbar-expand-lg navbar-light border-bottom shadow-sm" style="background:#fff;">
                <button class="btn btn-primary" id="menu-toggle" title="Expand sidebar">
                    <i class="fas fa-ellipsis-h"></i>
                </button>
                <div class="navbar-brand ml-3"><?php echo htmlspecialchars($masjid['masjid_name']); ?></div>
                <!-- Dropdown for Email/Profile -->
                <div class="dropdown ml-auto">
                    <a class="nav-link dropdown-toggle profile-email" href="#" id="profileDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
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

            <div class="container-fluid">
                <h1 class="mt-4">Edit Masjid</h1>
                <div id="msg"></div>
                <!-- Masjid Form -->
<form id="masjidForm" class="mm-form" enctype="multipart/form-data" novalidate>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="masjidName">Masjid Name</label>
                            <input type="text" class="form-control" id="masjidName" name="masjid_name" value="<?php echo htmlspecialchars($masjid['masjid_name']); ?>" required>
                            <div class="invalid-feedback">Please enter the masjid name.</div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="zipCode">Zip Code</label>
                            <input type="text" class="form-control" id="zipCode" name="postal_code" value="<?php echo htmlspecialchars($masjid['postal_code']); ?>" pattern="^\d{5,6}$" required>
                            <div class="invalid-feedback">Please enter a valid 5 or 6-digit zip code.</div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="masjidLogo">Masjid Logo</label>
                        <div class="text-center">
                            <img id="logoPreview" 
                                 src="<?php echo htmlspecialchars($masjid['logo_path'] ?? 'masjid_logo.jpg'); ?>" 
                                 alt="Masjid Logo" 
                                 class="img-thumbnail" 
                                 style="width: 150px; height: 150px;">
                            <button type="button" id="changeLogoBtn" class="btn btn-primary mt-2">Change Logo</button>
                        </div>
                        <input type="file" class="form-control-file d-none" id="masjidLogo" name="masjid_logo" accept="image/*">
                        <div class="invalid-feedback">Please select a logo file.</div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="address">Address</label>
                            <input type="text" class="form-control" id="address" name="street_address" value="<?php echo htmlspecialchars($masjid['street_address']); ?>" required>
                            <div class="invalid-feedback">Please enter the address.</div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="city">City</label>
                            <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($masjid['city']); ?>" required>
                            <div class="invalid-feedback">Please enter the city name.</div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="country">Country</label>
                            <input type="text" class="form-control" id="country" name="country" value="<?php echo htmlspecialchars($masjid['country']); ?>" required>
                            <div class="invalid-feedback">Please enter the country.</div>
                        </div>
                        <!--
                        <div class="form-group col-md-6">
                            <label for="latitude">Latitude</label>
                            <input type="text" class="form-control" id="latitude" name="latitude" value="<?php echo htmlspecialchars($masjid['latitude'] ?? ''); ?>" pattern="^-?\d+(\.\d+)?$" placeholder="0" required>
                            <div class="invalid-feedback">Please enter a valid latitude value.</div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="primaryLanguage">Primary Language</label>
                            <select id="primaryLanguage" name="primary_language" class="form-control" required>
                                <option value="">Choose...</option>
                                <option value="English" <?php if(($masjid['primary_language'] ?? '')=='English') echo 'selected'; ?>>English</option>
                                <option value="Arabic" <?php if(($masjid['primary_language'] ?? '')=='Arabic') echo 'selected'; ?>>Arabic</option>
                                <option value="Urdu" <?php if(($masjid['primary_language'] ?? '')=='Urdu') echo 'selected'; ?>>Urdu</option>
                            </select>
                            <div class="invalid-feedback">Please select a primary language.</div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="secondaryLanguage">Secondary Language</label>
                            <select id="secondaryLanguage" name="secondary_language" class="form-control">
                                <option value="">Choose...</option>
                                <option value="English" <?php if(($masjid['secondary_language'] ?? '')=='English') echo 'selected'; ?>>English</option>
                                <option value="Arabic" <?php if(($masjid['secondary_language'] ?? '')=='Arabic') echo 'selected'; ?>>Arabic</option>
                                <option value="Urdu" <?php if(($masjid['secondary_language'] ?? '')=='Urdu') echo 'selected'; ?>>Urdu</option>
                            </select>
                        </div>
                    </div>
    
                    <div class="form-group">
                        <label for="subtitle">Subtitle</label>
                        <input type="text" class="form-control" id="subtitle" name="subtitle" value="<?php echo htmlspecialchars($masjid['subtitle'] ?? ''); ?>" maxlength="100">
                        <div class="invalid-feedback">Please enter a subtitle (max 100 characters).</div>
                    </div>
-->
                    <button type="submit" class="btn btn-primary">Save</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Password Modal (hidden by default) -->
    <div class="modal" tabindex="-1" role="dialog" id="changePasswordModal">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <form id="changePasswordForm">
            <div class="modal-header">
              <h5 class="modal-title">Change Password</h5>
              <button type="button" class="close" onclick="hideChangePassword()" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <label>New Password</label>
              <input type="password" name="new_password" class="form-control" required minlength="8">
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary">Update Password</button>
              <button type="button" class="btn btn-secondary" onclick="hideChangePassword()">Cancel</button>
            </div>
            <div id="changePassMsg" class="w-100"></div>
          </form>
        </div>
      </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
    // Sidebar toggle functionality
    document.getElementById("menu-toggle").addEventListener("click", function () {
        const sidebar = document.getElementById("sidebar-wrapper");
        sidebar.classList.toggle("expanded");
    });

    // Form validation and AJAX submit
    document.getElementById("masjidForm").addEventListener("submit", function (event) {
        event.preventDefault();
        const form = event.target;
        if (!form.checkValidity()) {
            event.stopPropagation();
            form.classList.add("was-validated");
            return;
        }
        const formData = new FormData(form);
        // Add logo file if changed
        const logoInput = document.getElementById("masjidLogo");
        if (logoInput.files.length > 0) {
            formData.append("masjid_logo", logoInput.files[0]);
        }
        fetch('update_masjid.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            const msgDiv = document.getElementById('msg');
            msgDiv.className = data.status === 'success' ? 'alert alert-success' : 'alert alert-danger';
            msgDiv.textContent = data.message;
        });
    });

    // Logo preview
    const logoInput = document.getElementById("masjidLogo");
    const logoPreview = document.getElementById("logoPreview");
    const changeLogoBtn = document.getElementById("changeLogoBtn");

    changeLogoBtn.addEventListener("click", function () {
        logoInput.click(); // Trigger file input click
    });

    logoInput.addEventListener("change", function () {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                logoPreview.src = e.target.result; // Update logo preview
            };
            reader.readAsDataURL(file);
        }
    });

    // Change Password Modal
    function showChangePassword() {
        $('#changePasswordModal').modal('show');
    }
    function hideChangePassword() {
        $('#changePasswordModal').modal('hide');
    }
    window.showChangePassword = showChangePassword;
    window.hideChangePassword = hideChangePassword;

    document.getElementById('changePasswordForm').addEventListener('submit', function(e){
        e.preventDefault();
        const formData = new FormData(this);
        fetch('change_password.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            const msgDiv = document.getElementById('changePassMsg');
            msgDiv.className = data.status === 'success' ? 'alert alert-success' : 'alert alert-danger';
            msgDiv.textContent = data.message;
            if(data.status === 'success') setTimeout(hideChangePassword, 1500);
        });
    });
    </script>
</body>
</html>
<?php
