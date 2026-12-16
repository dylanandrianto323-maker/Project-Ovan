<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

if (is_admin()) {
    redirect('admin/index.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $statement = db()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? AND role = "admin" LIMIT 1');
    $statement->execute([$email]);
    $account = $statement->fetch();
    if ($account && password_verify($password, $account['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $account['id'],
            'name' => $account['name'],
            'email' => $account['email'],
            'role' => $account['role'],
        ];
        flash('success', 'Login admin berhasil.');
        redirect('admin/index.php');
    }
    $error = 'Email atau kata sandi admin tidak sesuai.';
}

render_header('Admin access');
?>
<section class="auth-page admin-auth-page">
    <div class="auth-art"><?= product_visual('olive') ?><span class="auth-art-label">HELMET.ID<br>CONTROL ROOM.</span></div>
    <div class="auth-panel">
        <p class="eyebrow">ADMIN / PRIVATE ACCESS</p><h1>Welcome<br><em>back.</em></h1>
        <p class="auth-intro">Masuk untuk mengelola produk dan memeriksa ringkasan pesanan simulasi.</p>
        <?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_input() ?>
            <label class="field-label" for="email">Email admin</label>
            <input class="form-input" id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
            <label class="field-label" for="password">Kata sandi</label>
            <input class="form-input" id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="button button-dark button-wide" type="submit">Enter admin <span>↗</span></button>
        </form>
        <p class="auth-switch"><a href="<?= e(url('index.php')) ?>">← Back to the storefront</a></p>
    </div>
</section>
<?php render_footer(); ?>
