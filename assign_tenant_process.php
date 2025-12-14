<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tenant_id = trim($_POST['tenant_id']);
    $apartment_id = trim($_POST['apartment_id']);
    
    // Assign tenant to apartment
    $update_tenant_sql = "UPDATE TENANT SET ApartmentID = :apartment_id WHERE TENANTID = :tenant_id";
    $update_tenant_stmt = oci_parse($conn, $update_tenant_sql);
    oci_bind_by_name($update_tenant_stmt, ":apartment_id", $apartment_id);
    oci_bind_by_name($update_tenant_stmt, ":tenant_id", $tenant_id);
    
    if (oci_execute($update_tenant_stmt)) {
        // Update apartment status to Occupied
        $update_apt_sql = "UPDATE Apartment SET Status = 'Occupied' WHERE ApartmentID = :apartment_id";
        $update_apt_stmt = oci_parse($conn, $update_apt_sql);
        oci_bind_by_name($update_apt_stmt, ":apartment_id", $apartment_id);
        oci_execute($update_apt_stmt);
        
        oci_commit($conn);
        oci_free_statement($update_apt_stmt);
    }
    
    oci_free_statement($update_tenant_stmt);
    oci_close($conn);
}

header("Location: AdminDashboard.php#assign");
exit();
?>