<?php
session_start();
require 'database/config.php';

// 1. Block if not admin
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    header("Location: login.php");
    exit;
}

// 2. Add Category
if(isset($_POST['add'])){
    $name = trim($_POST['category_name']);
    if(!empty($name)){
        $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)");
        $stmt->execute([$name]);
        
        // Redirect to prevent form resubmission on page refresh
        header("Location: " . $_SERVER['PHP_SELF']); 
        exit;
    }
}

// 3. Delete Category
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id=?");
    $stmt->execute([$id]);
    
    // Redirect to clean the URL
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 4. Fetch Categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Admin Panel</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root { --primary-color: #4e73df; --bg-color: #f3f4f6; }
        body { background-color: var(--bg-color); font-family: 'Poppins', sans-serif; color: #555; }

        /* Navbar */
        .navbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 0; }
        .navbar-brand { font-weight: 600; color: var(--primary-color); }

        /* Main Card */
        .main-card {
            border: none; border-radius: 15px; background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.03); padding: 25px; margin-bottom: 25px;
        }

        /* Table Styling */
        .table thead th {
            background: #f8f9fa; border: none; color: #8898aa;
            font-weight: 600; font-size: 0.85rem; text-transform: uppercase; padding: 15px;
        }
        .table tbody td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 0.95rem; }

        /* Buttons */
        .btn-action { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: none; transition: 0.2s; }
        .btn-action:hover { opacity: 0.8; }
        .btn-delete { background: #fce8e6; color: #dc3545; }
        
        /* Custom Input Group */
        .custom-input-group { box-shadow: 0 4px 6px rgba(0,0,0,0.02); border-radius: 8px; overflow: hidden; }
        .custom-input-group input { border: 1px solid #e3e6f0; padding: 12px 20px; box-shadow: none !important; }
        .custom-input-group input:focus { border-color: var(--primary-color); }
        .btn-add { background-color: var(--primary-color); color: #fff; padding: 0 25px; font-weight: 500; }
        .btn-add:hover { background-color: #2e59d9; color: #fff; }

        footer { font-size: 0.85rem; color: #888; }
        footer a { color: var(--primary-color); text-decoration: none; }
        footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="admin_dashboard.php"><i class="bi bi-shield-lock-fill me-2"></i>Admin Panel</a>
        <div class="d-flex gap-2">
            <a href="admin_dashboard.php" class="btn btn-outline-primary btn-sm rounded-pill px-3 d-flex align-items-center">
                <i class="bi bi-grid-1x2-fill me-2"></i> Dashboard
            </a>
            <a href="logout.php" class="btn btn-danger btn-sm rounded-pill px-3">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-5" style="max-width: 900px;">

    <div class="main-card">
        <div class="d-flex align-items-center mb-4">
            <div class="bg-primary bg-opacity-10 text-primary rounded d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px; font-size: 1.2rem;">
                <i class="bi bi-plus-lg"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0 text-dark">Add New Category</h5>
                <small class="text-muted">Create a new product category for your store.</small>
            </div>
        </div>

        <form method="POST">
            <div class="input-group custom-input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-tag"></i></span>
                <input type="text" name="category_name" class="form-control border-start-0" placeholder="Enter category name (e.g., T-Shirt, Hoodie)..." required>
                <button type="submit" name="add" class="btn btn-add">Save Category</button>
            </div>
        </form>
    </div>

    <div class="main-card">
        <div class="d-flex align-items-center mb-4 pb-2 border-bottom">
            <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-tags text-success me-2"></i>Category List</h5>
            <span class="badge bg-light text-dark border ms-auto px-3 py-2 rounded-pill"><?= count($categories) ?> Categories Found</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 100px;">ID</th>
                        <th>Category Name</th>
                        <th class="text-end" style="width: 120px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($categories) > 0): ?>
                        <?php foreach($categories as $c): ?>
                        <tr>
                            <td>
                                <span class="text-muted fw-bold">#<?= htmlspecialchars($c['category_id']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($c['category_name']) ?></div>
                            </td>
                            <td class="text-end">
                                <a href="?delete=<?= $c['category_id'] ?>" 
                                   class="btn-action btn-delete" 
                                   title="Delete Category"
                                   onclick="return confirm('Are you sure you want to delete this category?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                No categories found. Please add one above.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer class="text-center mt-4 mb-5">
        <p class="mb-0">&copy; <?= date('Y') ?> e-UisMerch Admin Panel. All rights reserved.</p>
    </footer>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>