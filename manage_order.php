<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

if (isset($_POST['update_order'])) {
    $order_id = $_POST['order_id'];
    $order_status = $_POST['order_status'];

    $sql = "UPDATE order_mast SET order_status = '$order_status' WHERE order_id = '$order_id'";
    if (mysqli_query($conn, $sql)) {
        $msg = "Order status updated successfully!";
    } else {
        $msg = "Failed to update order status!";
    }
}

$filters = [];
$params = [];

if (isset($_GET['filter_order_id']) && $_GET['filter_order_id'] !== '') {
    $filters[] = "o.order_id LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_order_id']) . "%'";
    $params['filter_order_id'] = $_GET['filter_order_id'];
}
if (isset($_GET['filter_user_id']) && $_GET['filter_user_id'] !== '') {
    $filters[] = "o.user_id LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_user_id']) . "%'";
    $params['filter_user_id'] = $_GET['filter_user_id'];
}
if (isset($_GET['filter_product']) && $_GET['filter_product'] !== '') {
    $fp = mysqli_real_escape_string($conn, $_GET['filter_product']);
    $filters[] = "o.order_id IN (SELECT DISTINCT d2.order_id FROM order_detail d2 JOIN product_mast p2 ON d2.p_id = p2.p_id WHERE p2.p_name LIKE '%$fp%')";
    $params['filter_product'] = $_GET['filter_product'];
}
if (isset($_GET['filter_size']) && $_GET['filter_size'] !== '') {
    $fs = mysqli_real_escape_string($conn, $_GET['filter_size']);
    $filters[] = "o.order_id IN (SELECT DISTINCT d2.order_id FROM order_detail d2 WHERE d2.size LIKE '%$fs%')";
    $params['filter_size'] = $_GET['filter_size'];
}
if (isset($_GET['filter_color']) && $_GET['filter_color'] !== '') {
    $fc = mysqli_real_escape_string($conn, $_GET['filter_color']);
    $filters[] = "o.order_id IN (SELECT DISTINCT d2.order_id FROM order_detail d2 WHERE d2.color LIKE '%$fc%')";
    $params['filter_color'] = $_GET['filter_color'];
}
if (isset($_GET['filter_message']) && $_GET['filter_message'] !== '') {
    $fm = mysqli_real_escape_string($conn, $_GET['filter_message']);
    $filters[] = "o.order_id IN (SELECT DISTINCT d2.order_id FROM order_detail d2 WHERE d2.message LIKE '%$fm%')";
    $params['filter_message'] = $_GET['filter_message'];
}
if (isset($_GET['filter_date_from']) && $_GET['filter_date_from'] !== '') {
    $filters[] = "o.order_date >= '" . mysqli_real_escape_string($conn, $_GET['filter_date_from']) . "'";
    $params['filter_date_from'] = $_GET['filter_date_from'];
}
if (isset($_GET['filter_date_to']) && $_GET['filter_date_to'] !== '') {
    $filters[] = "o.order_date <= '" . mysqli_real_escape_string($conn, $_GET['filter_date_to']) . " 23:59:59'";
    $params['filter_date_to'] = $_GET['filter_date_to'];
}
if (isset($_GET['filter_payment']) && $_GET['filter_payment'] !== '') {
    $filters[] = "bm.payment_method LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_payment']) . "%'";
    $params['filter_payment'] = $_GET['filter_payment'];
}
if (isset($_GET['filter_status']) && $_GET['filter_status'] !== '') {
    $filters[] = "o.order_status LIKE '%" . mysqli_real_escape_string($conn, $_GET['filter_status']) . "%'";
    $params['filter_status'] = $_GET['filter_status'];
}

$where = '';
if (!empty($filters)) {
    $where = 'WHERE ' . implode(' AND ', $filters);
}

$countSql = "SELECT COUNT(DISTINCT o.order_id) as total
             FROM order_mast o
             JOIN order_detail d ON o.order_id = d.order_id
             JOIN product_mast p ON d.p_id = p.p_id
             JOIN bill_mast bm ON d.bill_id = bm.bill_id
             $where";
$countResult = mysqli_query($conn, $countSql);
$totalOrders = mysqli_fetch_assoc($countResult)['total'];

