<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

// Proses Update Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_voucher = strtoupper(trim($_POST['kode_voucher']));
    $potongan = (int)$_POST['potongan'];
    $kuota = (int)$_POST['kuota'];
    $status = $_POST['status'];
    $id_voucher = $_POST['id_voucher'] ?? null;

    if ($id_voucher) {
        $stmt = $pdo->prepare("UPDATE voucher SET kode_voucher=?, potongan=?, kuota=?, status=? WHERE id_voucher=?");
        $stmt->execute([$kode_voucher, $potongan, $kuota, $status, $id_voucher]);
        $msg = "Voucher diperbarui.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO voucher (kode_voucher, potongan, kuota, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([$kode_voucher, $potongan, $kuota, $status]);
            $msg = "Voucher ditambahkan.";
        } catch(PDOException $e) {
            $err = "Gagal (kemungkinan kode voucher sudah ada).";
        }
    }
}

$vouchers = $pdo->query("SELECT * FROM voucher ORDER BY id_voucher DESC")->fetchAll();
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Voucher</h2>
    <button class="btn btn-primary text-white" data-bs-toggle="modal" data-bs-target="#modalVoucher" onclick="resetForm()">
        <i class="fa fa-plus"></i> Tambah Voucher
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
                        <th>ID</th><th>Kode</th><th>Potongan</th><th>Kuota</th><th>Status</th><th width="100">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($vouchers)): ?>
                    <tr><td colspan="6" class="text-center">Belum ada data voucher.</td></tr>
                    <?php endif; ?>
                    <?php foreach($vouchers as $v): ?>
                    <tr>
                        <td><?= $v['id_voucher'] ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($v['kode_voucher']) ?></span></td>
                        <td>Rp <?= number_format($v['potongan'], 0, ',', '.') ?></td>
                        <td><?= number_format($v['kuota']) ?></td>
                        <td>
                            <?php if($v['status'] == 'aktif'): ?>
                                <span class="badge bg-success text-white">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-danger text-white">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editVoucher(<?= htmlspecialchars(json_encode($v)) ?>)" title="Edit"><i class="fa fa-edit"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Voucher -->
<div class="modal fade" id="modalVoucher" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Form Voucher</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id_voucher" id="id_voucher">
            <div class="mb-3">
                <label class="form-label">Kode Voucher</label>
                <input type="text" name="kode_voucher" id="kode_voucher" class="form-control" required style="text-transform: uppercase">
            </div>
            <div class="mb-3">
                <label class="form-label">Potongan Harga (Rp)</label>
                <input type="number" name="potongan" id="potongan" class="form-control" min="0" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Kuota Penggunaan</label>
                <input type="number" name="kuota" id="kuota" class="form-control" min="1" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" id="status" class="form-select" required>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary text-white">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editVoucher(v) {
    document.getElementById('id_voucher').value = v.id_voucher;
    document.getElementById('kode_voucher').value = v.kode_voucher;
    document.getElementById('potongan').value = v.potongan;
    document.getElementById('kuota').value = v.kuota;
    document.getElementById('status').value = v.status;
    new bootstrap.Modal(document.getElementById('modalVoucher')).show();
}
function resetForm() {
    document.getElementById('id_voucher').value = '';
    document.getElementById('kode_voucher').value = '';
    document.getElementById('potongan').value = '';
    document.getElementById('kuota').value = '';
    document.getElementById('status').value = 'aktif';
}
</script>

<?php require_once '../includes/footer.php'; ?>

