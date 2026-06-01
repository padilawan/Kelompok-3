<?php
/**
 * PROSES BUKU
 * =============================================
 * File ini memproses operasi CRUD buku:
 * - Tambah buku (INSERT)
 * - Edit buku (UPDATE)
 * - Hapus buku (DELETE)
 */

session_start();

// Proteksi: cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../pages/login.php?error=Silakan login terlebih dahulu!");
    exit();
}

// Include koneksi
require_once '../config/koneksi.php';

// Ambil action dari request
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ================================
// OPERASI 1: TAMBAH BUKU (INSERT)
// ================================
if ($action === 'tambah') {
    // Validasi: apakah form ada yang kosong?
    if (empty($_POST['judul']) || empty($_POST['stok'])) {
        header("Location: ../pages/buku.php?error=Judul dan Stok harus diisi!");
        exit();
    }

    // Ambil data dari form
    $judul = $_POST['judul'];
    $pengarang = $_POST['pengarang'];
    $penerbit = $_POST['penerbit'];
    $kategori = $_POST['kategori'];
    $tahun_terbit = $_POST['tahun_terbit'];
    $stok = $_POST['stok'];

    // Query INSERT
    $sql = "INSERT INTO tb_buku (judul, pengarang, penerbit, kategori, tahun_terbit, stok) 
            VALUES (?, ?, ?, ?, ?, ?)";

    // Prepare & execute
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssii", $judul, $pengarang, $penerbit, $kategori, $tahun_terbit, $stok);

    if ($stmt->execute()) {
        // Berhasil
        header("Location: ../pages/buku.php?success=Buku berhasil ditambahkan!");
        exit();
    } else {
        // Gagal
        header("Location: ../pages/buku.php?error=Gagal tambah buku: " . $conn->error);
        exit();
    }

    $stmt->close();
}

// ================================
// OPERASI 2: EDIT BUKU (UPDATE)
// ================================
else if ($action === 'edit') {
    // Validasi
    if (empty($_POST['id_buku']) || empty($_POST['judul']) || empty($_POST['stok'])) {
        header("Location: ../pages/buku.php?error=Data tidak valid!");
        exit();
    }

    // Ambil data
    $id_buku = $_POST['id_buku'];
    $judul = $_POST['judul'];
    $pengarang = $_POST['pengarang'];
    $penerbit = $_POST['penerbit'];
    $kategori = $_POST['kategori'];
    $tahun_terbit = $_POST['tahun_terbit'];
    $stok = $_POST['stok'];

    // Query UPDATE
    $sql = "UPDATE tb_buku 
            SET judul = ?, pengarang = ?, penerbit = ?, kategori = ?, tahun_terbit = ?, stok = ? 
            WHERE id_buku = ?";

    // Prepare & execute
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssioi", $judul, $pengarang, $penerbit, $kategori, $tahun_terbit, $stok, $id_buku);

    if ($stmt->execute()) {
        // Berhasil
        header("Location: ../pages/buku.php?success=Buku berhasil diubah!");
        exit();
    } else {
        // Gagal
        header("Location: ../pages/buku.php?error=Gagal edit buku: " . $conn->error);
        exit();
    }

    $stmt->close();
}

// ================================
// OPERASI 3: HAPUS BUKU (DELETE)
// ================================
else if ($action === 'hapus') {
    // Validasi
    if (empty($_GET['id'])) {
        header("Location: ../pages/buku.php?error=ID buku tidak valid!");
        exit();
    }

    $id_buku = $_GET['id'];

    // Query DELETE
    $sql = "DELETE FROM tb_buku WHERE id_buku = ?";

    // Prepare & execute
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_buku);

    if ($stmt->execute()) {
        // Berhasil
        header("Location: ../pages/buku.php?success=Buku berhasil dihapus!");
        exit();
    } else {
        // Gagal
        header("Location: ../pages/buku.php?error=Gagal hapus buku: " . $conn->error);
        exit();
    }

    $stmt->close();
}

// Kalau action tidak dikenali
else {
    header("Location: ../pages/buku.php?error=Action tidak dikenali!");
    exit();
}

$conn->close();
?>