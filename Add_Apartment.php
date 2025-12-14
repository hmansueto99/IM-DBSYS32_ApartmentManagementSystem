<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $building = trim($_POST['building']);
    $unit = trim($_POST['unit']);
    $floor = trim($_POST['floor']);
    $rent = trim($_POST['rent']);
    
    $sql = "INSERT INTO Apartment (BuildingName, UnitNumber, FloorNumber, MonthlyRent) 
            VALUES (:building, :unit, :floor, :rent)";
    
    $stmt = oci_parse($conn, $sql);
    oci_bind_by_name($stmt, ":building", $building);
    oci_bind_by_name($stmt, ":unit", $unit);
    oci_bind_by_name($stmt, ":floor", $floor);
    oci_bind_by_name($stmt, ":rent", $rent);
    
    if (oci_execute($stmt)) {
        oci_commit($conn);
    }
    
    oci_free_statement($stmt);
    oci_close($conn);
    header("Location: AdminDashboard.php#apartments");
    exit();
}
?>