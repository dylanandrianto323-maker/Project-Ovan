<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

$featured = db()->query(
    'SELECT p.*, COALESCE(SUM(v.stock), 0) AS total_stock
     FROM products p LEFT JOIN product_variants v ON v.product_id = p.id
     WHERE p.is_active = 1 GROUP BY p.id ORDER BY p.created_at DESC LIMIT 4'
)->fetchAll();

render_header('Made for the ride', 'home');
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow"><span class="eyebrow-line"></span> HELMET.ID / STUDIO 01</p>
        <h1>Find your<br><em>own</em> momentum.</h1>
        <p class="hero-description">Perjalanan punya ritmenya sendiri. Temukan helm yang terasa tepat untuk cara Anda bergerak.</p>
        <a class="button button-light" href="<?= e(url('products.php')) ?>">Explore the collection <span>↗</span></a>
        <div class="hero-index"><span>01</span> / THE HELMET COLLECTION</div>
    </div>
    <div class="hero-art">
        <div class="hero-circle hero-circle-one"></div><div class="hero-circle hero-circle-two"></div>
        <div class="hero-helmet"><?= product_visual('obsidian') ?></div>
        <div class="hero-caption"><span>HELMET.ID</span><span>DESIGNED FOR THE RIDE</span></div>
        <div class="hero-vertical">MOVE WITH INTENTION — 2026</div>
    </div>
</section>

<section class="intro-strip">
    <span class="eyebrow">THE HELMET.ID APPROACH</span>
    <p>Purposeful form. Considered detail.<br><em>Made to move with you.</em></p>
    <a class="text-link" href="<?= e(url('about.php')) ?>">Discover our story <span>↗</span></a>
</section>

<section class="section section-products">
    <div class="section-heading">
        <div><p class="eyebrow">THE COLLECTION / 001</p><h2>Built for <em>your pace.</em></h2></div>
        <a class="text-link" href="<?= e(url('products.php')) ?>">View all products <span>↗</span></a>
    </div>
    <?php if ($featured): ?>
        <div class="product-grid">
            <?php foreach ($featured as $product) { render_product_card($product); } ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><h3>Produk belum tersedia</h3><p>Admin dapat menambahkan produk melalui area pengelolaan.</p></div>
    <?php endif; ?>
</section>

<section class="manifesto">
    <div class="manifesto-image"><?= product_visual('graphite') ?><span class="manifesto-note">FORM / FUNCTION / FREEDOM</span></div>
    <div class="manifesto-copy">
        <p class="eyebrow">A DIFFERENT KIND OF EVERYDAY</p>
        <h2>Every ride<br>starts with a<br><em>feeling.</em></h2>
        <p>HELMET.ID adalah ruang untuk mengeksplorasi bentuk, fungsi, dan identitas di balik perlengkapan berkendara. Cerita dan spesifikasi produk akan disesuaikan dengan informasi resmi dari tim HELMET.ID.</p>
        <a class="button button-outline" href="<?= e(url('products.php')) ?>">Find your fit <span>↗</span></a>
    </div>
</section>
<?php render_footer(); ?>
