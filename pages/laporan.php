<?php
/**
 * HALAMAN LAPORAN - Redesign Modern
 */
session_start();
if (!isset($_SESSION['id_user'])) { header("Location: login.php"); exit(); }
require_once '../config/koneksi.php';

$buku_laporan = [];
$res = $conn->query("SELECT kategori, COUNT(*) as jumlah_buku, SUM(stok) as total_stok FROM tb_buku GROUP BY kategori ORDER BY jumlah_buku DESC");
while ($row = $res->fetch_assoc()) { $buku_laporan[] = $row; }

$peminjaman_bulan = [];
$res = $conn->query("SELECT DATE_FORMAT(tgl_pinjam, '%Y-%m') as bulan, COUNT(*) as jumlah_peminjaman FROM tb_peminjaman WHERE YEAR(tgl_pinjam) = YEAR(CURDATE()) GROUP BY DATE_FORMAT(tgl_pinjam, '%Y-%m') ORDER BY tgl_pinjam DESC");
while ($row = $res->fetch_assoc()) { $peminjaman_bulan[] = $row; }

$member_aktif = [];
$res = $conn->query("SELECT m.nama, COUNT(p.id_pinjam) as jumlah_peminjaman FROM tb_member m LEFT JOIN tb_peminjaman p ON m.id_member = p.id_member GROUP BY m.id_member ORDER BY jumlah_peminjaman DESC LIMIT 5");
while ($row = $res->fetch_assoc()) { $member_aktif[] = $row; }

$buku_populer = [];
$res = $conn->query("SELECT b.judul, COUNT(p.id_pinjam) as jumlah_peminjaman FROM tb_buku b LEFT JOIN tb_peminjaman p ON b.id_buku = p.id_buku GROUP BY b.id_buku ORDER BY jumlah_peminjaman DESC LIMIT 5");
while ($row = $res->fetch_assoc()) { $buku_populer[] = $row; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Perpustakaan</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">

        <!-- Buku per Kategori -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h3>📚 Buku per Kategori</h3>
                <button onclick="window.print()" class="btn btn-secondary" style="font-size:12px;">🖨️ Print</button>
            </div>
            <?php if (count($buku_laporan) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Kategori</th><th>Jumlah Buku</th><th>Total Stok</th></tr></thead>
                    <tbody>
                        <?php foreach ($buku_laporan as $b): ?>
                        <tr>
                            <td><span class="badge badge-info"><?php echo htmlspecialchars($b['kategori']); ?></span></td>
                            <td><?php echo $b['jumlah_buku']; ?> judul</td>
                            <td><?php echo $b['total_stok']; ?> buku</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data"><span class="no-data-icon">📭</span>Belum ada data</div>
            <?php endif; ?>
        </div>

        <!-- Peminjaman per Bulan -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header"><h3>📅 Peminjaman per Bulan (Tahun Ini)</h3></div>
            <?php if (count($peminjaman_bulan) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Bulan</th><th>Jumlah</th></tr></thead>
                    <tbody>
                        <?php foreach ($peminjaman_bulan as $p): ?>
                        <tr>
                            <td><?php echo $p['bulan']; ?></td>
                            <td><span class="badge badge-primary"><?php echo $p['jumlah_peminjaman']; ?> peminjaman</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data"><span class="no-data-icon">📭</span>Belum ada data</div>
            <?php endif; ?>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">

        <!-- Member Paling Aktif -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header"><h3>🏆 Member Paling Aktif</h3></div>
            <?php if (count($member_aktif) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Peringkat</th><th>Nama</th><th>Peminjaman</th></tr></thead>
                    <tbody>
                        <?php foreach ($member_aktif as $key => $m): ?>
                        <tr>
                            <td><?php $medals = ['🥇','🥈','🥉','4','5']; echo $medals[$key]; ?></td>
                            <td><strong><?php echo htmlspecialchars($m['nama']); ?></strong></td>
                            <td><span class="badge badge-success"><?php echo $m['jumlah_peminjaman']; ?>x</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data"><span class="no-data-icon">📭</span>Belum ada data</div>
            <?php endif; ?>
        </div>

        <!-- Buku Populer -->
        <div class="card" style="margin-bottom:0;">
            <div class="card-header"><h3>📖 Buku Paling Sering Dipinjam</h3></div>
            <?php if (count($buku_populer) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Peringkat</th><th>Judul</th><th>Peminjaman</th></tr></thead>
                    <tbody>
                        <?php foreach ($buku_populer as $key => $b): ?>
                        <tr>
                            <td><?php $medals = ['🥇','🥈','🥉','4','5']; echo $medals[$key]; ?></td>
                            <td><?php echo htmlspecialchars($b['judul']); ?></td>
                            <td><span class="badge badge-warning"><?php echo $b['jumlah_peminjaman']; ?>x</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data"><span class="no-data-icon">📭</span>Belum ada data</div>
            <?php endif; ?>
        </div>
    </div>

<?php include '../includes/sidebar_close.php'; ?>
</body>
</html>
