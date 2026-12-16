<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_login();

$items = cart_products();
if (!$items) {
    flash('error', 'Keranjang Anda masih kosong.');
    redirect('cart.php');
}

$errors = [];
$values = [
    'customer_name' => current_user()['name'],
    'customer_email' => current_user()['email'],
    'phone' => '',
    'address' => '',
    'city' => '',
    'province' => '',
    'postal_code' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $default) {
        $values[$key] = trim((string) ($_POST[$key] ?? $default));
    }

    foreach (['customer_name' => 'Nama penerima', 'phone' => 'Nomor telepon', 'address' => 'Alamat', 'city' => 'Kota', 'province' => 'Provinsi', 'postal_code' => 'Kode pos'] as $key => $label) {
        if ($values[$key] === '') {
            $errors[] = $label . ' wajib diisi.';
        }
    }
    if (!filter_var($values['customer_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    }
    if (mb_strlen($values['customer_name']) > 120 || mb_strlen($values['customer_email']) > 190) {
        $errors[] = 'Nama atau email terlalu panjang.';
    }

    if (!$errors) {
        $connection = db();
        try {
            $connection->beginTransaction();
            $lockedItems = [];
            $subtotal = 0.0;
            foreach ($_SESSION['cart'] ?? [] as $variantId => $quantity) {
                $quantity = (int) $quantity;
                if ($quantity < 1) {
                    continue;
                }
                $lock = $connection->prepare(
                    'SELECT v.id AS variant_id, v.size, v.color, v.stock, p.id AS product_id, p.name, p.price
                     FROM product_variants v JOIN products p ON p.id = v.product_id
                     WHERE v.id = ? AND p.is_active = 1 FOR UPDATE'
                );
                $lock->execute([(int) $variantId]);
                $item = $lock->fetch();
                if (!$item || (int) $item['stock'] < $quantity) {
                    throw new RuntimeException('Stok berubah atau produk tidak tersedia. Periksa kembali keranjang Anda.');
                }
                $item['quantity'] = $quantity;
                $item['variant_label'] = $item['size'] . ' / ' . $item['color'];
                $subtotal += (float) $item['price'] * $quantity;
                $lockedItems[] = $item;
            }

            if (!$lockedItems) {
                throw new RuntimeException('Keranjang Anda masih kosong.');
            }

            $orderCode = 'HID-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $insertOrder = $connection->prepare(
                'INSERT INTO orders (order_code, user_id, customer_name, customer_email, phone, address, city, province, postal_code, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertOrder->execute([
                $orderCode,
                (int) current_user()['id'],
                $values['customer_name'],
                $values['customer_email'],
                $values['phone'],
                $values['address'],
                $values['city'],
                $values['province'],
                $values['postal_code'],
                $subtotal,
            ]);
            $orderId = (int) $connection->lastInsertId();
            $insertItem = $connection->prepare(
                'INSERT INTO order_items (order_id, product_id, variant_id, product_name, variant_label, quantity, unit_price)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $reduceStock = $connection->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ?');
            foreach ($lockedItems as $item) {
                $insertItem->execute([
                    $orderId,
                    $item['product_id'],
                    $item['variant_id'],
                    $item['name'],
                    $item['variant_label'],
                    $item['quantity'],
                    $item['price'],
                ]);
                $reduceStock->execute([$item['quantity'], $item['variant_id']]);
            }
            $connection->commit();
            unset($_SESSION['cart']);
            flash('success', 'Pesanan simulasi berhasil dibuat. Tidak ada pembayaran yang diproses.');
            redirect('my-purchases.php');
        } catch (RuntimeException $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            $errors[] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }
}

$items = cart_products();
$subtotal = cart_subtotal($items);
render_header('Checkout');
?>
<section class="section checkout-page">
    <div class="page-title-row"><div><p class="eyebrow">SIMULATED ORDER</p><h1>Almost <em>there.</em></h1></div><span class="page-index">02 / CHECKOUT</span></div>
    <div class="checkout-layout">
        <form method="post" class="checkout-form">
            <?= csrf_input() ?>
            <?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
            <section class="checkout-block">
                <p class="eyebrow">01 / CONTACT & DELIVERY</p><h2>Where should it go?</h2>
                <div class="form-grid">
                    <label class="field-label">Nama penerima<input class="form-input" name="customer_name" autocomplete="name" required maxlength="120" value="<?= e($values['customer_name']) ?>"></label>
                    <label class="field-label">Email<input class="form-input" name="customer_email" type="email" autocomplete="email" required value="<?= e($values['customer_email']) ?>"></label>
                    <label class="field-label">Nomor telepon<input class="form-input" name="phone" type="tel" autocomplete="tel" required value="<?= e($values['phone']) ?>"></label>
                    <label class="field-label form-grid-span">Alamat<textarea class="form-input" name="address" rows="3" autocomplete="street-address" required><?= e($values['address']) ?></textarea></label>
                    <label class="field-label">Kota<input class="form-input" name="city" autocomplete="address-level2" required value="<?= e($values['city']) ?>"></label>
                    <label class="field-label">Provinsi<input class="form-input" name="province" autocomplete="address-level1" required value="<?= e($values['province']) ?>"></label>
                    <label class="field-label">Kode pos<input class="form-input" name="postal_code" autocomplete="postal-code" required value="<?= e($values['postal_code']) ?>"></label>
                </div>
            </section>
            <section class="checkout-block">
                <p class="eyebrow">02 / REVIEW</p><h2>Your selection</h2>
                <?php foreach ($items as $item): ?>
                    <div class="checkout-item"><span><?= e($item['name']) ?> <small><?= e($item['size'] . ' / ' . $item['color']) ?> × <?= (int) $item['quantity'] ?></small></span><strong><?= money((float) $item['price'] * (int) $item['quantity']) ?></strong></div>
                <?php endforeach; ?>
                <div class="summary-line checkout-total"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
                <p class="simulation-note"><strong>Catatan simulasi:</strong> tombol konfirmasi akan membuat pesanan contoh dan menampilkannya di My Purchases. Tidak ada pembayaran sungguhan maupun pengiriman nyata.</p>
                <button class="button button-dark button-wide" type="submit">Confirm simulated order <span>↗</span></button>
            </section>
        </form>
        <aside class="checkout-aside"><p class="eyebrow">HELMET.ID / CHECKOUT</p><p>Periksa kembali detail pesanan sebelum konfirmasi. Data ini digunakan hanya dalam aplikasi demonstrasi.</p><a class="text-link" href="<?= e(url('cart.php')) ?>">← Back to bag</a></aside>
    </div>
</section>
<?php render_footer(); ?>
