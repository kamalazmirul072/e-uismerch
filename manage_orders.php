<?php
session_start();
require 'database/config.php';

// 1. Block if not admin
if(!isset($_SESSION['user_id']) || $_SESSION['user_role']!='admin'){
    header("Location: login.php");
    exit;
}

// 2. Logic: Update Status
if(isset($_POST['update_status'])){
    $pdo->prepare("UPDATE orders SET status=? WHERE order_id=?")
        ->execute([$_POST['status'], $_POST['order_id']]);
        
    header("Location: manage_orders.php");
    exit;
}

// --- NEW LOGIC: EDIT ORDER ITEMS (CHANGE PRODUCT / SIZE / QUANTITY) ---
if(isset($_POST['update_order_items'])){
    $order_id_edit = $_POST['order_id'];
    $new_total = $_POST['new_total'];
    
    $item_ids = $_POST['item_id']; // Using item_id column
    $product_ids = $_POST['product_id'];
    $sizes = $_POST['size'];
    $quantities = $_POST['quantity'];

    // Loop through each item and update one by one
    for($i = 0; $i < count($item_ids); $i++) {
        $stmtEdit = $pdo->prepare("UPDATE order_items SET product_id=?, size=?, quantity=? WHERE item_id=?");
        $stmtEdit->execute([$product_ids[$i], $sizes[$i], $quantities[$i], $item_ids[$i]]);
    }

    // Update the new total price manually
    $pdo->prepare("UPDATE orders SET total=? WHERE order_id=?")->execute([$new_total, $order_id_edit]);

    header("Location: manage_orders.php");
    exit;
}

// --- LOGIC: SEND REPLY (ADMIN) ---
if(isset($_POST['send_reply'])){
    $order_id_msg = $_POST['order_id'];
    $message_txt = trim($_POST['message']);

    if(!empty($message_txt)){
        // Sender is 'admin'
        $stmtMsg = $pdo->prepare("INSERT INTO order_messages (order_id, sender, message) VALUES (?, 'admin', ?)");
        $stmtMsg->execute([$order_id_msg, $message_txt]);
        
        header("Location: manage_orders.php"); 
        exit;
    }
}

// 3. Logic: Delete Order
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    // Delete messages first to avoid foreign key error
    $pdo->prepare("DELETE FROM order_messages WHERE order_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM order_items WHERE order_id=?")->execute([$id]); 
    $pdo->prepare("DELETE FROM orders WHERE order_id=?")->execute([$id]);
    
    echo "<script>alert('Order deleted successfully'); window.location='manage_orders.php';</script>";
}

