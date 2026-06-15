<?php
session_start();
include("header.php");
include("database.php");
$gst_rate = 0.02; 
$checkout_items = [];
$total = 0;
$gst = 0;
$grand_total = 0;
if (!isset($_SESSION['user_id'])) {
    echo "<p>Please log in to proceed to checkout.</p>";
    exit();
}

$user_id = $_SESSION['user_id'];

if (isset($_GET['cart_detail_id'])) {
    $cart_detail_id = $_GET['cart_detail_id'];
    $cart_query = "
        SELECT cd.qnt, cd.size, cd.color, cd.message, pm.p_name, pm.price, pm.p_img1, pm.p_id 
        FROM cart_detail cd 
        JOIN product_mast pm ON cd.p_id = pm.p_id 
        WHERE cd.cart_detail_id = '$cart_detail_id'";
}
if (isset($_GET['cart_id'])) {
    $cart_id = $_GET['cart_id'];
    $cart_query = "
        SELECT cd.qnt, cd.size, cd.color, cd.message, pm.p_name, pm.price, pm.p_img1, pm.p_id 
        FROM cart_detail cd 
        JOIN product_mast pm ON cd.p_id = pm.p_id 
        WHERE cd.cart_id = '$cart_id'";
}

$cart_result = mysqli_query($conn, $cart_query);

