<?php
require_once '../config/database.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$pdo = getConnection();

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $id_barang = intval($_POST['id_barang'] ?? 0);
        $tgl_lelang = $_POST['tgl_lelang'] ?? date('Y-m-d');
        $status = $_POST['status'] ?? 'dibuka';
        
        $stmt = $pdo->prepare("SELECT harga_awal FROM tb_barang WHERE id_barang = ?");
        $stmt->execute([$id_barang]);
        $barang = $stmt->fetch();
        
        if (!$barang) {
            $message = 'Barang tidak ditemukan!';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_lelang WHERE id_barang = ? AND status = 'dibuka'");
            $stmt->execute([$id_barang]);
            if ($stmt->fetchColumn() > 0) {
                $message = 'Barang ini sudah memiliki lelang yang sedang dibuka!';
                $messageType = 'danger';
            } else {
                $stmt = $pdo->prepare("INSERT INTO tb_lelang (id_barang, tgl_lelang, harga_akhir, id_user, id_petugas, status) VALUES (?, ?, ?, 1, ?, ?)");
                if ($stmt->execute([$id_barang, $tgl_lelang, $barang['harga_awal'], $_SESSION['petugas_id'], $status])) {
                    $message = 'Lelang berhasil ditambahkan!';
                } else {
                    $message = 'Gagal menambahkan lelang!';
                    $messageType = 'danger';
                }
            }
        }
    } elseif ($action === 'edit') {
        $id_lelang = intval($_POST['id_lelang'] ?? 0);
        $tgl_lelang = $_POST['tgl_lelang'] ?? date('Y-m-d');
        $status = $_POST['status'] ?? 'dibuka';
        
        $stmt = $pdo->prepare("UPDATE tb_lelang SET tgl_lelang = ?, status = ? WHERE id_lelang = ?");
        if ($stmt->execute([$tgl_lelang, $status, $id_lelang])) {
            $message = 'Lelang berhasil diperbarui!';
        } else {
            $message = 'Gagal memperbarui lelang!';
            $messageType = 'danger';
        }
    } elseif ($action === 'delete') {
        $id_lelang = intval($_POST['id_lelang'] ?? 0);
        
        // Delete related history first
        $stmt = $pdo->prepare("DELETE FROM history_lelang WHERE id_lelang = ?");
        $stmt->execute([$id_lelang]);
        
        $stmt = $pdo->prepare("DELETE FROM tb_lelang WHERE id_lelang = ?");
        if ($stmt->execute([$id_lelang])) {
            $message = 'Lelang berhasil dihapus!';
        } else {
            $message = 'Gagal menghapus lelang!';
            $messageType = 'danger';
        }
    }
}

$lelangs = $pdo->query("
    SELECT l.*, b.nama_barang, b.harga_awal, m.nama_lengkap as pemenang
    FROM tb_lelang l
    JOIN tb_barang b ON l.id_barang = b.id_barang
    LEFT JOIN tb_masyarakat m ON l.id_user = m.id_user
    ORDER BY l.id_lelang DESC
")->fetchAll();

$availableBarangs = $pdo->query("SELECT * FROM tb_barang ORDER BY nama_barang")->fetchAll();

$pageTitle = 'Kelola Lelang - Lelang Online';
$isAdmin = true;
include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    
    <div class="flex-grow-1 content-wrapper">
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Kelola Lelang</h4>
                    <p class="text-muted mb-0">Kelola data lelang</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-plus-lg"></i> Tambah Lelang
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-custom">
                                <tr>
                                    <th class="ps-4">ID</th>
                                    <th>Nama Barang</th>
                                    <th>Tanggal Lelang</th>
                                    <th>Harga Awal</th>
                                    <th>Harga Akhir</th>
                                    <th>Penawar Tertinggi</th>
                                    <th>Status</th>
                                    <th class="pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($lelangs)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">Tidak ada data lelang</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($lelangs as $lelang): ?>
                                        <tr>
                                            <td class="ps-4"><?= $lelang['id_lelang'] ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($lelang['nama_barang']) ?></td>
                                            <td><?= date('d M Y', strtotime($lelang['tgl_lelang'])) ?></td>
                                            <td><?= formatRupiah($lelang['harga_awal']) ?></td>
                                            <td class="text-success fw-bold"><?= formatRupiah($lelang['harga_akhir']) ?></td>
                                            <td><?= $lelang['pemenang'] ? htmlspecialchars($lelang['pemenang']) : '-' ?></td>
                                            <td>
                                                <?php if ($lelang['status'] === 'dibuka'): ?>
                                                    <span class="badge bg-success">Dibuka</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Ditutup</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="pe-4">
                                                <a href="../detail_lelang.php?id=<?= $lelang['id_lelang'] ?>" class="btn btn-sm btn-outline-info me-1" target="_blank">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-primary me-1" onclick="editLelang(<?= htmlspecialchars(json_encode($lelang)) ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteLelang(<?= $lelang['id_lelang'] ?>, '<?= htmlspecialchars($lelang['nama_barang']) ?>')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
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

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-lg"></i> Tambah Lelang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih Barang</label>
                        <select class="form-select" name="id_barang" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach ($availableBarangs as $barang): ?>
                                <option value="<?= $barang['id_barang'] ?>">
                                    <?= htmlspecialchars($barang['nama_barang']) ?> - <?= formatRupiah($barang['harga_awal']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Lelang</label>
                        <input type="date" class="form-control" name="tgl_lelang" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="dibuka">Dibuka</option>
                            <option value="ditutup">Ditutup</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id_lelang" id="edit_id_lelang">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Lelang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" class="form-control" id="edit_nama_barang" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Lelang</label>
                        <input type="date" class="form-control" name="tgl_lelang" id="edit_tgl_lelang" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="edit_status" required>
                            <option value="dibuka">Dibuka</option>
                            <option value="ditutup">Ditutup</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id_lelang" id="delete_id_lelang">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="bi bi-trash"></i> Hapus Lelang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus lelang untuk barang <strong id="delete_nama_barang"></strong>?</p>
                    <p class="text-muted small">Semua riwayat penawaran juga akan dihapus.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editLelang(lelang) {
    document.getElementById('edit_id_lelang').value = lelang.id_lelang;
    document.getElementById('edit_nama_barang').value = lelang.nama_barang;
    document.getElementById('edit_tgl_lelang').value = lelang.tgl_lelang;
    document.getElementById('edit_status').value = lelang.status;
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function deleteLelang(id, nama) {
    document.getElementById('delete_id_lelang').value = id;
    document.getElementById('delete_nama_barang').textContent = nama;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
