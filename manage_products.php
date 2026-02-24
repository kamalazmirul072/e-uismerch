<?php
session_start();
require 'database/config.php';

// 1. Check Admin
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    header("Location: login.php"); exit;
}

// Senarai saiz tetap
$sizeList = ['XS','S','M','L','XL','XXL'];

// --- FUNCTION: UPLOAD SINGLE IMAGE (COVER) ---
function uploadSingleImage($fileInput){
    $targetDir = "uploads/products/";
    $ext = pathinfo($fileInput['name'], PATHINFO_EXTENSION);
    $newName = time() . "_cover_" . uniqid() . "." . $ext;
    
    if(move_uploaded_file($fileInput['tmp_name'], $targetDir . $newName)){
        return $newName;
    }
    return null;
}

// --- FUNCTION: UPLOAD MULTIPLE IMAGES (GALLERY) ---
function uploadMultipleImages($fileInput){
    $uploadedFiles = [];
    $targetDir = "uploads/products/";
    
    foreach($fileInput['name'] as $key => $name){
        if($fileInput['error'][$key] == 0){
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $newName = time() . "_gal_" . $key . "_" . uniqid() . "." . $ext;
            
            if(move_uploaded_file($fileInput['tmp_name'][$key], $targetDir . $newName)){
                $uploadedFiles[] = $newName;
            }
        }
    }
    return $uploadedFiles;
}

// --- HANDLE ADD PRODUCT ---
if(isset($_POST['add'])){
    $name  = trim($_POST['name']);
    $price = $_POST['price'];
    $cat   = $_POST['cat'];
    $is_nosize = isset($_POST['is_nosize']); 

    $finalImages = [];

    // Upload Cover
    if(isset($_FILES['cover_img']) && $_FILES['cover_img']['error'] == 0){
        $cover = uploadSingleImage($_FILES['cover_img']);
        if($cover) $finalImages[] = $cover;
    }

    // Upload Gallery
    if(isset($_FILES['gallery_img'])){
        $gallery = uploadMultipleImages($_FILES['gallery_img']);
        $finalImages = array_merge($finalImages, $gallery);
    }

    $imgString = implode(',', $finalImages);

    try {
        $pdo->beginTransaction();

        // Insert Product Info
        $stmt = $pdo->prepare("INSERT INTO products (product_name, image, price, category_id) VALUES (?,?,?,?)");
        $stmt->execute([$name, $imgString, $price, $cat]);
        $newPid = $pdo->lastInsertId();

        // Insert Stock
        $stmtSize = $pdo->prepare("INSERT INTO product_sizes (product_id, size, stock) VALUES (?,?,?)");

        if($is_nosize){
            $singleStock = (int)$_POST['single_stock'];
            $stmtSize->execute([$newPid, 'Unit', $singleStock]); 
        } else {
            $stocks = $_POST['stock'];
            foreach($stocks as $size => $qty){
                $qtyInt = ($qty === '') ? 0 : (int)$qty;
                $stmtSize->execute([$newPid, $size, $qtyInt]);
            }
        }

        $pdo->commit();
        header("Location: manage_products.php?msg=added"); exit;

    } catch(Exception $e) {
        $pdo->rollBack(); die("Error: " . $e->getMessage());
    }
}

// --- HANDLE EDIT PRODUCT ---
if(isset($_POST['edit'])){
    $pid   = $_POST['product_id'];
    $name  = trim($_POST['name']);
    $price = $_POST['price'];
    $cat   = $_POST['cat'];
    $currentImgString = $_POST['current_img'];
    $is_unit_mode = isset($_POST['single_stock_edit']);
    
    $finalImages = [];
    $hasNewUpload = false;

    // Check New Cover
    if(isset($_FILES['cover_img']) && $_FILES['cover_img']['error'] == 0){
        $cover = uploadSingleImage($_FILES['cover_img']);
        if($cover){
            $finalImages[] = $cover;
            $hasNewUpload = true;
        }
    }

    // Check New Gallery
    if(isset($_FILES['gallery_img']) && $_FILES['gallery_img']['error'][0] == 0){
        $gallery = uploadMultipleImages($_FILES['gallery_img']);
        $finalImages = array_merge($finalImages, $gallery);
        $hasNewUpload = true;
    }

    // Determine Final Image String
    if(!$hasNewUpload){
        $finalImgString = $currentImgString;
    } else {
        $finalImgString = implode(',', $finalImages);
    }

    try {
        $pdo->beginTransaction();

        $pdo->prepare("UPDATE products SET product_name=?, price=?, category_id=?, image=? WHERE product_id=?")
            ->execute([$name, $price, $cat, $finalImgString, $pid]);

        // Reset & Re-insert Sizes
        $pdo->prepare("DELETE FROM product_sizes WHERE product_id=?")->execute([$pid]);
        $stmtSize = $pdo->prepare("INSERT INTO product_sizes (product_id, size, stock) VALUES (?,?,?)");
        
        if($is_unit_mode){
            $qty = (int)$_POST['single_stock_edit'];
            $stmtSize->execute([$pid, 'Unit', $qty]);
        } else {
            $stocks = $_POST['stock'];
            foreach($stocks as $size => $qty){
                 $qtyInt = ($qty === '') ? 0 : (int)$qty;
                 $stmtSize->execute([$pid, $size, $qtyInt]);
            }
        }

        $pdo->commit();
        header("Location: manage_products.php?msg=updated"); exit;

    } catch(Exception $e) {
        $pdo->rollBack(); die("Error: " . $e->getMessage());
    }
}

