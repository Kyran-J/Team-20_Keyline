<?php

define('DBSERVER', 'Keyline_Database'); //Database Server
define('DBUSERNAME', 'SA'); // Database username
define('DBPASSWORD', 'Large_Scope'); // Database password
define('DBNAME', 'master'); // Database name

// Connect to MYSQL database
$db = mysqli_connect(DBSERVER, DBUSERNAME, DBPASSWORD, DBNAME);

// Check database connection
if($db === false){
    die("Error: connection error. " . mysqli_connect_error());
}
echo "Connected successfully";

?>