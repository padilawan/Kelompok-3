<?php
/**
 * HALAMAN USER - Portal Anggota Perpustakaan
 * Tampilan publik untuk anggota melihat koleksi buku & status peminjaman
 */
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php?error=Silakan login terlebih dahulu!");
    exit();
}
require_once '../config/koneksi.php';

// Ambil semua buku
$search = $_GET['search'] ?? '';
$kategori_filter = $_GET['kategori'] ?? '';

$sql = "SELECT * FROM tb_buku WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (judul LIKE ? OR pengarang LIKE ? OR penerbit LIKE ?)";
    $s = "%$search%";
    $params = [$s, $s, $s];
    $types = "sss";
}
if (!empty($kategori_filter)) {
    $sql .= " AND kategori = ?";
    $params[] = $kategori_filter;
    $types .= "s";
}
$sql .= " ORDER BY judul ASC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query($sql);
}
$bukus = [];
while ($row = $result->fetch_assoc()) { $bukus[] = $row; }

// Ambil semua kategori untuk filter
$kategori_list = [];
$res_kat = $conn->query("SELECT DISTINCT kategori FROM tb_buku WHERE kategori != '' ORDER BY kategori");
while ($r = $res_kat->fetch_assoc()) { $kategori_list[] = $r['kategori']; }

// Statistik singkat
$total_buku = $conn->query("SELECT COUNT(*) as t FROM tb_buku")->fetch_assoc()['t'];
$total_tersedia = $conn->query("SELECT COUNT(*) as t FROM tb_buku WHERE stok > 0")->fetch_assoc()['t'];
$total_member = $conn->query("SELECT COUNT(*) as t FROM tb_member WHERE status='aktif'")->fetch_assoc()['t'];
$total_dipinjam = $conn->query("SELECT COUNT(*) as t FROM tb_peminjaman WHERE status='dipinjam'")->fetch_assoc()['t'];

// Buku populer (paling banyak dipinjam)
$buku_populer = [];
$res_pop = $conn->query("SELECT b.*, COUNT(p.id_pinjam) as jml_pinjam FROM tb_buku b LEFT JOIN tb_peminjaman p ON b.id_buku = p.id_buku GROUP BY b.id_buku ORDER BY jml_pinjam DESC LIMIT 6");
while ($r = $res_pop->fetch_assoc()) { $buku_populer[] = $r; }

