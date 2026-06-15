<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

$message = '';

if (isset($_GET['delete'])) {
    $review_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM reviews WHERE review_id='$review_id'");
    $message = "Review deleted successfully!";
    echo "<script>window.location='manage_review.php';</script>";
    exit;
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
if (!in_array($limit, [10,20,50,100])) $limit = 20;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if (!empty($_GET['filter_id'])) {
    $id = (int)$_GET['filter_id'];
    $where[] = "r.review_id='$id'";
}
if (!empty($_GET['filter_product'])) {
    $prod = mysqli_real_escape_string($conn, $_GET['filter_product']);
    $where[] = "p.p_name LIKE '%$prod%'";
}
if (!empty($_GET['filter_user'])) {
    $user = mysqli_real_escape_string($conn, $_GET['filter_user']);
    $where[] = "CONCAT(u.fname,' ',u.lname) LIKE '%$user%'";
}
if (!empty($_GET['filter_rating'])) {
    $rating = (int)$_GET['filter_rating'];
    $where[] = "r.rating='$rating'";
}
if (!empty($_GET['filter_date_from'])) {
    $from = mysqli_real_escape_string($conn, $_GET['filter_date_from']);
    $where[] = "r.created_at >= '$from'";
}
if (!empty($_GET['filter_date_to'])) {
    $to = mysqli_real_escape_string($conn, $_GET['filter_date_to'] . ' 23:59:59');
    $where[] = "r.created_at <= '$to'";
}

$whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$countResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM reviews r LEFT JOIN product_mast p ON r.p_id = p.p_id LEFT JOIN user_mast u ON r.user_id = u.user_id $whereSQL");
$totalReviews = mysqli_fetch_assoc($countResult)['total'] ?? 0;
$totalPages = max(1, ceil($totalReviews / $limit));

$query = "SELECT r.*, p.p_name, u.fname, u.lname FROM reviews r LEFT JOIN product_mast p ON r.p_id = p.p_id LEFT JOIN user_mast u ON r.user_id = u.user_id $whereSQL ORDER BY r.created_at DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);
$reviews = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews - Veloura Fashion</title>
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
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        thead th { padding: 10px 12px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; white-space: nowrap; }
        thead th input, thead th select { margin-top: 6px; padding: 6px 8px; border: 1.5px solid #e5e7eb; border-radius: 6px; font-size: 0.72rem; background: #f9fafb; width: 100%; font-family: inherit; box-sizing: border-box; }
        thead th input:focus { border-color: #059669; outline: none; background: #fff; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #f9fafb; color: #374151; vertical-align: top; }
        tbody tr:hover { background: #f9fafb; }
        .star { color: #f59e0b; }
        .star-empty { color: #d1d5db; }
        .review-text-cell { max-width: 300px; word-break: break-word; }
        .btn { padding: 7px 14px; border: none; border-radius: 8px; font-size: 0.78rem; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 5px; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #fecaca; }
        .btn-clear { background: #e5e7eb; color: #374151; }
        .btn-primary { background: #059669; color: #fff; padding: 8px 18px; font-size: 0.82rem; }
        .btn-primary:hover { background: #047857; }
        .flex-row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .pagination { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-top: 20px; }
        .pagination a { display: inline-flex; align-items: center; justify-content: center; padding: 6px 12px; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; font-size: 0.8rem; transition: 0.2s; background: #fff; }
        .pagination a:hover { border-color: #059669; color: #059669; }
        .pagination a.active { background: #059669; color: #fff; border-color: #059669; }
        .pagination .info { font-size: 0.82rem; color: #6b7280; }
        .page-size select { padding: 6px 10px; border: 1.5px solid #e5e7eb; border-radius: 6px; font-size: 0.8rem; background: #fff; cursor: pointer; }
        .filter-actions { display: flex; gap: 6px; margin-top: 6px; }
        .filter-actions button { flex: 1; }
        .badge { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; font-size: 0.72rem; font-weight: 700; background: #059669; color: #fff; }
        .badge-5 { background: #059669; }
        .badge-4 { background: #10b981; }
        .badge-3 { background: #f59e0b; }
        .badge-2 { background: #f97316; }
        .badge-1 { background: #ef4444; }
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
            <li><a href="manage_review.php" class="active"><i class='bx bx-star'></i><span>Reviews</span></a></li>
            <li><a href="manage_advertisement.php"><i class='bx bx-slideshow'></i><span>Hero</span></a></li>
            <li><a href="manage_report.php"><i class='bx bx-bar-chart'></i><span>Reports</span></a></li>
        </ul>
        <div class="sidebar-footer"><a href="admin_login.php?logout=true"><i class='bx bx-log-out'></i><span>Logout</span></a></div>
    </aside>

    <div class="main-content">
        <div class="top-bar">
            <h1><i class='bx bx-star'></i>Manage <span>Reviews</span></h1>
        </div>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <i class='bx bx-list-ul'></i> All Reviews <span style="font-size:0.8rem;color:#9ca3af;font-weight:400;">(<?= $totalReviews ?> total)</span>
                <form method="get" action="manage_review.php" style="display:flex;align-items:center;gap:6px;margin-left:auto;">
                    <button type="submit" class="btn btn-primary" style="padding:6px 14px;font-size:0.78rem;"><i class='bx bx-filter-alt'></i> Filter</button>
                    <a href="manage_review.php" class="btn btn-clear" style="padding:6px 14px;font-size:0.78rem;"><i class='bx bx-x'></i> Clear</a>
                </form>
            </div>
            <form method="get" action="manage_review.php">
                <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID <br><input type="text" name="filter_id" placeholder="ID" value="<?= htmlspecialchars($_GET['filter_id'] ?? '') ?>"></th>
                            <th>Product <br><input type="text" name="filter_product" placeholder="Product" value="<?= htmlspecialchars($_GET['filter_product'] ?? '') ?>"></th>
                            <th>User <br><input type="text" name="filter_user" placeholder="User" value="<?= htmlspecialchars($_GET['filter_user'] ?? '') ?>"></th>
                            <th>Rating <br><select name="filter_rating"><option value="">All</option><?php for($i=1;$i<=5;$i++): ?><option value="<?=$i?>" <?= ($_GET['filter_rating']??'')==$i?'selected':'' ?>><?=$i?> Star</option><?php endfor; ?></select></th>
                            <th>Review</th>
                            <th>Date <br>
                                <input type="date" name="filter_date_from" placeholder="From" value="<?= htmlspecialchars($_GET['filter_date_from'] ?? '') ?>" style="margin-bottom:3px;">
                                <input type="date" name="filter_date_to" placeholder="To" value="<?= htmlspecialchars($_GET['filter_date_to'] ?? '') ?>">
                            </th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($reviews) > 0): ?>
                            <?php foreach ($reviews as $r): ?>
                                <tr>
                                    <td><?= $r['review_id'] ?></td>
                                    <td><a href="detail.php?p_id=<?= $r['p_id'] ?>" style="color:#059669;text-decoration:none;font-weight:500;"><?= htmlspecialchars($r['p_name'] ?? 'Product #'.$r['p_id']) ?></a></td>
                                    <td><?= htmlspecialchars(($r['fname'] ?? '') . ' ' . ($r['lname'] ?? '')) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $r['rating'] ?>"><?= $r['rating'] ?></span>
                                        <?php for($i=1;$i<=5;$i++): ?>
                                            <span class="<?= $i <= $r['rating'] ? 'star' : 'star-empty' ?>">★</span>
                                        <?php endfor; ?>
                                    </td>
                                    <td class="review-text-cell"><?= nl2br(htmlspecialchars($r['review_text'] ?? '')) ?></td>
                                    <td style="white-space:nowrap;"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <div class="flex-row">
                                            <a href="manage_review.php?delete=<?= $r['review_id'] ?>" class="btn btn-delete" onclick="return confirm('Delete this review?')"><i class='bx bx-trash'></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;padding:30px;color:#9ca3af;">No reviews found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </form>

            <div class="pagination">
                <div class="flex-row">
                    <div class="page-size">
                        <select name="limit" onchange="window.location='?limit='+this.value+'&<?= http_build_query(array_merge($_GET, ['limit'=>null])) ?>'">
                            <?php foreach([10,20,50,100] as $l): ?>
                                <option value="<?=$l?>" <?= $limit==$l?'selected':'' ?>><?=$l?> per page</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <span class="info">Showing <?= min($offset+1, $totalReviews) ?>–<?= min($offset+$limit, $totalReviews) ?> of <?= $totalReviews ?></span>
                </div>
                <div class="flex-row">
                    <?php if ($page > 1): ?>
                        <a href="?page=1&limit=<?=$limit?>&<?= http_build_query(array_merge($_GET, ['page'=>null, 'limit'=>null])) ?>"><i class='bx bx-chevrons-left'></i></a>
                        <a href="?page=<?=$page-1?>&limit=<?=$limit?>&<?= http_build_query(array_merge($_GET, ['page'=>null, 'limit'=>null])) ?>"><i class='bx bx-chevron-left'></i></a>
                    <?php endif; ?>
                    <?php
                    $range = range(max(1, $page-2), min($totalPages, $page+2));
                    foreach ($range as $p):
                    ?>
                        <a href="?page=<?=$p?>&limit=<?=$limit?>&<?= http_build_query(array_merge($_GET, ['page'=>null, 'limit'=>null])) ?>" class="<?= $p==$page?'active':'' ?>"><?=$p?></a>
                    <?php endforeach; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?=$page+1?>&limit=<?=$limit?>&<?= http_build_query(array_merge($_GET, ['page'=>null, 'limit'=>null])) ?>"><i class='bx bx-chevron-right'></i></a>
                        <a href="?page=<?=$totalPages?>&limit=<?=$limit?>&<?= http_build_query(array_merge($_GET, ['page'=>null, 'limit'=>null])) ?>"><i class='bx bx-chevrons-right'></i></a>
                    <?php endif; ?>
                </div>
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
