<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = db()->prepare(
    'SELECT p.*, COALESCE(SUM(v.stock), 0) AS total_stock
     FROM products p LEFT JOIN product_variants v ON v.product_id = p.id
     WHERE p.id = ? AND p.is_active = 1 GROUP BY p.id'
);
$statement->execute([$productId ?: 0]);
$product = $statement->fetch();
if (!$product) {
    http_response_code(404);
    render_header('Product not found', 'products');
    echo '<section class="section empty-state"><h1>Produk tidak ditemukan</h1><a class="text-link" href="' . e(url('products.php')) . '">Kembali ke katalog ↗</a></section>';
    render_footer();
    exit;
}

$variantQuery = db()->prepare('SELECT * FROM product_variants WHERE product_id = ? ORDER BY size, color');
$variantQuery->execute([$product['id']]);
$variants = $variantQuery->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $variantId = filter_input(INPUT_POST, 'variant_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $selected = null;
    foreach ($variants as $variant) {
        if ((int) $variant['id'] === (int) $variantId) {
            $selected = $variant;
            break;
        }
    }

    if (!$selected || !$quantity || $quantity < 1) {
        $errors[] = 'Pilih varian dan jumlah yang valid.';
    } elseif ((int) $selected['stock'] < $quantity) {
        $errors[] = 'Stok varian tersebut tidak mencukupi.';
    } else {
        $_SESSION['cart'] ??= [];
        $current = (int) ($_SESSION['cart'][$variantId] ?? 0);
        $_SESSION['cart'][$variantId] = min($current + $quantity, (int) $selected['stock']);
        flash('success', 'Produk ditambahkan ke keranjang.');
        redirect('cart.php');
    }
}

render_header($product['name'], 'products');
?>
<section class="product-detail section">
    <div class="breadcrumb"><a href="<?= e(url('products.php')) ?>">Our Product</a><span>/</span><span><?= e($product['name']) ?></span></div>
    <div class="product-detail-grid">
        <div class="detail-visual-wrap">
            <?= product_visual((string) $product['visual']) ?>
            <span class="detail-index">HELMET.ID / <?= e($product['sku']) ?></span>
        </div>
        <div class="detail-copy">
            <p class="eyebrow"><?= e(strtoupper($product['category'])) ?> / HELMET.ID</p>
            <h1><?= e($product['name']) ?></h1>
            <p class="detail-short"><?= e($product['short_description']) ?></p>
            <p class="detail-price"><?= money($product['price']) ?></p>
            <div class="detail-rule"></div>
            <p class="detail-description"><?= nl2br(e($product['description'])) ?></p>
            <p class="stock-note"><?= (int) $product['total_stock'] > 0 ? 'Tersedia untuk dipilih' : 'Stok sedang habis' ?> <span>·</span> <?= (int) $product['total_stock'] ?> unit</p>
            <?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
            <?php if ($variants && (int) $product['total_stock'] > 0): ?>
                <form method="post" class="detail-form">
                    <?= csrf_input() ?>
                    <label class="field-label" for="variant">Pilih ukuran / warna</label>
                    <select class="form-select" id="variant" name="variant_id" required>
                        <option value="">Pilih varian</option>
                        <?php foreach ($variants as $variant): ?>
                            <option value="<?= (int) $variant['id'] ?>" <?= (int) $variant['stock'] < 1 ? 'disabled' : '' ?>>
                                <?= e($variant['size'] . ' / ' . $variant['color']) ?> — <?= (int) $variant['stock'] > 0 ? (int) $variant['stock'] . ' tersedia' : 'Habis' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="quantity-row">
                        <label class="field-label" for="quantity">Jumlah</label>
                        <input class="form-input quantity-input" id="quantity" name="quantity" type="number" value="1" min="1" max="10" required>
                    </div>
                    <button class="button button-dark button-wide" type="submit">Add to bag <span>↗</span></button>
                </form>
            <?php else: ?>
                <button class="button button-dark button-wide" disabled>Currently unavailable</button>
            <?php endif; ?>
            <div class="detail-footnote"><span>01</span><p>Informasi produk demo. Periksa spesifikasi resmi sebelum dipublikasikan.</p></div>
        </div>
    </div>
</section>
<?php render_footer(); ?>
