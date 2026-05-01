<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

// Cek batas pembayaran 1x24 Jam dan otomatis batalkan yang kadaluarsa
try {
    $pdo->beginTransaction();
    $stmt_cek = $pdo->query("SELECT id_order, status, batas_pembayaran FROM orders WHERE id_user = " . $_SESSION['id_user']);
    while ($row = $stmt_cek->fetch()) {
        if ($row['status'] === 'pending' && $row['batas_pembayaran'] && date('Y-m-d H:i:s') > $row['batas_pembayaran']) {
            $pdo->prepare("UPDATE orders SET status = 'cancel' WHERE id_order = ?")->execute([$row['id_order']]);
            $od_stmt = $pdo->prepare("SELECT id_tiket, qty FROM order_detail WHERE id_order = ?");
            $od_stmt->execute([$row['id_order']]);
            foreach ($od_stmt->fetchAll() as $d) {
                $pdo->prepare("UPDATE tiket SET kuota = kuota + ? WHERE id_tiket = ?")->execute([$d['qty'], $d['id_tiket']]);
            }
        }
    }
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
}

// Action Handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['id_order'])) {
        $id_order = (int)$_POST['id_order'];
        $action = $_POST['action'];

        // Cek kepemilikan order dan kunci row
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT status FROM orders WHERE id_order = ? AND id_user = ? FOR UPDATE");
            $stmt->execute([$id_order, $_SESSION['id_user']]);
            $order = $stmt->fetch();

            if ($order) {
                if ($action === 'bayar' && $order['status'] === 'pending') {
                    $stmt_up = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id_order = ?");
                    $stmt_up->execute([$id_order]);
                    $_SESSION['flash_msg'] = "Pembayaran untuk Order #$id_order berhasil dikonfirmasi.";
                } elseif ($action === 'cancel' && ($order['status'] === 'pending' || $order['status'] === 'paid')) {
                    // Update status to cancel
                    $stmt_up = $pdo->prepare("UPDATE orders SET status = 'cancel' WHERE id_order = ?");
                    $stmt_up->execute([$id_order]);

                    // Restore quota
                    $stmt_od = $pdo->prepare("SELECT id_tiket, qty FROM order_detail WHERE id_order = ?");
                    $stmt_od->execute([$id_order]);
                    $details = $stmt_od->fetchAll();

                    foreach ($details as $d) {
                        $stmt_q = $pdo->prepare("UPDATE tiket SET kuota = kuota + ? WHERE id_tiket = ?");
                        $stmt_q->execute([$d['qty'], $d['id_tiket']]);
                    }
                    $_SESSION['flash_msg'] = "Order #$id_order berhasil dibatalkan.";
                }
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_msg'] = "Terjadi kesalahan: " . $e->getMessage();
        }
        
        header("Location: riwayat.php");
        exit;
    }
}

