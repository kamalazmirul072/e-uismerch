<?php
session_start();
require 'database/config.php';

// 1. Pastikan hanya Admin boleh akses
if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin'){ 
    header("Location: login.php");
    exit;
}

// 2. Tarik senarai kategori untuk dropdown
$stmtCat = $pdo->query("SELECT * FROM categories");
$categories = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

// --- PROSES BILA TEKAN BUTTON SAVE ---
if(isset($_POST['add'])){
    
    // A. Upload Gambar
    $imgName = time() . '_' . $_FILES['img']['name'];
    $targetDir = "uploads/products/" . $imgName;
    move_uploaded_file($_FILES['img']['tmp_name'], $targetDir);

    // B. Masukkan Info Asas (Nama, Harga, Gambar) ke table 'products'
    // Nota: Kita TAK masukkan saiz di sini.
    $sql = "INSERT INTO products (product_name, image, price, category_id) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $_POST['name'],
        $imgName,
        $_POST['price'],
        $_POST['cat']
    ]);

    if($result) {
        // C. Dapatkan ID produk yang baru sahaja dicipta
        $new_product_id = $pdo->lastInsertId();

        // D. Masukkan Stok ke table 'product_sizes'
        $stmtSize = $pdo->prepare("INSERT INTO product_sizes (product_id, size, stock) VALUES (?, ?, ?)");

        // --- PILIHAN 1: Jika user isi stok Baju (S/M/L) ---
        $sizeList = ['S', 'M', 'L', 'XL', '2XL'];
        $hasClothingStock = false;

        foreach($sizeList as $s){
            $inputName = 'stock_' . $s; // Nama input form: stock_S, stock_M...
            $qty = (int)$_POST[$inputName];
            
            if($qty > 0){
                // Masukkan ke database: ID Produk, Nama Saiz, Jumlah Stok
                $stmtSize->execute([$new_product_id, $s, $qty]);
                $hasClothingStock = true;
            }
        }

        // --- PILIHAN 2: Jika user isi stok Unit (Mug/Sticker) ---
        // Jalankan ini HANYA jika tiada stok baju diisi
        if(!$hasClothingStock && isset($_POST['stock_unit']) && $_POST['stock_unit'] > 0){
            $qtyUnit = (int)$_POST['stock_unit'];
            $stmtSize->execute([$new_product_id, 'Unit', $qtyUnit]);
        }

        echo "<script>alert('Produk berjaya ditambah bersama stok!'); window.location='manage_products.php';</script>";
    } else {
        echo "<script>alert('Gagal menambah produk.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Tambah Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow p-4 mx-auto" style="max-width: 700px;">
        <h3 class="mb-4 fw-bold">Tambah Produk Baru</h3>
        
        <form method="POST" enctype="multipart/form-data">
            
            <div class="row g-3 mb-3">
                <div class="col-md-12">
                    <label class="form-label">Nama Produk</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Jersey UIS 2024" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Harga (RM)</label>
                    <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="cat" class="form-select" required>
                        <option value="">Pilih Kategori...</option>
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['category_id'] ?>"><?= $c['category_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Gambar Produk</label>
                    <input type="file" name="img" class="form-control" required>
                </div>
            </div>

            <hr class="my-4">
            
            <h5 class="text-primary mb-3">Masukkan Jumlah Stok</h5>
            <p class="text-muted small">Sila isi salah satu bahagian sahaja (Pakaian ATAU Aksesori).</p>
            
            <div class="card bg-white border mb-3">
                <div class="card-header fw-bold">A. Jika Pakaian (Isi ikut saiz)</div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-2">
                            <label class="small text-center w-100">S</label>
                            <input type="number" name="stock_S" class="form-control text-center" placeholder="0">
                        </div>
                        <div class="col-2">
                            <label class="small text-center w-100">M</label>
                            <input type="number" name="stock_M" class="form-control text-center" placeholder="0">
                        </div>
                        <div class="col-2">
                            <label class="small text-center w-100">L</label>
                            <input type="number" name="stock_L" class="form-control text-center" placeholder="0">
                        </div>
                        <div class="col-2">
                            <label class="small text-center w-100">XL</label>
                            <input type="number" name="stock_XL" class="form-control text-center" placeholder="0">
                        </div>
                        <div class="col-2">
                            <label class="small text-center w-100">2XL</label>
                            <input type="number" name="stock_2XL" class="form-control text-center" placeholder="0">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card bg-white border mb-3">
                <div class="card-header fw-bold">B. Jika Aksesori (Mug/Sticker/Lanyard)</div>
                <div class="card-body">
                    <div class="input-group">
                        <span class="input-group-text">Jumlah Unit</span>
                        <input type="number" name="stock_unit" class="form-control" placeholder="Contoh: 50">
                    </div>
                    <small class="text-danger">*Isi ini SAHAJA jika barang tiada saiz S/M/L.</small>
                </div>
            </div>

            <button type="submit" name="add" class="btn btn-primary w-100 py-2 fw-bold">Simpan Produk & Stok</button>
            <a href="manage_products.php" class="btn btn-outline-secondary w-100 mt-2">Batal</a>
        </form>
    </div>
</div>

</body>
</html>