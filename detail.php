<?php
    session_start();
    include("header.php");
    include("database.php");

    if (!isset($_GET['p_id'])) {
        echo "<script>window.location='index.php';</script>";
        exit();
    }
    $p_id = (int)$_GET['p_id'];

    $query = "SELECT * FROM `product_mast` WHERE p_id='$p_id'";
    $query_run = mysqli_query($conn, $query);
    $product = mysqli_fetch_array($query_run);
    if (!$product) {
        echo "<script>alert('Product not found!'); window.location='index.php';</script>";
        exit();
    }

    $cate_name = $product['cate_name'];

    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NULL';
    mysqli_query($conn, "INSERT INTO product_views (p_id, user_id) VALUES ('$p_id', $user_id)");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['p_name']; ?> - Veloura Fashion</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        .detail-body { font-family: 'Inter', Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; color: #333; }
        .detail-section { margin: 0 auto; max-width: 1200px; padding: 20px; }
        .product-container { display: flex; flex-direction: row; gap: 30px; background: #fff; padding: 30px; border-radius: 16px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        .image-slider { flex: 1; position: relative; overflow: hidden; border-radius: 12px; background: #f0f0f0; min-height: 400px; }
        .image-slider img { width: 100%; height: auto; border-radius: 12px; display: none; object-fit: cover; }
        .image-slider img.active { display: block; }
        .prev, .next { position: absolute; top: 50%; font-size: 24px; color: #333; background: rgba(255,255,255,0.9); border: none; padding: 12px 16px; cursor: pointer; transform: translateY(-50%); z-index: 2; border-radius: 8px; transition: all 0.3s; }
        .prev { left: 10px; } .next { right: 10px; }
        .prev:hover, .next:hover { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.15); }
        .product-details { flex: 1; padding-left: 10px; }
        .product-details h3 { font-size: 26px; font-weight: 700; margin-bottom: 8px; color: #1a1a2e; }
        .price-row { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; }
        .price-row .current { font-size: 24px; font-weight: 700; color: var(--primary, #059669); }
        .price-row .old { font-size: 16px; color: #999; text-decoration: line-through; }
        .price-row .discount { font-size: 14px; color: #e74c3c; font-weight: 600; }
        .stock-badge { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 14px; font-weight: 600; margin-bottom: 15px; }
        .stock-instock { background: #d1fae5; color: #065f46; }
        .stock-low { background: #fef3c7; color: #92400e; }
        .stock-out { background: #fee2e2; color: #991b1b; }
        .colors-row { display: flex; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap; }
        .colors-label { font-size: 14px; font-weight: 600; color: #333; }
        .colors-list { display: flex; gap: 6px; flex-wrap: wrap; }
        .color-chip { background: #f3f4f6; border: 1px solid #e5e7eb; padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 500; color: #374151; }
        .product-details p { font-size: 15px; line-height: 1.7; margin-bottom: 15px; color: #555; }
        .size-qnt-container { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .size-qnt-container label { font-size: 14px; font-weight: 600; color: #333; }
        .stock-hint { font-size: 13px; color: var(--text-muted, #6b7280); font-weight: 500; white-space: nowrap; }
        .size-select, .qnt-input, .message-input { padding: 10px 14px; font-size: 14px; border: 1.5px solid #ddd; border-radius: 8px; background: #fff; transition: border-color 0.3s; }
        .size-select:focus, .qnt-input:focus, .message-input:focus { border-color: var(--primary, #059669); outline: none; }
        .qnt-input { width: 70px; }
        .message-row { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 15px; flex-wrap: wrap; }
        .message-row label { font-size: 14px; font-weight: 600; color: #333; margin-top: 8px; }
        .message-input { flex: 1; min-width: 200px; resize: vertical; font-family: inherit; }
        .btn-group { display: flex; gap: 12px; flex-wrap: wrap; }
        .detail-button { background: var(--primary, #059669); color: #fff; border: none; padding: 12px 28px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 600; transition: all 0.3s; }
        .detail-button:hover { background: #047857; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(5,150,105,0.3); }
        .buy-now { background: #1a1a2e; color: #fff; border: none; padding: 12px 28px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 600; transition: all 0.3s; }
        .buy-now:hover { background: #16213e; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(26,26,46,0.3); }

        .review-section { margin-top: 40px; background: #fff; padding: 30px; border-radius: 16px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        .review-section h3 { font-size: 22px; font-weight: 700; margin-bottom: 20px; color: #1a1a2e; }
        .review-card { padding: 16px 0; border-bottom: 1px solid #eee; }
        .review-card:last-child { border-bottom: none; }
        .review-user { font-weight: 600; color: #333; margin-bottom: 4px; }
        .review-date { font-size: 12px; color: #999; }
        .stars { color: #f59e0b; font-size: 16px; margin-bottom: 6px; }
        .star-empty { color: #ddd; }
        .review-text { color: #555; line-height: 1.6; }
        .review-form { margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee; }
        .review-form textarea { width: 100%; padding: 12px; border: 1.5px solid #ddd; border-radius: 8px; font-size: 14px; resize: vertical; min-height: 80px; margin-bottom: 12px; }
        .review-form textarea:focus { border-color: var(--primary, #059669); outline: none; }
        .star-rating { direction: rtl; display: inline-flex; gap: 4px; margin-bottom: 12px; }
        .star-rating input { display: none; }
        .star-rating label { font-size: 28px; color: #ddd; cursor: pointer; transition: color 0.2s; }
        .star-rating label:hover, .star-rating label:hover ~ label, .star-rating input:checked ~ label { color: #f59e0b; }

        .recommend-section { margin-top: 40px; }
        .recommend-section h3 { font-size: 22px; font-weight: 700; margin-bottom: 20px; color: #1a1a2e; }
        .recommend-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .rec-card { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.06); transition: all 0.3s; text-decoration: none; color: inherit; }
        .rec-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .rec-card img { width: 100%; height: 240px; object-fit: cover; }
        .rec-info { padding: 14px; }
        .rec-info h4 { font-size: 14px; font-weight: 600; margin-bottom: 4px; color: #1a1a2e; }
        .rec-info span { font-size: 15px; font-weight: 700; color: var(--primary, #059669); }

        @media screen and (max-width: 768px) {
            .product-container { flex-direction: column; padding: 16px; }
            .image-slider { min-height: 280px; }
            .product-details { padding-left: 0; }
        }
    </style>
</head>
<body class="detail-body">
    <section style="margin-top: 7%;" class="detail-section">
        <div class="product-container">
            <div class="image-slider">
                <img class="active" src="img/<?php echo $product['p_img1']?>" alt="<?php echo $product['p_name']?>">
                <img src="img/<?php echo $product['p_img2']?>" alt="<?php echo $product['p_name']?>">
                <img src="img/<?php echo $product['p_img3']?>" alt="<?php echo $product['p_name']?>">
                <button class="prev">&#10094;</button>
                <button class="next">&#10095;</button>
            </div>
            <div class="product-details">
                <h3><?php echo $product['p_name']?></h3>
                <div class="price-row">
                    <span class="current">Rp <?php echo number_format($product['price'])?></span>
                    <span class="old">Rp <?php echo number_format($product['del_price'])?></span>
                    <span class="discount">-<?php echo round((1 - $product['price']/$product['del_price'])*100)?>%</span>
                </div>

                <?php
                    $stock = $product['stock'];
                    if ($stock > 15) {
                        echo '<div class="stock-badge stock-instock"><i class="bx bx-check-circle"></i> In Stock (' . $stock . ' available)</div>';
                    } elseif ($stock > 0) {
                        echo '<div class="stock-badge stock-low"><i class="bx bx-time"></i> Only ' . $stock . ' left in stock</div>';
                    } else {
                        echo '<div class="stock-badge stock-out"><i class="bx bx-x-circle"></i> Out of Stock</div>';
                    }
                ?>

                <p><b>Description:</b><br><?php echo $product['description']?></p>
                <p><b>Details:</b><br><?php echo $product['details']?></p>

                <?php if ($stock > 0): ?>
                <form method="POST" action="add_to_cart.php">
                    <input type="hidden" name="p_id" value="<?php echo $product['p_id']; ?>">
                    <?php if (!empty($product['colors'])): ?>
                    <div class="colors-row">
                        <span class="colors-label">Color:</span>
                        <select name="color" id="color" class="size-select">
                            <option value="">--Select--</option>
                            <?php foreach (explode(',', $product['colors']) as $c): $c = trim($c); ?>
                                <option value="<?php echo $c; ?>"><?php echo $c; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="size-qnt-container">
                        <label for="size">Size:</label>
                        <select name="size" id="size" class="size-select" required>
                            <option value="">--Select--</option>
                            <?php
                                $sizes = !empty($product['sizes']) ? explode(',', $product['sizes']) : ['One Size'];
                                foreach ($sizes as $s):
                                    $s = trim($s);
                            ?>
                                <option value="<?php echo $s; ?>"><?php echo $s; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="qnt">Qty:</label>
                        <input type="number" name="qnt" id="qnt" class="qnt-input" value="1" min="1" max="<?php echo $stock?>" required>
                        <span class="stock-hint">Stok: <?php echo $stock; ?></span>
                    </div>
                    <div class="message-row">
                        <label for="message">Catatan:</label>
                        <textarea name="message" id="message" class="message-input" placeholder="Tulis pesan atau catatan untuk produk ini (opsional)..." rows="2"></textarea>
                    </div>
                    <div class="btn-group">
                        <button class="detail-button" type="submit" name="add_to_cart"><i class="bx bx-cart-add"></i> Add To Cart</button>
                        <button class="buy-now" type="submit" name="buy_now">Buy Now</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="review-section">
            <h3><i class="bx bx-star"></i> Customer Reviews</h3>
            <?php
                $rev_query = "SELECT r.*, u.fname, u.lname FROM reviews r JOIN user_mast u ON r.user_id = u.user_id WHERE r.p_id='$p_id' ORDER BY r.created_at DESC";
                $rev_run = mysqli_query($conn, $rev_query);
                $avg_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM reviews WHERE p_id='$p_id'";
                $avg_run = mysqli_query($conn, $avg_query);
                $avg_row = mysqli_fetch_array($avg_run);
                $avg_rating = round($avg_row['avg_rating'] ?? 0, 1);
                $total_reviews = $avg_row['total'] ?? 0;

                if ($total_reviews > 0) {
                    echo '<div style="margin-bottom: 16px;">';
                    echo '<span style="font-size: 24px; font-weight: 700; color: #1a1a2e;">' . $avg_rating . '</span>';
                    echo '<span style="color: #f59e0b; font-size: 18px; margin-left: 8px;">';
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= round($avg_rating) ? '★' : '☆';
                    }
                    echo '</span>';
                    echo '<span style="color: #666; margin-left: 8px; font-size: 14px;">(' . $total_reviews . ' reviews)</span>';
                    echo '</div>';
                } else {
                    echo '<p style="color: #999; margin-bottom: 16px;">No reviews yet. Be the first to review!</p>';
                }

                if (mysqli_num_rows($rev_run) > 0) {
                    while ($rev = mysqli_fetch_array($rev_run)) {
                        echo '<div class="review-card">';
                        echo '<div class="review-user">' . htmlspecialchars($rev['fname'] . ' ' . $rev['lname']) . '</div>';
                        echo '<div class="stars">';
                        for ($i = 1; $i <= 5; $i++) {
                            echo $i <= $rev['rating'] ? '★' : '<span class="star-empty">★</span>';
                        }
                        echo '</div>';
                        if ($rev['review_text']) {
                            echo '<div class="review-text">' . nl2br(htmlspecialchars($rev['review_text'])) . '</div>';
                        }
                        echo '<div class="review-date">' . date('d M Y', strtotime($rev['created_at'])) . '</div>';
                        echo '</div>';
                    }
                }
            ?>

            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="review-form">
                <h4 style="margin-bottom: 12px; color: #1a1a2e;">Write a Review</h4>
                <form method="POST" action="submit_review.php">
                    <input type="hidden" name="p_id" value="<?php echo $p_id?>">
                    <div class="star-rating">
                        <input type="radio" name="rating" value="5" id="star5"><label for="star5">★</label>
                        <input type="radio" name="rating" value="4" id="star4" checked><label for="star4">★</label>
                        <input type="radio" name="rating" value="3" id="star3"><label for="star3">★</label>
                        <input type="radio" name="rating" value="2" id="star2"><label for="star2">★</label>
                        <input type="radio" name="rating" value="1" id="star1"><label for="star1">★</label>
                    </div>
                    <textarea name="review_text" placeholder="Share your thoughts about this product..."></textarea>
                    <button class="detail-button" type="submit">Submit Review</button>
                </form>
            </div>
            <?php else: ?>
            <p style="margin-top: 16px; color: #888;"><a href="login.php" style="color: var(--primary);">Login</a> to write a review.</p>
            <?php endif; ?>
        </div>

        <div class="recommend-section">
            <h3><i class="bx bx-grid-alt"></i> You May Also Like</h3>
            <div class="recommend-grid">
                <?php
                    $rec_query = "SELECT p_id, p_name, price, del_price, p_img1 FROM product_mast WHERE cate_name='$cate_name' AND p_id != '$p_id' ORDER BY RAND() LIMIT 4";
                    $rec_run = mysqli_query($conn, $rec_query);
                    while ($rec = mysqli_fetch_array($rec_run)) {
                        echo '<a href="detail.php?p_id=' . $rec['p_id'] . '" class="rec-card">';
                        echo '<img src="img/' . $rec['p_img1'] . '" alt="' . htmlspecialchars($rec['p_name']) . '">';
                        echo '<div class="rec-info">';
                        echo '<h4>' . $rec['p_name'] . '</h4>';
                        echo '<span>Rp ' . number_format($rec['price']) . '</span>';
                        echo '</div></a>';
                    }
                ?>
            </div>
        </div>
    </section>

    <script>
        let currentSlide = 0;
        const slides = document.querySelectorAll('.image-slider img');
        const totalSlides = slides.length;
        function showSlide(index) {
            slides.forEach((s, i) => s.classList.toggle('active', i === index));
        }
        document.querySelector('.prev')?.addEventListener('click', () => {
            currentSlide = (currentSlide === 0) ? totalSlides - 1 : currentSlide - 1;
            showSlide(currentSlide);
        });
        document.querySelector('.next')?.addEventListener('click', () => {
            currentSlide = (currentSlide === totalSlides - 1) ? 0 : currentSlide + 1;
            showSlide(currentSlide);
        });
        showSlide(0);
    </script>

<?php include("footer.php"); ?>
</body>
</html>
