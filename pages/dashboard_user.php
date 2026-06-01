<?php
/**
 * DASHBOARD USER / MEMBER
 * Halaman utama setelah login sebagai anggota perpustakaan
 */
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php?error=Silakan login sebagai anggota!");
    exit();
}
require_once '../config/koneksi.php';

$id_member = $_SESSION['id_member'];

// Info member
$stmt = $conn->prepare("SELECT * FROM tb_member WHERE id_member = ?");
$stmt->bind_param("i", $id_member);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Peminjaman aktif milik member ini
$stmt = $conn->prepare("SELECT p.*, b.judul, b.pengarang, b.kategori FROM tb_peminjaman p 
    JOIN tb_buku b ON p.id_buku = b.id_buku 
    WHERE p.id_member = ? AND p.status = 'dipinjam' 
    ORDER BY p.tgl_kembali_rencana ASC");
$stmt->bind_param("i", $id_member);
$stmt->execute();
$res = $stmt->get_result();
$pinjam_aktif = [];
while ($r = $res->fetch_assoc()) $pinjam_aktif[] = $r;
$stmt->close();

// Riwayat peminjaman
$stmt = $conn->prepare("SELECT p.*, b.judul, b.pengarang FROM tb_peminjaman p 
    JOIN tb_buku b ON p.id_buku = b.id_buku 
    WHERE p.id_member = ? AND p.status = 'dikembalikan' 
    ORDER BY p.tgl_kembali_aktual DESC LIMIT 10");
$stmt->bind_param("i", $id_member);
$stmt->execute();
$res = $stmt->get_result();
$riwayat = [];
while ($r = $res->fetch_assoc()) $riwayat[] = $r;
$stmt->close();

// Katalog buku (semua + stok)
$search = $_GET['search'] ?? '';
$kategori_filter = $_GET['kategori'] ?? '';
$sql = "SELECT * FROM tb_buku WHERE 1=1";
$params = []; $types = "";
if (!empty($search)) {
    $sql .= " AND (judul LIKE ? OR pengarang LIKE ?)";
    $s = "%$search%"; $params = [$s,$s]; $types = "ss";
}
if (!empty($kategori_filter)) {
    $sql .= " AND kategori = ?";
    $params[] = $kategori_filter; $types .= "s";
}
$sql .= " ORDER BY judul ASC";
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $stmt->close();
} else {
    $res = $conn->query($sql);
}
$katalog = [];
while ($r = $res->fetch_assoc()) $katalog[] = $r;

// Kategori untuk filter
$kategori_list = [];
$res_k = $conn->query("SELECT DISTINCT kategori FROM tb_buku WHERE kategori != '' ORDER BY kategori");
while ($r = $res_k->fetch_assoc()) $kategori_list[] = $r['kategori'];

// Total denda yang pernah dikenakan
$stmt = $conn->prepare("SELECT COALESCE(SUM(denda),0) as total FROM tb_peminjaman WHERE id_member = ?");
$stmt->bind_param("i", $id_member);
$stmt->execute();
$total_denda = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Cek apakah ada buku terlambat
$today = new DateTime();
$ada_terlambat = false;
foreach ($pinjam_aktif as $p) {
    if (new DateTime($p['tgl_kembali_rencana']) < $today) { $ada_terlambat = true; break; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Member - <?php echo htmlspecialchars($member['nama']); ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* ===== USER LAYOUT (tanpa sidebar) ===== */
        body { background: #f0f2f8; }
        .user-wrapper { max-width: 1000px; margin: 0 auto; padding: 24px 20px 60px; }

        /* TOPBAR */
        .user-topbar {
            display: flex; align-items: center; justify-content: space-between;
            background: #1a1a2e; border-radius: 14px; padding: 16px 24px;
            margin-bottom: 24px; color: #fff;
        }
        .topbar-brand { display: flex; align-items: center; gap: 10px; }
        .topbar-brand .logo { font-size: 22px; }
        .topbar-brand h1 { font-size: 16px; font-weight: 700; margin: 0; color: #fff; }
        .topbar-brand p { font-size: 11px; color: rgba(255,255,255,0.5); margin: 0; }
        .topbar-user { display: flex; align-items: center; gap: 10px; }
        .topbar-avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: #e94560;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; font-weight: 700; color: #fff;
        }
        .topbar-info { text-align: right; }
        .topbar-info .name { font-size: 13px; font-weight: 600; }
        .topbar-info .role-tag {
            font-size: 10px; background: rgba(233,69,96,0.25); color: #ff8099;
            padding: 2px 8px; border-radius: 20px;
        }
        .topbar-logout {
            margin-left: 14px; padding: 7px 14px;
            background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.7);
            border: 1px solid rgba(255,255,255,0.15); border-radius: 8px;
            font-size: 12px; cursor: pointer; text-decoration: none;
            transition: all 0.2s;
        }
        .topbar-logout:hover { background: rgba(233,69,96,0.2); color: #fff; }

        /* ALERT TERLAMBAT */
        .alert-terlambat {
            background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.25);
            border-left: 4px solid #dc2626; border-radius: 10px;
            padding: 14px 18px; margin-bottom: 20px;
            font-size: 13px; color: #991b1b; display: flex; align-items: center; gap: 10px;
        }

        /* HERO CARD */
        .hero-card {
            background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%);
            border-radius: 16px; padding: 28px 28px 24px;
            margin-bottom: 24px; color: #fff; position: relative; overflow: hidden;
        }
        .hero-card::after {
            content: '📚'; position: absolute; right: 24px; top: 50%;
            transform: translateY(-50%); font-size: 72px; opacity: 0.1;
        }
        .hero-card h2 { font-size: 22px; font-weight: 800; margin: 0 0 4px; }
        .hero-card p { font-size: 13px; color: rgba(255,255,255,0.55); margin: 0 0 20px; }
        .hero-stats { display: flex; gap: 28px; flex-wrap: wrap; }
        .hstat .num { font-size: 26px; font-weight: 800; color: #e94560; display: block; line-height: 1; }
        .hstat .lbl { font-size: 11px; color: rgba(255,255,255,0.5); margin-top: 3px; }

        /* TABS */
        .utabs { display: flex; gap: 4px; margin-bottom: 20px; background: #fff; border-radius: 12px; padding: 6px; box-shadow: 0 2px 8px rgba(26,26,46,0.06); }
        .utab-btn {
            flex: 1; padding: 10px 8px; background: none; border: none;
            font-family: inherit; font-size: 13px; font-weight: 600;
            color: #6b7194; cursor: pointer; border-radius: 8px; transition: all 0.2s;
            text-align: center;
        }
        .utab-btn:hover { color: #e94560; background: rgba(233,69,96,0.05); }
        .utab-btn.active { background: #e94560; color: #fff; }
        .upanel { display: none; }
        .upanel.active { display: block; }

        /* CARDS */
        .ucard {
            background: #fff; border-radius: 14px;
            border: 1px solid #e8eaf5; box-shadow: 0 2px 8px rgba(26,26,46,0.06);
            padding: 20px 22px; margin-bottom: 16px;
        }
        .ucard-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .ucard-header h3 { font-size: 15px; font-weight: 700; color: #1a1a2e; margin: 0; }

        /* PINJAM ITEMS */
        .pinjam-item {
            display: flex; align-items: center; gap: 14px;
            padding: 14px 0; border-bottom: 1px solid #f0f2f8;
        }
        .pinjam-item:last-child { border-bottom: none; padding-bottom: 0; }
        .pinjam-ico {
            width: 42px; height: 42px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; flex-shrink: 0;
        }
        .ico-dipinjam { background: linear-gradient(135deg, #e94560, #c73652); }
        .ico-kembali { background: linear-gradient(135deg, #0f9b8e, #13c4b4); }
        .ico-terlambat { background: linear-gradient(135deg, #dc2626, #b91c1c); }
        .pinjam-detail { flex: 1; min-width: 0; }
        .pinjam-detail h4 { font-size: 13px; font-weight: 700; color: #1a1a2e; margin: 0 0 2px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pinjam-detail p { font-size: 11px; color: #9da3c7; margin: 0; }
        .pinjam-right { text-align: right; flex-shrink: 0; }
        .pinjam-right .due { font-size: 11px; color: #6b7194; margin-bottom: 4px; }
        .badge-aman { display: inline-block; font-size: 11px; padding: 2px 10px; border-radius: 20px; background: rgba(16,185,129,0.12); color: #059669; font-weight: 600; }
        .badge-mepet { display: inline-block; font-size: 11px; padding: 2px 10px; border-radius: 20px; background: rgba(247,183,49,0.15); color: #d97706; font-weight: 600; }
        .badge-lewat { display: inline-block; font-size: 11px; padding: 2px 10px; border-radius: 20px; background: rgba(239,68,68,0.12); color: #dc2626; font-weight: 600; }
        .badge-kembali { display: inline-block; font-size: 11px; padding: 2px 10px; border-radius: 20px; background: rgba(15,155,142,0.12); color: #0f9b8e; font-weight: 600; }
        .badge-denda { display: inline-block; font-size: 11px; padding: 2px 10px; border-radius: 20px; background: rgba(233,69,96,0.1); color: #e94560; font-weight: 600; }

        /* KATALOG */
        .katalog-toolbar { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
        .katalog-toolbar input[type="text"] {
            flex: 1; min-width: 180px; padding: 9px 14px;
            border: 1.5px solid #e8eaf5; border-radius: 8px;
            font-family: inherit; font-size: 13px; color: #1a1a2e;
            background: #fff; outline: none; transition: border 0.2s;
        }
        .katalog-toolbar input[type="text"]:focus { border-color: #e94560; }
        .katalog-toolbar select {
            padding: 9px 12px; border: 1.5px solid #e8eaf5; border-radius: 8px;
            font-family: inherit; font-size: 13px; color: #1a1a2e;
            background: #fff; cursor: pointer; outline: none;
        }
        .katalog-toolbar button {
            padding: 9px 18px; background: #e94560; color: #fff;
            border: none; border-radius: 8px; font-family: inherit;
            font-weight: 600; font-size: 13px; cursor: pointer;
        }
        .katalog-toolbar .btn-reset {
            padding: 9px 14px; background: #f8f9ff;
            border: 1.5px solid #e8eaf5; border-radius: 8px;
            font-family: inherit; font-size: 13px; color: #6b7194;
            cursor: pointer; text-decoration: none; display: inline-flex; align-items: center;
        }
        .book-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px;
        }
        .book-card {
            background: #fff; border-radius: 12px;
            border: 1px solid #e8eaf5; overflow: hidden;
            box-shadow: 0 2px 6px rgba(26,26,46,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .book-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(26,26,46,0.1); }
        .book-cover { height: 110px; display: flex; align-items: center; justify-content: center; font-size: 40px; position: relative; }
        .bc1 { background: linear-gradient(135deg, #e94560, #c73652); }
        .bc2 { background: linear-gradient(135deg, #1a1a2e, #16213e); }
        .bc3 { background: linear-gradient(135deg, #0f9b8e, #13c4b4); }
        .bc4 { background: linear-gradient(135deg, #f7b731, #ff8c00); }
        .bc5 { background: linear-gradient(135deg, #7c3aed, #6d28d9); }
        .bc6 { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .bc7 { background: linear-gradient(135deg, #ec4899, #be185d); }
        .bc-def { background: linear-gradient(135deg, #64748b, #475569); }
        .stok-ok { position: absolute; top: 6px; right: 6px; background: rgba(16,185,129,0.88); color: #fff; font-size: 10px; font-weight: 600; padding: 2px 7px; border-radius: 20px; }
        .stok-no { position: absolute; top: 6px; right: 6px; background: rgba(239,68,68,0.88); color: #fff; font-size: 10px; font-weight: 600; padding: 2px 7px; border-radius: 20px; }
        .book-info { padding: 10px 12px; }
        .book-info h4 { font-size: 12px; font-weight: 700; color: #1a1a2e; margin: 0 0 3px; line-height: 1.4;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .book-info .aut { font-size: 11px; color: #9da3c7; margin-bottom: 6px; }
        .book-info .bot { display: flex; justify-content: space-between; align-items: center; }
        .kat-pill { font-size: 10px; padding: 2px 7px; background: rgba(233,69,96,0.1); color: #e94560; border-radius: 20px; font-weight: 600; }
        .yr-txt { font-size: 10px; color: #9da3c7; }

        /* INFO MEMBER */
        .member-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .info-row { display: flex; flex-direction: column; gap: 2px; }
        .info-row .lbl { font-size: 11px; color: #9da3c7; }
        .info-row .val { font-size: 13px; font-weight: 600; color: #1a1a2e; }

        .no-data { text-align: center; padding: 40px 20px; color: #9da3c7; }
        .no-data .ico { font-size: 40px; display: block; margin-bottom: 10px; }
        .count-badge {
            font-size: 11px; padding: 3px 10px;
            background: #f8f9ff; border: 1px solid #e8eaf5;
            border-radius: 20px; color: #6b7194; font-weight: 600;
        }
    </style>
</head>
<body>
<div class="user-wrapper">

    <!-- TOPBAR -->
    <div class="user-topbar">
        <div class="topbar-brand">
            <span class="logo">📚</span>
            <div>
                <h1>Perpustakaan</h1>
                <p>Portal Anggota</p>
            </div>
        </div>
        <div class="topbar-user">
            <div class="topbar-info">
                <div class="name"><?php echo htmlspecialchars($member['nama']); ?></div>
                <span class="role-tag">Anggota</span>
            </div>
            <div class="topbar-avatar">
                <?php echo strtoupper(substr($member['nama'], 0, 1)); ?>
            </div>
            <a href="../logout.php" class="topbar-logout">🚪 Keluar</a>
        </div>
    </div>

    <?php if ($ada_terlambat): ?>
    <div class="alert-terlambat">
        ⚠️ <strong>Perhatian!</strong> Kamu memiliki buku yang melewati batas pengembalian. Segera kembalikan ke petugas perpustakaan.
    </div>
    <?php endif; ?>

    <!-- HERO -->
    <div class="hero-card">
        <h2>Halo, <?php echo htmlspecialchars(explode(' ', $member['nama'])[0]); ?>! 👋</h2>
        <p>Selamat datang di portal anggota perpustakaan</p>
        <div class="hero-stats">
            <div class="hstat">
                <span class="num"><?php echo count($pinjam_aktif); ?></span>
                <span class="lbl">Sedang Dipinjam</span>
            </div>
            <div class="hstat">
                <span class="num"><?php echo count($riwayat); ?></span>
                <span class="lbl">Total Pernah Pinjam</span>
            </div>
            <div class="hstat">
                <span class="num"><?php echo count($katalog); ?></span>
                <span class="lbl">Buku di Katalog</span>
            </div>
            <div class="hstat">
                <span class="num" style="font-size:16px; margin-top:4px;">Rp <?php echo number_format($total_denda, 0, ',', '.'); ?></span>
                <span class="lbl">Total Denda</span>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="utabs">
        <button class="utab-btn active" onclick="switchU(this,'up-pinjam')">📤 Pinjaman Saya</button>
        <button class="utab-btn" onclick="switchU(this,'up-riwayat')">📋 Riwayat</button>
        <button class="utab-btn" onclick="switchU(this,'up-katalog')">📖 Katalog Buku</button>
        <button class="utab-btn" onclick="switchU(this,'up-profil')">👤 Profil Saya</button>
    </div>

    <!-- ===== PINJAMAN AKTIF ===== -->
    <div id="up-pinjam" class="upanel active">
        <div class="ucard">
            <div class="ucard-header">
                <h3>📤 Buku yang Sedang Kamu Pinjam</h3>
                <span class="count-badge"><?php echo count($pinjam_aktif); ?> buku</span>
            </div>
            <?php if (count($pinjam_aktif) > 0):
                $cover_map = ['Fiksi'=>'bc1','Non-Fiksi'=>'bc2','Teknologi'=>'bc3','Sejarah'=>'bc4','Anak-anak'=>'bc5','Referensi'=>'bc6','Seni'=>'bc7'];
                foreach ($pinjam_aktif as $p):
                    $now = new DateTime();
                    $due = new DateTime($p['tgl_kembali_rencana']);
                    $diff = (int)$now->diff($due)->days;
                    $is_late = $now > $due;
                    if ($is_late) {
                        $sclass = 'ico-terlambat';
                        $sbadge = "<span class='badge-lewat'>⚠️ Terlambat {$diff} hari</span>";
                    } elseif ($diff <= 2) {
                        $sclass = 'ico-dipinjam';
                        $sbadge = "<span class='badge-mepet'>⏳ {$diff} hari lagi</span>";
                    } else {
                        $sclass = 'ico-dipinjam';
                        $sbadge = "<span class='badge-aman'>✅ {$diff} hari lagi</span>";
                    }
            ?>
            <div class="pinjam-item">
                <div class="pinjam-ico <?php echo $sclass; ?>">📖</div>
                <div class="pinjam-detail">
                    <h4><?php echo htmlspecialchars($p['judul']); ?></h4>
                    <p>✍️ <?php echo htmlspecialchars($p['pengarang'] ?: '-'); ?> &nbsp;·&nbsp; 📂 <?php echo htmlspecialchars($p['kategori'] ?: '-'); ?></p>
                </div>
                <div class="pinjam-right">
                    <div class="due">Harus kembali: <strong><?php echo $p['tgl_kembali_rencana']; ?></strong></div>
                    <?php echo $sbadge; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="no-data">
                <span class="ico">📭</span>
                Kamu tidak sedang meminjam buku apapun.
            </div>
            <?php endif; ?>
        </div>
        <?php if ($ada_terlambat): ?>
        <div class="ucard" style="border-left: 4px solid #dc2626; background: rgba(239,68,68,0.03);">
            <p style="font-size:13px; color:#991b1b; margin:0;">
                💡 Kamu memiliki buku yang terlambat dikembalikan. Denda dihitung <strong>Rp 5.000 per hari</strong> dari tanggal jatuh tempo. Segera hubungi petugas perpustakaan.
            </p>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== RIWAYAT ===== -->
    <div id="up-riwayat" class="upanel">
        <div class="ucard">
            <div class="ucard-header">
                <h3>📋 Riwayat Peminjaman</h3>
                <span class="count-badge"><?php echo count($riwayat); ?> catatan</span>
            </div>
            <?php if (count($riwayat) > 0):
                foreach ($riwayat as $r):
                    $denda = (int)$r['denda'];
            ?>
            <div class="pinjam-item">
                <div class="pinjam-ico ico-kembali">✅</div>
                <div class="pinjam-detail">
                    <h4><?php echo htmlspecialchars($r['judul']); ?></h4>
                    <p>✍️ <?php echo htmlspecialchars($r['pengarang'] ?: '-'); ?></p>
                </div>
                <div class="pinjam-right">
                    <div class="due">Dikembalikan: <strong><?php echo $r['tgl_kembali_aktual'] ?: '-'; ?></strong></div>
                    <?php if ($denda > 0): ?>
                    <span class="badge-denda">Denda: Rp <?php echo number_format($denda,0,',','.'); ?></span>
                    <?php else: ?>
                    <span class="badge-kembali">Tepat waktu</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="no-data">
                <span class="ico">📭</span>
                Belum ada riwayat peminjaman.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== KATALOG ===== -->
    <div id="up-katalog" class="upanel">
        <div class="ucard">
            <div class="ucard-header">
                <h3>📖 Katalog Buku Perpustakaan</h3>
                <span class="count-badge"><?php echo count($katalog); ?> buku</span>
            </div>
            <form action="" method="GET" class="katalog-toolbar">
                <input type="hidden" name="tab" value="katalog">
                <input type="text" name="search" placeholder="🔍 Cari judul atau pengarang..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategori_list as $k): ?>
                    <option value="<?php echo htmlspecialchars($k); ?>" <?php echo $kategori_filter===$k?'selected':''; ?>><?php echo htmlspecialchars($k); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Cari</button>
                <?php if (!empty($search)||!empty($kategori_filter)): ?>
                <a href="dashboard_user.php" class="btn-reset">✕ Reset</a>
                <?php endif; ?>
            </form>
            <?php if (count($katalog) > 0): ?>
            <div class="book-grid">
                <?php
                $icons = ['Fiksi'=>'📕','Non-Fiksi'=>'📗','Teknologi'=>'💻','Sejarah'=>'🏛️','Anak-anak'=>'🎨','Referensi'=>'📘','Seni'=>'🎭'];
                foreach ($katalog as $buku):
                    $cc = $cover_map[$buku['kategori']] ?? 'bc-def';
                    $ico = $icons[$buku['kategori']] ?? '📖';
                ?>
                <div class="book-card">
                    <div class="book-cover <?php echo $cc; ?>">
                        <?php echo $ico; ?>
                        <span class="<?php echo $buku['stok']>0?'stok-ok':'stok-no'; ?>">
                            <?php echo $buku['stok']>0 ? '✓ Ada' : '✗ Habis'; ?>
                        </span>
                    </div>
                    <div class="book-info">
                        <h4><?php echo htmlspecialchars($buku['judul']); ?></h4>
                        <div class="aut">✍️ <?php echo htmlspecialchars($buku['pengarang']?:'-'); ?></div>
                        <div class="bot">
                            <span class="kat-pill"><?php echo htmlspecialchars($buku['kategori']?:'Umum'); ?></span>
                            <span class="yr-txt"><?php echo $buku['tahun_terbit']?:'-'; ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-data">
                <span class="ico">🔍</span>
                Tidak ada buku yang sesuai pencarian.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== PROFIL ===== -->
    <div id="up-profil" class="upanel">
        <div class="ucard">
            <div class="ucard-header"><h3>👤 Informasi Akun Saya</h3></div>
            <div style="display:flex; align-items:center; gap:18px; padding-bottom:18px; border-bottom:1px solid #f0f2f8; margin-bottom:18px;">
                <div style="width:60px; height:60px; border-radius:50%; background:#e94560; display:flex; align-items:center; justify-content:center; font-size:26px; font-weight:800; color:#fff; flex-shrink:0;">
                    <?php echo strtoupper(substr($member['nama'], 0, 1)); ?>
                </div>
                <div>
                    <div style="font-size:18px; font-weight:800; color:#1a1a2e;"><?php echo htmlspecialchars($member['nama']); ?></div>
                    <div style="font-size:12px; color:#9da3c7; margin-top:2px;">Anggota Aktif</div>
                    <span style="display:inline-block; margin-top:5px; font-size:11px; padding:2px 10px; background:rgba(16,185,129,0.12); color:#059669; border-radius:20px; font-weight:600;">● Aktif</span>
                </div>
            </div>
            <div class="member-info-grid">
                <div class="info-row">
                    <span class="lbl">📧 Email</span>
                    <span class="val"><?php echo htmlspecialchars($member['email'] ?: '-'); ?></span>
                </div>
                <div class="info-row">
                    <span class="lbl">📞 No. Telepon</span>
                    <span class="val"><?php echo htmlspecialchars($member['no_telp'] ?: '-'); ?></span>
                </div>
                <div class="info-row" style="grid-column:1/-1;">
                    <span class="lbl">📍 Alamat</span>
                    <span class="val"><?php echo htmlspecialchars($member['alamat'] ?: '-'); ?></span>
                </div>
                <div class="info-row">
                    <span class="lbl">📅 Terdaftar Sejak</span>
                    <span class="val"><?php echo date('d M Y', strtotime($member['tgl_daftar'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="lbl">🆔 ID Member</span>
                    <span class="val">#<?php echo str_pad($member['id_member'], 4, '0', STR_PAD_LEFT); ?></span>
                </div>
            </div>
        </div>
        <div class="ucard" style="border-left:4px solid #f7b731; background:rgba(247,183,49,0.03);">
            <p style="font-size:13px; color:#92400e; margin:0;">
                💡 Untuk mengubah data profil atau password, silakan hubungi petugas perpustakaan.
            </p>
        </div>
    </div>

</div>

<script>
function switchU(btn, panelId) {
    document.querySelectorAll('.utab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.upanel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(panelId).classList.add('active');
}
// Restore tab jika ada param
const p = new URLSearchParams(window.location.search).get('tab');
if (p === 'katalog') document.querySelectorAll('.utab-btn')[2].click();
else if (p === 'riwayat') document.querySelectorAll('.utab-btn')[1].click();
</script>
</body>
</html>
