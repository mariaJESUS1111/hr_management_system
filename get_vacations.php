<?php
include 'db.php';
$worker_id = (int)$_GET['worker_id'];

// The aliases 's_date' and 'e_date' are mandatory for the JS to work
$sql = "SELECT id, type, reason, 
        DATE_FORMAT(start_date, '%d/%m/%Y') as s_date, 
        DATE_FORMAT(end_date, '%d/%m/%Y') as e_date 
        FROM vacations WHERE worker_id = $worker_id ORDER BY start_date DESC";

$res = mysqli_query($conn, $sql);
$data = mysqli_fetch_all($res, MYSQLI_ASSOC);
echo json_encode($data);
?>