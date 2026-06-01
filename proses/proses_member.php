<?php
/**
 * PROSES MEMBER
 * =============================================
 * File ini memproses operasi CRUD member:
 * - Tambah member (INSERT)
 * - Edit member (UPDATE)
 * - Hapus member (DELETE)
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
// OPERASI 1: TAMBAH MEMBER (INSERT)
// ================================
if ($action === 'tambah') {
    // Validasi: apakah form ada yang kosong?
    if (empty($_POST['nama'])) {
        header("Location: ../pages/member.php?error=Nama harus diisi!");
        exit();
    }

    // Ambil data dari form
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $no_telp = $_POST['no_telp'];
    $alamat = $_POST['alamat'];

    // Query INSERT
    $sql = "INSERT INTO tb_member (nama, email, no_telp, alamat) 
            VALUES (?, ?, ?, ?)";

    // Prepare & execute
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $nama, $email, $no_telp, $alamat);

    if ($stmt->execute()) {
        // Berhasil
        header("Location: ../pages/member.php?success=Member berhasil ditambahkan!");
        exit();
    } else {
        // Gagal
        header("Location: ../pages/member.php?error=Gagal tambah member: " . $conn->error);
        exit();
    }

    $stmt->close();
}

// ================================
// OPERASI 2: EDIT MEMBER (UPDATE)
// ================================
else if ($action === 'edit') {
    // Validasi
    if (empty($_POST['id_member']) || empty($_POST['nama'])) {
        header("Location: ../pages/member.php?error=Data tidak valid!");
        exit();
    }

    // Ambil data
    $id_member = $_POST['id_member'];
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $no_telp = $_POST['no_telp'];
    $alamat = $_POST['alamat'];

    // Query UPDATE
    $sql = "UPDATE tb_member 
            SET nama = ?, email = ?, no_telp = ?, alamat = ? 
            WHERE id_member = ?";

    // Prepare & execute
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $nama, $email, $no_telp, $alamat, $id_member);

    if ($stmt->execute()) {
        // Berhasil
        header("Location: ../pages/member.php?success=Member berhasil diubah!");
        exit();
    } else {
        // Gagal
        header("Location: ../pages/member.php?error=Gagal edit member: " . $conn->error);
        exit();
    }

    $stmt->close();
}

// ================================
// OPERASI 3: HAPUS MEMBER (DELETE)
// ================================
else if ($action === 'hapus') {
    // Validasi
    if (empty($_GET['id'])) {
        header("Location: ../pages/member.php?error=ID member tidak valid!");
        exit();
    }

    $id_member = $_GET['id'];

    // Query DELETE
    $sql = "DELETE FROM tb_member WHERE id_member = ?";

    // Prepare & execute
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_member);

    if ($stmt->execute()) {
        // Berhasil
        header("Location: ../pages/member.php?success=Member berhasil dihapus!");
        exit();
    } else {
        // Gagal
        header("Location: ../pages/member.php?error=Gagal hapus member: " . $conn->error);
        exit();
    }

    $stmt->close();
}

// Kalau action tidak dikenali
else {
    header("Location: ../pages/member.php?error=Action tidak dikenali!");
    exit();
}

$conn->close();
?>