// Ambil semua transaksi milik user beserta tiket dan event
$stmt = $pdo->prepare("
    SELECT o.id_order, o.tanggal_order, o.total, o.status, o.batas_pembayaran, u.nama AS pembeli,
           e.nama_event, e.tanggal AS tanggal_event, e.gambar AS gambar_event, e.open_gate, e.close_gate, v.nama_venue,
           t.nama_tiket, t.harga, od.qty, od.subtotal,
           a.kode_tiket, a.status_checkin
    FROM orders o
    JOIN order_detail od ON o.id_order   = od.id_order
    JOIN tiket t         ON od.id_tiket  = t.id_tiket
    JOIN event e         ON t.id_event   = e.id_event
    JOIN venue v         ON e.id_venue   = v.id_venue
    JOIN users u         ON o.id_user    = u.id_user
    LEFT JOIN attendee a ON od.id_detail = a.id_detail
    WHERE o.id_user = ?
    ORDER BY o.tanggal_order DESC
");
$stmt->execute([$_SESSION['id_user']]);
$riwayat = $stmt->fetchAll();

// Grouping per order
$orders = [];
foreach ($riwayat as $row) {
    if (!isset($orders[$row['id_order']])) {
        $orders[$row['id_order']] = [
            'id_order' => $row['id_order'],
            'tanggal_order' => $row['tanggal_order'],
            'total' => $row['total'],
            'status' => $row['status'],
            'batas_pembayaran' => $row['batas_pembayaran'],
            'pembeli' => $row['pembeli'],
            'nama_event' => $row['nama_event'],
            'tanggal_event' => $row['tanggal_event'],
            'gambar_event' => $row['gambar_event'],
            'open_gate' => $row['open_gate'],
            'close_gate' => $row['close_gate'],
            'nama_venue' => $row['nama_venue'],
            'nama_tiket' => $row['nama_tiket'],
            'harga' => $row['harga'],
            'qty' => $row['qty'],
            'attendees' => []
        ];
    }
    if ($row['kode_tiket']) {
        $orders[$row['id_order']]['attendees'][] = [
            'kode_tiket' => $row['kode_tiket'],
            'status_checkin' => $row['status_checkin']
        ];
    }
}

require_once '../includes/header.php';
?>

<div class="mb-4">
    <h2>Riwayat Pesanan Saya</h2>
    <p class="text-muted">Daftar transaksi dan E-Tiket (QR Code) Anda.</p>
</div>

<?php if(isset($_SESSION['flash_msg'])): ?>
    <div class="alert alert-success py-2"><?= htmlspecialchars($_SESSION['flash_msg']) ?></div>
    <?php unset($_SESSION['flash_msg']); ?>
<?php endif; ?>

<?php if(empty($orders)): ?>
    <div class="alert alert-info">Belum ada riwayat pemesanan. Ayo cari event menarik di halaman <a href="dashboard.php">Dashboard</a>.</div>
<?php else: ?>
    <?php foreach($orders as $o): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span><strong>Order #<?= $o['id_order'] ?></strong> - <?= date('d M Y H:i', strtotime($o['tanggal_order'])) ?></span>
                <?php
                if($o['status'] == 'paid') echo '<span class="badge bg-success text-white">PAID</span>';
                elseif($o['status'] == 'pending') echo '<span class="badge bg-warning text-dark">PENDING</span>';
                else echo '<span class="badge bg-danger text-white">CANCEL</span>';
                ?>
            </div>
            <div class="card-body">
                <h5 class="card-title text-primary"><?= htmlspecialchars($o['nama_event']) ?></h5>
                <p class="mb-1"><i class="fa fa-calendar-alt"></i> <?= date('d M Y', strtotime($o['tanggal_event'])) ?></p>
                <p class="mb-3 text-muted">Tipe Tiket: <strong><?= htmlspecialchars($o['nama_tiket']) ?></strong> (<?= $o['qty'] ?>x)</p>
                <h6 class="fw-bold">Total Pembayaran: Rp <?= number_format($o['total'], 0, ',', '.') ?></h6>
                <?php if($o['status'] === 'pending'): ?>
                    <p class="text-danger small fw-bold mb-2"><i class="fa fa-clock"></i> Batas Pembayaran: <?= date('d M Y - H:i', strtotime($o['batas_pembayaran'])) ?> WIB</p>
                <?php endif; ?>
                
                <?php if($o['status'] === 'pending' || $o['status'] === 'paid'): ?>
                <div class="mt-3 d-flex gap-2">
                    <?php if($o['status'] === 'pending'): ?>
                        <form method="POST" style="display:inline-block;">
                            <input type="hidden" name="id_order" value="<?= $o['id_order'] ?>">
                            <button type="submit" name="action" value="bayar" class="btn btn-success btn-sm"><i class="fa fa-money-bill"></i> Bayar</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" style="display:inline-block;" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan tiket ini?');">
                        <input type="hidden" name="id_order" value="<?= $o['id_order'] ?>">
                        <button type="submit" name="action" value="cancel" class="btn btn-danger btn-sm"><i class="fa fa-times"></i> Cancel Tiket</button>
                    </form>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($o['attendees']) && $o['status'] == 'paid'): ?>
                    <hr>
                    <h6 class="mb-3">E-Tiket Anda (Tunjukkan QR Code ini kepada petugas):</h6>
                    <div class="row g-3">
                        <?php foreach($o['attendees'] as $idx => $att): ?>
                        <div class="col-md-6 col-lg-6 mb-4">
                            <!-- Area E-Tiket yang akan dirender jadi gambar -->
                            <?php $bgSrc = (!empty($o['gambar_event']) && $o['gambar_event'] !== 'default.jpg') ? '../assets/uploads/'.$o['gambar_event'] : 'https://via.placeholder.com/800x400/eeeeee/aaaaaa?text=Event'; ?>
                            <div id="ticket_card_<?= $att['kode_tiket'] ?>" class="border text-start shadow-sm mb-2 position-relative" style="border-radius: 12px; overflow: hidden; min-height: 280px;">
                                <!-- Pseudo Background -->
                                <img src="<?= $bgSrc ?>" crossorigin="anonymous" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0;">
                                <!-- Overlay Semi-Tembus Pandang -->
                                <div class="d-flex flex-column h-100" style="position: relative; z-index: 1; background: rgba(255, 255, 255, 0.88); width: 100%; height: 100%;">
                                    <div class="bg-primary text-white  p-3 text-center" style="opacity: 0.95;">
                                        <h5 class="fw-bold mb-0 text-truncate text-uppercase" style="letter-spacing: 1px; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);"><?= htmlspecialchars($o['nama_event']) ?></h5>
                                    </div>
                                    <div class="p-3 flex-grow-1">
                                    <div class="row align-items-center">
                                        <div class="col-8">
                                            <p class="text-muted small mb-0">Nama Pemesan</p>
                                            <p class="fw-bold mb-2"><?= htmlspecialchars($o['pembeli']) ?></p>
                                            
                                            <p class="text-muted small mb-0">Tanggal & Waktu</p>
                                            <p class="fw-bold mb-2"><?= date('d M Y', strtotime($o['tanggal_event'])) ?> 
                                                <?php if($o['open_gate']): ?>
                                                    <br><span class="text-primary mt-1 d-inline-block">Open Gate: <?= date('H:i', strtotime($o['open_gate'])) ?> WIB</span>
                                                    <?= $o['close_gate'] ? '<br><span class="text-danger">Close Gate: ' . date('H:i', strtotime($o['close_gate'])) . ' WIB</span>' : '' ?>
                                                <?php endif; ?>
                                            </p>
                                            
                                            <p class="text-muted small mb-0">Venue</p>
                                            <p class="fw-bold mb-2"><?= htmlspecialchars($o['nama_venue']) ?></p>

                                            <div class="row mt-2">
                                                <div class="col-6">
                                                    <p class="text-muted small mb-0">Kategori Tiket</p>
                                                    <p class="fw-bold mb-0 text-primary"><?= htmlspecialchars($o['nama_tiket']) ?></p>
                                                </div>
                                                <div class="col-6">
                                                    <p class="text-muted small mb-0">Harga</p>
                                                    <p class="fw-bold mb-0">Rp <?= number_format($o['harga'], 0, ',', '.') ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-4 text-center">
                                            <!-- Gambar QR Code Langsung Render -->
                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= urlencode($att['kode_tiket']) ?>" 
                                                 crossorigin="anonymous" 
                                                 alt="QR Code" 
                                                 class="border p-1 rounded bg-white shadow-sm" 
                                                 width="90" height="90">
                                        </div>
                                    </div>
                                    <hr class="my-2 border-primary" style="border-top-style: dashed; opacity: 0.2">
                                    <div class="mt-2 text-center pb-2">
                                        <span class="font-monospace fw-bold text-dark fs-5 bg-white border border-secondary px-3 py-1 rounded shadow-sm"><?= htmlspecialchars($att['kode_tiket']) ?></span>
                                    </div>
                                </div>
                                </div> <!-- End Overlay -->
                            </div>
                            
                            <!-- Tombol Ekspor PDF / Gambar -->
                            <button class="btn btn-outline-primary w-100 fw-bold" onclick="downloadTiket('<?= htmlspecialchars($att['kode_tiket']) ?>')"><i class="fa fa-download"></i> Unduh Tiket</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Library Canvas Generator -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
function downloadTiket(kode) {
    const el = document.getElementById('ticket_card_' + kode);
    // Render menjadi gambar kemudian paksa browser mengunduhnya
    // Gunakan useCORS: true agar gambar dari API pihak ketiga (QR Server) ikut terproses
    html2canvas(el, {scale: 2, backgroundColor: "#ffffff", useCORS: true}).then(canvas => {
        let link = document.createElement('a');
        link.download = 'Tiket_' + kode + '.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>

