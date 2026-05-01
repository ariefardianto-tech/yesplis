<?php
session_start();
if (isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}
require_once 'config/db.php';

$msg = '';
$err = '';
$simulatedLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        $token = bin2hex(random_bytes(16));
        $stmt_up = $pdo->prepare("UPDATE users SET reset_token = ? WHERE email = ?");
        $stmt_up->execute([$token, $email]);
        
        $msg = "Instruksi pemulihan telah dikirim. (Sistem email nonaktif di environment ini).";
        $simulatedLink = "reset_password.php?token=" . $token;
    } else {
        $err = "Alamat email tidak terdaftar dalam sistem.";
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card shadow rounded-4 border-0">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-primary"><i class="fa fa-lock"></i> Lupa Password</h3>
                    <p class="text-muted">Masukkan email yang terdaftar untuk mengatur ulang sandi Anda.</p>
                </div>

                <?php if($msg): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($msg) ?>
                        <br>
                        <a href="<?= htmlspecialchars($simulatedLink) ?>" class="btn btn-sm btn-dark mt-2">SIMULASI: Klik Lanjut Reset Sandi</a>
                    </div>
                <?php endif; ?>
                <?php if($err): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label text-secondary fw-semibold">Alamat Email</label>
                        <input type="email" name="email" class="form-control form-control-lg bg-light" placeholder="email@contoh.com" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold text-white shadow-sm mb-3">Kirim Link Reset</button>
                    
                    <div class="text-center mt-4 border-top pt-3">
                       <small class="text-muted">Ingat password Anda? <a href="login.php" class="text-decoration-none fw-bold">Kembali ke Login</a></small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
