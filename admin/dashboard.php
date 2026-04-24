<?php
require_once '../config/database.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$pdo = getConnection();

$totalBarang = $pdo->query("SELECT COUNT(*) FROM tb_barang")->fetchColumn();
$totalLelang = $pdo->query("SELECT COUNT(*) FROM tb_lelang")->fetchColumn();
$lelangAktif = $pdo->query("SELECT COUNT(*) FROM tb_lelang WHERE status = 'dibuka'")->fetchColumn();
$totalUser = $pdo->query("SELECT COUNT(*) FROM tb_masyarakat")->fetchColumn();
$totalBid = $pdo->query("SELECT COUNT(*) FROM history_lelang")->fetchColumn();

$recentAuctions = $pdo->query("
    SELECT l.*, b.nama_barang, m.nama_lengkap
    FROM tb_lelang l
    JOIN tb_barang b ON l.id_barang = b.id_barang
    LEFT JOIN tb_masyarakat m ON l.id_user = m.id_user
    ORDER BY l.id_lelang DESC
    LIMIT 5
")->fetchAll();

$recentBids = $pdo->query("
    SELECT h.*, b.nama_barang, m.nama_lengkap
    FROM history_lelang h
    JOIN tb_barang b ON h.id_barang = b.id_barang
    JOIN tb_masyarakat m ON h.id_user = m.id_user
    ORDER BY h.id_history DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard Admin - Lelang Online';
$isAdmin = true;
include '../includes/header.php';
?>

<div class="d-flex">

    <?php include 'sidebar.php'; ?>
    
    <div class="flex-grow-1 content-wrapper">
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Dashboard</h4>
                    <p class="text-muted mb-0">Selamat datang, <?= htmlspecialchars($_SESSION['nama_petugas']) ?>!</p>
                </div>
                <div class="text-muted">
                    <i class="bi bi-calendar"></i> <?= date('d F Y') ?>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-6 col-xl-3">
                    <div class="card stat-card h-100">
                        <div class="card-body d-flex align-items-center">
                            <div class="icon bg-primary bg-opacity-10 text-primary me-3">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-0"><?= $totalBarang ?></h3>
                                <small class="text-muted">Total Barang</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card stat-card h-100">
                        <div class="card-body d-flex align-items-center">
                            <div class="icon bg-success bg-opacity-10 text-success me-3">
                                <i class="bi bi-hammer"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-0"><?= $lelangAktif ?></h3>
                                <small class="text-muted">Lelang Aktif</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card stat-card h-100">
                        <div class="card-body d-flex align-items-center">
                            <div class="icon bg-info bg-opacity-10 text-info me-3">
                                <i class="bi bi-people"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-0"><?= $totalUser ?></h3>
                                <small class="text-muted">Pengguna</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card stat-card h-100">
                        <div class="card-body d-flex align-items-center">
                            <div class="icon bg-warning bg-opacity-10 text-warning me-3">
                                <i class="bi bi-graph-up"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-0"><?= $totalBid ?></h3>
                                <small class="text-muted">Total Bid</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0" style="border-radius: 15px;">
                        <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                            <h6 class="mb-0 fw-bold">Lelang Terbaru</h6>
                            <a href="lelang.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Barang</th>
                                            <th>Status</th>
                                            <th>Harga</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentAuctions as $auction): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($auction['nama_barang']) ?></td>
                                                <td>
                                                    <?php if ($auction['status'] === 'dibuka'): ?>
                                                        <span class="badge bg-success">Dibuka</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Ditutup</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= formatRupiah($auction['harga_akhir']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0" style="border-radius: 15px;">
                        <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                            <h6 class="mb-0 fw-bold">Penawaran Terbaru</h6>
                            <a href="history.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Penawar</th>
                                            <th>Barang</th>
                                            <th>Harga</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentBids as $bid): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($bid['nama_lengkap']) ?></td>
                                                <td><?= htmlspecialchars($bid['nama_barang']) ?></td>
                                                <td><?= formatRupiah($bid['penawaran_harga']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
