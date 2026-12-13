<?php

require_once "includes/config.php";
require_once "includes/session.php";

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error .= '<p class="text-danger">Please enter a valid email address.</p>';
    }
    if (strlen($password) < 6) {
        $error .= '<p class="text-danger">Password must have at least 6 characters.</p>';
    }
    if ($password !== $confirm_password) {
        $error .= '<p class="text-danger">Passwords did not match.</p>';
    }

    if (empty($error)) {
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM [Keyline].[Login] WHERE [Email] = ?");
            $query->execute([$email]);

            if ($query->fetchColumn() > 0) {
                $error = '<p class="text-danger">The email address is already registered!</p>';
            } else {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);

                $insert = $db->prepare("INSERT INTO [Keyline].[Login] ([Email], [Password]) VALUES (?, ?)");
                $insert->execute([$email, $password_hash]);

                $error = '<p class="text-success">Your registration was successful!</p>';
            }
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
     <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" integrity="sha384-Vkoo8x4CGsO3+Hhxv8T/Q5PaXtkKtu6ug5TOeNV6gBiFeWPGFN9MuhOf23Q9Ifjh" crossorigin="anonymous">
</head>
<body>
    
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <h2>Register</h2>
            <p>Please fill out this form to create an account</p>
            <?php echo $error; ?>
            <form action="" method="post">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <input type="submit" name="submit" class="btn btn-primary" value="Submit">
                </div>
                <p>Already have an account? <a href="login.php">Login here</a>.</p>
            </form>
        </div>
    </div>
</div>


</body>
</html>