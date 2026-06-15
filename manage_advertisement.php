<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

$message = '';

if (isset($_POST['add_ad'])) {
    $target_dir = "img/";
    $filename = basename($_FILES["ad_img"]["name"]);
    $target_file = $target_dir . $filename;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($imageFileType, $allowed)) {
        $message = "Only JPG, JPEG, PNG, GIF, WEBP files are allowed.";
    } else {
        if (move_uploaded_file($_FILES["ad_img"]["tmp_name"], $target_file)) {
            $img = mysqli_real_escape_string($conn, $filename);
            mysqli_query($conn, "INSERT INTO advertisement (ad_img) VALUES ('$img')");
            $message = "Hero image added successfully!";
        } else {
            $message = "Failed to upload image.";
        }
    }
}

if (isset($_GET['delete'])) {
    $ad_id = (int)$_GET['delete'];
    $res = mysqli_query($conn, "SELECT ad_img FROM advertisement WHERE ad_id='$ad_id'");
    $row = mysqli_fetch_assoc($res);
    if ($row) {
        $file = "img/" . $row['ad_img'];
        if (file_exists($file)) @unlink($file);
        mysqli_query($conn, "DELETE FROM advertisement WHERE ad_id='$ad_id'");
        $message = "Hero image deleted successfully!";
    }
    echo "<script>window.location='manage_advertisement.php';</script>";
    exit;
}

$result = mysqli_query($conn, "SELECT * FROM advertisement ORDER BY ad_id");
$ads = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hero - Veloura Fashion</title>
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
        .btn { padding: 10px 24px; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #059669; color: #fff; }
        .btn-primary:hover { background: #047857; }
        .btn-sm { padding: 6px 12px; font-size: 0.78rem; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #fecaca; }
        .hero-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .hero-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; transition: 0.2s; }
        .hero-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .hero-card img { width: 100%; height: 200px; object-fit: cover; display: block; }
        .hero-card .body { padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; }
        .hero-card .body .info { font-size: 0.82rem; color: #6b7280; }
        .hero-card .body .info strong { color: #1f2937; }
        .upload-area { border: 2px dashed #d1d5db; border-radius: 12px; padding: 30px; text-align: center; cursor: pointer; transition: 0.2s; background: #f9fafb; }
        .upload-area:hover { border-color: #059669; background: #f0fdf4; }
        .upload-area i { font-size: 2.5rem; color: #9ca3af; margin-bottom: 10px; }
        .upload-area p { font-size: 0.85rem; color: #6b7280; }
        .upload-area .browse { color: #059669; font-weight: 600; text-decoration: underline; }
        #preview { max-width: 100%; max-height: 200px; border-radius: 8px; margin-top: 12px; display: none; }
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
            <li><a href="manage_admin.php"><i class='bx bxs-shield'></i><span>Admins</span></a></li>
            <li><a href="manage_review.php"><i class='bx bx-star'></i><span>Reviews</span></a></li>
            <li><a href="manage_advertisement.php" class="active"><i class='bx bx-slideshow'></i><span>Hero</span></a></li>
            <li><a href="manage_report.php"><i class='bx bx-bar-chart'></i><span>Reports</span></a></li>
        </ul>
        <div class="sidebar-footer"><a href="admin_login.php?logout=true"><i class='bx bx-log-out'></i><span>Logout</span></a></div>
    </aside>

    <div class="main-content">
        <div class="top-bar">
            <h1><i class='bx bx-slideshow'></i>Manage <span>Hero Section</span></h1>
        </div>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title"><i class='bx bx-plus-circle'></i> Add Hero Image</div>
            <form action="manage_advertisement.php" method="post" enctype="multipart/form-data">
                <div class="upload-area" id="uploadArea" onclick="document.getElementById('fileInput').click()">
                    <i class='bx bx-image-add'></i>
                    <p>Drag & drop or <span class="browse">browse</span> an image</p>
                    <p style="font-size:0.75rem;color:#9ca3af;margin-top:4px;">Recommended: 1920 x 800 px, JPG/PNG/WebP</p>
                    <input type="file" name="ad_img" id="fileInput" accept="image/*" required style="display:none;" onchange="previewFile(this)">
                    <img id="preview" src="" alt="Preview">
                </div>
                <button type="submit" name="add_ad" class="btn btn-primary" style="margin-top:14px;"><i class='bx bx-upload'></i> Upload</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title"><i class='bx bx-images'></i> Hero Images <span style="font-size:0.8rem;color:#9ca3af;font-weight:400;">(<?= count($ads) ?> total)</span></div>
            <?php if (count($ads) > 0): ?>
                <div class="hero-grid">
                    <?php foreach ($ads as $ad): ?>
                        <div class="hero-card">
                            <img src="img/<?= htmlspecialchars($ad['ad_img']) ?>" alt="Hero Image">
                            <div class="body">
                                <div class="info">
                                    <strong>ID: <?= $ad['ad_id'] ?></strong><br>
                                    <?= htmlspecialchars($ad['ad_img']) ?>
                                </div>
                                <a href="?delete=<?= $ad['ad_id'] ?>" class="btn btn-delete btn-sm" onclick="return confirm('Delete this hero image?')"><i class='bx bx-trash'></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="text-align:center;padding:30px;color:#9ca3af;">No hero images yet.</p>
            <?php endif; ?>
        </div>
    </div>
    <script>
        document.getElementById('sidebarToggle').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('sidebar').classList.toggle('collapsed');
        });
        function previewFile(input) {
            const preview = document.getElementById('preview');
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        }
    </script>
</body>
</html>
