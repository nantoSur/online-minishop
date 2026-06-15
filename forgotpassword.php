<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Forgot Password Page</title>
        <link rel="stylesheet" href="css/reg-login.css" type="text/css">
        <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700&display=swap");
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            scroll-behavior: smooth;
            scroll-padding-top: 2rem;
            list-style: none;
            text-decoration: none;
            font-family: "Poppins", sans-serif;
        }
        :root {
            --text-color: #000000;
            --main-color: #83b735;
        }
        section {
            padding: 50px 10%;
        }
        header {
            position: fixed;
            width:100%;
            top: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 100px;
            background: #edecea;
        }
        .logo {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
        }
        .logo span {
            color: var(--main-color);
        }
        .navbar {
            position: relative;
            display: flex;
        }
        .navbar a {
            font-size: 1rem;
            padding: 10px 20px;
            font-weight: 500;
            color: var(--text-color);
        }
        .navbar a:hover {
            color: var(--main-color);
        }
        #menu-icon {
            font-size: 2rem;
            cursor: pointer;
            display: none;
        }
    </style>
    </head>
    <body>
     <!-- Navbar -->
     <header style="margin-bottom: auto;">
        <a href="#" class="logo">MS <span>Fashion.</span></a>
        <div class="bx bx-menu" id="menu-icon"></div>
            <ul class="navbar">
                <li><a href="index.php">Home</a></li>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
            </ul>
        </div>
    </header>
    <div style="padding-top: 8%;">
    <section class="sec" style="max-width: 400px;">
    <?php
        include("database.php");
        $emailErr = $securityque1Err = $securityque2Err = $new_passwordErr = $con_new_passwordErr = "";
        $email =filter_input(INPUT_POST,"email",FILTER_SANITIZE_SPECIAL_CHARS);
        $securityque1 =filter_input(INPUT_POST,"securityque1",FILTER_SANITIZE_SPECIAL_CHARS);
        $securityque2 =filter_input(INPUT_POST,"securityque2",FILTER_SANITIZE_SPECIAL_CHARS);
        $new_password =filter_input(INPUT_POST,"new_password",FILTER_SANITIZE_SPECIAL_CHARS);
        $con_new_Password = filter_input(INPUT_POST,"con_new_password",FILTER_SANITIZE_SPECIAL_CHARS); 
        $new_password_hash=password_hash($new_password,PASSWORD_DEFAULT);
        if($_SERVER["REQUEST_METHOD"]=="POST"){
            if(empty($_POST["email"]) || empty($_POST["new_password"]) || empty($_POST["con_new_password"])|| empty($_POST["securityque1"]) || empty($_POST["securityque2"])){
                if(empty($_POST["email"])){ $emailErr= "Please enter your email";}
                else{$emailErr="";}
                if(empty($_POST["securityque1"])){ $securityque1Err= "Please enter answer";}
                else{$securityque1Err="";}
                if(empty($_POST["securityque2"])){ $securityque2Err= "Please enter answer";}
                else{$securityque2Err="";}
                if(empty($_POST["new_password"])){ $new_passwordErr= "Please enter password";}
                else{$new_passwordErr="";}
                if(empty($_POST["con_new_password"])){$con_new_passwordErr= "Please enter same password";}
                else{$con_new_passwordErr="";}
            }
        }
    ?> 
    <form action="<?php htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="POST">
            <p class="p">Reset Password</p>
            <label class="lable"><b>Email:</b></label><br>
            <input type="text" class="ipt" placeholder="name@gmail.com" name="email" id="email" value="<?php echo htmlspecialchars($email);?>">
            <span class="error"><?php echo $emailErr;?></span><br><br>

            <label class="lable"><b>Security Question 1:</b></label><br>
            <input type="text" class="ipt" placeholder="In what city were you born?" name="securityque1" value="<?php echo htmlspecialchars($securityque1);?>"> 
            <span class="error"><?php echo $securityque1Err;?></span><br><br>

            <label class="lable"><b>Security Question 2:</b></label><br>
            <input type="text" class="ipt" placeholder="Name of your first school.." name="securityque2" value="<?php echo htmlspecialchars($securityque2);?>">
            <span class="error"><?php echo $securityque2Err;?></span><br><br>

            <label class="lable"><b>New Password:</b></label><br>
            <input type="password" class="ipt" placeholder="Password" name="new_password" id="new_password" value="<?php echo htmlspecialchars($new_password);?>"> 
            <span class="error"><?php echo $new_passwordErr;?></span><br><br>

            <label class="lable"><b>Confirm New Password:</b></label><br>
            <input type="password" class="ipt" placeholder="repet password" name="con_new_password" id="con_new_password">
            <span class="error"><?php echo $con_new_passwordErr;?></span><br><br>

            <button type="submit" value="done" name="submit" class="btn">Done</button><br><br>
    <?php
    if($_SERVER["REQUEST_METHOD"]=="POST"){
        $email =filter_input(INPUT_POST,"email",FILTER_SANITIZE_SPECIAL_CHARS);
        $new_password =filter_input(INPUT_POST,"new_password",FILTER_SANITIZE_SPECIAL_CHARS);
        $con_new_Password = filter_input(INPUT_POST,"con_new_password",FILTER_SANITIZE_SPECIAL_CHARS); 
        $securityque1 =filter_input(INPUT_POST,"securityque1",FILTER_SANITIZE_SPECIAL_CHARS);
        $securityque2 =filter_input(INPUT_POST,"securityque2",FILTER_SANITIZE_SPECIAL_CHARS);
        $new_password_hash=password_hash($new_password,PASSWORD_DEFAULT);
            if(empty($_POST["email"]))           { echo "";}
        elseif(empty($_POST["securityque1"]))    { echo "";}
        elseif(empty($_POST["securityque2"]))    { echo "";}
        elseif(empty($_POST["new_password"]))    { echo "";}
        elseif(empty($_POST["con_new_password"])){ echo "";}
        elseif ($new_password !== $con_new_Password) { 
            echo "<p style='color:red'>Password do not match..!</p>";
        } 
        else{
            $sql="SELECT * from user_mast where email='$email' and securityque1='$securityque1' AND securityque2='$securityque2'";
            $result=mysqli_query($conn,$sql);
            if(mysqli_num_rows($result)>0){
                $sql1="UPDATE user_mast SET password='$new_password_hash' WHERE email='$email'";
                $result1=mysqli_query($conn,$sql1);
                if($result1){
                    header("location:index.php");
                }
            }
            else{
                echo "<p style='color:red'>Email or security question is incorrect..!</p>";
            }
        }
    }
    mysqli_close($conn);
    ?>
    </form>
    </section>
    </div>
    </body>
</html>