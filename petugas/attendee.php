<?php
session_start();
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] !== 'petugas' && $_SESSION['role'] !== 'admin')) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

// Ambil semua data attendee
$stmt = $pdo->prepare("
    SELECT a.*, e.nama_event, t.nama_tiket, u.nama AS pembeli
    FROM attendee a
    JOIN order_detail od ON a.id_detail = od.id_detail
    JOIN orders o ON od.id_order = o.id_order
    JOIN users u ON o.id_user = u.id_user
    JOIN tiket t ON od.id_tiket = t.id_tiket
    JOIN event e ON t.id_event = e.id_event
    ORDER BY e.tanggal DESC, a.id_attendee DESC
");
$stmt->execute();
$attendees = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Data Kehadiran (Attendees)</h2>
</div>

<div class="row mb-3">
    <div class="col-md-3">
        <select id="filterStatus" class="form-select fw-bold" onchange="filterTable()">
            <option value="ALL">Semua Status</option>
            <option value="SUDAH">Sudah Check-in</option>
            <option value="BELUM">Belum Check-in</option>
        </select>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0" id="tableAttendee">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th>Kode Tiket</th>
                        <th>Nama Pembeli</th>
                        <th>Event</th>
                        <th>Tiket</th>
                        <th>Status Check-in</th>
                        <th>Waktu Check-in</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($attendees)): ?>
                    <tr><td colspan="7" class="text-center py-3">Belum ada data attendee terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach($attendees as $idx => $a): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td class="font-monospace fw-bold text-primary"><?= htmlspecialchars($a['kode_tiket']) ?></td>
                            <td><?= htmlspecialchars($a['pembeli']) ?></td>
                            <td><?= htmlspecialchars($a['nama_event']) ?></td>
                            <td><?= htmlspecialchars($a['nama_tiket']) ?></td>
                            <td>
                                <?php if($a['status_checkin'] == 'sudah'): ?>
                                    <span class="badge bg-success text-white py-2 px-3"><i class="fa fa-check"></i> Sudah</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary py-2 px-3">Belum</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= $a['waktu_checkin'] ? date('d/m/Y H:i', strtotime($a['waktu_checkin'])) : '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function filterTable() {
    let filter = document.getElementById("filterStatus").value;
    let trs = document.querySelectorAll("#tableAttendee tbody tr");
    
    trs.forEach(tr => {
        let td = tr.querySelector("td:nth-child(6) span");
        if (!td) return; // Baris kosong / tidak ada data
        
        let text = td.innerText.toUpperCase();
        if (filter === "ALL" || text.includes(filter)) {
            tr.style.display = "";
        } else {
            tr.style.display = "none";
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>

