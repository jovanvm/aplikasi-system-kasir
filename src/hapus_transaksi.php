<?php
session_start();
include 'koneksi.php';

// Proteksi: Hanya admin yang boleh hapus transaksi
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Ambil id dari URL dan pastikan berupa angka
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int) $_GET['id'];

    // Cek dulu apakah transaksi dengan id ini ada
    $cek = mysqli_query($conn, "SELECT id_transaksi FROM transaksi WHERE id_transaksi = '$id'");

    if (mysqli_num_rows($cek) === 1) {
        $hapus = mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi = '$id'");

        if ($hapus) {
            echo "<script>
                    alert('Transaksi berhasil dihapus.');
                    window.location = 'laporan.php';
                  </script>";
        } else {
            echo "<script>
                    alert('Gagal menghapus: " . mysqli_error($conn) . "');
                    window.location = 'laporan.php';
                  </script>";
        }
    } else {
        echo "<script>
                alert('Transaksi tidak ditemukan.');
                window.location = 'laporan.php';
              </script>";
    }
} else {
    // Jika tidak ada id valid, redirect
    header("Location: laporan.php");
    exit;
}
?>