// Peminjaman aktif (sedang dipinjam)
$peminjaman_aktif = [];
$res_pinjam = $conn->query("SELECT p.*, m.nama as nama_member, b.judul as judul_buku, b.pengarang FROM tb_peminjaman p JOIN tb_member m ON p.id_member = m.id_member JOIN tb_buku b ON p.id_buku = b.id_buku WHERE p.status = 'dipinjam' ORDER BY p.tgl_kembali_rencana ASC LIMIT 10");
while ($r = $res_pinjam->fetch_assoc()) { $peminjaman_aktif[] = $r; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Member - Perpustakaan</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* ===== USER PORTAL STYLES ===== */
        .user-hero {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            border-radius: var(--radius-lg);
            padding: 40px 36px;
            margin-bottom: 28px;
            position: relative;
            overflow: hidden;
            color: white;
        }
        .user-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 280px; height: 280px;
            background: radial-gradient(circle, rgba(233,69,96,0.25) 0%, transparent 70%);
            border-radius: 50%;
        }
        .user-hero::after {
            content: '📚';
            position: absolute;
            right: 36px; top: 50%;
            transform: translateY(-50%);
            font-size: 80px;
            opacity: 0.15;
        }
        .user-hero h2 {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        .user-hero p {
            color: rgba(255,255,255,0.65);
            font-size: 15px;
            margin-bottom: 24px;
        }
        .hero-stats {
            display: flex;
            gap: 28px;
            flex-wrap: wrap;
        }
        .hero-stat {
            text-align: center;
        }
        .hero-stat .num {
            font-size: 28px;
            font-weight: 800;
            color: #e94560;
            display: block;
            line-height: 1;
        }
        .hero-stat .lbl {
            font-size: 12px;
            color: rgba(255,255,255,0.55);
            margin-top: 4px;
        }

        /* ===== TABS NAV ===== */
        .portal-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 2px solid var(--border);
            padding-bottom: 0;
        }
        .portal-tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            cursor: pointer;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            border-radius: 6px 6px 0 0;
            transition: all 0.2s;
        }
        .portal-tab-btn:hover { color: var(--accent); background: rgba(233,69,96,0.05); }
        .portal-tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }

        /* ===== BUKU GRID ===== */
        .books-toolbar {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .books-toolbar form {
            display: flex;
            gap: 8px;
            flex: 1;
            min-width: 260px;
        }
        .books-toolbar input[type="text"] {
            flex: 1;
            padding: 10px 16px;
            border: 2px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--surface);
            font-family: inherit;
            font-size: 14px;
            color: var(--text-primary);
            outline: none;
            transition: border 0.2s;
        }
        .books-toolbar input[type="text"]:focus { border-color: var(--accent); }
        .books-toolbar select {
            padding: 10px 14px;
            border: 2px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--surface);
            font-family: inherit;
            font-size: 14px;
            color: var(--text-primary);
            cursor: pointer;
            outline: none;
        }
        .books-toolbar button[type="submit"] {
            padding: 10px 20px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .books-toolbar button[type="submit"]:hover { background: var(--accent-hover); }

        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .book-card {
            background: var(--surface);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }
        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }
        .book-cover {
            height: 140px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            position: relative;
        }
        .book-cover-fiksi { background: linear-gradient(135deg, #e94560, #c73652); }
        .book-cover-nonfiksi { background: linear-gradient(135deg, #1a1a2e, #16213e); }
        .book-cover-teknologi { background: linear-gradient(135deg, #0f9b8e, #13c4b4); }
        .book-cover-sejarah { background: linear-gradient(135deg, #f7b731, #ff8c00); }
        .book-cover-anak { background: linear-gradient(135deg, #a855f7, #7c3aed); }
        .book-cover-referensi { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .book-cover-seni { background: linear-gradient(135deg, #ec4899, #be185d); }
        .book-cover-default { background: linear-gradient(135deg, #64748b, #475569); }

        .book-stok-badge {
            position: absolute;
            top: 8px; right: 8px;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            color: white;
        }
        .stok-ada { background: rgba(16,185,129,0.9); }
        .stok-habis { background: rgba(239,68,68,0.9); }

        .book-info {
            padding: 14px;
        }
        .book-info h4 {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 4px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .book-info .author {
            font-size: 11px;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .book-info .meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .book-info .kategori-tag {
            font-size: 10px;
            padding: 2px 8px;
            background: rgba(233,69,96,0.1);
            color: var(--accent);
            border-radius: 20px;
            font-weight: 600;
        }
        .book-info .tahun {
            font-size: 11px;
            color: var(--text-muted);
        }

        /* ===== POPULER SECTION ===== */
        .populer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 14px;
            margin-bottom: 24px;
        }
        .populer-card {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 16px;
            display: flex;
            gap: 14px;
            align-items: center;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s;
        }
        .populer-card:hover { transform: translateX(4px); }
        .populer-rank {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
            background: linear-gradient(135deg, #f7b731, #ff8c00);
        }
        .populer-info h4 {
            font-size: 13px; font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 2px;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .populer-info span {
            font-size: 11px; color: var(--text-muted);
        }
        .populer-pinjam {
            margin-left: auto;
            font-size: 11px;
            background: rgba(233,69,96,0.1);
            color: var(--accent);
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 600;
            flex-shrink: 0;
        }

        /* ===== PEMINJAMAN AKTIF ===== */
        .pinjam-list { display: flex; flex-direction: column; gap: 12px; }
        .pinjam-item {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 16px 20px;
            display: flex;
            gap: 16px;
            align-items: center;
            box-shadow: var(--shadow-sm);
        }
        .pinjam-icon {
            width: 44px; height: 44px;
            background: linear-gradient(135deg, #e94560, #c73652);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .pinjam-detail { flex: 1; min-width: 0; }
        .pinjam-detail h4 { font-size: 14px; font-weight: 700; color: var(--text-primary); margin-bottom: 2px; }
        .pinjam-detail p { font-size: 12px; color: var(--text-muted); }
        .pinjam-dates { text-align: right; flex-shrink: 0; }
        .pinjam-dates .due { font-size: 12px; color: var(--text-secondary); }
        .pinjam-dates .due span { font-weight: 700; }
        .pinjam-dates .status-badge {
            margin-top: 4px;
            display: inline-block;
            font-size: 11px;
            padding: 2px 10px;
            border-radius: 20px;
            font-weight: 600;
        }
        .badge-aman { background: rgba(16,185,129,0.12); color: #059669; }
        .badge-mepet { background: rgba(247,183,49,0.15); color: #d97706; }
        .badge-lewat { background: rgba(239,68,68,0.12); color: #dc2626; }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .empty-state .icon { font-size: 52px; margin-bottom: 12px; display: block; }
        .empty-state p { font-size: 15px; }

        /* ===== SECTION HEADER ===== */
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }
        .section-header h3 {
            font-size: 17px;
            font-weight: 700;
            color: var(--text-primary);
        }
        .section-header .count-badge {
            font-size: 12px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 3px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
        .portal-section { margin-bottom: 32px; }
    </style>
</head>
<body>
<?php include '../includes/sidebar.php'; ?>

    <!-- HERO BANNER -->
    <div class="user-hero">
        <h2>📖 Portal Anggota Perpustakaan</h2>
        <p>Temukan buku favoritmu & pantau status peminjaman</p>
        <div class="hero-stats">
            <div class="hero-stat">
                <span class="num"><?php echo $total_buku; ?></span>
                <span class="lbl">Total Buku</span>
            </div>
            <div class="hero-stat">
                <span class="num"><?php echo $total_tersedia; ?></span>
                <span class="lbl">Tersedia</span>
            </div>
            <div class="hero-stat">
                <span class="num"><?php echo $total_member; ?></span>
                <span class="lbl">Member Aktif</span>
            </div>
            <div class="hero-stat">
                <span class="num"><?php echo $total_dipinjam; ?></span>
                <span class="lbl">Sedang Dipinjam</span>
            </div>
        </div>
    </div>

    <!-- TAB NAVIGATION -->
    <div class="portal-tabs">
        <button class="portal-tab-btn active" onclick="switchPortalTab(event, 'tab-katalog')">📖 Katalog Buku</button>
        <button class="portal-tab-btn" onclick="switchPortalTab(event, 'tab-populer')">🔥 Buku Populer</button>
        <button class="portal-tab-btn" onclick="switchPortalTab(event, 'tab-dipinjam')">📤 Sedang Dipinjam</button>
    </div>

    <!-- ===== TAB: KATALOG BUKU ===== -->
    <div id="tab-katalog" class="portal-tab-content">
        <div class="books-toolbar">
            <form action="" method="GET">
                <input type="hidden" name="tab" value="katalog">
                <input type="text" name="search" placeholder="🔍 Cari judul, pengarang, penerbit..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategori_list as $kat): ?>
                    <option value="<?php echo htmlspecialchars($kat); ?>" <?php echo $kategori_filter === $kat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($kat); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Cari</button>
                <?php if (!empty($search) || !empty($kategori_filter)): ?>
                <a href="user.php" style="padding: 10px 16px; background: var(--surface-2); border: 2px solid var(--border); border-radius: var(--radius-sm); font-size: 13px; font-weight: 600; color: var(--text-secondary); cursor: pointer; text-decoration: none;">✕ Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="section-header">
            <h3>📚 Koleksi Buku</h3>
            <span class="count-badge"><?php echo count($bukus); ?> buku ditemukan</span>
        </div>

        <?php if (count($bukus) > 0): ?>
        <div class="book-grid">
            <?php
            $cover_map = [
                'Fiksi' => 'book-cover-fiksi',
                'Non-Fiksi' => 'book-cover-nonfiksi',
                'Teknologi' => 'book-cover-teknologi',
                'Sejarah' => 'book-cover-sejarah',
                'Anak-anak' => 'book-cover-anak',
                'Referensi' => 'book-cover-referensi',
                'Seni' => 'book-cover-seni',
            ];
            $icons_map = [
                'Fiksi' => '📕', 'Non-Fiksi' => '📗', 'Teknologi' => '💻',
                'Sejarah' => '🏛️', 'Anak-anak' => '🎨', 'Referensi' => '📘', 'Seni' => '🎭',
            ];
            foreach ($bukus as $buku):
                $cover_class = $cover_map[$buku['kategori']] ?? 'book-cover-default';
                $icon = $icons_map[$buku['kategori']] ?? '📖';
            ?>
            <div class="book-card">
                <div class="book-cover <?php echo $cover_class; ?>">
                    <?php echo $icon; ?>
                    <span class="book-stok-badge <?php echo $buku['stok'] > 0 ? 'stok-ada' : 'stok-habis'; ?>">
                        <?php echo $buku['stok'] > 0 ? '✓ Tersedia' : '✗ Habis'; ?>
                    </span>
                </div>
                <div class="book-info">
                    <h4><?php echo htmlspecialchars($buku['judul']); ?></h4>
                    <div class="author">✍️ <?php echo htmlspecialchars($buku['pengarang'] ?: '-'); ?></div>
                    <div class="meta">
                        <span class="kategori-tag"><?php echo htmlspecialchars($buku['kategori'] ?: 'Umum'); ?></span>
                        <span class="tahun"><?php echo $buku['tahun_terbit'] ?: '-'; ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <span class="icon">🔍</span>
            <p>Tidak ada buku yang sesuai pencarian.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== TAB: POPULER ===== -->
    <div id="tab-populer" class="portal-tab-content" style="display:none;">
        <div class="section-header" style="margin-bottom: 20px;">
            <h3>🔥 Buku Paling Populer</h3>
            <span class="count-badge">Top 6</span>
        </div>
        <div class="populer-grid">
            <?php
            $rank_icons = ['🥇','🥈','🥉','4️⃣','5️⃣','6️⃣'];
            foreach ($buku_populer as $idx => $buku): ?>
            <div class="populer-card">
                <div class="populer-rank"><?php echo $rank_icons[$idx] ?? ($idx+1); ?></div>
                <div class="populer-info">
                    <h4><?php echo htmlspecialchars($buku['judul']); ?></h4>
                    <span>✍️ <?php echo htmlspecialchars($buku['pengarang'] ?: '-'); ?></span><br>
                    <span>📂 <?php echo htmlspecialchars($buku['kategori'] ?: 'Umum'); ?></span>
                </div>
                <span class="populer-pinjam"><?php echo $buku['jml_pinjam']; ?>x pinjam</span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($buku_populer)): ?>
            <div class="empty-state" style="grid-column: 1/-1;">
                <span class="icon">📭</span><p>Belum ada data peminjaman</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== TAB: SEDANG DIPINJAM ===== -->
    <div id="tab-dipinjam" class="portal-tab-content" style="display:none;">
        <div class="section-header" style="margin-bottom: 20px;">
            <h3>📤 Buku Sedang Dipinjam</h3>
            <span class="count-badge"><?php echo count($peminjaman_aktif); ?> peminjaman aktif</span>
        </div>
        <?php if (count($peminjaman_aktif) > 0): ?>
        <div class="pinjam-list">
            <?php foreach ($peminjaman_aktif as $p):
                $today = new DateTime();
                $due = new DateTime($p['tgl_kembali_rencana']);
                $diff = $today->diff($due)->days;
                $is_late = $today > $due;
                $status_class = $is_late ? 'badge-lewat' : ($diff <= 2 ? 'badge-mepet' : 'badge-aman');
                $status_label = $is_late ? '⚠️ Terlambat ' . $today->diff($due)->days . ' hari' : ($diff <= 2 ? "⏳ {$diff} hari lagi" : "✅ {$diff} hari lagi");
            ?>
            <div class="pinjam-item">
                <div class="pinjam-icon">📤</div>
                <div class="pinjam-detail">
                    <h4><?php echo htmlspecialchars($p['judul_buku']); ?></h4>
                    <p>✍️ <?php echo htmlspecialchars($p['pengarang']); ?> &nbsp;|&nbsp; 👤 <?php echo htmlspecialchars($p['nama_member']); ?></p>
                </div>
                <div class="pinjam-dates">
                    <div class="due">Harus kembali: <span><?php echo $p['tgl_kembali_rencana']; ?></span></div>
                    <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_label; ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <span class="icon">✅</span>
            <p>Tidak ada buku yang sedang dipinjam saat ini.</p>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function switchPortalTab(event, tabId) {
            document.querySelectorAll('.portal-tab-content').forEach(t => t.style.display = 'none');
            document.querySelectorAll('.portal-tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabId).style.display = 'block';
            event.target.classList.add('active');
        }

        // Restore tab from URL
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab');
        if (activeTab === 'populer') {
            document.querySelectorAll('.portal-tab-btn')[1].click();
        } else if (activeTab === 'dipinjam') {
            document.querySelectorAll('.portal-tab-btn')[2].click();
        }
    </script>

<?php include '../includes/sidebar_close.php'; ?>
</body>
</html>
