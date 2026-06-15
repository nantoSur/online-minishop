<?php
    session_start();
    include("header.php");
    include("database.php");

    $cate_name = isset($_GET['category']) ? $_GET['category'] : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : '';
    $min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
    $max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 0;
?>
    <section class="shop" id="shop" style="margin-top:7%">
        <div class="heading" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; padding:0 20px;">
            <span style="font-size: 28px; font-weight:700;"><?php echo $cate_name ? ucwords($cate_name) : 'All Products'; ?></span>
            <form method="GET" action="product.php" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <?php if ($cate_name): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($cate_name)?>"><?php endif; ?>
                <input type="number" name="min_price" placeholder="Min" value="<?php echo $min_price ?: ''?>" style="padding:6px 10px; border:1.5px solid #ddd; border-radius:6px; width:80px; font-size:13px;">
                <input type="number" name="max_price" placeholder="Max" value="<?php echo $max_price ?: ''?>" style="padding:6px 10px; border:1.5px solid #ddd; border-radius:6px; width:80px; font-size:13px;">
                <select name="sort" style="padding:6px 10px; border:1.5px solid #ddd; border-radius:6px; font-size:13px;">
                    <option value="">Default</option>
                    <option value="price_asc" <?php echo $sort=='price_asc'?'selected':''?>>Price: Low to High</option>
                    <option value="price_desc" <?php echo $sort=='price_desc'?'selected':''?>>Price: High to Low</option>
                    <option value="name_asc" <?php echo $sort=='name_asc'?'selected':''?>>Name: A-Z</option>
                </select>
                <button type="submit" style="padding:6px 16px; background:var(--primary, #059669); color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Filter</button>
            </form>
        </div>
        <div class="shop-container">
            <?php
                if ($cate_name) {
                    $where = "cate_name='$cate_name'";
                } else {
                    $where = "1=1";
                }
                if ($min_price > 0) $where .= " AND price >= $min_price";
                if ($max_price > 0) $where .= " AND price <= $max_price";

                $order = "p_id DESC";
                if ($sort == 'price_asc') $order = "price ASC";
                elseif ($sort == 'price_desc') $order = "price DESC";
                elseif ($sort == 'name_asc') $order = "p_name ASC";

                $query = "SELECT * FROM `product_mast` WHERE $where ORDER BY $order";
                $query_run = mysqli_query($conn, $query);
                $check_product = mysqli_num_rows($query_run) > 0;

                if ($check_product) {
                    while ($row = mysqli_fetch_array($query_run)) {
                        $p_id = $row['p_id'];
                        $discount = $row['del_price'] > 0 ? round((1 - $row['price']/$row['del_price']) * 100) : 0;
                        ?>
                        <div class="box">
                            <div class="box-img">
                                <a href="detail.php?p_id=<?php echo urlencode($p_id); ?>"><img src="img/<?php echo $row['p_img1']?>" alt="<?php echo $row['p_name']?>"></a>
                                <?php if ($discount > 0): ?><span class="badge badge-new">-<?php echo $discount; ?>%</span><?php endif; ?>
                            </div>
                            <div class="box-body">
                                <h3 class="product-title"><?php echo $row['p_name']?></h3>
                                <div class="price-row">
                                    <span class="current-price">Rp <?php echo number_format($row['price'])?></span>
                                    <span class="old-price">Rp <?php echo number_format($row['del_price'])?></span>
                                    <?php if ($discount > 0): ?>
                                        <span class="discount-badge">-<?php echo $discount; ?>%</span>
                                    <?php endif; ?>
                                </div>
                                <a href="detail.php?p_id=<?php echo urlencode($p_id)?>" class="view-btn">View Details →</a>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo "<p style='text-align:center; padding:40px; color:#888; font-size:18px; grid-column:1/-1;'>No products found.</p>";
                }
            ?>
        </div>
    </section>
<?php
    include("footer.php");
?>
</body>
</html>
