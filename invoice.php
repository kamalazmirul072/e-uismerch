<?php
session_start();
require 'database/config.php';

// Cek Login & ID Order
if(!isset($_SESSION['user_id']) || !isset($_GET['order_id'])){
    die("Access Denied");
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Ambil Data Order
$stmt = $pdo->prepare("SELECT o.*, u.username, u.email, u.phone, u.address FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ? AND o.user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$order) die("Invoice not found.");

// Ambil Item
$stmtItems = $pdo->prepare("SELECT oi.*, p.product_name FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
$stmtItems->execute([$order_id]);
$items = $stmtItems->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invoice #<?= $order_id ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; color: #333; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0, 0, 0, 0.15); }
        .header { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .logo { font-size: 24px; font-weight: bold; color: #d90429; }
        .invoice-details { text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8f9fa; text-align: left; padding: 10px; border-bottom: 2px solid #ddd; }
        td { padding: 10px; border-bottom: 1px solid #eee; }
        .total { font-size: 18px; font-weight: bold; text-align: right; padding-top: 20px; }
        .btn-print { background: #333; color: white; padding: 10px 20px; text-decoration: none; display: inline-block; margin-top: 20px; cursor: pointer; border:none; }
        
        @media print {
            .btn-print { display: none; }
            .invoice-box { box-shadow: none; border: none; }
        }
    </style>
</head>
<body>

<div class="invoice-box">
    <div class="header">
        <div>
            <div class="logo">e-UisMerch</div>
            <p>Universiti Islam Selangor<br>Bandar Seri Putra, Kajang.</p>
        </div>
        <div class="invoice-details">
            <h2>INVOICE</h2>
            <p>Order ID: #<?= htmlspecialchars($order_id) ?><br>
            Date: <?= date('d/m/Y', strtotime($order['created_at'])) ?><br>
            Status: <?= strtoupper(htmlspecialchars($order['status'] ?? '')) ?></p>
        </div>
    </div>

    <div style="margin-bottom: 30px;">
        <strong>Bill To:</strong><br>
        <?= htmlspecialchars($order['username'] ?? 'Guest') ?><br>
        <?= htmlspecialchars($order['phone'] ?? 'No Phone') ?><br>
        <?= htmlspecialchars($order['address'] ?? 'No Address Provided') ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item Description</th>
                <th>Size</th>
                <th style="text-align:center">Qty</th>
                <th style="text-align:right">Price</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td><?= htmlspecialchars($item['size'] ?? '-') ?></td>
                <td style="text-align:center"><?= $item['quantity'] ?></td>
                <td style="text-align:right">RM <?= number_format($item['price'] ?? 0, 2) ?></td> 
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total">
        Total Amount: RM <?= number_format($order['total'], 2) ?>
    </div>
    
    <div style="text-align: center;">
        <button onclick="window.print()" class="btn-print">Print Invoice</button>
    </div>
</div>

</body>
</html>