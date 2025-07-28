<?php
session_start();
require_once 'db_config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['masjid_id'])) {
    echo json_encode(['status'=>'error', 'message'=>'Not logged in.']);
    exit;
}

$id = $_SESSION['masjid_id'];
$name = $_POST['masjid_name'] ?? '';
$street = $_POST['street_address'] ?? '';
$postal = $_POST['postal_code'] ?? '';
$country = $_POST['country'] ?? '';
$city = $_POST['city'] ?? '';
//$latitude = $_POST['latitude'] ?? '';
//$primary_language = $_POST['primary_language'] ?? '';
//$secondary_language = $_POST['secondary_language'] ?? '';
//$subtitle = $_POST['subtitle'] ?? '';

if (!$name || !$street || !$postal || !$country || !$city) {
    echo json_encode(['status'=>'error', 'message'=>'All required fields must be filled.']);
    exit;
}

// Handle logo upload
$logo_path = null;
if (isset($_FILES['masjid_logo']) && $_FILES['masjid_logo']['error'] === UPLOAD_ERR_OK) {
    $ext = pathinfo($_FILES['masjid_logo']['name'], PATHINFO_EXTENSION);
    $logo_path = 'uploads/' . uniqid('masjid_logo_') . '.' . $ext;
    move_uploaded_file($_FILES['masjid_logo']['tmp_name'], $logo_path);
    $logo_sql = ", logo_path=?";
} else {
    $logo_sql = "";
}

$sql = "UPDATE masjids SET masjid_name=?, street_address=?, postal_code=?, country=?, city=? $logo_sql WHERE id=?";
$params = [$name, $street, $postal, $country, $city];
if ($logo_path) $params[] = $logo_path;
$params[] = $id;

$stmt = $pdo->prepare($sql);
if ($stmt->execute($params)) {
    echo json_encode(['status'=>'success', 'message'=>'Masjid details updated!']);
} else {
    echo json_encode(['status'=>'error', 'message'=>'Failed to update details.']);
}
?>