<?php
session_start();
require 'database/config.php';

// Only admin can access
if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin'){
    exit('Access denied');
}

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    exit('Invalid order ID');
}
$order_id = (int)$_GET['id'];

// Handle status update
if(isset($_POST['status'])){
    $new_status = $_POST['status'];
    if(in_array($new_status, ['shipped','canceled'])){
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$new_status, $order_id]);
        header("Location: order_details.php?id=$order_id");
        exit;
    }
}

// Fetch order and user info
$stmt = $pdo->prepare("
    SELECT o.order_id, o.total, o.status, u.username, u.name, u.address, u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    WHERE o.order_id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$order) exit('Order not found');

// Fetch order items
$stmt2 = $pdo->prepare("
    SELECT oi.quantity, oi.price, p.name AS product_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt2->execute([$order_id]);
$items = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Details #<?php echo $order_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h3>Order Details - #<?php echo $order_id; ?></h3>

    <div class="mb-3">
        <strong>Buyer Info:</strong><br>
        Name: <?php echo htmlspecialchars($order['name']); ?><br>
        Username: <?php echo htmlspecialchars($order['username']); ?><br>
        Address: <?php echo htmlspecialchars($order['address']); ?><br>
        Phone: <?php echo htmlspecialchars($order['phone']); ?><br>
        Status: 
        <?php
            $status = $order['status'];
            if($status=='pending') echo '<span class="badge bg-warning text-dark">Pending</span>';
            elseif($status=='shipped') echo '<span class="badge bg-success">Shipped</span>';
            elseif($status=='canceled') echo '<span class="badge bg-danger">Canceled</span>';
        ?>
    </div>

    <?php if($status == 'pending'): ?>
    <form method="post" class="mb-3">
        <button type="submit" name="status" value="shipped" class="btn btn-success">Mark as Shipped</button>
        <button type="submit" name="status" value="canceled" class="btn btn-danger">Cancel Order</button>
    </form>
    <?php endif; ?>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Price (RM)</th>
                <th>Subtotal (RM)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $grand_total = 0;
            if($items):
                foreach($items as $item):
                    $subtotal = $item['quantity'] * $item['price'];
                    $grand_total += $subtotal;
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['price'],2); ?></td>
                    <td><?php echo number_format($subtotal,2); ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="4">No items found for this order.</td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="table-secondary">
                <th colspan="3">Total</th>
                <th>RM <?php echo number_format($grand_total,2); ?></th>
            </tr>
        </tfoot>
    </table>

    <a href="manage_orders.php" class="btn btn-secondary">Back to Orders</a>
</div>
</body>
</html>
