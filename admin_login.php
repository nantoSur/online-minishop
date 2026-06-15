<?php
    session_start();
    if (isset($_GET['logout'])) {
        session_destroy();
        echo "<script>window.location='index.php';</script>";
        exit();
    }
    if (isset($_SESSION['admin_id'])) {
        header('Location: admin_index.php');
        exit;
    }
    include("database.php");

    $email = $password = "";
    $error = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $email = filter_input(INPUT_POST, "email", FILTER_SANITIZE_SPECIAL_CHARS);
        $password = filter_input(INPUT_POST, "password", FILTER_SANITIZE_SPECIAL_CHARS);

        if (!empty($email) && !empty($password)) {
            $sql = "SELECT * FROM admin_mast WHERE email = '$email'";
            $result = mysqli_query($conn, $sql);

            if (mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
                if ($password === $user["password"]) {
                    $_SESSION['admin_id'] = $user['admin_id'];
                    $_SESSION['admin_name'] = $user['name'];
                    header("location: admin_index.php");
                    exit;
                } else {
                    $error = "Incorrect password.";
                }
            } else {
                $error = "Invalid email.";
            }
        } else {
            $error = "Please enter email and password.";
        }
    }
    mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Veloura Fashion</title>
    <link rel="stylesheet" href="css/reg-login.css" type="text/css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        body { font-family: 'Inter', -apple-system, sans-serif; margin: 0; }
        .auth-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 50%, #f8fafc 100%); }
        .auth-wrapper { width: 100%; max-width: 400px; animation: fadeUp 0.5s ease-out; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .auth-card { background: #fff; border-radius: 16px; padding: 32px 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 8px 32px rgba(0,0,0,0.06); border: 1px solid rgba(5,150,105,0.08); }
        .auth-logo { text-align: center; margin-bottom: 20px; }
        .auth-logo i { font-size: 2.8rem; color: #059669; }
        .auth-logo h1 { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; margin: 6px 0 2px; }
        .auth-logo h1 span { color: #059669; }
        .auth-logo p { font-size: 0.82rem; color: #9ca3af; margin: 0; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.83rem; font-weight: 600; color: #374151; margin-bottom: 5px; display: flex; align-items: center; gap: 6px; }
        .form-group label i { color: #9ca3af; font-size: 1rem; }
        .form-control { width: 100%; padding: 11px 13px; font-size: 0.88rem; border: 1.5px solid #e5e7eb; border-radius: 10px; background: #f9fafb; transition: all 0.25s; color: #1f2937; box-sizing: border-box; font-family: inherit; }
        .form-control::placeholder { color: #9ca3af; }
        .form-control:focus { outline: none; border-color: #059669; background: #fff; box-shadow: 0 0 0 3px rgba(5,150,105,0.12); }
        .btn { width: 100%; padding: 11px; font-size: 0.92rem; font-weight: 600; color: #fff; background: #059669; border: none; border-radius: 10px; cursor: pointer; transition: all 0.25s; margin-top: 4px; font-family: inherit; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn:hover { background: #047857; transform: translateY(-1px); box-shadow: 0 4px 14px rgba(5,150,105,0.3); }
        .btn i { font-size: 1.1rem; }
        .auth-footer { text-align: center; margin-top: 18px; font-size: 0.82rem; color: #9ca3af; }
        .auth-footer a { color: #059669; font-weight: 600; text-decoration: none; }
        .auth-footer a:hover { text-decoration: underline; }
        .alert { padding: 10px 14px; border-radius: 10px; font-size: 0.84rem; margin-bottom: 16px; text-align: center; display: flex; align-items: center; gap: 8px; justify-content: center; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-error i { font-size: 1rem; }
        .divider { height: 1px; background: #f0f0f0; margin: 20px 0 12px; }
        @media (max-width: 480px) { .auth-card { padding: 24px 18px; } }
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-logo">
                    <i class='bx bxs-shield'></i>
                    <h1>Veloura <span>Admin</span></h1>
                    <p>Sign in to your admin account</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error"><i class='bx bx-error-circle'></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <div class="form-group">
                        <label><i class='bx bx-envelope'></i> Email</label>
                        <input type="email" class="form-control" name="email" placeholder="admin@example.com" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class='bx bx-lock-alt'></i> Password</label>
                        <input type="password" class="form-control" name="password" placeholder="Enter password" required>
                    </div>
                    <button type="submit" name="submit" class="btn"><i class='bx bx-log-in-circle'></i> Login</button>
                </form>

                <div class="divider"></div>

                <div class="auth-footer">
                    <a href="index.php"><i class='bx bx-arrow-back'></i> Back to Store</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
