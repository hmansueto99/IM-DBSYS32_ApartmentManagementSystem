<?php
session_start();
include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);
    $landing_url = "";
    $table = "";
    $id_column = "";

    if (empty($role)) {
        die("Please select a user type.");
    }

    switch ($role) {
        case "admin":
            $table = "ADMIN";
            $id_column = "ADMINID";
            $landing_url = "AdminDashboard.php";
            break;
        case "staff":
            $table = "STAFF";
            $id_column = "STAFFID";
            $landing_url = "StaffDashboard.php";
            break;
        case "tenant":
            $table = "TENANT";
            $id_column = "TENANTID";
            $landing_url = "TenantDashboard.php";
            break;
        default:
            die("Invalid role selected.");
    }

    $sql = "SELECT $id_column, EMAIL, PASSWORD FROM $table WHERE EMAIL = :email";
    $stmt = oci_parse($conn, $sql);
    oci_bind_by_name($stmt, ":email", $email);
    
    if (!oci_execute($stmt)) {
        $e = oci_error($stmt);
        die("Database error: " . htmlspecialchars($e['message']));
    }

    $row = oci_fetch_assoc($stmt);

    if ($row) {
        // Plain text password comparison (NOT SECURE - only for testing!)
        if ($password === $row['PASSWORD']) {
            $_SESSION['user_id'] = $row[$id_column];
            $_SESSION['email'] = $row['EMAIL'];
            $_SESSION['role'] = $role;
            $_SESSION['logged_in'] = true;

            oci_free_statement($stmt);
            oci_close($conn);

            header("Location: " . $landing_url);
            exit();
        } else {
            die("Incorrect password. <a href='login.php'>Try again</a>");
        }
    } else {
        die("Email not found in $role records. <a href='login.php'>Try again</a>");
    }

    oci_free_statement($stmt);
    oci_close($conn);
}
?>