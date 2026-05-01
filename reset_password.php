<?php
session_start();
if (isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}
require_once 'config/db.php';

$token = $_GET['token'] ?? '';
$msg = '';
$err = '';

if (!$token) { 
    header('Location: login.php'); 
    exit; 
}

// Cek Token
$stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    echo "Token Reset tidak valid atau sudah digunakan. Silakan request <a href='lupa_password.php'>Lupa Password</a> kembali.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if (strlen($password) < 8) {
        $err = "Kata sandi minimal harus berisi 8 karakter.";
    } elseif ($password === $confirm) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt_up = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL WHERE reset_token = ?");
        $stmt_up->execute([$hashed, $token]);
        
        $_SESSION['flash_msg'] = "Kata sandi akun Anda berhasil diperbarui. Silakan login.";
        header('Location: login.php');
        exit;
    } else {
        $err = "Konfirmasi password tidak cocok.";
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card shadow rounded-4 border-0">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-primary"><i class="fa fa-key"></i> Buat Sandi Baru</h3>
                    <p class="text-muted">Halo <?= htmlspecialchars($user['nama']) ?>, silakan masukkan kata sandi baru Anda.</p>
                </div>

                <?php if($err): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold">Kata Sandi Baru</label>
                        <input type="password" name="password" class="form-control form-control-lg bg-light" minlength="8" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-secondary fw-semibold">Ulangi Kata Sandi Baru</label>
                        <input type="password" name="confirm_password" class="form-control form-control-lg bg-light" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold text-white shadow-sm mb-3">Simpan Sandi Baru</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
