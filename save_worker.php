<?php
include 'db.php';
header('Content-Type: application/json');

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$name = mysqli_real_escape_string($conn, $_POST['name']);
$telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
$hiring_date = $_POST['hiring_date'];
$birth_date = $_POST['birth_date'];

// 1. Telephone Unique Check
// We look for the phone number, but ignore the current worker's ID (to allow editing)
$check_phone = "SELECT id FROM workers WHERE telephone = '$telephone' AND id != $id";
$phone_res = mysqli_query($conn, $check_phone);

if (mysqli_num_rows($phone_res) > 0) {
    echo json_encode(['status' => 'error', 'message' => '🚫 This phone number already exists! Please use a unique number.']);
    exit;
}

// 2. Date Logic Check (Birthdate < Hiring Date)
$birth_ts = strtotime($birth_date);
$hiring_ts = strtotime($hiring_date);

if ($birth_ts >= $hiring_ts) {
    echo json_encode(['status' => 'error', 'message' => '🐣 Birth date must be earlier than the hiring date!']);
    exit;
}

// 3. Save Logic
if ($id > 0) {
    $sql = "UPDATE workers SET name='$name', telephone='$telephone', hiring_date='$hiring_date', birth_date='$birth_date' WHERE id=$id";
    $msg = "Worker updated successfully! ✨";
} else {
    $sql = "INSERT INTO workers (name, telephone, hiring_date, birth_date) VALUES ('$name', '$telephone', '$hiring_date', '$birth_date')";
    $msg = "New worker added beautifully! 🌸";
}

if (mysqli_query($conn, $sql)) {
    echo json_encode(['status' => 'success', 'message' => $msg]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
}
?>