<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $maintenance_id = trim($_POST['maintenance_id']);
    $status = trim($_POST['status']);
    $cost = trim($_POST['cost']);
    $payment_status = trim($_POST['payment_status']);
    
    $sql = "UPDATE Maintenance 
            SET Status = :status, Cost = :cost, PaymentStatus = :payment_status 
            WHERE MaintenanceID = :maintenance_id";
    
    $stmt = oci_parse($conn, $sql);
    oci_bind_by_name($stmt, ":status", $status);
    oci_bind_by_name($stmt, ":cost", $cost);
    oci_bind_by_name($stmt, ":payment_status", $payment_status);
    oci_bind_by_name($stmt, ":maintenance_id", $maintenance_id);
    
    if (oci_execute($stmt)) {
        oci_commit($conn);
    }
    
    oci_free_statement($stmt);
    oci_close($conn);
    header("Location: AdminDashboard.php#maintenance");
    exit();
}
?>