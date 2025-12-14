<?php
session_start(); // Start session at the very top
include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);
    $landing_url = "";
    $table = "";

    if (empty($role)) {
        echo "Please select a user type.";
        exit;
    }

    // Whitelist tables to prevent SQL injection
    switch ($role) {
        case "admin":
            $table = "ADMIN";
            $landing_url = "AdminDashboard.php";
            break;
        case "staff":
            $table = "STAFF";
            $landing_url = "StaffDashboard.php";
            break;
        case "tenant":
            $table = "TENANT";
            $landing_url = "TenantDashboard.php";
            break;
        default:
            echo "Invalid role selected.";
            exit;
    }

    // Fetch user data (adjust column names to match your database)
    $sql = "SELECT ADMIN_ID, EMAIL, PASSWORD FROM $table WHERE EMAIL = :email";
    $stmt = oci_parse($conn, $sql);
    oci_bind_by_name($stmt, ":email", $email);
    oci_execute($stmt);

    $row = oci_fetch_assoc($stmt);

    if ($row) {
        if (password_verify($password, $row['PASSWORD'])) {
            // Store user info in session
            $_SESSION['user_id'] = $row['ADMIN_ID']; // Change column name based on your table
            $_SESSION['email'] = $row['EMAIL'];
            $_SESSION['role'] = $role;
            $_SESSION['logged_in'] = true;

            oci_free_statement($stmt);
            oci_close($conn);

            // Redirect to dashboard
            header("Location: " . $landing_url . "?success_msg=Successfully%20Logged%20In");
            exit();
        } else {
            echo "Incorrect password.";
        }
    } else {
        echo "Email not found in $role records.";
    }

    oci_free_statement($stmt);
    oci_close($conn);
}
?>