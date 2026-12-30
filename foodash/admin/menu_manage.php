<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$isAdminPage = true;
requireAdmin();
$pageTitle = 'Manage Menu Items';
$errors = [];

$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll();

// Handle CREATE or DELETE menu item
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $itemName   = trim($_POST['item_name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $price      = (float)($_POST['price'] ?? 0);
        $desc       = trim($_POST['description'] ?? '');
        $status     = ($_POST['status'] ?? 'available') === 'out_of_stock' ? 'out_of_stock' : 'available';
        $imagePath  = 'images/dishes/logo.png';

        if (strlen($itemName) < 2) $errors[] = 'Dish name is required.';
        if ($categoryId <= 0) $errors[] = 'Please select a category.';
        if ($price <= 0) $errors[] = 'Price must be greater than RM 0.00.';
        if (strlen($desc) < 8) $errors[] = 'Please provide a dish description.';

        // Optional image upload handling
        if (!empty($_FILES['dish_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['dish_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
            if (!in_array($ext, $allowed, true)) {
                $errors[] = 'Only JPG, PNG, WEBP, or SVG images are allowed.';
            } elseif ($_FILES['dish_image']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Image file size must be under 2MB.';
            } else {
                $newFileName = 'dish_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $dest = '../uploads/' . $newFileName;
                if (move_uploaded_file($_FILES['dish_image']['tmp_name'], $dest)) {
                    $imagePath = 'uploads/' . $newFileName;
                }
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO menu_items (category_id, item_name, description, price, image_path, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$categoryId, $itemName, $desc, $price, $imagePath, $status]);
            setFlashMessage('success', 'New dish "' . $itemName . '" added to the menu.');
            header('Location: menu_manage.php');
            exit;
        }
    }

    if ($action === 'delete') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM menu_items WHERE item_id = ?");
            $stmt->execute([$itemId]);
            setFlashMessage('success', 'Menu item deleted successfully.');
        } catch (PDOException $e) {
            setFlashMessage('error', 'Cannot delete a dish linked to existing order records. Set its status to Out of Stock instead.');
        }
        header('Location: menu_manage.php');
        exit;
    }
}

// Search & Pagination for Admin Menu List
$search  = trim($_GET['search'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;
$offset  = ($page - 1) * $perPage;

$where = '1=1';
$params = [];
if ($search !== '') {
    $where = '(m.item_name LIKE ? OR c.category_name LIKE ?)';
    $params = ["%$search%", "%$search%"];
}

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items m JOIN categories c ON m.category_id = c.category_id WHERE $where");
$cntStmt->execute($params);
$totalItems = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / $perPage));

$listStmt = $pdo->prepare("
    SELECT m.*, c.category_name
    FROM menu_items m
    JOIN categories c ON m.category_id = c.category_id
    WHERE $where
    ORDER BY m.item_id DESC
    LIMIT $perPage OFFSET $offset
");
$listStmt->execute($params);
$items = $listStmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Menu Management (CRUD)</h1>
        <p class="subtitle">Create, search, update, or remove dishes offered by FooDash©</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline">&larr; Back to Dashboard</a>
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

<!-- CREATE Form -->
<div class="card">
    <h2 style="margin-bottom:14px;">+ Add New Menu Item</h2>
    <form method="POST" action="menu_manage.php" enctype="multipart/form-data" onsubmit="return validateMenuForm()">
        <input type="hidden" name="action" value="create">
        <div class="form-row">
            <div class="form-group">
                <label for="item_name">Dish Name *</label>
                <input type="text" id="item_name" name="item_name" class="form-control" required placeholder="e.g., Char Kuey Teow Udang">
            </div>
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int)$cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price">Price (RM) *</label>
                <input type="number" step="0.10" min="0.50" id="price" name="price" class="form-control" required placeholder="10.50">
            </div>
            <div class="form-group">
                <label for="status">Availability Status *</label>
                <select id="status" name="status" class="form-control">
                    <option value="available">Available</option>
                    <option value="out_of_stock">Out of Stock</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="2" class="form-control" required placeholder="Describe ingredients and serving style..."></textarea>
        </div>

        <div class="form-group">
            <label for="dish_image">Dish Image (Optional — JPG/PNG/WEBP/SVG, max 2MB)</label>
            <input type="file" id="dish_image" name="dish_image" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg">
        </div>

        <button type="submit" class="btn btn-primary">Add Menu Item</button>
    </form>
</div>

<!-- Search Bar -->
<form method="GET" action="menu_manage.php" class="filter-bar">
    <input type="text" name="search" class="form-control" placeholder="Search menu by dish name or category..." value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search !== ''): ?>
        <a href="menu_manage.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
</form>

<!-- READ / UPDATE / DELETE Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Dish Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><img src="../<?php echo htmlspecialchars($item['image_path']); ?>" alt="" class="thumb-sm"></td>
                        <td>
                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong><br>
                            <small style="color:#64748B;"><?php echo htmlspecialchars(substr($item['description'], 0, 65)); ?>...</small>
                        </td>
                        <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                        <td><strong><?php echo formatRM((float)$item['price']); ?></strong></td>
                        <td><?php echo getStatusBadge($item['status']); ?></td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <a href="menu_edit.php?id=<?php echo (int)$item['item_id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <form method="POST" action="menu_manage.php" onsubmit="return confirmDelete('<?php echo htmlspecialchars($item['item_name'], ENT_QUOTES); ?>')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="item_id" value="<?php echo (int)$item['item_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="menu_manage.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="<?php echo ($i === $page) ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
