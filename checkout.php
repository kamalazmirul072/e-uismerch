<?php
session_start();
require 'database/config.php';

// --- FUNGSI HELPER UNTUK SWEETALERT ---
function showSweetAlert($type, $title, $text, $redirectUrl = null, $useHistoryBack = false) {
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>body { font-family: "Poppins", sans-serif; background: #f8f9fa; }</style>
    </head>
    <body>';

    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: '$type',
                title: '$title',
                text: '$text',
                confirmButtonColor: '#d90429',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    " . ($useHistoryBack ? "history.back();" : "window.location='$redirectUrl';") . "
                }
            });
        });
    </script>";
    
    echo '</body></html>';
    exit;
}

// 1. Check Login
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user'){
    showSweetAlert('warning', 'Access Denied', 'Please log in first to continue.', 'login.php');
}

$user_id = $_SESSION['user_id'];

// 2. Ambil data user (Untuk pre-fill form)
$stmt = $pdo->prepare("SELECT phone, address FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 3. Ambil data cart
$stmt = $pdo->prepare("
    SELECT c.*, p.product_name, p.price
    FROM cart c 
    JOIN products p ON c.product_id = p.product_id
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kalau cart kosong
if(empty($items)){
    header("Location: dashboard.php");
    exit;
}

// Kira Total
$total = 0;
foreach($items as $item){
    $total += $item['price'] * $item['quantity'];
}

// 4. PROSES ORDER (POST)
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $payment = "Online Banking"; 

    // Validasi Input
    if(empty($phone) || empty($address)){
        showSweetAlert('error', 'Missing Info', 'Phone number and Address are required.', null, true);
    }

    // Validasi Resit
    if(!isset($_FILES['receipt']) || $_FILES['receipt']['error'] != 0){
        showSweetAlert('error', 'Payment Receipt Required', 'Please upload your payment receipt to proceed.', null, true);
    }

    // Proses Upload Resit
    $receiptName = time() . '_' . $_FILES['receipt']['name'];
    $targetDir = "uploads/receipts/";
    
    // Create folder jika tiada
    if (!is_dir($targetDir)) { mkdir($targetDir, 0777, true); }
    
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    $ext = strtolower(pathinfo($receiptName, PATHINFO_EXTENSION));
    
    if(!in_array($ext, $allowed)){
        showSweetAlert('error', 'Invalid File', 'Only JPG, PNG or PDF files are allowed.', null, true);
    }

    if(move_uploaded_file($_FILES['receipt']['tmp_name'], $targetDir . $receiptName)){
        
        try {
            // Mula Transaction (Supaya data konsisten)
            $pdo->beginTransaction();

            // --- [BAHAGIAN INI MEMBAIKI MASALAH REPORT KOSONG] ---
            // Kita paksa update profile user dengan info terkini
            $stmtUpdateUser = $pdo->prepare("UPDATE users SET phone = ?, address = ? WHERE user_id = ?");
            $stmtUpdateUser->execute([$phone, $address, $user_id]);

            // A. Insert ke table ORDERS
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, total, phone, address, payment_method, receipt, payment_status, created_at)
                VALUES (?,?,?,?,?,?, 'pending', NOW())
            ");
            $stmt->execute([$user_id, $total, $phone, $address, $payment, $receiptName]);
            $order_id = $pdo->lastInsertId();

            // B. Insert Items & TOLAK STOK
            $stmtInsertItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, size) VALUES (?,?,?,?,?)");
            $stmtDeductStock = $pdo->prepare("UPDATE product_sizes SET stock = stock - ? WHERE product_id = ? AND size = ?");

            foreach($items as $item){
                // Handle jika size kosong (Default: Unit)
                $itemSize = !empty($item['size']) ? $item['size'] : 'Unit';

                // 1. Simpan rekod order item
                $stmtInsertItem->execute([
                    $order_id, 
                    $item['product_id'], 
                    $item['quantity'], 
                    $item['price'],
                    $itemSize
                ]);

                // 2. Tolak stok dari database
                $stmtDeductStock->execute([
                    $item['quantity'],      // Kuantiti nak tolak
                    $item['product_id'],    // ID Product
                    $itemSize               // Saiz
                ]);
            }

            // C. Kosongkan Cart
            $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$user_id]);

            // Commit Transaction
            $pdo->commit();

            // SUCCESS ALERT
            showSweetAlert('success', 'Order Placed!', 'Your order has been submitted successfully. Stock updated.', 'dashboard.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            // showSweetAlert('error', 'System Error', $e->getMessage(), null, true); // Uncomment for debugging
            showSweetAlert('error', 'System Error', 'Failed to process order. Please try again.', null, true);
        }
        
    } else {
        showSweetAlert('error', 'Upload Failed', 'There was an error uploading your receipt.', null, true);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | e-UisMerch</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* --- THEME COLORS --- */
        :root {
            --primary-red: #d90429; 
            --dark-red: #8d0018;
            --accent-yellow: #ffb703; 
            --bg-color: #f8f9fa;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Poppins', sans-serif;
        }

        /* Navbar */
        .navbar { background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 10px 0; }
        .navbar-logo { height: 55px; width: auto; object-fit: contain; }
        .btn-icon-nav {
            border: 2px solid #eee; border-radius: 50%; width: 45px; height: 45px;
            display: flex; align-items: center; justify-content: center;
            color: #333; transition: 0.3s; text-decoration: none;
        }
        .btn-icon-nav:hover { background: var(--primary-red); color: white; border-color: var(--primary-red); }

        /* Checkout Box */
        .checkout-box { background: #fff; border-radius: 18px; box-shadow: 0 5px 15px rgba(0,0,0,0.03); padding: 30px; }
        
        .section-title {
            border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px;
            font-weight: 700; color: var(--dark-red);
        }

        .btn-confirm {
            background: var(--primary-red); color: white; border-radius: 50px; 
            padding: 12px; font-weight: 600; width: 100%; border:none;
        }
        .btn-confirm:hover { background: var(--dark-red); color: var(--accent-yellow); }

        /* QR Box Style */
        .qr-box {
            background: #fff3cd; border: 2px dashed #ffc107; 
            border-radius: 10px; padding: 25px;
        }
        
        .bank-details-card {
            background: #fff;
            border-left: 4px solid var(--primary-red);
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="navbar-logo">
        </a>
        <div class="ms-auto">
             <a href="cart.php" class="btn-icon-nav" title="Back to Cart"><i class="bi bi-arrow-left fs-5"></i></a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row g-4">
        
        <div class="col-lg-7">
            <div class="checkout-box h-100">
                <h4 class="section-title"><i class="bi bi-geo-alt me-2"></i>Shipping & Payment</h4>

                <form method="post" enctype="multipart/form-data" id="checkoutForm">
                    
                    <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
                        <i class="bi bi-info-circle-fill me-2 fs-4"></i>
                        <div>
                            Please verify your details. <strong>No COD available (Online Transfer Only).</strong>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Phone Number</label>
                        <input name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="012-3456789" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Delivery Address</label>
                        <textarea name="address" class="form-control" rows="3" placeholder="College/House Address..." required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    </div>

                    <hr class="my-4">

                    <h5 class="fw-bold mb-3 text-dark">Payment Details</h5>

                    <div class="qr-box text-center mb-4">
                        <h6 class="fw-bold mb-3">Scan QR or Transfer</h6>
                        
                        <img src="uploads/payment/2ed1cc95-d3bd-4a7e-b23e-419eff727efd.jpg" width="220" class="img-fluid mb-3 rounded shadow-sm border" alt="QR Code" onerror="this.src='https://dummyimage.com/220x220/cccccc/000000&text=QR+Code+Missing';">
                        
                        <div class="text-start bank-details-card mb-4">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Bank:</span>
                                <span class="fw-bold">Maybank</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted">Account No:</span>
                                <span class="fw-bold text-danger fs-5" style="letter-spacing: 1px;">162740413597</span>
                            </div>
                        </div>

                        <div class="text-start">
                            <label class="form-label fw-bold">Upload Payment Receipt <span class="text-danger">*</span></label>
                            <input type="file" name="receipt" class="form-control" required accept="image/*,.pdf">
                            <small class="text-muted">Please attach proof of payment to process order.</small>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-confirm shadow mt-2">
                        Confirm Order <i class="bi bi-check-circle ms-1"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="checkout-box bg-white">
                <h4 class="section-title"><i class="bi bi-bag-check me-2"></i>Order Summary</h4>
                
                <div class="table-responsive">
                    <table class="table table-borderless align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $i): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold d-block text-dark"><?= htmlspecialchars($i['product_name']) ?></span>
                                    <?php if(!empty($i['size']) && $i['size'] != 'Unit'): ?>
                                        <small class="badge bg-warning text-dark"><?= htmlspecialchars($i['size']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= $i['quantity'] ?></td>
                                <td class="text-end fw-bold text-secondary">
                                    RM <?= number_format($i['price'] * $i['quantity'], 2) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot style="border-top: 2px solid #eee;">
                            <tr>
                                <td colspan="2" class="h5 fw-bold pt-3">Grand Total</td>
                                <td class="h5 fw-bold text-danger text-end pt-3">
                                    RM <?= number_format($total, 2) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="mt-auto py-4 text-center">
    <small class="text-muted fw-bold">e-UisMerch &copy; <?= date('Y') ?></small>
</footer>

</body>
</html>