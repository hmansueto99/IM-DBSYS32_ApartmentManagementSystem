<?php
session_start();
include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $fullname = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');

    // Validation
    if (empty($fullname)) {
        header("Location: login.php?status=error&msg=" . urlencode("Full name is required."));
        exit;
    }

    if (empty($email)) {
        header("Location: login.php?status=error&msg=" . urlencode("Email is required."));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: login.php?status=error&msg=" . urlencode("Invalid email format."));
        exit;
    }

    if (empty($password)) {
        header("Location: login.php?status=error&msg=" . urlencode("Password is required."));
        exit;
    }

    if (empty($role)) {
        header("Location: login.php?status=error&msg=" . urlencode("Please select a role."));
        exit;
    }

    // Determine which table to insert into based on role
    $table = "";
    $id_column = "";
    $next_id = 1;

    switch ($role) {
        case "admin":
            $table = "ADMIN";
            $id_column = "ADMINID";
            break;
        case "staff":
            $table = "STAFF";
            $id_column = "STAFFID";
            break;
        case "tenant":
            $table = "TENANT";
            $id_column = "TENANTID";
            break;
        default:
            header("Location: login.php?status=error&msg=" . urlencode("Invalid role selected."));
            exit;
    }

    // Check if email already exists
    $check_sql = "SELECT EMAIL FROM $table WHERE EMAIL = :email";
    $check_stmt = oci_parse($conn, $check_sql);
    oci_bind_by_name($check_stmt, ":email", $email);
    oci_execute($check_stmt);
    
    if (oci_fetch_assoc($check_stmt)) {
        oci_free_statement($check_stmt);
        header("Location: login.php?status=error&msg=" . urlencode("Email already exists."));
        exit;
    }
    oci_free_statement($check_stmt);

    // Get the next ID
    $id_sql = "SELECT NVL(MAX($id_column), 0) + 1 AS NEXT_ID FROM $table";
    $id_stmt = oci_parse($conn, $id_sql);
    oci_execute($id_stmt);
    $id_row = oci_fetch_assoc($id_stmt);
    $next_id = $id_row['NEXT_ID'];
    oci_free_statement($id_stmt);

    // Store plain text password
    $stored_password = $password;
    $phone = "00000000000"; // Default phone number

    // Different INSERT statement for TENANT (includes MOVEINDATE)
    if ($role == "tenant") {
        $sql = "INSERT INTO $table ($id_column, FULLNAME, ROLE, EMAIL, PASSWORD, PHONENUMBER, MOVEINDATE) 
                VALUES (:id, :fullname, :role, :email, :password, :phone, SYSDATE)";
    } else {
        // For ADMIN and STAFF
        $sql = "INSERT INTO $table ($id_column, FULLNAME, ROLE, EMAIL, PASSWORD, PHONENUMBER) 
                VALUES (:id, :fullname, :role, :email, :password, :phone)";
    }

    $stmt = oci_parse($conn, $sql);
    oci_bind_by_name($stmt, ":id", $next_id);
    oci_bind_by_name($stmt, ":fullname", $fullname);
    oci_bind_by_name($stmt, ":role", $role);
    oci_bind_by_name($stmt, ":email", $email);
    oci_bind_by_name($stmt, ":password", $stored_password);
    oci_bind_by_name($stmt, ":phone", $phone);

    if (oci_execute($stmt)) {
        oci_commit($conn);
        oci_free_statement($stmt);
        oci_close($conn);
        header("Location: login.php?status=registered&msg=" . urlencode("Registration successful! Please login."));
        exit;
    } else {
        $e = oci_error($stmt);
        oci_free_statement($stmt);
        oci_close($conn);
        header("Location: login.php?status=error&msg=" . urlencode("Registration failed: " . $e['message']));
        exit;
    }
}
?>