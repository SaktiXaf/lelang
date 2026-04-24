<?php
require_once 'config/database.php';

$pdo = getConnection();

$stmt = $pdo->query("
    SELECT l.*, b.nama_barang, b.harga_awal, b.deskripsi_barang, b.foto
    FROM tb_lelang l
    JOIN tb_barang b ON l.id_barang = b.id_barang
    WHERE l.status = 'dibuka'
    ORDER BY l.tgl_lelang DESC
    LIMIT 6
");
$openAuctions = $stmt->fetchAll();

$statsBarang = $pdo->query("SELECT COUNT(*) FROM tb_barang")->fetchColumn();
$statsLelang = $pdo->query("SELECT COUNT(*) FROM tb_lelang WHERE status = 'dibuka'")->fetchColumn();
$statsUser = $pdo->query("SELECT COUNT(*) FROM tb_masyarakat")->fetchColumn();

$pageTitle = 'Beranda - Lelang Online';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<section class="hero-section text-center">
    <div class="container">
        <h1 class="display-4 fw-bold mb-4">
            <i class="bi bi-hammer"></i> Lelang Online
        </h1>
        <p class="lead mb-4">Platform lelang online terpercaya dengan sistem yang aman dan transparan</p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="lelang.php" class="btn btn-light btn-lg px-4">
                <i class="bi bi-search"></i> Lihat Lelang
            </a>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-outline-light btn-lg px-4">
                    <i class="bi bi-person-plus"></i> Daftar Sekarang
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="icon bg-primary bg-opacity-10 text-primary me-4">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div>
                            <h2 class="fw-bold mb-0"><?= $statsBarang ?></h2>
                            <p class="text-muted mb-0">Total Barang</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="icon bg-success bg-opacity-10 text-success me-4">
                            <i class="bi bi-hammer"></i>
                        </div>
                        <div>
                            <h2 class="fw-bold mb-0"><?= $statsLelang ?></h2>
                            <p class="text-muted mb-0">Lelang Aktif</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="icon bg-info bg-opacity-10 text-info me-4">
                            <i class="bi bi-people"></i>
                        </div>
                        <div>
                            <h2 class="fw-bold mb-0"><?= $statsUser ?></h2>
                            <p class="text-muted mb-0">Pengguna Terdaftar</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Lelang Aktif</h2>
            <p class="text-muted">Ikuti lelang dan dapatkan barang impian Anda</p>
        </div>
        
        <?php if (empty($openAuctions)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                <p class="text-muted mt-3">Belum ada lelang yang dibuka saat ini</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($openAuctions as $auction): ?>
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
                                    <span class="badge bg-success badge-status">Dibuka</span>
                                </div>
                                <p class="card-text text-muted small"><?= htmlspecialchars($auction['deskripsi_barang']) ?></p>
                                <div class="mb-3">
                                    <small class="text-muted">Harga Awal:</small>
                                    <div class="price-tag"><?= formatRupiah($auction['harga_awal']) ?></div>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">Harga Tertinggi:</small>
                                    <div class="fw-bold text-success"><?= formatRupiah($auction['harga_akhir']) ?></div>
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
            
            <div class="text-center mt-5">
                <a href="lelang.php" class="btn btn-primary-custom btn-lg">
                    Lihat Semua Lelang <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Cara Kerja</h2>
            <p class="text-muted">Ikuti langkah mudah untuk mengikuti lelang</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 100px; height: 100px;">
                    <i class="bi bi-person-plus text-primary" style="font-size: 2.5rem;"></i>
                </div>
                <h5>1. Daftar Akun</h5>
                <p class="text-muted">Buat akun gratis untuk mulai mengikuti lelang</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 100px; height: 100px;">
                    <i class="bi bi-search text-success" style="font-size: 2.5rem;"></i>
                </div>
                <h5>2. Pilih Barang</h5>
                <p class="text-muted">Cari dan pilih barang yang ingin Anda ikuti lelangnya</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 100px; height: 100px;">
                    <i class="bi bi-hammer text-warning" style="font-size: 2.5rem;"></i>
                </div>
                <h5>3. Ajukan Penawaran</h5>
                <p class="text-muted">Ajukan penawaran harga terbaik Anda</p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
