<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include("database.php");

// Stats
$totalSales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as val FROM order_detail"))['val'] ?? 0;
$totalOrders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as val FROM order_detail"))['val'] ?? 0;
$totalUsers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as val FROM user_mast"))['val'] ?? 0;
$totalProducts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as val FROM product_mast"))['val'] ?? 0;
$totalReviews = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as val FROM reviews"))['val'] ?? 0;

// Low stock
$lowStockResult = mysqli_query($conn, "SELECT p_name, stock FROM product_mast WHERE stock < 15");
$lowStockProducts = [];
while ($row = mysqli_fetch_assoc($lowStockResult)) $lowStockProducts[] = $row;

// Chart data
$salesResult = mysqli_query($conn, "SELECT MONTH(created_at) AS month, SUM(total) AS total_sales FROM order_detail GROUP BY MONTH(created_at) ORDER BY MONTH(created_at)");
$ordersResult = mysqli_query($conn, "SELECT MONTH(created_at) AS month, COUNT(*) AS total_orders FROM order_detail GROUP BY MONTH(created_at) ORDER BY MONTH(created_at)");
$salesData = array_fill(0, 12, 0);
$ordersData = array_fill(0, 12, 0);
$currentMonth = date("n");
$months = [];
for ($i = 1; $i <= $currentMonth; $i++) $months[] = date("M", mktime(0, 0, 0, $i, 10));
$yearResult = mysqli_query($conn, "SELECT DISTINCT YEAR(created_at) AS year FROM order_detail ORDER BY year DESC");
$years = [];
while ($row = mysqli_fetch_assoc($yearResult)) $years[] = $row['year'];

while ($r = mysqli_fetch_assoc($salesResult)) if ($r['month'] <= $currentMonth) $salesData[$r['month'] - 1] = (int)$r['total_sales'];
while ($r = mysqli_fetch_assoc($ordersResult)) if ($r['month'] <= $currentMonth) $ordersData[$r['month'] - 1] = (int)$r['total_orders'];

// Most viewed
$topQuery = "SELECT p.p_id, p.p_name, p.price, p.p_img1, COUNT(pv.view_id) as views, COALESCE(ROUND(AVG(r.rating),1),0) as avg_rating
             FROM product_mast p LEFT JOIN product_views pv ON p.p_id = pv.p_id LEFT JOIN reviews r ON p.p_id = r.p_id
             GROUP BY p.p_id ORDER BY views DESC LIMIT 10";
$topRun = mysqli_query($conn, $topQuery);

