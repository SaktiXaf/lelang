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
        $nama_petugas = trim($_POST['nama_petugas'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $id_level = intval($_POST['id_level'] ?? 1);
        
        if (empty($nama_petugas) || empty($username) || empty($password)) {
            $message = 'Semua field harus diisi!';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_petugas WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $message = 'Username sudah digunakan!';
                $messageType = 'danger';
            } else {
                $stmt = $pdo->prepare("INSERT INTO tb_petugas (nama_petugas, username, password, id_level) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$nama_petugas, $username, $password, $id_level])) {
                    $message = 'Petugas berhasil ditambahkan!';
                } else {
                    $message = 'Gagal menambahkan petugas!';
                    $messageType = 'danger';
                }
            }
        }
    } elseif ($action === 'edit') {
        $id_petugas = intval($_POST['id_petugas'] ?? 0);
        $nama_petugas = trim($_POST['nama_petugas'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $id_level = intval($_POST['id_level'] ?? 1);
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_petugas WHERE username = ? AND id_petugas != ?");
        $stmt->execute([$username, $id_petugas]);
        if ($stmt->fetchColumn() > 0) {
            $message = 'Username sudah digunakan!';
            $messageType = 'danger';
        } else {
            if (!empty($password)) {
                $stmt = $pdo->prepare("UPDATE tb_petugas SET nama_petugas = ?, username = ?, password = ?, id_level = ? WHERE id_petugas = ?");
                $stmt->execute([$nama_petugas, $username, $password, $id_level, $id_petugas]);
            } else {
                $stmt = $pdo->prepare("UPDATE tb_petugas SET nama_petugas = ?, username = ?, id_level = ? WHERE id_petugas = ?");
                $stmt->execute([$nama_petugas, $username, $id_level, $id_petugas]);
            }
            $message = 'Petugas berhasil diperbarui!';
        }
    } elseif ($action === 'delete') {
        $id_petugas = intval($_POST['id_petugas'] ?? 0);
        
        if ($id_petugas == $_SESSION['petugas_id']) {
            $message = 'Anda tidak dapat menghapus akun sendiri!';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("DELETE FROM tb_petugas WHERE id_petugas = ?");
            if ($stmt->execute([$id_petugas])) {
                $message = 'Petugas berhasil dihapus!';
            } else {
                $message = 'Gagal menghapus petugas!';
                $messageType = 'danger';
            }
        }
    }
}

$petugases = $pdo->query("SELECT * FROM tb_petugas ORDER BY id_petugas DESC")->fetchAll();

$pageTitle = 'Kelola Petugas - Lelang Online';
$isAdmin = true;
include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    
    <div class="flex-grow-1 content-wrapper">
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Kelola Petugas</h4>
                    <p class="text-muted mb-0">Kelola data petugas dan administrator</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-plus-lg"></i> Tambah Petugas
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
                                    <th>Nama Petugas</th>
                                    <th>Username</th>
                                    <th>Level</th>
                                    <th class="pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($petugases)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Tidak ada data petugas</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($petugases as $petugas): ?>
                                        <tr>
                                            <td class="ps-4"><?= $petugas['id_petugas'] ?></td>
                                            <td class="fw-bold">
                                                <?= htmlspecialchars($petugas['nama_petugas']) ?>
                                                <?php if ($petugas['id_petugas'] == $_SESSION['petugas_id']): ?>
                                                    <span class="badge bg-info ms-2">Anda</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($petugas['username']) ?></td>
                                            <td>
                                                <?php if ($petugas['id_level'] == 1): ?>
                                                    <span class="badge bg-primary">Administrator</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Petugas</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="pe-4">
                                                <button class="btn btn-sm btn-outline-primary me-1" onclick="editPetugas(<?= htmlspecialchars(json_encode($petugas)) ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ($petugas['id_petugas'] != $_SESSION['petugas_id']): ?>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="deletePetugas(<?= $petugas['id_petugas'] ?>, '<?= htmlspecialchars($petugas['nama_petugas']) ?>')">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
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
                    <h5 class="modal-title"><i class="bi bi-plus-lg"></i> Tambah Petugas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Petugas</label>
                        <input type="text" class="form-control" name="nama_petugas" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Level</label>
                        <select class="form-select" name="id_level" required>
                            <option value="1">Administrator</option>
                            <option value="2">Petugas</option>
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
                <input type="hidden" name="id_petugas" id="edit_id_petugas">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Petugas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Petugas</label>
                        <input type="text" class="form-control" name="nama_petugas" id="edit_nama_petugas" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" id="edit_username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password (kosongkan jika tidak ingin mengubah)</label>
                        <input type="password" class="form-control" name="password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Level</label>
                        <select class="form-select" name="id_level" id="edit_id_level" required>
                            <option value="1">Administrator</option>
                            <option value="2">Petugas</option>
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
                <input type="hidden" name="id_petugas" id="delete_id_petugas">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="bi bi-trash"></i> Hapus Petugas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus petugas <strong id="delete_nama_petugas"></strong>?</p>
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
function editPetugas(petugas) {
    document.getElementById('edit_id_petugas').value = petugas.id_petugas;
    document.getElementById('edit_nama_petugas').value = petugas.nama_petugas;
    document.getElementById('edit_username').value = petugas.username;
    document.getElementById('edit_id_level').value = petugas.id_level;
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function deletePetugas(id, nama) {
    document.getElementById('delete_id_petugas').value = id;
    document.getElementById('delete_nama_petugas').textContent = nama;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
