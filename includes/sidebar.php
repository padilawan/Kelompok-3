<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_titles = [
    'dashboard.php' => ['Dashboard', 'Ringkasan data perpustakaan'],
    'member.php' => ['Data Member', 'Kelola anggota perpustakaan'],
    'buku.php' => ['Data Buku', 'Kelola koleksi buku'],
    'peminjaman.php' => ['Peminjaman', 'Kelola transaksi peminjaman'],
    'laporan.php' => ['Laporan', 'Lihat laporan dan statistik'],
    'user.php' => ['Portal Member', 'Lihat koleksi & status peminjaman'],
];
$page_title = $page_titles[$current_page] ?? ['Perpustakaan', ''];
?>
<div class="app-wrapper">
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <span class="logo-icon">📚</span>
        <h2>Perpustakaan</h2>
        <p>Sistem Manajemen</p>
    </div>
    <nav class="sidebar-nav">
        <span class="nav-section-label">Menu Utama</span>
        <a href="dashboard.php" class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🏠</span> Dashboard
        </a>
        <a href="member.php" class="<?php echo $current_page === 'member.php' ? 'active' : ''; ?>">
            <span class="nav-icon">👤</span> Member
        </a>
        <a href="buku.php" class="<?php echo $current_page === 'buku.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📖</span> Buku
        </a>
        <a href="peminjaman.php" class="<?php echo $current_page === 'peminjaman.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📤</span> Peminjaman
        </a>
        <span class="nav-section-label">Laporan</span>
        <a href="laporan.php" class="<?php echo $current_page === 'laporan.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span> Laporan
        </a>
        <span class="nav-section-label">Portal</span>
        <a href="user.php" class="<?php echo $current_page === 'user.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🌐</span> Tampilan User
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><span>🚪</span> Keluar</a>
    </div>
</aside>

<div class="main-content">
    <header class="topbar">
        <div class="topbar-left">
            <h3><?php echo $page_title[0]; ?></h3>
            <?php if ($page_title[1]): ?><p><?php echo $page_title[1]; ?></p><?php endif; ?>
        </div>
        <div class="topbar-right">
            <div class="topbar-user">
                <div class="avatar">👤</div>
                <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>
            </div>
        </div>
    </header>
    <div class="page-content">
