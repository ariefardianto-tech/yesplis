<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

// Daftar Event yang akan datang
$events = $pdo->query("
    SELECT e.*, v.nama_venue 
    FROM event e 
    JOIN venue v ON e.id_venue = v.id_venue 
    WHERE e.tanggal >= CURDATE() 
    ORDER BY e.tanggal ASC
")->fetchAll();

require_once '../includes/header.php';
?>

<div class="mb-4 text-center">
    <h2>Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?>!</h2>
    <p class="text-muted">Temukan event menarik dan amankan tiketmu sekarang juga.</p>
</div>

<div class="row g-4">
    <?php if(empty($events)): ?>
        <div class="col-12"><div class="alert alert-info text-center">Belum ada event yang tersedia saat ini.</div></div>
    <?php else: ?>
        <?php foreach($events as $e): ?>
        <div class="col-md-4">
            <div class="card h-100 card-hover shadow-sm border-0">
                <?php $imgSrc = (!empty($e['gambar']) && $e['gambar'] !== 'default.jpg') ? '../assets/uploads/'.$e['gambar'] : 'https://via.placeholder.com/600x400/0d6efd/ffffff?text='.urlencode($e['nama_event']); ?>
                <div style="height: 160px; background-image: url('<?= $imgSrc ?>'); background-size: cover; background-position: center;" class="rounded-top position-relative">
                    <div class="position-absolute bottom-0 start-0 w-100 p-2" style="background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);">
                        <h6 class=" mb-0 text-truncate px-2 fw-bold" title="<?= htmlspecialchars($e['nama_event']) ?>">
                            <?= htmlspecialchars($e['nama_event']) ?>
                        </h6>
                    </div>
                </div>
                <div class="card-body d-flex flex-column pt-3">
                    <p class="text-muted mb-2">
                        <i class="fa fa-calendar-alt"></i> <?= date('d M Y', strtotime($e['tanggal'])) ?>
                        <?php if($e['open_gate']): ?>
                            <br><i class="fa fa-clock"></i> Open Gate: <?= date('H:i', strtotime($e['open_gate'])) ?>
                            <?= $e['close_gate'] ? '<br><i class="fa fa-door-closed"></i> Close: ' . date('H:i', strtotime($e['close_gate'])) : '' ?>
                        <?php endif; ?>
                    </p>
                    <p class="text-muted mb-4"><i class="fa fa-map-marker-alt"></i> <?= htmlspecialchars($e['nama_venue']) ?></p>
                    <div class="mt-auto">
                        <a href="event.php?id=<?= $e['id_event'] ?>" class="btn btn-outline-primary w-100">Lihat Tiket</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

