<?php
include 'db.php';
header('Content-Type: application/json');

if (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    if (mysqli_query($conn, "DELETE FROM vacations WHERE id = $id")) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'No ID provided']);
}
?>