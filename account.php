<?php
session_start();
include("header.php");
include("database.php");

if (!isset($_SESSION['user_id'])) {
    echo "<p style='margin-top:7%'>Please log in to view your account.</p>";
    exit();
}

$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM user_mast WHERE user_id = '$user_id'";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
} else {
    echo "User not found.";
    exit();
}
$message="";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $new_email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);

    $fname = mysqli_real_escape_string($conn, $fname);
    $lname = mysqli_real_escape_string($conn, $lname);
    $new_email = mysqli_real_escape_string($conn, $new_email);
    $phone = mysqli_real_escape_string($conn, $phone);
    $address = mysqli_real_escape_string($conn, $address);
    $password = mysqli_real_escape_string($conn, $password);
    
    $stored_password_hash = $user['password']; 

    if (password_verify($password, $stored_password_hash)) {
        $update_query = "UPDATE user_mast SET fname='$fname', lname='$lname', email='$new_email', phone='$phone', address='$address' WHERE user_id='$user_id'";
        if (mysqli_query($conn, $update_query)) {
            $message = "Account details updated successfully!";
            $result = mysqli_query($conn, $query);
            if ($result && mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
            }
        } else {
            $message = "Error updating account details.";
        }
    } else {
        $message = "Incorrect password. Please try again.";
    }
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $password = trim($_POST['password']);

    $password = mysqli_real_escape_string($conn, $password);
    $new_password = mysqli_real_escape_string($conn, $new_password);
    $confirm_password = mysqli_real_escape_string($conn, $confirm_password);

    if (password_verify($password,$user['password'])){
        
        if ($new_password === $confirm_password) {
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $update_query = "UPDATE user_mast SET password='$new_password_hash' WHERE user_id='$user_id'";
            if (mysqli_query($conn, $update_query)) {
                $message = "Password updated successfully!";
            } else {
                $message = "Error updating password.";
            }
        } else {
            $message = "Passwords do not match!";
        }
    } else {
        $message = "Old password is incorrect..!";
    }
}
?>

<section class="account-section">
    <div class="account-container">
        <div class="account-header">
            <div class="account-avatar">
                <i class='bx bx-user'></i>
            </div>
            <h1>My Account</h1>
            <p class="account-subtitle">Manage your profile and security settings</p>
        </div>

        <?php if($message): ?>
            <div class="account-alert"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="account-tabs">
            <button class="tab-btn active" onclick="switchTab('profile')" id="tab-profile">
                <i class='bx bx-user-circle'></i> Profile
            </button>
            <button class="tab-btn" onclick="switchTab('security')" id="tab-security">
                <i class='bx bx-lock-alt'></i> Security
            </button>
        </div>

        <div id="tab-profile-content" class="tab-content active">
            <div class="profile-card">
                <div class="profile-info">
                    <div class="info-row">
                        <span class="info-label">Full Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['fname'] . ' ' . $user['lname']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Phone</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Address</span>
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($user['address'] ?? '-')); ?></span>
                    </div>
                </div>
                <button class="edit-btn" onclick="switchTab('profile')"><i class='bx bx-edit-alt'></i> Edit Profile</button>
            </div>

            <div class="edit-card" id="edit-form">
                <h3><i class='bx bx-edit-alt'></i> Edit Profile</h3>
                <form method="POST" class="account-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="fname">First Name</label>
                            <input type="text" id="fname" name="fname" value="<?php echo htmlspecialchars($user['fname']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="lname">Last Name</label>
                            <input type="text" id="lname" name="lname" value="<?php echo htmlspecialchars($user['lname']); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="password">Current Password <span class="required">*</span></label>
                        <input type="password" id="password" name="password" required placeholder="Enter your current password">
                    </div>
                    <button type="submit" class="submit-btn" name="update"><i class='bx bx-save'></i> Save Changes</button>
                </form>
            </div>
        </div>

        <div id="tab-security-content" class="tab-content">
            <div class="edit-card">
                <h3><i class='bx bx-lock-alt'></i> Change Password</h3>
                <form method="POST" class="account-form">
                    <div class="form-group">
                        <label for="password">Current Password <span class="required">*</span></label>
                        <input type="password" id="password" name="password" required placeholder="Enter your current password">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password">New Password <span class="required">*</span></label>
                            <input type="password" id="new_password" name="new_password" required placeholder="Enter new password">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm new password">
                        </div>
                    </div>
                    <button type="submit" class="submit-btn" name="change_password"><i class='bx bx-check-circle'></i> Change Password</button>
                </form>
            </div>
        </div>
    </div>
