<?php
session_start();
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] !== 'petugas' && $_SESSION['role'] !== 'admin')) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

$msg = '';
$err = '';
$attendee = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kode_tiket'])) {
    $kode = strtoupper(trim($_POST['kode_tiket']));
    
    // Cari data tiket
    $stmt = $pdo->prepare("
        SELECT a.*, e.nama_event, t.nama_tiket, u.nama AS pembeli, o.status AS status_order
        FROM attendee a
        JOIN order_detail od ON a.id_detail = od.id_detail
        JOIN orders o ON od.id_order = o.id_order
        JOIN users u ON o.id_user = u.id_user
        JOIN tiket t ON od.id_tiket = t.id_tiket
        JOIN event e ON t.id_event = e.id_event
        WHERE a.kode_tiket = ?
    ");
    $stmt->execute([$kode]);
    $attendee = $stmt->fetch();

    if ($attendee) {
        if ($attendee['status_order'] !== 'paid') {
            $err = "Tiket tidak valid: Status Order " . strtoupper($attendee['status_order']);
            $attendee = null;
        } else {
            if ($attendee['status_checkin'] === 'belum') {
                // Lakukan Check-in
                $stmt_up = $pdo->prepare("UPDATE attendee SET status_checkin = 'sudah', waktu_checkin = NOW() WHERE id_attendee = ?");
                $stmt_up->execute([$attendee['id_attendee']]);
                
                $msg = "Check-in Berhasil untuk: " . htmlspecialchars($attendee['pembeli']);
                $attendee['status_checkin'] = 'sudah'; // update local data for display
                $attendee['waktu_checkin'] = date('Y-m-d H:i:s');
            } else {
                $err = "Tiket ini SUDAH DIGUNAKAN pada " . date('d/m/Y H:i', strtotime($attendee['waktu_checkin']));
            }
        }
    } else {
        $err = "Kode tiket tidak valid atau tidak ditemukan.";
    }
}

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <h2 class="text-center mb-4">Sistem Check-in Tiket</h2>
        
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4 text-center">
                <!-- Area Kamera QR Code -->
                <div id="qr-reader" class="mx-auto mb-3" style="width: 100%; max-width: 400px;"></div>
                <p class="text-muted small mb-3">Izinkan akses kamera untuk melakukan pemindaian QR Code secara otomatis, atau masukkan kode secara manual di bawah ini.</p>
                
                <form method="POST" id="formCheckin">
                    <div class="input-group mb-3">
                        <input type="text" name="kode_tiket" id="kode_tiket" class="form-control form-control-lg text-center font-monospace" placeholder="EVT-..." required style="text-transform: uppercase;">
                        <button type="submit" class="btn btn-primary text-white px-4">Proses</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if($msg): ?>
            <div class="alert alert-success shadow-sm">
                <h4 class="alert-heading"><i class="fa fa-check-circle"></i> Berhasil!</h4>
                <p class="mb-0"><?= htmlspecialchars($msg) ?></p>
            </div>
        <?php endif; ?>
        
        <?php if($err): ?>
            <div class="alert alert-danger shadow-sm">
                <h4 class="alert-heading"><i class="fa fa-times-circle"></i> Gagal!</h4>
                <p class="mb-0"><?= htmlspecialchars($err) ?></p>
            </div>
        <?php endif; ?>

        <?php if($attendee): ?>
            <div class="card shadow-sm mt-3 border-0 border-start border-5 <?= ($msg ? 'border-success' : 'border-danger') ?>">
                <div class="card-header bg-dark ">
                    Detail Pemegang Tiket
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Nama Pembeli:</strong> <?= htmlspecialchars($attendee['pembeli']) ?></li>
                    <li class="list-group-item"><strong>Event:</strong> <?= htmlspecialchars($attendee['nama_event']) ?></li>
                    <li class="list-group-item"><strong>Tipe Tiket:</strong> <?= htmlspecialchars($attendee['nama_tiket']) ?></li>
                    <li class="list-group-item text-center">
                        <span class="fs-4 font-monospace fw-bold"><?= htmlspecialchars($attendee['kode_tiket']) ?></span>
                    </li>
                </ul>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- html5-qrcode CDN -->
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    let html5QrcodeScanner = new Html5QrcodeScanner(
        "qr-reader", { fps: 10, qrbox: {width: 250, height: 250} }
    );
    
    function onScanSuccess(decodedText, decodedResult) {
        // Hentikan pemindaian sejenak agar tidak submit berulang kali
        html5QrcodeScanner.pause(true);
        // Set ke input manual
        document.getElementById('kode_tiket').value = decodedText;
        // Submit form otomatis
        document.getElementById('formCheckin').submit();
    }
    
    function onScanFailure(error) {
        // ignore scan failed
    }
    
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
});
</script>

<?php require_once '../includes/footer.php'; ?>

