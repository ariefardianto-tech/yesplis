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
    
    // Cek apakah digunakan event aktif
    $stmt_check = $pdo->prepare("SELECT nama_event FROM event WHERE id_venue = ? AND tanggal >= CURDATE() LIMIT 1");
    $stmt_check->execute([$id]);
    $event_aktif = $stmt_check->fetchColumn();

    if ($event_aktif) {
        $err = "Venue tidak dapat dihapus karena sedang digunakan oleh event " . htmlspecialchars($event_aktif) . ".";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM venue WHERE id_venue = ?");
            $stmt->execute([$id]);
            $msg = "Venue berhasil dihapus.";
        } catch(PDOException $e) {
            $err = "Gagal menghapus venue (mungkin sedang digunakan oleh event lain).";
        }
    }
}

// Proses Tambah / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_venue']);
    $alamat = trim($_POST['alamat']);
    $kapasitas = (int)$_POST['kapasitas'];
    $id_venue = $_POST['id_venue'] ?? null;

    if ($id_venue) {
        $stmt = $pdo->prepare("UPDATE venue SET nama_venue=?, alamat=?, kapasitas=? WHERE id_venue=?");
        $stmt->execute([$nama, $alamat, $kapasitas, $id_venue]);
        $msg = "Data Venue diperbarui.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO venue (nama_venue, alamat, kapasitas) VALUES (?, ?, ?)");
        $stmt->execute([$nama, $alamat, $kapasitas]);
        $msg = "Data Venue berhasil ditambahkan.";
    }
}

$venues = $pdo->query("SELECT * FROM venue ORDER BY id_venue DESC")->fetchAll();
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Venue</h2>
    <button class="btn btn-primary text-white" data-bs-toggle="modal" data-bs-target="#modalVenue" onclick="resetForm()">
        <i class="fa fa-plus"></i> Tambah Venue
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
                        <th>ID</th><th>Nama Venue</th><th>Alamat</th><th>Kapasitas</th><th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($venues)): ?>
                    <tr><td colspan="5" class="text-center">Belum ada data venue.</td></tr>
                    <?php endif; ?>
                    <?php foreach($venues as $v): ?>
                    <tr>
                        <td><?= $v['id_venue'] ?></td>
                        <td><?= htmlspecialchars($v['nama_venue']) ?></td>
                        <td><?= htmlspecialchars($v['alamat']) ?></td>
                        <td><?= number_format($v['kapasitas']) ?> pax</td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editVenue(<?= htmlspecialchars(json_encode($v)) ?>)" title="Edit"><i class="fa fa-edit"></i></button>
                            <a href="?delete=<?= $v['id_venue'] ?>" class="btn btn-sm btn-danger text-white" onclick="return confirm('Hapus venue ini?')" title="Hapus"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Venue -->
<div class="modal fade" id="modalVenue" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Form Venue</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id_venue" id="id_venue">
            <div class="mb-3">
                <label class="form-label">Nama Venue</label>
                <input type="text" name="nama_venue" id="nama_venue" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Alamat Lengkap</label>
                <textarea name="alamat" id="alamat" class="form-control" rows="3" required></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Kapasitas Maksimal</label>
                <input type="number" name="kapasitas" id="kapasitas" class="form-control" min="1" required>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary text-white">Simpan Venue</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editVenue(v) {
    document.getElementById('id_venue').value = v.id_venue;
    document.getElementById('nama_venue').value = v.nama_venue;
    document.getElementById('alamat').value = v.alamat;
    document.getElementById('kapasitas').value = v.kapasitas;
    new bootstrap.Modal(document.getElementById('modalVenue')).show();
}
function resetForm() {
    document.getElementById('id_venue').value = '';
    document.getElementById('nama_venue').value = '';
    document.getElementById('alamat').value = '';
    document.getElementById('kapasitas').value = '';
}
</script>

<?php require_once '../includes/footer.php'; ?>