</section>

<style>
.account-section {
    padding: 40px 10%;
    min-height: 70vh;
    display: flex;
    justify-content: center;
    margin-top: 80px;
}
.account-container {
    width: 100%;
    max-width: 640px;
}
.account-header {
    text-align: center;
    margin-bottom: 32px;
}
.account-avatar {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    box-shadow: 0 8px 24px rgba(5, 150, 105, 0.3);
}
.account-avatar i {
    font-size: 36px;
    color: #fff;
}
.account-header h1 {
    font-size: 28px;
    color: var(--text);
    margin-bottom: 4px;
}
.account-subtitle {
    color: var(--text-muted);
    font-size: 14px;
}
.account-alert {
    background: var(--primary-light);
    color: var(--primary-dark);
    padding: 12px 20px;
    border-radius: var(--radius-sm);
    margin-bottom: 24px;
    font-size: 14px;
    text-align: center;
    border: 1px solid var(--primary);
}
.account-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 24px;
    background: var(--card-bg);
    padding: 6px;
    border-radius: var(--radius);
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
}
.tab-btn {
    flex: 1;
    padding: 12px 20px;
    border: none;
    background: transparent;
    border-radius: var(--radius-sm);
    font-size: 14px;
    font-weight: 600;
    color: var(--text-secondary);
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.tab-btn i {
    font-size: 18px;
}
.tab-btn.active {
    background: var(--primary);
    color: #fff;
    box-shadow: 0 4px 12px rgba(5,150,105,0.3);
}
.tab-btn:hover:not(.active) {
    background: var(--primary-bg);
    color: var(--primary);
}
.tab-content {
    display: none;
}
.tab-content.active {
    display: block;
    animation: fadeIn 0.3s ease;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
.profile-card {
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
    padding: 28px;
    margin-bottom: 20px;
}
.profile-info {
    margin-bottom: 20px;
}
.info-row {
    display: flex;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid var(--border);
}
.info-row:last-child {
    border-bottom: none;
}
.info-label {
    color: var(--text-muted);
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    min-width: 100px;
}
.info-value {
    color: var(--text);
    font-size: 15px;
    font-weight: 500;
    text-align: right;
    flex: 1;
    margin-left: 16px;
}
.edit-btn {
    width: 100%;
    padding: 12px;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.edit-btn:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(5,150,105,0.3);
}
.edit-card {
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
    padding: 28px;
}
.edit-card h3 {
    font-size: 18px;
    color: var(--text);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.edit-card h3 i {
    color: var(--primary);
    font-size: 22px;
}
.account-form .form-row {
    display: flex;
    gap: 16px;
}
.account-form .form-row .form-group {
    flex: 1;
}
.account-form .form-group {
    margin-bottom: 16px;
}
.account-form label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-secondary);
    margin-bottom: 6px;
}
.account-form .required {
    color: #ef4444;
}
.account-form input,
.account-form textarea {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    font-size: 14px;
    color: var(--text);
    outline: none;
    transition: var(--transition);
    background: var(--bg);
    font-family: var(--font);
}
.account-form input:focus,
.account-form textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(5,150,105,0.1);
    background: #fff;
}
.account-form input::placeholder,
.account-form textarea::placeholder {
    color: var(--text-muted);
}
.account-form textarea {
    min-height: 80px;
    resize: vertical;
}
.submit-btn {
    width: 100%;
    padding: 12px;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-top: 8px;
}
.submit-btn:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(5,150,105,0.3);
}
</style>

<script>
function switchTab(tab) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    document.getElementById('tab-' + tab + '-content').classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');

    if (tab === 'profile') {
        document.getElementById('edit-form').style.display = 'block';
    }
}
<?php if($message): ?>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        document.querySelector('.account-alert').style.display = 'none';
    }, 5000);
});
<?php endif; ?>
</script>

<?php include("footer.php") ?>
</body>
</html>
