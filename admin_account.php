<?php
session_start();
include("database.php");
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$query = "SELECT * FROM admin_mast WHERE admin_id = '$admin_id'";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $admin = mysqli_fetch_assoc($result);
} else {
    echo "Admin not found.";
    exit();
}
$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    $name = trim($_POST['name']);
    $new_email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $name = mysqli_real_escape_string($conn, $name);
    $new_email = mysqli_real_escape_string($conn, $new_email);
    $password = mysqli_real_escape_string($conn, $password);
    if ($password === $admin['password']) {
        $update_query = "UPDATE admin_mast SET name='$name', email='$new_email' WHERE admin_id='$admin_id'";
        if (mysqli_query($conn, $update_query)) {
            $message = "Account details updated successfully!";
            $result = mysqli_query($conn, $query);
            if ($result && mysqli_num_rows($result) > 0) {
                $admin = mysqli_fetch_assoc($result);
            }
        } else {
            $message = "Error updating account details.";
        }
    } else {
        $message = "Incorrect password. Please try again.";
    }
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $password = trim($_POST['password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $password = mysqli_real_escape_string($conn, $password);
    $new_password = mysqli_real_escape_string($conn, $new_password);
    $confirm_password = mysqli_real_escape_string($conn, $confirm_password);
    if ($password === $admin['password']) {
        if ($new_password === $confirm_password) {
            $update_query = "UPDATE admin_mast SET password='$new_password' WHERE admin_id='$admin_id'";
            if (mysqli_query($conn, $update_query)) {
                $message = "Password updated successfully!";
            } else {
                $message = "Error updating password.";
            }
        } else {
            $message = "New passwords do not match!";
        }
    } else {
        $message = "Incorrect current password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Account</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .sec {
            position: relative;
            max-width: 420px;
            border: 1px solid gainsboro;
            margin: auto;
            border-radius: 13px;
            padding: 1rem 2rem;
            background: #FFFFFF;
            box-shadow: 0px 187px 75px rgba(0, 0, 0, 0.01), 
                        0px 105px 63px rgba(0, 0, 0, 0.05), 
                        0px 47px 47px rgba(0, 0, 0, 0.09), 
                        0px 12px 26px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .form-section {
            display: none;
        }
        .btn {
            display: inline-block;
            width: auto;
            height: 30px;
            background-color: #0066ff;
            border-radius: 7px;
            color: #ffffff;
            font-size: 16px;
            cursor: pointer;
            padding: 6px 16px;
            padding-bottom: 28px;
            margin: 1rem 8px; 
            border: none;
            text-align: center;
        }
        .btn:hover {
            background-color: #005ce6;
            font-size: 16.3px;
        }
        .email-pass, .ipt, .ipt1 {
            width: 90%;
            height: 30px;
            margin-bottom: 1rem;
            padding: 0.5rem;
            border: 1px solid #dcdcdc;
            border-radius: 4px;
            font-size: 14px;
            outline: none;
        }
    </style>
</head>
<body style="margin-top: 10%;">
    <header>
        <h2>Your Account</h2>
        <nav>
            <a href="admin_index.php">Home</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <div class="container">
        <section class="sec">
            <h2>Your Information</h2><br>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($admin['name']); ?></p><br>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($admin['email']); ?></p><br>
            <p><strong>Password:</strong> <?php echo str_repeat('*', strlen($admin['password'])); ?></p><br>

            <button class="btn" onclick="toggleForm('update-info-form')">Update Info</button>
            <button class="btn" onclick="toggleForm('change-password-form')">Change Password</button>

            <form method="POST" id="update-info-form" class="form-section">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" class="ipt" value="<?php echo htmlspecialchars($admin['name']); ?>" required><br>
                <label for="email">New Email:</label>
                <input type="email" id="email" name="email" class="email-pass" value="<?php echo htmlspecialchars($admin['email']); ?>" required><br>
                <label for="password">Current Password:</label>
                <input type="password" id="password" class="email-pass" name="password" required><br>
                <button type="submit" class="btn" name="update">Update</button>
            </form>

            <form method="POST" id="change-password-form" class="form-section">
                <label for="password">Current Password:</label>
                <input type="password" id="password" class="email-pass" name="password" required><br>
                <label for="new_password">New Password:</label>
                <input type="password" id="new_password" class="ipt" name="new_password" required><br>
                <label for="confirm_password">Confirm New Password:</label>
                <input type="password" id="confirm_password" class="ipt" name="confirm_password" required><br>
                <button type="submit" class="btn" name="change_password">Change Password</button>
            </form>
        </section>
    </div>
    <?php
    if ($message) {
        echo "<script type='text/javascript'>alert('$message');</script>";
    }
    ?>
    <script>
        function toggleForm(formId) {
            var form = document.getElementById(formId);
            if (form.style.display === "none" || form.style.display === "") {
                form.style.display = "block";
            } else {
                form.style.display = "none";
            }
        }
    </script>
</body>
</html>
