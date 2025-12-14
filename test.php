<?php

include 'oci_connect.php';
include 'oci_queries.php';

$table = "ADMIN";
$sql = "SELECT * FROM ".$table;

$data = retrieveData($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>


<?php 

    foreach($data as $d) 
    {
        echo "FULLNAME: ".$d['FULLNAME']."<br>";
        echo "ROLE: ".$d['ROLE']."<br>";
        echo "PHONENUMBER: ".$d['PHONENUMBER']."<br>";
    }

    echo "<br>Count: ".count($data);
?>
    
</body>
</html>