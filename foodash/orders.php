<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

requireLogin();
$pageTitle = 'My Orders';

// Allow customer to cancel their own Pending order (UPDATE / Cancel)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $stmt = $pdo->prepare("
        UPDATE orders
        SET order_status = 'Cancelled'
        WHERE order_id = ? AND user_id = ? AND order_status = 'Pending'
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    if ($stmt->rowCount() > 0) {
        setFlashMessage('success', "Order #$orderId has been cancelled.");
    } else {
        setFlashMessage('error', 'Only pending orders can be cancelled.');
    }
    header('Location: orders.php');
    exit;
}

// Fetch user's orders
$stmt = $pdo->prepare("
    SELECT * FROM orders
    WHERE user_id = ?
    ORDER BY order_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

// Fetch items for each order
$orderItemsMap = [];
if (!empty($orders)) {
    $ids = array_column($orders, 'order_id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $itemStmt = $pdo->prepare("
        SELECT oi.*, m.item_name
        FROM order_items oi
        JOIN menu_items m ON oi.item_id = m.item_id
        WHERE oi.order_id IN ($placeholders)
    ");
    $itemStmt->execute($ids);
    foreach ($itemStmt->fetchAll() as $row) {
        $orderItemsMap[$row['order_id']][] = $row;
    }
}

require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>My Order History</h1>
        <p class="subtitle">Track live order statuses and review past purchases</p>
    </div>
    <a href="menu.php" class="btn btn-primary">+ Order More Food</a>
</div>

<?php if (empty($orders)): ?>
    <div class="card" style="text-align:center;padding:42px;">
        <h3>You have not placed any orders yet.</h3>
        <p class="subtitle" style="margin:8px 0 18px;">Explore our menu and place your first order today!</p>
        <a href="menu.php" class="btn btn-primary">Browse Menu</a>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date & Time</th>
                        <th>Items Ordered</th>
                        <th>Delivery Address</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong>#<?php echo (int)$order['order_id']; ?></strong></td>
                            <td><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></td>
                            <td>
                                <ul style="margin-left:16px;">
                                    <?php foreach ($orderItemsMap[$order['order_id']] ?? [] as $oi): ?>
                                        <li><?php echo htmlspecialchars($oi['item_name']); ?> &times; <?php echo (int)$oi['quantity']; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td><?php echo htmlspecialchars($order['delivery_address']); ?></td>
                            <td><strong><?php echo formatRM((float)$order['total_amount']); ?></strong></td>
                            <td><?php echo getStatusBadge($order['order_status']); ?></td>
                            <td>
                                <?php if ($order['order_status'] === 'Pending'): ?>
                                    <form method="POST" action="orders.php" onsubmit="return confirm('Cancel Order #<?php echo (int)$order['order_id']; ?>?');">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:#94A3B8;font-size:12px;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
