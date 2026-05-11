<?php
session_start();
include 'koneksi.php';

// Proteksi: Cek apakah user sudah login dan apakah tombol bayar benar-benar ditekan
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['bayar'])) {
    // Mengambil data dari form dan membersihkannya
    $id_menu = mysqli_real_escape_string($conn, $_POST['id_menu']);
    $jumlah  = mysqli_real_escape_string($conn, $_POST['jumlah']);
    $metode  = mysqli_real_escape_string($conn, $_POST['metode_pembayaran']);
    
    // Mengambil ID User dari Session (Bukan manual 1 lagi)
    $id_user = $_SESSION['id_user'];

    // 1. Ambil data menu untuk cek harga dan stok terbaru
    $query_cek = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = '$id_menu'");
    $data_menu = mysqli_fetch_assoc($query_cek);

    // Cek apakah menu ditemukan
    if (!$data_menu) {
        echo "<script>alert('Menu tidak ditemukan!'); window.location='transaksi.php';</script>";
        exit;
    }

    // 2. Penanganan Error: Cek apakah stok mencukupi
    if ($jumlah > $data_menu['stok']) {
        echo "<script>alert('Gagal! Stok tersisa hanya " . $data_menu['stok'] . "'); window.location='transaksi.php';</script>";
    } else {
        // Hitung total harga
        $total_harga = $data_menu['harga'] * $jumlah;

        // 3. Simpan ke tabel transaksi (id_user sudah dinamis)
        $query_transaksi = "INSERT INTO transaksi (id_user, total_harga, metode_pembayaran, status_pembayaran) 
                           VALUES ('$id_user', '$total_harga', '$metode', 'lunas')";
        
        if (mysqli_query($conn, $query_transaksi)) {
            
            // 4. Update Stok Menu secara Real-time (Sesuai SRS)
            $stok_baru = $data_menu['stok'] - $jumlah;
            mysqli_query($conn, "UPDATE menu SET stok = '$stok_baru' WHERE id_menu = '$id_menu'");

            // 5. Berikan feedback sukses dan arahkan ke daftar menu/laporan
            echo "<script>
                    alert('Transaksi Berhasil! Total: Rp " . number_format($total_harga, 0, ',', '.') . "'); 
                    window.location='tampil_menu.php';
                  </script>";
        } else {
            // Penanganan error database
            echo "Error Database: " . mysqli_error($conn);
        }
    }
} else {
    // Jika mencoba akses file ini secara langsung tanpa POST
    header("Location: transaksi.php");
}
?>