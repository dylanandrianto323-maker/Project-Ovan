<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_admin();

$errors = [];
$form = [
    'id' => 0, 'name' => '', 'category' => '', 'sku' => '', 'short_description' => '',
    'description' => '', 'price' => '', 'visual' => 'obsidian', 'badge' => '', 'variants' => "M | Matte Black | 5\nL | Matte Black | 5",
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $statement = db()->prepare('DELETE FROM products WHERE id = ?');
            $statement->execute([$id]);
            flash('success', 'Produk dan variannya berhasil dihapus.');
        }
        redirect('admin/products.php');
    }

    foreach (array_keys($form) as $key) {
        $form[$key] = trim((string) ($_POST[$key] ?? $form[$key]));
    }
    $form['id'] = (int) $form['id'];
    $price = filter_var($form['price'], FILTER_VALIDATE_FLOAT);
    $validVisuals = ['obsidian', 'graphite', 'silver', 'olive'];
    if ($form['name'] === '' || mb_strlen($form['name']) > 160) $errors[] = 'Nama produk wajib diisi (maksimal 160 karakter).';
    if ($form['category'] === '' || mb_strlen($form['category']) > 80) $errors[] = 'Kategori wajib diisi (maksimal 80 karakter).';
    if ($form['sku'] === '' || mb_strlen($form['sku']) > 80) $errors[] = 'SKU wajib diisi (maksimal 80 karakter).';
    if ($form['short_description'] === '') $errors[] = 'Deskripsi singkat wajib diisi.';
    if ($form['description'] === '') $errors[] = 'Deskripsi produk wajib diisi.';
    if ($price === false || $price <= 0) $errors[] = 'Harga harus berupa angka lebih besar dari nol.';
    if (!in_array($form['visual'], $validVisuals, true)) $errors[] = 'Pilihan visual tidak valid.';

    $parsedVariants = [];
    foreach (preg_split('/\R/', $form['variants']) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = array_map('trim', explode('|', $line));
        if (count($parts) !== 3 || $parts[0] === '' || $parts[1] === '' || !ctype_digit($parts[2])) {
            $errors[] = 'Format varian harus: Ukuran | Warna | Stok (satu varian per baris).';
            break;
        }
        $parsedVariants[] = ['size' => $parts[0], 'color' => $parts[1], 'stock' => (int) $parts[2]];
    }
    if (!$parsedVariants) $errors[] = 'Masukkan setidaknya satu varian.';

    if (!$errors) {
        $connection = db();
        try {
            $connection->beginTransaction();
            if ($form['id'] > 0) {
                $save = $connection->prepare(
                    'UPDATE products SET name=?, category=?, sku=?, short_description=?, description=?, price=?, visual=?, badge=? WHERE id=?'
                );
                $save->execute([
                    $form['name'], $form['category'], $form['sku'], $form['short_description'],
                    $form['description'], $price, $form['visual'], $form['badge'] ?: null, $form['id'],
                ]);
                $productId = $form['id'];
                $connection->prepare('DELETE FROM product_variants WHERE product_id = ?')->execute([$productId]);
            } else {
                $save = $connection->prepare(
                    'INSERT INTO products (name, category, sku, short_description, description, price, visual, badge)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $save->execute([
                    $form['name'], $form['category'], $form['sku'], $form['short_description'],
                    $form['description'], $price, $form['visual'], $form['badge'] ?: null,
                ]);
                $productId = (int) $connection->lastInsertId();
            }

            $insertVariant = $connection->prepare('INSERT INTO product_variants (product_id, size, color, stock) VALUES (?, ?, ?, ?)');
            foreach ($parsedVariants as $variant) {
                $insertVariant->execute([$productId, $variant['size'], $variant['color'], $variant['stock']]);
            }
            $connection->commit();
            flash('success', $form['id'] > 0 ? 'Produk berhasil diperbarui.' : 'Produk baru berhasil ditambahkan.');
            redirect('admin/products.php');
        } catch (PDOException $exception) {
            if ($connection->inTransaction()) $connection->rollBack();
            if ($exception->getCode() === '23000') {
                $errors[] = 'SKU atau kombinasi ukuran/warna sudah digunakan.';
            } else {
                throw $exception;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId) {
        $statement = db()->prepare('SELECT * FROM products WHERE id = ?');
        $statement->execute([$editId]);
        $existing = $statement->fetch();
        if ($existing) {
            $form = array_merge($form, $existing);
            $form['id'] = (int) $existing['id'];
            $variantQuery = db()->prepare('SELECT size, color, stock FROM product_variants WHERE product_id = ? ORDER BY size, color');
            $variantQuery->execute([$editId]);
            $form['variants'] = implode("\n", array_map(
                static fn (array $variant): string => $variant['size'] . ' | ' . $variant['color'] . ' | ' . $variant['stock'],
                $variantQuery->fetchAll()
            ));
        }
    }
}

