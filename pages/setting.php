<?php
/**
 * HALAMAN SETTING - Redesign Modern
 */
session_start();
if (!isset($_SESSION['id_user'])) { header("Location: login.php"); exit(); }
require_once '../config/koneksi.php';

$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $password_konfirm = $_POST['password_konfirm'];

    $sql = "SELECT password FROM tb_user WHERE id_user = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['id_user']);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if (MD5($password_lama) !== $row['password']) {
        $pesan_error = "Password lama tidak sesuai!";
    } elseif (strlen($password_baru) < 6) {
        $pesan_error = "Password baru minimal 6 karakter!";
    } elseif ($password_baru !== $password_konfirm) {
        $pesan_error = "Password baru tidak sama dengan konfirmasi!";
    } else {
        $password_baru_hash = MD5($password_baru);
        $sql_update = "UPDATE tb_user SET password = ? WHERE id_user = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $password_baru_hash, $_SESSION['id_user']);
        if ($stmt_update->execute()) {
            $pesan_sukses = "Password berhasil diubah!";
        } else {
            $pesan_error = "Gagal mengubah password!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setting - Perpustakaan</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>

    <div style="max-width: 520px;">
        <?php if ($pesan_sukses): ?>
            <div class="alert alert-success">✅ <?php echo $pesan_sukses; ?></div>
        <?php endif; ?>
        <?php if ($pesan_error): ?>
            <div class="alert alert-error">❌ <?php echo $pesan_error; ?></div>
        <?php endif; ?>

        <!-- Info Akun -->
        <div class="card">
            <div class="card-header"><h3>👤 Informasi Akun</h3></div>
            <div style="display: flex; align-items: center; gap: 20px; padding: 8px 0;">
                <div style="width: 64px; height: 64px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; color: white; flex-shrink: 0;">👤</div>
                <div>
                    <div style="font-size: 18px; font-weight: 800; color: var(--text-primary);"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">Administrator</div>
                    <span class="badge badge-success" style="margin-top: 6px;">Aktif</span>
                </div>
            </div>
        </div>

        <!-- Ganti Password -->
        <div class="card">
            <div class="card-header"><h3>🔒 Ganti Password</h3></div>
            <form method="POST" action="">
                <input type="hidden" name="change_password" value="1">
                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" placeholder="Masukkan password lama" required>
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="password_konfirm" placeholder="Ulangi password baru" required>
                </div>
                <button type="submit" class="btn btn-primary">💾 Simpan Password</button>
            </form>
        </div>

        <!-- Tentang Sistem -->
        <div class="card">
            <div class="card-header"><h3>ℹ️ Tentang Sistem</h3></div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div class="flex-between" style="padding: 10px 0; border-bottom: 1px solid var(--border);">
                    <span style="color: var(--text-secondary); font-size: 13px;">Nama Aplikasi</span>
                    <span style="font-weight: 600;">Sistem Perpustakaan</span>
                </div>
                <div class="flex-between" style="padding: 10px 0; border-bottom: 1px solid var(--border);">
                    <span style="color: var(--text-secondary); font-size: 13px;">Versi</span>
                    <span class="badge badge-primary">v2.0</span>
                </div>
                <div class="flex-between" style="padding: 10px 0;">
                    <span style="color: var(--text-secondary); font-size: 13px;">Denda Keterlambatan</span>
                    <span style="font-weight: 600; color: var(--accent);">Rp 5.000 / hari</span>
                </div>
            </div>
        </div>
    </div>

<?php include '../includes/sidebar_close.php'; ?>
</body>
</html>
