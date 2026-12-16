<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_login();

$statement = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$statement->execute([(int) current_user()['id']]);
$orders = $statement->fetchAll();
$itemsStatement = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');

render_header('My Purchases');
?>
<section class="section purchases-page">
    <div class="page-title-row"><div><p class="eyebrow">YOUR HELMET.ID ACCOUNT</p><h1>My <em>purchases.</em></h1></div><span class="page-index"><?= count($orders) ?> ORDERS</span></div>
    <p class="page-lead">Lihat ringkasan dan status pesanan simulasi Anda. Tidak ada pembayaran atau pengiriman sungguhan.</p>
    <?php if (!$orders): ?>
        <div class="empty-state"><span class="empty-symbol">↗</span><h2>Your next ride starts here.</h2><p>Pesanan yang sudah dikonfirmasi akan muncul di halaman ini.</p><a class="button button-dark" href="<?= e(url('products.php')) ?>">Explore products <span>↗</span></a></div>
    <?php else: ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $itemsStatement->execute([(int) $order['id']]);
                $orderItems = $itemsStatement->fetchAll();
                ?>
                <details class="order-card">
                    <summary>
                        <div><span class="eyebrow">ORDER / <?= e($order['order_code']) ?></span><strong><?= date('d M Y', strtotime($order['created_at'])) ?></strong></div>
                        <div><span class="order-status"><?= e($order['status']) ?></span><strong><?= money($order['subtotal']) ?></strong></div>
                    </summary>
                    <div class="order-detail">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="order-line"><span><?= e($item['product_name']) ?><small><?= e($item['variant_label']) ?> · <?= (int) $item['quantity'] ?> item</small></span><span><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></span></div>
                        <?php endforeach; ?>
                        <div class="order-address"><span>Alamat simulasi</span><p><?= e($order['address']) ?>, <?= e($order['city']) ?>, <?= e($order['province']) ?> <?= e($order['postal_code']) ?></p></div>
                        <p class="simulation-note">Pesanan ini hanya simulasi untuk proyek dan tidak diproses sebagai transaksi nyata.</p>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
