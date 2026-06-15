<?php
session_start();
ob_start(); 
include("header.php");
include("database.php");

$cart_items = [];
$empty_message = '';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    $cart_query = "SELECT * FROM cart_mast WHERE user_id='$user_id'";
    $cart_result = mysqli_query($conn, $cart_query);

    if ($cart_result) {
        $cart = mysqli_fetch_assoc($cart_result);

        if ($cart) {
            $cart_id = $cart['cart_id'];

            $cart_items_query = "
            SELECT cd.cart_detail_id, cd.qnt, cd.size, cd.color, cd.message, pm.p_name, pm.price, pm.p_img1, pm.p_id 
            FROM cart_detail cd
            JOIN product_mast pm ON cd.p_id = pm.p_id
            WHERE cd.cart_id='$cart_id'
            ";
            $cart_items_result = mysqli_query($conn, $cart_items_query);

            if ($cart_items_result) {
                $total = 0;
                $gst_rate = 0.02; 

                if (mysqli_num_rows($cart_items_result) > 0) {
                    while ($cart_item = mysqli_fetch_assoc($cart_items_result)) {
                        $item_total = $cart_item['price'] * $cart_item['qnt'];
                        $total += $item_total;
                        
                        $cart_items[] = $cart_item;
                    }
                    $gst = $total * $gst_rate;
                    $grand_total = $total + $gst;
                } else {
                    $empty_message = "Your cart is empty.";
                }
            } else {
                $empty_message = "Error fetching cart items: " . mysqli_error($conn);
            }
        } else {
            $empty_message = "Your cart is empty.";
        }
    } else {
        $empty_message = "Error fetching cart: " . mysqli_error($conn);
    }
} else {
    echo "<p style='margin-top:7%'>Please log in to view your cart.</p>";
    exit;
}

if (isset($_POST['update_cart'])) {
    $cart_detail_id = $_POST['cart_detail_id'];
    $new_quantity = $_POST['quantity'];

    $update_query = "UPDATE cart_detail SET qnt='$new_quantity' WHERE cart_detail_id='$cart_detail_id'";
    if (mysqli_query($conn, $update_query)) {
        header("Location: " . htmlspecialchars($_SERVER['PHP_SELF']));
        exit();
    } else {
        $empty_message = "Failed to update cart: " . mysqli_error($conn);
    }
}

if (isset($_POST['delete_item'])) {
    $cart_detail_id = $_POST['cart_detail_id'];

    $delete_query = "DELETE FROM cart_detail WHERE cart_detail_id='$cart_detail_id'";
    if (mysqli_query($conn, $delete_query)) {
        header("Location: " . htmlspecialchars($_SERVER['PHP_SELF']));
        exit();
    } else {
        $empty_message = "Failed to delete product: " . mysqli_error($conn);
    }
}

if (isset($_POST['buy_all'])) {
    header("Location: checkout.php?cart_id=$cart_id");
    exit();
}

if (isset($_POST['buy_item'])) {
    $cart_detail_id = $_POST['cart_detail_id'];
    header("Location: checkout.php?cart_detail_id=$cart_detail_id");
    exit();
}
?>

