<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

if (current_user()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if ($name === '' || mb_strlen($name) > 120) {
        $errors[] = 'Nama wajib diisi dan maksimal 120 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Kata sandi harus memiliki minimal 8 karakter.';
    }
    if ($password !== $confirmation) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (!$errors) {
        try {
            $statement = db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "customer")');
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) db()->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'customer'];
            flash('success', 'Akun berhasil dibuat. Selamat datang di HELMET.ID.');
            redirect('index.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Email tersebut sudah terdaftar. Silakan login.';
            } else {
                throw $exception;
            }
        }
    }
}

render_header('Create your account');
?>
<section class="auth-page">
    <div class="auth-art"><?= product_visual('graphite') ?><span class="auth-art-label">MAKE ROOM<br>FOR THE RIDE.</span></div>
    <div class="auth-panel">
        <p class="eyebrow">JOIN THE HELMET.ID WORLD</p><h1>Create<br>your <em>account.</em></h1>
        <p class="auth-intro">Simpan pilihan Anda dan lihat pembelian simulasi dalam satu tempat.</p>
        <?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
        <form method="post" class="form-stack">
            <?= csrf_input() ?>
            <label class="field-label" for="name">Nama lengkap</label>
            <input class="form-input" id="name" name="name" autocomplete="name" required maxlength="120" value="<?= e($name) ?>">
            <label class="field-label" for="email">Email</label>
            <input class="form-input" id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($email) ?>">
            <label class="field-label" for="password">Kata sandi</label>
            <input class="form-input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <label class="field-label" for="password_confirmation">Ulangi kata sandi</label>
            <input class="form-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            <button class="button button-dark button-wide" type="submit">Create account <span>↗</span></button>
        </form>
        <p class="auth-switch">Sudah memiliki akun? <a href="<?= e(url('login.php')) ?>">Login</a></p>
    </div>
</section>
<?php render_footer(); ?>
