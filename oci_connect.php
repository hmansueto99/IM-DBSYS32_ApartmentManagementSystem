<?php
$username = "C##HAROLD";
$password = "harold123";
$connection_string = "localhost/XE";

$conn = oci_connect($username, $password, $connection_string);

if (!$conn) {
    $e = oci_error();
    die("Oracle Connection Failed: " . $e['message']);
} else {
    
}
?>
