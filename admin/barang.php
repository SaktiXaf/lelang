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
        $nama_barang = trim($_POST['nama_barang'] ?? '');
        $tgl = $_POST['tgl'] ?? date('Y-m-d');
        $harga_awal = intval($_POST['harga_awal'] ?? 0);
        $deskripsi = trim($_POST['deskripsi_barang'] ?? '');
        $foto = '';
        
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $targetPath)) {
                $foto = $filename;
            }
        }
        
        if (empty($nama_barang) || $harga_awal <= 0) {
            $message = 'Nama barang dan harga awal harus diisi!';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("INSERT INTO tb_barang (nama_barang, tgl, harga_awal, deskripsi_barang, foto) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$nama_barang, $tgl, $harga_awal, $deskripsi, $foto])) {
                $message = 'Barang berhasil ditambahkan!';
            } else {
                $message = 'Gagal menambahkan barang!';
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'edit') {
        $id_barang = intval($_POST['id_barang'] ?? 0);
        $nama_barang = trim($_POST['nama_barang'] ?? '');
        $tgl = $_POST['tgl'] ?? date('Y-m-d');
        $harga_awal = intval($_POST['harga_awal'] ?? 0);
        $deskripsi = trim($_POST['deskripsi_barang'] ?? '');
        
        $stmt = $pdo->prepare("SELECT foto FROM tb_barang WHERE id_barang = ?");
        $stmt->execute([$id_barang]);
        $existing = $stmt->fetch();
        $foto = $existing['foto'] ?? '';
        
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $targetPath)) {
                if ($foto && file_exists($uploadDir . $foto)) {
                    unlink($uploadDir . $foto);
                }
                $foto = $filename;
            }
        }
        
        $stmt = $pdo->prepare("UPDATE tb_barang SET nama_barang = ?, tgl = ?, harga_awal = ?, deskripsi_barang = ?, foto = ? WHERE id_barang = ?");
        if ($stmt->execute([$nama_barang, $tgl, $harga_awal, $deskripsi, $foto, $id_barang])) {
            $message = 'Barang berhasil diperbarui!';
        } else {
            $message = 'Gagal memperbarui barang!';
            $messageType = 'danger';
        }
    } elseif ($action === 'delete') {
        $id_barang = intval($_POST['id_barang'] ?? 0);
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_lelang WHERE id_barang = ?");
        $stmt->execute([$id_barang]);
        if ($stmt->fetchColumn() > 0) {
            $message = 'Barang tidak dapat dihapus karena sudah digunakan dalam lelang!';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("SELECT foto FROM tb_barang WHERE id_barang = ?");
            $stmt->execute([$id_barang]);
            $existing = $stmt->fetch();
            
            $stmt = $pdo->prepare("DELETE FROM tb_barang WHERE id_barang = ?");
            if ($stmt->execute([$id_barang])) {
                if ($existing['foto'] && file_exists('../uploads/' . $existing['foto'])) {
                    unlink('../uploads/' . $existing['foto']);
                }
                $message = 'Barang berhasil dihapus!';
            } else {
                $message = 'Gagal menghapus barang!';
                $messageType = 'danger';
            }
        }
    }
}

$barangs = $pdo->query("SELECT * FROM tb_barang ORDER BY id_barang DESC")->fetchAll();

$pageTitle = 'Kelola Barang - Lelang Online';
$isAdmin = true;
include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    
    <div class="flex-grow-1 content-wrapper">
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Kelola Barang</h4>
                    <p class="text-muted mb-0">Kelola data barang lelang</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-plus-lg"></i> Tambah Barang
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
                                    <th>Foto</th>
                                    <th>Nama Barang</th>
                                    <th>Tanggal</th>
                                    <th>Harga Awal</th>
                                    <th>Deskripsi</th>
                                    <th class="pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($barangs)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">Tidak ada data barang</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($barangs as $barang): ?>
                                        <tr>
                                            <td class="ps-4"><?= $barang['id_barang'] ?></td>
                                            <td>
                                                <?php if ($barang['foto']): ?>
                                                    <img src="../uploads/<?= htmlspecialchars($barang['foto']) ?>" width="50" height="50" style="object-fit: cover; border-radius: 8px;">
                                                <?php else: ?>
                                                    <div class="bg-secondary d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; border-radius: 8px;">
                                                        <i class="bi bi-image text-white"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold"><?= htmlspecialchars($barang['nama_barang']) ?></td>
                                            <td><?= date('d M Y', strtotime($barang['tgl'])) ?></td>
                                            <td><?= formatRupiah($barang['harga_awal']) ?></td>
                                            <td><?= htmlspecialchars(substr($barang['deskripsi_barang'], 0, 30)) ?>...</td>
                                            <td class="pe-4">
                                                <button class="btn btn-sm btn-outline-primary me-1" onclick="editBarang(<?= htmlspecialchars(json_encode($barang)) ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteBarang(<?= $barang['id_barang'] ?>, '<?= htmlspecialchars($barang['nama_barang']) ?>')">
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
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-lg"></i> Tambah Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" class="form-control" name="nama_barang" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" class="form-control" name="tgl" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga Awal</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" name="harga_awal" min="1" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi_barang" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Foto</label>
                        <input type="file" class="form-control" name="foto" accept="image/*">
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
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id_barang" id="edit_id_barang">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" class="form-control" name="nama_barang" id="edit_nama_barang" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" class="form-control" name="tgl" id="edit_tgl" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga Awal</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" name="harga_awal" id="edit_harga_awal" min="1" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi_barang" id="edit_deskripsi_barang" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Foto (kosongkan jika tidak ingin mengubah)</label>
                        <input type="file" class="form-control" name="foto" accept="image/*">
                        <div id="edit_foto_preview" class="mt-2"></div>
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
                <input type="hidden" name="id_barang" id="delete_id_barang">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="bi bi-trash"></i> Hapus Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus barang <strong id="delete_nama_barang"></strong>?</p>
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
function editBarang(barang) {
    document.getElementById('edit_id_barang').value = barang.id_barang;
    document.getElementById('edit_nama_barang').value = barang.nama_barang;
    document.getElementById('edit_tgl').value = barang.tgl;
    document.getElementById('edit_harga_awal').value = barang.harga_awal;
    document.getElementById('edit_deskripsi_barang').value = barang.deskripsi_barang;
    
    if (barang.foto) {
        document.getElementById('edit_foto_preview').innerHTML = '<img src="../uploads/' + barang.foto + '" width="100" class="rounded">';
    } else {
        document.getElementById('edit_foto_preview').innerHTML = '';
    }
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function deleteBarang(id, nama) {
    document.getElementById('delete_id_barang').value = id;
    document.getElementById('delete_nama_barang').textContent = nama;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
