<?php
/**
 * HALAMAN MEMBER - Redesign Modern
 */
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php?error=Silakan login terlebih dahulu!");
    exit();
}
require_once '../config/koneksi.php';

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $sql = "SELECT * FROM tb_member WHERE nama LIKE ? OR email LIKE ? OR no_telp LIKE ? ORDER BY id_member DESC";
    $search_param = "%$search%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query("SELECT * FROM tb_member ORDER BY id_member DESC");
}
$members = [];
while ($row = $result->fetch_assoc()) { $members[] = $row; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member - Perpustakaan</title>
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
            <h3>👤 Data Member (<?php echo count($members); ?> anggota)</h3>
            <a href="#" class="btn btn-tambah" onclick="openFormTambah()">+ Tambah Member</a>
        </div>

        <form action="" method="GET" class="search-form">
            <input type="text" name="search" placeholder="🔍 Cari nama, email, atau no. telepon..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Cari</button>
            <?php if (!empty($search)): ?>
                <a href="member.php" class="btn btn-secondary">✕ Reset</a>
            <?php endif; ?>
        </form>

        <?php if (count($members) > 0): ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>No. Telepon</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $key => $member): ?>
                    <tr>
                        <td><?php echo $key + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($member['nama']); ?></strong></td>
                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                        <td><?php echo htmlspecialchars($member['no_telp']); ?></td>
                        <td><?php echo htmlspecialchars($member['alamat']); ?></td>
                        <td>
                            <span class="badge <?php echo ($member['status'] === 'aktif') ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo ucfirst($member['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="aksi">
                                <a href="#" class="btn btn-edit" onclick="openFormEdit(<?php echo $member['id_member']; ?>, '<?php echo htmlspecialchars(addslashes($member['nama'])); ?>', '<?php echo htmlspecialchars(addslashes($member['email'])); ?>', '<?php echo htmlspecialchars(addslashes($member['no_telp'])); ?>', '<?php echo htmlspecialchars(addslashes($member['alamat'])); ?>')">✏️ Edit</a>
                                <a href="../proses/proses_member.php?action=hapus&id=<?php echo $member['id_member']; ?>" class="btn btn-hapus" onclick="return confirm('Yakin hapus member ini?')">🗑️ Hapus</a>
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
            Belum ada data member.<br>
            <a href="#" onclick="openFormTambah()" style="color: var(--accent); font-weight: 600;">Tambah member sekarang →</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- MODAL -->
    <div id="formModal" class="modal">
        <div class="modal-content">
            <h3 id="formTitle">Tambah Member</h3>
            <form id="memberForm" action="../proses/proses_member.php" method="POST">
                <input type="hidden" id="action" name="action" value="tambah">
                <input type="hidden" id="id_member" name="id_member" value="">
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="email" name="email" placeholder="Masukkan email">
                </div>
                <div class="form-group">
                    <label>No. Telepon</label>
                    <input type="text" id="no_telp" name="no_telp" placeholder="Contoh: 081234567890">
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea id="alamat" name="alamat" placeholder="Masukkan alamat lengkap" rows="3"></textarea>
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
            document.getElementById('formTitle').textContent = 'Tambah Member Baru';
            document.getElementById('action').value = 'tambah';
            document.getElementById('id_member').value = '';
            document.getElementById('memberForm').reset();
            document.getElementById('formModal').classList.add('active');
        }
        function openFormEdit(id, nama, email, no_telp, alamat) {
            document.getElementById('formTitle').textContent = 'Edit Member';
            document.getElementById('action').value = 'edit';
            document.getElementById('id_member').value = id;
            document.getElementById('nama').value = nama;
            document.getElementById('email').value = email;
            document.getElementById('no_telp').value = no_telp;
            document.getElementById('alamat').value = alamat;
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
