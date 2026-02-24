<?php
session_start();
require 'database/config.php';

// --- [BARU] HILANGKAN TITIK MERAH NOTIFIKASI ---
// Apabila user masuk ke page ini, sistem akan set session ini supaya titik merah hilang di dashboard
$_SESSION['hide_shipped_notification'] = true;

// 1. Check Login
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// --- PROCESS: SEND CHAT MESSAGE ---
if(isset($_POST['send_message'])){
    $order_id_msg = $_POST['order_id'];
    $message_txt = trim($_POST['message']);

    if(!empty($message_txt)){
        // Insert message into database
        $stmtMsg = $pdo->prepare("INSERT INTO order_messages (order_id, sender, message) VALUES (?, 'user', ?)");
        $stmtMsg->execute([$order_id_msg, $message_txt]);
        
        // Refresh page to see new message
        header("Location: my_orders.php"); 
        exit;
    }
}

// 2. Fetch User Info
$stmtUser = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
$stmtUser->execute([$user_id]);
$currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

$usernameDisplay = $currentUser['username'] ?? 'Member';

// 3. Fetch Orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_id DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | e-UisMerch</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* --- YOUR ORIGINAL THEME COLORS --- */
        :root {
            --primary-red: #d90429; 
            --dark-red: #8d0018;
            --accent-yellow: #ffb703; 
            --bg-color: #f8f9fa;
            --text-dark: #2b2d42;
        }

        body { background-color: var(--bg-color); font-family: 'Poppins', sans-serif; color: var(--text-dark); }
        
        /* --- NAVBAR --- */
        .navbar { background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 10px 0; }
        .navbar-logo { height: 55px; width: auto; object-fit: contain; }

        .btn-icon-nav {
            border: 2px solid #eee; border-radius: 50%; width: 42px; height: 42px;
            display: flex; align-items: center; justify-content: center;
            color: #333; transition: 0.3s; text-decoration: none;
        }
        .btn-icon-nav:hover { background: var(--primary-red); color: white; border-color: var(--primary-red); }

        /* --- ORDER CARD DESIGN --- */
        .order-card {
            background: #fff; border: none; border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.03); margin-bottom: 25px;
            overflow: hidden; transition: transform 0.2s ease;
        }
        .order-card:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.06); }

        .card-header-custom { background: #fff; padding: 20px; border-bottom: 1px solid #f0f0f0; }

        /* Status Colors */
        .status-badge { padding: 6px 15px; border-radius: 30px; font-weight: 600; font-size: 0.8rem; letter-spacing: 0.5px; }
        .status-processing { background-color: #fff8e1; color: #f59e0b; border: 1px solid #ffeeba; }
        .status-shipped { background-color: #e0f2fe; color: #0ea5e9; border: 1px solid #bae6fd; }
        .status-onprogress { background-color: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0; }
        .status-cancelled { background-color: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }

        /* Product List */
        .product-thumb { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; }
        .item-row { padding: 15px; border-bottom: 1px dashed #f0f0f0; transition: background 0.2s; }
        .item-row:last-child { border-bottom: none; }
        .item-row:hover { background: #fafafa; }

        /* Footer Info */
        .card-footer-custom { background: #fdfdfd; padding: 20px; border-top: 1px solid #f0f0f0; }
        .total-label { font-size: 0.9rem; color: #6c757d; }
        .total-price { color: var(--primary-red); font-weight: 700; font-size: 1.2rem; }

        .btn-receipt {
            border: 1px solid #dee2e6; color: #495057; font-size: 0.85rem; padding: 8px 15px; border-radius: 50px; transition: 0.3s;
        }
        .btn-receipt:hover { background: var(--text-dark); color: #fff; border-color: var(--text-dark); }

        /* --- ADDED: CHAT BUBBLE STYLES --- */
        .chat-box { max-height: 300px; overflow-y: auto; background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 1px solid #eee; }
        .msg-bubble { padding: 8px 12px; border-radius: 15px; margin-bottom: 10px; font-size: 0.9rem; max-width: 80%; }
        .msg-user { background: #dcfce7; color: #14532d; align-self: flex-end; margin-left: auto; border-bottom-right-radius: 2px; }
        .msg-admin { background: #fff; border: 1px solid #ddd; align-self: flex-start; margin-right: auto; border-bottom-left-radius: 2px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="navbar-logo">
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center gap-3 mt-3 mt-lg-0">
                <li class="nav-item">
                    <span class="text-muted small fw-bold me-2">Hello, <?= htmlspecialchars($usernameDisplay) ?>!</span>
                </li>
                <li class="nav-item">
                    <a href="dashboard.php" class="btn-icon-nav" title="Shop"><i class="bi bi-shop"></i></a>
                </li>
                <li class="nav-item">
                    <a href="cart.php" class="btn-icon-nav" title="Cart"><i class="bi bi-cart3"></i></a>
                </li>
                <li class="nav-item">
                     <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5" style="max-width: 850px;">
    
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h3 class="fw-bold mb-1">My Order History</h3>
            <p class="text-muted small mb-0">Track and manage your recent purchases.</p>
        </div>
        <span class="badge bg-secondary rounded-pill px-3 py-2"><?= count($orders) ?> Orders</span>
    </div>

    <?php if(empty($orders)): ?>
        <div class="text-center py-5 bg-white rounded-4 shadow-sm">
            <div class="mb-3">
                <i class="bi bi-box-seam display-1 text-muted opacity-25"></i>
            </div>
            <h5 class="text-muted fw-bold">No orders found yet.</h5>
            <p class="text-muted small mb-4">It looks like you haven't placed any orders.</p>
            <a href="dashboard.php" class="btn btn-danger rounded-pill px-4 py-2 shadow-sm">
                <i class="bi bi-cart-plus me-2"></i>Start Shopping
            </a>
        </div>
    <?php endif; ?>

    <?php foreach($orders as $o): ?>
        <?php 
            // Setting Colors & Status
            $s = strtolower($o['status']);
            $badgeClass = 'status-processing'; 
            $statusIcon = 'bi-hourglass-split';
            $statusText = 'Processing';

            if($s == 'shipped') {
                $badgeClass = 'status-shipped';
                $statusIcon = 'bi-truck';
                $statusText = 'Shipped';
            } 
            elseif($s == 'onprogress') {
                $badgeClass = 'status-onprogress';
                $statusIcon = 'bi-arrow-repeat';
                $statusText = 'OnProgress';
            } 
            elseif($s == 'cancelled') {
                $badgeClass = 'status-cancelled';
                $statusIcon = 'bi-x-circle-fill';
                $statusText = 'Cancelled';
            }
        ?>

        <div class="order-card">
            <div class="card-header-custom d-flex flex-wrap justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                        <i class="bi bi-receipt text-secondary fs-5"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark">Order #<?= $o['order_id'] ?></div>
                        <div class="small text-muted">
                            <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?>
                        </div>
                    </div>
                </div>
                <div class="mt-2 mt-md-0">
                    <span class="status-badge <?= $badgeClass ?>">
                        <i class="bi <?= $statusIcon ?> me-1"></i> <?= $statusText ?>
                    </span>
                </div>
            </div>

            <div class="px-0">
                <?php 
                    // Query for items + images
                    $stmtItems = $pdo->prepare("
                        SELECT oi.*, p.product_name, p.image 
                        FROM order_items oi 
                        JOIN products p ON oi.product_id = p.product_id 
                        WHERE oi.order_id = ?
                    ");
                    $stmtItems->execute([$o['order_id']]);
                    $items = $stmtItems->fetchAll();
                ?>
                
                <?php foreach($items as $item): ?>
                    <?php 
                        $imgList = explode(',', $item['image']);
                        $imgSrc = !empty($imgList[0]) ? "uploads/products/".trim($imgList[0]) : "https://dummyimage.com/100x100/eee/aaa.jpg&text=No+Img";
                    ?>
                    <div class="item-row d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <img src="<?= $imgSrc ?>" class="product-thumb me-3" alt="Product">
                            <div>
                                <div class="fw-semibold text-dark mb-1"><?= htmlspecialchars($item['product_name']) ?></div>
                                <div class="d-flex gap-2">
                                    <?php if($item['size']): ?>
                                        <span class="badge bg-light text-secondary border px-2">Size: <?= $item['size'] ?></span>
                                    <?php endif; ?>
                                    <span class="text-muted small">Qty: x<?= $item['quantity'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card-footer-custom">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    
                    <div>
                        <div class="total-label">Total Amount</div>
                        <div class="total-price">RM <?= number_format($o['total'], 2) ?></div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-end">
                        
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#chatModal<?= $o['order_id'] ?>">
                            <i class="bi bi-chat-dots me-1"></i> Chat / Report
                        </button>

                        <a href="invoice.php?order_id=<?= $o['order_id'] ?>" target="_blank" class="btn btn-dark btn-sm rounded-pill px-3">
                            <i class="bi bi-printer me-1"></i> Invoice
                        </a>

                        <?php if($o['receipt']): ?>
                            <a href="uploads/receipts/<?= $o['receipt'] ?>" target="_blank" class="btn-receipt">
                                <i class="bi bi-file-earmark-image me-1"></i> Proof
                            </a>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="chatModal<?= $o['order_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h6 class="modal-title fw-bold">Chat - Order #<?= $o['order_id'] ?></h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        
                        <div class="chat-box d-flex flex-column">
                            <?php
                                // Fetch messages for this specific order
                                $stmtMsg = $pdo->prepare("SELECT * FROM order_messages WHERE order_id = ? ORDER BY created_at ASC");
                                $stmtMsg->execute([$o['order_id']]);
                                $msgs = $stmtMsg->fetchAll();

                                if(count($msgs) == 0){
                                    echo "<div class='text-center text-muted my-4 small'>
                                            <i class='bi bi-chat-square-text fs-3 d-block mb-2'></i>
                                            No messages yet.<br>Ask admin about payment or size changes here.
                                          </div>";
                                }

                                foreach($msgs as $msg){
                                    $isMe = ($msg['sender'] == 'user');
                                    $bubbleClass = $isMe ? 'msg-user' : 'msg-admin';
                                    $senderName = $isMe ? 'You' : 'Admin';
                                    
                                    echo "<div class='msg-bubble $bubbleClass'>
                                            <strong class='d-block small text-muted mb-1'>$senderName</strong>
                                            ".htmlspecialchars($msg['message'])."
                                          </div>";
                                }
                            ?>
                        </div>

                        <form method="POST">
                            <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                            <div class="input-group">
                                <input type="text" name="message" class="form-control" placeholder="Type your message..." required>
                                <button type="submit" name="send_message" class="btn btn-primary">
                                    <i class="bi bi-send-fill"></i>
                                </button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

</div>

<footer class="mt-auto py-4 text-center text-muted">
    <small>&copy; <?= date('Y') ?> e-UisMerch. All rights reserved.</small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>