$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], [10,20,50,100]) ? (int)$_GET['limit'] : 10;
$params['limit'] = $limit;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$totalPages = ceil($totalOrders / $limit);

$orderSql = "SELECT o.order_id, o.user_id, o.order_date, o.order_status,
                    SUM(d.quantity * d.price) AS total_amount,
                    GROUP_CONCAT(DISTINCT p.p_name SEPARATOR '<br>') AS product_names,
                    GROUP_CONCAT(DISTINCT d.size SEPARATOR ', ') AS product_sizes,
                    GROUP_CONCAT(DISTINCT d.color SEPARATOR ', ') AS product_colors,
                    GROUP_CONCAT(DISTINCT d.message SEPARATOR ' | ') AS product_messages,
                    bm.payment_method, bm.payment_proof
             FROM order_mast o
             JOIN order_detail d ON o.order_id = d.order_id
             JOIN product_mast p ON d.p_id = p.p_id
             JOIN bill_mast bm ON d.bill_id = bm.bill_id
             $where
             GROUP BY o.order_id
             ORDER BY
               CASE WHEN o.order_status IN ('Completed','Cancelled','Returned') THEN 1 ELSE 0 END ASC,
               o.order_date ASC
             LIMIT $limit OFFSET $offset";
$orderResult = mysqli_query($conn, $orderSql);
$orders = mysqli_fetch_all($orderResult, MYSQLI_ASSOC);

