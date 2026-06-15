<?php
   $hostname="localhost";
   $username="root";
   $password="root2020";
   $dbname="db_shop";
   $conn=new mysqli($hostname,$username,$password,$dbname);
   if ($conn->connect_error)
   {
       die("something went wrong");
   }
   
?>
