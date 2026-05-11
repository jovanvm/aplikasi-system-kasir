<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_pelanggan = $_POST['nama_pelanggan'];
    $no_hp          = $_POST['no_hp'];
    $metode         = $_POST['metode_pembayaran'];
    $tgl            = date('Y-m-d H:i:s');
    $total_harga    = 0;
    $nama_file      = "";

    // Logika Upload Gambar
    if ($metode == 'Transfer' && isset($_FILES['bukti_transfer'])) {
        $ekstensi_diperbolehkan = array('png', 'jpg', 'jpeg');
        $nama_file = time() . '_' . $_FILES['bukti_transfer']['name']; // Nama unik
        $x = explode('.', $nama_file);
        $ekstensi = strtolower(end($x));
        $file_tmp = $_FILES['bukti_transfer']['tmp_name'];

        if (in_array($ekstensi, $ekstensi_diperbolehkan) === true) {
            move_uploaded_file($file_tmp, 'assets/bukti/' . $nama_file);
        } else {
            echo "<script>alert('Format gambar harus JPG/PNG!'); window.history.back();</script>";
            exit;
        }
    }

    // Hitung total
    foreach ($_SESSION['cart'] as $id => $qty) {
        $res = mysqli_query($conn, "SELECT harga FROM menu WHERE id_menu = '$id'");
        $m = mysqli_fetch_assoc($res);
        $total_harga += ($m['harga'] * $qty);
    }

    $insert = mysqli_query($conn, "INSERT INTO transaksi (tgl_transaksi, nama_pelanggan, no_hp, metode_pembayaran, bukti_transfer, total_harga, status_pembayaran, status) 
              VALUES ('$tgl', '$nama_pelanggan', '$no_hp', '$metode', '$nama_file', '$total_harga', 'pending', 'proses')");

    if ($insert) {
        $id_transaksi = mysqli_insert_id($conn);
        foreach ($_SESSION['cart'] as $id => $qty) {
            mysqli_query($conn, "INSERT INTO detail_transaksi (id_transaksi, id_menu, jumlah) VALUES ('$id_transaksi', '$id', '$qty')");
            mysqli_query($conn, "UPDATE menu SET stok = stok - $qty WHERE id_menu = '$id'");
        }
        unset($_SESSION['cart']);
        echo "<script>alert('Pesanan Berhasil! Silahkan tunggu konfirmasi admin.'); window.location='index.php';</script>";
    }
}