<?php
include 'db.php';
header('Content-Type: application/json');

// 1. Get and Clean data from POST
$worker_id = (int)$_POST['worker_id'];
$start_date = $_POST['start_date']; 
$end_date = $_POST['end_date'];
$type = mysqli_real_escape_string($conn, $_POST['type']);
$reason = mysqli_real_escape_string($conn, $_POST['reason']);

// 2. Basic Validation: Ensure dates are not empty
if (empty($start_date) || empty($end_date)) {
    echo json_encode(['status' => 'error', 'message' => 'Please select both start and end dates.']);
    exit;
}

// 3. Simple Chronology Check: Start must be before End
if (strtotime($start_date) > strtotime($end_date)) {
    echo json_encode(['status' => 'error', 'message' => 'Error: Start date cannot be after the end date!']);
    exit;
}

// 4. Fetch Worker's specific dates to check against Birth/Hiring
$w_sql = "SELECT hiring_date, birth_date FROM workers WHERE id = $worker_id";
$w_res = mysqli_query($conn, $w_sql);
$worker = mysqli_fetch_assoc($w_res);

$hiring_ts = strtotime($worker['hiring_date']);
$birth_ts = strtotime($worker['birth_date']);
$vac_start_ts = strtotime($start_date);

// 5. Employment Logic Checks
if ($vac_start_ts < $birth_ts) {
    echo json_encode(['status' => 'error', 'message' => 'Wait! 👶 The worker wasn\'t born yet on this date!']);
    exit;
}

if ($vac_start_ts < $hiring_ts) {
    echo json_encode(['status' => 'error', 'message' => 'Denied! 🚫 Vacation cannot start before the official hiring date.']);
    exit;
}

// 6. Overlap and Adjacency check
// This prevents overlapping vacations AND back-to-back vacations (1-day gap required).
$check_sql = "SELECT id FROM vacations 
              WHERE worker_id = $worker_id 
              AND ('$start_date' <= DATE_ADD(end_date, INTERVAL 1 DAY) 
                   AND '$end_date' >= DATE_SUB(start_date, INTERVAL 1 DAY))";

$result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($result) > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Error: overlapping or adjacent vacation exists (no touching or consecutive vacations allowed).']);
    exit;
}

// 7. Insert into Database if all checks pass
$sql = "INSERT INTO vacations (worker_id, start_date, end_date, type, reason) 
        VALUES ($worker_id, '$start_date', '$end_date', '$type', '$reason')";

if (mysqli_query($conn, $sql)) {
    echo json_encode(['status' => 'success', 'message' => 'Vacation added successfully! 🌴']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . mysqli_error($conn)]);
}
?>