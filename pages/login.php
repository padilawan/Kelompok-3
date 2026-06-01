<?php
/**
 * HALAMAN LOGIN - Admin & Member
 */
session_start();
if (isset($_SESSION['id_user'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: dashboard.php");
    } else {
        header("Location: dashboard_user.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Perpustakaan</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <div class="login-logo">
            <span class="logo-emoji">📚</span>
            <h1>Perpustakaan</h1>
            <p>Sistem Manajemen Perpustakaan</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                ❌ <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                ✅ <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>

        <form action="../proses/proses_login.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                    placeholder="Masukkan username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                    placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn-login">Masuk →</button>
        </form>

        <div class="demo-info">
            <strong>🔓 Akun Demo</strong><br>
            Admin: <code>admin</code> / <code>admin123</code><br>
            Member: <code>budi</code> / <code>budi123</code>
        </div>
    </div>
</body>
</html>
