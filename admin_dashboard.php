<?php
session_start();
require 'database/config.php';

// Check Admin Login
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    header("Location: login.php"); 
    exit;
}

// 1. Total counts
$product_count = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$category_count = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$order_count = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

// 2. Products per category (Bar Chart)
$categories = $pdo->query("
    SELECT c.category_name, COUNT(p.product_id) AS total
    FROM categories c
    LEFT JOIN products p ON c.category_id = p.category_id
    GROUP BY c.category_id
")->fetchAll(PDO::FETCH_ASSOC);

// 3. Orders per month (Last 12 Months)
$all_orders = $pdo->query("
    SELECT order_date 
    FROM orders 
    WHERE order_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    ORDER BY order_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Process Chart Data
$orders_month = [];
foreach($all_orders as $order){
    $month = date('M Y', strtotime($order['order_date']));
    if(!isset($orders_month[$month])) $orders_month[$month] = 0;
    $orders_month[$month]++;
}

$monthLabels = array_keys($orders_month);
$monthData = array_values($orders_month);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - e-UisMerch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body{ background:#f4f6f9; }
        .dashboard-card{ border:none; border-radius:15px; transition:0.3s; }
        .dashboard-card:hover{ transform:translateY(-5px); box-shadow:0 12px 25px rgba(0,0,0,0.2); }
        .icon-box{ width:60px; height:60px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:24px; color:#fff; }
        .bg-products{ background:linear-gradient(135deg,#667eea,#764ba2); }
        .bg-categories{ background:linear-gradient(135deg,#43cea2,#185a9d); }
        .bg-orders{ background:linear-gradient(135deg,#f7971e,#ffd200); }
        
        /* CSS Untuk Logo Navbar */
        .navbar-brand { font-size: 1.4rem; }
        .navbar-logo {
            height: 40px; /* Saiz logo */
            width: auto;
            margin-right: 10px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="#">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="navbar-logo">
            e-UisMerch Admin
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="manage_products.php"><i class="fa fa-box"></i> Products</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_categories.php"><i class="fa fa-list"></i> Categories</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_orders.php"><i class="fa fa-receipt"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link text-danger fw-bold" href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <h3 class="mb-4 fw-bold">Dashboard Overview</h3>
    <div class="row g-4">

        <div class="col-md-4">
            <div class="card dashboard-card shadow">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-muted">Total Products</h6>
                        <h2 class="fw-bold"><?php echo $product_count; ?></h2>
                        <a href="manage_products.php" class="btn btn-sm btn-dark mt-2">Manage Products</a>
                    </div>
                    <div class="icon-box bg-products"><i class="fa fa-box"></i></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card shadow">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-muted">Total Categories</h6>
                        <h2 class="fw-bold"><?php echo $category_count; ?></h2>
                        <a href="manage_categories.php" class="btn btn-sm btn-dark mt-2">Manage Categories</a>
                    </div>
                    <div class="icon-box bg-categories"><i class="fa fa-list"></i></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card shadow">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-muted">Total Orders</h6>
                        <h2 class="fw-bold"><?php echo $order_count; ?></h2>
                        <a href="manage_orders.php" class="btn btn-sm btn-dark mt-2">View Orders</a>
                    </div>
                    <div class="icon-box bg-orders"><i class="fa fa-receipt"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-5 mb-5">
        <div class="col-md-6">
            <div class="card p-3 shadow h-100">
                <h5>Products per Category</h5>
                <canvas id="productsCategoryChart"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3 shadow h-100">
                <h5>Orders in Last 12 Months</h5>
                <canvas id="ordersMonthChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Products per Category Chart
const categoryLabels = <?php echo json_encode(array_column($categories,'category_name')); ?>;
const categoryData = <?php echo json_encode(array_column($categories,'total')); ?>;

const ctxCategory = document.getElementById('productsCategoryChart').getContext('2d');
new Chart(ctxCategory, {
    type: 'bar',
    data: {
        labels: categoryLabels,
        datasets: [{
            label: 'Products',
            data: categoryData,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235,1)',
            borderWidth: 1
        }]
    },
    options: {responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}
});

// Orders per Month Chart
const monthLabels = <?php echo json_encode($monthLabels); ?>;
const monthData = <?php echo json_encode($monthData); ?>;

const ctxOrders = document.getElementById('ordersMonthChart').getContext('2d');
new Chart(ctxOrders, {
    type: 'line',
    data: {
        labels: monthLabels,
        datasets: [{
            label: 'Orders',
            data: monthData,
            backgroundColor: 'rgba(255, 206, 86, 0.2)',
            borderColor: 'rgba(255, 206, 86,1)',
            borderWidth: 2,
            fill:true,
            tension:0.3
        }]
    },
    options: {responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}
});
</script>

</body>
</html>