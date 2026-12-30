<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$isAdminPage = true;
requireAdmin();
$pageTitle = 'Edit Menu Item';

$itemId = (int)($_GET['id'] ?? $_POST['item_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM menu_items WHERE item_id = ?");
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    setFlashMessage('error', 'Menu item not found.');
    header('Location: menu_manage.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemName   = trim($_POST['item_name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $price      = (float)($_POST['price'] ?? 0);
    $desc       = trim($_POST['description'] ?? '');
    $status     = ($_POST['status'] ?? 'available') === 'out_of_stock' ? 'out_of_stock' : 'available';
    $imagePath  = $item['image_path'];

    if (strlen($itemName) < 2) $errors[] = 'Dish name is required.';
    if ($price <= 0) $errors[] = 'Price must be greater than RM 0.00.';
    if (strlen($desc) < 8) $errors[] = 'Description is required.';

    if (!empty($_FILES['dish_image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['dish_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowed, true)) {
            $errors[] = 'Invalid image format.';
        } else {
            $newFileName = 'dish_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['dish_image']['tmp_name'], '../uploads/' . $newFileName)) {
                $imagePath = 'uploads/' . $newFileName;
            }
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE menu_items
            SET category_id = ?, item_name = ?, description = ?, price = ?, image_path = ?, status = ?
            WHERE item_id = ?
        ");
        $upd->execute([$categoryId, $itemName, $desc, $price, $imagePath, $status, $itemId]);
        setFlashMessage('success', 'Menu item updated successfully.');
        header('Location: menu_manage.php');
        exit;
    }
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Edit Dish: <?php echo htmlspecialchars($item['item_name']); ?></h1>
        <p class="subtitle">Update pricing, description, availability, or photo</p>
    </div>
    <a href="menu_manage.php" class="btn btn-outline">&larr; Back to Menu List</a>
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

<div class="card">
    <form method="POST" action="menu_edit.php" enctype="multipart/form-data" onsubmit="return validateMenuForm()">
        <input type="hidden" name="item_id" value="<?php echo (int)$item['item_id']; ?>">

        <div class="form-row">
            <div class="form-group">
                <label for="item_name">Dish Name *</label>
                <input type="text" id="item_name" name="item_name" class="form-control" required value="<?php echo htmlspecialchars($item['item_name']); ?>">
            </div>
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int)$cat['category_id']; ?>" <?php echo ((int)$item['category_id'] === (int)$cat['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price">Price (RM) *</label>
                <input type="number" step="0.10" min="0.50" id="price" name="price" class="form-control" required value="<?php echo htmlspecialchars($item['price']); ?>">
            </div>
            <div class="form-group">
                <label for="status">Availability *</label>
                <select id="status" name="status" class="form-control">
                    <option value="available" <?php echo ($item['status'] === 'available') ? 'selected' : ''; ?>>Available</option>
                    <option value="out_of_stock" <?php echo ($item['status'] === 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="3" class="form-control" required><?php echo htmlspecialchars($item['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label>Current Image</label>
            <div style="margin-bottom:8px;">
                <img src="../<?php echo htmlspecialchars($item['image_path']); ?>" alt="" style="height:80px;border-radius:8px;border:1px solid #E2E8F0;">
            </div>
            <label for="dish_image">Replace Image (Optional)</label>
            <input type="file" id="dish_image" name="dish_image" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg">
        </div>

        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
