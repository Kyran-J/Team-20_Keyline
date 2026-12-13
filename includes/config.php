<?php

$server = "127.0.0.1,2025";
$database = "master";
$username = "SA";
$password = "Large_Scope";

try {
    $db = new PDO(
        "sqlsrv:Server=$server;Database=$database;TrustServerCertificate=yes",
        $username,
        $password
    );
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $count = $db->query("SELECT COUNT(*) FROM [Keyline].[Login]")->fetchColumn();
    //echo "Connected. Keyline.Login has " . $count . " rows.";   //Checks if the connection is successful
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}

?>