<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
include 'database.php';

$report = $_GET['report'] ?? 'sales';
$export = $_GET['export'] ?? '';

function buildDateWhere($alias = '') {
    $where = [];
    if (!empty($_GET['date_from'])) {
        $from = mysqli_real_escape_string($GLOBALS['conn'], $_GET['date_from']);
        $where[] = ($alias ? "$alias." : "") . "order_date >= '$from 00:00:00'";
    }
    if (!empty($_GET['date_to'])) {
        $to = mysqli_real_escape_string($GLOBALS['conn'], $_GET['date_to']);
        $where[] = ($alias ? "$alias." : "") . "order_date <= '$to 23:59:59'";
    }
    return $where;
}

function getFilterParams() {
    $params = [];
    foreach (['date_from','date_to','status','payment','category','min_orders'] as $k) {
        if (!empty($_GET[$k])) $params[$k] = $_GET[$k];
    }
    return $params;
}

// ==================== CSV EXPORT ====================
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $report . '_report_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF");

    if ($report === 'sales') {
        fputcsv($output, ['Order ID','Date','Customer','Status','Payment','Subtotal','GST','Grand Total']);
        $w = buildDateWhere('om');
        if (!empty($_GET['status'])) $w[] = "om.order_status='" . mysqli_real_escape_string($conn, $_GET['status']) . "'";
        if (!empty($_GET['payment'])) $w[] = "bm.payment_method LIKE '%" . mysqli_real_escape_string($conn, $_GET['payment']) . "%'";
        $ws = count($w) ? 'WHERE ' . implode(' AND ', $w) : '';
        $q = "SELECT om.order_id, om.order_date, om.order_status, u.fname, u.lname, bm.payment_method, bm.total_amount, bm.gst, bm.grand_total
              FROM order_mast om JOIN user_mast u ON om.user_id = u.user_id
              JOIN order_detail od ON om.order_id = od.order_id
              JOIN bill_mast bm ON od.bill_id = bm.bill_id
              $ws GROUP BY om.order_id ORDER BY om.order_id DESC";
        $r = mysqli_query($conn, $q);
        while ($row = mysqli_fetch_assoc($r)) {
            fputcsv($output, [$row['order_id'], $row['order_date'], $row['fname'].' '.$row['lname'], $row['order_status'], $row['payment_method'], $row['total_amount'], $row['gst'], $row['grand_total']]);
        }
    } elseif ($report === 'products') {
        fputcsv($output, ['ID','Product','Category','Price','Stock','Qty Sold','Total Revenue']);
        $w = [];
        if (!empty($_GET['category'])) $w[] = "p.cate_name='" . mysqli_real_escape_string($conn, $_GET['category']) . "'";
        $ws = count($w) ? 'WHERE ' . implode(' AND ', $w) : '';
        $q = "SELECT p.p_id, p.p_name, p.cate_name, p.price, p.stock,
                     COALESCE(SUM(od.quantity),0) as qty_sold,
                     COALESCE(SUM(od.total),0) as revenue
              FROM product_mast p
              LEFT JOIN order_detail od ON p.p_id = od.p_id
              $ws GROUP BY p.p_id ORDER BY revenue DESC";
        $r = mysqli_query($conn, $q);
        while ($row = mysqli_fetch_assoc($r)) {
            fputcsv($output, [$row['p_id'], $row['p_name'], $row['cate_name'], $row['price'], $row['stock'], $row['qty_sold'], $row['revenue']]);
        }
    } elseif ($report === 'customers') {
        fputcsv($output, ['User ID','Name','Email','Total Orders','Total Spent','Last Order']);
        $w = buildDateWhere('om');
        $ws = count($w) ? 'AND ' . implode(' AND ', $w) : '';
        $having = '';
        if (!empty($_GET['min_orders'])) {
            $min = (int)$_GET['min_orders'];
            $having = "HAVING total_orders >= $min";
        }
        $q = "SELECT u.user_id, u.fname, u.lname, u.email,
                     COUNT(DISTINCT om.order_id) as total_orders,
                     COALESCE(SUM(DISTINCT bm.grand_total),0) as total_spent,
                     MAX(om.order_date) as last_order
              FROM user_mast u
              LEFT JOIN order_mast om ON u.user_id = om.user_id
              LEFT JOIN order_detail od ON om.order_id = od.order_id
              LEFT JOIN bill_mast bm ON od.bill_id = bm.bill_id
              WHERE 1=1 $ws GROUP BY u.user_id $having ORDER BY total_spent DESC";
        $r = mysqli_query($conn, $q);
        while ($row = mysqli_fetch_assoc($r)) {
            fputcsv($output, [$row['user_id'], $row['fname'].' '.$row['lname'], $row['email'], $row['total_orders'], $row['total_spent'], $row['last_order'] ?? '-']);
        }
    }
    fclose($output);
    exit;
}

