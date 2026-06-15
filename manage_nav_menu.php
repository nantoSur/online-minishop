<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

$message = '';

if (isset($_POST['add_menu'])) {
    $name = mysqli_real_escape_string($conn, $_POST['menu_name']);
    $sort = (int)$_POST['sort_order'];
    mysqli_query($conn, "INSERT INTO nav_menu (menu_name, sort_order) VALUES ('$name', '$sort')");
    $message = "Menu added successfully!";
}

if (isset($_POST['update_menu'])) {
    $id = (int)$_POST['menu_id'];
    $name = mysqli_real_escape_string($conn, $_POST['menu_name']);
    $sort = (int)$_POST['sort_order'];
    mysqli_query($conn, "UPDATE nav_menu SET menu_name='$name', sort_order='$sort' WHERE menu_id='$id'");
    $message = "Menu updated successfully!";
}

if (isset($_POST['delete_menu'])) {
    $id = (int)$_POST['menu_id'];
    mysqli_query($conn, "UPDATE category_mast SET menu_id=NULL WHERE menu_id='$id'");
    mysqli_query($conn, "DELETE FROM nav_menu WHERE menu_id='$id'");
    $message = "Menu deleted successfully!";
}

$menus = mysqli_query($conn, "SELECT m.*, (SELECT COUNT(*) FROM category_mast WHERE menu_id=m.menu_id) as cat_count FROM nav_menu m ORDER BY m.sort_order");
$menus_data = mysqli_fetch_all($menus, MYSQLI_ASSOC);

$edit_menu = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $r = mysqli_query($conn, "SELECT * FROM nav_menu WHERE menu_id='$id'");
    $edit_menu = mysqli_fetch_assoc($r);
}

