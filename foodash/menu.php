<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$pageTitle = 'Food Menu';

// Search, Category Filter & Pagination parameters
$search     = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$page       = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage    = 6;
$offset     = ($page - 1) * $perPage;

// Load categories for dropdown filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll();

// Build dynamic SQL WHERE clause using arrays
$conditions = ["m.status = 'available'"];
$params = [];

if ($search !== '') {
    $conditions[] = "(m.item_name LIKE ? OR m.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($categoryId > 0) {
    $conditions[] = "m.category_id = ?";
    $params[] = $categoryId;
}

$whereSql = implode(' AND ', $conditions);

// Count total matching records for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items m WHERE $whereSql");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// Fetch paginated menu items
$sql = "
    SELECT m.*, c.category_name
    FROM menu_items m
    JOIN categories c ON m.category_id = c.category_id
    WHERE $whereSql
    ORDER BY m.item_id ASC
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dishes = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Our Menu</h1>
        <p class="subtitle">Showing <?php echo count($dishes); ?> of <?php echo $totalItems; ?> available dishes</p>
    </div>
    <a href="cart.php" class="btn btn-primary">View Cart (<?php echo getCartItemCount(); ?>)</a>
</div>

<!-- Search & Category Filter Form -->
<form method="GET" action="menu.php" class="filter-bar">
    <input
        type="text"
        name="search"
        class="form-control"
        placeholder="Search dishes (e.g., Nasi Lemak, Laksa, Mango)..."
        value="<?php echo htmlspecialchars($search); ?>"
        onkeyup="updateSearchHint(this)"
    >
    <select name="category" class="form-control" onchange="this.form.submit()">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?php echo (int)$cat['category_id']; ?>" <?php echo ($categoryId === (int)$cat['category_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($cat['category_name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search !== '' || $categoryId > 0): ?>
        <a href="menu.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
</form>
<p id="searchHint" style="font-size:13px;color:#64748B;margin:-14px 0 18px 4px;"></p>

<?php if (empty($dishes)): ?>
    <div class="card" style="text-align:center;padding:40px;">
        <h3>No dishes matched your search.</h3>
        <p class="subtitle" style="margin:8px 0 18px;">Try another keyword or clear your category filter.</p>
        <a href="menu.php" class="btn btn-primary">Show All Menu Items</a>
    </div>
<?php else: ?>
    <div class="menu-grid">
        <?php foreach ($dishes as $dish): ?>
            <div class="dish-card">
                <img src="<?php echo htmlspecialchars($dish['image_path']); ?>" alt="<?php echo htmlspecialchars($dish['item_name']); ?>">
                <div class="dish-body">
                    <span class="dish-cat"><?php echo htmlspecialchars($dish['category_name']); ?></span>
                    <h3 class="dish-title"><?php echo htmlspecialchars($dish['item_name']); ?></h3>
                    <p class="dish-desc"><?php echo htmlspecialchars($dish['description']); ?></p>
                    <div class="dish-footer">
                        <span class="dish-price"><?php echo formatRM((float)$dish['price']); ?></span>
                        <form method="POST" action="cart.php" style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="item_id" value="<?php echo (int)$dish['item_id']; ?>">
                            <input type="number" name="quantity" value="1" min="1" max="20" class="form-control" style="width:62px;padding:6px 8px;">
                            <button type="submit" class="btn btn-primary btn-sm">Add</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination Links -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php
            $queryBase = '&search=' . urlencode($search) . '&category=' . $categoryId;
            if ($page > 1): ?>
                <a href="menu.php?page=<?php echo $page - 1 . $queryBase; ?>">&laquo; Prev</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="menu.php?page=<?php echo $i . $queryBase; ?>" class="<?php echo ($i === $page) ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="menu.php?page=<?php echo $page + 1 . $queryBase; ?>">Next &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
