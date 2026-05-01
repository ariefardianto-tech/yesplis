<?php
session_start();
// Jika user sudah login, arahkan langsung ke dashboard masing-masing
if (isset($_SESSION['id_user'])) {
    if ($_SESSION['role'] === 'admin') header("Location: admin/dashboard.php");
    elseif ($_SESSION['role'] === 'petugas') header("Location: petugas/checkin.php");
    else header("Location: user/dashboard.php");
    exit;
}

require_once 'config/db.php';

// Menarik data event minimal kuota yang akan datang
$stmt = $pdo->query("
    SELECT e.*, v.nama_venue, v.alamat AS lokasi
    FROM event e
    JOIN venue v ON e.id_venue = v.id_venue
    WHERE e.tanggal >= CURDATE()
    ORDER BY e.tanggal ASC
    LIMIT 6
");
$events = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<!-- Hero Section Minimalis -->
<div class="text-center py-5 mb-5 border-bottom">
    <h1 class="display-5 fw-bold mb-3">Temukan & Beli Tiket Event<br>Favoritmu di YESPLIS.</h1>
    <p class="lead text-muted mb-4">Lebih dari sekadar tiket. Temukan pengalaman baru di sekitarmu.</p>
    
    <div class="mx-auto" style="max-width: 600px;">
        <form action="user/event.php" method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-lg border" placeholder="Cari event atau venue...">
            <select name="lokasi" class="form-select form-select-lg border w-auto">
                <option value="">Semua Lokasi</option>
                <option value="Jakarta">Jakarta</option>
                <option value="Bandung">Bandung</option>
                <option value="Surabaya">Surabaya</option>
                <option value="Yogyakarta">Yogyakarta</option>
                <option value="Bali">Bali</option>
            </select>
            <button type="submit" class="btn btn-primary text-white btn-lg px-4">Cari</button>
        </form>
    </div>
</div>

<!-- Lates Event Section Minimalis -->
<div class="d-flex justify-content-between align-items-end mb-4 mt-5">
    <div>
        <h4 class="fw-bold mb-1">Sedang Trending</h4>
        <p class="text-muted mb-0 small">Event terpopuler minggu ini.</p>
    </div>
    <a href="user/dashboard.php" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
</div>

<div class="row g-4 mb-5">
    <?php if(empty($events)): ?>
        <div class="col-12 py-5 text-center text-muted border rounded bg-light">
            <i class="fa fa-box-open mb-3 fs-2"></i>
            <h6>Belum Ada Event</h6>
            <span class="small">Pantau terus pembaruan dari tim kami.</span>
        </div>
    <?php else: ?>
        <?php foreach($events as $e): ?>
        <div class="col-xl-3 col-lg-4 col-md-6">
            <div class="card h-100 border shadow-sm text-decoration-none" style="cursor: pointer;" onclick="window.location.href='user/event.php?id=<?= $e['id_event'] ?>'">
                <?php $imgSrc = (!empty($e['gambar']) && $e['gambar'] !== 'default.jpg') ? 'assets/uploads/'.$e['gambar'] : 'https://picsum.photos/seed/'.md5($e['nama_event']).'/400/300'; ?>
                <img src="<?= $imgSrc ?>" alt="Event Cover" class="card-img-top" style="height: 180px; object-fit: cover;">
                
                <div class="card-body">
                    <small class="text-primary fw-semibold d-block mb-1">
                        <?= date('D, d M Y', strtotime($e['tanggal'])) ?>
                        <?php if($e['open_gate']): ?>
                            <br>&bull; Open Gate: <?= date('H:i', strtotime($e['open_gate'])) ?>
                            <?= $e['close_gate'] ? ' &bull; Close: ' . date('H:i', strtotime($e['close_gate'])) : '' ?>
                        <?php endif; ?>
                    </small>
                    <h6 class="card-title fw-bold text-truncate mb-2" title="<?= htmlspecialchars($e['nama_event']) ?>">
                        <?= htmlspecialchars($e['nama_event']) ?>
                    </h6>
                    <p class="card-text text-muted small mb-3">
                        <i class="fa fa-map-marker-alt me-1"></i> <?= htmlspecialchars($e['nama_venue']) ?>, <?= htmlspecialchars($e['lokasi']) ?>
                    </p>
                </div>
                <div class="card-footer bg-transparent border-top py-3 d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Harga Mulai</span>
                    <span class="fw-bold">IDR 50.000</span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>

