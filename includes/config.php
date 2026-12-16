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

/*
 This file was made with analysis from Claude AI, 

The original code reference I used was from this link: https://dzone.com/articles/create-a-login-system-using-php#:~:text=Step%203%3A%20Creating%20Database%20Configuration%20File

Unfortunately, the code used to connect to the database was not working, so I used Claude to help generate a better config file.
After testing the code, the code was able to connect to the database, unlike the original code that I used as a reference

 */
?>