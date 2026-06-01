<?php
/**
 * DASHBOARD - HALAMAN UTAMA
 */
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}
require_once '../config/koneksi.php';

$sql_member = "SELECT COUNT(*) as total FROM tb_member WHERE status = 'aktif'";
$result_member = $conn->query($sql_member);
$total_member = $result_member->fetch_assoc()['total'];

$sql_buku = "SELECT COUNT(*) as total FROM tb_buku";
$result_buku = $conn->query($sql_buku);
$total_buku = $result_buku->fetch_assoc()['total'];

$sql_dipinjam = "SELECT COUNT(*) as total FROM tb_peminjaman WHERE status = 'dipinjam'";
$result_dipinjam = $conn->query($sql_dipinjam);
$total_dipinjam = $result_dipinjam->fetch_assoc()['total'];

$sql_terlambat = "SELECT COUNT(*) as total FROM tb_peminjaman WHERE status = 'dipinjam' AND tgl_kembali_rencana < CURDATE()";
$result_terlambat = $conn->query($sql_terlambat);
$total_terlambat = $result_terlambat->fetch_assoc()['total'];

$sql_denda = "SELECT COALESCE(SUM(denda), 0) as total_denda FROM tb_peminjaman WHERE status = 'dikembalikan' AND denda > 0";
$result_denda = $conn->query($sql_denda);
$total_denda = $result_denda->fetch_assoc()['total_denda'];

$sql_recent = "SELECT p.id_pinjam, m.nama, b.judul, p.tgl_pinjam, p.status
               FROM tb_peminjaman p
               JOIN tb_member m ON p.id_member = m.id_member
               JOIN tb_buku b ON p.id_buku = b.id_buku
               ORDER BY p.tgl_pinjam DESC LIMIT 5";
$result_recent = $conn->query($sql_recent);
$recent_peminjaman = [];
while ($row = $result_recent->fetch_assoc()) {
    $recent_peminjaman[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Perpustakaan</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>

    <!-- WELCOME BANNER -->
    <div class="welcome-section">
        <h2>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h2>
        <p>Berikut adalah ringkasan data perpustakaan hari ini.</p>
    </div>

    <!-- STATISTICS -->
    <div class="stats-grid">
        <div class="stat-card card-member">
            <div class="stat-icon-wrap">👤</div>
            <div class="stat-number"><?php echo $total_member; ?></div>
            <div class="stat-label">Member Aktif</div>
        </div>
        <div class="stat-card card-buku">
            <div class="stat-icon-wrap">📖</div>
            <div class="stat-number"><?php echo $total_buku; ?></div>
            <div class="stat-label">Total Buku</div>
        </div>
        <div class="stat-card card-dipinjam">
            <div class="stat-icon-wrap">📤</div>
            <div class="stat-number"><?php echo $total_dipinjam; ?></div>
            <div class="stat-label">Sedang Dipinjam</div>
        </div>
        <div class="stat-card card-terlambat">
            <div class="stat-icon-wrap">⚠️</div>
            <div class="stat-number"><?php echo $total_terlambat; ?></div>
            <div class="stat-label">Terlambat</div>
        </div>
        <div class="stat-card card-denda">
            <div class="stat-icon-wrap">💰</div>
            <div class="stat-number" style="font-size:20px;">Rp <?php echo number_format($total_denda, 0, ',', '.'); ?></div>
            <div class="stat-label">Total Denda</div>
        </div>
    </div>

    <!-- AKSES CEPAT -->
    <div class="content-section">
        <h3>⚡ Akses Cepat</h3>
        <div class="menu-grid">
            <a href="member.php" class="menu-card" style="background: linear-gradient(135deg, #e94560 0%, #c73652 100%);">
                <span class="menu-icon">👤</span>
                <h4>Member</h4>
                <p>Kelola anggota</p>
            </a>
            <a href="buku.php" class="menu-card" style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);">
                <span class="menu-icon">📖</span>
                <h4>Buku</h4>
                <p>Kelola buku</p>
            </a>
            <a href="peminjaman.php" class="menu-card" style="background: linear-gradient(135deg, #0f9b8e 0%, #13c4b4 100%);">
                <span class="menu-icon">📤</span>
                <h4>Peminjaman</h4>
                <p>Kelola peminjaman</p>
            </a>
            <a href="laporan.php" class="menu-card" style="background: linear-gradient(135deg, #f7b731 0%, #ff8c00 100%);">
                <span class="menu-icon">📊</span>
                <h4>Laporan</h4>
                <p>Lihat laporan</p>
            </a>
        </div>
    </div>

    <!-- PEMINJAMAN TERBARU -->
    <div class="content-section">
        <h3>📋 Peminjaman Terbaru</h3>
        <?php if (count($recent_peminjaman) > 0): ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_peminjaman as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['nama']); ?></td>
                        <td><?php echo htmlspecialchars($p['judul']); ?></td>
                        <td><?php echo $p['tgl_pinjam']; ?></td>
                        <td>
                            <span class="badge <?php echo ($p['status'] === 'dipinjam') ? 'badge-dipinjam' : 'badge-dikembalikan'; ?>">
                                <?php echo ucfirst($p['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="no-data">
            <span class="no-data-icon">📭</span>
            Belum ada riwayat peminjaman
        </div>
        <?php endif; ?>
    </div>

<?php include '../includes/sidebar_close.php'; ?>
</body>
</html>
