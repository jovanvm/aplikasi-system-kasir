<?php
session_start();
include '../koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$id_user = $_SESSION['id_user'];
$action  = $_POST['action'] ?? '';

if ($action === 'tambah') {
    $id_menu = intval($_POST['id_menu']);

    // Cek sudah ada?
    $cek = mysqli_query($conn, "SELECT id_keranjang, jumlah FROM keranjang WHERE id_user='$id_user' AND id_menu='$id_menu'");
    if (mysqli_num_rows($cek) > 0) {
        $row = mysqli_fetch_assoc($cek);
        $baru = $row['jumlah'] + 1;
        mysqli_query($conn, "UPDATE keranjang SET jumlah='$baru' WHERE id_keranjang='{$row['id_keranjang']}'");
    } else {
        mysqli_query($conn, "INSERT INTO keranjang (id_user, id_menu, jumlah) VALUES ('$id_user', '$id_menu', 1)");
    }
    echo json_encode(['success' => true]);

} elseif ($action === 'update') {
    $id_keranjang = intval($_POST['id_keranjang']);
    $delta        = intval($_POST['delta']);

    $q   = mysqli_query($conn, "SELECT jumlah FROM keranjang WHERE id_keranjang='$id_keranjang' AND id_user='$id_user'");
    $row = mysqli_fetch_assoc($q);

    if (!$row) { echo json_encode(['error' => 'Not found']); exit; }

    $baru = $row['jumlah'] + $delta;
    if ($baru <= 0) {
        mysqli_query($conn, "DELETE FROM keranjang WHERE id_keranjang='$id_keranjang'");
        echo json_encode(['hapus' => true]);
    } else {
        mysqli_query($conn, "UPDATE keranjang SET jumlah='$baru' WHERE id_keranjang='$id_keranjang'");
        echo json_encode(['jumlah' => $baru]);
    }

} elseif ($action === 'hapus') {
    $id_keranjang = intval($_POST['id_keranjang']);
    mysqli_query($conn, "DELETE FROM keranjang WHERE id_keranjang='$id_keranjang' AND id_user='$id_user'");
    echo json_encode(['success' => true]);

} else {
    echo json_encode(['error' => 'Unknown action']);
}