if (empty($orders) && $totalOrders > 0) {
    $msg = "No orders on this page.";
} elseif (empty($orders) && $totalOrders == 0) {
    $msg = "No orders found.";
}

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
    <title>Manage Orders - Veloura Fashion</title>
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
        .card { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); }
        .card-title { font-size: 1rem; font-weight: 700; color: #1f2937; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .card-title i { color: #059669; }
        .filter-bar { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; align-items: center; }
        .filter-bar a { color: #6b7280; font-size: 0.82rem; }
        .filter-bar a:hover { color: #059669; }
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        thead th { padding: 6px 8px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; vertical-align: top; }
        thead th input { width: 100%; padding: 4px 6px; border: 1px solid #e5e7eb; border-radius: 4px; font-size: 0.72rem; margin-top: 4px; outline: none; font-family: inherit; box-sizing: border-box; }
        thead th input:focus { border-color: #059669; }
        tbody td { padding: 8px; border-bottom: 1px solid #f9fafb; color: #374151; vertical-align: top; }
        tbody tr:hover { background: #f9fafb; }
        .status-badge { display: inline-block; padding: 3px 12px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
        .status-Completed, .status-Paid { background: #d1fae5; color: #065f46; }
        .status-Processing { background: #dbeafe; color: #1e40af; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Cancelled { background: #fee2e2; color: #991b1b; }
        .status-Returned { background: #fce7f3; color: #9d174d; }
        .status-Awaiting-Payment { background: #fef3c7; color: #92400e; }
        .status-Payment-Submitted { background: #dbeafe; color: #1e40af; }
        select { padding: 6px 10px; border: 1.5px solid #e5e7eb; border-radius: 6px; font-size: 0.78rem; outline: none; background: #fff; cursor: pointer; }
        select:focus { border-color: #059669; }
        .btn-update { padding: 6px 14px; background: #059669; color: #fff; border: none; border-radius: 6px; font-size: 0.75rem; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-update:hover { background: #047857; }
        .proof-link { color: #059669; text-decoration: none; font-weight: 600; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 4px; }
        .proof-link:hover { text-decoration: underline; }
        .no-proof { color: #9ca3af; font-size: 0.78rem; }
        .prod-detail { font-size: 0.78rem; line-height: 1.5; }
        .prod-detail .prod-row { margin-bottom: 2px; }
        .prod-detail .prod-label { color: #9ca3af; }
        .msg-cell { max-width: 160px; white-space: normal; font-size: 0.75rem; color: #6b7280; }
        .back-link { display: inline-flex; align-items: center; gap: 6px; color: #6b7280; text-decoration: none; font-size: 0.85rem; font-weight: 500; margin-top: 20px; transition: 0.2s; }
        .back-link:hover { color: #059669; }
        .pagination a, .pagination span { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; font-size: 0.82rem; font-weight: 500; text-decoration: none; color: #374151; background: #fff; border: 1px solid #e5e7eb; transition: 0.2s; }
        .pagination a:hover { border-color: #059669; color: #059669; }
        .pagination .active { background: #059669; color: #fff; border-color: #059669; }
        .pagination .disabled { opacity: 0.4; pointer-events: none; }
        .pagination { display: flex; gap: 10px; align-items: center; justify-content: space-between; margin-top: 20px; flex-wrap: wrap; }
        .page-size { display: flex; align-items: center; gap: 6px; font-size: 0.82rem; color: #6b7280; }
        .page-size select { padding: 4px 8px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 0.8rem; outline: none; background: #fff; cursor: pointer; }
        .page-size select:focus { border-color: #059669; }
        .page-nav { display: flex; gap: 4px; align-items: center; }
        .filter-actions { display: flex; gap: 8px; margin-bottom: 12px; align-items: center; }
        .btn-filter { padding: 8px 18px; background: #059669; color: #fff; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-filter:hover { background: #047857; }
        .btn-clear { padding: 8px 18px; background: #fff; color: #6b7280; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 0.82rem; font-weight: 500; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-clear:hover { border-color: #ef4444; color: #ef4444; }
        .sidebar.collapsed { width: 60px; }
        .sidebar.collapsed .sidebar-header span, .sidebar.collapsed .sidebar-header small, .sidebar.collapsed .admin-info, .sidebar.collapsed .sidebar-menu li a span, .sidebar.collapsed .sidebar-footer span { display: none; }
        .sidebar.collapsed .sidebar-menu li a { justify-content: center; padding: 14px; }
        .sidebar-toggle { position: absolute; top: 18px; right: -36px; width: 28px; height: 28px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #6b7280; font-size: 18px; transition: 0.2s; z-index: 101; }
        .sidebar-toggle:hover { background: #f0fdf4; color: #059669; border-color: #059669; }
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
        <div class="sidebar-header">
            <span>Veloura</span>
            <small>Admin Panel</small>
        </div>
        <div class="admin-info">
            <div class="name"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></div>
            <div class="role">Administrator</div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="admin_index.php"><i class='bx bx-grid-alt'></i><span>Dashboard</span></a></li>
            <li><a href="manage_order.php" class="active"><i class='bx bx-receipt'></i><span>Orders</span></a></li>
            <li><a href="manage_product.php"><i class='bx bx-box'></i><span>Products</span></a></li>
            <li><a href="manage_category.php"><i class='bx bx-category'></i><span>Categories</span></a></li>
            <li><a href="manage_nav_menu.php"><i class='bx bx-menu'></i><span>Nav Menus</span></a></li>
            <li><a href="manage_user.php"><i class='bx bx-group'></i><span>Users</span></a></li>
            <li><a href="manage_admin.php"><i class='bx bxs-shield'></i><span>Admins</span></a></li>
            <li><a href="manage_review.php"><i class='bx bx-star'></i><span>Reviews</span></a></li>
            <li><a href="manage_advertisement.php"><i class='bx bx-slideshow'></i><span>Hero</span></a></li>
            <li><a href="manage_report.php"><i class='bx bx-bar-chart'></i><span>Reports</span></a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="admin_login.php?logout=true"><i class='bx bx-log-out'></i><span>Logout</span></a>
        </div>
    </aside>

    <div class="main-content">
        <div class="top-bar">
            <h1><i class='bx bxs-package'></i>Manage <span>Orders</span></h1>
        </div>

        <?php if (isset($msg)): ?>
            <div class="message"><?php echo $msg; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title"><i class='bx bx-list-ul'></i> All Orders <span style="font-size:0.8rem;color:#9ca3af;font-weight:400;">(<?php echo $totalOrders; ?> total)</span></div>
            <form method="get" action="manage_order.php" id="filterForm">
                <div class="filter-actions">
                    <button type="submit" class="btn-filter"><i class='bx bx-filter'></i> Filter</button>
                    <a href="manage_order.php" class="btn-clear"><i class='bx bx-x'></i> Clear</a>
                </div>
                <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th style="width:70px;">Order ID<br><input type="text" name="filter_order_id" placeholder="ID" value="<?= htmlspecialchars($_GET['filter_order_id'] ?? '') ?>"></th>
                            <th style="width:60px;">User ID<br><input type="text" name="filter_user_id" placeholder="ID" value="<?= htmlspecialchars($_GET['filter_user_id'] ?? '') ?>"></th>
                            <th>Product<br><input type="text" name="filter_product" placeholder="Product" value="<?= htmlspecialchars($_GET['filter_product'] ?? '') ?>"></th>
                            <th style="width:70px;">Size<br><input type="text" name="filter_size" placeholder="Size" value="<?= htmlspecialchars($_GET['filter_size'] ?? '') ?>"></th>
                            <th style="width:80px;">Color<br><input type="text" name="filter_color" placeholder="Color" value="<?= htmlspecialchars($_GET['filter_color'] ?? '') ?>"></th>
                            <th style="width:120px;">Message<br><input type="text" name="filter_message" placeholder="Msg" value="<?= htmlspecialchars($_GET['filter_message'] ?? '') ?>"></th>
                            <th style="width:140px;">Date<br><input type="date" name="filter_date_from" value="<?= htmlspecialchars($_GET['filter_date_from'] ?? '') ?>" style="width:48%;display:inline-block;"> <input type="date" name="filter_date_to" value="<?= htmlspecialchars($_GET['filter_date_to'] ?? '') ?>" style="width:48%;display:inline-block;"></th>
                            <th style="width:85px;">Payment<br><input type="text" name="filter_payment" placeholder="Method" value="<?= htmlspecialchars($_GET['filter_payment'] ?? '') ?>"></th>
                            <th style="width:55px;">Proof</th>
                            <th style="width:100px;">Status<br><input type="text" name="filter_status" placeholder="Status" value="<?= htmlspecialchars($_GET['filter_status'] ?? '') ?>"></th>
                            <th style="width:80px;">Total</th>
                            <th style="width:120px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orders) > 0): ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong>#<?= $order['order_id'] ?></strong></td>
                                    <td><?= $order['user_id'] ?></td>
                                    <td><div class="prod-detail"><?= $order['product_names'] ?></div></td>
                                    <td><?= htmlspecialchars($order['product_sizes']) ?></td>
                                    <td><?= htmlspecialchars($order['product_colors']) ?></td>
                                    <td><div class="msg-cell"><?= htmlspecialchars($order['product_messages']) ?></div></td>
                                    <td style="white-space:nowrap;"><?= date("d/m/y", strtotime($order['order_date'])) ?></td>
                                    <td><?= $order['payment_method'] ?></td>
                                    <td>
                                        <?php if ($order['payment_proof']): ?>
                                            <a href="img/bukti/<?= $order['payment_proof'] ?>" target="_blank" class="proof-link"><i class='bx bx-image'></i></a>
                                        <?php else: ?>
                                            <span class="no-proof">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="status-badge status-<?= str_replace(' ', '-', $order['order_status']) ?>"><?= $order['order_status'] ?></span></td>
                                    <td style="white-space:nowrap;">Rp <?= number_format($order['total_amount']) ?></td>
                                    <td>
                                        <?php if (!in_array($order['order_status'], ['Cancelled', 'Returned'])): ?>
                                            <form action="manage_order.php" method="post" style="display:flex; gap:4px; flex-wrap:wrap;">
                                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                                <select name="order_status">
                                                    <option value="Pending" <?= $order['order_status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="Awaiting Payment" <?= $order['order_status'] == 'Awaiting Payment' ? 'selected' : '' ?>>Awaiting Payment</option>
                                                    <option value="Payment Submitted" <?= $order['order_status'] == 'Payment Submitted' ? 'selected' : '' ?>>Payment Submitted</option>
                                                    <option value="Processing" <?= $order['order_status'] == 'Processing' ? 'selected' : '' ?>>Processing</option>
                                                    <option value="Completed" <?= $order['order_status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                </select>
                                                <button type="submit" name="update_order" class="btn-update">Update</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color:#9ca3af; font-size:0.78rem;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="12" style="text-align:center;padding:30px;color:#9ca3af;">No orders found.</td></tr>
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

        <a href="admin_index.php" class="back-link"><i class='bx bx-arrow-back'></i> Back to Dashboard</a>
    </div>
    <script>
        document.getElementById('sidebarToggle').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('sidebar').classList.toggle('collapsed');
        });
    </script>
</body>
</html>
