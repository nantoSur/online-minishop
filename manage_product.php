<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

$edit_product_data = null;
$message = '';

if (isset($_POST['action'])) {
    $action = $_POST['action'];
    $name = $_POST['p_name'];
    $price = $_POST['price'];
    $del_price = $_POST['del_price'];
    $category = $_POST['cate_name'];
    $description = $_POST['description'];
    $details = $_POST['details'];
    $stock = $_POST['stock'];
    $colors = $_POST['colors'];
    $sizes = isset($_POST['sizes']) ? implode(',', $_POST['sizes']) : '';

    $img_dir = 'img/';

    function upload_image($file, $img_dir, $prefix) {
        if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK) return null;
        $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed)) return null;
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
        $destination = $img_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return $filename;
        }
        return null;
    }

    if ($action == 'add') {
        $image1 = upload_image($_FILES['p_img1'], $img_dir, 'img1');
        $image2 = upload_image($_FILES['p_img2'], $img_dir, 'img2');
        $image3 = upload_image($_FILES['p_img3'], $img_dir, 'img3');

        if (!$image1) {
            $message = "Image 1 is required!";
        } else {
            $image2 = $image2 ?: '';
            $image3 = $image3 ?: '';
            $sql = "INSERT INTO product_mast (p_name, price, del_price, cate_name, description, details, stock, sizes, colors, p_img1, p_img2, p_img3)
                    VALUES ('$name', '$price', '$del_price', '$category', '$description', '$details', '$stock', '$sizes', '$colors', '$image1', '$image2', '$image3')";
            if (mysqli_query($conn, $sql)) {
                $message = "Product added successfully!";
            } else {
                $message = "Error: " . mysqli_error($conn);
            }
        }
    }

    if ($action == 'edit') {
        $id = $_POST['p_id'];
        $existing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM product_mast WHERE p_id='$id'"));

        $image1 = upload_image($_FILES['p_img1'], $img_dir, 'img1') ?: $existing['p_img1'];
        $image2 = upload_image($_FILES['p_img2'], $img_dir, 'img2') ?: $existing['p_img2'];
        $image3 = upload_image($_FILES['p_img3'], $img_dir, 'img3') ?: $existing['p_img3'];

        $sql = "UPDATE product_mast SET p_name='$name', price='$price', del_price='$del_price', cate_name='$category', description='$description', details='$details', stock='$stock', sizes='$sizes', colors='$colors', p_img1='$image1', p_img2='$image2', p_img3='$image3' WHERE p_id='$id'";
        if (mysqli_query($conn, $sql)) {
            $message = "Product updated successfully!";
        } else {
            $message = "Error: " . mysqli_error($conn);
        }
    }

    if ($action == 'delete') {
        $id = $_POST['p_id'];
        mysqli_query($conn, "DELETE FROM product_mast WHERE p_id='$id'");
        $message = "Product deleted successfully!";
    }
}

if (isset($_POST['edit_product'])) {
    $edit_id = $_POST['p_id'];
    $res = mysqli_query($conn, "SELECT * FROM product_mast WHERE p_id='$edit_id'");
    $edit_product_data = mysqli_fetch_assoc($res);
}

$filters = [];
$params = [];

if (isset($_GET['filter_id']) && $_GET['filter_id'] !== '') {
    $filters[] = "p_id LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_id']) . "%'";
    $params['filter_id'] = $_GET['filter_id'];
}
if (isset($_GET['filter_name']) && $_GET['filter_name'] !== '') {
    $filters[] = "p_name LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_name']) . "%'";
    $params['filter_name'] = $_GET['filter_name'];
}
if (isset($_GET['filter_category']) && $_GET['filter_category'] !== '') {
    $filters[] = "cate_name LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_category']) . "%'";
    $params['filter_category'] = $_GET['filter_category'];
}
if (isset($_GET['filter_size']) && $_GET['filter_size'] !== '') {
    $filters[] = "sizes LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_size']) . "%'";
    $params['filter_size'] = $_GET['filter_size'];
}
if (isset($_GET['filter_color']) && $_GET['filter_color'] !== '') {
    $filters[] = "colors LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_color']) . "%'";
    $params['filter_color'] = $_GET['filter_color'];
}
if (isset($_GET['filter_stock_min']) && $_GET['filter_stock_min'] !== '') {
    $filters[] = "stock >= " . (int)$_GET['filter_stock_min'];
    $params['filter_stock_min'] = $_GET['filter_stock_min'];
}
if (isset($_GET['filter_stock_max']) && $_GET['filter_stock_max'] !== '') {
    $filters[] = "stock <= " . (int)$_GET['filter_stock_max'];
    $params['filter_stock_max'] = $_GET['filter_stock_max'];
}

