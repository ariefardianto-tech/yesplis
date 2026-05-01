<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header('Location: ../login.php?redirect=' . $current_url);
    exit;
}
require_once '../config/db.php';

$id_tiket = $_GET['id_tiket'] ?? ($_POST['id_tiket'] ?? null);
if (!$id_tiket) { header('Location: dashboard.php'); exit; }

// Ambil info tiket
$stmt = $pdo->prepare("SELECT t.*, e.nama_event FROM tiket t JOIN event e ON t.id_event = e.id_event WHERE t.id_tiket = ?");
$stmt->execute([$id_tiket]);
$tiket = $stmt->fetch();

if (!$tiket || $tiket['kuota'] <= 0) {
    die("Tiket tidak valid atau kuota habis.");
}

$error = '';
$success = '';
$potongan = 0;
$kode_voucher_applied = '';
$id_voucher_applied = null;

// Cek Voucher AJax/POST (Kita buat simpel via POST form voucher di-submit ulang ke halaman yg sama)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cek_voucher'])) {
    $kode = strtoupper(trim($_POST['kode_voucher']));
    $stmt = $pdo->prepare("SELECT * FROM voucher WHERE kode_voucher = ? AND status = 'aktif' AND kuota > 0");
    $stmt->execute([$kode]);
    $voucher = $stmt->fetch();
    
    if ($voucher) {
        $potongan = $voucher['potongan'];
        $kode_voucher_applied = $voucher['kode_voucher'];
        $id_voucher_applied = $voucher['id_voucher'];
        $success = "Voucher berhasil diaplikasikan!";
    } else {
        $error = "Voucher tidak valid atau kuota habis.";
    }
}

