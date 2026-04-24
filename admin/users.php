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
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $telp = trim($_POST['telp'] ?? '');
        
        if (empty($nama_lengkap) || empty($username) || empty($password)) {
            $message = 'Semua field harus diisi!';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_masyarakat WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $message = 'Username sudah digunakan!';
                $messageType = 'danger';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO tb_masyarakat (nama_lengkap, username, password, telp) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$nama_lengkap, $username, $hashedPassword, $telp])) {
                    $message = 'User berhasil ditambahkan!';
                } else {
                    $message = 'Gagal menambahkan user!';
                    $messageType = 'danger';
                }
            }
        }
    } elseif ($action === 'edit') {
        $id_user = intval($_POST['id_user'] ?? 0);
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $telp = trim($_POST['telp'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_masyarakat WHERE username = ? AND id_user != ?");
        $stmt->execute([$username, $id_user]);
        if ($stmt->fetchColumn() > 0) {
            $message = 'Username sudah digunakan!';
            $messageType = 'danger';
        } else {
            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE tb_masyarakat SET nama_lengkap = ?, username = ?, password = ?, telp = ? WHERE id_user = ?");
                $stmt->execute([$nama_lengkap, $username, $hashedPassword, $telp, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE tb_masyarakat SET nama_lengkap = ?, username = ?, telp = ? WHERE id_user = ?");
                $stmt->execute([$nama_lengkap, $username, $telp, $id_user]);
            }
            $message = 'User berhasil diperbarui!';
        }
    } elseif ($action === 'delete') {
        $id_user = intval($_POST['id_user'] ?? 0);
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM history_lelang WHERE id_user = ?");
        $stmt->execute([$id_user]);
        if ($stmt->fetchColumn() > 0) {
            $message = 'User tidak dapat dihapus karena memiliki riwayat penawaran!';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("DELETE FROM tb_masyarakat WHERE id_user = ?");
            if ($stmt->execute([$id_user])) {
                $message = 'User berhasil dihapus!';
            } else {
                $message = 'Gagal menghapus user!';
                $messageType = 'danger';
            }
        }
    }
}

$users = $pdo->query("SELECT * FROM tb_masyarakat ORDER BY id_user DESC")->fetchAll();

$pageTitle = 'Kelola Pengguna - Lelang Online';
$isAdmin = true;
include '../includes/header.php';
?>

<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    
    <div class="flex-grow-1 content-wrapper">
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Kelola Pengguna</h4>
                    <p class="text-muted mb-0">Kelola data pengguna (masyarakat)</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-plus-lg"></i> Tambah User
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
                                    <th>Nama Lengkap</th>
                                    <th>Username</th>
                                    <th>Telepon</th>
                                    <th class="pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Tidak ada data user</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td class="ps-4"><?= $user['id_user'] ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($user['nama_lengkap']) ?></td>
                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                            <td><?= htmlspecialchars($user['telp']) ?></td>
                                            <td class="pe-4">
                                                <button class="btn btn-sm btn-outline-primary me-1" onclick="editUser(<?= htmlspecialchars(json_encode($user)) ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?= $user['id_user'] ?>, '<?= htmlspecialchars($user['nama_lengkap']) ?>')">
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
                    <h5 class="modal-title"><i class="bi bi-plus-lg"></i> Tambah User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" required>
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
                        <label class="form-label">Telepon</label>
                        <input type="text" class="form-control" name="telp">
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

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id_user" id="edit_id_user">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" id="edit_nama_lengkap" required>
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
                        <label class="form-label">Telepon</label>
                        <input type="text" class="form-control" name="telp" id="edit_telp">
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
                <input type="hidden" name="id_user" id="delete_id_user">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="bi bi-trash"></i> Hapus User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus user <strong id="delete_nama_user"></strong>?</p>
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
function editUser(user) {
    document.getElementById('edit_id_user').value = user.id_user;
    document.getElementById('edit_nama_lengkap').value = user.nama_lengkap;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_telp').value = user.telp;
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function deleteUser(id, nama) {
    document.getElementById('delete_id_user').value = id;
    document.getElementById('delete_nama_user').textContent = nama;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