// 4. Fetch Data Orders
$orders = $pdo->query("
    SELECT o.*, u.username, u.email, u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.order_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// 5. Fetch ALL Products (For Dropdown in Edit Modal)
$all_products = $pdo->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Calculate Stats
$total_orders = count($orders);
$pending_orders = 0;
$total_revenue = 0;
foreach($orders as $o) {
    if($o['status'] == 'Processing') $pending_orders++;
    if($o['status'] != 'Cancelled') $total_revenue += $o['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        /* ORIGINAL CSS MAINTAINED 100% */
        :root { --primary-color: #4e73df; --bg-color: #f3f4f6; }
        body { background-color: var(--bg-color); font-family: 'Poppins', sans-serif; color: #555; }

        /* Navbar */
        .navbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 0; }
        .navbar-brand { font-weight: 600; color: var(--primary-color); }

        /* Stats Cards */
        .stat-card {
            background: #fff; border: none; border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02); transition: 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .icon-box {
            width: 50px; height: 50px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
        }

        /* Main Table Card */
        .main-card {
            border: none; border-radius: 15px; background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.03); padding: 25px;
        }

        /* Table Styling */
        .table thead th {
            background: #f8f9fa; border: none; color: #8898aa;
            font-weight: 600; font-size: 0.85rem; text-transform: uppercase; padding: 15px;
        }
        .table tbody td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 0.9rem; }
        
        /* Badges */
        .badge-status { padding: 8px 12px; border-radius: 30px; font-weight: 500; font-size: 0.75rem; }
        .bg-status-processing { background: #fff3cd; color: #856404; }
        .bg-status-shipped { background: #cff4fc; color: #055160; }
        .bg-status-cancelled { background: #f8d7da; color: #842029; }

        /* Item List */
        .item-list { list-style: none; padding: 0; margin: 0; }
        .size-tag { background: #e9ecef; color: #495057; font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; margin-left: 5px; }

        /* Buttons */
        .btn-action { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: none; }
        .btn-save { background: #e3f2fd; color: #0d6efd; }
        .btn-delete { background: #fce8e6; color: #dc3545; }
        .btn-chat { background: #dcfce7; color: #16a34a; }
        .btn-edit { background: #fff3cd; color: #856404; }

        /* --- CHAT STYLES --- */
        .chat-box { max-height: 300px; overflow-y: auto; background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 1px solid #eee; }
        .msg-bubble { padding: 8px 12px; border-radius: 15px; margin-bottom: 10px; font-size: 0.9rem; max-width: 80%; }
        .msg-admin { background: #e3f2fd; color: #0369a1; align-self: flex-end; margin-left: auto; border-bottom-right-radius: 2px; }
        .msg-user { background: #fff; border: 1px solid #ddd; align-self: flex-start; margin-right: auto; border-bottom-left-radius: 2px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="#"><i class="bi bi-shield-lock-fill me-2"></i>Admin Panel</a>
        <div class="d-flex gap-2">
            <a href="admin_dashboard.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                <i class="bi bi-grid-1x2-fill me-1"></i> Dashboard
            </a>
            <a href="logout.php" class="btn btn-danger btn-sm rounded-pill px-3">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card p-3 d-flex align-items-center">
                <div class="icon-box bg-primary bg-opacity-10 text-primary me-3"><i class="bi bi-bag-check"></i></div>
                <div>
                    <h6 class="text-muted mb-0 small">Total Orders</h6>
                    <h4 class="mb-0 fw-bold"><?= $total_orders ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-3 d-flex align-items-center">
                <div class="icon-box bg-warning bg-opacity-10 text-warning me-3"><i class="bi bi-hourglass-split"></i></div>
                <div>
                    <h6 class="text-muted mb-0 small">Pending Process</h6>
                    <h4 class="mb-0 fw-bold"><?= $pending_orders ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-3 d-flex align-items-center">
                <div class="icon-box bg-success bg-opacity-10 text-success me-3"><i class="bi bi-currency-dollar"></i></div>
                <div>
                    <h6 class="text-muted mb-0 small">Total Revenue</h6>
                    <h4 class="mb-0 fw-bold">RM <?= number_format($total_revenue) ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="main-card">
        <div class="mb-4 pb-2 border-bottom">
            <h5 class="fw-bold mb-0 text-dark">Order Management List</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th style="min-width: 200px;">Items</th>
                        <th>Amount & Pay</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th class="text-end" style="min-width: 220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($orders as $o): ?>
                    <tr>
                        <td>
                            <span class="fw-bold text-primary">#<?= $o['order_id'] ?></span><br>
                            <small class="text-muted" style="font-size: 11px;">
                                <?= date('d M, h:i A', strtotime($o['created_at'])) ?>
                            </small>
                        </td>

                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center text-primary fw-bold me-2" style="width: 35px; height: 35px;">
                                    <?= strtoupper(substr($o['username'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="fw-bold small"><?= htmlspecialchars($o['username']) ?></div>
                                    <div class="text-muted small" style="font-size: 11px;">
                                        <?= htmlspecialchars($o['phone'] ?? '-') ?>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            <?php 
                                $stmtItems = $pdo->prepare("SELECT oi.*, p.product_name FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
                                $stmtItems->execute([$o['order_id']]);
                                $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <ul class="item-list">
                                <?php foreach($items as $item): ?>
                                    <li>
                                        <i class="bi bi-dot text-muted"></i>
                                        <span class="small fw-semibold"><?= htmlspecialchars($item['product_name']) ?></span>
                                        <?php if(!empty($item['size'])): ?>
                                            <span class="size-tag"><?= $item['size'] ?></span>
                                        <?php endif; ?>
                                        <span class="text-muted ms-1 small">x<?= $item['quantity'] ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </td>

                        <td>
                            <div class="fw-bold text-dark">RM <?= number_format($o['total'], 2) ?></div>
                            <div class="mt-1">
                                <?php if($o['receipt']): ?>
                                    <a href="uploads/receipts/<?= $o['receipt'] ?>" target="_blank" class="text-decoration-none small text-info">
                                        <i class="bi bi-paperclip"></i> Receipt
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small fst-italic">No Receipt</span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td>
                            <span class="d-inline-block text-truncate text-muted small" style="max-width: 150px;" title="<?= htmlspecialchars($o['address'] ?? '') ?>">
                                <?= htmlspecialchars($o['address'] ?? '') ?>
                            </span>
                        </td>

                        <td>
                            <?php 
                                $statusClass = 'bg-status-' . strtolower($o['status']);
                                if(!in_array(strtolower($o['status']), ['processing','shipped','cancelled'])) {
                                    $statusClass = 'bg-light text-dark border'; 
                                }
                            ?>
                            <span class="badge badge-status <?= $statusClass ?>"><?= $o['status'] ?></span>
                        </td>

                        <td class="text-end">
                            <form method="post" class="d-flex align-items-center justify-content-end gap-2">
                                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                
                                <select name="status" class="form-select form-select-sm" style="width: 105px; font-size: 0.8rem;">
                                    <option <?= $o['status']=='Processing'?'selected':'' ?>>Processing</option>
                                    <option <?= $o['status']=='Shipped'?'selected':'' ?>>Shipped</option>
                                    <option <?= $o['status']=='Cancelled'?'selected':'' ?>>Cancelled</option>
                                </select>

                                <button type="submit" name="update_status" class="btn-action btn-save" title="Update Status">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                                
                                <button type="button" class="btn-action btn-edit" title="Edit Items" data-bs-toggle="modal" data-bs-target="#editModal<?= $o['order_id'] ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <?php
                                    // LOGIC FOR RED DOT: Check if the last message in this order is from the user
                                    $stmtLastMsg = $pdo->prepare("SELECT sender FROM order_messages WHERE order_id = ? ORDER BY created_at DESC LIMIT 1");
                                    $stmtLastMsg->execute([$o['order_id']]);
                                    $lastMsg = $stmtLastMsg->fetch(PDO::FETCH_ASSOC);
                                    
                                    // Show red dot ONLY if there is a message AND the last sender is not 'admin'
                                    $showRedDot = ($lastMsg && $lastMsg['sender'] !== 'admin');
                                ?>
                                <button type="button" class="btn-action btn-chat position-relative" title="Chat with Customer" data-bs-toggle="modal" data-bs-target="#chatModal<?= $o['order_id'] ?>">
                                    <i class="bi bi-chat-dots"></i>
                                    <?php if($showRedDot): ?>
                                        <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle" style="width: 11px; height: 11px;">
                                            <span class="visually-hidden">New message</span>
                                        </span>
                                    <?php endif; ?>
                                </button>

                                <a href="?delete=<?= $o['order_id'] ?>" 
                                   class="btn-action btn-delete" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this order?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if(count($orders) == 0): ?>
                <div class="text-center p-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No orders found yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php foreach($orders as $o): ?>
    <?php 
        // Re-fetch items to populate inside the modal
        $stmtItems = $pdo->prepare("SELECT oi.*, p.product_name FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
        $stmtItems->execute([$o['order_id']]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <div class="modal fade" id="editModal<?= $o['order_id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0">
                    <h6 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Order #<?= $o['order_id'] ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                    
                    <h6 class="fw-bold mb-3 small text-uppercase text-muted">Ordered Products</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Product Item</th>
                                    <th style="width: 120px;">Size</th>
                                    <th style="width: 100px;">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($items as $item): ?>
                                <tr>
                                    <input type="hidden" name="item_id[]" value="<?= $item['item_id'] ?? '' ?>">
                                    <td>
                                        <select name="product_id[]" class="form-select form-select-sm">
                                            <?php foreach($all_products as $ap): ?>
                                                <option value="<?= $ap['product_id'] ?>" <?= ($item['product_id'] == $ap['product_id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($ap['product_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="size[]" class="form-control form-control-sm text-center" value="<?= htmlspecialchars($item['size']) ?>">
                                    </td>
                                    <td>
                                        <input type="number" name="quantity[]" class="form-control form-control-sm text-center" min="1" value="<?= $item['quantity'] ?>">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-light p-3 rounded">
                        <label class="form-label small fw-bold mb-1">Update Total Price (RM):</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">RM</span>
                            <input type="number" step="0.01" name="new_total" class="form-control fw-bold border-start-0 ps-0" value="<?= $o['total'] ?>">
                        </div>
                        <small class="text-muted mt-1 d-block" style="font-size: 11px;">* Please update the total price manually if you change the product quantity or size.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light rounded-bottom">
                    <button type="button" class="btn btn-sm btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_order_items" class="btn btn-sm btn-warning px-4 fw-bold text-dark shadow-sm">Save Changes</button>
                </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="chatModal<?= $o['order_id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0">
                    <h6 class="modal-title fw-bold text-dark"><i class="bi bi-chat-dots me-2 text-success"></i>Chat - Order #<?= $o['order_id'] ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    
                    <div class="chat-box d-flex flex-column mb-3 shadow-sm">
                        <?php
                            $stmtMsg = $pdo->prepare("SELECT * FROM order_messages WHERE order_id = ? ORDER BY created_at ASC");
                            $stmtMsg->execute([$o['order_id']]);
                            $msgs = $stmtMsg->fetchAll();

                            if(count($msgs) == 0){
                                echo "<div class='text-center text-muted my-4 small'>No messages yet. Start a conversation!</div>";
                            }

                            foreach($msgs as $msg){
                                $isAdmin = ($msg['sender'] == 'admin');
                                $bubbleClass = $isAdmin ? 'msg-admin' : 'msg-user shadow-sm';
                                $senderName = $isAdmin ? 'You' : htmlspecialchars($o['username']);
                                
                                echo "<div class='msg-bubble $bubbleClass'>
                                        <strong class='d-block small text-muted mb-1'>$senderName</strong>
                                        ".htmlspecialchars($msg['message'])."
                                      </div>";
                            }
                        ?>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                        <div class="input-group shadow-sm rounded">
                            <input type="text" name="message" class="form-control border-0 bg-light" placeholder="Type your reply here..." required>
                            <button type="submit" name="send_reply" class="btn btn-success px-4">
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>