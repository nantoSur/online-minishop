<?php
    session_start();
    include("header.php");
?>
    <section class="session">
    <?php
        if(isset($_SESSION['user_id'])) {
            echo "Welcome, " . $_SESSION['username'] . "...";
        }
    ?>
    </section>

    <?php
        if (isset($_GET['message']) && $_GET['message'] == 'logged_out') {
            echo "<script>alert('You have successfully logged out.');</script>";
        }
    ?>

    <section class="home" id="home">
    <div class="home-text">
        <div class="slider-container">
            <div class="slider">
                <?php
                $query = "SELECT * FROM advertisement";
                $query_run = mysqli_query($conn, $query);
                $check_product = mysqli_num_rows($query_run) > 0;
                if ($check_product) {
                    $slide_num = 0;
                    while ($row = mysqli_fetch_array($query_run)) {
                        $slide_num++;
                        $titles = ["New Collection", "Summer Essentials", "Trending Now"];
                        $subtitles = ["Elevate Your Style", "Shop the Look", "New Arrivals"];
                        $descriptions = ["Discover the latest trends in fashion.", "Upgrade your wardrobe with our handpicked styles.", "Be ahead of the curve with our newest pieces."];
                        $idx = ($slide_num - 1) % count($titles);
                        ?>
                        <div class="slide">
                            <img src="img/<?php echo $row['ad_img']; ?>" alt="">
                            <div class="slide-overlay">
                                <div class="slide-content">
                                    <span class="slide-subtitle"><?php echo $subtitles[$idx]; ?></span>
                                    <h2 class="slide-title"><?php echo $titles[$idx]; ?></h2>
                                    <p class="slide-desc"><?php echo $descriptions[$idx]; ?></p>
                                    <a href="product.php" class="slide-btn">Shop Now →</a>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                }
                ?>
            </div>
            <button class="prev-btn">&#10094;</button>
            <button class="next-btn">&#10095;</button>
        </div>
    </div>
</section>

    <section class="shop animate-on-scroll" id="shop">
        <div class="heading">
            <span>Collection</span>
            <h2>Best Selling</h2>
        </div>
        <div class="shop-container">
            <?php
                include("database.php");
                $query="SELECT * FROM product_mast ORDER BY stock LIMIT 6;";
                $query_run=mysqli_query($conn,$query);
                $check_product=mysqli_num_rows($query_run)>0;
                if($check_product){
                    while($row = mysqli_fetch_array($query_run)){
                        $discount = $row['del_price'] > 0 ? round((1 - $row['price']/$row['del_price']) * 100) : 0;
                        ?>
                        <div class="box">
                        <div class="box-img">
                            <a href="detail.php?p_id=<?php echo urlencode($row['p_id'])?>"><img src="img/<?php echo $row['p_img1']?>" alt="<?php echo $row['p_name']?>"></a>
                            <span class="badge badge-new">Best Seller</span>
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
                            <a href="detail.php?p_id=<?php echo urlencode($row['p_id'])?>" class="view-btn">View Details →</a>
                        </div>
                        </div>
                        <?php
                    }
                }
                else{
                    echo "No Product Found..!";
                }
            ?>
        </div>
    </section>

    <section class="new animate-on-scroll" id="new">
        <div class="heading">
            <span>New Arrival</span>
            <h2>Shop Now</h2>
        </div>
        <div class="new-container">
            
            <?php
                include("database.php");
                $query="SELECT * FROM product_mast ORDER by p_id DESC LIMIT 3;";
                $query_run=mysqli_query($conn,$query);
                $check_product=mysqli_num_rows($query_run)>0;
                if($check_product){
                    while($row = mysqli_fetch_array($query_run)){
                        $discount = $row['del_price'] > 0 ? round((1 - $row['price']/$row['del_price']) * 100) : 0;
                        ?>
                        <div class="box">
                        <div class="box-img">
                            <a href="detail.php?p_id=<?php echo urlencode($row['p_id'])?>"><img src="img/<?php echo $row['p_img1']?>" alt="<?php echo $row['p_name']?>"></a>
                            <span class="badge">New</span>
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
                            <a href="detail.php?p_id=<?php echo urlencode($row['p_id'])?>" class="view-btn">View Details →</a>
                        </div>
                        </div>
                        <?php
                    }
                }
                else{
                    echo "No Product Found..!";
                }
            ?>
        </div>
    </section>

    <section class="about animate-on-scroll" id="about">
        <div class="about-img">
            <?php
                $query="SELECT * FROM about";
                $query_run=mysqli_query($conn,$query);
                $check_product=mysqli_num_rows($query_run)>0;
                if($check_product){
                    while($row = mysqli_fetch_array($query_run)){
                        ?>
                            <img src="img/<?php echo $row['a_img']?>" alt="About MS Fashion">
                        <?php
                    }
                }
                ?>
        </div>
        <div class="about-text">
            <span>About Us</span>
            <h3>Trendy style, timeless elegance, effortless chic</h3>
            <p>At MS Fashion, we blend timeless elegance with contemporary trends to offer fashion-forward clothing that empowers and inspires. Discover your unique style with our curated collections that redefine everyday chic.</p>
            <a href="aboutus.php" class="btn">Learn More →</a>
        </div>
    </section>

    <section class="animate-on-scroll" style="padding: 30px 10%;">
        <div class="detail">
        <div class="detail-box">
            <img src="img/delivery.png" alt="Free Delivery">
            <p>Free Delivery</p>
        </div>
        <div class="detail-box">
            <img src="img/return.png" alt="Easy Return">
            <p>Easy Return</p>
        </div>
        <div class="detail-box">
            <img src="img/quality.png" alt="Best Quality">
            <p>Best Quality</p>
        </div>
        </div>
    </section>
<?php
    include("footer.php");
?>
</body>
</html>