// ==================== PDF EXPORT ====================
if ($export === 'pdf') {
    require_once 'tcpdf/tcpdf.php';

    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('Veloura Admin');
    $pdf->SetTitle(ucfirst($report) . ' Report');
    $pdf->SetHeaderData('', 0, 'Veloura Fashion', ucfirst($report) . ' Report', [5,150,105], [180,180,180]);
    $pdf->setHeaderFont(['helvetica', '', 10]);
    $pdf->setFooterFont(['helvetica', '', 8]);
    $pdf->SetMargins(10, 20, 10);
    $pdf->SetHeaderMargin(5);
    $pdf->SetFooterMargin(10);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();

    $html = '<h2 style="color:#059669;">' . ucfirst($report) . ' Report</h2>';
    $filterInfo = [];
    if (!empty($_GET['date_from'])) $filterInfo[] = 'From: ' . $_GET['date_from'];
    if (!empty($_GET['date_to'])) $filterInfo[] = 'To: ' . $_GET['date_to'];
    if (!empty($_GET['status'])) $filterInfo[] = 'Status: ' . $_GET['status'];
    if (!empty($_GET['payment'])) $filterInfo[] = 'Payment: ' . $_GET['payment'];
    if (!empty($_GET['category'])) $filterInfo[] = 'Category: ' . $_GET['category'];
    if (count($filterInfo)) $html .= '<p style="font-size:10px;color:#666;">' . implode(' | ', $filterInfo) . '</p>';

    $html .= '<table border="1" cellpadding="5" cellspacing="0" style="font-size:9px;border-collapse:collapse;width:100%;">';

    if ($report === 'sales') {
        $html .= '<tr style="background:#059669;color:#fff;font-weight:bold;">
            <td>Order ID</td><td>Date</td><td>Customer</td><td>Status</td><td>Payment</td><td>Subtotal</td><td>GST</td><td>Grand Total</td></tr>';
        $w = buildDateWhere('om');
        if (!empty($_GET['status'])) $w[] = "om.order_status='" . mysqli_real_escape_string($conn, $_GET['status']) . "'";
        if (!empty($_GET['payment'])) $w[] = "bm.payment_method LIKE '%" . mysqli_real_escape_string($conn, $_GET['payment']) . "%'";
        $ws = count($w) ? 'WHERE ' . implode(' AND ', $w) : '';
        $q = "SELECT om.order_id, om.order_date, om.order_status, u.fname, u.lname, bm.payment_method, bm.total_amount, bm.gst, bm.grand_total
              FROM order_mast om JOIN user_mast u ON om.user_id = u.user_id
              JOIN order_detail od ON om.order_id = od.order_id
              JOIN bill_mast bm ON od.bill_id = bm.bill_id
              $ws GROUP BY om.order_id ORDER BY om.order_id DESC";
        $r = mysqli_query($conn, $q);
        $gt = 0;
        while ($row = mysqli_fetch_assoc($r)) {
            $gt += $row['grand_total'];
            $html .= '<tr>
                <td>' . $row['order_id'] . '</td>
                <td>' . date('d/m/Y', strtotime($row['order_date'])) . '</td>
                <td>' . htmlspecialchars($row['fname'].' '.$row['lname']) . '</td>
                <td>' . $row['order_status'] . '</td>
                <td>' . $row['payment_method'] . '</td>
                <td align="right">' . number_format($row['total_amount']) . '</td>
                <td align="right">' . number_format($row['gst']) . '</td>
                <td align="right">' . number_format($row['grand_total']) . '</td></tr>';
        }
        $html .= '<tr style="font-weight:bold;background:#f0fdf4;">
            <td colspan="7" align="right">Grand Total:</td>
            <td align="right">' . number_format($gt) . '</td></tr>';
    } elseif ($report === 'products') {
        $html .= '<tr style="background:#059669;color:#fff;font-weight:bold;">
            <td>ID</td><td>Product</td><td>Category</td><td>Price</td><td>Stock</td><td>Qty Sold</td><td>Revenue</td></tr>';
        $w = [];
        if (!empty($_GET['category'])) $w[] = "p.cate_name='" . mysqli_real_escape_string($conn, $_GET['category']) . "'";
        $ws = count($w) ? 'WHERE ' . implode(' AND ', $w) : '';
        $q = "SELECT p.p_id, p.p_name, p.cate_name, p.price, p.stock,
                     COALESCE(SUM(od.quantity),0) as qty_sold,
                     COALESCE(SUM(od.total),0) as revenue
              FROM product_mast p
              LEFT JOIN order_detail od ON p.p_id = od.p_id
              $ws GROUP BY p.p_id ORDER BY revenue DESC";
        $r = mysqli_query($conn, $q);
        $tr = 0;
        while ($row = mysqli_fetch_assoc($r)) {
            $tr += $row['revenue'];
            $html .= '<tr>
                <td>' . $row['p_id'] . '</td>
                <td>' . htmlspecialchars($row['p_name']) . '</td>
                <td>' . $row['cate_name'] . '</td>
                <td align="right">' . number_format($row['price']) . '</td>
                <td align="right">' . $row['stock'] . '</td>
                <td align="right">' . $row['qty_sold'] . '</td>
                <td align="right">' . number_format($row['revenue']) . '</td></tr>';
        }
        $html .= '<tr style="font-weight:bold;background:#f0fdf4;">
            <td colspan="6" align="right">Total Revenue:</td>
            <td align="right">' . number_format($tr) . '</td></tr>';
    } elseif ($report === 'customers') {
        $html .= '<tr style="background:#059669;color:#fff;font-weight:bold;">
            <td>ID</td><td>Name</td><td>Email</td><td>Orders</td><td>Total Spent</td><td>Last Order</td></tr>';
        $w = buildDateWhere('om');
        $ws = count($w) ? 'AND ' . implode(' AND ', $w) : '';
        $having = '';
        if (!empty($_GET['min_orders'])) {
            $min = (int)$_GET['min_orders'];
            $having = "HAVING total_orders >= $min";
        }
        $q = "SELECT u.user_id, u.fname, u.lname, u.email,
                     COUNT(DISTINCT om.order_id) as total_orders,
                     COALESCE(SUM(DISTINCT bm.grand_total),0) as total_spent,
                     MAX(om.order_date) as last_order
              FROM user_mast u
              LEFT JOIN order_mast om ON u.user_id = om.user_id
              LEFT JOIN order_detail od ON om.order_id = od.order_id
              LEFT JOIN bill_mast bm ON od.bill_id = bm.bill_id
              WHERE 1=1 $ws GROUP BY u.user_id $having ORDER BY total_spent DESC";
        $r = mysqli_query($conn, $q);
        while ($row = mysqli_fetch_assoc($r)) {
            $html .= '<tr>
                <td>' . $row['user_id'] . '</td>
                <td>' . htmlspecialchars($row['fname'].' '.$row['lname']) . '</td>
                <td>' . $row['email'] . '</td>
                <td align="center">' . $row['total_orders'] . '</td>
                <td align="right">' . number_format($row['total_spent']) . '</td>
                <td>' . ($row['last_order'] ? date('d/m/Y', strtotime($row['last_order'])) : '-') . '</td></tr>';
        }
    }
    $html .= '</table><p style="font-size:9px;color:#999;text-align:center;margin-top:10px;">Generated on ' . date('d M Y H:i') . '</p>';
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output( $report . '_report_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// ==================== PAGE DATA ====================
$salesW = buildDateWhere('om');
if (!empty($_GET['status'])) $salesW[] = "om.order_status='" . mysqli_real_escape_string($conn, $_GET['status']) . "'";
if (!empty($_GET['payment'])) $salesW[] = "bm.payment_method LIKE '%" . mysqli_real_escape_string($conn, $_GET['payment']) . "%'";
$salesWS = count($salesW) ? 'WHERE ' . implode(' AND ', $salesW) : '';

$salesQuery = "SELECT om.order_id, om.order_date, om.order_status, u.fname, u.lname, bm.payment_method, bm.total_amount, bm.gst, bm.grand_total
               FROM order_mast om JOIN user_mast u ON om.user_id = u.user_id
               JOIN order_detail od ON om.order_id = od.order_id
               JOIN bill_mast bm ON od.bill_id = bm.bill_id
               $salesWS GROUP BY om.order_id ORDER BY om.order_id DESC";
$salesResult = mysqli_query($conn, $salesQuery);
$salesData = mysqli_fetch_all($salesResult, MYSQLI_ASSOC);

$salesTotalSub = array_sum(array_column($salesData, 'total_amount'));
$salesTotalGst = array_sum(array_column($salesData, 'gst'));
$salesTotalGrand = array_sum(array_column($salesData, 'grand_total'));

$prodW = [];
if (!empty($_GET['category'])) $prodW[] = "p.cate_name='" . mysqli_real_escape_string($conn, $_GET['category']) . "'";
$prodWS = count($prodW) ? 'WHERE ' . implode(' AND ', $prodW) : '';
$prodQuery = "SELECT p.p_id, p.p_name, p.cate_name, p.price, p.stock,
                     COALESCE(SUM(od.quantity),0) as qty_sold,
                     COALESCE(SUM(od.total),0) as revenue
              FROM product_mast p
              LEFT JOIN order_detail od ON p.p_id = od.p_id
              $prodWS GROUP BY p.p_id ORDER BY revenue DESC";
$prodResult = mysqli_query($conn, $prodQuery);
$prodData = mysqli_fetch_all($prodResult, MYSQLI_ASSOC);
$totalRevenue = array_sum(array_column($prodData, 'revenue'));

$custW = buildDateWhere('om');
$custWS = count($custW) ? 'AND ' . implode(' AND ', $custW) : '';
$custHaving = '';
if (!empty($_GET['min_orders'])) {
    $min = (int)$_GET['min_orders'];
    $custHaving = "HAVING total_orders >= $min";
}
$custQuery = "SELECT u.user_id, u.fname, u.lname, u.email,
                     COUNT(DISTINCT om.order_id) as total_orders,
                     COALESCE(SUM(DISTINCT bm.grand_total),0) as total_spent,
                     MAX(om.order_date) as last_order
              FROM user_mast u
              LEFT JOIN order_mast om ON u.user_id = om.user_id
              LEFT JOIN order_detail od ON om.order_id = od.order_id
              LEFT JOIN bill_mast bm ON od.bill_id = bm.bill_id
              WHERE 1=1 $custWS GROUP BY u.user_id $custHaving ORDER BY total_spent DESC";
$custResult = mysqli_query($conn, $custQuery);
$custData = mysqli_fetch_all($custResult, MYSQLI_ASSOC);

$categories = mysqli_query($conn, "SELECT DISTINCT cate_name FROM category_mast ORDER BY cate_name");
$statuses = mysqli_query($conn, "SELECT DISTINCT order_status FROM order_mast ORDER BY order_status");
$payments = mysqli_query($conn, "SELECT DISTINCT payment_method FROM bill_mast ORDER BY payment_method");

function filterUrl($reportType) {
    $params = [];
    foreach (['date_from','date_to','status','payment','category','min_orders'] as $k) {
        if (!empty($_GET[$k])) $params[$k] = $_GET[$k];
    }
    $params['report'] = $reportType;
    return '?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Veloura Fashion</title>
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
        .card { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); border: 1px solid rgba(5,150,105,0.06); margin-bottom: 24px; }
        .card-title { font-size: 1rem; font-weight: 700; color: #1f2937; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .card-title i { color: #059669; }
        .tabs { display: flex; gap: 0; border-bottom: 2px solid #e5e7eb; margin-bottom: 20px; }
        .tabs a { padding: 10px 24px; text-decoration: none; color: #6b7280; font-weight: 500; font-size: 0.88rem; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: 0.2s; }
        .tabs a:hover { color: #059669; }
        .tabs a.active { color: #059669; border-bottom-color: #059669; }
        .filter-row { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 20px; padding: 16px; background: #f9fafb; border-radius: 10px; border: 1px solid #e5e7eb; }
        .filter-group { display: flex; flex-direction: column; gap: 3px; }
        .filter-group label { font-size: 0.72rem; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.3px; }
        .filter-group input, .filter-group select { padding: 8px 10px; border: 1.5px solid #e5e7eb; border-radius: 7px; font-size: 0.82rem; background: #fff; font-family: inherit; min-width: 130px; }
        .filter-group input:focus, .filter-group select:focus { border-color: #059669; outline: none; }
        .btn { padding: 8px 18px; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
        .btn-primary { background: #059669; color: #fff; }
        .btn-primary:hover { background: #047857; }
        .btn-outline { background: transparent; color: #374151; border: 1.5px solid #d1d5db; }
        .btn-outline:hover { border-color: #059669; color: #059669; }
        .btn-success { background: #059669; color: #fff; }
        .btn-success:hover { background: #047857; }
        .btn-danger { background: #dc2626; color: #fff; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-sm { padding: 6px 12px; font-size: 0.78rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        thead th { padding: 10px 12px; text-align: left; font-weight: 600; color: #6b7280; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; white-space: nowrap; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #f9fafb; color: #374151; }
        tbody tr:hover { background: #f9fafb; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 24px; }
        .stat-card { background: #fff; border-radius: 12px; padding: 18px; border: 1px solid #e5e7eb; text-align: center; }
        .stat-card .value { font-size: 1.6rem; font-weight: 700; color: #059669; }
        .stat-card .label { font-size: 0.75rem; color: #6b7280; margin-top: 4px; text-transform: uppercase; letter-spacing: 0.3px; }
        .export-bar { display: flex; gap: 8px; margin-bottom: 16px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; font-weight: 600; }
        .badge-processing { background: #dbeafe; color: #1e40af; }
        .badge-completed { background: #d1fae5; color: #065f46; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-row td { font-weight: 600; background: #f0fdf4; border-top: 2px solid #059669; }
        .download-link { text-decoration: none; }
        .flex { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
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
            <li><a href="manage_advertisement.php"><i class='bx bx-slideshow'></i><span>Hero</span></a></li>
            <li><a href="manage_report.php" class="active"><i class='bx bx-bar-chart'></i><span>Reports</span></a></li>
        </ul>
        <div class="sidebar-footer"><a href="admin_login.php?logout=true"><i class='bx bx-log-out'></i><span>Logout</span></a></div>
    </aside>

    <div class="main-content">
        <div class="top-bar">
            <h1><i class='bx bx-bar-chart'></i>Manage <span>Reports</span></h1>
        </div>

        <div class="tabs">
            <a href="?report=sales<?= !empty($_GET['date_from']) ? '&date_from='.$_GET['date_from'] : '' ?><?= !empty($_GET['date_to']) ? '&date_to='.$_GET['date_to'] : '' ?><?= !empty($_GET['status']) ? '&status='.$_GET['status'] : '' ?><?= !empty($_GET['payment']) ? '&payment='.$_GET['payment'] : '' ?>" class="<?= $report === 'sales' ? 'active' : '' ?>"><i class='bx bx-dollar'></i> Sales Report</a>
            <a href="?report=products<?= !empty($_GET['category']) ? '&category='.$_GET['category'] : '' ?>" class="<?= $report === 'products' ? 'active' : '' ?>"><i class='bx bx-package'></i> Products Report</a>
            <a href="?report=customers<?= !empty($_GET['date_from']) ? '&date_from='.$_GET['date_from'] : '' ?><?= !empty($_GET['date_to']) ? '&date_to='.$_GET['date_to'] : '' ?><?= !empty($_GET['min_orders']) ? '&min_orders='.$_GET['min_orders'] : '' ?>" class="<?= $report === 'customers' ? 'active' : '' ?>"><i class='bx bx-group'></i> Customers Report</a>
        </div>

        <!-- SALES REPORT -->
        <?php if ($report === 'sales'): ?>
        <form method="get" action="manage_report.php">
            <input type="hidden" name="report" value="sales">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>">
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All</option>
                        <?php while ($s = mysqli_fetch_assoc($statuses)): ?>
                            <option value="<?= $s['order_status'] ?>" <?= ($_GET['status'] ?? '') === $s['order_status'] ? 'selected' : '' ?>><?= $s['order_status'] ?></option>
                        <?php endwhile; mysqli_data_seek($statuses, 0); ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Payment</label>
                    <select name="payment">
                        <option value="">All</option>
                        <?php while ($p = mysqli_fetch_assoc($payments)): ?>
                            <option value="<?= htmlspecialchars($p['payment_method']) ?>" <?= ($_GET['payment'] ?? '') === $p['payment_method'] ? 'selected' : '' ?>><?= $p['payment_method'] ?></option>
                        <?php endwhile; mysqli_data_seek($payments, 0); ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class='bx bx-filter-alt'></i> Filter</button>
                <a href="?report=sales" class="btn btn-outline"><i class='bx bx-x'></i> Clear</a>
            </div>
        </form>

        <div class="stats-grid">
            <div class="stat-card"><div class="value"><?= number_format($salesTotalGrand) ?></div><div class="label">Grand Total (IDR)</div></div>
            <div class="stat-card"><div class="value"><?= count($salesData) ?></div><div class="label">Total Orders</div></div>
            <div class="stat-card"><div class="value"><?= number_format($salesTotalSub) ?></div><div class="label">Subtotal</div></div>
            <div class="stat-card"><div class="value"><?= number_format($salesTotalGst) ?></div><div class="label">Total GST</div></div>
        </div>

        <div class="export-bar">
            <a href="?export=csv&report=sales&<?= http_build_query(getFilterParams()) ?>" class="btn btn-success btn-sm"><i class='bx bx-download'></i> CSV</a>
            <a href="?export=pdf&report=sales&<?= http_build_query(getFilterParams()) ?>" class="btn btn-danger btn-sm"><i class='bx bxs-file-pdf'></i> PDF</a>
        </div>

        <div class="card">
            <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th><th>Date</th><th>Customer</th><th>Status</th><th>Payment</th><th class="text-right">Subtotal</th><th class="text-right">GST</th><th class="text-right">Grand Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($salesData) > 0): ?>
                        <?php foreach ($salesData as $row): ?>
                            <tr>
                                <td><a href="manage_order.php?filter_id=<?= $row['order_id'] ?>" style="color:#059669;text-decoration:none;font-weight:500;">#<?= $row['order_id'] ?></a></td>
                                <td><?= date('d/m/Y', strtotime($row['order_date'])) ?></td>
                                <td><?= htmlspecialchars($row['fname'].' '.$row['lname']) ?></td>
                                <td><span class="badge badge-<?= strtolower($row['order_status']) ?>"><?= $row['order_status'] ?></span></td>
                                <td><?= htmlspecialchars($row['payment_method']) ?></td>
                                <td class="text-right"><?= number_format($row['total_amount']) ?></td>
                                <td class="text-right"><?= number_format($row['gst']) ?></td>
                                <td class="text-right"><strong><?= number_format($row['grand_total']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="summary-row">
                            <td colspan="5" class="text-right">Total</td>
                            <td class="text-right"><?= number_format($salesTotalSub) ?></td>
                            <td class="text-right"><?= number_format($salesTotalGst) ?></td>
                            <td class="text-right"><?= number_format($salesTotalGrand) ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center" style="padding:30px;color:#9ca3af;">No sales data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- PRODUCTS REPORT -->
        <?php elseif ($report === 'products'): ?>
        <form method="get" action="manage_report.php">
            <input type="hidden" name="report" value="products">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Category</label>
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?= htmlspecialchars($c['cate_name']) ?>" <?= ($_GET['category'] ?? '') === $c['cate_name'] ? 'selected' : '' ?>><?= htmlspecialchars($c['cate_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class='bx bx-filter-alt'></i> Filter</button>
                <a href="?report=products" class="btn btn-outline"><i class='bx bx-x'></i> Clear</a>
            </div>
        </form>

        <div class="stats-grid">
            <div class="stat-card"><div class="value"><?= number_format($totalRevenue) ?></div><div class="label">Total Revenue (IDR)</div></div>
            <div class="stat-card"><div class="value"><?= count($prodData) ?></div><div class="label">Total Products</div></div>
            <div class="stat-card"><div class="value"><?= array_sum(array_column($prodData, 'qty_sold')) ?></div><div class="label">Units Sold</div></div>
            <div class="stat-card"><div class="value"><?= array_sum(array_column($prodData, 'stock')) ?></div><div class="label">Total Stock</div></div>
        </div>

        <div class="export-bar">
            <a href="?export=csv&report=products&<?= http_build_query(getFilterParams()) ?>" class="btn btn-success btn-sm"><i class='bx bx-download'></i> CSV</a>
            <a href="?export=pdf&report=products&<?= http_build_query(getFilterParams()) ?>" class="btn btn-danger btn-sm"><i class='bx bxs-file-pdf'></i> PDF</a>
        </div>

        <div class="card">
            <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Product</th><th>Category</th><th class="text-right">Price</th><th class="text-right">Stock</th><th class="text-right">Qty Sold</th><th class="text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($prodData) > 0): ?>
                        <?php foreach ($prodData as $row): ?>
                            <tr>
                                <td><?= $row['p_id'] ?></td>
                                <td style="font-weight:500;"><?= htmlspecialchars($row['p_name']) ?></td>
                                <td><?= htmlspecialchars($row['cate_name']) ?></td>
                                <td class="text-right"><?= number_format($row['price']) ?></td>
                                <td class="text-right"><?= $row['stock'] ?></td>
                                <td class="text-right"><?= $row['qty_sold'] ?></td>
                                <td class="text-right"><strong><?= number_format($row['revenue']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="summary-row">
                            <td colspan="6" class="text-right">Total Revenue</td>
                            <td class="text-right"><?= number_format($totalRevenue) ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center" style="padding:30px;color:#9ca3af;">No products found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- CUSTOMERS REPORT -->
        <?php elseif ($report === 'customers'): ?>
        <form method="get" action="manage_report.php">
            <input type="hidden" name="report" value="customers">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>">
                </div>
                <div class="filter-group">
                    <label>Min Orders</label>
                    <input type="number" name="min_orders" min="0" placeholder="0" value="<?= htmlspecialchars($_GET['min_orders'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-primary"><i class='bx bx-filter-alt'></i> Filter</button>
                <a href="?report=customers" class="btn btn-outline"><i class='bx bx-x'></i> Clear</a>
            </div>
        </form>

        <div class="stats-grid">
            <div class="stat-card"><div class="value"><?= count($custData) ?></div><div class="label">Total Customers</div></div>
            <div class="stat-card"><div class="value"><?= array_sum(array_column($custData, 'total_orders')) ?></div><div class="label">Total Orders</div></div>
            <div class="stat-card"><div class="value"><?= number_format(array_sum(array_column($custData, 'total_spent'))) ?></div><div class="label">Total Spent (IDR)</div></div>
        </div>

        <div class="export-bar">
            <a href="?export=csv&report=customers&<?= http_build_query(getFilterParams()) ?>" class="btn btn-success btn-sm"><i class='bx bx-download'></i> CSV</a>
            <a href="?export=pdf&report=customers&<?= http_build_query(getFilterParams()) ?>" class="btn btn-danger btn-sm"><i class='bx bxs-file-pdf'></i> PDF</a>
        </div>

        <div class="card">
            <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Name</th><th>Email</th><th class="text-center">Orders</th><th class="text-right">Total Spent</th><th>Last Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($custData) > 0): ?>
                        <?php foreach ($custData as $row): ?>
                            <tr>
                                <td><?= $row['user_id'] ?></td>
                                <td style="font-weight:500;"><?= htmlspecialchars($row['fname'].' '.$row['lname']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td class="text-center"><?= $row['total_orders'] ?></td>
                                <td class="text-right"><?= number_format($row['total_spent']) ?></td>
                                <td><?= $row['last_order'] ? date('d/m/Y', strtotime($row['last_order'])) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center" style="padding:30px;color:#9ca3af;">No customer data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <script>
        document.getElementById('sidebarToggle').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('sidebar').classList.toggle('collapsed');
        });
    </script>
</body>
</html>
