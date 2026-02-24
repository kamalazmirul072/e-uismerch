<?php
require 'database/config.php';

try {
    // ----- Tambah Categories -----
    $categories = ['T-Shirts', 'Hoodies', 'Accessories', 'Stationery'];
    foreach($categories as $cat){
        $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)");
        $stmt->execute([$cat]);
    }

    // Ambil semua category_id untuk products
    $category_ids = $pdo->query("SELECT category_id FROM categories")->fetchAll(PDO::FETCH_COLUMN);

    // ----- Tambah Products -----
    $products = [
        ['University Logo Tee', 35.90, $category_ids[0]],
        ['Campus Hoodie', 80.00, $category_ids[1]],
        ['Keychain', 12.50, $category_ids[2]],
        ['Notebook', 15.00, $category_ids[3]],
        ['Mascot T-Shirt', 40.00, $category_ids[0]],
        ['Water Bottle', 25.00, $category_ids[2]],
    ];

    foreach($products as $p){
        $stmt = $pdo->prepare("INSERT INTO products (product_name, price, category_id) VALUES (?,?,?)");
        $stmt->execute([$p[0], $p[1], $p[2]]);
    }

    echo "Sample data inserted successfully! <br>";
    echo "<a href='dashboard.php'>Go to Dashboard</a>";

} catch(PDOException $e){
    echo "Error: ".$e->getMessage();
}
?>
