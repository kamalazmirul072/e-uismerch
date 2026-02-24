<?php if(session_status()===PHP_SESSION_NONE)session_start(); ?>
<!DOCTYPE html>
<html>
<head>
<title>e-UisMerch</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
body{background:#f4f6f9}
.product-img{height:220px;object-fit:cover}
</style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
<div class="container">
<a class="navbar-brand fw-bold" href="products.php">e-UisMerch</a>
<div>
<?php if(isset($_SESSION['user_id'])): ?>
<a class="btn btn-outline-light btn-sm" href="cart.php">Cart</a>
<?php if($_SESSION['user_role']=='admin'): ?>
<a class="btn btn-warning btn-sm" href="admin_dashboard.php">Admin</a>
<?php endif;?>
<a class="btn btn-danger btn-sm" href="logout.php">Logout</a>
<?php endif;?>
</div>
</div>
</nav>

<div class="container mt-4">
