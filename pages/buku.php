<?php
/**
 * HALAMAN BUKU - Redesign Modern
 */
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php?error=Silakan login terlebih dahulu!");
    exit();
}
require_once '../config/koneksi.php';

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $sql = "SELECT * FROM tb_buku WHERE judul LIKE ? OR pengarang LIKE ? OR kategori LIKE ? ORDER BY id_buku DESC";
    $search_param = "%$search%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query("SELECT * FROM tb_buku ORDER BY id_buku DESC");
}
$bukus = [];
while ($row = $result->fetch_assoc()) { $bukus[] = $row; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku - Perpustakaan</title>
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
            <h3>📖 Data Buku (<?php echo count($bukus); ?> buku)</h3>
            <a href="#" class="btn btn-tambah" onclick="openFormTambah()">+ Tambah Buku</a>
        </div>

        <!-- SEARCH -->
        <form action="" method="GET" class="search-form">
            <input type="text" name="search" placeholder="🔍 Cari judul, pengarang, atau kategori..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Cari</button>
            <?php if (!empty($search)): ?>
                <a href="buku.php" class="btn btn-secondary">✕ Reset</a>
            <?php endif; ?>
        </form>

        <?php if (count($bukus) > 0): ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Pengarang</th>
                        <th>Penerbit</th>
                        <th>Kategori</th>
                        <th>Tahun</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bukus as $key => $buku):
                        if ($buku['stok'] > 5) { $badge_stok = 'badge-stok-tinggi'; }
                        elseif ($buku['stok'] > 2) { $badge_stok = 'badge-stok-sedang'; }
                        else { $badge_stok = 'badge-stok-rendah'; }
                    ?>
                    <tr>
                        <td><?php echo $key + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($buku['judul']); ?></strong></td>
                        <td><?php echo htmlspecialchars($buku['pengarang']); ?></td>
                        <td><?php echo htmlspecialchars($buku['penerbit']); ?></td>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($buku['kategori']); ?></span></td>
                        <td><?php echo $buku['tahun_terbit']; ?></td>
                        <td><span class="badge <?php echo $badge_stok; ?>"><?php echo $buku['stok']; ?> buku</span></td>
                        <td>
                            <div class="aksi">
                                <a href="#" class="btn btn-edit" onclick="openFormEdit(<?php echo $buku['id_buku']; ?>, '<?php echo htmlspecialchars(addslashes($buku['judul'])); ?>', '<?php echo htmlspecialchars(addslashes($buku['pengarang'])); ?>', '<?php echo htmlspecialchars(addslashes($buku['penerbit'])); ?>', '<?php echo htmlspecialchars(addslashes($buku['kategori'])); ?>', <?php echo $buku['tahun_terbit']; ?>, <?php echo $buku['stok']; ?>)">✏️ Edit</a>
                                <a href="../proses/proses_buku.php?action=hapus&id=<?php echo $buku['id_buku']; ?>" class="btn btn-hapus" onclick="return confirm('Yakin hapus buku ini?')">🗑️ Hapus</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="no-data">
            <span class="no-data-icon">📭</span>
            Belum ada data buku.<br>
            <a href="#" onclick="openFormTambah()" style="color: var(--accent); font-weight: 600;">Tambah buku sekarang →</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- MODAL FORM -->
    <div id="formModal" class="modal">
        <div class="modal-content">
            <h3 id="formTitle">Tambah Buku</h3>
            <form id="bukuForm" action="../proses/proses_buku.php" method="POST">
                <input type="hidden" id="action" name="action" value="tambah">
                <input type="hidden" id="id_buku" name="id_buku" value="">
                <div class="form-group">
                    <label>Judul Buku *</label>
                    <input type="text" id="judul" name="judul" placeholder="Masukkan judul buku" required>
                </div>
                <div class="form-group">
                    <label>Pengarang</label>
                    <input type="text" id="pengarang" name="pengarang" placeholder="Nama pengarang">
                </div>
                <div class="form-group">
                    <label>Penerbit</label>
                    <input type="text" id="penerbit" name="penerbit" placeholder="Nama penerbit">
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select id="kategori" name="kategori">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="Fiksi">Fiksi</option>
                        <option value="Non-Fiksi">Non-Fiksi</option>
                        <option value="Referensi">Referensi</option>
                        <option value="Teknologi">Teknologi</option>
                        <option value="Seni">Seni</option>
                        <option value="Sejarah">Sejarah</option>
                        <option value="Anak-anak">Anak-anak</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tahun Terbit</label>
                    <input type="number" id="tahun_terbit" name="tahun_terbit" placeholder="Contoh: 2023" min="1900" max="2100">
                </div>
                <div class="form-group">
                    <label>Stok *</label>
                    <input type="number" id="stok" name="stok" placeholder="Jumlah stok" required min="0">
                </div>
                <div class="form-actions">
                    <button type="button" onclick="closeFormModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-tambah">💾 Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openFormTambah() {
            document.getElementById('formTitle').textContent = 'Tambah Buku Baru';
            document.getElementById('action').value = 'tambah';
            document.getElementById('id_buku').value = '';
            document.getElementById('bukuForm').reset();
            document.getElementById('formModal').classList.add('active');
        }
        function openFormEdit(id, judul, pengarang, penerbit, kategori, tahun_terbit, stok) {
            document.getElementById('formTitle').textContent = 'Edit Buku';
            document.getElementById('action').value = 'edit';
            document.getElementById('id_buku').value = id;
            document.getElementById('judul').value = judul;
            document.getElementById('pengarang').value = pengarang;
            document.getElementById('penerbit').value = penerbit;
            document.getElementById('kategori').value = kategori;
            document.getElementById('tahun_terbit').value = tahun_terbit;
            document.getElementById('stok').value = stok;
            document.getElementById('formModal').classList.add('active');
        }
        function closeFormModal() {
            document.getElementById('formModal').classList.remove('active');
        }
        document.getElementById('formModal').addEventListener('click', function(e) {
            if (e.target === this) closeFormModal();
        });
    </script>

<?php include '../includes/sidebar_close.php'; ?>
</body>
</html>
