<?php
include("database.php");
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['search_keyword'])) {
    $search_keyword = trim($_POST['search_keyword']);
    $search_keyword = mysqli_real_escape_string($conn, $search_keyword);
    $sql = "
        SELECT 'category' AS type, cate_name AS name,cate_id as id 
        FROM category_mast 
        WHERE cate_name LIKE '%$search_keyword%'
        UNION
        SELECT 'product' AS type, p_name AS name ,p_id as id
        FROM product_mast 
        WHERE p_name LIKE '%$search_keyword%';
    ";  
    $result = mysqli_query($conn, $sql);  
    if ($result) {
        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if ($row['type'] == 'category') {
                header("Location: product.php?category=" . urlencode($row['name']));
                exit();
            } elseif ($row['type'] == 'product') {
                header("Location: detail.php?p_id=" . urlencode($row['id']));
                exit();
            }
        } else {
            $message = "No record found..!";
            echo "<script type='text/javascript'>alert('$message');</script>";
        }
    } else {
        $message = "Error executing query..!";
        echo "<script type='text/javascript'>alert('$message');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veloura Fashion</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
</head>
<body>
    <header style="margin-bottom: auto;">
        <a href="index.php" class="logo">Veloura <span>Fashion.</span></a>
        <div class="bx bx-menu" id="menu-icon"></div>
        <ul class="navbar">
            <li><a href="index.php">Home</a></li>
            <li><a href="index.php#new">New Arrival</a></li>
            <?php
                $menu_query = "SELECT * FROM nav_menu ORDER BY sort_order";
                $menu_run = mysqli_query($conn, $menu_query);
                while ($menu = mysqli_fetch_array($menu_run)):
                    $cat_query = "SELECT * FROM category_mast WHERE menu_id='{$menu['menu_id']}' ORDER BY cate_name";
                    $cat_run = mysqli_query($conn, $cat_query);
                    $cat_count = mysqli_num_rows($cat_run);
                    if ($cat_count == 1):
                        $single_cat = mysqli_fetch_array($cat_run);
                    ?>
                        <li><a href="product.php?category=<?= urlencode($single_cat['cate_name']) ?>"><?= htmlspecialchars($menu['menu_name']) ?></a></li>
                    <?php elseif ($cat_count > 1): ?>
                        <li class="dropdown"><a><?= htmlspecialchars($menu['menu_name']) ?></a>
                            <ul class="dropdown-menu">
                                <?php mysqli_data_seek($cat_run, 0); while ($cat = mysqli_fetch_array($cat_run)): ?>
                                    <li><a href="product.php?category=<?= urlencode($cat['cate_name']) ?>"><?= htmlspecialchars($cat['cate_name']) ?></a></li>
                                <?php endwhile; ?>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endwhile; ?>
            <li><a href="my_orders.php">My orders</a></li>
        </ul>
        <form action="search.php" method="GET" class="search-form">
        <div  class="search-div">
            <input type="search" name="q" placeholder="Search products..." >
            <button type="submit" class="search-btn"><i class='bx bx-search' style="font-size: 16px; color:black;"></i></button>
        </div>
        </form>
        <ul class="navbar secondary-nav">
            <?php
            if(!isset($_SESSION['user_id'])){?>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
            <?php
            }else{?>
                <li><a href="logout.php">Log Out</a></li><?php
            }
            ?>
            <li><a href="account.php"><i class='bx bx-user' style="font-size: 21px; color:black; " title="Your Account"></i></a></li>
            <li><a href="cart_detail.php"><i class='bx bx-cart' style="font-size: 22px; color:black; " title="Cart"></i></a></li>
        </ul>
    </header>
</body>
</html>