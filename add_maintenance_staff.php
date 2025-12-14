<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $apartment_id = trim($_POST['apartment_id']);
    $description = trim($_POST['description']);
    $cost = trim($_POST['cost']);
    $staff_id = $_SESSION['user_id'];
    
    // Get tenant from apartment
    $tenant_sql = "SELECT TenantID FROM TENANT WHERE ApartmentID = :apartment_id";
    $tenant_stmt = oci_parse($conn, $tenant_sql);
    oci_bind_by_name($tenant_stmt, ":apartment_id", $apartment_id);
    oci_execute($tenant_stmt);
    $tenant_row = oci_fetch_assoc($tenant_stmt);
    $tenant_id = $tenant_row ? $tenant_row['TENANTID'] : null;
    oci_free_statement($tenant_stmt);
    
    $sql = "INSERT INTO Maintenance (ApartmentID, TenantID, StaffID, Description, Cost, Status) 
            VALUES (:apartment_id, :tenant_id, :staff_id, :description, :cost, 'Pending')";
    
    $stmt = oci_parse($conn, $sql);
    oci_bind_by_name($stmt, ":apartment_id", $apartment_id);
    oci_bind_by_name($stmt, ":tenant_id", $tenant_id);
    oci_bind_by_name($stmt, ":staff_id", $staff_id);
    oci_bind_by_name($stmt, ":description", $description);
    oci_bind_by_name($stmt, ":cost", $cost);
    
    if (oci_execute($stmt)) {
        oci_commit($conn);
    }
    
    oci_free_statement($stmt);
    oci_close($conn);
    header("Location: StaffDashboard.php#maintenance");
    exit();
}
?>