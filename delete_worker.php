<?php
include 'db.php';

if (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
   
    $sql = "CALL DeleteWorkerProcedure($id)"; // استدعاء البروسيدجر بدل المسح العادي
    
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Worker deleted!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
}
?>