<?php
session_start();
include 'koneksi.php';

// --- LOGIKA 1: MENAMBAH BARANG ---
if (isset($_GET['id']) || isset($_POST['id_menu'])) {
    
    // Ambil ID menu (bisa dari link GET atau form POST)
    $id_menu = isset($_GET['id']) ? $_GET['id'] : $_POST['id_menu'];
    $qty     = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;

    // Bersihkan ID untuk keamanan database
    $id_menu = mysqli_real_escape_string($conn, $id_menu);

    // Ambil data stok terbaru dari database
    $query_stok = mysqli_query($conn, "SELECT stok FROM menu WHERE id_menu = '$id_menu'");
    $data_menu  = mysqli_fetch_assoc($query_stok);

    // Jika menu ditemukan di database
    if ($data_menu) {
        
        // Inisialisasi keranjang jika belum ada
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
        }

        // Hitung total qty (jumlah yang sudah ada di keranjang + jumlah baru yang ditambah)
        $qty_lama = isset($_SESSION['cart'][$id_menu]) ? $_SESSION['cart'][$id_menu] : 0;
        $total_qty_baru = $qty_lama + $qty;

        // Validasi stok
        if ($total_qty_baru <= $data_menu['stok']) {
            $_SESSION['cart'][$id_menu] = $total_qty_baru;
            
            // REVISI: Alihkan kembali ke index.php agar pelanggan bisa belanja lagi
            // Kita tambahkan parameter 'status=success' untuk memberikan notifikasi di index
            header("Location: index.php?status=success");
            exit;
        } else {
            echo "<script>alert('Gagal: Stok tidak mencukupi!'); window.location='index.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Gagal: Menu tidak ditemukan!'); window.location='index.php';</script>";
        exit;
    }
} 

// --- LOGIKA 2: MENGHAPUS ITEM DARI KERANJANG ---
if (isset($_GET['remove'])) {
    $id_hapus = $_GET['remove'];
    
    if (isset($_SESSION['cart'][$id_hapus])) {
        unset($_SESSION['cart'][$id_hapus]);
    }
    
    // Tetap arahkan ke keranjang.php jika sedang menghapus item di halaman keranjang
    header("Location: keranjang.php");
    exit;
}

// Jika file ini diakses tanpa parameter id atau remove, balikkan ke index
header("Location: index.php");
exit;