<?php
require_once 'config/database.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        $pdo = getConnection();
        $loggedIn = false;
        
        // Cek di tabel petugas (admin) terlebih dahulu
        $stmt = $pdo->prepare("SELECT * FROM tb_petugas WHERE username = ?");
        $stmt->execute([$username]);
        $petugas = $stmt->fetch();
        
        if ($petugas && $password === $petugas['password']) {
            $_SESSION['petugas_id'] = $petugas['id_petugas'];
            $_SESSION['nama_petugas'] = $petugas['nama_petugas'];
            $_SESSION['id_level'] = $petugas['id_level'];
            redirect('admin/dashboard.php');
            $loggedIn = true;
        }
        
        // Jika bukan admin, cek di tabel masyarakat
        if (!$loggedIn) {
            $stmt = $pdo->prepare("SELECT * FROM tb_masyarakat WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user) {
                $validPassword = false;
                if (password_verify($password, $user['password'])) {
                    $validPassword = true;
                } elseif ($password === $user['password']) {
                    $validPassword = true;
                }
                
                if ($validPassword) {
                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['username'] = $user['username'];
                    redirect('user/dashboard.php');
                    $loggedIn = true;
                }
            }
        }
        
        if (!$loggedIn) {
            $error = 'Username atau password salah!';
        }
    }
}

$pageTitle = 'Login - Lelang Online';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg border-0" style="border-radius: 20px;">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-person-circle" style="font-size: 4rem; color: #3498db;"></i>
                        <h3 class="mt-3">Login</h3>
                        <p class="text-muted">Masuk ke akun Anda</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="Masukkan username" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Masukkan password" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2" style="border-radius: 10px;">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </form>
                    
                    <hr class="my-4">
                    
                    <p class="text-center mb-0">
                        Belum punya akun? <a href="register.php">Daftar sekarang</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
