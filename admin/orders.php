<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_admin();

$statuses = ['Menunggu diproses', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $status = (string) ($_POST['status'] ?? '');
    if (!$orderId || !in_array($status, $statuses, true)) {
        $error = 'Status atau pesanan tidak valid.';
    } else {
        $connection = db();
        try {
            $connection->beginTransaction();
            $orderQuery = $connection->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $orderQuery->execute([$orderId]);
            $previousStatus = $orderQuery->fetchColumn();
            if ($previousStatus === false) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }
            if ($previousStatus !== $status) {
                $itemQuery = $connection->prepare('SELECT variant_id, quantity FROM order_items WHERE order_id = ?');
                $itemQuery->execute([$orderId]);
                $items = $itemQuery->fetchAll();
                if ($status === 'Dibatalkan' && $previousStatus !== 'Dibatalkan') {
                    $restore = $connection->prepare('UPDATE product_variants SET stock = stock + ? WHERE id = ?');
                    foreach ($items as $item) {
                        if ($item['variant_id'] !== null) {
                            $restore->execute([(int) $item['quantity'], (int) $item['variant_id']]);
                        }
                    }
                } elseif ($previousStatus === 'Dibatalkan' && $status !== 'Dibatalkan') {
                    $lockVariant = $connection->prepare('SELECT stock FROM product_variants WHERE id = ? FOR UPDATE');
                    $reduce = $connection->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ?');
                    foreach ($items as $item) {
                        if ($item['variant_id'] === null) {
                            continue;
                        }
                        $lockVariant->execute([(int) $item['variant_id']]);
                        $stock = $lockVariant->fetchColumn();
                        if ($stock === false || (int) $stock < (int) $item['quantity']) {
                            throw new RuntimeException('Stok tidak cukup untuk mengaktifkan kembali pesanan ini.');
                        }
                        $reduce->execute([(int) $item['quantity'], (int) $item['variant_id']]);
                    }
                }
                $update = $connection->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $update->execute([$status, $orderId]);
            }
            $connection->commit();
            flash('success', 'Status pesanan simulasi diperbarui.');
            redirect('admin/orders.php');
        } catch (RuntimeException $exception) {
            if ($connection->inTransaction()) $connection->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) $connection->rollBack();
            throw $exception;
        }
    }
}

$filter = trim((string) ($_GET['status'] ?? ''));
$parameters = [];
$sql = 'SELECT * FROM orders';
if (in_array($filter, $statuses, true)) {
    $sql .= ' WHERE status = ?';
    $parameters[] = $filter;
}
$sql .= ' ORDER BY created_at DESC';
$statement = db()->prepare($sql);
$statement->execute($parameters);
$orders = $statement->fetchAll();
$report = db()->query(
    'SELECT COUNT(*) AS order_count, COALESCE(SUM(subtotal), 0) AS order_value,
            COALESCE(SUM(CASE WHEN status = "Selesai" THEN 1 ELSE 0 END), 0) AS completed_count
     FROM orders'
)->fetch();

render_header('Orders & reports');
?>
<section class="admin-page section">
    <div class="admin-heading"><div><p class="eyebrow">HELMET.ID / CONTROL ROOM</p><h1>Orders &<br><em>reports.</em></h1></div><span class="admin-badge">ADMIN ACCESS</span></div>
    <?php render_admin_nav('orders'); ?>
    <div class="report-stat-row">
        <article class="stat-card"><span>SIMULATED ORDERS</span><strong><?= (int) $report['order_count'] ?></strong></article>
        <article class="stat-card"><span>SIMULATED ORDER VALUE</span><strong><?= money($report['order_value']) ?></strong></article>
        <article class="stat-card"><span>MARKED COMPLETE</span><strong><?= (int) $report['completed_count'] ?></strong></article>
    </div>
    <p class="simulation-note report-note">Angka di halaman ini berasal dari pesanan demonstrasi; bukan penjualan atau pendapatan nyata.</p>
    <?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <div class="admin-table-heading"><div><p class="eyebrow">ORDER ACTIVITY</p><h2>All orders</h2></div>
        <form method="get" class="filter-inline"><label class="sr-only" for="status-filter">Filter status</label><select class="form-select" id="status-filter" name="status"><option value="">All statuses</option><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= $filter === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select><button class="button button-dark button-small" type="submit">Filter</button></form>
    </div>
    <?php if ($orders): ?>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Value</th><th>Update status</th></tr></thead><tbody>
        <?php foreach ($orders as $order): ?>
            <tr><td><strong><?= e($order['order_code']) ?></strong><small><?= e($order['customer_email']) ?></small></td><td><?= e($order['customer_name']) ?></td><td><?= date('d M Y', strtotime($order['created_at'])) ?></td><td><?= money($order['subtotal']) ?></td>
                <td><form method="post" class="status-form"><?= csrf_input() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><select class="form-select" name="status"><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select><button class="text-button" type="submit">Save</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php else: ?><div class="empty-state admin-empty"><h3>No orders found</h3><p>Pesanan simulasi akan tercatat di sini.</p></div><?php endif; ?>
</section>
<?php render_footer(); ?>
