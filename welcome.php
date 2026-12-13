<?php
// start the session
session_start();

// Check if the user is not logged in, then redirect the user to login page
if (!isset($_SESSION["userid"])) {
    header("location: login.php");
    exit;
}

$name = htmlspecialchars($_SESSION["userid"]);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Welcome <?php echo $name; ?></title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">
    </head>
    <body>
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h1>Hello, <strong><?php echo $name; ?></strong>. Welcome to demo site.</h1>
                    <p>
                        <a href="logout.php" class="btn btn-secondary btn-lg active" role="button">Log Out</a>
                    </p>
                </div>
            </div>
        </div>
    </body>
</html>