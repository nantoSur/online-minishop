<?php
    session_start();
    include("header.php");
    include("database.php");

    $search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
    $category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
    $size = isset($_GET['size']) ? mysqli_real_escape_string($conn, $_GET['size']) : '';
    $min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
    $max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 999999;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search - Veloura Fashion</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        body { font-family: 'Inter', Arial, sans-serif; background: #f8f9fa; }
        .search-section { max-width: 1200px; margin: 7% auto 0; padding: 20px; }
        .search-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 24px; }
        .search-header h2 { font-size: 24px; font-weight: 700; color: #1a1a2e; }
        .search-header h2 span { color: var(--primary, #059669); }
        .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; margin-bottom: 24px; padding: 16px; background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        .filter-bar select, .filter-bar input { padding: 8px 12px; border: 1.5px solid #ddd; border-radius: 8px; font-size: 14px; background: #fff; }
        .filter-bar button { padding: 8px 20px; background: var(--primary, #059669); color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .filter-bar button:hover { background: #047857; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 24px; }
        .product-card { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.06); transition: all 0.3s; text-decoration: none; color: inherit; }
        .product-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .product-card img { width: 100%; height: 260px; object-fit: cover; }
        .product-card .info { padding: 14px; }
        .product-card .info h4 { font-size: 14px; font-weight: 600; margin-bottom: 4px; color: #1a1a2e; }
        .product-card .info .price { font-size: 16px; font-weight: 700; color: var(--primary, #059669); }
        .product-card .info .old-price { font-size: 13px; color: #999; text-decoration: line-through; }
        .no-results { text-align: center; padding: 60px 20px; color: #888; }
        .no-results i { font-size: 48px; margin-bottom: 16px; color: #ddd; }
    </style>
</head>
<body>
    <section class="search-section">
        <div class="search-header">
            <h2>Search Results for "<span><?php echo htmlspecialchars($search ?: 'All Products'); ?></span>"</h2>
        </div>

        <form class="filter-bar" method="GET" action="search.php">
            <input type="hidden" name="q" value="<?php echo htmlspecialchars($search)?>">
            <select name="category">
                <option value="">All Categories</option>
                <?php
                    $cats = mysqli_query($conn, "SELECT * FROM category_mast");
                    while ($cat = mysqli_fetch_array($cats)) {
                        $sel = ($category_filter == $cat['cate_name']) ? 'selected' : '';
                        echo '<option value="' . $cat['cate_name'] . '" ' . $sel . '>' . $cat['cate_name'] . '</option>';
                    }
                ?>
            </select>
            <select name="size">
                <option value="">All Sizes</option>
                <option value="S" <?php echo $size=='S'?'selected':''?>>Small</option>
                <option value="M" <?php echo $size=='M'?'selected':''?>>Medium</option>
                <option value="L" <?php echo $size=='L'?'selected':''?>>Large</option>
                <option value="XL" <?php echo $size=='XL'?'selected':''?>>Extra Large</option>
            </select>
            <input type="number" name="min_price" placeholder="Min Price" value="<?php echo $min_price ?: ''?>" style="width:90px">
            <input type="number" name="max_price" placeholder="Max Price" value="<?php echo $max_price != 999999 ? $max_price : ''?>" style="width:90px">
            <button type="submit"><i class="bx bx-filter-alt"></i> Filter</button>
        </form>

        <div class="product-grid">
            <?php
                $where = "WHERE 1=1";
                if ($search) {
                    $where .= " AND (p_name LIKE '%$search%' OR description LIKE '%$search%' OR cate_name LIKE '%$search%')";
                }
                if ($category_filter) {
                    $where .= " AND cate_name='$category_filter'";
                }
                if ($min_price > 0) {
                    $where .= " AND price >= $min_price";
                }
                if ($max_price < 999999) {
                    $where .= " AND price <= $max_price";
                }

                $query = "SELECT * FROM product_mast $where ORDER BY p_id DESC";
                $run = mysqli_query($conn, $query);

                if (mysqli_num_rows($run) > 0) {
                    while ($row = mysqli_fetch_array($run)) {
                        echo '<a href="detail.php?p_id=' . $row['p_id'] . '" class="product-card">';
                        echo '<img src="img/' . $row['p_img1'] . '" alt="' . htmlspecialchars($row['p_name']) . '">';
                        echo '<div class="info">';
                        echo '<h4>' . $row['p_name'] . '</h4>';
                        echo '<span class="price">Rp ' . number_format($row['price']) . '</span> ';
                        echo '<span class="old-price">Rp ' . number_format($row['del_price']) . '</span>';
                        echo '</div></a>';
                    }
                } else {
                    echo '<div class="no-results"><i class="bx bx-search-alt"></i><h3>No products found</h3><p>Try adjusting your search or filter criteria.</p></div>';
                }
            ?>
        </div>
    </section>
<?php include("footer.php"); ?>
</body>
</html>
