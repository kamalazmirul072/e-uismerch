<?php
session_start();
require 'database/config.php';

// --- HELPER FUNCTION FOR SWEETALERT (ENGLISH) ---
function showAlert($icon, $title, $text, $redirect = null) {
    // Logic: If there is a redirect link, go there. If not, go back to previous page.
    $action = $redirect ? "window.location.href = '$redirect';" : "history.back();";
    
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        </style>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: '$icon',
                title: '$title',
                text: '$text',
                confirmButtonColor: '#d90429', // Your Theme Red
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    $action
                }
            });
        </script>
    </body>
    </html>
HTML;
    exit; // Stop execution
}

// 1. Check Login
if(!isset($_SESSION['user_id'])){
    showAlert('warning', 'Login Required', 'You need to log in to make a purchase.', 'login.php');
}

// 2. Check for POST request
if(isset($_POST['add_cart']) || isset($_POST['quantity'])){ 

    $user_id = $_SESSION['user_id'];
    
    // Get Product ID
    $product_id = $_POST['product_id'] ?? $_GET['id'] ?? null;

    if(!$product_id){
        showAlert('error', 'Error', 'Product not found.');
    }
    
    // Data from Form
    $selected_size = $_POST['size'] ?? null;
    $quantity      = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    // VALIDATION: Ensure user selects a size
    if(empty($selected_size)){
        showAlert('info', 'Select Size', 'Please select a size before adding to cart.');
    }

    // --- FETCH PRICE FROM DATABASE ---
    $stmtPrice = $pdo->prepare("SELECT price, product_name FROM products WHERE product_id = ?");
    $stmtPrice->execute([$product_id]);
    $productData = $stmtPrice->fetch(PDO::FETCH_ASSOC);

    if(!$productData){
        showAlert('error', 'Product Missing', 'This product does not exist in the system.');
    }

    $price = $productData['price']; 

    // --- CHECK STOCK (Table product_sizes) ---
    $stmtCheck = $pdo->prepare("SELECT stock FROM product_sizes WHERE product_id=? AND size=?");
    $stmtCheck->execute([$product_id, $selected_size]);
    $stockData = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    // If size doesn't exist in DB
    if(!$stockData){
        showAlert('error', 'Stock Error', 'Sorry, this size is not registered in our inventory.');
    }

    $current_stock_db = $stockData['stock'];

    // --- CHECK USER'S EXISTING CART ---
    $stmtCart = $pdo->prepare("SELECT cart_id, quantity FROM cart WHERE user_id=? AND product_id=? AND size=?");
    $stmtCart->execute([$user_id, $product_id, $selected_size]);
    $cartItem = $stmtCart->fetch(PDO::FETCH_ASSOC);

    $qty_in_cart = $cartItem ? $cartItem['quantity'] : 0;
    $total_wanted = $qty_in_cart + $quantity;

    // --- CHECK IF STOCK IS SUFFICIENT ---
    if($total_wanted > $current_stock_db){
        $baki = $current_stock_db - $qty_in_cart;
        
        $msg = "Only $current_stock_db items left in stock. ";
        if($qty_in_cart > 0){
            $msg .= "You already have $qty_in_cart in your cart. ";
        }
        $msg .= ($baki > 0) ? "You can add $baki item only." : "No more stock available to add.";

        showAlert('warning', 'Insufficient Stock', $msg);
    }

    // --- PROCESS DATABASE INSERT/UPDATE ---
    try {
        if($cartItem){
            // UPDATE EXISTING ITEM
            $new_qty = $cartItem['quantity'] + $quantity;
            $stmtUpdate = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
            $stmtUpdate->execute([$new_qty, $cartItem['cart_id']]);
        } else {
            // INSERT NEW ITEM
            $stmtInsert = $pdo->prepare("INSERT INTO cart (user_id, product_id, size, quantity, price) VALUES (?,?,?,?,?)");
            $stmtInsert->execute([$user_id, $product_id, $selected_size, $quantity, $price]);
        }

        // SUCCESS MESSAGE (Redirects to cart.php after OK)
        showAlert('success', 'Success!', 'Item has been successfully added to your cart.', 'cart.php');

    } catch (PDOException $e) {
        showAlert('error', 'System Error', $e->getMessage());
    }

} else {
    header("Location: dashboard.php");
    exit;
}
?>