<?php
/**
 * HALAMAN PEMINJAMAN - Redesign Modern
 */
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php?error=Silakan login terlebih dahulu!");
    exit();
}
require_once '../config/koneksi.php';

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $sql = "SELECT p.id_pinjam, p.id_member, p.id_buku, p.tgl_pinjam, p.tgl_kembali_rencana, p.tgl_kembali_aktual, p.status, p.denda, m.nama AS nama_member, b.judul AS judul_buku FROM tb_peminjaman p JOIN tb_member m ON p.id_member = m.id_member JOIN tb_buku b ON p.id_buku = b.id_buku WHERE m.nama LIKE ? OR b.judul LIKE ? OR p.status LIKE ? ORDER BY p.tgl_pinjam DESC";
    $search_param = "%$search%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query("SELECT p.id_pinjam, p.id_member, p.id_buku, p.tgl_pinjam, p.tgl_kembali_rencana, p.tgl_kembali_aktual, p.status, p.denda, m.nama AS nama_member, b.judul AS judul_buku FROM tb_peminjaman p JOIN tb_member m ON p.id_member = m.id_member JOIN tb_buku b ON p.id_buku = b.id_buku ORDER BY p.tgl_pinjam DESC");
}
$peminjamans = [];
while ($row = $result->fetch_assoc()) { $peminjamans[] = $row; }

$result_member = $conn->query("SELECT id_member, nama FROM tb_member WHERE status = 'aktif' ORDER BY nama");
$members = [];
while ($row = $result_member->fetch_assoc()) { $members[] = $row; }

$result_buku = $conn->query("SELECT id_buku, judul, stok FROM tb_buku WHERE stok > 0 ORDER BY judul");
$bukus = [];
while ($row = $result_buku->fetch_assoc()) { $bukus[] = $row; }

function hitungDenda($tgl_rencana, $tgl_aktual) {
    if (empty($tgl_aktual)) return 0;
    $date1 = new DateTime($tgl_rencana);
    $date2 = new DateTime($tgl_aktual);
    $interval = $date1->diff($date2);
    return $interval->days > 0 ? $interval->days * 5000 : 0;
}

