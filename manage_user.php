<?php
session_start();
include('database.php');
if (!isset($_SESSION['admin_name'])) {
    header("Location: admin_login.php");
    exit();
}
if (isset($_POST['delete'])) {
    $user_id = $_POST['user_id'];
    $conn->query("DELETE FROM user_mast WHERE user_id='$user_id'");
    header("Location: manage_user.php");
    exit();
}
$result = $conn->query("SELECT * FROM user_mast");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Veloura Fashion</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, sans-serif; background: #f0fdf4; color: #1f2937; display: flex; }
        .sidebar { width: 250px; background: #fff; height: 100vh; position: fixed; box-shadow: 0 1px 3px rgba(0,0,0,0.06); display: flex; flex-direction: column; z-index: 100; }
        .sidebar-header { padding: 22px; font-size: 1.3rem; font-weight: 700; text-align: center; color: #059669; border-bottom: 1px solid #f0f0f0; }
        .sidebar-header small { display: block; font-size: 0.7rem; font-weight: 400; color: #9ca3af; }
        .sidebar-menu { list-style: none; padding: 8px 0; flex: 1; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #4b5563; padding: 12px 22px; font-size: 0.88rem; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: #f0fdf4; color: #059669; border-left-color: #059669; }
        .sidebar-menu li a i { font-size: 1.2rem; }
        .sidebar-footer { padding: 16px 22px; border-top: 1px solid #f0f0f0; }
        .sidebar-footer a { display: flex; align-items: center; gap: 8px; text-decoration: none; color: #ef4444; font-size: 0.85rem; font-weight: 500; }
        .main-content { margin-left: 250px; flex: 1; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .header h1 { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; }
        .header h1 span { color: #059669; }
        .card { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        thead th { padding: 12px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; }
        tbody td { padding: 12px; border-bottom: 1px solid #f9fafb; color: #374151; }
        tbody tr:hover { background: #f9fafb; }
        .btn-del { background: #fee2e2; color: #dc2626; border: none; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 0.78rem; font-weight: 600; transition: all 0.2s; }
        .btn-del:hover { background: #fecaca; }
        .back-link { display: inline-flex; align-items: center; gap: 4px; color: #059669; text-decoration: none; font-size: 0.85rem; font-weight: 500; margin-top: 16px; }
        .back-link:hover { text-decoration: underline; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 0.7rem; background: #d1fae5; color: #065f46; }
        .sidebar-toggle { position: absolute; top: 18px; right: -36px; width: 28px; height: 28px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #6b7280; font-size: 18px; transition: 0.2s; z-index: 101; }
        .sidebar-toggle:hover { background: #f0fdf4; color: #059669; border-color: #059669; }
        .sidebar.collapsed { width: 60px; }
        .sidebar.collapsed .sidebar-header span, .sidebar.collapsed .sidebar-header small, .sidebar.collapsed .admin-info, .sidebar.collapsed .sidebar-menu li a span, .sidebar.collapsed .sidebar-footer span { display: none; }
        .sidebar.collapsed .sidebar-menu li a { justify-content: center; padding: 14px; }
        .sidebar.collapsed ~ .main-content { margin-left: 60px; }
        .sidebar:not(.collapsed) ~ .main-content { margin-left: 250px; }
        @media (max-width: 768px) {
            .sidebar:not(.collapsed) { width: 200px; }
            .sidebar:not(.collapsed) ~ .main-content { margin-left: 200px; }
            .sidebar.collapsed ~ .main-content { margin-left: 0; }
            .main-content { padding: 16px; }
            .sidebar-toggle { right: -30px; }
        }
    </style>
</head>
<body>
<div class="sidebar" id="sidebar">
    <button class="sidebar-toggle" id="sidebarToggle"><i class='bx bx-menu'></i></button>
    <div class="sidebar-header">Veloura <small>Admin Panel</small></div>
    <ul class="sidebar-menu">
        <li><a href="admin_index.php"><i class='bx bx-grid-alt'></i><span>Dashboard</span></a></li>
        <li><a href="manage_order.php"><i class='bx bx-receipt'></i><span>Orders</span></a></li>
        <li><a href="manage_product.php"><i class='bx bx-box'></i><span>Products</span></a></li>
        <li><a href="manage_category.php"><i class='bx bx-category'></i><span>Categories</span></a></li>
        <li><a href="manage_nav_menu.php"><i class='bx bx-menu'></i><span>Nav Menus</span></a></li>
        <li><a href="manage_user.php" class="active"><i class='bx bx-group'></i><span>Users</span></a></li>
        <li><a href="manage_admin.php"><i class='bx bxs-shield'></i><span>Admins</span></a></li>
        <li><a href="manage_review.php"><i class='bx bx-star'></i><span>Reviews</span></a></li>
        <li><a href="manage_advertisement.php"><i class='bx bx-slideshow'></i><span>Hero</span></a></li>
        <li><a href="manage_report.php"><i class='bx bx-bar-chart'></i><span>Reports</span></a></li>
    </ul>
    <div class="sidebar-footer"><a href="logout.php"><i class='bx bx-log-out'></i> <span>Logout</span></a></div>
</div>

<div class="main-content">
    <div class="header">
        <h1><i class='bx bx-group' style="color:#059669;"></i> Manage <span>Users</span></h1>
        <span style="font-size:0.85rem; color:#9ca3af;"><?php echo $result->num_rows; ?> total users</span>
    </div>
    <div class="card">
        <table>
            <thead>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><span class="badge">#<?php echo $row['user_id']; ?></span></td>
                    <td><strong><?php echo htmlspecialchars($row['fname'] . ' ' . $row['lname']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo htmlspecialchars($row['phone'] ?? '-'); ?></td>
                    <td style="max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($row['address'] ?? '-'); ?></td>
                    <td>
                        <form method="POST" action="" onsubmit="return confirm('Delete user #<?php echo $row['user_id']; ?>?');">
                            <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                            <button type="submit" name="delete" class="btn-del"><i class='bx bx-trash'></i> Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <a href="admin_index.php" class="back-link"><i class='bx bx-arrow-back'></i> Back to Dashboard</a>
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
