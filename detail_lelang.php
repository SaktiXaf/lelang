<?php
require_once 'config/database.php';

$pdo = getConnection();

$id_lelang = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT l.*, b.nama_barang, b.harga_awal, b.deskripsi_barang, b.foto, b.tgl as tgl_barang,
    m.nama_lengkap as pemenang
    FROM tb_lelang l
    JOIN tb_barang b ON l.id_barang = b.id_barang
    LEFT JOIN tb_masyarakat m ON l.id_user = m.id_user
    WHERE l.id_lelang = ?
");
$stmt->execute([$id_lelang]);
$auction = $stmt->fetch();

if (!$auction) {
    redirect('lelang.php');
}

$stmt = $pdo->prepare("
    SELECT h.*, m.nama_lengkap
    FROM history_lelang h
    JOIN tb_masyarakat m ON h.id_user = m.id_user
    WHERE h.id_lelang = ?
    ORDER BY h.penawaran_harga DESC
");
$stmt->execute([$id_lelang]);
$bidHistory = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isUser()) {
    $penawaran = intval($_POST['penawaran'] ?? 0);
    
    if ($auction['status'] !== 'dibuka') {
        $error = 'Lelang ini sudah ditutup!';
    } elseif ($penawaran <= $auction['harga_akhir']) {
        $error = 'Penawaran harus lebih tinggi dari harga saat ini (' . formatRupiah($auction['harga_akhir']) . ')!';
    } elseif ($penawaran <= $auction['harga_awal']) {
        $error = 'Penawaran harus lebih tinggi dari harga awal!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO history_lelang (id_lelang, id_barang, id_user, penawaran_harga) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_lelang, $auction['id_barang'], $_SESSION['user_id'], $penawaran]);
        
        $stmt = $pdo->prepare("UPDATE tb_lelang SET harga_akhir = ?, id_user = ? WHERE id_lelang = ?");
        $stmt->execute([$penawaran, $_SESSION['user_id'], $id_lelang]);
        
        $success = 'Penawaran berhasil diajukan!';
        
        redirect("detail_lelang.php?id=$id_lelang&success=1");
    }
}

if (isset($_GET['success'])) {
    $success = 'Penawaran berhasil diajukan!';
}

$pageTitle = $auction['nama_barang'] . ' - Lelang Online';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
            <li class="breadcrumb-item"><a href="lelang.php">Lelang</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($auction['nama_barang']) ?></li>
        </ol>
    </nav>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="row g-0">
                    <div class="col-md-5">
                        <?php if ($auction['foto']): ?>
                            <img src="uploads/<?= htmlspecialchars($auction['foto']) ?>" class="img-fluid rounded-start h-100" style="object-fit: cover;" alt="<?= htmlspecialchars($auction['nama_barang']) ?>">
                        <?php else: ?>
                            <div class="bg-secondary d-flex align-items-center justify-content-center h-100 rounded-start" style="min-height: 300px;">
                                <i class="bi bi-image text-white" style="font-size: 4rem;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-7">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h3 class="card-title mb-0"><?= htmlspecialchars($auction['nama_barang']) ?></h3>
                                <?php if ($auction['status'] === 'dibuka'): ?>
                                    <span class="badge bg-success badge-status">Dibuka</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary badge-status">Ditutup</span>
                                <?php endif; ?>
                            </div>
                            
                            <p class="text-muted"><?= htmlspecialchars($auction['deskripsi_barang']) ?></p>
                            
                            <hr>
                            
                            <div class="row mb-3">
                                <div class="col-6">
                                    <small class="text-muted d-block">Harga Awal</small>
                                    <span class="fw-bold"><?= formatRupiah($auction['harga_awal']) ?></span>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Tanggal Lelang</small>
                                    <span class="fw-bold"><?= date('d M Y', strtotime($auction['tgl_lelang'])) ?></span>
                                </div>
                            </div>
                            
                            <div class="bg-light p-3 rounded mb-3">
                                <small class="text-muted d-block">Harga Tertinggi Saat Ini</small>
                                <span class="price-tag"><?= formatRupiah($auction['harga_akhir']) ?></span>
                                <?php if ($auction['pemenang']): ?>
                                    <small class="text-muted d-block mt-1">
                                        oleh: <?= htmlspecialchars($auction['pemenang']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($auction['status'] === 'ditutup'): ?>
                                <div class="alert alert-warning mb-0">
                                    <i class="bi bi-info-circle"></i> Lelang ini sudah ditutup.
                                    <?php if ($auction['pemenang']): ?>
                                        Pemenang: <strong><?= htmlspecialchars($auction['pemenang']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card shadow-sm border-0 mt-4" style="border-radius: 15px;">
                <div class="card-header bg-transparent border-0 pt-4 px-4">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Riwayat Penawaran</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <?php if (empty($bidHistory)): ?>
                        <p class="text-muted text-center py-3">Belum ada penawaran</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama</th>
                                        <th>Penawaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bidHistory as $index => $bid): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td>
                                                <?= htmlspecialchars($bid['nama_lengkap']) ?>
                                                <?php if ($index === 0): ?>
                                                    <span class="badge bg-warning text-dark ms-2">Tertinggi</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold"><?= formatRupiah($bid['penawaran_harga']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sticky-top" style="border-radius: 15px; top: 20px;">
                <div class="card-body p-4">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-hammer"></i> Ajukan Penawaran
                    </h5>
                    
                    <?php if (!isLoggedIn()): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-lock" style="font-size: 3rem; color: #ccc;"></i>
                            <p class="text-muted mt-3">Silakan login untuk mengajukan penawaran</p>
                            <a href="login.php" class="btn btn-primary">
                                <i class="bi bi-box-arrow-in-right"></i> Login
                            </a>
                        </div>
                    <?php elseif (isAdmin()): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Admin tidak dapat mengikuti lelang.
                        </div>
                    <?php elseif ($auction['status'] === 'ditutup'): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-lock"></i> Lelang ini sudah ditutup.
                        </div>
                    <?php else: ?>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Harga Minimal</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" class="form-control" value="<?= number_format($auction['harga_akhir'] + 1, 0, ',', '.') ?>" readonly>
                                </div>
                                <small class="text-muted">Penawaran harus lebih tinggi dari harga saat ini</small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="penawaran" class="form-label">Penawaran Anda</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control" id="penawaran" name="penawaran" 
                                           min="<?= $auction['harga_akhir'] + 1 ?>" 
                                           placeholder="Masukkan penawaran" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-bid w-100">
                                <i class="bi bi-hammer"></i> Ajukan Penawaran
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
