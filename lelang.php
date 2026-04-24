<?php
require_once 'config/database.php';

$pdo = getConnection();

$status = $_GET['status'] ?? 'all';

$sql = "
    SELECT l.*, b.nama_barang, b.harga_awal, b.deskripsi_barang, b.foto
    FROM tb_lelang l
    JOIN tb_barang b ON l.id_barang = b.id_barang
";

if ($status === 'dibuka') {
    $sql .= " WHERE l.status = 'dibuka'";
} elseif ($status === 'ditutup') {
    $sql .= " WHERE l.status = 'ditutup'";
}

$sql .= " ORDER BY l.tgl_lelang DESC";

$stmt = $pdo->query($sql);
$auctions = $stmt->fetchAll();

$pageTitle = 'Daftar Lelang - Lelang Online';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Daftar Lelang</h2>
            <p class="text-muted mb-0">Temukan barang lelang yang Anda inginkan</p>
        </div>
    </div>
    
    <ul class="nav nav-pills mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $status === 'all' ? 'active' : '' ?>" href="?status=all">
                <i class="bi bi-grid"></i> Semua
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $status === 'dibuka' ? 'active' : '' ?>" href="?status=dibuka">
                <i class="bi bi-unlock"></i> Dibuka
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $status === 'ditutup' ? 'active' : '' ?>" href="?status=ditutup">
                <i class="bi bi-lock"></i> Ditutup
            </a>
        </li>
    </ul>
    
    <?php if (empty($auctions)): ?>
        <div class="text-center py-5">
            <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
            <p class="text-muted mt-3">Tidak ada lelang yang ditemukan</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($auctions as $auction): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card card-barang h-100">
                        <?php if ($auction['foto']): ?>
                            <img src="uploads/<?= htmlspecialchars($auction['foto']) ?>" class="card-img-top" alt="<?= htmlspecialchars($auction['nama_barang']) ?>">
                        <?php else: ?>
                            <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="bi bi-image text-white" style="font-size: 3rem;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0"><?= htmlspecialchars($auction['nama_barang']) ?></h5>
                                <?php if ($auction['status'] === 'dibuka'): ?>
                                    <span class="badge bg-success badge-status">Dibuka</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary badge-status">Ditutup</span>
                                <?php endif; ?>
                            </div>
                            <p class="card-text text-muted small"><?= htmlspecialchars($auction['deskripsi_barang']) ?></p>
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted">Harga Awal:</small>
                                    <div class="fw-bold"><?= formatRupiah($auction['harga_awal']) ?></div>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted">Harga Tertinggi:</small>
                                    <div class="fw-bold text-success"><?= formatRupiah($auction['harga_akhir']) ?></div>
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> <?= date('d M Y', strtotime($auction['tgl_lelang'])) ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-0 pb-3">
                            <a href="detail_lelang.php?id=<?= $auction['id_lelang'] ?>" class="btn btn-bid w-100">
                                <i class="bi bi-eye"></i> Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