$products = db()->query(
    'SELECT p.*, COALESCE(SUM(v.stock), 0) AS total_stock
     FROM products p LEFT JOIN product_variants v ON v.product_id = p.id
     GROUP BY p.id ORDER BY p.created_at DESC'
)->fetchAll();

render_header('Manage products');
?>
<section class="admin-page section">
    <div class="admin-heading"><div><p class="eyebrow">HELMET.ID / CONTROL ROOM</p><h1>Product<br><em>management.</em></h1></div><span class="admin-badge">ADMIN ACCESS</span></div>
    <?php render_admin_nav('products'); ?>
    <div class="admin-content-grid">
        <section class="admin-form-card">
            <p class="eyebrow"><?= $form['id'] ? 'EDIT PRODUCT / ' . (int) $form['id'] : 'NEW PRODUCT' ?></p>
            <h2><?= $form['id'] ? 'Refine the details.' : 'Add to the collection.' ?></h2>
            <?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
            <form method="post" class="form-stack admin-product-form">
                <?= csrf_input() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                <label class="field-label">Nama produk<input class="form-input" name="name" required maxlength="160" value="<?= e((string) $form['name']) ?>"></label>
                <div class="form-grid">
                    <label class="field-label">Kategori<input class="form-input" name="category" required maxlength="80" value="<?= e((string) $form['category']) ?>" placeholder="Contoh: Full Face"></label>
                    <label class="field-label">SKU<input class="form-input" name="sku" required maxlength="80" value="<?= e((string) $form['sku']) ?>"></label>
                </div>
                <label class="field-label">Deskripsi singkat<input class="form-input" name="short_description" required maxlength="255" value="<?= e((string) $form['short_description']) ?>"></label>
                <label class="field-label">Deskripsi<textarea class="form-input" name="description" rows="4" required><?= e((string) $form['description']) ?></textarea></label>
                <div class="form-grid">
                    <label class="field-label">Harga (IDR)<input class="form-input" name="price" type="number" min="1" step="1000" required value="<?= e((string) $form['price']) ?>"></label>
                    <label class="field-label">Label opsional<input class="form-input" name="badge" maxlength="40" value="<?= e((string) $form['badge']) ?>" placeholder="NEW"></label>
                </div>
                <label class="field-label">Warna visual demo
                    <select class="form-select" name="visual">
                        <?php foreach (['obsidian' => 'Obsidian', 'graphite' => 'Graphite', 'silver' => 'Silver', 'olive' => 'Olive'] as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $form['visual'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field-label">Varian (satu per baris: ukuran | warna | stok)
                    <textarea class="form-input variants-input" name="variants" rows="5" required><?= e((string) $form['variants']) ?></textarea>
                </label>
                <p class="form-hint">Contoh: M | Matte Black | 5. Saat memperbarui produk, daftar varian di sini menggantikan daftar sebelumnya.</p>
                <button class="button button-dark button-wide" type="submit"><?= $form['id'] ? 'Save changes' : 'Create product' ?> <span>↗</span></button>
                <?php if ($form['id']): ?><a class="text-link" href="<?= e(url('admin/products.php')) ?>">Cancel edit</a><?php endif; ?>
            </form>
        </section>
        <section class="admin-products-list">
            <div class="admin-table-heading"><div><p class="eyebrow">CATALOG / <?= count($products) ?> ITEMS</p><h2>Current products</h2></div></div>
            <?php if ($products): ?>
                <div class="table-wrap"><table class="data-table"><thead><tr><th>Product</th><th>SKU</th><th>Stock</th><th>Price</th><th>Actions</th></tr></thead><tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><strong><?= e($product['name']) ?></strong><small><?= e($product['category']) ?></small></td>
                        <td><?= e($product['sku']) ?></td><td><?= (int) $product['total_stock'] ?></td><td><?= money($product['price']) ?></td>
                        <td class="table-actions"><a href="<?= e(url('admin/products.php?edit=' . (int) $product['id'])) ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Hapus produk ini?');">
                                <?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php else: ?><div class="empty-state admin-empty"><h3>No products yet</h3><p>Tambahkan produk pertama menggunakan formulir.</p></div><?php endif; ?>
        </section>
    </div>
</section>
<?php render_footer(); ?>
