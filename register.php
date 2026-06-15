<?php
    session_start();
    include("database.php");

    $fname = $lname = $email = $password = $phone = $address = $securityque1 = $securityque2 = "";
    $fnameErr = $lnameErr = $emailErr = $passwordErr = $phoneErr = $sec1Err = $sec2Err = $regErr = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $fname = filter_input(INPUT_POST, "fname", FILTER_SANITIZE_SPECIAL_CHARS);
        $lname = filter_input(INPUT_POST, "lname", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = filter_input(INPUT_POST, "email", FILTER_SANITIZE_SPECIAL_CHARS);
        $phone = filter_input(INPUT_POST, "phone", FILTER_SANITIZE_SPECIAL_CHARS);
        $address = filter_input(INPUT_POST, "address", FILTER_SANITIZE_SPECIAL_CHARS);
        $securityque1 = filter_input(INPUT_POST, "securityque1", FILTER_SANITIZE_SPECIAL_CHARS);
        $securityque2 = filter_input(INPUT_POST, "securityque2", FILTER_SANITIZE_SPECIAL_CHARS);
        $password = filter_input(INPUT_POST, "password", FILTER_SANITIZE_SPECIAL_CHARS);

        $valid = true;
        if (empty($fname)) { $fnameErr = "First name is required"; $valid = false; }
        if (empty($email)) { $emailErr = "Email is required"; $valid = false; }
        if (empty($password)) { $passwordErr = "Password is required"; $valid = false; }
        elseif (strlen($password) < 6) { $passwordErr = "Must be at least 6 characters"; $valid = false; }
        if (empty($phone)) { $phoneErr = "Phone number is required"; $valid = false; }
        if (empty($address)) { $address = ""; }
        if (empty($securityque1)) { $sec1Err = "Please answer this question"; $valid = false; }
        if (empty($securityque2)) { $sec2Err = "Please answer this question"; $valid = false; }

        if ($valid) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO user_mast (fname, lname, email, password, phone, address, securityque1, securityque2) VALUES ('$fname', '$lname', '$email', '$password_hash', '$phone', '$address', '$securityque1', '$securityque2')";
            if (mysqli_query($conn, $sql)) {
                $user_id = mysqli_insert_id($conn);
                $_SESSION['user_id'] = $user_id;
                $_SESSION['email'] = $email;
                $_SESSION['username'] = $fname . ' ' . $lname;
                header("Location:index.php");
                exit;
            } else {
                $regErr = (strpos(mysqli_error($conn), 'Duplicate') !== false) ? "This email is already registered." : "Registration failed.";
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
    <title>Register - Veloura Fashion</title>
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
        <div class="auth-wrapper" style="max-width: 480px;">
            <div class="auth-card">
                <h1 class="title">Create Account</h1>
                <p class="subtitle">Join Veloura Fashion today</p>

                <?php if ($regErr): ?>
                    <div class="alert alert-error"><?php echo $regErr; ?></div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="fname">First Name</label>
                            <input type="text" id="fname" name="fname" class="form-control <?php echo $fnameErr ? 'error' : ''; ?>" placeholder="First" value="<?php echo htmlspecialchars($fname); ?>">
                            <?php if ($fnameErr): ?><span class="error-text"><?php echo $fnameErr; ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="lname">Last Name</label>
                            <input type="text" id="lname" name="lname" class="form-control" placeholder="Last" value="<?php echo htmlspecialchars($lname); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control <?php echo $emailErr ? 'error' : ''; ?>" placeholder="name@mail.com" value="<?php echo htmlspecialchars($email); ?>">
                        <?php if ($emailErr): ?><span class="error-text"><?php echo $emailErr; ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" id="phone" name="phone" class="form-control <?php echo $phoneErr ? 'error' : ''; ?>" placeholder="+62 812-3456-7890" value="<?php echo htmlspecialchars($phone); ?>">
                        <?php if ($phoneErr): ?><span class="error-text"><?php echo $phoneErr; ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" placeholder="Your address" style="min-height:70px; resize:vertical;"><?php echo htmlspecialchars($address); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control <?php echo $passwordErr ? 'error' : ''; ?>" placeholder="Create a strong password">
                        <?php if ($passwordErr): ?><span class="error-text"><?php echo $passwordErr; ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="securityque1">Security Question 1</label>
                        <input type="text" id="securityque1" name="securityque1" class="form-control <?php echo $sec1Err ? 'error' : ''; ?>" placeholder="In what city were you born?" value="<?php echo htmlspecialchars($securityque1); ?>">
                        <?php if ($sec1Err): ?><span class="error-text"><?php echo $sec1Err; ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="securityque2">Security Question 2</label>
                        <input type="text" id="securityque2" name="securityque2" class="form-control <?php echo $sec2Err ? 'error' : ''; ?>" placeholder="Name of your first school" value="<?php echo htmlspecialchars($securityque2); ?>">
                        <?php if ($sec2Err): ?><span class="error-text"><?php echo $sec2Err; ?></span><?php endif; ?>
                    </div>
                    <p class="terms-text">By creating an account you agree to our <a href="privacy.php">Terms & Privacy</a>.</p>
                    <button type="submit" name="submit" class="btn">Create Account</button>
                    <div class="auth-footer">
                        Already have an account? <a href="login.php">Sign in</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
