<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

// Proses Hapus
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM tiket WHERE id_tiket = ?");
        $stmt->execute([$id]);
        $msg = "Tiket berhasil dihapus.";
    } catch(PDOException $e) {
        $err = "Gagal menghapus tiket (mungkin sudah ada transaksi).";
    }
}

// Proses Tambah / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_event = (int)$_POST['id_event'];
    $nama_tiket = trim($_POST['nama_tiket']);
    $harga = (int)$_POST['harga'];
    $kuota = (int)$_POST['kuota'];
    $id_tiket = $_POST['id_tiket'] ? (int)$_POST['id_tiket'] : 0;

    // VALIDASI KAPASITAS VENUE
    $stmt_cap = $pdo->prepare("
        SELECT v.kapasitas, 
               (SELECT IFNULL(SUM(kuota), 0) FROM tiket WHERE id_event = ? AND id_tiket != ?) AS kuota_terpakai
        FROM event e
        JOIN venue v ON e.id_venue = v.id_venue
        WHERE e.id_event = ?
    ");
    $stmt_cap->execute([$id_event, $id_tiket, $id_event]);
    $cap_info = $stmt_cap->fetch();

    if ($cap_info) {
        $max_kuota = $cap_info['kapasitas'] - $cap_info['kuota_terpakai'];
        if ($kuota > $max_kuota) {
            $err = "Gagal menyimpan! Total akumulasi kuota tiket tidak boleh melebihi sisa kapasitas venue (Sisa maksimal yang bisa diizinkan untuk event ini: $max_kuota pax).";
        } else {
            if ($id_tiket > 0) {
                $stmt = $pdo->prepare("UPDATE tiket SET id_event=?, nama_tiket=?, harga=?, kuota=? WHERE id_tiket=?");
                $stmt->execute([$id_event, $nama_tiket, $harga, $kuota, $id_tiket]);
                $msg = "Data Tiket diperbarui.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO tiket (id_event, nama_tiket, harga, kuota) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id_event, $nama_tiket, $harga, $kuota]);
                $msg = "Tiket berhasil ditambahkan.";
            }
        }
    }
}

// Data Dropdown
$events = $pdo->query("SELECT id_event, nama_event FROM event ORDER BY tanggal DESC")->fetchAll();

// List Tiket
$tikets = $pdo->query("
    SELECT t.*, e.nama_event 
    FROM tiket t 
    JOIN event e ON t.id_event = e.id_event 
    ORDER BY t.id_tiket DESC
")->fetchAll();

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2> Tiket</h2>
    <button class="btn btn-primary text-white" data-bs-toggle="modal" data-bs-target="#modalTiket" onclick="resetForm()">
        <i class="fa fa-plus"></i> Tambah Tiket
    </button>
</div>

<?php if(isset($msg)): ?>
    <div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if(isset($err)): ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th><th>Event</th><th>Kategori Tiket</th><th>Harga</th><th>Kuota</th><th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($tikets)): ?>
                    <tr><td colspan="6" class="text-center">Belum ada data tiket.</td></tr>
                    <?php endif; ?>
                    <?php foreach($tikets as $t): ?>
                    <tr>
                        <td><?= $t['id_tiket'] ?></td>
                        <td><?= htmlspecialchars($t['nama_event']) ?></td>
                        <td><?= htmlspecialchars($t['nama_tiket']) ?></td>
                        <td>Rp <?= number_format($t['harga'], 0, ',', '.') ?></td>
                        <td><?= number_format($t['kuota']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editTiket(<?= htmlspecialchars(json_encode($t)) ?>)" title="Edit"><i class="fa fa-edit"></i></button>
                            <a href="?delete=<?= $t['id_tiket'] ?>" class="btn btn-sm btn-danger text-white" onclick="return confirm('Hapus Tiket ini?')" title="Hapus"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tiket -->
<div class="modal fade" id="modalTiket" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Form Tiket</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id_tiket" id="id_tiket">
            <div class="mb-3">
                <label class="form-label">Event</label>
                <select name="id_event" id="id_event" class="form-select" required>
                    <option value="">-- Pilih Event --</option>
                    <?php foreach($events as $e): ?>
                        <option value="<?= $e['id_event'] ?>"><?= htmlspecialchars($e['nama_event']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Kategori Tiket</label>
                <input type="text" name="nama_tiket" id="nama_tiket" class="form-control" placeholder="Ketik kategori tiket bebas..." required>
            </div>
            <div class="mb-3">
                <label class="form-label">Harga (Rp)</label>
                <input type="number" name="harga" id="harga" class="form-control" min="0" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Kuota</label>
                <input type="number" name="kuota" id="kuota" class="form-control" min="1" required>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary text-white">Simpan Tiket</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editTiket(t) {
    document.getElementById('id_tiket').value = t.id_tiket;
    document.getElementById('id_event').value = t.id_event;
    document.getElementById('nama_tiket').value = t.nama_tiket;
    document.getElementById('harga').value = t.harga;
    document.getElementById('kuota').value = t.kuota;
    new bootstrap.Modal(document.getElementById('modalTiket')).show();
}
function resetForm() {
    document.getElementById('id_tiket').value = '';
    document.getElementById('id_event').value = '';
    document.getElementById('nama_tiket').value = '';
    document.getElementById('harga').value = '';
    document.getElementById('kuota').value = '';
}
</script>

<?php require_once '../includes/footer.php'; ?>

