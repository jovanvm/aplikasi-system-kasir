<?php
session_start();
include 'koneksi.php';

// Proteksi: Hanya admin yang boleh hapus
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // Cegah admin menghapus dirinya sendiri (Opsional tapi disarankan)
    if ($id == $_SESSION['id_user']) { // Sesuaikan nama kolom ID user kamu
        echo "<script>alert('Anda tidak bisa menghapus akun sendiri!'); window.location='kelola_user.php';</script>";
        exit;
    }

    $query = "DELETE FROM users WHERE id_user = '$id'"; // Sesuaikan nama tabel & kolom ID

    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Pengguna berhasil dihapus!'); window.location='kelola_user.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
} else {
    header("Location: kelola_user.php");
}
?>