<section class="cart-section">
    <div class="cart-container">
        <div class="cart-header">
            <h1><i class='bx bx-cart'></i> Shopping Cart</h1>
            <p class="cart-subtitle"><?php echo count($cart_items); ?> item(s) in your cart</p>
        </div>

        <?php if ($empty_message): ?>
            <div class="cart-empty">
                <i class='bx bx-cart-alt'></i>
                <p><?php echo $empty_message; ?></p>
                <a href="index.php" class="continue-link"><i class='bx bx-arrow-back'></i> Continue Shopping</a>
            </div>
        <?php elseif (count($cart_items) > 0): ?>
            <div class="cart-items-wrapper">
                <?php foreach ($cart_items as $cart_item): ?>
                    <div class="cart-item-card">
                        <div class="cart-item-img">
                            <a href="detail.php?p_id=<?php echo $cart_item['p_id']; ?>">
                                <img src="img/<?php echo $cart_item['p_img1']; ?>" alt="<?php echo $cart_item['p_name']; ?>">
                            </a>
                        </div>
                        <div class="cart-item-detail">
                            <a href="detail.php?p_id=<?php echo $cart_item['p_id']; ?>" class="cart-item-name"><?php echo $cart_item['p_name']; ?></a>
                            <div class="cart-item-meta">
                                <span class="cart-item-size"><i class='bx bx-ruler'></i> Size: <?php echo $cart_item['size']; ?></span>
                                <?php if (!empty($cart_item['color'])): ?>
                                    <span class="cart-item-size"><i class='bx bx-palette'></i> Color: <?php echo $cart_item['color']; ?></span>
                                <?php endif; ?>
                                <span class="cart-item-price">Rp <?php echo number_format($cart_item['price']); ?></span>
                            </div>
                            <?php if (!empty($cart_item['message'])): ?>
                                <div class="cart-item-note"><i class='bx bx-message-detail'></i> <?php echo htmlspecialchars($cart_item['message']); ?></div>
                            <?php endif; ?>
                            <div class="cart-item-actions">
                                <form method="POST" class="qty-form">
                                    <input type="hidden" name="cart_detail_id" value="<?php echo $cart_item['cart_detail_id']; ?>">
                                    <input type="hidden" name="update_cart" value="1">
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn qty-minus" onclick="this.parentNode.closest('form').querySelector('input[name=quantity]').stepDown(); this.parentNode.closest('form').submit();">−</button>
                                        <input type="number" name="quantity" value="<?php echo $cart_item['qnt']; ?>" min="1" readonly>
                                        <button type="button" class="qty-btn qty-plus" onclick="this.parentNode.closest('form').querySelector('input[name=quantity]').stepUp(); this.parentNode.closest('form').submit();">+</button>
                                    </div>
                                    <button type="submit" class="qty-update-btn" name="update_cart"><i class='bx bx-refresh'></i></button>
                                </form>
                                <div class="cart-item-total">
                                    <span class="total-label">Subtotal</span>
                                    <span class="total-value">Rp <?php echo number_format($cart_item['price'] * $cart_item['qnt']); ?></span>
                                </div>
                                <div class="cart-item-buttons">
                                    <form method="POST" onsubmit="return confirm('Remove this item?');">
                                        <input type="hidden" name="cart_detail_id" value="<?php echo $cart_item['cart_detail_id']; ?>">
                                        <button type="submit" name="delete_item" class="btn-delete" title="Remove"><i class='bx bx-trash'></i></button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="cart_detail_id" value="<?php echo $cart_item['cart_detail_id']; ?>">
                                        <button type="submit" name="buy_item" class="btn-buy-now"><i class='bx bx-credit-card'></i> Buy Now</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary-card">
                <div class="summary-row">
                    <span>Subtotal (<?php echo count($cart_items); ?> items)</span>
                    <span>Rp <?php echo number_format($total); ?></span>
                </div>
                <div class="summary-row">
                    <span>GST (2%)</span>
                    <span>Rp <?php echo number_format($gst); ?></span>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-row summary-grand">
                    <span>Grand Total</span>
                    <span>Rp <?php echo number_format($grand_total); ?></span>
                </div>
                <form method="POST">
                    <button type="submit" name="buy_all" class="btn-checkout"><i class='bx bx-cart-download'></i> Checkout All</button>
                </form>
                <a href="index.php" class="continue-link"><i class='bx bx-arrow-back'></i> Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.cart-section {
    padding: 40px 10%;
    min-height: 60vh;
    margin-top: 80px;
}
.cart-container {
    max-width: 820px;
    margin: 0 auto;
}
.cart-header {
    text-align: center;
    margin-bottom: 32px;
}
.cart-header h1 {
    font-size: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: var(--text);
}
.cart-header h1 i {
    color: var(--primary);
}
.cart-subtitle {
    color: var(--text-muted);
    font-size: 14px;
    margin-top: 4px;
}
.cart-empty {
    text-align: center;
    padding: 60px 20px;
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
}
.cart-empty i {
    font-size: 64px;
    color: var(--text-muted);
    margin-bottom: 16px;
}
.cart-empty p {
    font-size: 16px;
    color: var(--text-secondary);
    margin-bottom: 20px;
}
.cart-items-wrapper {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 24px;
}
.cart-item-card {
    display: flex;
    gap: 20px;
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
    padding: 20px;
    transition: var(--transition);
}
.cart-item-card:hover {
    box-shadow: var(--shadow);
    border-color: var(--primary-light);
}
.cart-item-img {
    width: 120px;
    min-width: 120px;
    height: 140px;
    border-radius: var(--radius-sm);
    overflow: hidden;
    background: var(--bg);
}
.cart-item-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.cart-item-detail {
    flex: 1;
    display: flex;
    flex-direction: column;
}
.cart-item-name {
    font-size: 16px;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 8px;
    transition: var(--transition);
}
.cart-item-name:hover {
    color: var(--primary);
}
.cart-item-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.cart-item-size {
    font-size: 13px;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 4px;
}
.cart-item-size i {
    font-size: 16px;
}
.cart-item-note {
    font-size: 12px;
    color: #6b7280;
    margin-bottom: 8px;
    font-style: italic;
    display: flex;
    align-items: center;
    gap: 4px;
}
.cart-item-price {
    font-size: 16px;
    font-weight: 700;
    color: var(--primary);
}
.cart-item-actions {
    margin-top: auto;
}
.qty-form {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
}
.qty-control {
    display: flex;
    align-items: center;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    overflow: hidden;
}
.qty-btn {
    width: 32px;
    height: 32px;
    border: none;
    background: var(--bg);
    color: var(--text);
    font-size: 18px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
}
.qty-btn:hover {
    background: var(--primary-light);
    color: var(--primary);
}
.qty-control input {
    width: 48px;
    height: 32px;
    border: none;
    border-left: 1.5px solid var(--border);
    border-right: 1.5px solid var(--border);
    text-align: center;
    font-size: 14px;
    font-weight: 600;
    color: var(--text);
    background: var(--card-bg);
    outline: none;
}
.qty-update-btn {
    width: 32px;
    height: 32px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    background: var(--card-bg);
    color: var(--text-muted);
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
}
.qty-update-btn:hover {
    border-color: var(--primary);
    color: var(--primary);
}
.cart-item-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-top: 12px;
    border-top: 1px solid var(--border);
}
.total-label {
    font-size: 13px;
    color: var(--text-muted);
}
.total-value {
    font-size: 17px;
    font-weight: 700;
    color: var(--text);
}
.cart-item-buttons {
    display: flex;
    gap: 8px;
}
.btn-delete {
    padding: 8px 14px;
    border: 1.5px solid #fecaca;
    border-radius: var(--radius-sm);
    background: #fef2f2;
    color: #dc2626;
    cursor: pointer;
    transition: var(--transition);
    font-size: 16px;
    display: flex;
    align-items: center;
}
.btn-delete:hover {
    background: #dc2626;
    color: #fff;
    border-color: #dc2626;
}
.btn-buy-now {
    padding: 8px 18px;
    border: none;
    border-radius: var(--radius-sm);
    background: var(--primary);
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 4px;
}
.btn-buy-now:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(5,150,105,0.3);
}
.cart-summary-card {
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
    padding: 24px 28px;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    font-size: 14px;
    color: var(--text-secondary);
}
.summary-grand {
    font-size: 18px;
    font-weight: 700;
    color: var(--text);
}
.summary-divider {
    height: 1px;
    background: var(--border);
    margin: 8px 0;
}
.btn-checkout {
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
    margin-top: 16px;
}
.btn-checkout:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(5,150,105,0.35);
}
.continue-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--text-muted);
    font-size: 14px;
    margin-top: 16px;
    transition: var(--transition);
}
.continue-link:hover {
    color: var(--primary);
    gap: 10px;
}
@media (max-width: 640px) {
    .cart-item-card {
        flex-direction: column;
    }
    .cart-item-img {
        width: 100%;
        height: 200px;
    }
    .cart-item-meta {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }
}
</style>

<?php
include("footer.php");
ob_end_flush(); 
?>
</body>
</html>
