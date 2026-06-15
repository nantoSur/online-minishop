<?php
session_start();
include("database.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_SESSION['user_id'])) {
        header("location:login.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $p_id = $_POST['p_id'];
    $size = $_POST['size'];
    $qnt = $_POST['qnt'];
    $color = $_POST['color'] ?? '';
    $message = $_POST['message'] ?? '';

    if (isset($_POST['add_to_cart'])) {
        $query = "SELECT * FROM cart_mast WHERE user_id='$user_id'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) == 0) {
            $insert_cart = "INSERT INTO cart_mast (user_id) VALUES ('$user_id')";
            if (mysqli_query($conn, $insert_cart)) {
                $cart_id = mysqli_insert_id($conn);
            } else {
                exit();
            }
        } else {
            $cart = mysqli_fetch_assoc($result);
            $cart_id = $cart['cart_id'];
        }

        $check_product_in_cart = "SELECT * FROM cart_detail WHERE cart_id='$cart_id' AND p_id='$p_id' AND size='$size' AND color='$color'";
        $result = mysqli_query($conn, $check_product_in_cart);

        if (mysqli_num_rows($result) > 0) {
            $update_quantity = "UPDATE cart_detail SET qnt = qnt + 1 WHERE cart_id='$cart_id' AND p_id='$p_id' AND size='$size' AND color='$color'";
            mysqli_query($conn, $update_quantity);
        } else {
            $insert_product = "INSERT INTO cart_detail (cart_id, p_id, qnt, size, color, message) VALUES ('$cart_id', '$p_id', '$qnt', '$size', '$color', '$message')";
            mysqli_query($conn, $insert_product);
        }

        header("Location: cart_detail.php?p_id=$p_id&status=added");
        exit();
    } elseif (isset($_POST['buy_now'])) {
        $query = "SELECT * FROM cart_mast WHERE user_id='$user_id'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) == 0) {
            $insert_cart = "INSERT INTO cart_mast (user_id) VALUES ('$user_id')";
            if (mysqli_query($conn, $insert_cart)) {
                $cart_id = mysqli_insert_id($conn);
            } else {
                exit();
            }
        } else {
            $cart = mysqli_fetch_assoc($result);
            $cart_id = $cart['cart_id'];
        }

        $insert_product = "INSERT INTO cart_detail (cart_id, p_id, qnt, size, color, message) 
                           VALUES ('$cart_id', '$p_id', '$qnt', '$size', '$color', '$message')
                           ON DUPLICATE KEY UPDATE qnt = '$qnt', size = '$size', color = '$color', message = '$message'";

        if (mysqli_query($conn, $insert_product)) {
            if (mysqli_affected_rows($conn) > 0) {
                $cart_detail_id = mysqli_insert_id($conn);
            } else {
                $cart_detail_query = "SELECT cart_detail_id FROM cart_detail WHERE cart_id='$cart_id' AND p_id='$p_id'";
                $cart_detail_result = mysqli_query($conn, $cart_detail_query);
                $cart_detail_row = mysqli_fetch_assoc($cart_detail_result);
                $cart_detail_id = $cart_detail_row['cart_detail_id'];
            }

            header("Location: checkout.php?cart_detail_id=$cart_detail_id");
            exit();
        } else {
            exit();
        }
    } else {
        echo "Invalid request.";
    }
}
?>
