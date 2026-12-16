<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

if (current_user()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $statement = db()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? AND role = "customer" LIMIT 1');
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
        flash('success', 'Anda berhasil login.');
        $destination = $_SESSION['redirect_after_login'] ?? '';
        unset($_SESSION['redirect_after_login']);
        if ($destination === 'checkout.php') {
            redirect('checkout.php');
        }
        redirect('index.php');
    }
    $error = 'Email atau kata sandi tidak sesuai.';
}

render_header('Login');
?>
<section class="auth-page">
    <div class="auth-art"><?= product_visual('obsidian') ?><span class="auth-art-label">MOVE WITH<br>INTENTION.</span></div>
    <div class="auth-panel">
        <p class="eyebrow">WELCOME BACK</p><h1>Good to<br><em>see you.</em></h1>
        <p class="auth-intro">Masuk untuk melanjutkan perjalanan Anda bersama HELMET.ID.</p>
        <?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_input() ?>
            <label class="field-label" for="email">Email</label>
            <input class="form-input" id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
            <label class="field-label" for="password">Kata sandi</label>
            <input class="form-input" id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="button button-dark button-wide" type="submit">Login <span>↗</span></button>
        </form>
        <p class="auth-switch">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
        <p class="auth-admin-link"><a href="<?= e(url('admin/login.php')) ?>">Admin access</a></p>
    </div>
</section>
<?php render_footer(); ?>
