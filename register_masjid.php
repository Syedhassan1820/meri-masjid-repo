<?php
ini_set('display_errors', 0); // Turn off HTML error output in production
header('Content-Type: application/json');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli("localhost", "root", "root", "masjid_portal");

    if ($conn->connect_error) {
        echo json_encode(["status" => "error", "message" => "Database connection failed."]);
        exit;
    }

    // Safe fetch with defaults
    $name     = $_POST['masjidName'] ?? '';
    $street   = $_POST['streetAddress'] ?? '';
    $postal   = $_POST['postalCode'] ?? '';
    $country  = $_POST['country'] ?? '';
    $state    = $_POST['state'] ?? '';
    $city     = $_POST['city'] ?? '';
    $phone    = $_POST['phone'] ?? '';
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['passwordConfirm'] ?? '';

    // Validation
    // Required fields
    if (empty(trim($name))) $errors[] = "Masjid name is required.";
    if (empty(trim($street))) $errors[] = "Street address is required.";
    if (empty(trim($postal)) || !preg_match('/^\d{5,6}$/', $postal)) $errors[] = "Postal code must be 5 or 6 digits.";
    if (empty(trim($country))) $errors[] = "Country is required.";
    if (empty(trim($state))) $errors[] = "State is required.";
    if (empty(trim($city))) $errors[] = "City is required.";
    if (empty(trim($phone)) || !preg_match('/^\d{10}$/', $phone)) $errors[] = "Phone number must be a 10-digit number.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    // Server-side confirmation check
    if ($password !== $passwordConfirm) {
        $errors[] = "Password and confirmation do not match.";
    }

    // Check duplicate email
    $check = $conn->prepare("SELECT id FROM masjids WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $errors[] = "Email already exists.";
    }
    $check->close();

    // Handle file upload if present
    if (!empty($_FILES['masjidLogo']['name'])) {
        if ($_FILES['masjidLogo']['error'] === UPLOAD_ERR_OK) {
            $logo_tmp = $_FILES['masjidLogo']['tmp_name'];
            $logo_name = basename($_FILES['masjidLogo']['name']);
            $logo_path = "uploads/" . uniqid() . "_" . $logo_name;
            if (!move_uploaded_file($logo_tmp, $logo_path)) {
                $errors[] = "Failed to save uploaded logo file.";
            }
        } else {
            $errors[] = "Logo upload error code: " . intval($_FILES['masjidLogo']['error']);
        }
    } else {
        $errors[] = "Logo file is required.";
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("
            INSERT INTO masjids (masjid_name, street_address, postal_code, country, state, city, phone, email, password, logo_path, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("ssssssssss", $name, $street, $postal, $country, $state, $city, $phone, $email, $hashed, $logo_path);

        if ($stmt->execute()) {
            $masjid_id = $conn->insert_id;

            // Default timings
            $prayers = ['Fajr', 'Dhuhr', 'Asr', 'Maghrib', 'Isha', 'Jumah'];
            foreach ($prayers as $prayer) {
                $insert = $conn->prepare("
                    INSERT INTO masjid_timings (masjid_id, prayer_name, azan_time, jamaat_time, tomorrow_time) 
                    VALUES (?, ?, '05:00', '05:30', '05:00')
                ");
                $insert->bind_param("is", $masjid_id, $prayer);
                $insert->execute();
            }

            echo json_encode(['status' => 'success', 'message' => 'Masjid registered successfully! Redirecting to login...']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => $errors]);
    }
}
?>
