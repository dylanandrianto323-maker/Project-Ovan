<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'newest');
$sortOptions = [
    'newest' => 'p.created_at DESC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name' => 'p.name ASC',
];
$orderBy = $sortOptions[$sort] ?? $sortOptions['newest'];
$categories = db()->query('SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$conditions = ['p.is_active = 1'];
$parameters = [];
if ($search !== '') {
    $conditions[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.category LIKE ?)';
    $term = '%' . $search . '%';
    array_push($parameters, $term, $term, $term);
}
if ($category !== '' && in_array($category, $categories, true)) {
    $conditions[] = 'p.category = ?';
    $parameters[] = $category;
}
$query = 'SELECT p.*, COALESCE(SUM(v.stock), 0) AS total_stock
          FROM products p LEFT JOIN product_variants v ON v.product_id = p.id
          WHERE ' . implode(' AND ', $conditions) . '
          GROUP BY p.id ORDER BY ' . $orderBy;
$statement = db()->prepare($query);
$statement->execute($parameters);
$products = $statement->fetchAll();

render_header('Our Product', 'products');
?>
<section class="page-hero page-hero-products">
    <p class="eyebrow"><span class="eyebrow-line"></span> HELMET.ID / COLLECTION</p>
    <h1>Designed to<br><em>move you.</em></h1>
    <p>Explore the collection. Find the shape, colour, and fit that feels like yours.</p>
    <span class="page-index">01 — 04</span>
</section>
<section class="catalog-section section">
    <div class="catalog-topline"><span><?= count($products) ?> ITEMS</span><span>HELMET.ID / ALL COLLECTIONS</span></div>
    <form class="catalog-toolbar" method="get" action="<?= e(url('products.php')) ?>">
        <label class="search-control"><span aria-hidden="true">⌕</span>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search the collection" aria-label="Cari produk">
        </label>
        <label class="select-control"><span>Category</span>
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $item): ?>
                    <option value="<?= e($item) ?>" <?= $category === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="select-control"><span>Sort by</span>
            <select name="sort">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
                <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
            </select>
        </label>
        <button class="button button-dark button-small" type="submit">Apply</button>
    </form>
    <?php if ($products): ?>
        <div class="product-grid catalog-grid">
            <?php foreach ($products as $product) { render_product_card($product); } ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-symbol">⌕</span><h2>No results found</h2><p>Coba kata kunci atau filter lain.</p><a class="text-link" href="<?= e(url('products.php')) ?>">Reset filters ↗</a></div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
