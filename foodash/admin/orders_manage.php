<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$isAdminPage = true;
requireAdmin();
$pageTitle = 'Manage Customer Orders';

$allowedStatuses = ['Pending', 'Preparing', 'Completed', 'Cancelled'];

// Handle UPDATE status & DELETE cancelled order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($action === 'update_status') {
        $newStatus = $_POST['order_status'] ?? 'Pending';
        if (in_array($newStatus, $allowedStatuses, true)) {
            $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
            $stmt->execute([$newStatus, $orderId]);
            setFlashMessage('success', "Order #$orderId updated to $newStatus.");
        }
        header('Location: orders_manage.php');
        exit;
    }

    if ($action === 'delete_order') {
        $stmt = $pdo->prepare("DELETE FROM orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        setFlashMessage('success', "Order #$orderId permanently deleted.");
        header('Location: orders_manage.php');
        exit;
    }
}

// Search, Status Filter & Pagination
$search       = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 6;
$offset       = ($page - 1) * $perPage;

$conditions = ['1=1'];
$params = [];

if ($search !== '') {
    $conditions[] = "(u.full_name LIKE ? OR o.delivery_address LIKE ? OR CAST(o.order_id AS CHAR) LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $conditions[] = "o.order_status = ?";
    $params[] = $statusFilter;
}

$whereSql = implode(' AND ', $conditions);

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.user_id WHERE $whereSql");
$cntStmt->execute($params);
$totalRows  = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$stmt = $pdo->prepare("
    SELECT o.*, u.full_name, u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    WHERE $whereSql
    ORDER BY o.order_date DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Customer Order Management</h1>
        <p class="subtitle">Search orders, update kitchen preparation status, or remove cancelled records</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline">&larr; Back to Dashboard</a>
</div>

<form method="GET" action="orders_manage.php" class="filter-bar">
    <input type="text" name="search" class="form-control" placeholder="Search by Order #, customer name, or address..." value="<?php echo htmlspecialchars($search); ?>">
    <select name="status" class="form-control" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        <?php foreach ($allowedStatuses as $st): ?>
            <option value="<?php echo $st; ?>" <?php echo ($statusFilter === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($search !== '' || $statusFilter !== ''): ?>
        <a href="orders_manage.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Delivery Address & Notes</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Update / Delete</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;">No orders found.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td><strong>#<?php echo (int)$ord['order_id']; ?></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($ord['full_name']); ?></strong><br>
                                <small style="color:#64748B;"><?php echo htmlspecialchars($ord['phone']); ?></small>
                            </td>
                            <td><?php echo date('d M Y, h:i A', strtotime($ord['order_date'])); ?></td>
                            <td>
                                <?php echo htmlspecialchars($ord['delivery_address']); ?>
                                <?php if (!empty($ord['notes'])): ?>
                                    <br><small style="color:#C2410C;">Note: <?php echo htmlspecialchars($ord['notes']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo formatRM((float)$ord['total_amount']); ?></strong></td>
                            <td><?php echo getStatusBadge($ord['order_status']); ?></td>
                            <td>
                                <form method="POST" action="orders_manage.php" style="display:flex;gap:6px;align-items:center;margin-bottom:6px;">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?php echo (int)$ord['order_id']; ?>">
                                    <select name="order_status" class="form-control" style="padding:5px 8px;font-size:12px;width:110px;">
                                        <?php foreach ($allowedStatuses as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo ($ord['order_status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </form>
                                <form method="POST" action="orders_manage.php" onsubmit="return confirmDelete('Order #<?php echo (int)$ord['order_id']; ?>')">
                                    <input type="hidden" name="action" value="delete_order">
                                    <input type="hidden" name="order_id" value="<?php echo (int)$ord['order_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="orders_manage.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>" class="<?php echo ($i === $page) ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
