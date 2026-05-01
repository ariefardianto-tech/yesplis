<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

// Ambil semua event untuk dropdown filter
$all_events = $pdo->query("SELECT id_event, nama_event FROM event ORDER BY tanggal DESC")->fetchAll();

$id_event = $_GET['id_event'] ?? '';

$where_orders = "";
$where_tiket = "";
$params = [];

if ($id_event) {
    // Join ekstra untuk orders jika filter event aktif
    $where_orders = " AND o.id_order IN (SELECT od2.id_order FROM order_detail od2 JOIN tiket t2 ON od2.id_tiket = t2.id_tiket WHERE t2.id_event = ?) ";
    $where_tiket = " AND e.id_event = ? ";
    $params = [$id_event];
}

// Ambil Riwayat Order beserta Kode Tiket
$sql_orders = "
    SELECT o.*, u.nama,
           (SELECT GROUP_CONCAT(a.kode_tiket SEPARATOR '<br>')
            FROM order_detail od 
            JOIN attendee a ON od.id_detail = a.id_detail 
            WHERE od.id_order = o.id_order) AS list_tiket
    FROM orders o
    JOIN users u ON o.id_user = u.id_user
    WHERE 1=1 $where_orders
    ORDER BY o.tanggal_order DESC
";
$stmt_orders = $pdo->prepare($sql_orders);
$stmt_orders->execute($id_event ? [$id_event] : []);
$orders = $stmt_orders->fetchAll();

// Ambil Statistik Penjualan
$sql_tiket = "
    SELECT e.nama_event, t.nama_tiket,
           SUM(od.qty) AS total_tiket, 
           SUM(od.subtotal) AS total_kotor,
           SUM(o.total) AS total_bersih,
           SUM(od.subtotal - o.total) AS total_diskon
    FROM event e
    JOIN tiket t         ON e.id_event  = t.id_event
    JOIN order_detail od ON t.id_tiket  = od.id_tiket
    JOIN orders o        ON od.id_order = o.id_order
    WHERE o.status = 'paid' $where_tiket
    GROUP BY e.id_event, e.nama_event, t.id_tiket, t.nama_tiket
    ORDER BY total_tiket DESC
";
$stmt_tiket = $pdo->prepare($sql_tiket);
$stmt_tiket->execute($id_event ? [$id_event] : []);
$tiket_terjual = $stmt_tiket->fetchAll();

// Nama event terpilih untuk header PDF
$nama_event_terpilih = "";
if ($id_event) {
    foreach($all_events as $ev) {
        if ($ev['id_event'] == $id_event) {
            $nama_event_terpilih = $ev['nama_event'];
        }
    }
}
$judul_laporan = $id_event ? "LAPORAN SALES - " . htmlspecialchars($nama_event_terpilih) : "LAPORAN SALES KESELURUHAN (ALL EVENTS)";

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manajemen Laporan</h2>
</div>

