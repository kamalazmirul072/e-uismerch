<?php
session_start();
require 'database/config.php'; 

// 1. Check Login
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user'){
    header("Location: login.php"); 
    exit;
}

$user_id = $_SESSION['user_id'];

// --- GET USERNAME ---
$stmtUser = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
$stmtUser->execute([$user_id]);
$currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC);
$display_name = $currentUser ? $currentUser['username'] : 'User';

// --- [NEW] SHIPPED NOTIFICATION LOGIC ---
$stmtNotify = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND LOWER(status) = 'shipped'");
$stmtNotify->execute([$user_id]);
$shippedCount = $stmtNotify->fetchColumn();

// Notification logic (Hide if user closed it or has read it)
$showNotification = ($shippedCount > 0 && !isset($_SESSION['hide_shipped_notification']));

// --- FETCH CATEGORIES ---
$catStmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// --- SEARCH & FETCH PRODUCTS ---
$sql = "SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.is_deleted = 0"; 
$params = [];

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $_GET['search'];
    $sql .= " AND p.product_name LIKE ?";
    $params[] = "%$search%";
}

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $sql .= " AND p.category_id = ?";
    $params[] = $_GET['category'];
}

$sql .= " ORDER BY p.product_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>e-UisMerch | Shop</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root { --primary-red: #d90429; --dark-red: #8d0018; --accent-yellow: #ffb703; --bg-color: #f8f9fa; }
        body { background-color: var(--bg-color); font-family: 'Poppins', sans-serif; }

        .navbar { background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 10px 0; }
        .navbar-logo { height: 55px; width: auto; object-fit: contain; }

        .notif-banner {
            background: linear-gradient(45deg, var(--primary-red), #ef233c);
            color: white; padding: 15px 25px; border-radius: 15px;
            margin-bottom: 25px; display: flex; align-items: center;
            justify-content: space-between; box-shadow: 0 8px 20px rgba(217, 4, 41, 0.2);
            animation: slideIn 0.5s ease-out;
        }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .nav-link-category { font-weight: 600; color: #333 !important; padding: 8px 15px !important; border-radius: 8px; transition: 0.3s; }
        .nav-link-category:hover { background-color: #f8f9fa; color: var(--primary-red) !important; }
        .category-dropdown-menu { border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-radius: 12px; padding: 10px; min-width: 200px; }
        .category-item { border-radius: 8px; padding: 10px 15px; font-weight: 500; transition: 0.2s; }
        .category-item:hover { background-color: #fff0f3; color: var(--primary-red); }
        
        .hero-banner {
            background: linear-gradient(135deg, var(--primary-red) 0%, #ff4d6d 100%);
            color: white; border-radius: 20px; padding: 50px 20px; margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(217, 4, 41, 0.3);
        }

        .product-card {
            border: none; border-radius: 18px; background: #fff;
            transition: all 0.3s ease; height: 100%; overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.03); display: flex; flex-direction: column;
        }
        .product-card:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        
        .img-container { height: 250px; overflow: hidden; position: relative; background: #f8f9fa; }
        .carousel-item { height: 250px; }
        .carousel-item img { width: 100%; height: 100%; object-fit: cover; }

        .sold-out-overlay {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255, 255, 255, 0.6); display: flex; justify-content: center; align-items: center;
            z-index: 20; pointer-events: none;
        }
        .sold-out-badge {
            background: var(--primary-red); color: white; padding: 10px 25px;
            font-weight: 800; font-size: 1.2rem; transform: rotate(-15deg); border: 3px solid white;
        }
        
        .category-badge {
            position: absolute; top: 15px; left: 15px; background: var(--accent-yellow); color: #000;
            padding: 5px 15px; border-radius: 20px; font-weight: 700; font-size: 0.75rem; z-index: 10;
        }
        .price-tag { color: var(--primary-red); font-weight: 800; font-size: 1.2rem; }

        .btn-custom-add {
            background: var(--primary-red); color: white; border: none; border-radius: 50px;
            font-weight: 600; padding: 10px 0; transition: all 0.3s;
        }
        .btn-custom-add:hover { background: var(--dark-red); color: var(--accent-yellow); transform: translateY(-3px); }
        .btn-sold-out { background: #6c757d !important; color: #fff !important; cursor: not-allowed; }

        .btn-icon-nav {
            border: 2px solid #eee; border-radius: 50%; width: 45px; height: 45px;
            display: flex; align-items: center; justify-content: center; color: #333; text-decoration: none; transition: 0.3s;
        }
        .btn-icon-nav:hover { background: var(--primary-red); color: white; border-color: var(--primary-red); }
        .form-select-custom, .form-control-custom { background-color: #f1f3f5; border: none; border-radius: 8px; }
        
        .carousel-control-prev, .carousel-control-next { width: 15%; opacity: 0; transition: 0.3s; }
        .img-container:hover .carousel-control-prev, .img-container:hover .carousel-control-next { opacity: 1; }
        .carousel-control-prev-icon, .carousel-control-next-icon { background-color: rgba(0,0,0,0.3); border-radius: 50%; }

        .notif-dot {
            position: absolute;
            top: -4px;
            right: -4px;
            font-size: 0.65rem;
            padding: 4px 6px;
            border: 2px solid #fff;
            z-index: 10;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="navbar-logo">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center gap-2 mt-3 mt-lg-0">
                
                <li class="nav-item dropdown me-lg-3">
                    <a class="nav-link dropdown-toggle nav-link-category" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-grid-3x3-gap-fill me-1"></i> Categories
                    </a>
                    <ul class="dropdown-menu category-dropdown-menu shadow-lg">
                        <li><a class="dropdown-item category-item" href="dashboard.php">All Products</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach($categories as $cat): ?>
                            <li><a class="dropdown-item category-item" href="dashboard.php?category=<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>

                <li class="nav-item">
                    <span class="text-muted small fw-bold">Hello, <?= htmlspecialchars($display_name) ?>!</span>
                </li>

                <li class="nav-item">
                    <a href="cart.php" class="btn-icon-nav position-relative" title="My Cart">
                        <i class="bi bi-cart2 fs-5"></i>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="my_orders.php" class="btn-icon-nav position-relative" title="My Orders" onclick="dismissNotif()">
                        <i class="bi bi-receipt fs-5"></i>
                        <?php if($showNotification): ?>
                            <span class="badge rounded-pill bg-danger notif-dot" id="orderDot">
                                <?= $shippedCount ?>
                                <span class="visually-hidden">shipped orders</span>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item dropdown">
                     <a class="btn-icon-nav" href="#" role="button" data-bs-toggle="dropdown"><i class="bi bi-person fs-5"></i></a>
                     <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2 rounded-4">
                        <li><a class="dropdown-item py-2 text-danger fw-bold" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                     </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">

    <?php if($showNotification): ?>
        <div class="notif-banner" id="shippedAlert">
            <div class="d-flex align-items-center">
                <i class="bi bi-megaphone-fill me-3 fs-3"></i>
                <div>
                    <h6 class="mb-0 fw-bold">Order Ready for Pickup!</h6>
                    <small>You have items with a 'Shipped' status. Please check My Orders.</small>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="my_orders.php" onclick="dismissNotif()" class="btn btn-light btn-sm fw-bold text-danger rounded-pill px-4">View</a>
                <button type="button" class="btn-close btn-close-white" onclick="dismissNotif()"></button>
            </div>
        </div>
    <?php endif; ?>

    <div class="hero-banner text-center">
        <h1 class="fw-bold display-6 mb-3">UIS OFFICIAL MERCHANDISE</h1>
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <form action="" method="GET" class="d-flex bg-white rounded-pill p-1 shadow">
                    <input type="text" name="search" class="form-control border-0 rounded-pill shadow-none ps-4" placeholder="Search products..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    <button class="btn btn-warning rounded-pill px-4 fw-bold text-dark">Search</button>
                </form>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php if(count($products) > 0): ?>
            <?php foreach($products as $p): ?>
            
            <?php 
                $rawImages = isset($p['image']) ? trim($p['image']) : '';
                $imgList = array_filter(explode(',', $rawImages)); 
                if(empty($imgList)) { $imgList = ['placeholder']; }
                $carouselID = "carouselprod" . $p['product_id'];

                $stmtSize = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ? ORDER BY size_id ASC");
                $stmtSize->execute([$p['product_id']]);
                $allSizes = $stmtSize->fetchAll(PDO::FETCH_ASSOC);

                $totalStock = 0;
                foreach($allSizes as $s) { $totalStock += $s['stock']; }
                if(count($allSizes) > 0) { $isSoldOut = ($totalStock <= 0); } 
                else { $isSoldOut = true; $totalStock = 0; }

                $isUnitType = false; $unitStock = 0;
                foreach($allSizes as $s) {
                    if(strcasecmp($s['size'], 'Unit') == 0 || strcasecmp($s['size'], 'Free Size') == 0) {
                        $isUnitType = true; $unitStock = $s['stock']; break; 
                    }
                }
            ?>

            <div class="col-6 col-md-4 col-lg-3">
                <div class="card product-card">
                    <div class="img-container">
                        <span class="category-badge"><?= htmlspecialchars($p['category_name'] ?? '-') ?></span>
                        <?php if($isSoldOut): ?>
                        <div class="sold-out-overlay"><div class="sold-out-badge">SOLD OUT</div></div>
                        <?php endif; ?>
                        
                        <div id="<?= $carouselID ?>" class="carousel slide h-100" data-bs-interval="false"> 
                            <div class="carousel-inner h-100">
                                <?php foreach($imgList as $index => $imgName): 
                                    $finalSrc = (file_exists(__DIR__."/uploads/products/".trim($imgName)) && trim($imgName) != 'placeholder') 
                                        ? "uploads/products/" . trim($imgName) : "https://dummyimage.com/400x400/eee/aaa.jpg&text=No+Img";
                                ?>
                                    <div class="carousel-item <?= ($index === 0) ? 'active' : '' ?>">
                                        <img src="<?= $finalSrc ?>" class="d-block w-100" alt="Product">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if(count($imgList) > 1 && !$isSoldOut): ?>
                                <button class="carousel-control-prev" type="button" data-bs-target="#<?= $carouselID ?>" data-bs-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#<?= $carouselID ?>" data-bs-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body d-flex flex-column p-3 text-center">
                        <h6 class="fw-bold text-dark text-truncate mb-1"><?= htmlspecialchars($p['product_name']) ?></h6>
                        <div class="price-tag mb-3">RM <?= number_format($p['price'], 2) ?></div>

                        <form method="POST" action="add_to_cart.php" class="mt-auto w-100" onsubmit="return validateStock(this)">
                            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                            <fieldset <?= $isSoldOut ? 'disabled' : '' ?>>
                                <div class="row g-2 mb-3 align-items-center">
                                    <?php if($isUnitType): ?>
                                        <input type="hidden" name="size" value="Unit">
                                        <input type="hidden" class="stock-check" value="<?= $unitStock ?>">
                                        <div class="col-12 small mb-1">
                                            Stock: <strong class="<?= $unitStock <= 0 ? 'text-danger' : 'text-muted' ?>"><?= $unitStock ?></strong> available
                                        </div>
                                        <div class="col-12">
                                            <input type="number" name="quantity" value="1" min="1" max="<?= $unitStock ?>" class="form-control form-control-sm text-center form-control-custom">
                                        </div>
                                    <?php else: ?>
                                        <div class="col-7">
                                            <select name="size" class="form-select form-select-sm form-select-custom size-selector" required>
                                                <option value="" selected disabled>Size</option>
                                                <?php foreach($allSizes as $s): ?>
                                                    <option value="<?= $s['size'] ?>" data-stock="<?= $s['stock'] ?>" <?= ($s['stock'] <= 0) ? 'disabled style="color:red; font-weight:bold;"' : '' ?>>
                                                        <?= $s['size'] ?> <?= ($s['stock'] <= 0) ? '(Sold Out)' : '' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-5">
                                            <input type="number" name="quantity" value="1" min="1" class="form-control form-control-sm text-center form-control-custom">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <button name="add_cart" class="btn btn-custom-add w-100 <?= $isSoldOut ? 'btn-sold-out' : '' ?>">
                                    <i class="bi <?= $isSoldOut ? 'bi-x-circle' : 'bi-bag-plus-fill' ?> me-1"></i> <?= $isSoldOut ? 'SOLD OUT' : 'Add to Cart' ?>
                                </button>
                            </fieldset>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5"><h4 class="text-muted">No products found.</h4></div>
        <?php endif; ?>
    </div>
</div>

<footer class="mt-5 py-4 text-center text-muted" style="background: #fff; border-top: 3px solid var(--primary-red);">
    <small class="fw-bold">e-UisMerch &copy; <?= date('Y') ?></small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function dismissNotif() {
    // Hide the banner
    const banner = document.getElementById('shippedAlert');
    if(banner) banner.style.display = 'none';
    
    // Hide the red dot
    const dot = document.getElementById('orderDot');
    if(dot) dot.style.display = 'none';

    // Update session so they stay hidden on next refresh
    fetch('update_notification.php')
        .then(response => response.json())
        .catch(err => console.error('Error:', err));
}

function validateStock(form) {
    let selectBox = form.querySelector('.size-selector');
    if (!selectBox) {
        let stockInput = form.querySelector('.stock-check');
        let requestedQty = form.querySelector('input[name="quantity"]').value;
        if(stockInput && (parseInt(stockInput.value) <= 0 || parseInt(stockInput.value) < parseInt(requestedQty))){
            Swal.fire({ icon: 'error', title: 'Insufficient Stock', text: 'Not enough stock available!', confirmButtonColor: '#d90429' });
            return false;
        }
        return true; 
    }
    if (selectBox.value === "") return true;
    let selectedOption = selectBox.options[selectBox.selectedIndex];
    let stock = parseInt(selectedOption.getAttribute('data-stock'));
    let requestedQty = form.querySelector('input[name="quantity"]').value;
    if (stock <= 0 || requestedQty > stock) {
        Swal.fire({ icon: 'error', title: 'Out of Stock!', text: `Insufficient stock for size ${selectBox.value}.`, confirmButtonColor: '#d90429' });
        return false; 
    }
    return true; 
}
</script>

</body>
</html>