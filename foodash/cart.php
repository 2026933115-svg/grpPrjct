<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$pageTitle = 'Shopping Cart';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$errors = [];

// Handle Cart POST actions (Add, Update, Remove, Clear, Checkout)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty    = max(1, min(20, (int)($_POST['quantity'] ?? 1)));

        $stmt = $pdo->prepare("SELECT item_id, item_name, price, image_path FROM menu_items WHERE item_id = ? AND status = 'available'");
        $stmt->execute([$itemId]);
        $dish = $stmt->fetch();

        if ($dish) {
            if (isset($_SESSION['cart'][$itemId])) {
                $_SESSION['cart'][$itemId]['quantity'] += $qty;
            } else {
                $_SESSION['cart'][$itemId] = [
                    'item_id'    => (int)$dish['item_id'],
                    'item_name'  => $dish['item_name'],
                    'price'      => (float)$dish['price'],
                    'image_path' => $dish['image_path'],
                    'quantity'   => $qty,
                ];
            }
            setFlashMessage('success', $dish['item_name'] . ' added to your cart.');
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'update') {
        $quantities = $_POST['quantities'] ?? [];
        foreach ($quantities as $id => $qty) {
            $id  = (int)$id;
            $qty = (int)$qty;
            if (isset($_SESSION['cart'][$id])) {
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$id]);
                } else {
                    $_SESSION['cart'][$id]['quantity'] = min(20, $qty);
                }
            }
        }
        setFlashMessage('success', 'Cart quantities updated.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        unset($_SESSION['cart'][$itemId]);
        setFlashMessage('success', 'Item removed from cart.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        setFlashMessage('success', 'Shopping cart cleared.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'checkout') {
        if (!isLoggedIn()) {
            setFlashMessage('error', 'Please sign in to place your order.');
            header('Location: login.php');
            exit;
        }
        if (empty($_SESSION['cart'])) {
            $errors[] = 'Your cart is empty.';
        }

        $deliveryAddress = trim($_POST['delivery_address'] ?? '');
        $notes           = trim($_POST['notes'] ?? '');

        if (strlen($deliveryAddress) < 10) {
            $errors[] = 'Please provide a complete delivery address (at least 10 characters).';
        }

        if (empty($errors)) {
            $totalAmount = calculateCartTotal($_SESSION['cart']);

            try {
                $pdo->beginTransaction();

                // CREATE order record
                $orderStmt = $pdo->prepare("
                    INSERT INTO orders (user_id, total_amount, order_status, delivery_address, notes)
                    VALUES (?, ?, 'Pending', ?, ?)
                ");
                $orderStmt->execute([$_SESSION['user_id'], $totalAmount, $deliveryAddress, $notes]);
                $orderId = (int)$pdo->lastInsertId();

                // CREATE order_items records
                $itemStmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, item_id, quantity, unit_price, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                foreach ($_SESSION['cart'] as $item) {
                    $sub = $item['price'] * $item['quantity'];
                    $itemStmt->execute([$orderId, $item['item_id'], $item['quantity'], $item['price'], $sub]);
                }

                $pdo->commit();
                $_SESSION['cart'] = [];
                setFlashMessage('success', "Order #$orderId placed successfully! Thank you for ordering with FooDash©.");
                header('Location: orders.php');
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Failed to submit order. Please try again.';
            }
        }
    }
}

// Pre-fill customer's saved delivery address if logged in
$savedAddress = '';
if (isLoggedIn()) {
    $uStmt = $pdo->prepare("SELECT address FROM users WHERE user_id = ?");
    $uStmt->execute([$_SESSION['user_id']]);
    $savedAddress = (string)$uStmt->fetchColumn();
}

$grandTotal = calculateCartTotal($_SESSION['cart']);

require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Shopping Cart</h1>
        <p class="subtitle">Review your selected dishes and proceed to checkout</p>
    </div>
    <a href="menu.php" class="btn btn-outline">&larr; Continue Browsing Menu</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="error-box">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?php echo htmlspecialchars($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (empty($_SESSION['cart'])): ?>
    <div class="card" style="text-align:center;padding:48px;">
        <h3>Your cart is currently empty.</h3>
        <p class="subtitle" style="margin:8px 0 20px;">Add delicious Malaysian meals from our menu to get started.</p>
        <a href="menu.php" class="btn btn-primary">Browse Menu</a>
    </div>
<?php else: ?>
    <div class="card">
        <form method="POST" action="cart.php">
            <input type="hidden" name="action" value="update">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Dish</th>
                            <th>Unit Price</th>
                            <th style="width:130px;">Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['cart'] as $id => $item): ?>
                            <?php $sub = $item['price'] * $item['quantity']; ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="" class="thumb-sm">
                                        <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                    </div>
                                </td>
                                <td><?php echo formatRM((float)$item['price']); ?></td>
                                <td>
                                    <input
                                        type="number"
                                        name="quantities[<?php echo (int)$id; ?>]"
                                        value="<?php echo (int)$item['quantity']; ?>"
                                        min="1"
                                        max="20"
                                        class="form-control cart-qty-input"
                                        data-price="<?php echo (float)$item['price']; ?>"
                                        data-row="<?php echo (int)$id; ?>"
                                        onchange="updateCartPreview()"
                                        onkeyup="updateCartPreview()"
                                    >
                                </td>
                                <td id="sub_<?php echo (int)$id; ?>"><strong><?php echo formatRM($sub); ?></strong></td>
                                <td>
                                    <button type="submit" form="removeForm_<?php echo (int)$id; ?>" class="btn btn-danger btn-sm">Remove</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align:right;font-weight:700;font-size:16px;">Grand Total:</td>
                            <td colspan="2" style="font-size:20px;font-weight:800;color:#C2410C;" id="cartGrandTotal">
                                <?php echo formatRM($grandTotal); ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-top:18px;">
                <button type="submit" form="clearCartForm" class="btn btn-outline" onclick="return confirm('Clear all items from your cart?');">Clear Cart</button>
                <button type="submit" class="btn btn-secondary">Save Quantity Changes</button>
            </div>
        </form>

        <!-- Separate lightweight forms for Remove/Clear actions -->
        <?php foreach ($_SESSION['cart'] as $id => $item): ?>
            <form id="removeForm_<?php echo (int)$id; ?>" method="POST" action="cart.php" style="display:none;">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="item_id" value="<?php echo (int)$id; ?>">
            </form>
        <?php endforeach; ?>
        <form id="clearCartForm" method="POST" action="cart.php" style="display:none;">
            <input type="hidden" name="action" value="clear">
        </form>
    </div>

    <!-- Checkout Form -->
    <div class="card">
        <h2 style="margin-bottom:14px;">Delivery & Checkout Details</h2>
        <?php if (!isLoggedIn()): ?>
            <p class="subtitle" style="margin-bottom:14px;">You need an account to complete checkout and track your order.</p>
            <a href="login.php" class="btn btn-primary">Sign In to Checkout</a>
            <a href="register.php" class="btn btn-outline" style="margin-left:8px;">Register New Account</a>
        <?php else: ?>
            <form method="POST" action="cart.php" onsubmit="return validateCheckoutForm()">
                <input type="hidden" name="action" value="checkout">
                <div class="form-group">
                    <label for="delivery_address">Delivery Address *</label>
                    <textarea id="delivery_address" name="delivery_address" rows="3" class="form-control" required><?php echo htmlspecialchars($_POST['delivery_address'] ?? $savedAddress); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="notes">Special Cooking / Delivery Notes (Optional)</label>
                    <input type="text" id="notes" name="notes" class="form-control" placeholder="e.g., Less spicy, extra sambal, call at gate" value="<?php echo htmlspecialchars($_POST['notes'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-primary">Place Order (<?php echo formatRM($grandTotal); ?>)</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
