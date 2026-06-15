<?php
    session_start();
    include("database.php");

    $email = $password = "";
    $emailErr = $passwordErr = $loginErr = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $email = filter_input(INPUT_POST, "email", FILTER_SANITIZE_SPECIAL_CHARS);
        $password = filter_input(INPUT_POST, "password", FILTER_SANITIZE_SPECIAL_CHARS);

        if (empty($email)) $emailErr = "Email is required";
        if (empty($password)) $passwordErr = "Password is required";

        if (!empty($email) && !empty($password)) {
            $sql = "SELECT * FROM admin_mast WHERE email = '$email'";
            $result = mysqli_query($conn, $sql);
            if (mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
                if ($password === $user["password"]) {
                    $_SESSION['admin_id'] = $user['admin_id'];
                    $_SESSION['admin_name'] = $user['name'];
                    header("location:admin_index.php");
                    exit;
                }
            }
            $sql = "SELECT * FROM user_mast WHERE email = '$email'";
            $result = mysqli_query($conn, $sql);
            if (mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
                if (password_verify($password, $user["password"])) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['email'] = $email;
                    $_SESSION['username'] = $user['fname'] . ' ' . $user['lname'];
                    header("Location:index.php");
                    exit;
                } else {
                    $loginErr = "Incorrect password.";
                }
            } else {
                $loginErr = "No account found with this email.";
            }
        }
        mysqli_close($conn);
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Veloura Fashion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <link rel="stylesheet" href="css/reg-login.css?v=2">
</head>
<body>
    <header>
        <a href="index.php" class="logo">Veloura <span>Fashion.</span></a>
        <ul class="navbar">
            <li><a href="index.php">Home</a></li>
            <li><a href="index.php#new">New Arrival</a></li>
        </ul>
    </header>
    <div class="auth-page">
        <div class="auth-wrapper">
            <div class="auth-card">
                <h1 class="title">Welcome Back</h1>
                <p class="subtitle">Sign in to your Veloura account</p>

                <?php if ($loginErr): ?>
                    <div class="alert alert-error"><?php echo $loginErr; ?></div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="POST">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control <?php echo $emailErr ? 'error' : ''; ?>" placeholder="name@mail.com" value="<?php echo htmlspecialchars($email); ?>">
                        <?php if ($emailErr): ?><span class="error-text"><?php echo $emailErr; ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control <?php echo $passwordErr ? 'error' : ''; ?>" placeholder="Enter your password">
                        <?php if ($passwordErr): ?><span class="error-text"><?php echo $passwordErr; ?></span><?php endif; ?>
                    </div>
                    <a href="forgotpassword.php" class="forgot-link">Forgot password?</a>
                    <button type="submit" name="submit" class="btn">Sign In</button>
                    <div class="auth-footer">
                        Don't have an account? <a href="register.php">Sign up</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
