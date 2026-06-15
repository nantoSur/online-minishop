<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

$edit_data = null;
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        $name = $_POST['cate_name'];
        $menu_id = !empty($_POST['menu_id']) ? (int)$_POST['menu_id'] : 'NULL';
        $sql = "INSERT INTO category_mast (cate_name, menu_id) VALUES ('$name', $menu_id)";
        mysqli_query($conn, $sql);
        $message = "Category added successfully!";
    }

    if ($action == 'edit') {
        $id = $_POST['cate_id'];
        $name = $_POST['cate_name'];
        $menu_id = !empty($_POST['menu_id']) ? (int)$_POST['menu_id'] : 'NULL';
        $sql = "UPDATE category_mast SET cate_name='$name', menu_id=$menu_id WHERE cate_id='$id'";
        mysqli_query($conn, $sql);
        $message = "Category updated successfully!";
    }

    if ($action == 'delete') {
        $id = $_POST['cate_id'];
        $sql = "DELETE FROM category_mast WHERE cate_id='$id'";
        mysqli_query($conn, $sql);
        $message = "Category deleted successfully!";
    }
}

if (isset($_POST['edit_category'])) {
    $edit_data = $_POST;
}

$nav_menus = mysqli_query($conn, "SELECT * FROM nav_menu ORDER BY sort_order");
$nav_menus_data = mysqli_fetch_all($nav_menus, MYSQLI_ASSOC);

$sql = "SELECT c.*, m.menu_name FROM category_mast c LEFT JOIN nav_menu m ON c.menu_id = m.menu_id ORDER BY c.cate_name";
$result = mysqli_query($conn, $sql);
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Veloura Fashion</title>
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
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
        .top-bar h1 { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; }
        .top-bar h1 span { color: #059669; }
        .top-bar h1 i { color: #059669; margin-right: 8px; }
        .message { background: #d1fae5; color: #065f46; padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; font-size: 0.88rem; font-weight: 500; border: 1px solid #a7f3d0; }
        .card { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); margin-bottom: 24px; }
        .card-title { font-size: 1rem; font-weight: 700; color: #1f2937; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .card-title i { color: #059669; }
        .form-row { display: flex; gap: 12px; align-items: flex-end; }
        .form-row input { flex: 1; padding: 10px 14px; border: 1.5px solid #e5e7eb; border-radius: 8px; font-size: 0.88rem; outline: none; transition: 0.2s; }
        .form-row input:focus { border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,0.1); }
        .btn { padding: 10px 22px; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #059669; color: #fff; }
        .btn-primary:hover { background: #047857; }
        .btn-secondary { background: #e5e7eb; color: #374151; }
        .btn-secondary:hover { background: #d1d5db; }
        .btn-edit { background: #dbeafe; color: #1e40af; }
        .btn-edit:hover { background: #bfdbfe; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #fecaca; }
        .btn-sm { padding: 6px 14px; font-size: 0.8rem; }
        .flex-row { display: flex; gap: 8px; align-items: center; }
        .category-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px; }
        .category-card { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; background: #f9fafb; border-radius: 10px; border: 1px solid #f0f0f0; transition: 0.2s; }
        .category-card:hover { border-color: #d1fae5; background: #f0fdf4; }
        .category-card .cat-name { font-weight: 600; font-size: 0.9rem; color: #1f2937; display: flex; align-items: center; gap: 10px; }
        .category-card .cat-name i { color: #059669; font-size: 1.1rem; }
        .category-card .cat-id { font-size: 0.72rem; color: #9ca3af; margin-left: 10px; font-weight: 400; }
        .empty-state { text-align: center; color: #9ca3af; padding: 40px; font-size: 0.9rem; }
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
            <li><a href="manage_category.php" class="active"><i class='bx bx-category'></i><span>Categories</span></a></li>
            <li><a href="manage_nav_menu.php"><i class='bx bx-menu'></i><span>Nav Menus</span></a></li>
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
            <h1><i class='bx bxs-category'></i>Manage <span>Categories</span></h1>
        </div>

        <?php if (isset($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title"><i class='bx <?php echo $edit_data ? 'bx-edit-alt' : 'bx-plus-circle'; ?>'></i> <?php echo $edit_data ? 'Edit Category' : 'Add New Category'; ?></div>
            <form action="manage_category.php" method="post">
                <input type="hidden" name="action" value="<?php echo $edit_data ? 'edit' : 'add'; ?>">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="cate_id" value="<?= $edit_data['cate_id']; ?>">
                <?php endif; ?>
                <div class="form-row">
                    <input type="text" name="cate_name" placeholder="Enter category name..." value="<?= $edit_data ? htmlspecialchars($edit_data['cate_name']) : ''; ?>" required>
                    <select name="menu_id" style="padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:0.85rem;background:#f9fafb;font-family:inherit;outline:none;min-width:140px;">
                        <option value="">— No menu —</option>
                        <?php foreach ($nav_menus_data as $nm): ?>
                            <option value="<?= $nm['menu_id'] ?>" <?= ($edit_data && ($edit_data['menu_id'] ?? '') == $nm['menu_id']) ? 'selected' : '' ?>><?= htmlspecialchars($nm['menu_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary"><i class='bx bx-save'></i> <?php echo $edit_data ? 'Update' : 'Add'; ?></button>
                    <?php if ($edit_data): ?>
                        <a href="manage_category.php" class="btn btn-secondary"><i class='bx bx-x'></i> Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-title"><i class='bx bxs-category-alt'></i> All Categories (<?php echo count($categories); ?>)</div>
            <?php if (count($categories) > 0): ?>
                <div class="category-grid">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-card">
                            <div class="cat-name">
                                <i class='bx bx-folder'></i>
                                <?= htmlspecialchars($category['cate_name']); ?>
                                <span class="cat-id">#<?= $category['cate_id'] ?></span>
                                <?php if ($category['menu_name']): ?>
                                    <span style="font-size:0.7rem;background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:8px;font-weight:500;"><?= htmlspecialchars($category['menu_name']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-row">
                                <form action="manage_category.php" method="post">
                                    <input type="hidden" name="edit_category" value="true">
                                    <input type="hidden" name="cate_id" value="<?= $category['cate_id'] ?>">
                                    <input type="hidden" name="cate_name" value="<?= htmlspecialchars($category['cate_name']) ?>">
                                    <input type="hidden" name="menu_id" value="<?= $category['menu_id'] ?>">
                                    <button type="submit" class="btn btn-edit btn-sm"><i class='bx bx-edit-alt'></i></button>
                                </form>
                                <form action="manage_category.php" method="post" onsubmit="return confirm('Delete this category?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="cate_id" value="<?= $category['cate_id'] ?>">
                                    <button type="submit" class="btn btn-delete btn-sm"><i class='bx bx-trash'></i></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><i class='bx bx-folder-open' style="font-size:2rem;display:block;margin-bottom:8px;"></i> No categories yet.</div>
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
