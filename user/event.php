<?php
session_start();
require_once '../config/db.php';
require_once '../config/db.php';

$id_event = $_GET['id'] ?? null;
if (!$id_event) { header('Location: dashboard.php'); exit; }

$stmt = $pdo->prepare("SELECT e.*, v.nama_venue, v.alamat FROM event e JOIN venue v ON e.id_venue = v.id_venue WHERE e.id_event = ?");
$stmt->execute([$id_event]);
$event = $stmt->fetch();

if (!$event) { header('Location: dashboard.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM tiket WHERE id_event = ?");
$stmt->execute([$id_event]);
$tikets = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="mb-4">
    <a href="dashboard.php" class="btn btn-sm btn-outline-primary mb-4 rounded-pill px-3"><i class="fa fa-arrow-left"></i> Kembali ke Dashboard</a>
    
    <div class="card border bg-body mb-4 border-0 overflow-hidden">
        <div class="row g-0">
            <?php 
            $imgSrc = (!empty($event['gambar']) && $event['gambar'] !== 'default.jpg') ? '../assets/uploads/'.$event['gambar'] : 'https://picsum.photos/seed/'.md5($event['nama_event']).'/800/800'; 
            ?>
            <div class="col-md-4 d-flex align-items-center justify-content-center" style="background: var(--theme-bg); min-height: 250px; position: relative;">
                <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background-image: url('<?= $imgSrc ?>'); background-size: cover; background-position: center; filter: blur(25px); opacity: 0.5; z-index: 0;"></div>
                <img src="<?= $imgSrc ?>" class="img-fluid shadow-sm" style="max-height: 350px; object-fit: contain; position: relative; z-index: 1;">
            </div>
            <div class="col-md-8">
                <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-center h-100" style="background: var(--theme-card);">
                    <h1 class="fw-bold text-primary mb-3"><?= htmlspecialchars($event['nama_event']) ?></h1>
                    <div class="mt-2">
                        <h5 class="text-secondary mb-3"><i class="fa fa-calendar-alt text-warning me-2"></i> 
                            <strong>
                                <?= date('d M Y', strtotime($event['tanggal'])) ?>
                                <?php if($event['open_gate']): ?>
                                    &bull; Open Gate: <?= date('H:i', strtotime($event['open_gate'])) ?> 
                                    <?= $event['close_gate'] ? '| Close Gate: ' . date('H:i', strtotime($event['close_gate'])) : '' ?> WIB
                                <?php endif; ?>
                            </strong>
                        </h5>
                        <h6 class="text-secondary mb-0 lh-base"><i class="fa fa-map-marker-alt text-danger me-2"></i> <strong><?= htmlspecialchars($event['nama_venue']) ?></strong><br><small class="ms-4 text-muted"><?= htmlspecialchars($event['alamat']) ?></small></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        <h4 class="mb-3">Pilih Tiket</h4>
    </div>
    <?php if(empty($tikets)): ?>
        <div class="col-12"><div class="alert alert-warning">Mohon maaf, tiket untuk event ini sudah habis terjual (Sold Out).</div></div>
    <?php else: ?>
        <?php foreach($tikets as $t): ?>
        <div class="col-md-6">
            <div class="card border bg-body border-0 mb-3 border-start border-primary border-5" style="border-left-color: var(--primary-neon) !important;">
                <div class="card-body d-flex justify-content-between align-items-center p-4">
                    <div>
                        <h5 class="card-title fw-bold text-primary mb-2"><?= htmlspecialchars($t['nama_tiket']) ?></h5>
                        <p class="mb-1 fw-bold fs-4 text-body">Rp <?= number_format($t['harga'], 0, ',', '.') ?></p>
                        <?php if($t['kuota'] > 0): ?>
                            <span class="badge" style="background: rgba(40,167,69,0.2); color: #28a745;">Tersedia</span>
                        <?php else: ?>
                            <span class="badge" style="background: rgba(220,53,69,0.2); color: #dc3545;">Habis</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if($t['kuota'] > 0): ?>
                            <a href="pesan.php?id_tiket=<?= $t['id_tiket'] ?>" class="btn btn-primary text-white px-4">Pesan</a>
                        <?php else: ?>
                            <button class="btn btn-secondary px-4" disabled>Habis</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