// --- HANDLE DELETE ---
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM products WHERE product_id=?")->execute([$id]);
    header("Location: manage_products.php?msg=deleted"); exit;
}

// --- FETCH DATA ---
$cats = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("
    SELECT p.*, c.category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.category_id 
    WHERE p.is_deleted = 0 
    ORDER BY p.product_id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Products - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body{ background:#f8f9fa; }
        .card { border:none; border-radius:12px; overflow:hidden; transition:0.3s; }
        .card:hover { transform:translateY(-5px); box-shadow:0 10px 20px rgba(0,0,0,0.1); }
        .carousel-item img { height: 220px; object-fit: cover; width: 100%; }
        
        /* Style khas untuk stok kosong (badge merah pudar) */
        .badge-out { 
            background-color: #ffebee; 
            color: #dc3545; 
            border: 1px solid #dc3545; 
            opacity: 0.9;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-light bg-white shadow-sm mb-5">
    <div class="container">
        <span class="navbar-brand fw-bold">e-UisMerch Admin</span>
        <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
    </div>
</nav>

<div class="container">

    <div class="card p-4 mb-5 shadow-sm">
        <h5 class="mb-3 fw-bold text-primary"><i class="fa fa-plus-circle"></i> Add New Product</h5>
        <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="small fw-bold">Product Name</label>
                    <input name="name" class="form-control" placeholder="Product Name" required>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold">Price (RM)</label>
                    <input name="price" type="number" step="0.01" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold">Category</label>
                    <select name="cat" class="form-select" required>
                        <option value="">Select...</option>
                        <?php foreach($cats as $c): ?>
                            <option value="<?=$c['category_id']?>"><?=$c['category_name']?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-12">
                    <div class="p-3 bg-light border rounded">
                        <label class="small fw-bold text-danger mb-1">1. Main Cover Image (Required)</label>
                        <input type="file" name="cover_img" class="form-control mb-3" accept="image/*" required>
                        
                        <label class="small fw-bold text-secondary mb-1">2. Gallery Images (Optional - Multiple)</label>
                        <input type="file" name="gallery_img[]" multiple class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="col-12">
                    <hr class="my-2">
                    <div class="d-flex align-items-center mb-2">
                        <label class="small fw-bold text-success me-3">Stock Type:</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_nosize" id="noSizeToggle" onchange="toggleStockMode()">
                            <label class="form-check-label small" for="noSizeToggle">No Size (Unit Only)</label>
                        </div>
                    </div>

                    <div id="sizedStockInput" class="d-flex flex-wrap gap-2">
                        <?php foreach($sizeList as $size): ?>
                        <div class="input-group input-group-sm" style="width: 100px;">
                            <span class="input-group-text bg-light"><?=$size?></span>
                            <input type="number" name="stock[<?=$size?>]" class="form-control" placeholder="0" min="0">
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="singleStockInput" style="display:none;">
                        <div class="input-group input-group-sm" style="width: 200px;">
                            <span class="input-group-text bg-warning text-dark">Total Units</span>
                            <input type="number" name="single_stock" class="form-control" placeholder="0" min="0">
                        </div>
                    </div>
                </div>

                <div class="col-12 text-end mt-4">
                    <button name="add" class="btn btn-dark px-4 fw-bold">Save Product</button>
                </div>
            </div>
        </form>
    </div>

    <div class="row">
    <?php foreach($products as $p): 
        // Dapatkan stok dari DB
        $stmtS = $pdo->prepare("SELECT size, stock FROM product_sizes WHERE product_id=?");
        $stmtS->execute([$p['product_id']]);
        $variants = $stmtS->fetchAll(PDO::FETCH_KEY_PAIR);

        // Check adakah item ini jenis "Unit" atau "Saiz"
        $isNoSizeItem = array_key_exists('Unit', $variants);
        $images = explode(',', $p['image']); 
        $carouselId = "carouselProduct" . $p['product_id'];
    ?>
        <div class="col-md-3 mb-4">
            <div class="card shadow-sm h-100">
                
                <?php if(count($images) > 1): ?>
                    <div id="<?=$carouselId?>" class="carousel slide" data-bs-interval="false">
                        <div class="carousel-inner">
                            <?php foreach($images as $index => $img): ?>
                                <div class="carousel-item <?= ($index==0) ? 'active' : '' ?>">
                                    <img src="uploads/products/<?=$img?>" class="d-block w-100" alt="img">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#<?=$carouselId?>" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon p-2" aria-hidden="true"></span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#<?=$carouselId?>" data-bs-slide="next">
                            <span class="carousel-control-next-icon p-2" aria-hidden="true"></span>
                        </button>
                    </div>
                <?php else: ?>
                    <img src="uploads/products/<?=$images[0]?>" class="card-img-top" alt="img">
                <?php endif; ?>

                <div class="card-body text-center">
                    <h6 class="fw-bold mb-1"><?=htmlspecialchars($p['product_name'])?></h6>
                    <span class="badge bg-secondary mb-2"><?=htmlspecialchars($p['category_name'])?></span>
                    
                    <div class="bg-light p-2 rounded border mb-2">
                        <div class="d-flex justify-content-center flex-wrap gap-1">
                            
                            <?php if($isNoSizeItem): ?>
                                <?php $qty = $variants['Unit'] ?? 0; ?>
                                <span class="badge <?= ($qty>0) ? 'bg-success' : 'bg-danger' ?> text-white border" style="font-size:11px;">
                                    Stock: <b><?=$qty?></b>
                                </span>

                            <?php else: ?>
                                <?php foreach($sizeList as $size): 
                                    // Kalau DB tiada data untuk saiz ni, set 0
                                    $qty = isset($variants[$size]) ? $variants[$size] : 0; 
                                    
                                    // Logic warna badge
                                    if($qty == 0){
                                        $badgeClass = "badge-out"; // Class merah pudar
                                    } else {
                                        $badgeClass = "bg-white text-dark border"; // Biasa
                                    }
                                ?>
                                    <span class="badge <?=$badgeClass?>" style="font-size:10px;">
                                        <?=$size?>: <b><?=$qty?></b>
                                    </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </div>
                    </div>

                    <h5 class="text-primary fw-bold">RM <?=number_format($p['price'],2)?></h5>

                    <div class="d-flex justify-content-center gap-2 mt-3">
                        <button class="btn btn-sm btn-outline-primary px-3" type="button" data-bs-toggle="collapse" data-bs-target="#editBox<?=$p['product_id']?>">
                            Edit
                        </button>
                        <a href="?delete=<?=$p['product_id']?>" class="btn btn-sm btn-outline-danger px-3" onclick="return confirm('Delete?');">
                            <i class="fa fa-trash"></i>
                        </a>
                    </div>

                    <div class="collapse mt-3 text-start bg-light p-3 rounded border" id="editBox<?=$p['product_id']?>">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="product_id" value="<?=$p['product_id']?>">
                            <input type="hidden" name="current_img" value="<?=$p['image']?>">
                            
                            <label class="small fw-bold">Name</label>
                            <input name="name" value="<?=htmlspecialchars($p['product_name'])?>" class="form-control form-control-sm mb-2" required>
                            
                            <div class="row g-1 mb-2">
                                <div class="col-6">
                                    <label class="small fw-bold">Price</label>
                                    <input name="price" type="number" step="0.01" value="<?=$p['price']?>" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6">
                                    <label class="small fw-bold">Category</label>
                                    <select name="cat" class="form-select form-select-sm">
                                        <?php foreach($cats as $c): ?>
                                            <option value="<?=$c['category_id']?>" <?=($c['category_id']==$p['category_id'])?'selected':''?>>
                                                <?=$c['category_name']?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <label class="small fw-bold text-success">Update Stock:</label>
                            <?php if($isNoSizeItem): ?>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-warning">Total</span>
                                    <input type="number" name="single_stock_edit" value="<?=$variants['Unit']?>" class="form-control">
                                </div>
                            <?php else: ?>
                                <div class="row g-1 mb-2">
                                    <?php foreach($sizeList as $size): 
                                        $val = isset($variants[$size]) ? $variants[$size] : 0;
                                    ?>
                                    <div class="col-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text"><?=$size?></span>
                                            <input type="number" name="stock[<?=$size?>]" value="<?=$val?>" class="form-control" placeholder="0">
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="border-top pt-2 mt-2">
                                <label class="small fw-bold text-danger">Replace Images (Optional)</label>
                                <div class="mb-1">
                                    <label class="small" style="font-size:10px">New Cover:</label>
                                    <input type="file" name="cover_img" class="form-control form-control-sm">
                                </div>
                                <div>
                                    <label class="small" style="font-size:10px">New Gallery:</label>
                                    <input type="file" name="gallery_img[]" multiple class="form-control form-control-sm">
                                </div>
                            </div>

                            <button name="edit" class="btn btn-success btn-sm w-100 fw-bold mt-3">Save Changes</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<script>
function toggleStockMode() {
    var checkBox = document.getElementById("noSizeToggle");
    var sizeInputs = document.getElementById("sizedStockInput");
    var singleInput = document.getElementById("singleStockInput");

    if (checkBox.checked == true){
        sizeInputs.style.display = "none";
        singleInput.style.display = "block";
    } else {
        sizeInputs.style.display = "flex";
        singleInput.style.display = "none";
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>