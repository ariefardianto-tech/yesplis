<?php

session_start();
if (isset($_SESSION['id_user'])) {
    if ($_SESSION['role'] === 'admin') header('Location: admin/dashboard.php');
    elseif ($_SESSION['role'] === 'petugas') header('Location: petugas/checkin.php');
    else header('Location: user/dashboard.php');
    exit;
}

require_once 'config/db.php';
$error = '';
$redirect = $_GET['redirect'] ?? ($_POST['redirect'] ?? '');
if ($redirect && parse_url($redirect, PHP_URL_HOST) !== null) {
    $redirect = ''; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];

        if ($redirect && $user['role'] === 'user') {
            header('Location: ' . $redirect);
            exit;
        }

        if ($user['role'] === 'admin')   header('Location: admin/dashboard.php');
        elseif ($user['role'] === 'petugas') header('Location: petugas/checkin.php');
        else header('Location: user/dashboard.php');
        exit;
    } else {
        $error = "Email atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - YesPlis</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: #f8f9fa; display: flex; align-items: center; min-height: 100vh; }
        .login-card { max-width: 400px; width: 100%; margin: auto; }
    </style>
</head>
<body>
<div class="container">
    <div class="card login-card shadow-sm">
        <div class="card-body p-4">
            <h4 class="card-title text-center mb-4 text-primary fw-bold">Masuk YesPlis</h4>
            <?php if(isset($_GET['registered'])): ?>
                <div class="alert alert-success py-2">Registrasi berhasil! Silakan login.</div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <?php if($redirect): ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="admin@yesplis.test">
                </div>
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="password123">
                    </div>
                    
                    <div class="d-flex justify-content-end mb-4">
                        <a href="lupa_password.php" class="text-decoration-none small text-primary fw-bold">Lupa Password?</a>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">Masuk Sistem</button>
                <div class="text-center mt-3">
                    <span class="text-muted">Belum punya akun? </span>
                    <a href="register.php<?= $redirect ? '?redirect='.urlencode($redirect) : '' ?>" class="text-decoration-none fw-bold text-primary">Daftar di sini</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>

