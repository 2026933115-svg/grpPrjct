<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$isAdminPage = true;
requireAdmin();
$pageTitle = 'Admin Dashboard';

// KPI Summary Metrics
$todayOrders    = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(order_date) = CURDATE()")->fetchColumn();
$pendingOrders  = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Pending'")->fetchColumn();
$totalRevenue   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status != 'Cancelled'")->fetchColumn();
$activeDishes   = (int)$pdo->query("SELECT COUNT(*) FROM menu_items WHERE status = 'available'")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

// Chart 1: Daily Revenue (Last 7 Days)
$dailyRows = $pdo->query("
    SELECT DATE(order_date) AS day_date,
           COALESCE(SUM(total_amount), 0) AS revenue,
           COUNT(*) AS order_count
    FROM orders
    WHERE order_status != 'Cancelled'
      AND order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(order_date)
    ORDER BY day_date ASC
")->fetchAll();

$dailyLabels  = [];
$dailyRevenue = [];
foreach ($dailyRows as $r) {
    $dailyLabels[]  = date('d M', strtotime($r['day_date']));
    $dailyRevenue[] = (float)$r['revenue'];
}

// Chart 2: Sales Breakdown by Category
$catRows = $pdo->query("
    SELECT c.category_name, COALESCE(SUM(oi.subtotal), 0) AS total_sales
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN menu_items m ON oi.item_id = m.item_id
    JOIN categories c ON m.category_id = c.category_id
    WHERE o.order_status != 'Cancelled'
    GROUP BY c.category_id, c.category_name
    ORDER BY total_sales DESC
")->fetchAll();

$catLabels = [];
$catSales  = [];
foreach ($catRows as $r) {
    $catLabels[] = $r['category_name'];
    $catSales[]  = (float)$r['total_sales'];
}

// Chart 3: Order Status Distribution
$statusRows = $pdo->query("
    SELECT order_status, COUNT(*) AS cnt
    FROM orders
    GROUP BY order_status
")->fetchAll();

$statusLabels = [];
$statusCounts = [];
foreach ($statusRows as $r) {
    $statusLabels[] = $r['order_status'];
    $statusCounts[] = (int)$r['cnt'];
}

// Recent 5 Orders
$recentOrders = $pdo->query("
    SELECT o.*, u.full_name
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.order_date DESC
    LIMIT 5
")->fetchAll();

// Internal CSS for Dashboard Cards & Chart Grid + Chart.js CDN
$extraHead = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 18px;
        margin-bottom: 26px;
    }
    .kpi-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-left: 5px solid #C2410C;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
    }
    .kpi-label {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #64748B;
        font-weight: 700;
    }
    .kpi-value {
        font-size: 26px;
        font-weight: 800;
        color: #0F172A;
        margin-top: 6px;
    }
    .chart-grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 22px;
        margin-bottom: 24px;
    }
    .chart-box {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
    }
    .chart-box h3 {
        margin-bottom: 14px;
        font-size: 16px;
        color: #1E293B;
    }
    @media (max-width: 900px) {
        .chart-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
HTML;

require_once '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Admin Analytics Dashboard</h1>
        <p class="subtitle">Real-time business overview for FooDash© Kitchen Sdn. Bhd.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="menu_manage.php" class="btn btn-primary">+ Manage Menu</a>
        <a href="orders_manage.php" class="btn btn-secondary">Manage Orders</a>
    </div>
</div>

<!-- KPI Summary Cards -->
<section class="kpi-grid">
    <div class="kpi-card" style="border-left-color:#16A34A;">
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-value"><?php echo formatRM($totalRevenue); ?></div>
    </div>
    <div class="kpi-card" style="border-left-color:#2563EB;">
        <div class="kpi-label">Orders Today</div>
        <div class="kpi-value"><?php echo $todayOrders; ?></div>
    </div>
    <div class="kpi-card" style="border-left-color:#F59E0B;">
        <div class="kpi-label">Pending Orders</div>
        <div class="kpi-value"><?php echo $pendingOrders; ?></div>
    </div>
    <div class="kpi-card" style="border-left-color:#C2410C;">
        <div class="kpi-label">Active Menu Items</div>
        <div class="kpi-value"><?php echo $activeDishes; ?></div>
    </div>
    <div class="kpi-card" style="border-left-color:#7C3AED;">
        <div class="kpi-label">Registered Customers</div>
        <div class="kpi-value"><?php echo $totalCustomers; ?></div>
    </div>
</section>

<!-- Interactive Charts (Chart.js) -->
<section class="chart-grid">
    <div class="chart-box">
        <h3>Daily Revenue (Last 7 Days — RM)</h3>
        <canvas id="revenueChart" height="140"></canvas>
    </div>
    <div class="chart-box">
        <h3>Sales Breakdown by Category (RM)</h3>
        <canvas id="categoryChart" height="190"></canvas>
    </div>
</section>

<section class="chart-grid">
    <div class="chart-box">
        <h3>Recent Customer Orders</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $ord): ?>
                        <tr>
                            <td><strong>#<?php echo (int)$ord['order_id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($ord['full_name']); ?></td>
                            <td><?php echo date('d M, h:i A', strtotime($ord['order_date'])); ?></td>
                            <td><?php echo formatRM((float)$ord['total_amount']); ?></td>
                            <td><?php echo getStatusBadge($ord['order_status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="chart-box">
        <h3>Orders by Status</h3>
        <canvas id="statusChart" height="200"></canvas>
    </div>
</section>

<script>
const dailyLabels  = <?php echo json_encode($dailyLabels); ?>;
const dailyRevenue = <?php echo json_encode($dailyRevenue); ?>;
const catLabels    = <?php echo json_encode($catLabels); ?>;
const catSales     = <?php echo json_encode($catSales); ?>;
const statusLabels = <?php echo json_encode($statusLabels); ?>;
const statusCounts = <?php echo json_encode($statusCounts); ?>;

new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: dailyLabels,
        datasets: [{
            label: 'Revenue (RM)',
            data: dailyRevenue,
            backgroundColor: '#EA580C',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
        labels: catLabels,
        datasets: [{
            data: catSales,
            backgroundColor: ['#C2410C', '#F59E0B', '#2563EB', '#16A34A']
        }]
    },
    options: { responsive: true }
});

new Chart(document.getElementById('statusChart'), {
    type: 'pie',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusCounts,
            backgroundColor: ['#F59E0B', '#2563EB', '#16A34A', '#DC2626']
        }]
    },
    options: { responsive: true }
});
</script>

<?php require_once '../includes/footer.php'; ?>
