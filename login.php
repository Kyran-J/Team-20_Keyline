<?php

require_once "includes/config.php";
require_once "includes/session.php";

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email)) {
        $error .= '<p class="text-danger">Please enter email.</p>';
    }
    if ($password === '') {
        $error .= '<p class="text-danger">Please enter your password.</p>';
    }

    if (empty($error)) {
        try {
            $query = $db->prepare("SELECT [Email], [Password] FROM [Keyline].[Login] WHERE [Email] = ?");
            $query->execute([$email]);
            $row = $query->fetch(PDO::FETCH_ASSOC);

            if ($row && password_verify($password, $row['Password'])) {
                session_regenerate_id(true);
                $_SESSION["userid"] = $row['Email'];

                header("location: welcome.php");
                exit;
            }

            $error = '<p class="text-danger">Incorrect email or password.</p>';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = '<p class="text-danger">Something went wrong!</p>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Login</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css">
    </head>
    <body>
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h2>Login</h2>
                    <p>Please fill in your email and password.</p>
                    <form action="" method="post">
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" class="form-control" required />
                        </div>    
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <input type="submit" name="submit" class="btn btn-primary" value="Submit">
                        </div>
                        <p>Don't have an account? <a href="register.php">Register here</a>.</p>
                    </form>
                </div>
            </div>
        </div>    
    </body>
</html>