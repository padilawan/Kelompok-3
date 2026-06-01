<?php
/**
 * PROSES LOGIN - Support Admin & User/Member
 */
session_start();
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        header("Location: ../pages/login.php?error=Username dan Password harus diisi!");
        exit();
    }

    $sql = "SELECT u.*, m.nama as nama_member, m.id_member as member_id 
            FROM tb_user u 
            LEFT JOIN tb_member m ON u.id_member = m.id_member
            WHERE u.username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();

        if (MD5($password) == $row['password']) {
            $_SESSION['id_user']   = $row['id_user'];
            $_SESSION['username']  = $row['username'];
            $_SESSION['role']      = $row['role'];

            if ($row['role'] === 'admin') {
                header("Location: ../pages/dashboard.php");
            } else {
                // role = 'user' / member
                $_SESSION['id_member']    = $row['member_id'];
                $_SESSION['nama_member']  = $row['nama_member'];
                header("Location: ../pages/dashboard_user.php");
            }
            exit();
        } else {
            header("Location: ../pages/login.php?error=Password salah!");
            exit();
        }
    } else {
        header("Location: ../pages/login.php?error=Username tidak ditemukan!");
        exit();
    }

    $stmt->close();
} else {
    header("Location: ../pages/login.php");
    exit();
}
$conn->close();
?>
