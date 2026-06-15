<?php
session_start();
include("header.php");
include("database.php");
if (!isset($_SESSION['user_id'])) {
    echo "<p style='margin-top:7%'>Please log in to view your orders.</p>";
    exit();
}

$user_id = $_SESSION['user_id'];
$order_query = "
   SELECT 
        om.order_id, 
        GROUP_CONCAT(pm.p_name ORDER BY pm.p_name ASC SEPARATOR '<br>') AS product_names, 
        bm.grand_total, 
        om.order_status, 
        bm.payment_method,
        bm.created_at
    FROM 
        order_mast om
    JOIN 
        order_detail od ON om.order_id = od.order_id
    JOIN 
        bill_mast bm ON od.bill_id = bm.bill_id
    JOIN 
        product_mast pm ON od.p_id = pm.p_id
    WHERE 
        om.user_id = '$user_id'
    GROUP BY 
        om.order_id
    ORDER BY 
        bm.created_at DESC;
";

$order_result = mysqli_query($conn, $order_query);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id']) && isset($_POST['action'])) {
    $order_id = $_POST['order_id'];
    $action = $_POST['action'];
    if ($action == 'Returned' || $action == 'Cancelled') {
        $update_status_query = "UPDATE order_mast SET order_status = '$action' WHERE order_id = '$order_id'";
        mysqli_query($conn, $update_status_query);
        echo "<script>window.location='my_orders.php';</script>";
    }
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
<style>
    .orders-section { max-width: 1100px; margin: 8% auto 40px; padding: 0 20px; }
    .orders-section h2 { font-size: 1.6rem; font-weight: 700; color: #1a1a2e; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }
    .orders-section h2 i { color: var(--primary, #059669); }
    .order-card { background: #fff; border-radius: 14px; padding: 20px 24px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 16px rgba(0,0,0,0.06); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; transition: all 0.3s; border: 1px solid #f0f0f0; }
    .order-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.08); transform: translateY(-2px); }
    .order-info { display: flex; flex-wrap: wrap; gap: 20px; flex: 1; }
    .order-info .field { min-width: 100px; }
    .order-info .field .label { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 2px; }
    .order-info .field .value { font-size: 0.95rem; font-weight: 600; color: #1f2937; }
    .status-badge { display: inline-block; padding: 4px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
    .status-Completed { background: #d1fae5; color: #065f46; }
    .status-Processing { background: #dbeafe; color: #1e40af; }
    .status-Pending { background: #fef3c7; color: #92400e; }
    .status-Paid { background: #d1fae5; color: #065f46; }
    .status-Returned { background: #fce7f3; color: #9d174d; }
    .status-Cancelled { background: #fee2e2; color: #991b1b; }
    .status-Awaiting-Payment { background: #fef3c7; color: #92400e; }
    .status-Payment-Submitted { background: #dbeafe; color: #1e40af; }
    .order-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .btn-action { padding: 8px 18px; border: none; border-radius: 8px; font-size: 0.83rem; font-weight: 600; cursor: pointer; transition: all 0.25s; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .btn-return { background: #059669; color: #fff; }
    .btn-return:hover { background: #047857; }
    .btn-cancel { background: #ef4444; color: #fff; }
    .btn-cancel:hover { background: #dc2626; }
    .btn-detail { background: #f3f4f6; color: #374151; }
    .btn-detail:hover { background: #e5e7eb; }
    .empty-orders { text-align: center; padding: 60px 20px; color: #888; }
    .empty-orders i { font-size: 48px; color: #ddd; margin-bottom: 12px; }
    .empty-orders p { font-size: 1rem; }
    .product-names { font-size: 0.85rem; color: #6b7280; max-width: 250px; }
    @media (max-width: 640px) {
        .order-card { flex-direction: column; align-items: stretch; }
        .order-info { gap: 12px; }
        .product-names { max-width: 100%; }
    }
</style>

<section class="orders-section">
    <h2><i class='bx bx-package'></i> My Orders</h2>

    <?php if ($order_result && mysqli_num_rows($order_result) > 0): ?>
        <?php while ($order = mysqli_fetch_assoc($order_result)): ?>
            <div class="order-card">
                <div class="order-info">
                    <div class="field">
                        <div class="label">Order #</div>
                        <div class="value"><?php echo $order['order_id']; ?></div>
                    </div>
                    <div class="field">
                        <div class="label">Products</div>
                        <div class="value product-names"><?php echo $order['product_names']; ?></div>
                    </div>
                    <div class="field">
                        <div class="label">Total</div>
                        <div class="value">Rp <?php echo number_format($order['grand_total']); ?></div>
                    </div>
                    <div class="field">
                        <div class="label">Date</div>
                        <div class="value"><?php echo date("d M Y", strtotime($order['created_at'])); ?></div>
                    </div>
                    <div class="field">
                        <div class="label">Status</div>
                        <div class="value"><span class="status-badge status-<?php echo str_replace(' ', '-', $order['order_status']); ?>"><?php echo $order['order_status']; ?></span></div>
                    </div>
                </div>
                <div class="order-actions">
                    <a href="history_order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn-action btn-detail"><i class='bx bx-detail'></i> Details</a>
                    <?php if ($order['payment_method'] == 'Transfer' && $order['order_status'] == 'Awaiting Payment'): ?>
                        <a href="upload_proof.php?order_id=<?php echo $order['order_id']; ?>" class="btn-action btn-return"><i class='bx bx-upload'></i> Upload Proof</a>
                    <?php endif; ?>
                    <?php if ($order['order_status'] == 'Completed'): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Return this order?');">
                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                            <input type="hidden" name="action" value="Returned">
                            <button type="submit" class="btn-action btn-return"><i class='bx bx-undo'></i> Return</button>
                        </form>
                    <?php elseif (in_array($order['order_status'], ['Paid', 'Pending', 'Processing', 'Awaiting Payment'])): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Cancel this order?');">
                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                            <input type="hidden" name="action" value="Cancelled">
                            <button type="submit" class="btn-action btn-cancel"><i class='bx bx-x-circle'></i> Cancel</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-orders">
            <i class='bx bx-package'></i>
            <p>You have not placed any orders yet.</p>
            <a href="index.php" class="btn-action btn-return" style="margin-top:12px; display:inline-flex;"><i class='bx bx-shopping-bag'></i> Start Shopping</a>
        </div>
    <?php endif; ?>
</section>

<?php include("footer.php") ?>
</body>
</html>
