<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar d-flex flex-column p-3" style="width: 250px;">
    <div class="text-center mb-4 pb-3 border-bottom border-secondary">
        <a href="../index.php" class="text-white text-decoration-none">
            <h5 class="mb-0"><i class="bi bi-hammer"></i> Lelang Online</h5>
        </a>
        <small class="text-white-50">Panel Admin</small>
    </div>
    
    <nav class="nav flex-column">
        <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a class="nav-link <?= $currentPage === 'barang.php' ? 'active' : '' ?>" href="barang.php">
            <i class="bi bi-box-seam"></i> Kelola Barang
        </a>
        <a class="nav-link <?= $currentPage === 'lelang.php' ? 'active' : '' ?>" href="lelang.php">
            <i class="bi bi-hammer"></i> Kelola Lelang
        </a>
        <a class="nav-link <?= $currentPage === 'history.php' ? 'active' : '' ?>" href="history.php">
            <i class="bi bi-clock-history"></i> History Lelang
        </a>
        <a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>" href="users.php">
            <i class="bi bi-people"></i> Kelola Pengguna
        </a>
        <a class="nav-link <?= $currentPage === 'petugas.php' ? 'active' : '' ?>" href="petugas.php">
            <i class="bi bi-person-badge"></i> Kelola Petugas
        </a>
    </nav>
    
    <div class="mt-auto pt-3 border-top border-secondary">
        <div class="d-flex align-items-center mb-3 text-white">
            <i class="bi bi-person-circle me-2" style="font-size: 1.5rem;"></i>
            <div>
                <div class="small"><?= htmlspecialchars($_SESSION['nama_petugas']) ?></div>
                <small class="text-white-50">Admin</small>
            </div>
        </div>
        <a href="../logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</div>
