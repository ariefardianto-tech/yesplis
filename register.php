<?php
session_start();
if (isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}
require_once 'config/db.php';

$error = '';
$success = '';
$redirect = $_GET['redirect'] ?? ($_POST['redirect'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];
    $conf  = $_POST['confirm_password'];

    if (empty($nama) || empty($email) || empty($pass)) {
        $error = "Semua kolom wajib diisi.";
    } elseif (strlen($pass) < 8) {
        $error = "Password minimal harus berisi 8 karakter.";
    } elseif ($pass !== $conf) {
        $error = "Konfirmasi password tidak cocok.";    
    } else {
        // Cek email duplikat
        $stmt_cek = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
        $stmt_cek->execute([$email]);
        if ($stmt_cek->rowCount() > 0) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain atau login.";
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            // Default role is 'user' for public registration
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'user')");
            if ($stmt->execute([$nama, $email, $hashed])) {
                $success = "Registrasi berhasil! Silakan login untuk melanjutkan.";
            } else {
                $error = "Terjadi kesalahan sistem saat mendaftar.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-3 mb-5">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-primary"><i class="fa fa-user-plus"></i> Buat Akun Baru</h3>
                    <p class="text-muted">Daftar gratis untuk memesan tiket event seru di YESPLIS!</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-danger py-2 shadow-sm border-danger border-start border-4"><i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success py-3 text-center shadow-sm border-success border-start border-4">
                        <h5 class="fw-bold"><i class="fa fa-check-circle"></i> Berhasil!</h5>
                        <p class="mb-2"><?= htmlspecialchars($success) ?></p>
                        <a href="login.php<?= $redirect ? '?redirect='.urlencode($redirect) : '' ?>" class="btn btn-success text-white fw-bold mt-2">Menuju Halaman Login &rarr;</a>
                    </div>
                <?php endif; ?>

                <?php if(!$success): ?>
                <form method="POST">
                    <?php if($redirect): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label text-muted fw-bold small">Nama Lengkap</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="fa fa-font"></i></span>
                            <input type="text" name="nama" class="form-control bg-light" placeholder="Budi Santoso" required autofocus value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted fw-bold small">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="fa fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control bg-light" placeholder="nama@google.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted fw-bold small">Kata Sandi (Password)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="fa fa-lock"></i></span>
                            <input type="password" name="password" class="form-control bg-light" placeholder="••••••••" minlength="8" required>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label text-muted fw-bold small">Ulangi Kata Sandi</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="fa fa-redo"></i></span>
                            <input type="password" name="confirm_password" class="form-control bg-light" placeholder="••••••••" minlength="8" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary text-white w-100 py-2 fw-bold fs-5 shadow-sm text-uppercase" style="letter-spacing: 1px;">Daftar Sekarang</button>
                    
                    <div class="text-center mt-4">
                        <span class="text-muted">Sudah punya akun? </span>
                        <a href="login.php<?= $redirect ? '?redirect='.urlencode($redirect) : '' ?>" class="text-decoration-none fw-bold text-primary">Masuk di sini</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