<!-- Filter Dropdown -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-body bg-light rounded-4">
        <form method="GET" class="d-flex align-items-end gap-3">
            <div class="flex-grow-1">
                <label class="form-label fw-bold">Pilih Event Spesifik</label>
                <select name="id_event" class="form-select border-primary">
                    <option value="">Semua Event (Global)</option>
                    <?php foreach($all_events as $ev): ?>
                        <option value="<?= $ev['id_event'] ?>" <?= $id_event == $ev['id_event'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ev['nama_event']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary fw-bold text-white px-4"><i class="fa fa-filter"></i> Tampilkan Laporan</button>
            <button type="button" onclick="exportPDF()" class="btn btn-danger text-white px-4 fw-bold shadow-sm">
                <i class="fa fa-file-pdf"></i> Unduh PDF
            </button>
        </form>
    </div>
</div>

<!-- Container khusus untuk di-render menjadi PDF -->
<div id="printArea" class="bg-white p-4 p-md-5 rounded border shadow-sm" style="color: #000;">
    <div class="text-center mb-5">
        <h3 class="fw-bold mb-2 text-uppercase" style="color: #2c3e50;"><i class="fa-solid fa-ticket"></i> YESPLIS TICKETING</h3>
        <h4 class="mb-2" style="color: #34495e;"><?= $judul_laporan ?></h4>
        <p class="small text-muted mb-0">Dicetak pada: <?= date('d F Y - H:i:s') ?> WIB</p>
        <hr class="border-2 mt-4" style="border-color: #2c3e50; opacity: 1;">
    </div>

    <!-- Ringkasan Penjualan -->
    <div class="mb-5">
        <h5 class="mb-3 fw-bold" style="color: #2c3e50;"><i class="fa fa-chart-bar"></i> Ringkasan Penjualan <?= $id_event ? 'Per Kategori Tiket' : 'Per Event' ?></h5>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="text-center" style="background-color: #34495e; color: #fff;">
                    <tr>
                        <th><?= $id_event ? 'Kategori Tiket' : 'Nama Event Acara' ?></th>
                        <th>Tiket Laku Terjual</th>
                        <th>Pendapatan Kotor (Hak Penjual)</th>
                        <th>Subsidi Voucher</th>
                        <th>Uang Masuk Sistem (Nett)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($tiket_terjual)): ?>
                        <tr><td colspan="5" class="text-center py-4">Data penjualan masih kosong untuk saat ini.</td></tr>
                    <?php else: ?>
                        <?php 
                        $grandKotor = 0;
                        $grandDiskon = 0;
                        $grandBersih = 0;
                        $grandTiket = 0;
                        foreach($tiket_terjual as $t): 
                            $grandTiket += $t['total_tiket'];
                            $grandKotor += $t['total_kotor'];
                            $grandDiskon += $t['total_diskon'];
                            $grandBersih += $t['total_bersih'];
                        ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($id_event ? $t['nama_tiket'] : $t['nama_event']) ?></td>
                            <td class="text-center"><?= number_format($t['total_tiket']) ?> Tiket</td>
                            <td class="text-end" style="color: #2980b9;">Rp <?= number_format($t['total_kotor'], 0, ',', '.') ?></td>
                            <td class="text-end" style="color: #c0392b;">- Rp <?= number_format($t['total_diskon'], 0, ',', '.') ?></td>
                            <td class="text-end fw-bold" style="color: #27ae60;">Rp <?= number_format($t['total_bersih'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr style="background-color: #ecf0f1;">
                            <td class="text-end fw-bold">Grand Total Pendapatan:</td>
                            <td class="text-center fw-bold"><?= number_format($grandTiket) ?> Tiket</td>
                            <td class="text-end fw-bold" style="color: #2980b9;">Rp <?= number_format($grandKotor, 0, ',', '.') ?></td>
                            <td class="text-end fw-bold" style="color: #c0392b;">- Rp <?= number_format($grandDiskon, 0, ',', '.') ?></td>
                            <td class="text-end fw-bold" style="color: #27ae60;">Rp <?= number_format($grandBersih, 0, ',', '.') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Data Detail Transaksi -->
    <div style="page-break-before: auto;">
        <h5 class="mb-3 fw-bold" style="color: #2c3e50;"><i class="fa fa-list"></i> Database Transaksi Pengguna</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-sm text-center align-middle" style="font-size: 0.9em;">
                <thead style="background-color: #2c3e50; color: #fff;">
                    <tr>
                        <th>#ID Transaksi</th>
                        <th>Nama Pelanggan</th>
                        <th>Metode Pembayaran</th>
                        <th>Kode Tiket (Scan)</th>
                        <th>Waktu Checkout</th>
                        <th>Total Trx</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($orders)): ?>
                        <tr><td colspan="7" class="py-3">Belum ada transaksi pembelian.</td></tr>
                    <?php else: ?>
                        <?php foreach($orders as $o): ?>
                        <tr>
                            <td class="font-monospace fw-bold">ORD-<?= $o['id_order'] ?></td>
                            <td class="text-start fw-semibold"><?= htmlspecialchars($o['nama']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($o['metode_pembayaran'] ?? 'Transfer') ?></span></td>
                            <td class="font-monospace small text-primary">
                                <?php 
                                if($o['list_tiket']) {
                                    echo $o['list_tiket'];
                                } else {
                                    echo '<span class="text-muted">Tertunda</span>';
                                }
                                ?>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($o['tanggal_order'])) ?></td>
                            <td class="text-end fw-bold">Rp <?= number_format($o['total'], 0, ',', '.') ?></td>
                            <td>
                                <?php if($o['status'] == 'paid'): ?>
                                    <span class="text-success fw-bold">PAID</span>
                                <?php elseif($o['status'] == 'pending'): ?>
                                    <span class="text-warning fw-bold">PENDING</span>
                                <?php else: ?>
                                    <span class="text-danger fw-bold">CANCELLED</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
function exportPDF() {
    var element = document.getElementById('printArea');
    var judul = "<?= $id_event ? 'Laporan_Penjualan_' . preg_replace('/[^A-Za-z0-9]/', '_', $nama_event_terpilih) : 'Laporan_Penjualan_Global' ?>";
    
    var opt = {
      margin:       0.5,
      filename:     judul + '.pdf',
      image:        { type: 'jpeg', quality: 0.98 },
      html2canvas:  { scale: 2, useCORS: true },
      jsPDF:        { unit: 'in', format: 'A4', orientation: 'landscape' }
    };
    html2pdf().set(opt).from(element).save();
}
</script>

<?php require_once '../includes/footer.php'; ?>