$dipinjam = array_filter($peminjamans, fn($p) => $p['status'] === 'dipinjam');
$dikembalikan = array_filter($peminjamans, fn($p) => $p['status'] === 'dikembalikan' && hitungDenda($p['tgl_kembali_rencana'], $p['tgl_kembali_aktual']) == 0);
$terlambat = array_filter($peminjamans, fn($p) => hitungDenda($p['tgl_kembali_rencana'], $p['tgl_kembali_aktual']) > 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman - Perpustakaan</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3>📤 Kelola Peminjaman</h3>
            <a href="#" class="btn btn-tambah" onclick="openFormTambah()">+ Tambah Peminjaman</a>
        </div>

        <form action="" method="GET" class="search-form">
            <input type="text" name="search" placeholder="🔍 Cari nama member, judul buku..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Cari</button>
            <?php if (!empty($search)): ?><a href="peminjaman.php" class="btn btn-secondary">✕ Reset</a><?php endif; ?>
        </form>

        <div class="tab-buttons">
            <button class="tab-btn active" onclick="switchTab(event, 'tab-dipinjam')">📤 Dipinjam (<?php echo count($dipinjam); ?>)</button>
            <button class="tab-btn" onclick="switchTab(event, 'tab-dikembalikan')">✅ Dikembalikan (<?php echo count($dikembalikan); ?>)</button>
            <button class="tab-btn" onclick="switchTab(event, 'tab-terlambat')">⚠️ Terlambat (<?php echo count($terlambat); ?>)</button>
        </div>

        <!-- TAB DIPINJAM -->
        <div id="tab-dipinjam" class="tab-content active">
            <?php if (count($dipinjam) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>No</th><th>Member</th><th>Buku</th><th>Tgl Pinjam</th><th>Harus Kembali</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($dipinjam as $p): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><strong><?php echo htmlspecialchars($p['nama_member']); ?></strong></td>
                            <td><?php echo htmlspecialchars($p['judul_buku']); ?></td>
                            <td><?php echo $p['tgl_pinjam']; ?></td>
                            <td><?php echo $p['tgl_kembali_rencana']; ?></td>
                            <td><span class="badge badge-dipinjam">Dipinjam</span></td>
                            <td>
                                <a href="#" class="btn btn-success" style="font-size:12px;padding:7px 12px;" onclick="openFormKembali(<?php echo $p['id_pinjam']; ?>, '<?php echo htmlspecialchars(addslashes($p['nama_member'])); ?>', '<?php echo htmlspecialchars(addslashes($p['judul_buku'])); ?>', '<?php echo $p['tgl_kembali_rencana']; ?>')">↩️ Kembalikan</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data"><span class="no-data-icon">📭</span>Tidak ada buku yang sedang dipinjam</div>
            <?php endif; ?>
        </div>

        <!-- TAB DIKEMBALIKAN -->
        <div id="tab-dikembalikan" class="tab-content">
            <?php if (count($dikembalikan) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>No</th><th>Member</th><th>Buku</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th><th>Denda</th></tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($dikembalikan as $p): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($p['nama_member']); ?></td>
                            <td><?php echo htmlspecialchars($p['judul_buku']); ?></td>
                            <td><?php echo $p['tgl_pinjam']; ?></td>
                            <td><?php echo $p['tgl_kembali_aktual']; ?></td>
                            <td><span class="badge badge-dikembalikan">Dikembalikan</span></td>
                            <td>-</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data"><span class="no-data-icon">📭</span>Tidak ada riwayat pengembalian</div>
            <?php endif; ?>
        </div>

        <!-- TAB TERLAMBAT -->
        <div id="tab-terlambat" class="tab-content">
            <?php if (count($terlambat) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>No</th><th>Member</th><th>Buku</th><th>Harus Kembali</th><th>Tgl Kembali</th><th>Status</th><th>Denda</th></tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($terlambat as $p): $denda = hitungDenda($p['tgl_kembali_rencana'], $p['tgl_kembali_aktual']); ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($p['nama_member']); ?></td>
                            <td><?php echo htmlspecialchars($p['judul_buku']); ?></td>
                            <td><?php echo $p['tgl_kembali_rencana']; ?></td>
                            <td><?php echo $p['tgl_kembali_aktual'] ?? '-'; ?></td>
                            <td><span class="badge badge-terlambat">Terlambat</span></td>
                            <td class="denda-text">Rp <?php echo number_format($denda, 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data"><span class="no-data-icon">✅</span>Tidak ada peminjaman terlambat</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- MODAL TAMBAH -->
    <div id="formTambahModal" class="modal">
        <div class="modal-content">
            <h3>➕ Tambah Peminjaman Baru</h3>
            <form action="../proses/proses_peminjaman.php" method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="form-group">
                    <label>Member *</label>
                    <select name="id_member" required>
                        <option value="">-- Pilih Member --</option>
                        <?php foreach ($members as $member): ?>
                        <option value="<?php echo $member['id_member']; ?>"><?php echo htmlspecialchars($member['nama']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Buku *</label>
                    <select name="id_buku" required>
                        <option value="">-- Pilih Buku --</option>
                        <?php foreach ($bukus as $buku): ?>
                        <option value="<?php echo $buku['id_buku']; ?>"><?php echo htmlspecialchars($buku['judul']); ?> (Stok: <?php echo $buku['stok']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal Pinjam *</label>
                    <input type="date" name="tgl_pinjam" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Tanggal Harus Kembali *</label>
                    <input type="date" name="tgl_kembali_rencana" required>
                    <small style="color: var(--text-muted); font-size:11px;">Standar peminjaman: 7 hari</small>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeFormTambah()">Batal</button>
                    <button type="submit" class="btn btn-tambah">💾 Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KEMBALI -->
    <div id="formKembaliModal" class="modal">
        <div class="modal-content">
            <h3>↩️ Proses Pengembalian Buku</h3>
            <form action="../proses/proses_peminjaman.php" method="POST">
                <input type="hidden" name="action" value="kembali">
                <input type="hidden" id="id_pinjam" name="id_pinjam" value="">
                <div class="form-group">
                    <label>Member</label>
                    <input type="text" id="nama_member_display" readonly style="background: var(--surface-2);">
                </div>
                <div class="form-group">
                    <label>Buku</label>
                    <input type="text" id="judul_buku_display" readonly style="background: var(--surface-2);">
                </div>
                <div class="form-group">
                    <label>Harus Kembali</label>
                    <input type="text" id="tgl_rencana_display" readonly style="background: var(--surface-2);">
                </div>
                <div class="form-group">
                    <label>Tanggal Dikembalikan *</label>
                    <input type="date" name="tgl_kembali_aktual" id="tgl_kembali_aktual" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div id="denda_info" class="alert alert-warning" style="display:none;">
                    <span id="denda_text"></span>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeFormKembali()">Batal</button>
                    <button type="submit" class="btn btn-success">↩️ Proses</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openFormTambah() { document.getElementById('formTambahModal').classList.add('active'); }
        function closeFormTambah() { document.getElementById('formTambahModal').classList.remove('active'); }
        function openFormKembali(id_pinjam, nama_member, judul_buku, tgl_rencana) {
            document.getElementById('id_pinjam').value = id_pinjam;
            document.getElementById('nama_member_display').value = nama_member;
            document.getElementById('judul_buku_display').value = judul_buku;
            document.getElementById('tgl_rencana_display').value = tgl_rencana;
            document.getElementById('formKembaliModal').classList.add('active');
            document.getElementById('tgl_kembali_aktual').addEventListener('change', function() {
                const diff = Math.floor((new Date(this.value) - new Date(tgl_rencana)) / 86400000);
                if (diff > 0) {
                    document.getElementById('denda_info').style.display = 'flex';
                    document.getElementById('denda_text').textContent = `⚠️ Terlambat ${diff} hari. Denda: Rp ${(diff * 5000).toLocaleString('id-ID')}`;
                } else {
                    document.getElementById('denda_info').style.display = 'none';
                }
            });
        }
        function closeFormKembali() { document.getElementById('formKembaliModal').classList.remove('active'); }
        function switchTab(event, tabName) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        document.getElementById('formTambahModal').addEventListener('click', function(e) { if (e.target === this) closeFormTambah(); });
        document.getElementById('formKembaliModal').addEventListener('click', function(e) { if (e.target === this) closeFormKembali(); });
    </script>

<?php include '../includes/sidebar_close.php'; ?>
</body>
</html>
