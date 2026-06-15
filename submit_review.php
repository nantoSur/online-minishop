<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please login to submit a review.'); window.location='login.php';</script>";
    exit();
}
include("database.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['p_id'], $_POST['rating'])) {
    $p_id = $_POST['p_id'];
    $user_id = $_SESSION['user_id'];
    $rating = (int)$_POST['rating'];
    $review_text = mysqli_real_escape_string($conn, $_POST['review_text']);

    if ($rating < 1 || $rating > 5) $rating = 5;

    $check = mysqli_query($conn, "SELECT review_id FROM reviews WHERE p_id='$p_id' AND user_id='$user_id'");
    if (mysqli_num_rows($check) > 0) {
        $sql = "UPDATE reviews SET rating='$rating', review_text='$review_text' WHERE p_id='$p_id' AND user_id='$user_id'";
    } else {
        $sql = "INSERT INTO reviews (p_id, user_id, rating, review_text) VALUES ('$p_id', '$user_id', '$rating', '$review_text')";
    }

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Review submitted successfully!'); window.location='detail.php?p_id=$p_id';</script>";
    } else {
        echo "<script>alert('Error submitting review.'); window.location='detail.php?p_id=$p_id';</script>";
    }
} else {
    header("Location: index.php");
}
?>
