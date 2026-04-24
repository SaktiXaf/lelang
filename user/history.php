<?php
require_once '../config/database.php';

if (!isUser()) {
    redirect('../login.php');
}

$pdo = getConnection();

$stmt = $pdo->prepare("
    SELECT h.*, b.nama_barang, b.foto, l.status as lelang_status, l.harga_akhir, l.id_user as pemenang_id
    FROM history_lelang h
    JOIN tb_barang b ON h.id_barang = b.id_barang
    JOIN tb_lelang l ON h.id_lelang = l.id_lelang
    WHERE h.id_user = ?
    ORDER BY h.id_history DESC
");
$stmt->execute([$_SESSION['user_id']]);
$histories = $stmt->fetchAll();

$pageTitle = 'Riwayat Penawaran - Lelang Online';
include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Riwayat Penawaran</h4>
            <p class="text-muted mb-0">Semua penawaran yang Anda ajukan</p>
        </div>
        <a href="../lelang.php" class="btn btn-primary">
            <i class="bi bi-hammer"></i> Ikuti Lelang
        </a>
    </div>
    
    <div class="card shadow-sm border-0" style="border-radius: 15px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead style="background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white;">
                        <tr>
                            <th class="ps-4">Barang</th>
                            <th>Penawaran Anda</th>
                            <th>Harga Tertinggi</th>
                            <th>Status Lelang</th>
                            <th>Hasil</th>
                            <th class="pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($histories)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-0">Anda belum pernah mengajukan penawaran</p>
                                    <a href="../lelang.php" class="btn btn-primary mt-3">Ikuti Lelang Sekarang</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($histories as $history): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <?php if ($history['foto']): ?>
                                                <img src="../uploads/<?= htmlspecialchars($history['foto']) ?>" width="40" height="40" style="object-fit: cover; border-radius: 8px;" class="me-2">
                                            <?php else: ?>
                                                <div class="bg-secondary d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px; border-radius: 8px;">
                                                    <i class="bi bi-image text-white small"></i>
                                                </div>
                                            <?php endif; ?>
                                            <span class="fw-bold"><?= htmlspecialchars($history['nama_barang']) ?></span>
                                        </div>
                                    </td>
                                    <td class="fw-bold"><?= formatRupiah($history['penawaran_harga']) ?></td>
                                    <td class="text-success"><?= formatRupiah($history['harga_akhir']) ?></td>
                                    <td>
                                        <?php if ($history['lelang_status'] === 'dibuka'): ?>
                                            <span class="badge bg-success">Dibuka</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Ditutup</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($history['lelang_status'] === 'ditutup'): ?>
                                            <?php if ($history['pemenang_id'] == $_SESSION['user_id'] && $history['penawaran_harga'] == $history['harga_akhir']): ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-trophy"></i> Menang</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Kalah</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php if ($history['pemenang_id'] == $_SESSION['user_id']): ?>
                                                <span class="badge bg-info">Tertinggi</span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-dark">Terlewati</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4">
                                        <a href="../detail_lelang.php?id=<?= $history['id_lelang'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
