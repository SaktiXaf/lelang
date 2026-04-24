<?php
require_once '../config/database.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$pdo = getConnection();

$histories = $pdo->query("
    SELECT h.*, b.nama_barang, m.nama_lengkap, l.status as lelang_status
    FROM history_lelang h
    JOIN tb_barang b ON h.id_barang = b.id_barang
    JOIN tb_masyarakat m ON h.id_user = m.id_user
    JOIN tb_lelang l ON h.id_lelang = l.id_lelang
    ORDER BY h.id_history DESC
")->fetchAll();

$pageTitle = 'History Lelang - Lelang Online';
$isAdmin = true;
include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    
    <div class="flex-grow-1 content-wrapper">
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">History Lelang</h4>
                    <p class="text-muted mb-0">Riwayat semua penawaran</p>
                </div>
            </div>
            
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-custom">
                                <tr>
                                    <th class="ps-4">ID</th>
                                    <th>Nama Barang</th>
                                    <th>Penawar</th>
                                    <th>Penawaran</th>
                                    <th>Status Lelang</th>
                                    <th class="pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($histories)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Tidak ada data history</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($histories as $history): ?>
                                        <tr>
                                            <td class="ps-4"><?= $history['id_history'] ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($history['nama_barang']) ?></td>
                                            <td><?= htmlspecialchars($history['nama_lengkap']) ?></td>
                                            <td class="text-success fw-bold"><?= formatRupiah($history['penawaran_harga']) ?></td>
                                            <td>
                                                <?php if ($history['lelang_status'] === 'dibuka'): ?>
                                                    <span class="badge bg-success">Dibuka</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Ditutup</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="pe-4">
                                                <a href="../detail_lelang.php?id=<?= $history['id_lelang'] ?>" class="btn btn-sm btn-outline-info" target="_blank">
                                                    <i class="bi bi-eye"></i> Lihat Lelang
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
    </div>
</div>

<?php include '../includes/footer.php'; ?>
