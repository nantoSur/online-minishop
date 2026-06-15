<?php
session_start();
include("header.php");
include("database.php");
if (!isset($_SESSION['user_id'])) {
    echo "<p>Please log in to view your order details.</p>";
    exit();
}
$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;
if (!$order_id) {
    echo "<p>Order ID is missing.</p>";
    exit();
}
$order_query = "
    SELECT 
        om.order_id, 
        pm.p_name, 
        pm.p_img1, 
        pm.p_id,
        bm.total_amount,
        bm.gst, 
        bm.grand_total, 
        om.order_status, 
        bm.created_at, 
        bm.first_name,
        bm.last_name, 
        bm.address, 
        bm.city,
        bm.state,
        bm.pincode, 
        bm.phone, 
        bm.payment_method,
        bm.payment_proof,
        od.size,
        od.color,
        od.message,
        od.quantity
    FROM 
        order_mast om
    JOIN 
        order_detail od ON om.order_id = od.order_id
    JOIN 
        bill_mast bm ON od.bill_id = bm.bill_id
    JOIN 
        product_mast pm ON od.p_id = pm.p_id
    WHERE 
        om.user_id = '$user_id' AND om.order_id = '$order_id'
";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) > 0) {
    $order = mysqli_fetch_all($order_result, MYSQLI_ASSOC);
} else {
    echo "<p>Order not found.</p>";
    exit();
}
?>

