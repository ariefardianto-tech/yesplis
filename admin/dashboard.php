<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../config/db.php';

// Tugas 19: Dashboard Admin
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
$totalUser = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$totalOrder = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT SUM(total) FROM orders WHERE status = 'paid'");
$totalPendapatan = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) FROM event");
$totalEvent = $stmt->fetchColumn();

// Data untuk Chart Tiket Terjual
$stmt = $pdo->query("
    SELECT e.nama_event, SUM(od.qty) AS total_tiket
    FROM event e
    JOIN tiket t ON e.id_event = t.id_event
    JOIN order_detail od ON t.id_tiket = od.id_tiket
    JOIN orders o ON od.id_order = o.id_order
    WHERE o.status = 'paid'
    GROUP BY e.id_event
");
$labels = [];
$data = [];
while ($row = $stmt->fetch()) {
    $labels[] = $row['nama_event'];
    $data[] = (int)$row['total_tiket'];
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Dashboard Admin</h2>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white  h-100 card-hover shadow">
            <div class="card-body">
                <h6 class="card-title"><i class="fa fa-users"></i> Total User</h6>
                <h3 class="mb-0"><?= number_format($totalUser) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white  h-100 card-hover shadow">
            <div class="card-body">
                <h6 class="card-title"><i class="fa fa-shopping-cart"></i> Total Order</h6>
                <h3 class="mb-0"><?= number_format($totalOrder) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark h-100 card-hover shadow">
            <div class="card-body">
                <h6 class="card-title"><i class="fa fa-wallet"></i> Pendapatan</h6>
                <h3 class="mb-0">Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-dark h-100 card-hover shadow">
            <div class="card-body">
                <h6 class="card-title"><i class="fa fa-calendar-alt"></i> Total Event</h6>
                <h3 class="mb-0"><?= number_format($totalEvent) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Grafik Tiket Terjual</h5>
                <canvas id="chartTiket"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const ctx = document.getElementById('chartTiket');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($labels) ?>,
      datasets: [{
        label: 'Tiket Terjual',
        data: <?= json_encode($data) ?>,
        backgroundColor: 'rgba(37, 99, 235, 0.7)'
      }]
    }
  });
</script>

<?php require_once '../includes/footer.php'; ?>

