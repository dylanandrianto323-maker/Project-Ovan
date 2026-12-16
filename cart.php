<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'remove') {
        $variantId = filter_input(INPUT_POST, 'variant_id', FILTER_VALIDATE_INT);
        if ($variantId) {
            unset($_SESSION['cart'][$variantId]);
        }
        flash('success', 'Produk dihapus dari keranjang.');
    } elseif ($action === 'update') {
        $variantId = filter_input(INPUT_POST, 'variant_id', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
        if ($variantId && $quantity && $quantity > 0) {
            $statement = db()->prepare('SELECT stock FROM product_variants WHERE id = ?');
            $statement->execute([$variantId]);
            $stock = $statement->fetchColumn();
            if ($stock !== false && (int) $stock > 0) {
                $_SESSION['cart'][$variantId] = min($quantity, (int) $stock);
                flash('success', 'Jumlah produk diperbarui.');
            } else {
                unset($_SESSION['cart'][$variantId]);
                flash('error', 'Varian tidak lagi tersedia dan dihapus dari keranjang.');
            }
        } else {
            flash('error', 'Jumlah produk tidak valid.');
        }
    } elseif ($action === 'clear') {
        unset($_SESSION['cart']);
        flash('success', 'Keranjang dikosongkan.');
    }
    redirect('cart.php');
}

$items = cart_products();
$subtotal = cart_subtotal($items);
render_header('Your Bag');
?>
<section class="section cart-page">
    <div class="page-title-row"><div><p class="eyebrow">YOUR SELECTION</p><h1>Your <em>bag.</em></h1></div><span class="page-index"><?= cart_items_count() ?> ITEMS</span></div>
    <?php if (!$items): ?>
        <div class="empty-state cart-empty"><span class="empty-symbol">▱</span><h2>Your bag is waiting.</h2><p>Produk pilihan Anda akan muncul di sini.</p><a class="button button-dark" href="<?= e(url('products.php')) ?>">Explore products <span>↗</span></a></div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-list">
                <?php foreach ($items as $item): ?>
                    <article class="cart-item">
                        <a class="cart-item-visual" href="<?= e(url('product.php?id=' . (int) $item['id'])) ?>"><?= product_visual((string) $item['visual']) ?></a>
                        <div class="cart-item-info">
                            <p class="eyebrow"><?= e($item['category']) ?> / <?= e($item['size']) ?> · <?= e($item['color']) ?></p>
                            <h2><?= e($item['name']) ?></h2>
                            <p><?= money($item['price']) ?></p>
                            <div class="cart-item-actions">
                                <form method="post" class="inline-form">
                                    <?= csrf_input() ?><input type="hidden" name="action" value="update">
                                    <input type="hidden" name="variant_id" value="<?= (int) $item['variant_id'] ?>">
                                    <label class="sr-only" for="qty-<?= (int) $item['variant_id'] ?>">Jumlah</label>
                                    <input id="qty-<?= (int) $item['variant_id'] ?>" class="quantity-input" name="quantity" type="number" min="1" max="<?= (int) $item['stock'] ?>" value="<?= (int) $item['quantity'] ?>">
                                    <button class="text-button" type="submit">Update</button>
                                </form>
                                <form method="post" class="inline-form">
                                    <?= csrf_input() ?><input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="variant_id" value="<?= (int) $item['variant_id'] ?>">
                                    <button class="text-button text-muted" type="submit">Remove</button>
                                </form>
                            </div>
                        </div>
                        <strong class="cart-line-total"><?= money((float) $item['price'] * (int) $item['quantity']) ?></strong>
                    </article>
                <?php endforeach; ?>
                <form method="post" class="clear-cart-form"><?= csrf_input() ?><input type="hidden" name="action" value="clear"><button class="text-button text-muted" type="submit">Clear bag</button></form>
            </div>
            <aside class="summary-card">
                <p class="eyebrow">ORDER SUMMARY</p><h2>Summary</h2>
                <div class="summary-line"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
                <div class="summary-line"><span>Shipping</span><span>Calculated later</span></div>
                <p class="summary-note">Checkout ini adalah simulasi untuk keperluan proyek. Tidak ada pembayaran sungguhan.</p>
                <a class="button button-dark button-wide" href="<?= e(url('checkout.php')) ?>">Continue to checkout <span>↗</span></a>
                <a class="summary-back" href="<?= e(url('products.php')) ?>">Continue exploring</a>
            </aside>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
