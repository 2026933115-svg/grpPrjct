<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$pageTitle = 'Home';

// Fetch 4 featured available dishes
$stmt = $pdo->query("
    SELECT m.*, c.category_name
    FROM menu_items m
    JOIN categories c ON m.category_id = c.category_id
    WHERE m.status = 'available'
    ORDER BY m.item_id ASC
    LIMIT 4
");
$featuredDishes = $stmt->fetchAll();

// Quick public stats
$totalMenu = (int)$pdo->query("SELECT COUNT(*) FROM menu_items WHERE status = 'available'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

// Internal CSS block (demonstrates Internal CSS rubric criterion)
$extraHead = <<<HTML
<style>
    .hero-banner {
        background: linear-gradient(135deg, #7C2D12 0%, #EA580C 65%, #F59E0B 100%);
        color: #FFFFFF;
        border-radius: 16px;
        padding: 44px 36px;
        margin-bottom: 32px;
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 28px;
        align-items: center;
        box-shadow: 0 10px 25px rgba(124, 45, 18, 0.22);
    }
    .hero-banner h1 {
        font-size: 36px;
        line-height: 1.2;
        margin-bottom: 14px;
    }
    .hero-banner p {
        font-size: 16px;
        color: #FFEDD5;
        margin-bottom: 22px;
    }
    .hero-stats {
        background: rgba(255,255,255,0.14);
        border: 1px solid rgba(255,255,255,0.28);
        border-radius: 12px;
        padding: 20px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        text-align: center;
    }
    .hero-stat-num {
        font-size: 28px;
        font-weight: 800;
        display: block;
    }
    .hero-stat-lbl {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #FEF3C7;
    }
    @media (max-width: 768px) {
        .hero-banner {
            grid-template-columns: 1fr;
            padding: 28px 22px;
        }
        .hero-banner h1 {
            font-size: 28px;
        }
    }
</style>
HTML;

require_once 'includes/header.php';
?>

<section class="hero-banner">
    <div>
        <h1>Authentic Perlis Flavours, Delivered Hot to Your Door</h1>
        <p>Order freshly prepared Nasi Lemak Ayam Berempah, Laksa Kuala Perlis, and Harumanis Mango Float online from FooDash© — no queues, no WhatsApp mix-ups.</p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="menu.php" class="btn" style="background:#FFFFFF;color:#9A3412;">Explore Full Menu</a>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-outline-light">Create Free Account</a>
            <?php elseif (isAdmin()): ?>
                <a href="admin/dashboard.php" class="btn btn-outline-light">Open Admin Dashboard</a>
            <?php else: ?>
                <a href="orders.php" class="btn btn-outline-light">Track My Orders</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-stats">
        <div>
            <span class="hero-stat-num"><?php echo $totalMenu; ?>+</span>
            <span class="hero-stat-lbl">Fresh Dishes</span>
        </div>
        <div>
            <span class="hero-stat-num"><?php echo $totalOrders; ?>+</span>
            <span class="hero-stat-lbl">Orders Served</span>
        </div>
        <div>
            <span class="hero-stat-num">20m</span>
            <span class="hero-stat-lbl">Avg. Prep Time</span>
        </div>
        <div>
            <span class="hero-stat-num">100%</span>
            <span class="hero-stat-lbl">Halal Kitchen</span>
        </div>
    </div>
</section>

<div class="page-header">
    <div>
        <h1>Signature Bestsellers</h1>
        <p class="subtitle">Hand-picked customer favourites from FooDash© </p>
    </div>
    <a href="menu.php" class="btn btn-outline">View All Dishes &rarr;</a>
</div>

<div class="menu-grid">
    <?php foreach ($featuredDishes as $dish): ?>
        <div class="dish-card">
            <img src="<?php echo htmlspecialchars($dish['image_path']); ?>" alt="<?php echo htmlspecialchars($dish['item_name']); ?>">
            <div class="dish-body">
                <span class="dish-cat"><?php echo htmlspecialchars($dish['category_name']); ?></span>
                <h3 class="dish-title"><?php echo htmlspecialchars($dish['item_name']); ?></h3>
                <p class="dish-desc"><?php echo htmlspecialchars($dish['description']); ?></p>
                <div class="dish-footer">
                    <span class="dish-price"><?php echo formatRM((float)$dish['price']); ?></span>
                    <form method="POST" action="cart.php">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="item_id" value="<?php echo (int)$dish['item_id']; ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn btn-primary btn-sm">+ Add to Cart</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
