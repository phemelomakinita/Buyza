<?php
include("includes/db.php");
ini_set('session.gc_maxlifetime', 86400);
session_set_cookie_params(86400, '/', '', false, true);
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if ($password == $user['password']) {

            $_SESSION['user_id'] = $user['user_id'];

            session_write_close();

            // force fresh session + redirect
            header("Location: index.php");
            exit();
        }
    } else {
        echo "User not found";
    }
}
?>



<?php include("includes/db.php"); ?>
<!DOCTYPE html>
<html>

<head>
    <title>Login - Buyza</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: url('assets/images/bg.jpg') no-repeat center center/cover;
        }

        .overlay {
            position: fixed;
            width: 100%;
            height: 100%;
            backdrop-filter: blur(5px);
        }

        .login-box {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 350px;
            background: white;
            padding: 20px;
            border-radius: 10px;
        }
    </style>
</head>

<body>

    <div class="overlay"></div>

    <div class="login-box">
        <h3 class="text-center">Buyza Login</h3>

        <form method="POST">
            <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
            <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>

            <button class="btn btn-dark w-100">Login</button>
        </form>

        <p class="mt-2 text-center">
            <a href="register.php">Create Account</a>
        </p>
    </div>

</body>

</html>