<?php
session_start();
include("header.php");
include("database.php");

if (!isset($_SESSION['user_id'])) {
    echo "<p>Please log in to view your order details.</p>";
    exit();
}

$user_id = $_SESSION['user_id'];
$payment_method = $_GET['payment_method'] ?? '';

if (!in_array($payment_method, ['cash on delivery', 'google_pay', 'credit_debit_card'])) {
    echo "<p>Invalid payment method.</p>";
    exit();
}

$order_query = "
    SELECT om.order_id, om.order_date, bm.first_name, bm.last_name, bm.address, bm.city, bm.state, bm.pincode, bm.phone, bm.country, bm.payment_method, bm.total_amount, bm.gst, bm.grand_total
    FROM order_mast om
    JOIN bill_mast bm ON om.user_id = bm.user_id
    WHERE om.user_id = '$user_id' ORDER BY om.order_date DESC LIMIT 1
";
$order_result = mysqli_query($conn, $order_query);

if ($order_result && mysqli_num_rows($order_result) > 0) {
    $order_details = mysqli_fetch_assoc($order_result);
} else {
    echo "<p>No order details found.</p>";
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .order-container {
            width: 80%;
            margin: 40px auto;
            background-color: #fff;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h3 {
            text-align: center;
        }
        .order-summary {
            margin-bottom: 20px;
        }
        .order-summary p {
            font-size: 16px;
            color: #333;
            margin: 5px 0;
        }
        .order-summary strong {
            color: #000;
        }
        .order-summary .payment-method {
            margin-top: 20px;
            padding: 10px;
            background-color: #f2f2f2;
            border: 1px solid #ddd;
        }
    </style>
</head>
<body>

<div class="order-container" style="margin-top: 7%;">
    <h3>Order Details</h3>
    <div class="order-summary">
        <p><strong>Order ID:</strong> <?php echo $order_details['order_id']; ?></p>
        <p><strong>Order Date:</strong> <?php echo $order_details['order_date']; ?></p>
        <p><strong>Name:</strong> <?php echo $order_details['first_name'] . " " . $order_details['last_name']; ?></p>
        <p><strong>Address:</strong> <?php echo $order_details['address'] . ", " . $order_details['city'] . ", " . $order_details['state'] . ", " . $order_details['pincode'] . ", " . $order_details['country']; ?></p>
        <p><strong>Phone:</strong> <?php echo $order_details['phone']; ?></p>
        <p><strong>Payment Method:</strong> <?php echo ucwords(str_replace('_', ' ', $payment_method)); ?></p>
    </div>

    <div class="order-summary">
        <p><strong>Total Amount:</strong> Rp <?php echo $order_details['total_amount']; ?></p>
        <p><strong>GST:</strong> Rp <?php echo $order_details['gst']; ?></p>
        <p><strong>Grand Total:</strong> Rp <?php echo $order_details['grand_total']; ?></p>
    </div>

    <?php if ($payment_method === 'cod'): ?>
        <div class="payment-method">
            <p>You have chosen <strong>Cash on Delivery</strong>. Please have the exact amount ready for delivery.</p>
        </div>
    <?php elseif ($payment_method === 'google_pay' || $payment_method === 'credit_debit_card'): ?>
        <div class="payment-method">
            <p>You have chosen <strong><?php echo ucwords(str_replace('_', ' ', $payment_method)); ?></strong> for payment. Please follow the instructions to complete your payment.</p>
        </div>
    <?php endif; ?>

</div>

<?php include("footer.php"); ?>

</body>
</html>
