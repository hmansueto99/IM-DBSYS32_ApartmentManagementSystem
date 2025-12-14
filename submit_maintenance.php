<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $description = trim($_POST['description']);
    $tenant_id = $_SESSION['user_id'];
    
    echo "Tenant ID: " . $tenant_id . "<br>";
    echo "Description: " . htmlspecialchars($description) . "<br><br>";
    
    // Get tenant's apartment
    $apt_sql = "SELECT ApartmentID FROM TENANT WHERE TENANTID = :tenant_id";
    $apt_stmt = oci_parse($conn, $apt_sql);
    oci_bind_by_name($apt_stmt, ":tenant_id", $tenant_id);
    oci_execute($apt_stmt);
    $apt_row = oci_fetch_assoc($apt_stmt);
    $apartment_id = $apt_row ? $apt_row['APARTMENTID'] : null;
    oci_free_statement($apt_stmt);
    
    echo "Apartment ID: " . ($apartment_id ? $apartment_id : "NULL - NO APARTMENT ASSIGNED!") . "<br><br>";
    
    if (!$apartment_id) {
        echo "<strong>ERROR: This tenant has no apartment assigned!</strong><br>";
        echo "<a href='TenantDashboard.php'>Back to Dashboard</a>";
        exit();
    }
    
    // Insert maintenance request
    $sql = "INSERT INTO Maintenance (ApartmentID, TenantID, Description, Status) 
            VALUES (:apartment_id, :tenant_id, :description, 'Pending')";
    
    $stmt = oci_parse($conn, $sql);
    oci_bind_by_name($stmt, ":apartment_id", $apartment_id);
    oci_bind_by_name($stmt, ":tenant_id", $tenant_id);
    oci_bind_by_name($stmt, ":description", $description);
    
    if (oci_execute($stmt)) {
        oci_commit($conn);
        echo "<strong>SUCCESS! Maintenance request created.</strong><br>";
        echo "<a href='TenantDashboard.php#maintenance'>Back to Dashboard</a>";
    } else {
        $e = oci_error($stmt);
        echo "<strong>ERROR: " . htmlspecialchars($e['message']) . "</strong><br>";
        echo "<a href='TenantDashboard.php'>Back to Dashboard</a>";
    }
    
    oci_free_statement($stmt);
    oci_close($conn);
} else {
    echo "Invalid request method.";
}
?>