<section class="order-detail-section">
    <div class="order-detail-container">
        <div class="back-top">
            <a href="my_orders.php" class="back-link"><i class='bx bx-arrow-back'></i> My Orders</a>
        </div>

        <div class="order-header">
            <div class="order-id-group">
                <h1>Order #<?php echo $order[0]['order_id']; ?></h1>
                <span class="status-badge status-<?php echo str_replace(' ', '-', $order[0]['order_status']); ?>"><?php echo $order[0]['order_status']; ?></span>
            </div>
            <p class="order-date">Placed on <?php echo date("d F Y, H:i", strtotime($order[0]['created_at'])); ?></p>
        </div>

        <div class="order-grid">
            <div class="order-items-card">
                <h3><i class='bx bx-package'></i> Items Ordered</h3>
                <div class="items-list">
                    <?php foreach ($order as $product): ?>
                        <div class="item-card">
                            <a href="detail.php?p_id=<?php echo $product['p_id']; ?>" class="item-img">
                                <img src="img/<?php echo $product['p_img1']; ?>" alt="<?php echo $product['p_name']; ?>">
                            </a>
                            <div class="item-info">
                                <a href="detail.php?p_id=<?php echo $product['p_id']; ?>" class="item-name"><?php echo $product['p_name']; ?></a>
                                <div class="item-meta">
                                    <span><i class='bx bx-ruler'></i> Size: <?php echo $product['size']; ?></span>
                                    <?php if (!empty($product['color'])): ?>
                                        <span><i class='bx bx-palette'></i> Color: <?php echo $product['color']; ?></span>
                                    <?php endif; ?>
                                    <span><i class='bx bx-sort'></i> Qty: <?php echo $product['quantity']; ?></span>
                                </div>
                                <?php if (!empty($product['message'])): ?>
                                    <div class="item-note"><i class='bx bx-message-detail'></i> <?php echo htmlspecialchars($product['message']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="price-summary">
                    <div class="price-row">
                        <span>Subtotal</span>
                        <span>Rp <?php echo number_format($order[0]['total_amount']); ?></span>
                    </div>
                    <div class="price-row">
                        <span>GST (2%)</span>
                        <span>Rp <?php echo number_format($order[0]['gst']); ?></span>
                    </div>
                    <div class="divider"></div>
                    <div class="price-row grand">
                        <span>Grand Total</span>
                        <span>Rp <?php echo number_format($order[0]['grand_total']); ?></span>
                    </div>
                </div>
            </div>

            <div class="order-sidebar">
                <div class="info-card">
                    <h3><i class='bx bx-user'></i> Billing Info</h3>
                    <div class="info-row">
                        <span class="info-label">Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($order[0]['first_name'] . ' ' . $order[0]['last_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Address</span>
                        <span class="info-value"><?php echo htmlspecialchars($order[0]['address']); ?>, <?php echo htmlspecialchars($order[0]['city']); ?>, <?php echo htmlspecialchars($order[0]['state']); ?> - <?php echo $order[0]['pincode']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Phone</span>
                        <span class="info-value"><?php echo $order[0]['phone']; ?></span>
                    </div>
                </div>

                <div class="info-card">
                    <h3><i class='bx bx-credit-card'></i> Payment</h3>
                    <div class="info-row">
                        <span class="info-label">Method</span>
                        <span class="info-value"><?php echo $order[0]['payment_method']; ?></span>
                    </div>
                    <?php if ($order[0]['payment_method'] == 'Transfer' && $order[0]['payment_proof']): ?>
                    <div class="info-row">
                        <span class="info-label">Proof</span>
                        <span class="info-value">
                            <a href="img/bukti/<?php echo $order[0]['payment_proof']; ?>" target="_blank" class="proof-link"><i class='bx bx-image'></i> View Uploaded Proof</a>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.order-detail-section {
    padding: 40px 10%;
    margin-top: 80px;
    min-height: 60vh;
}
.order-detail-container {
    max-width: 900px;
    margin: 0 auto;
}
.back-top {
    margin-bottom: 20px;
}
.back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--text-muted);
    font-size: 14px;
    font-weight: 500;
    transition: var(--transition);
    text-decoration: none;
}
.back-link:hover {
    color: var(--primary);
    gap: 10px;
}
.order-header {
    margin-bottom: 28px;
}
.order-id-group {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 6px;
}
.order-id-group h1 {
    font-size: 26px;
    color: var(--text);
}
.order-date {
    color: var(--text-muted);
    font-size: 14px;
}
.status-badge {
    display: inline-block;
    padding: 4px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}
.status-Completed, .status-Paid { background: #d1fae5; color: #065f46; }
.status-Processing { background: #dbeafe; color: #1e40af; }
.status-Pending { background: #fef3c7; color: #92400e; }
.status-Cancelled { background: #fee2e2; color: #991b1b; }
.status-Returned { background: #fce7f3; color: #9d174d; }
.status-Awaiting-Payment { background: #fef3c7; color: #92400e; }
.status-Payment-Submitted { background: #dbeafe; color: #1e40af; }
.order-grid {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 24px;
    align-items: start;
}
.order-items-card, .info-card {
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
    padding: 24px;
}
.order-items-card h3, .info-card h3 {
    font-size: 16px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text);
}
.order-items-card h3 i, .info-card h3 i {
    color: var(--primary);
}
.items-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 20px;
}
.item-card {
    display: flex;
    gap: 14px;
    padding: 12px;
    background: var(--bg);
    border-radius: var(--radius-sm);
}
.item-img {
    width: 72px;
    min-width: 72px;
    height: 84px;
    border-radius: 6px;
    overflow: hidden;
}
.item-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.item-info {
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.item-name {
    font-size: 14px;
    font-weight: 600;
    color: var(--text);
    transition: var(--transition);
    text-decoration: none;
}
.item-name:hover {
    color: var(--primary);
}
.item-meta {
    display: flex;
    gap: 16px;
    margin-top: 6px;
    font-size: 12px;
    color: var(--text-muted);
}
.item-meta i {
    font-size: 14px;
    vertical-align: middle;
    margin-right: 2px;
}
.item-note {
    font-size: 12px;
    color: #6b7280;
    margin-top: 4px;
    font-style: italic;
    display: flex;
    align-items: center;
    gap: 4px;
}
.price-summary {
    padding-top: 16px;
    border-top: 1px solid var(--border);
}
.price-row {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
    font-size: 14px;
    color: var(--text-secondary);
}
.price-row.grand {
    font-size: 18px;
    font-weight: 700;
    color: var(--text);
}
.divider {
    height: 1px;
    background: var(--border);
    margin: 4px 0;
}
.info-card {
    margin-bottom: 16px;
}
.info-card:last-child {
    margin-bottom: 0;
}
.info-row {
    padding: 10px 0;
    border-bottom: 1px solid var(--border);
}
.info-row:last-child {
    border-bottom: none;
}
.info-label {
    display: block;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    margin-bottom: 2px;
}
.info-value {
    font-size: 14px;
    color: var(--text);
    font-weight: 500;
}
.proof-link {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.proof-link:hover {
    text-decoration: underline;
}
@media (max-width: 768px) {
    .order-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include("footer.php")?>
</body>
</html>
