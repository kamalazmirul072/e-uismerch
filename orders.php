<?php
session_start();
require 'database/config.php';
$orders=$pdo->query("SELECT * FROM orders WHERE user_id=".$_SESSION['user_id'])->fetchAll();
foreach($orders as $o){
 echo "Order #".$o['order_id']." - RM ".$o['total']." - ".$o['status']."<br>";
}
