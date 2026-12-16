<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Silakan masuk atau daftar sebelum melanjutkan.');
        $_SESSION['redirect_after_login'] = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'checkout.php'
            ? 'checkout.php'
            : 'my-purchases.php';
        redirect('login.php');
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Halaman ini hanya dapat diakses oleh admin.');
        redirect('admin/login.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function money(float|int|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function cart_items_count(): int
{
    $count = 0;
    foreach ($_SESSION['cart'] ?? [] as $quantity) {
        $count += max(0, (int) $quantity);
    }
    return $count;
}

function cart_products(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return [];
    }

    $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
    if (!$ids) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = db()->prepare(
        "SELECT v.id AS variant_id, v.size, v.color, v.stock, p.id, p.name, p.price, p.category, p.visual
         FROM product_variants v
         JOIN products p ON p.id = v.product_id
         WHERE v.id IN ($placeholders) AND p.is_active = 1"
    );
    $statement->execute($ids);

    $items = [];
    foreach ($statement->fetchAll() as $item) {
        $item['quantity'] = min((int) $cart[$item['variant_id']], (int) $item['stock']);
        if ($item['quantity'] > 0) {
            $items[] = $item;
        }
    }
    return $items;
}

function cart_subtotal(array $items): float
{
    return array_reduce(
        $items,
        static fn (float $sum, array $item): float => $sum + ((float) $item['price'] * (int) $item['quantity']),
        0.0
    );
}

function product_visual(string $visual = 'obsidian'): string
{
    $visual = preg_replace('/[^a-z0-9-]/', '', strtolower($visual)) ?: 'obsidian';
    return '<div class="product-visual visual-' . e($visual) . '" aria-hidden="true">'
        . '<span class="visual-orbit"></span><span class="helmet-shape"></span>'
        . '<span class="visual-wordmark">H</span></div>';
}

function render_header(string $title, string $active = ''): void
{
    $user = current_user();
    $flashes = take_flashes();
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#111311">
        <title><?= e($title) ?> | <?= APP_NAME ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
        <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
    </head>
    <body>
    <div class="announcement">DESIGNED FOR THE RIDE <span>—</span> HELMET.ID STUDIO</div>
    <header class="site-header">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="HELMET.ID Home">
            <span class="brand-mark">H<span>.</span></span>
            <span class="brand-name">HELMET<span>.ID</span></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-label="Buka navigasi">☰</button>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a class="<?= $active === 'home' ? 'is-active' : '' ?>" href="<?= e(url('index.php')) ?>">Home</a>
            <a class="<?= $active === 'products' ? 'is-active' : '' ?>" href="<?= e(url('products.php')) ?>">Our Product</a>
            <a class="<?= $active === 'about' ? 'is-active' : '' ?>" href="<?= e(url('about.php')) ?>">About Us</a>
        </nav>
        <div class="header-actions">
            <a class="icon-link cart-link" href="<?= e(url('cart.php')) ?>" aria-label="Keranjang">
                <span class="bag-icon">▱</span><span class="cart-count"><?= cart_items_count() ?></span>
            </a>
            <?php if ($user): ?>
                <div class="profile-menu">
                    <button class="profile-trigger" type="button" aria-expanded="false">
                        <span class="profile-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                        <span class="profile-name"><?= e($user['name']) ?></span><span class="chevron">⌄</span>
                    </button>
                    <div class="profile-dropdown">
                        <?php if (is_admin()): ?>
                            <a href="<?= e(url('admin/index.php')) ?>">Admin dashboard</a>
                        <?php else: ?>
                            <a href="<?= e(url('my-purchases.php')) ?>">My Purchases</a>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_input() ?>
                            <button type="submit">Logout</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a class="login-link" href="<?= e(url('login.php')) ?>">Login <span aria-hidden="true">↗</span></a>
            <?php endif; ?>
        </div>
    </header>
    <main>
    <?php foreach ($flashes as $notice): ?>
        <div class="flash flash-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
    <?php endforeach; ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="site-footer">
        <a class="brand footer-brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark">H<span>.</span></span>
            <span class="brand-name">HELMET<span>.ID</span></span>
        </a>
        <p>Made for the ride. Designed to move with you.</p>
        <div class="footer-bottom"><span>© <?= date('Y') ?> HELMET.ID</span><a href="<?= e(url('about.php')) ?>">Discover our story</a></div>
    </footer>
    </body>
    </html>
    <?php
}

function render_admin_nav(string $active): void
{
    ?>
    <nav class="admin-nav" aria-label="Navigasi admin">
        <a class="<?= $active === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">Dashboard</a>
        <a class="<?= $active === 'products' ? 'is-active' : '' ?>" href="<?= e(url('admin/products.php')) ?>">Products</a>
        <a class="<?= $active === 'orders' ? 'is-active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>">Orders & reports</a>
    </nav>
    <?php
}

function render_product_card(array $product): void
{
    ?>
    <article class="product-card">
        <a class="product-card-image" href="<?= e(url('product.php?id=' . (int) $product['id'])) ?>">
            <?= product_visual((string) $product['visual']) ?>
            <?php if (!empty($product['badge'])): ?><span class="product-badge"><?= e($product['badge']) ?></span><?php endif; ?>
            <span class="quick-view">View product <span aria-hidden="true">↗</span></span>
        </a>
        <div class="product-card-meta"><span><?= e($product['category']) ?></span><span>HELMET.ID</span></div>
        <h3><a href="<?= e(url('product.php?id=' . (int) $product['id'])) ?>"><?= e($product['name']) ?></a></h3>
        <p class="product-price"><?= money($product['price']) ?></p>
    </article>
    <?php
}
