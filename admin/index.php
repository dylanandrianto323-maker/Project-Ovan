<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_admin();

$stats = [
    'products' => (int) db()->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
    'stock' => (int) db()->query('SELECT COALESCE(SUM(stock), 0) FROM product_variants')->fetchColumn(),
    'orders' => (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'value' => (float) db()->query('SELECT COALESCE(SUM(subtotal), 0) FROM orders')->fetchColumn(),
];
$recentOrders = db()->query('SELECT order_code, customer_name, subtotal, status, created_at FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll();

render_header('Admin dashboard');
?>
<section class="admin-page section">
    <div class="admin-heading"><div><p class="eyebrow">HELMET.ID / CONTROL ROOM</p><h1>Good day,<br><em><?= e(current_user()['name']) ?>.</em></h1></div><span class="admin-badge">ADMIN ACCESS</span></div>
    <?php render_admin_nav('dashboard'); ?>
    <div class="admin-welcome"><div><span class="eyebrow">OVERVIEW / <?= date('d M Y') ?></span><h2>Your store at a glance.</h2></div><a class="button button-dark button-small" href="<?= e(url('admin/products.php')) ?>">Manage products <span>↗</span></a></div>
    <div class="stat-grid">
        <article class="stat-card"><span>ACTIVE PRODUCTS</span><strong><?= $stats['products'] ?></strong><small>Product records in catalog</small></article>
        <article class="stat-card"><span>AVAILABLE STOCK</span><strong><?= $stats['stock'] ?></strong><small>Across all product variants</small></article>
        <article class="stat-card"><span>SIMULATED ORDERS</span><strong><?= $stats['orders'] ?></strong><small>Orders created in this demo</small></article>
        <article class="stat-card"><span>ORDER VALUE</span><strong><?= money($stats['value']) ?></strong><small>Simulation only · not actual revenue</small></article>
    </div>
    <div class="admin-table-heading"><div><p class="eyebrow">LATEST ACTIVITY</p><h2>Recent orders</h2></div><a class="text-link" href="<?= e(url('admin/orders.php')) ?>">View report ↗</a></div>
    <?php if ($recentOrders): ?>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th>Total</th></tr></thead><tbody>
        <?php foreach ($recentOrders as $order): ?><tr><td><?= e($order['order_code']) ?></td><td><?= e($order['customer_name']) ?></td><td><?= date('d M Y', strtotime($order['created_at'])) ?></td><td><span class="order-status"><?= e($order['status']) ?></span></td><td><?= money($order['subtotal']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php else: ?>
        <div class="empty-state admin-empty"><h3>No orders yet</h3><p>Pesanan simulasi pelanggan akan muncul di sini.</p></div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
