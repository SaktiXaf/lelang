<?php
require_once '../config/database.php';

if (!isUser()) {
    redirect('../login.php');
}

$pdo = getConnection();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM history_lelang WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$totalBids = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM tb_lelang l
    WHERE l.id_user = ? AND l.status = 'ditutup'
");
$stmt->execute([$_SESSION['user_id']]);
$wonAuctions = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM tb_lelang l
    WHERE l.id_user = ? AND l.status = 'dibuka'
");
$stmt->execute([$_SESSION['user_id']]);
$activeBids = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT h.*, b.nama_barang, l.status as lelang_status
    FROM history_lelang h
    JOIN tb_barang b ON h.id_barang = b.id_barang
    JOIN tb_lelang l ON h.id_lelang = l.id_lelang
    WHERE h.id_user = ?
    ORDER BY h.id_history DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recentBids = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT l.*, b.nama_barang, b.foto
    FROM tb_lelang l
    JOIN tb_barang b ON l.id_barang = b.id_barang
    WHERE l.id_user = ? AND l.status = 'dibuka'
    ORDER BY l.id_lelang DESC
    LIMIT 3
");
$stmt->execute([$_SESSION['user_id']]);
$winningAuctions = $stmt->fetchAll();

$pageTitle = 'Dashboard - Lelang Online';
include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Dashboard</h4>
            <p class="text-muted mb-0">Selamat datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</p>
        </div>
        <a href="../lelang.php" class="btn btn-primary">
            <i class="bi bi-hammer"></i> Ikuti Lelang
        </a>
    </div>
    
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="icon bg-primary bg-opacity-10 text-primary me-3">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?= $totalBids ?></h3>
                        <small class="text-muted">Total Penawaran</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="icon bg-warning bg-opacity-10 text-warning me-3">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?= $activeBids ?></h3>
                        <small class="text-muted">Lelang Aktif (Tertinggi)</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="icon bg-success bg-opacity-10 text-success me-3">
                        <i class="bi bi-trophy"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?= $wonAuctions ?></h3>
                        <small class="text-muted">Lelang Dimenangkan</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-star text-warning"></i> Anda Penawar Tertinggi</h6>
                </div>
                <div class="card-body px-4 pb-4">
                    <?php if (empty($winningAuctions)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                            <p class="text-muted mt-2 mb-0">Belum ada lelang aktif</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($winningAuctions as $auction): ?>
                            <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                <?php if ($auction['foto']): ?>
                                    <img src="../uploads/<?= htmlspecialchars($auction['foto']) ?>" width="60" height="60" style="object-fit: cover; border-radius: 10px;" class="me-3">
                                <?php else: ?>
                                    <div class="bg-secondary d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; border-radius: 10px;">
                                        <i class="bi bi-image text-white"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?= htmlspecialchars($auction['nama_barang']) ?></h6>
                                    <span class="text-success fw-bold"><?= formatRupiah($auction['harga_akhir']) ?></span>
                                </div>
                                <a href="../detail_lelang.php?id=<?= $auction['id_lelang'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history"></i> Penawaran Terbaru</h6>
                    <a href="history.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="card-body px-4 pb-4">
                    <?php if (empty($recentBids)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                            <p class="text-muted mt-2 mb-0">Belum ada penawaran</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Barang</th>
                                        <th>Penawaran</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentBids as $bid): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($bid['nama_barang']) ?></td>
                                            <td class="fw-bold"><?= formatRupiah($bid['penawaran_harga']) ?></td>
                                            <td>
                                                <?php if ($bid['lelang_status'] === 'dibuka'): ?>
                                                    <span class="badge bg-success">Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Selesai</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