$unassigned = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM category_mast WHERE menu_id IS NULL OR menu_id = 0");
$unassigned_cnt = mysqli_fetch_assoc($unassigned)['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Nav Menus - Veloura Fashion</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, sans-serif; background: #f0fdf4; color: #1f2937; display: flex; }
        .sidebar { width: 250px; background: #fff; height: 100vh; position: fixed; box-shadow: 0 1px 3px rgba(0,0,0,0.06); display: flex; flex-direction: column; z-index: 100; transition: width 0.3s ease; }
        .sidebar-header { padding: 22px; font-size: 1.3rem; font-weight: 700; text-align: center; color: #059669; border-bottom: 1px solid #f0f0f0; white-space: nowrap; overflow: hidden; }
        .sidebar-header small { display: block; font-size: 0.7rem; font-weight: 400; color: #9ca3af; margin-top: 2px; }
        .admin-info { text-align: center; padding: 16px; border-bottom: 1px solid #f0f0f0; white-space: nowrap; overflow: hidden; }
        .admin-info .name { font-weight: 600; font-size: 0.9rem; color: #1f2937; margin-top: 6px; }
        .admin-info .role { font-size: 0.75rem; color: #9ca3af; }
        .sidebar-menu { list-style: none; padding: 8px 0; flex: 1; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #4b5563; padding: 12px 22px; font-size: 0.88rem; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: #f0fdf4; color: #059669; border-left-color: #059669; }
        .sidebar-menu li a i { font-size: 1.2rem; min-width: 24px; }
        .sidebar-footer { padding: 16px 22px; border-top: 1px solid #f0f0f0; white-space: nowrap; overflow: hidden; }
        .sidebar-footer a { display: flex; align-items: center; gap: 8px; text-decoration: none; color: #ef4444; font-size: 0.85rem; font-weight: 500; }
        .main-content { margin-left: 250px; flex: 1; padding: 30px; min-height: 100vh; transition: margin-left 0.3s ease; }
        .sidebar-toggle { position: absolute; top: 18px; right: -36px; width: 28px; height: 28px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #6b7280; font-size: 18px; transition: 0.2s; z-index: 101; }
        .sidebar-toggle:hover { background: #f0fdf4; color: #059669; border-color: #059669; }
        .sidebar.collapsed { width: 60px; }
        .sidebar.collapsed .sidebar-header span, .sidebar.collapsed .sidebar-header small, .sidebar.collapsed .admin-info, .sidebar.collapsed .sidebar-menu li a span, .sidebar.collapsed .sidebar-footer span { display: none; }
        .sidebar.collapsed .sidebar-menu li a { justify-content: center; padding: 14px; }
        .sidebar.collapsed ~ .main-content { margin-left: 60px; }
        @media (max-width: 768px) {
            .sidebar:not(.collapsed) { width: 200px; }
            .sidebar:not(.collapsed) ~ .main-content { margin-left: 200px; }
            .sidebar.collapsed ~ .main-content { margin-left: 0; }
            .main-content { padding: 16px; }
            .sidebar-toggle { right: -30px; }
        }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
        .top-bar h1 { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; }
        .top-bar h1 span { color: #059669; }
        .top-bar h1 i { color: #059669; margin-right: 8px; }
        .message { background: #d1fae5; color: #065f46; padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-size: 0.88rem; font-weight: 500; border: 1px solid #a7f3d0; }
        .card { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); margin-bottom: 24px; }
        .card-title { font-size: 1rem; font-weight: 700; color: #1f2937; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .card-title i { color: #059669; }
        .form-grid { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 0.78rem; font-weight: 600; color: #4b5563; margin-bottom: 4px; }
        .form-group input, .form-group select { padding: 9px 12px; border: 1.5px solid #e5e7eb; border-radius: 8px; font-size: 0.85rem; outline: none; transition: 0.2s; background: #f9fafb; font-family: inherit; }
        .form-group input:focus, .form-group select:focus { border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,0.1); background: #fff; }
        .form-group input { min-width: 200px; }
        .form-group input[type=number] { min-width: 80px; }
        .btn { padding: 9px 20px; border: none; border-radius: 8px; font-size: 0.83rem; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #059669; color: #fff; }
        .btn-primary:hover { background: #047857; }
        .btn-sm { padding: 6px 12px; font-size: 0.78rem; }
        .btn-edit { background: #dbeafe; color: #1e40af; }
        .btn-edit:hover { background: #bfdbfe; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #fecaca; }
        .btn-warning { background: #fef3c7; color: #92400e; }
        .btn-warning:hover { background: #fde68a; }
        .flex-row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 14px; }
        .menu-card { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px; transition: 0.2s; }
        .menu-card:hover { border-color: #d1fae5; }
        .menu-card .menu-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .menu-card .menu-name { font-weight: 700; font-size: 1rem; color: #1f2937; display: flex; align-items: center; gap: 8px; }
        .menu-card .menu-name i { color: #059669; }
        .menu-card .badge { background: #059669; color: #fff; padding: 2px 10px; border-radius: 12px; font-size: 0.72rem; font-weight: 600; }
        .menu-card .badge-zero { background: #e5e7eb; color: #6b7280; }
        .menu-card .cat-list { margin-top: 8px; }
        .menu-card .cat-list li { font-size: 0.82rem; color: #4b5563; padding: 4px 0 4px 20px; list-style: none; position: relative; }
        .menu-card .cat-list li::before { content: '›'; position: absolute; left: 4px; color: #059669; font-weight: 700; }
        .menu-card .actions { margin-top: 12px; padding-top: 10px; border-top: 1px solid #e5e7eb; display: flex; gap: 6px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        thead th { padding: 10px 12px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #f9fafb; color: #374151; }
        tbody tr:hover { background: #f9fafb; }
        .empty-state { text-align: center; color: #9ca3af; padding: 30px; }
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
            <li><a href="manage_nav_menu.php" class="active"><i class='bx bx-menu'></i><span>Nav Menus</span></a></li>
            <li><a href="manage_user.php"><i class='bx bx-group'></i><span>Users</span></a></li>
            <li><a href="manage_admin.php"><i class='bx bxs-shield'></i><span>Admins</span></a></li>
            <li><a href="manage_review.php"><i class='bx bx-star'></i><span>Reviews</span></a></li>
            <li><a href="manage_advertisement.php"><i class='bx bx-slideshow'></i><span>Hero</span></a></li>
            <li><a href="manage_report.php"><i class='bx bx-bar-chart'></i><span>Reports</span></a></li>
        </ul>
        <div class="sidebar-footer"><a href="admin_login.php?logout=true"><i class='bx bx-log-out'></i><span>Logout</span></a></div>
    </aside>

    <div class="main-content">
        <div class="top-bar">
            <h1><i class='bx bx-menu'></i>Manage <span>Nav Menus</span></h1>
        </div>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title"><i class='bx <?= $edit_menu ? 'bx-edit-alt' : 'bx-plus-circle' ?>'></i> <?= $edit_menu ? 'Edit Menu' : 'Add New Menu' ?></div>
            <form action="manage_nav_menu.php" method="post">
                <?php if ($edit_menu): ?>
                    <input type="hidden" name="menu_id" value="<?= $edit_menu['menu_id'] ?>">
                <?php endif; ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Menu Name</label>
                        <input type="text" name="menu_name" placeholder="e.g. Women, Men, Accessories" value="<?= $edit_menu ? htmlspecialchars($edit_menu['menu_name']) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" min="0" value="<?= $edit_menu ? $edit_menu['sort_order'] : '0' ?>">
                    </div>
                    <button type="submit" name="<?= $edit_menu ? 'update_menu' : 'add_menu' ?>" class="btn btn-primary"><i class='bx bx-save'></i> <?= $edit_menu ? 'Update' : 'Add' ?></button>
                    <?php if ($edit_menu): ?>
                        <a href="manage_nav_menu.php" class="btn btn-sm" style="background:#e5e7eb;color:#374151;"><i class='bx bx-x'></i> Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-title" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <i class='bx bx-list-ul'></i> Navigation Menus
                <?php if ($unassigned_cnt > 0): ?>
                    <a href="manage_category.php" class="btn btn-warning btn-sm" style="margin-left:auto;"><i class='bx bx-folder-open'></i> <?= $unassigned_cnt ?> unassigned categories</a>
                <?php endif; ?>
            </div>
            <?php if (count($menus_data) > 0): ?>
                <div class="menu-grid">
                    <?php foreach ($menus_data as $m): ?>
                        <?php
                            $cats = mysqli_query($conn, "SELECT * FROM category_mast WHERE menu_id='{$m['menu_id']}' ORDER BY cate_name");
                            $cat_list = mysqli_fetch_all($cats, MYSQLI_ASSOC);
                        ?>
                        <div class="menu-card">
                            <div class="menu-header">
                                <div class="menu-name"><i class='bx bx-menu-alt-right'></i> <?= htmlspecialchars($m['menu_name']) ?></div>
                                <span class="badge <?= $m['cat_count'] == 0 ? 'badge-zero' : '' ?>"><?= $m['cat_count'] ?> cats</span>
                            </div>
                            <?php if (count($cat_list) > 0): ?>
                                <ul class="cat-list">
                                    <?php foreach ($cat_list as $c): ?>
                                        <li><?= htmlspecialchars($c['cate_name']) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div style="font-size:0.8rem;color:#9ca3af;padding:6px 0;">No categories assigned</div>
                            <?php endif; ?>
                            <div class="actions">
                                <a href="?edit=<?= $m['menu_id'] ?>" class="btn btn-edit btn-sm"><i class='bx bx-edit-alt'></i> Edit</a>
                                <form action="manage_nav_menu.php" method="post" onsubmit="return confirm('Delete menu &quot;<?= htmlspecialchars($m['menu_name'], ENT_QUOTES) ?>&quot;? Categories will be unassigned.');" style="display:inline;">
                                    <input type="hidden" name="menu_id" value="<?= $m['menu_id'] ?>">
                                    <button type="submit" name="delete_menu" class="btn btn-delete btn-sm"><i class='bx bx-trash'></i> Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><i class='bx bx-menu' style="font-size:2rem;display:block;margin-bottom:8px;"></i> No menus yet. Create one above.</div>
            <?php endif; ?>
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
