<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

$msg_profil = '';
$err_profil = '';
$msg_pass = '';
$err_pass = '';

$id_user = $_SESSION['id_user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ubah_profil'])) {
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        
        if (empty($nama) || empty($email)) {
            $err_profil = "Semua kolom data diri wajib diisi.";
        } else {
            // Cek email duplikat
            $stmt_cek = $pdo->prepare("SELECT id_user FROM users WHERE email = ? AND id_user != ?");
            $stmt_cek->execute([$email, $id_user]);
            if ($stmt_cek->rowCount() > 0) {
                $err_profil = "Alamat email tersebut sudah digunakan oleh akun lain.";
            } else {
                $up = $pdo->prepare("UPDATE users SET nama = ?, email = ? WHERE id_user = ?");
                $up->execute([$nama, $email, $id_user]);
                $_SESSION['nama'] = $nama; // Update session
                $msg_profil = "Update Profil dan Data Diri berhasil disimpan.";
            }
        }
    } elseif (isset($_POST['ubah_password'])) {
        $old_pass = $_POST['old_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id_user = ?");
        $stmt->execute([$id_user]);
        $user = $stmt->fetch();

        if (password_verify($old_pass, $user['password'])) {
            if (strlen($new_pass) < 8) {
                $err_pass = "Kata sandi baru minimal harus terdiri dari 8 karakter.";
            } elseif ($new_pass === $confirm_pass) {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $up = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
                $up->execute([$hashed, $id_user]);
                $msg_pass = "Kata sandi Anda berhasil diperbarui dengan aman!";
            } else {
                $err_pass = "Konfirmasi kata sandi baru tidak sama.";
            }
        } else {
            $err_pass = "Kata sandi lama yang Anda masukkan salah.";
        }
    }
}

// Ambil state terbaru
$stmt_me = $pdo->prepare("SELECT nama, email FROM users WHERE id_user = ?");
$stmt_me->execute([$id_user]);
$my_data = $stmt_me->fetch();

require_once '../includes/header.php';
?>

<div class="row align-items-start g-4">
    <div class="col-12 mb-2">
        <h3 class="fw-bold"><i class="fa fa-user-circle text-primary"></i> Pengaturan Akun</h3>
        <p class="text-muted">Kelola data diri dan keamanan akun YesPlis Anda.</p>
    </div>

    <!-- Data Diri Card -->
    <div class="col-md-5">
        <div class="card shadow-sm border-0 mb-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Informasi Data Diri</h5>
                
                <?php if($msg_profil): ?>
                    <div class="alert alert-success py-2"><i class="fa fa-check-circle"></i> <?= htmlspecialchars($msg_profil) ?></div>
                <?php endif; ?>
                <?php if($err_profil): ?>
                    <div class="alert alert-danger py-2"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($err_profil) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($my_data['nama']) ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-secondary fw-semibold">Alamat Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($my_data['email']) ?>" required>
                    </div>
                    <button type="submit" name="ubah_profil" class="btn btn-outline-primary fw-bold px-4 w-100">Simpan Profil</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Keamanan Card -->
    <div class="col-md-7">
        <div class="card shadow-sm border-0 mb-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Keamanan & Sandi (Password)</h5>
                
                <?php if($msg_pass): ?>
                    <div class="alert alert-success py-2"><i class="fa fa-check-circle"></i> <?= htmlspecialchars($msg_pass) ?></div>
                <?php endif; ?>
                <?php if($err_pass): ?>
                    <div class="alert alert-danger py-2"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($err_pass) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold">Kata Sandi Saat Ini</label>
                        <input type="password" name="old_password" class="form-control" required placeholder="Masukkan sandi saat ini">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary fw-semibold">Kata Sandi Baru</label>
                            <input type="password" name="new_password" class="form-control" minlength="8" required placeholder="Minimal 8 karakter">
                        </div>
                        <div class="col-md-6 mb-4">
                            <label class="form-label text-secondary fw-semibold">Ulangi Kata Sandi Baru</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="8" required placeholder="Ketik ulang sandi baru">
                        </div>
                    </div>
                    <button type="submit" name="ubah_password" class="btn btn-primary fw-bold text-white px-4">Ubah Kata Sandi</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