// Proses Pembayaran (Checkout)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $qty = (int)$_POST['qty'];
    $id_voucher = !empty($_POST['id_voucher_applied']) ? $_POST['id_voucher_applied'] : null;
    $potongan_val = (int)$_POST['potongan_val'];
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'Transfer Bank BCA';

    if ($qty < 1 || $qty > $tiket['kuota']) {
        $error = "Jumlah tiket tidak valid.";
    } else {
        try {
            $pdo->beginTransaction();

            // Lock row tiket (Pencegahan Race Condition sesuai Tugas 22)
            $stmt = $pdo->prepare("SELECT kuota, harga FROM tiket WHERE id_tiket = ? FOR UPDATE");
            $stmt->execute([$id_tiket]);
            $t = $stmt->fetch();

            if ($t['kuota'] < $qty) {
                $pdo->rollBack();
                $error = "Mohon maaf, sisa kuota tiket tidak mencukupi untuk pesanan ini.";
            } else {
                $subtotal = $t['harga'] * $qty;

                // Hitung total dengan voucher (kroscek ulang ke database)
                $real_potongan = 0;
                if ($id_voucher) {
                    $stmt_v = $pdo->prepare("SELECT * FROM voucher WHERE id_voucher = ? AND status = 'aktif' AND kuota > 0 FOR UPDATE");
                    $stmt_v->execute([$id_voucher]);
                    $v = $stmt_v->fetch();
                    if ($v) {
                        $real_potongan = $v['potongan'];
                        // Kurangi kuota voucher
                        $stmt_up_v = $pdo->prepare("UPDATE voucher SET kuota = kuota - 1 WHERE id_voucher = ?");
                        $stmt_up_v->execute([$id_voucher]);
                    } else {
                        // Jika ternyata disaat yg sama voucher habis
                        $id_voucher = null; 
                    }
                }
                
                $total = max(0, $subtotal - $real_potongan);

                // Insert Orders (Tugas 12, 14) ditambah logika Batas Pembayaran 1x24 jam
                $batas_pembayaran = date('Y-m-d H:i:s', strtotime('+1 day'));
                $stmt_o = $pdo->prepare("INSERT INTO orders (id_user, total, status, id_voucher, metode_pembayaran, batas_pembayaran) VALUES (?, ?, 'pending', ?, ?, ?)");
                $stmt_o->execute([$_SESSION['id_user'], $total, $id_voucher, $metode_pembayaran, $batas_pembayaran]);
                $id_order = $pdo->lastInsertId();

                // Insert Order Detail
                $stmt_od = $pdo->prepare("INSERT INTO order_detail (id_order, id_tiket, qty, subtotal) VALUES (?, ?, ?, ?)");
                $stmt_od->execute([$id_order, $id_tiket, $qty, $subtotal]);
                $id_detail = $pdo->lastInsertId();

                // Update Kuota Tiket
                $stmt_up = $pdo->prepare("UPDATE tiket SET kuota = kuota - ? WHERE id_tiket = ?");
                $stmt_up->execute([$qty, $id_tiket]);

                // Generate Tiket Attendee (Tugas 15, 16)
                for ($i = 1; $i <= $qty; $i++) {
                    $rand = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                    $kode_tiket = 'EVT-' . $id_order . '-' . $id_tiket . '-' . $i . '-' . $rand;
                    
                    $stmt_att = $pdo->prepare("INSERT INTO attendee (id_detail, kode_tiket) VALUES (?, ?)");
                    $stmt_att->execute([$id_detail, $kode_tiket]);
                }

                $pdo->commit();
                
                // Redirect ke Halaman Riwayat
                $_SESSION['flash_msg'] = "Pemesanan berhasil! Pembayaran terkonfirmasi.";
                header('Location: riwayat.php');
                exit;
            }
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Terjadi kesalahan sistem: " . $e->getMessage();
        }
    }
}

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h3 class="mb-4">Detail Pemesanan</h3>
        
        <?php if($error): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title text-primary"><i class="fa fa-ticket"></i> <?= htmlspecialchars($tiket['nama_event']) ?> - <?= htmlspecialchars($tiket['nama_tiket']) ?></h5>
                <hr>
                <div class="row mb-3">
                    <div class="col-6 text-muted">Harga per tiket</div>
                    <div class="col-6 text-end fw-bold">Rp <?= number_format($tiket['harga'], 0, ',', '.') ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-6 text-muted">Status</div>
                    <div class="col-6 text-end text-success fw-bold">Tersedia</div>
                </div>
                
                <form method="POST" id="formVoucher" class="mb-3 input-group">
                    <input type="hidden" name="id_tiket" value="<?= $id_tiket ?>">
                    <input type="text" class="form-control" name="kode_voucher" placeholder="Punya kode voucher?" value="<?= htmlspecialchars($kode_voucher_applied ?? '') ?>">
                    <button type="submit" name="cek_voucher" class="btn btn-outline-secondary">Terapkan</button>
                </form>

                <form method="POST" id="formCheckout">
                    <input type="hidden" name="id_tiket" value="<?= $id_tiket ?>">
                    <input type="hidden" name="id_voucher_applied" value="<?= $id_voucher_applied ?>">
                    <input type="hidden" name="potongan_val" id="potongan_val" value="<?= $potongan ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jumlah Tiket</label>
                            <input type="number" name="qty" id="qty" class="form-control" value="1" min="1" max="<?= $tiket['kuota'] ?>" required onchange="hitungTotal()">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Metode Pembayaran</label>
                            <select name="metode_pembayaran" class="form-select" required>
                                <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                                <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                                <option value="GoPay">GoPay</option>
                                <option value="OVO">OVO</option>
                                <option value="QRIS">QRIS</option>
                            </select>
                        </div>
                    </div>

                    <hr>
                    <div class="row mb-2">
                        <div class="col-6">Subtotal</div>
                        <div class="col-6 text-end" id="txtSubtotal">Rp <?= number_format($tiket['harga'], 0, ',', '.') ?></div>
                    </div>
                    <?php if($potongan > 0): ?>
                    <div class="row mb-2 text-success">
                        <div class="col-6">Potongan Voucher (<?= htmlspecialchars($kode_voucher_applied) ?>)</div>
                        <div class="col-6 text-end">- Rp <?= number_format($potongan, 0, ',', '.') ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="row mb-3 fs-5 fw-bold">
                        <div class="col-6">Total Pembayaran</div>
                        <div class="col-6 text-end text-primary" id="txtTotal">Rp <?= number_format(max(0, $tiket['harga'] - $potongan), 0, ',', '.') ?></div>
                    </div>

                    <button type="submit" name="checkout" class="btn btn-primary text-white w-100 py-2 fs-5">Bayar Sekarang</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function hitungTotal() {
    const harga = <?= $tiket['harga'] ?>;
    const qty = parseInt(document.getElementById('qty').value) || 0;
    const potongan = <?= $potongan ?>;
    
    const subtotal = harga * qty;
    const total = Math.max(0, subtotal - potongan);

    document.getElementById('txtSubtotal').innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
    document.getElementById('txtTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
}
</script>

<?php require_once '../includes/footer.php'; ?>