$where = '';
if (!empty($filters)) {
    $where = 'WHERE ' . implode(' AND ', $filters);
}

$countResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM product_mast $where");
$totalProducts = mysqli_fetch_assoc($countResult)['total'] ?? 0;

$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], [10,20,50,100]) ? (int)$_GET['limit'] : 10;
$params['limit'] = $limit;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$totalPages = max(1, ceil($totalProducts / $limit));

$sort = isset($_GET['sort_stock']) ? 'ORDER BY stock ASC' : 'ORDER BY p_id';
$result = mysqli_query($conn, "SELECT * FROM product_mast $where $sort LIMIT $limit OFFSET $offset");
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);

$categoryResult = mysqli_query($conn, "SELECT * FROM category_mast");
$categories = mysqli_fetch_all($categoryResult, MYSQLI_ASSOC);

if (empty($products) && $totalProducts > 0) {
    $message = "No products on this page.";
} elseif (empty($products) && $totalProducts == 0 && !empty($filters)) {
    $message = "No products match your filters.";
}

$all_sizes = ['S', 'M', 'L', 'XL', 'XXL', 'All Size'];

function buildQueryString($extra, $params) {
    $all = array_merge($params, $extra);
    return http_build_query($all);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Veloura Fashion</title>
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
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { font-size: 0.8rem; font-weight: 600; color: #4b5563; margin-bottom: 4px; }
        .form-group input, .form-group textarea, .form-group select { padding: 10px 12px; border: 1.5px solid #e5e7eb; border-radius: 8px; font-size: 0.85rem; outline: none; transition: 0.2s; background: #f9fafb; font-family: inherit; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,0.1); background: #fff; }
        .form-group textarea { resize: vertical; min-height: 70px; }
        .form-group input[type="file"] { padding: 8px; background: #fff; cursor: pointer; }
        .form-group input[type="file"]::file-selector-button { padding: 6px 14px; border: none; border-radius: 6px; background: #059669; color: #fff; font-weight: 600; font-size: 0.78rem; cursor: pointer; margin-right: 10px; }
        .form-group input[type="file"]::file-selector-button:hover { background: #047857; }
        .size-checkboxes { display: flex; gap: 10px; flex-wrap: wrap; padding: 6px 0; }
        .size-checkboxes label { display: flex; align-items: center; gap: 6px; font-size: 0.85rem; font-weight: 500; color: #374151; cursor: pointer; padding: 6px 14px; border: 1.5px solid #e5e7eb; border-radius: 8px; transition: 0.2s; background: #f9fafb; }
        .size-checkboxes label:hover { border-color: #059669; background: #f0fdf4; }
        .size-checkboxes input:checked + span { color: #059669; font-weight: 700; }
        .size-checkboxes input:checked ~ .size-checkboxes label { border-color: #059669; background: #f0fdf4; }
        .size-checkboxes input { display: none; }
        .size-checkboxes label:has(input:checked) { border-color: #059669; background: #d1fae5; }
        .current-img { display: inline-block; margin-top: 4px; font-size: 0.78rem; color: #6b7280; }
        .current-img img { width: 48px; height: 56px; object-fit: cover; border-radius: 4px; vertical-align: middle; margin-right: 6px; }
        .btn { padding: 10px 24px; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #059669; color: #fff; }
        .btn-primary:hover { background: #047857; }
        .btn-secondary { background: #e5e7eb; color: #374151; }
        .btn-secondary:hover { background: #d1d5db; }
        .btn-sm { padding: 6px 12px; font-size: 0.78rem; }
        .btn-edit { background: #dbeafe; color: #1e40af; }
        .btn-edit:hover { background: #bfdbfe; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #fecaca; }
        .flex-row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .filter-row { display: flex; gap: 10px; align-items: center; margin-bottom: 16px; }
        .filter-row a { text-decoration: none; }
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        thead th { padding: 10px 12px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #f9fafb; color: #374151; vertical-align: middle; }
        tbody tr:hover { background: #f9fafb; }
        .img-group { display: flex; gap: 4px; }
        .img-group img { width: 48px; height: 56px; object-fit: cover; border-radius: 4px; }
        .stock-badge { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 0.75rem; font-weight: 600; }
        .stock-high { background: #d1fae5; color: #065f46; }
        .stock-low { background: #fef3c7; color: #92400e; }
        .stock-out { background: #fee2e2; color: #991b1b; }
        .color-list, .size-list { display: flex; flex-wrap: wrap; gap: 4px; }
        .color-list span, .size-list span { background: #f3f4f6; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; }
        .sidebar-toggle { position: absolute; top: 18px; right: -36px; width: 28px; height: 28px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #6b7280; font-size: 18px; transition: 0.2s; z-index: 101; }
        .filter-actions { display: flex; gap: 8px; margin-bottom: 12px; align-items: center; }
        .btn-filter { padding: 8px 18px; background: #059669; color: #fff; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-filter:hover { background: #047857; }
        .btn-clear { padding: 8px 18px; background: #fff; color: #6b7280; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 0.82rem; font-weight: 500; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-clear:hover { border-color: #ef4444; color: #ef4444; }
        .pagination { display: flex; gap: 10px; align-items: center; justify-content: space-between; margin-top: 20px; flex-wrap: wrap; }
        .pagination a, .pagination span { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; font-size: 0.82rem; font-weight: 500; text-decoration: none; color: #374151; background: #fff; border: 1px solid #e5e7eb; transition: 0.2s; }
        .pagination a:hover { border-color: #059669; color: #059669; }
        .pagination .active { background: #059669; color: #fff; border-color: #059669; }
        .pagination .disabled { opacity: 0.4; pointer-events: none; }
        .page-size { display: flex; align-items: center; gap: 6px; font-size: 0.82rem; color: #6b7280; }
        .page-size select { padding: 4px 8px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 0.8rem; outline: none; background: #fff; cursor: pointer; }
        .page-size select:focus { border-color: #059669; }
        .page-nav { display: flex; gap: 4px; align-items: center; }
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
            <li><a href="manage_product.php" class="active"><i class='bx bx-box'></i><span>Products</span></a></li>
            <li><a href="manage_category.php"><i class='bx bx-category'></i><span>Categories</span></a></li>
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
            <h1><i class='bx bxs-box'></i>Manage <span>Products</span></h1>
        </div>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title"><i class='bx <?php echo $edit_product_data ? 'bx-edit-alt' : 'bx-plus-circle'; ?>'></i> <?php echo $edit_product_data ? 'Edit Product' : 'Add New Product'; ?></div>
            <form action="manage_product.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $edit_product_data ? 'edit' : 'add'; ?>">
                <?php if ($edit_product_data): ?>
                    <input type="hidden" name="p_id" value="<?= $edit_product_data['p_id']; ?>">
                <?php endif; ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="p_name" value="<?= $edit_product_data ? htmlspecialchars($edit_product_data['p_name']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="cate_name" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['cate_name']; ?>" <?= $edit_product_data && $edit_product_data['cate_name'] == $category['cate_name'] ? 'selected' : ''; ?>>
                                    <?= $category['cate_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price (Rp)</label>
                        <input type="number" name="price" value="<?= $edit_product_data ? $edit_product_data['price'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Old Price (Rp)</label>
                        <input type="number" name="del_price" value="<?= $edit_product_data ? $edit_product_data['del_price'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Stock</label>
                        <input type="number" name="stock" value="<?= $edit_product_data ? $edit_product_data['stock'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Sizes (select multiple)</label>
                        <div class="size-checkboxes">
                            <?php
                            $selected_sizes = $edit_product_data ? explode(',', $edit_product_data['sizes'] ?? '') : [];
                            foreach ($all_sizes as $s):
                            ?>
                                <label>
                                    <input type="checkbox" name="sizes[]" value="<?= $s ?>" <?= in_array($s, $selected_sizes) ? 'checked' : '' ?>>
                                    <span><?= $s ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group full">
                        <label>Colors (comma separated, e.g. Black,White,Red)</label>
                        <input type="text" name="colors" placeholder="Black,White,Red" value="<?= $edit_product_data ? htmlspecialchars($edit_product_data['colors'] ?? '') : ''; ?>">
                    </div>
                    <div class="form-group full">
                        <label>Description</label>
                        <textarea name="description" required><?= $edit_product_data ? htmlspecialchars($edit_product_data['description']) : ''; ?></textarea>
                    </div>
                    <div class="form-group full">
                        <label>Details</label>
                        <textarea name="details" required><?= $edit_product_data ? htmlspecialchars($edit_product_data['details']) : ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Image 1 (wajib) <span style="color:#ef4444;">*</span></label>
                        <input type="file" name="p_img1" accept="image/jpeg,image/png,image/gif,image/webp" <?= $edit_product_data ? '' : 'required' ?>>
                        <?php if ($edit_product_data && $edit_product_data['p_img1']): ?>
                            <span class="current-img"><img src="img/<?= $edit_product_data['p_img1'] ?>" alt=""> <?= $edit_product_data['p_img1'] ?> (biarkan kosong jika tidak diganti)</span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Image 2 (opsional)</label>
                        <input type="file" name="p_img2" accept="image/jpeg,image/png,image/gif,image/webp">
                        <?php if ($edit_product_data && $edit_product_data['p_img2']): ?>
                            <span class="current-img"><img src="img/<?= $edit_product_data['p_img2'] ?>" alt=""> <?= $edit_product_data['p_img2'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Image 3 (opsional)</label>
                        <input type="file" name="p_img3" accept="image/jpeg,image/png,image/gif,image/webp">
                        <?php if ($edit_product_data && $edit_product_data['p_img3']): ?>
                            <span class="current-img"><img src="img/<?= $edit_product_data['p_img3'] ?>" alt=""> <?= $edit_product_data['p_img3'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex-row" style="margin-top:16px;">
                    <button type="submit" class="btn btn-primary"><i class='bx bx-save'></i> <?php echo $edit_product_data ? 'Update Product' : 'Add Product'; ?></button>
                    <?php if ($edit_product_data): ?>
                        <a href="manage_product.php" class="btn btn-secondary"><i class='bx bx-x'></i> Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-title"><i class='bx bxs-box'></i> All Products <span style="font-size:0.8rem;color:#9ca3af;font-weight:400;">(<?php echo $totalProducts; ?> total)</span></div>
            <form method="get" action="manage_product.php" id="filterForm">
                <div class="filter-actions">
                    <button type="submit" class="btn-filter"><i class='bx bx-filter'></i> Filter</button>
                    <a href="manage_product.php" class="btn-clear"><i class='bx bx-x'></i> Clear</a>
                    <a href="?sort_stock=1" class="btn btn-secondary btn-sm"><i class='bx bx-sort'></i> Low Stock</a>
                </div>
                <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th style="width:50px;">ID<br><input type="text" name="filter_id" placeholder="ID" value="<?= htmlspecialchars($_GET['filter_id'] ?? '') ?>"></th>
                            <th style="width:130px;">Image</th>
                            <th>Name<br><input type="text" name="filter_name" placeholder="Name" value="<?= htmlspecialchars($_GET['filter_name'] ?? '') ?>"></th>
                            <th style="width:110px;">Category<br><input type="text" name="filter_category" placeholder="Category" value="<?= htmlspecialchars($_GET['filter_category'] ?? '') ?>"></th>
                            <th style="width:80px;">Price</th>
                            <th style="width:80px;">Sizes<br><input type="text" name="filter_size" placeholder="Size" value="<?= htmlspecialchars($_GET['filter_size'] ?? '') ?>"></th>
                            <th style="width:90px;">Colors<br><input type="text" name="filter_color" placeholder="Color" value="<?= htmlspecialchars($_GET['filter_color'] ?? '') ?>"></th>
                            <th style="width:90px;">Stock<br><input type="number" name="filter_stock_min" placeholder="Min" value="<?= htmlspecialchars($_GET['filter_stock_min'] ?? '') ?>" style="width:44%;display:inline-block;"> <input type="number" name="filter_stock_max" placeholder="Max" value="<?= htmlspecialchars($_GET['filter_stock_max'] ?? '') ?>" style="width:44%;display:inline-block;"></th>
                            <th style="width:90px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($products) > 0): ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= $product['p_id'] ?></td>
                                    <td>
                                        <div class="img-group">
                                            <?php if ($product['p_img1']): ?><img src="img/<?= $product['p_img1'] ?>" alt=""><?php endif; ?>
                                            <?php if ($product['p_img2']): ?><img src="img/<?= $product['p_img2'] ?>" alt=""><?php endif; ?>
                                            <?php if ($product['p_img3']): ?><img src="img/<?= $product['p_img3'] ?>" alt=""><?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="font-weight:600;"><?= htmlspecialchars($product['p_name']) ?></td>
                                    <td><?= $product['cate_name'] ?></td>
                                    <td>Rp <?= number_format($product['price']) ?></td>
                                    <td>
                                        <?php if ($product['sizes']): ?>
                                            <div class="size-list">
                                                <?php foreach (explode(',', $product['sizes']) as $s): ?>
                                                    <span><?= trim($s) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color:#9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($product['colors']): ?>
                                            <div class="color-list">
                                                <?php foreach (explode(',', $product['colors']) as $c): ?>
                                                    <span><?= trim($c) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color:#9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $s = $product['stock'];
                                        if ($s > 15) echo '<span class="stock-badge stock-high">' . $s . '</span>';
                                        elseif ($s > 0) echo '<span class="stock-badge stock-low">' . $s . '</span>';
                                        else echo '<span class="stock-badge stock-out">Out</span>';
                                        ?>
                                    </td>
                                    <td>
                                        <div class="flex-row">
                                            <form action="manage_product.php" method="post">
                                                <input type="hidden" name="edit_product" value="true">
                                                <input type="hidden" name="p_id" value="<?= $product['p_id'] ?>">
                                                <button type="submit" class="btn btn-edit btn-sm"><i class='bx bx-edit-alt'></i></button>
                                            </form>
                                            <form action="manage_product.php" method="post" onsubmit="return confirm('Delete this product?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="p_id" value="<?= $product['p_id'] ?>">
                                                <button type="submit" class="btn btn-delete btn-sm"><i class='bx bx-trash'></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="9" style="text-align:center;padding:30px;color:#9ca3af;">No products found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </form>

            <div class="pagination">
                <div class="page-size">
                    <label>Show:</label>
                    <select onchange="var u=new URL(window.location); u.searchParams.set('limit',this.value); u.searchParams.set('page','1'); location.href=u.toString();">
                        <?php foreach ([10,20,50,100] as $opt): ?>
                            <option value="<?= $opt ?>" <?= $limit == $opt ? 'selected' : '' ?>><?= $opt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($totalPages > 1): ?>
                <div class="page-nav">
                    <?php if ($page > 1): ?>
                        <a href="?<?= buildQueryString(['page' => 1], $params) ?>">&laquo;</a>
                        <a href="?<?= buildQueryString(['page' => $page - 1], $params) ?>">&lsaquo;</a>
                    <?php else: ?>
                        <span class="disabled">&laquo;</span>
                        <span class="disabled">&lsaquo;</span>
                    <?php endif; ?>
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?<?= buildQueryString(['page' => $i], $params) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?= buildQueryString(['page' => $page + 1], $params) ?>">&rsaquo;</a>
                        <a href="?<?= buildQueryString(['page' => $totalPages], $params) ?>">&raquo;</a>
                    <?php else: ?>
                        <span class="disabled">&rsaquo;</span>
                        <span class="disabled">&raquo;</span>
                    <?php endif; ?>
                    <span style="font-size:0.78rem;color:#9ca3af;margin-left:8px;"><?= $page ?>/<?= $totalPages ?></span>
                </div>
                <?php endif; ?>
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
