<?php
session_start();
require 'database/config.php';

// 1. Check Login
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user'){
    header("Location: login.php"); 
    exit;
}

$user_id = $_SESSION['user_id'];

// --- BARU: Ambil Username dari Database (Supaya tak keluar 'User' biasa) ---
// Kita check dalam table 'users'. Pastikan column nama awak ialah 'username'
$stmtUser = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
$stmtUser->execute([$user_id]);
$userRow = $stmtUser->fetch();

// Kalau jumpa username guna tu, kalau tak jumpa guna 'Member'
$user_name = $userRow['username'] ?? 'Member'; 

// 2. Logic Buang Item (Remove)
if(isset($_GET['remove'])){
    $remove_id = intval($_GET['remove']); 
    
    // Padam item berdasarkan cart_id dan user_id (security)
    $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id=? AND user_id=?");
    $stmt->execute([$remove_id, $user_id]);
    
    header("Location: cart.php");
    exit;
}

// 3. Ambil Item dalam Cart
$stmt = $pdo->prepare("
    SELECT c.cart_id, c.product_id, c.quantity, c.size,
           p.product_name, p.image, p.price
    FROM cart c
    JOIN products p ON c.product_id = p.product_id
    WHERE c.user_id = ?
    ORDER BY c.cart_id DESC
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Kira Total Harga
$total = 0;
foreach($cart_items as $item){
    $total += $item['price'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | e-UisMerch</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* --- THEME COLORS --- */
        :root {
            --primary-red: #d90429; 
            --dark-red: #8d0018;
            --accent-yellow: #ffb703; 
            --bg-color: #f8f9fa;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Poppins', sans-serif;
        }

        /* --- NAVBAR --- */
        .navbar { background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 10px 0; }
        .navbar-logo { height: 45px; width: auto; object-fit: contain; }
        
        .btn-icon-nav {
            border: 2px solid #eee; border-radius: 50%; width: 42px; height: 42px;
            display: flex; align-items: center; justify-content: center;
            color: #333; transition: 0.3s; text-decoration: none;
        }
        .btn-icon-nav:hover { background: var(--primary-red); color: white; border-color: var(--primary-red); }

        /* --- CART STYLES --- */
        .cart-container { background: #fff; border-radius: 18px; box-shadow: 0 5px 15px rgba(0,0,0,0.03); padding: 30px; }
        
        .product-img {
            height: 70px; width: 70px; object-fit: cover;
            border-radius: 10px; border: 1px solid #eee;
        }
        
        /* Table Headers */
        .table thead th { 
            background-color: var(--primary-red); color: white; border: none; font-weight: 500; font-size: 0.9rem;
            padding: 12px;
        }
        .table tbody td { vertical-align: middle; padding: 15px 12px; }
        
        /* Summary Box (Kanan) */
        .summary-box {
            background: #fff; border-radius: 18px; padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border-top: 5px solid var(--accent-yellow);
        }
        
        .btn-checkout {
            background: var(--primary-red); color: white; border-radius: 50px; padding: 12px; font-weight: 600; width: 100%; border:none;
            transition: 0.3s;
        }
        .btn-checkout:hover { background: var(--dark-red); color: var(--accent-yellow); transform: translateY(-2px); }
        
        /* Hover Effect untuk button sampah */
        .btn-delete { color: #aaa; transition: 0.2s; cursor: pointer; }
        .btn-delete:hover { color: #dc3545; transform: scale(1.1); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold text-danger" href="dashboard.php">
            <i class="bi bi-shop me-2"></i>e-UisMerch
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center gap-3 mt-3 mt-lg-0">
                <li class="nav-item">
                    <span class="text-muted small fw-bold me-2">Hello, <?= htmlspecialchars($user_name) ?>!</span>
                </li>
                
                <li class="nav-item">
                    <a href="dashboard.php" class="btn-icon-nav" title="Dashboard / Shop"><i class="bi bi-shop"></i></a>
                </li>

                <li class="nav-item">
                    <a href="my_orders.php" class="btn-icon-nav" title="My Orders"><i class="bi bi-receipt"></i></a>
                </li>
                
                <li class="nav-item">
                     <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5">
    <h3 class="fw-bold mb-4"><i class="bi bi-cart3 text-danger me-2"></i>My Shopping Cart</h3>

    <?php if(empty($cart_items)): ?>
        <div class="text-center py-5 cart-container">
            <i class="bi bi-basket display-1 text-muted mb-3 opacity-25"></i>
            <h4 class="text-muted">Your cart is currently empty.</h4>
            <p class="text-muted small mb-4">Looks like you haven't added anything to your cart yet.</p>
            
            <a href="dashboard.php" class="btn btn-checkout" style="max-width: 250px;">
                <i class="bi bi-arrow-left me-2"></i>Browse Products
            </a>
        </div>
        
    <?php else: ?>
    
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="cart-container table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="rounded-top">
                        <tr>
                            <th style="width: 45%; border-top-left-radius: 8px;">Product</th>
                            <th class="text-center">Size</th>
                            <th class="text-center">Price</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end" style="border-top-right-radius: 8px;">Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($cart_items as $item): ?>
                        <?php 
                            // Fix Image Path
                            $imgList = explode(',', $item['image']);
                            $firstImg = trim($imgList[0]);
                            $imgSrc = (!empty($firstImg)) ? "uploads/products/".$firstImg : "https://dummyimage.com/100x100/eee/aaa.jpg&text=No+Img";
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?= $imgSrc ?>" class="product-img me-3 shadow-sm" alt="Product">
                                    <div>
                                        <h6 class="mb-1 fw-bold text-dark"><?= htmlspecialchars($item['product_name']) ?></h6>
                                        <small class="text-muted" style="font-size: 11px;">Ref: #<?= $item['cart_id'] ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <?php if($item['size']): ?>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($item['size']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-muted small">RM <?= number_format($item['price'], 2) ?></td>
                            <td class="text-center fw-bold"><?= $item['quantity'] ?></td>
                            <td class="text-end fw-bold text-danger">
                                RM <?= number_format($item['price'] * $item['quantity'], 2) ?>
                            </td>
                            
                            <td class="text-end">
                                <a href="cart.php?remove=<?= $item['cart_id'] ?>" 
                                   class="btn-delete" 
                                   onclick="return confirm('Remove this item?')" 
                                   title="Remove Item">
                                    <i class="bi bi-trash3"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="mt-4 pt-3 border-top">
                    <a href="dashboard.php" class="text-decoration-none fw-bold text-secondary small">
                        <i class="bi bi-arrow-left me-1"></i> Continue Shopping
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="summary-box sticky-top" style="top: 100px; z-index: 1;">
                <h5 class="fw-bold mb-4">Order Summary</h5>
                
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Subtotal (<?= count($cart_items) ?> items)</span>
                    <span class="fw-bold">RM <?= number_format($total, 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 small">
                    <span class="text-muted">Shipping</span>
                    <span class="text-success fw-bold">Free</span>
                </div>
                
                <hr class="my-3 border-secondary border-opacity-10">
                
                <div class="d-flex justify-content-between mb-4">
                    <span class="h5 fw-bold">Total</span>
                    <span class="h5 fw-bold text-danger">RM <?= number_format($total, 2) ?></span>
                </div>

                <a href="checkout.php" class="btn btn-checkout shadow-sm">
                    Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                </a>
                
                <div class="text-center mt-3">
                    <small class="text-muted" style="font-size: 0.75rem;">
                        <i class="bi bi-shield-check text-success me-1"></i> Secure Checkout Process
                    </small>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<footer class="mt-auto py-4 text-center text-muted" style="background: #fff; margin-top: 50px;">
    <small>&copy; <?= date('Y') ?> e-UisMerch. All rights reserved.</small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>