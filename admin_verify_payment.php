<?php
session_start();
require 'database/config.php';

// 1. CHECK ADMIN (Guna redirect, jangan 'exit' supaya tak jadi blank page)
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// 2. PROSES VERIFY
if (isset($_GET['verify'])) {
    $id = $_GET['verify'];
    
    // Update payment_status JADI 'verified' DAN status order JADI 'processing'
    // Supaya user tahu order mereka sedang diproses lepas bayaran sah
    $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'verified', status = 'processing' WHERE order_id = ?");
    $stmt->execute([$id]);

    // Redirect balik ke page sama supaya URL bersih (hilangkan ?verify=ID)
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 3. AMBIL DATA
// Pastikan ejaan 'Bank Transfer' ni SAMA SEBIJI macam dalam database column payment_method
$stmt = $pdo->prepare("SELECT * FROM orders WHERE payment_method = ? ORDER BY order_id DESC");
$stmt->execute(['Bank Transfer']); 
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Payments | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Verify Bank Transfer Payments</h4>
            <a href="admin_dashboard.php" class="btn btn-light btn-sm">Back to Dashboard</a>
        </div>
        <div class="card-body">
            
            <?php if(count($orders) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Order ID</th>
                            <th>Total (RM)</th>
                            <th>Receipt</th>
                            <th>Payment Status</th>
                            <th>Current Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['order_id'] ?></td>
                            <td class="fw-bold">RM <?= number_format($o['total'], 2) ?></td>
                            
                            <td>
                                <?php if(!empty($o['receipt'])): ?>
                                    <a href="uploads/receipts/<?= $o['receipt'] ?>" target="_blank" class="btn btn-sm btn-info text-white">
                                        View Receipt
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">No Receipt</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if($o['payment_status'] == 'verified'): ?>
                                    <span class="badge bg-success">Verified</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php endif; ?>
                            </td>

                             <td><?= ucfirst($o['status']) ?></td>

                            <td>
                                <?php if($o['payment_status'] == 'pending'): ?>
                                    <a href="?verify=<?= $o['order_id'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Sahkan pembayaran ini?')">
                                        Verify Now
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-sm" disabled>Done</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    Tiada tempahan 'Bank Transfer' dijumpai.
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>