// Recent orders
$recentOrders = mysqli_query($conn, "SELECT om.order_id, om.order_status, u.fname, u.lname, bm.grand_total, bm.created_at
    FROM order_mast om JOIN bill_mast bm ON om.order_id = (SELECT order_id FROM order_detail od WHERE od.bill_id = bm.bill_id LIMIT 1)
    JOIN user_mast u ON om.user_id = u.user_id ORDER BY bm.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Veloura Fashion</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .sidebar-menu li { padding: 0; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #4b5563; padding: 12px 22px; font-size: 0.88rem; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: #f0fdf4; color: #059669; border-left-color: #059669; }
        .sidebar-menu li a i { font-size: 1.2rem; }
        .sidebar-footer { padding: 16px 22px; border-top: 1px solid #f0f0f0; }
        .sidebar-footer a { display: flex; align-items: center; gap: 8px; text-decoration: none; color: #ef4444; font-size: 0.85rem; font-weight: 500; }
        .main-content { margin-left: 250px; flex: 1; padding: 30px; min-height: 100vh; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
        .top-bar h1 { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; }
        .top-bar h1 span { color: #059669; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; margin-bottom: 28px; }
        .stat-card { background: #fff; border-radius: 14px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
        .stat-card .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; margin-bottom: 12px; }
        .stat-card .stat-value { font-size: 1.5rem; font-weight: 700; color: #1f2937; }
        .stat-card .stat-label { font-size: 0.8rem; color: #9ca3af; font-weight: 500; margin-top: 2px; }
        .icon-green { background: #d1fae5; color: #059669; }
        .icon-blue { background: #dbeafe; color: #2563eb; }
        .icon-purple { background: #ede9fe; color: #7c3aed; }
        .icon-orange { background: #fef3c7; color: #d97706; }
        .icon-pink { background: #fce7f3; color: #db2777; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .card { background: #fff; border-radius: 14px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); }
        .card-title { font-size: 1rem; font-weight: 700; color: #1f2937; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .card-title i { color: #059669; }
        .alert-box { background: #fef3c7; border: 1px solid #fde68a; border-radius: 12px; padding: 16px 20px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
        .alert-box .alert-text { display: flex; align-items: center; gap: 10px; font-size: 0.88rem; color: #92400e; font-weight: 500; }
        .alert-box a { color: #059669; font-weight: 600; text-decoration: none; font-size: 0.85rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        thead th { padding: 10px 12px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #f9fafb; color: #374151; }
        tbody tr:hover { background: #f9fafb; }
        .prod-cell { display: flex; align-items: center; gap: 10px; }
        .prod-cell img { width: 40px; height: 40px; border-radius: 8px; object-fit: cover; }
        .status-badge { display: inline-block; padding: 2px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
        .status-Completed, .status-Paid { background: #d1fae5; color: #065f46; }
        .status-Processing { background: #dbeafe; color: #1e40af; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Cancelled { background: #fee2e2; color: #991b1b; }
        .status-Returned { background: #fce7f3; color: #9d174d; }
        .filter-row { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 16px; }
        .filter-row select, .filter-row button { padding: 8px 12px; border: 1.5px solid #e5e7eb; border-radius: 8px; font-size: 0.82rem; background: #fff; }
        .filter-row button { background: #059669; color: #fff; border: none; cursor: pointer; font-weight: 600; }
        .filter-row button:hover { background: #047857; }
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
    <div class="admin-info">
        <i class='bx bx-user-circle' style="font-size:2rem; color:#059669;"></i>
        <div class="name"><?php echo $_SESSION['admin_name']; ?></div>
        <div class="role">Administrator</div>
    </div>
    <ul class="sidebar-menu">
        <li><a href="admin_index.php" class="active"><i class='bx bx-grid-alt'></i><span>Dashboard</span></a></li>
        <li><a href="manage_order.php"><i class='bx bx-receipt'></i><span>Orders</span></a></li>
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
        <a href="logout.php"><i class='bx bx-log-out'></i> <span>Logout</span></a>
    </div>
</div>

<div class="main-content">
    <div class="top-bar">
        <h1>Welcome back, <span><?php echo $_SESSION['admin_name']; ?></span></h1>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon icon-green"><i class='bx bx-trending-up'></i></div><div class="stat-value">Rp <?php echo number_format($totalSales); ?></div><div class="stat-label">Total Sales</div></div>
        <div class="stat-card"><div class="stat-icon icon-blue"><i class='bx bx-receipt'></i></div><div class="stat-value"><?php echo $totalOrders; ?></div><div class="stat-label">Orders</div></div>
        <div class="stat-card"><div class="stat-icon icon-purple"><i class='bx bx-group'></i></div><div class="stat-value"><?php echo $totalUsers; ?></div><div class="stat-label">Users</div></div>
        <div class="stat-card"><div class="stat-icon icon-orange"><i class='bx bx-box'></i></div><div class="stat-value"><?php echo $totalProducts; ?></div><div class="stat-label">Products</div></div>
        <div class="stat-card"><div class="stat-icon icon-pink"><i class='bx bx-star'></i></div><div class="stat-value"><?php echo $totalReviews; ?></div><div class="stat-label">Reviews</div></div>
    </div>

    <?php if (!empty($lowStockProducts)): ?>
    <div class="alert-box">
        <div class="alert-text"><i class='bx bx-error-circle' style="font-size:1.2rem;"></i> <strong>Low Stock Alert:</strong> <?php foreach ($lowStockProducts as $p) { echo htmlspecialchars($p['p_name']) . ' (' . $p['stock'] . ' left), '; } ?></div>
        <a href="manage_product.php"><i class='bx bx-right-arrow-alt'></i> Manage</a>
    </div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <div class="card-title"><i class='bx bx-line-chart'></i> Sales & Orders Chart</div>
            <div class="filter-row">
                <form id="filterForm" style="display:contents;">
                    <select id="startYear"><?php foreach ($years as $y) echo "<option value='$y'>$y</option>"; ?></select>
                    <select id="startMonth"><?php for ($i=1;$i<=12;$i++) echo "<option value='$i'>".date("F",mktime(0,0,0,$i,10))."</option>"; ?></select>
                    <select id="endMonth"><?php for ($i=1;$i<=12;$i++) { $sel = $i==$currentMonth?'selected':''; echo "<option value='$i' $sel>".date("F",mktime(0,0,0,$i,10))."</option>"; } ?></select>
                    <button type="button" onclick="applyFilter()">Apply</button>
                </form>
            </div>
            <canvas id="salesChart" style="max-height:280px;"></canvas>
        </div>
        <div class="card">
            <div class="card-title"><i class='bx bx-star'></i> Most Viewed Products</div>
            <table>
                <thead><tr><th>Product</th><th>Views</th><th>Rating</th></tr></thead>
                <tbody>
                <?php while ($top = mysqli_fetch_assoc($topRun)) {
                    echo '<tr><td><div class="prod-cell"><img src="img/'.$top['p_img1'].'"><span>'.$top['p_name'].'</span></div></td>';
                    echo '<td><strong>'.$top['views'].'</strong></td><td>';
                    if ($top['avg_rating'] > 0) echo str_repeat('★',round($top['avg_rating'])).str_repeat('☆',5-round($top['avg_rating'])).' <span style="color:#9ca3af;font-size:0.75rem;">('.$top['avg_rating'].')</span>';
                    else echo '-';
                    echo '</td></tr>';
                } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-top:20px;">
        <div class="card-title"><i class='bx bx-receipt'></i> Recent Orders</div>
        <table>
            <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php while ($o = mysqli_fetch_assoc($recentOrders)) {
                echo '<tr><td>#'.$o['order_id'].'</td><td>'.htmlspecialchars($o['fname'].' '.$o['lname']).'</td>';
                echo '<td>Rp '.number_format($o['grand_total']).'</td>';
                echo '<td><span class="status-badge status-'.$o['order_status'].'">'.ucfirst($o['order_status']).'</span></td>';
                echo '<td>'.date("d M Y",strtotime($o['created_at'])).'</td></tr>';
            } ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
        type: 'line',
        data: { labels: <?php echo json_encode($months); ?>, datasets: [
            { label: 'Sales', data: <?php echo json_encode($salesData); ?>, borderColor: '#059669', backgroundColor: 'rgba(5,150,105,0.1)', borderWidth: 2, tension: 0.3, yAxisID: 'y1' },
            { label: 'Orders', data: <?php echo json_encode($ordersData); ?>, borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.1)', borderWidth: 2, tension: 0.3, yAxisID: 'y2' }
        ]},
        options: { responsive: true, scales: { y1: { beginAtZero: true, position: 'left', ticks: { callback: v => 'Rp ' + v } }, y2: { beginAtZero: true, position: 'right' } } }
    });
    function applyFilter() {
        const y = document.getElementById('startYear').value;
        const sm = parseInt(document.getElementById('startMonth').value);
        const em = parseInt(document.getElementById('endMonth').value);
        if (sm > em) return alert("Start must be before end.");
        const m = <?php echo json_encode($months); ?>.slice(sm-1, em);
        const sd = <?php echo json_encode($salesData); ?>.slice(sm-1, em);
        const od = <?php echo json_encode($ordersData); ?>.slice(sm-1, em);
        salesChart.data.labels = m.map((v,i) => v+' '+y);
        salesChart.data.datasets[0].data = sd;
        salesChart.data.datasets[1].data = od;
        salesChart.update();
    }
</script>
<script>
    document.getElementById('sidebarToggle').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('sidebar').classList.toggle('collapsed');
    });
</script>
</body>
</html>
