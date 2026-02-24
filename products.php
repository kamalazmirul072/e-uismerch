<?php
session_start();
require 'database/config.php';
$products = $pdo->query("SELECT * FROM products")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
<title>Products</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
<h3 class="mb-4">Products</h3>

<div class="row">
<?php foreach($products as $p): ?>
<div class="col-md-3 mb-4">
<div class="card shadow">
<img src="uploads/products/<?php echo $p['image']; ?>" class="card-img-top" style="height:250px;object-fit:cover;">
<div class="card-body">
<h5><?php echo $p['product_name']; ?></h5>
<p>RM <?php echo $p['price']; ?></p>

<form method="POST" action="add_to_cart.php">
<input type="hidden" name="product_id" value="<?php echo $p['product_id']; ?>">
<select name="size" class="form-select mb-2" required>
<option value="">Size</option>
<option>S</option><option>M</option><option>L</option><option>XL</option>
</select>
<input type="number" name="qty" value="1" min="1" class="form-control mb-2">
<button class="btn btn-dark w-100">Add to Cart</button>
</form>

</div>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
</body>
</html>
