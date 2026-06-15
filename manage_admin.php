<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

$message = '';

if (isset($_POST['add_admin'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    $check = mysqli_query($conn, "SELECT * FROM admin_mast WHERE email='$email'");
    if (mysqli_num_rows($check) > 0) {
        $message = "Email already exists!";
    } else {
        $sql = "INSERT INTO admin_mast (name, email, password) VALUES ('$name', '$email', '$password')";
        if (mysqli_query($conn, $sql)) {
            $message = "Admin added successfully!";
        } else {
            $message = "Failed to add admin: " . mysqli_error($conn);
        }
    }
}

if (isset($_POST['update_admin'])) {
    $admin_id = $_POST['admin_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (!empty($password)) {
        $sql = "UPDATE admin_mast SET name='$name', email='$email', password='$password' WHERE admin_id='$admin_id'";
    } else {
        $sql = "UPDATE admin_mast SET name='$name', email='$email' WHERE admin_id='$admin_id'";
    }
    if (mysqli_query($conn, $sql)) {
        $message = "Admin updated successfully!";
    } else {
        $message = "Failed to update admin: " . mysqli_error($conn);
    }
}

if (isset($_POST['delete_admin'])) {
    $admin_id = $_POST['admin_id'];
    if ($admin_id == $_SESSION['admin_id']) {
        $message = "You cannot delete yourself!";
    } else {
        mysqli_query($conn, "DELETE FROM admin_mast WHERE admin_id='$admin_id'");
        $message = "Admin deleted successfully!";
    }
}

$result = mysqli_query($conn, "SELECT * FROM admin_mast ORDER BY admin_id");
$admins = mysqli_fetch_all($result, MYSQLI_ASSOC);
$totalAdmins = count($admins);

$edit_admin = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM admin_mast WHERE admin_id='$edit_id'");
    $edit_admin = mysqli_fetch_assoc($res);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - Veloura Fashion</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, sans-serif; background: #f0fdf4; color: #1f2937; display: flex; }
        .sidebar { width: 250px; background: #fff; height: 100vh; position: fixed; box-shadow: 0 1px 3px rgba(0,0,0,0.06); display: flex; flex-direction: column; z-index: 100; }
        .sidebar-header { padding: 22px; font-size: 1.3rem; font-weight: 700; text-align: center; color: #059669; border-bottom: 1px solid #f0f0f0; }
        .sidebar-header small { display: block; font-size: 0.7rem; font-weight: 400; color: #9ca3af; margin-top: 2px; }
        .admin-info { text-align: center; padding: 16px; border-bottom: 1px solid #f0f0f0; }
        .admin-info .name { font-weight: 600; font-size: 0.9rem; color: #1f2937; margin-top: 6px; }
        .admin-info .role { font-size: 0.75rem; color: #9ca3af; }
        .sidebar-menu { list-style: none; padding: 8px 0; flex: 1; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #4b5563; padding: 12px 22px; font-size: 0.88rem; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: #f0fdf4; color: #059669; border-left-color: #059669; }
        .sidebar-menu li a i { font-size: 1.2rem; }
        .sidebar-footer { padding: 16px 22px; border-top: 1px solid #f0f0f0; }
        .sidebar-footer a { display: flex; align-items: center; gap: 8px; text-decoration: none; color: #ef4444; font-size: 0.85rem; font-weight: 500; }
        .main-content { margin-left: 250px; flex: 1; padding: 30px; min-height: 100vh; }
        .sidebar-toggle { position: absolute; top: 18px; right: -36px; width: 28px; height: 28px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #6b7280; font-size: 18px; transition: 0.2s; z-index: 101; }
        .sidebar-toggle:hover { background: #f0fdf4; color: #059669; border-color: #059669; }
        .sidebar.collapsed { width: 60px; }
        .sidebar.collapsed .sidebar-header span, .sidebar.collapsed .sidebar-header small, .sidebar.collapsed .admin-info, .sidebar.collapsed .sidebar-menu li a span, .sidebar.collapsed .sidebar-footer span { display: none; }
        .sidebar.collapsed .sidebar-menu li a { justify-content: center; padding: 14px; }
        .sidebar.collapsed ~ .main-content { margin-left: 60px; }
        .sidebar:not(.collapsed) ~ .main-content { margin-left: 250px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
        .top-bar h1 { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; }
        .top-bar h1 span { color: #059669; }
        .top-bar h1 i { color: #059669; margin-right: 8px; }
        .message { background: #d1fae5; color: #065f46; padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-size: 0.88rem; font-weight: 500; border: 1px solid #a7f3d0; }
        .card { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); margin-bottom: 24px; }
        .card-title { font-size: 1rem; font-weight: 700; color: #1f2937; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .card-title i { color: #059669; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { font-size: 0.8rem; font-weight: 600; color: #4b5563; margin-bottom: 4px; }
        .form-group input { padding: 10px 12px; border: 1.5px solid #e5e7eb; border-radius: 8px; font-size: 0.85rem; outline: none; transition: 0.2s; background: #f9fafb; font-family: inherit; }
        .form-group input:focus { border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,0.1); background: #fff; }
        .btn { padding: 10px 24px; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #059669; color: #fff; }
        .btn-primary:hover { background: #047857; }
        .btn-sm { padding: 6px 12px; font-size: 0.78rem; }
        .btn-edit { background: #dbeafe; color: #1e40af; }
        .btn-edit:hover { background: #bfdbfe; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #fecaca; }
        .flex-row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        thead th { padding: 10px 12px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #f9fafb; color: #374151; vertical-align: middle; }
        tbody tr:hover { background: #f9fafb; }
        .back-link { display: inline-flex; align-items: center; gap: 6px; color: #6b7280; text-decoration: none; font-size: 0.85rem; font-weight: 500; margin-top: 20px; transition: 0.2s; }
        .back-link:hover { color: #059669; }
        @media (max-width: 768px) {
            .sidebar:not(.collapsed) { width: 200px; }
            .sidebar:not(.collapsed) ~ .main-content { margin-left: 200px; }
            .sidebar.collapsed ~ .main-content { margin-left: 0; }
            .main-content { padding: 16px; }
            .sidebar-toggle { right: -30px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <aside class="sidebar" id="sidebar">
        <button class="sidebar-toggle" id="sidebarToggle"><i class='bx bx-menu'></i></button>
        <div class="sidebar-header"><span>Veloura</span><small>Admin Panel</small></div>
        <div class="admin-info">
            <div class="name"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></div>
            <div class="role">Administrator</div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="admin_index.php"><i class='bx bx-grid-alt'></i><span>Dashboard</span></a></li>
            <li><a href="manage_order.php"><i class='bx bx-receipt'></i><span>Orders</span></a></li>
            <li><a href="manage_product.php"><i class='bx bx-box'></i><span>Products</span></a></li>
            <li><a href="manage_category.php"><i class='bx bx-category'></i><span>Categories</span></a></li>
            <li><a href="manage_nav_menu.php"><i class='bx bx-menu'></i><span>Nav Menus</span></a></li>
            <li><a href="manage_user.php"><i class='bx bx-group'></i><span>Users</span></a></li>
            <li><a href="manage_admin.php" class="active"><i class='bx bxs-shield'></i><span>Admins</span></a></li>
            <li><a href="manage_review.php"><i class='bx bx-star'></i><span>Reviews</span></a></li>
            <li><a href="manage_advertisement.php"><i class='bx bx-slideshow'></i><span>Hero</span></a></li>
            <li><a href="manage_report.php"><i class='bx bx-bar-chart'></i><span>Reports</span></a></li>
        </ul>
        <div class="sidebar-footer"><a href="admin_login.php?logout=true"><i class='bx bx-log-out'></i><span>Logout</span></a></div>
    </aside>

    <div class="main-content">
        <div class="top-bar">
            <h1><i class='bx bxs-shield'></i>Manage <span>Admins</span></h1>
        </div>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title"><i class='bx <?php echo $edit_admin ? 'bx-edit-alt' : 'bx-plus-circle'; ?>'></i> <?php echo $edit_admin ? 'Edit Admin' : 'Add New Admin'; ?></div>
            <form action="manage_admin.php" method="post">
                <?php if ($edit_admin): ?>
                    <input type="hidden" name="admin_id" value="<?= $edit_admin['admin_id'] ?>">
                <?php endif; ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" value="<?= $edit_admin ? htmlspecialchars($edit_admin['name']) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= $edit_admin ? htmlspecialchars($edit_admin['email']) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Password <?= $edit_admin ? '(leave blank to keep current)' : '' ?></label>
                        <input type="text" name="password" value="" <?= $edit_admin ? '' : 'required' ?>>
                    </div>
                </div>
                <button type="submit" name="<?= $edit_admin ? 'update_admin' : 'add_admin' ?>" class="btn btn-primary" style="margin-top:14px;">
                    <i class='bx <?= $edit_admin ? 'bx-check' : 'bx-plus' ?>'></i> <?= $edit_admin ? 'Update Admin' : 'Add Admin' ?>
                </button>
                <?php if ($edit_admin): ?>
                    <a href="manage_admin.php" class="btn btn-sm" style="margin-left:8px;background:#e5e7eb;color:#374151;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <div class="card-title"><i class='bx bxs-shield'></i> All Admins <span style="font-size:0.8rem;color:#9ca3af;font-weight:400;">(<?= $totalAdmins ?> total)</span></div>
            <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($admins) > 0): ?>
                        <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td><?= $admin['admin_id'] ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($admin['name']) ?></td>
                                <td><?= htmlspecialchars($admin['email']) ?></td>
                                <td>
                                    <div class="flex-row">
                                        <a href="?edit=<?= $admin['admin_id'] ?>" class="btn btn-edit btn-sm"><i class='bx bx-edit-alt'></i></a>
                                        <form action="manage_admin.php" method="post" onsubmit="return confirm('Delete this admin?');">
                                            <input type="hidden" name="admin_id" value="<?= $admin['admin_id'] ?>">
                                            <button type="submit" name="delete_admin" class="btn btn-delete btn-sm"><i class='bx bx-trash'></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;padding:30px;color:#9ca3af;">No admins found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <script>
        document.getElementById('sidebarToggle').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('sidebar').classList.toggle('collapsed');
        });
    </script>
</body>
</html>
