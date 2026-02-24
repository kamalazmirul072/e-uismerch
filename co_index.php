<?php
session_start();
require 'database/config.php';

// Ambil semua produk (jika search kosong, ambil semua)
$search = $_GET['search'] ?? '';
if($search != ''){
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_name LIKE ? ORDER BY product_id DESC");
    $stmt->execute(["%$search%"]);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT * FROM products ORDER BY product_id DESC")->fetchAll();
}

// Ambil jumlah item dalam cart (untuk navbar)
$cart_count = 0;
if(isset($_SESSION['user_id'])){
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total_items FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetch()['total_items'] ?? 0;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>e-UisMerch Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="index.php">e-UisMerch</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link active" href="index.php">Home</a>
        </li>
      </ul>

      <!-- Search form -->
      <form class="d-flex me-3" method="get" action="index.php">
        <input class="form-control me-2" type="search" placeholder="Search products" name="search" value="<?= htmlspecialchars($search); ?>">
        <button class="btn btn-light" type="submit">Search</button>
      </form>

      <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" href="cart.php">Cart <span class="badge bg-light text-dark"><?= $cart_count; ?></span></a>
        </li>
        <?php if(isset($_SESSION['user_id'])): ?>
        <li class="nav-item">
            <a class="nav-link" href="logout.php">Logout</a>
        </li>
        <?php else: ?>
        <li class="nav-item">
            <a class="nav-link" href="login.php">Login</a>
        </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">

    <h2 class="mb-4">Products</h2>

    <!-- Alerts -->
    <?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= $_SESSION['success']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= $_SESSION['error']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <div class="row">
        <?php if(count($products) > 0): ?>
            <?php foreach($products as $product): ?>
            <div class="col-md-3 mb-4">
                <div class="card h-100">
                    <img src="uploads/products/<?= $product['image']; ?>" class="card-img-top" style="height:200px; object-fit:cover;">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= $product['product_name']; ?></h5>
                        <p class="card-text"><strong>RM <?= number_format($product['price'],2); ?></strong></p>

                        <form method="post" action="add_to_cart.php" class="mt-auto">
                            <input type="hidden" name="product_id" value="<?= $product['id']; ?>">
                            <input type="number" name="quantity" value="1" min="1" class="form-control mb-2">
                            <button type="submit" name="add_to_cart" class="btn btn-primary w-100">Add to Cart</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No products found.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