if ($cart_result && mysqli_num_rows($cart_result) > 0) {
    $checkout_items = mysqli_fetch_all($cart_result, MYSQLI_ASSOC);
    foreach ($checkout_items as $item) {
        $item_total = $item['price'] * $item['qnt'];
        $total += $item_total;
    }
    $gst = $total * $gst_rate;
    $grand_total = $total + $gst;
} else {
    echo "<p>Error fetching items: " . mysqli_error($conn) . "</p>";
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_SESSION['email'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $pincode = $_POST['pincode'];
    $phone = $_POST['phone'];
    $payment_method = $_POST['payment_method'];
    $country = $_POST['country'];

    if (empty($email) || empty($first_name) || empty($last_name) || empty($address) || empty($city) || empty($state) || empty($pincode) || empty($phone) || empty($payment_method) || empty($country)) {
        echo "<p>All fields are required. Please fill in all details.</p>";
    } else {
        $order_status = ($payment_method === 'Transfer') ? 'Awaiting Payment' : 'Processing';
        $bill_query = "
            INSERT INTO bill_mast (user_id, email, first_name, last_name, address, city, state, pincode, phone, payment_method, country, total_amount, gst, grand_total)
            VALUES ('$user_id', '$email', '$first_name', '$last_name', '$address', '$city', '$state', '$pincode', '$phone', '$payment_method', '$country', '$total', '$gst', '$grand_total')";
        
        if (mysqli_query($conn, $bill_query)) {
            $bill_id = mysqli_insert_id($conn);
            $order_query = "INSERT INTO order_mast (user_id, order_status) VALUES ('$user_id', '$order_status')";
            if (mysqli_query($conn, $order_query)) {
                $order_id = mysqli_insert_id($conn);
                foreach ($checkout_items as $item) {
                    $p_id = $item['p_id'];
                    $quantity = $item['qnt'];
                    $size = $item['size'];
                    $color = $item['color'] ?? '';
                    $message = $item['message'] ?? '';
                    $price = $item['price'];
                    $item_total = $price * $quantity;

                    $order_detail_query = "
                        INSERT INTO order_detail (order_id, user_id, bill_id, p_id, quantity, size, color, message, price, total)
                        VALUES ('$order_id', '$user_id', '$bill_id', '$p_id', '$quantity', '$size', '$color', '$message', '$price', '$item_total')";

                    if (mysqli_query($conn, $order_detail_query)) {
                        $stock_update_query = "
                            UPDATE product_mast 
                            SET stock = stock - '$quantity'
                            WHERE p_id = '$p_id'";
                        mysqli_query($conn, $stock_update_query);
                    } else {
                        echo "<p>Error saving order details for product ID $p_id: " . mysqli_error($conn) . "</p>";
                        exit();
                    }
                }
                if ($payment_method === 'Transfer') {
                    echo "<script>alert('Order placed! Please upload your payment proof to complete the order.'); window.location.href = 'upload_proof.php?order_id=$order_id';</script>";
                } else {
                    echo "<script>alert('Order placed successfully!'); window.location.href = 'my_orders.php';</script>";
                }
                exit();
            } else {
                echo "<p>Error saving order: " . mysqli_error($conn) . "</p>";
            }
        } else {
            echo "<p>Error saving billing details: " . mysqli_error($conn) . "</p>";
        }
    }
}
?>

<section class="checkout-section">
    <div class="checkout-container">
        <div class="checkout-left">
            <h2 class="checkout-heading"><i class='bx bx-credit-card'></i> Checkout</h2>
            <form id="checkoutForm" method="POST">
                <div class="form-card">
                    <h3><i class='bx bx-user'></i> Billing Details</h3>
                    <div class="form-group">
                        <label>Email</label>
                        <div class="email-display"><?php echo $_SESSION['email']; ?></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input type="text" id="first_name" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input type="text" id="last_name" name="last_name" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3" required></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" name="city" required>
                        </div>
                        <div class="form-group">
                            <label for="state">State</label>
                            <input type="text" id="state" name="state" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pincode">PIN Code</label>
                            <input type="text" id="pincode" name="pincode" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="tel" id="phone" name="phone" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="country">Country</label>
                        <input type="text" id="country" name="country" value="Indonesia" required>
                    </div>
                </div>

                <div class="form-card">
                    <h3><i class='bx bx-wallet'></i> Payment Method</h3>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="COD" required onchange="togglePayment()">
                            <div class="payment-card">
                                <i class='bx bx-money'></i>
                                <div>
                                    <strong>Cash on Delivery</strong>
                                    <span>Pay when you receive</span>
                                </div>
                            </div>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Transfer" required onchange="togglePayment()">
                            <div class="payment-card">
                                <i class='bx bx-transfer-alt'></i>
                                <div>
                                    <strong>Bank Transfer</strong>
                                    <span>Upload proof after ordering</span>
                                </div>
                            </div>
                        </label>
                    </div>
                    <div id="transferInfo" class="transfer-info" style="display:none;">
                        <p><i class='bx bx-info-circle'></i> After placing the order, you can upload your payment proof from the My Orders page. Your order will be processed once the payment is confirmed.</p>
                    </div>
                </div>

                <button type="submit" class="checkout-btn"><i class='bx bx-check-circle'></i> Place Order</button>
            </form>
        </div>
        <div class="checkout-right">
            <div class="order-summary-card">
                <h3><i class='bx bx-receipt'></i> Order Summary</h3>
                <?php if (count($checkout_items) > 0): ?>
                    <div class="checkout-items">
                        <?php foreach ($checkout_items as $item): ?>
                            <div class="checkout-item">
                                <img src="img/<?php echo $item['p_img1']; ?>" alt="<?php echo $item['p_name']; ?>">
                                <div class="checkout-item-info">
                                    <p class="checkout-item-name"><?php echo $item['p_name']; ?></p>
                                    <p class="checkout-item-meta"><?php echo $item['qnt']; ?> x Rp <?php echo number_format($item['price']); ?> <span class="size">Size: <?php echo $item['size']; ?></span><?php if (!empty($item['color'])): ?> <span class="size">Color: <?php echo $item['color']; ?></span><?php endif; ?></p>
                                    <?php if (!empty($item['message'])): ?>
                                        <p class="checkout-item-note"><i class='bx bx-message-detail'></i> <?php echo htmlspecialchars($item['message']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <p class="checkout-item-total">Rp <?php echo number_format($item['price'] * $item['qnt']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="checkout-totals">
                        <div class="total-row">
                            <span>Subtotal</span>
                            <span>Rp <?php echo number_format($total); ?></span>
                        </div>
                        <div class="total-row">
                            <span>GST (2%)</span>
                            <span>Rp <?php echo number_format($gst); ?></span>
                        </div>
                        <div class="total-divider"></div>
                        <div class="total-row grand">
                            <span>Grand Total</span>
                            <span>Rp <?php echo number_format($grand_total); ?></span>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="empty-msg">No items in your checkout.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.checkout-section {
    padding: 40px 10%;
    min-height: 70vh;
    margin-top: 80px;
}
.checkout-container {
    max-width: 1100px;
    margin: 0 auto;
    display: flex;
    gap: 32px;
    align-items: flex-start;
}
.checkout-left {
    flex: 1.2;
}
.checkout-right {
    width: 380px;
    min-width: 320px;
}
.checkout-heading {
    font-size: 24px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text);
}
.checkout-heading i {
    color: var(--primary);
}
.form-card {
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
    padding: 24px;
    margin-bottom: 16px;
}
.form-card h3 {
    font-size: 16px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--text);
}
.form-card h3 i {
    color: var(--primary);
}
.form-group {
    margin-bottom: 14px;
}
.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-secondary);
    margin-bottom: 4px;
}
.form-group input,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    font-size: 14px;
    color: var(--text);
    outline: none;
    transition: var(--transition);
    background: var(--bg);
}
.form-group input:focus,
.form-group textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(5,150,105,0.1);
    background: #fff;
}
.form-row {
    display: flex;
    gap: 14px;
}
.form-row .form-group {
    flex: 1;
}
.email-display {
    padding: 10px 12px;
    background: var(--primary-bg);
    border: 1px solid var(--primary-light);
    border-radius: var(--radius-sm);
    color: var(--text-secondary);
    font-size: 14px;
}
.payment-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.payment-option {
    cursor: pointer;
}
.payment-option input {
    display: none;
}
.payment-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    transition: var(--transition);
    background: var(--bg);
}
.payment-option input:checked + .payment-card {
    border-color: var(--primary);
    background: var(--primary-bg);
    box-shadow: 0 0 0 3px rgba(5,150,105,0.1);
}
.payment-card i {
    font-size: 28px;
    color: var(--primary);
}
.payment-card div {
    display: flex;
    flex-direction: column;
}
.payment-card strong {
    font-size: 14px;
    color: var(--text);
}
.payment-card span {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 2px;
}
.transfer-info {
    background: #fff7ed;
    border: 1px solid #fbbf24;
    border-radius: var(--radius-sm);
    padding: 12px 16px;
    margin-top: 12px;
    font-size: 13px;
    color: #92400e;
}
.transfer-info i {
    margin-right: 4px;
}
.checkout-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: var(--radius-sm);
    background: var(--primary);
    color: #fff;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.checkout-btn:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(5,150,105,0.35);
}
.order-summary-card {
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
    padding: 24px;
    position: sticky;
    top: 100px;
}
.order-summary-card h3 {
    font-size: 16px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--text);
}
.order-summary-card h3 i {
    color: var(--primary);
}
.checkout-items {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 16px;
    max-height: 360px;
    overflow-y: auto;
}
.checkout-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px;
    background: var(--bg);
    border-radius: var(--radius-sm);
}
.checkout-item img {
    width: 56px;
    height: 64px;
    object-fit: cover;
    border-radius: 4px;
}
.checkout-item-info {
    flex: 1;
    min-width: 0;
}
.checkout-item-name {
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.checkout-item-meta {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 2px;
}
.checkout-item-meta .size {
    margin-left: 6px;
}
.checkout-item-note {
    font-size: 11px;
    color: #6b7280;
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 4px;
    font-style: italic;
}
.checkout-item-total {
    font-size: 14px;
    font-weight: 700;
    color: var(--text);
    white-space: nowrap;
}
.checkout-totals {
    padding-top: 12px;
    border-top: 1px solid var(--border);
}
.total-row {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
    font-size: 14px;
    color: var(--text-secondary);
}
.total-row.grand {
    font-size: 18px;
    font-weight: 700;
    color: var(--text);
}
.total-divider {
    height: 1px;
    background: var(--border);
    margin: 4px 0;
}
.empty-msg {
    color: var(--text-muted);
    text-align: center;
    padding: 20px;
}
@media (max-width: 768px) {
    .checkout-container {
        flex-direction: column;
    }
    .checkout-right {
        width: 100%;
        min-width: 0;
    }
    .form-row {
        flex-direction: column;
        gap: 0;
    }
}
</style>

<script>
function togglePayment() {
    const method = document.querySelector('input[name="payment_method"]:checked');
    document.getElementById('transferInfo').style.display = (method && method.value === 'Transfer') ? 'block' : 'none';
}
</script>

<?php include("footer.php"); ?>
</body>
</html>
