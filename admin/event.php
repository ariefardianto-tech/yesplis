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
        $pdo->beginTransaction();
        // Hapus tiket terkait (cascade delete manual)
        $stmt_tiket = $pdo->prepare("DELETE FROM tiket WHERE id_event = ?");
        $stmt_tiket->execute([$id]);

        $stmt = $pdo->prepare("DELETE FROM event WHERE id_event = ?");
        $stmt->execute([$id]);
        $pdo->commit();
        $msg = "Event beserta tiketnya berhasil dihapus.";
    } catch(PDOException $e) {
        $pdo->rollBack();
        $err = "Gagal menghapus event (mungkin sedang digunakan).";
    }
}

// Proses Tambah / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_event']);
    $tanggal = $_POST['tanggal'];
    $id_venue = (int)$_POST['id_venue'];
    $id_event = $_POST['id_event'] ?? null;
    $open_gate = !empty($_POST['open_gate']) ? $_POST['open_gate'] : null;
    $close_gate = !empty($_POST['close_gate']) ? $_POST['close_gate'] : null;
    $gambar = null;

    // Handle Upload Foto Event
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['banner']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION));
        // Validasi ekstensi
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $filename = uniqid('evt_') . '.' . $ext;
            if (move_uploaded_file($tmp, '../assets/uploads/' . $filename)) {
                $gambar = $filename;
            }
        }
    }

    if ($id_event) {
        if ($gambar) {
            $stmt = $pdo->prepare("UPDATE event SET nama_event=?, tanggal=?, id_venue=?, gambar=?, open_gate=?, close_gate=? WHERE id_event=?");
            $stmt->execute([$nama, $tanggal, $id_venue, $gambar, $open_gate, $close_gate, $id_event]);
        } else {
            $stmt = $pdo->prepare("UPDATE event SET nama_event=?, tanggal=?, id_venue=?, open_gate=?, close_gate=? WHERE id_event=?");
            $stmt->execute([$nama, $tanggal, $id_venue, $open_gate, $close_gate, $id_event]);
        }
        $msg = "Data Event diperbarui.";
    } else {
        $imgParam = $gambar ? $gambar : 'default.jpg';
        $stmt = $pdo->prepare("INSERT INTO event (nama_event, tanggal, id_venue, gambar, open_gate, close_gate) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $tanggal, $id_venue, $imgParam, $open_gate, $close_gate]);
        $msg = "Event berhasil ditambahkan.";
    }
}

// Data untuk dropdown
$venues = $pdo->query("SELECT id_venue, nama_venue FROM venue")->fetchAll();

// Data event
$events = $pdo->query("
    SELECT e.id_event, e.nama_event, e.tanggal, e.open_gate, e.close_gate, v.nama_venue, e.id_venue, e.gambar,
           (SELECT COUNT(*) FROM tiket WHERE id_event = e.id_event) AS jumlah_tiket
    FROM event e
    JOIN venue v ON e.id_venue = v.id_venue
    ORDER BY e.tanggal DESC
")->fetchAll();

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2> Event</h2>
    <button class="btn btn-primary text-white" data-bs-toggle="modal" data-bs-target="#modalEvent" onclick="resetForm()">
        <i class="fa fa-plus"></i> Tambah Event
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
                        <th>ID</th><th>Banner</th><th>Nama Event</th><th>Tanggal</th><th>Venue</th><th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($events)): ?>
                    <tr><td colspan="6" class="text-center">Belum ada data event.</td></tr>
                    <?php endif; ?>
                    <?php foreach($events as $e): ?>
                    <tr>
                        <td><?= $e['id_event'] ?></td>
                        <td>
                            <?php if(!empty($e['gambar']) && $e['gambar'] !== 'default.jpg'): ?>
                                <img src="../assets/uploads/<?= htmlspecialchars($e['gambar']) ?>" alt="Banner" style="height: 40px; width: 40px; object-fit: cover;" class="rounded">
                            <?php else: ?>
                                <span class="badge bg-secondary">No img</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($e['nama_event']) ?></td>
                        <td><?= date('d M Y', strtotime($e['tanggal'])) ?></td>
                        <td><?= htmlspecialchars($e['nama_venue']) ?></td>
                        <td>
                            <?php 
                                $confirmMsg = $e['jumlah_tiket'] > 0 
                                    ? "Event ini memiliki {$e['jumlah_tiket']} tiket. Semua tiket akan ikut terhapus. Lanjutkan?" 
                                    : "Hapus Event ini?";
                            ?>
                            <button class="btn btn-sm btn-warning" onclick="editEvent(<?= htmlspecialchars(json_encode($e)) ?>)" title="Edit"><i class="fa fa-edit"></i></button>
                            <a href="?delete=<?= $e['id_event'] ?>" class="btn btn-sm btn-danger text-white" onclick="return confirm('<?= htmlspecialchars($confirmMsg) ?>')" title="Hapus"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Event -->
<div class="modal fade" id="modalEvent" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title">Form Event</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id_event" id="id_event">
            <div class="mb-3">
                <label class="form-label">Nama Event</label>
                <input type="text" name="nama_event" id="nama_event" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Tanggal Event</label>
                <input type="date" name="tanggal" id="tanggal" class="form-control" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Open Gate (Opsional)</label>
                    <input type="time" name="open_gate" id="open_gate" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Close Gate (Opsional)</label>
                    <input type="time" name="close_gate" id="close_gate" class="form-control">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Venue</label>
                <select name="id_venue" id="id_venue" class="form-select" required>
                    <option value="">-- Pilih Venue --</option>
                    <?php foreach($venues as $v): ?>
                        <option value="<?= $v['id_venue'] ?>"><?= htmlspecialchars($v['nama_venue']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Upload Banner/Foto (Opsional)</label>
                <input type="file" name="banner" id="banner" class="form-control" accept="image/*">
                <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto event.</small>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary text-white">Simpan Event</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editEvent(e) {
    document.getElementById('id_event').value = e.id_event;
    document.getElementById('nama_event').value = e.nama_event;
    document.getElementById('tanggal').value = e.tanggal;
    document.getElementById('id_venue').value = e.id_venue;
    document.getElementById('open_gate').value = e.open_gate || '';
    document.getElementById('close_gate').value = e.close_gate || '';
    new bootstrap.Modal(document.getElementById('modalEvent')).show();
}
function resetForm() {
    document.getElementById('id_event').value = '';
    document.getElementById('nama_event').value = '';
    document.getElementById('tanggal').value = '';
    document.getElementById('id_venue').value = '';
    document.getElementById('open_gate').value = '';
    document.getElementById('close_gate').value = '';
}
</script>

<?php require_once '../includes/footer.php'; ?>

