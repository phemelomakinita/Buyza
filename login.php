<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Store a simple message when login fails.
$errorMessage = "";

// Handle the login form submission.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $safeEmail = $conn->real_escape_string($email);

    $userQuery = "SELECT * FROM users WHERE email = '$safeEmail'";
    $userResult = $conn->query($userQuery);

    if ($userResult && $userResult->num_rows > 0) {
        $matchedUser = $userResult->fetch_assoc();
        $userStatus = $matchedUser["status"] ?? "active";

        if ($userStatus !== "active") {
            $errorMessage = "This account is currently inactive.";
        } elseif ($password === ($matchedUser["password"] ?? "")) {
            $_SESSION["user_id"] = $matchedUser["user_id"];
            session_write_close();

            header("Location: index.php");
            exit();
        } else {
            $errorMessage = "Incorrect email or password.";
        }
    } else {
        $errorMessage = "User not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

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

        <?php if ($errorMessage !== ""): ?>
            <div class="alert alert-danger py-2">
                <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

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
