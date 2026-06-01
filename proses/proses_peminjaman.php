<?php
/**
 * PROSES PEMINJAMAN
 * =============================================
 * File ini memproses operasi peminjaman:
 * - Tambah peminjaman (INSERT)
 * - Pengembalian buku (UPDATE)
 * - Update stok buku
 */

session_start();

// Proteksi: cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../pages/login.php?error=Silakan login terlebih dahulu!");
    exit();
}

// Include koneksi
require_once '../config/koneksi.php';

// Ambil action
$action = $_POST['action'] ?? '';

// ================================
// OPERASI 1: TAMBAH PEMINJAMAN
// ================================
if ($action === 'tambah') {
    // Validasi
    if (empty($_POST['id_member']) || empty($_POST['id_buku']) || 
        empty($_POST['tgl_pinjam']) || empty($_POST['tgl_kembali_rencana'])) {
        header("Location: ../pages/peminjaman.php?error=Semua field harus diisi!");
        exit();
    }

    $id_member = $_POST['id_member'];
    $id_buku = $_POST['id_buku'];
    $tgl_pinjam = $_POST['tgl_pinjam'];
    $tgl_kembali_rencana = $_POST['tgl_kembali_rencana'];

    // MULAI TRANSAKSI
    $conn->begin_transaction();

    try {
        // Step 1: INSERT ke tb_peminjaman
        $sql_insert = "INSERT INTO tb_peminjaman 
                       (id_member, id_buku, tgl_pinjam, tgl_kembali_rencana, status) 
                       VALUES (?, ?, ?, ?, 'dipinjam')";
        
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param("iiss", $id_member, $id_buku, $tgl_pinjam, $tgl_kembali_rencana);
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal insert peminjaman: " . $stmt->error);
        }

        // Step 2: UPDATE stok buku (kurangi 1)
        $sql_update_stok = "UPDATE tb_buku SET stok = stok - 1 WHERE id_buku = ?";
        
        $stmt2 = $conn->prepare($sql_update_stok);
        $stmt2->bind_param("i", $id_buku);
        
        if (!$stmt2->execute()) {
            throw new Exception("Gagal update stok: " . $stmt2->error);
        }

        // COMMIT TRANSAKSI
        $conn->commit();

        header("Location: ../pages/peminjaman.php?success=Peminjaman berhasil ditambahkan!");
        exit();

    } catch (Exception $e) {
        // ROLLBACK kalau ada error
        $conn->rollback();
        header("Location: ../pages/peminjaman.php?error=" . urlencode($e->getMessage()));
        exit();
    }

    $stmt->close();
    $stmt2->close();
}

// ================================
// OPERASI 2: PENGEMBALIAN BUKU
// ================================
else if ($action === 'kembali') {
    // Validasi
    if (empty($_POST['id_pinjam']) || empty($_POST['tgl_kembali_aktual'])) {
        header("Location: ../pages/peminjaman.php?error=Data tidak valid!");
        exit();
    }

    $id_pinjam = $_POST['id_pinjam'];
    $tgl_kembali_aktual = $_POST['tgl_kembali_aktual'];

    // MULAI TRANSAKSI
    $conn->begin_transaction();

    try {
        // Step 1: Ambil data peminjaman untuk cek id_buku
        $sql_cek = "SELECT id_buku, tgl_kembali_rencana FROM tb_peminjaman WHERE id_pinjam = ?";
        $stmt_cek = $conn->prepare($sql_cek);
        $stmt_cek->bind_param("i", $id_pinjam);
        $stmt_cek->execute();
        $result_cek = $stmt_cek->get_result();

        if ($result_cek->num_rows == 0) {
            throw new Exception("Data peminjaman tidak ditemukan!");
        }

        $row_cek = $result_cek->fetch_assoc();
        $id_buku = $row_cek['id_buku'];
        $tgl_rencana = $row_cek['tgl_kembali_rencana'];

        // Step 2: Hitung denda
        $date1 = new DateTime($tgl_rencana);
        $date2 = new DateTime($tgl_kembali_aktual);
        $interval = $date1->diff($date2);
        $hari_terlambat = $interval->days;
        $denda = ($hari_terlambat > 0) ? $hari_terlambat * 5000 : 0;

        // Step 3: UPDATE tb_peminjaman (set status & tgl_kembali)
        $sql_update_peminjaman = "UPDATE tb_peminjaman 
                                  SET status = 'dikembalikan', 
                                      tgl_kembali_aktual = ?,
                                      denda = ?
                                  WHERE id_pinjam = ?";
        
        $stmt_update = $conn->prepare($sql_update_peminjaman);
        $stmt_update->bind_param("sii", $tgl_kembali_aktual, $denda, $id_pinjam);
        
        if (!$stmt_update->execute()) {
            throw new Exception("Gagal update peminjaman: " . $stmt_update->error);
        }

        // Step 4: UPDATE stok buku (tambah 1)
        $sql_update_stok = "UPDATE tb_buku SET stok = stok + 1 WHERE id_buku = ?";
        
        $stmt_stok = $conn->prepare($sql_update_stok);
        $stmt_stok->bind_param("i", $id_buku);
        
        if (!$stmt_stok->execute()) {
            throw new Exception("Gagal update stok: " . $stmt_stok->error);
        }

        // COMMIT TRANSAKSI
        $conn->commit();

        $pesan = "Buku berhasil dikembalikan!";
        if ($denda > 0) {
            $pesan .= " Denda: Rp " . number_format($denda, 0, ',', '.');
        }

        header("Location: ../pages/peminjaman.php?success=" . urlencode($pesan));
        exit();

    } catch (Exception $e) {
        // ROLLBACK kalau ada error
        $conn->rollback();
        header("Location: ../pages/peminjaman.php?error=" . urlencode($e->getMessage()));
        exit();
    }

    $stmt_cek->close();
    $stmt_update->close();
    $stmt_stok->close();
}

// Kalau action tidak dikenali
else {
    header("Location: ../pages/peminjaman.php?error=Action tidak dikenali!");
    exit();
}

$conn->close();
?>