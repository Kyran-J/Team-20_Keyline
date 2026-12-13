<?php

$server = "localhost,2025";
$database = "Keyline_Database";
$username = "SA";
$password = "Large_Scope";

$db = new PDO(
    "sqlsrv:Server=$server;Database=$database",
    $username,
    $password
);


// Check database connection
if($db === false){
    die("Error: connection error. " . mysqli_connect_error());
}
echo "Connected successfully";

?>