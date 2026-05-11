<?php
session_start();
include 'koneksi.php';

// Proteksi Halaman: Hanya Admin yang boleh akses fitur edit menu
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

// 1. Ambil data lama berdasarkan ID
if (!isset($_GET['id'])) {
    header("Location: tampil_menu.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query_ambil = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = '$id'");
$data = mysqli_fetch_assoc($query_ambil);

if (!$data) {
    echo "<script>alert('Data menu tidak ditemukan!'); window.location='tampil_menu.php';</script>";
    exit;
}

// 2. Logika hapus saat dikonfirmasi
if (isset($_POST['hapus'])) {
    $query_hapus = "DELETE FROM menu WHERE id_menu = '$id'";
    if (mysqli_query($conn, $query_hapus)) {
        echo "<script>alert('Menu berhasil dihapus!'); window.location='tampil_menu.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<!-- ✅ FILE 3: hapus_menu.php - SUDAH DIPERBARUI DESAINNYA -->
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Menu - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c;
            --primary-light: #f7d4da;
            --primary-dark: #a03a4e;
            --danger: #e53e3e;
            --danger-light: #fff5f5;
            --danger-dark: #c53030;
            --gold: #c9a84c;
            --sidebar-bg: #1a0a0e;
            --sidebar-text: #d4b8be;
            --bg: #fdf8f5;
            --card-bg: #ffffff;
            --text-dark: #1e1118;
            --text-muted: #8a7070;
            --border: #f0e8e8;
            --shadow: 0 4px 30px rgba(200, 88, 108, 0.08);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            display: flex;
            min-height: 100vh;
            color: var(--text-dark);
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: var(--sidebar-bg);
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .sidebar::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 250px; height: 250px;
            background: radial-gradient(circle, rgba(200,88,108,0.25) 0%, transparent 70%);
            pointer-events: none;
        }

        .sidebar-brand {
            padding: 32px 28px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        .sidebar-brand h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            color: #fff;
            font-weight: 700;
        }

        .sidebar-brand h2 span { color: var(--primary); }

        .sidebar-brand small {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--gold);
            font-weight: 500;
        }

        .sidebar nav {
            padding: 20px 16px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .sidebar nav a {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 14px;
            color: var(--sidebar-text); text-decoration: none;
            border-radius: 12px; font-size: 0.875rem;
            margin-bottom: 4px; transition: all 0.25s ease;
        }

        .sidebar nav a i { width: 18px; font-size: 0.85rem; opacity: 0.7; }
        .sidebar nav a:hover { background: rgba(255,255,255,0.07); color: #fff; }
        .sidebar nav a.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff; font-weight: 600;
            box-shadow: 0 4px 15px rgba(200,88,108,0.4);
        }

        .sidebar-logout {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.06);
        }

        .sidebar-logout a {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 14px; color: #e87b8a; text-decoration: none;
            border-radius: 12px; font-size: 0.875rem; transition: all 0.25s;
        }

        .sidebar-logout a:hover { background: rgba(232,123,138,0.15); }

        /* ===== MAIN ===== */
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 40px 44px;
            min-height: 100vh;
        }

        .page-header { margin-bottom: 36px; }

        .breadcrumb {
            display: flex; align-items: center; gap: 8px;
            font-size: 0.8rem; color: var(--text-muted); margin-bottom: 12px;
        }

        .breadcrumb a { color: var(--primary); text-decoration: none; }
        .breadcrumb a:hover { text-decoration: underline; }

        .page-header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem; font-weight: 700;
        }

        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }

        /* ===== CONFIRM CARD ===== */
        .confirm-card {
            background: var(--card-bg);
            border-radius: 24px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            overflow: hidden;
            max-width: 600px;
        }

        .confirm-card-header {
            background: linear-gradient(135deg, var(--danger) 0%, var(--danger-dark) 100%);
            padding: 28px 32px;
            color: white;
            text-align: center;
        }

        .danger-icon {
            width: 64px; height: 64px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 16px;
        }

        .confirm-card-header h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem;
            font-weight: 700;
        }

        .confirm-card-header p {
            font-size: 0.85rem;
            opacity: 0.85;
            margin-top: 6px;
        }

        .confirm-body { padding: 32px; }

        /* Detail item yang akan dihapus */
        .item-detail {
            background: var(--danger-light);
            border: 1.5px solid #fed7d7;
            border-radius: 16px;
            padding: 20px 24px;
            margin-bottom: 24px;
        }

        .item-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #fed7d7;
            font-size: 0.875rem;
        }

        .item-detail-row:last-child { border-bottom: none; }

        .item-detail-label { color: var(--text-muted); font-weight: 500; }

        .item-detail-value { font-weight: 600; color: var(--text-dark); }

        /* Warning text */
        .warning-text {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 12px;
            padding: 16px 18px;
            font-size: 0.85rem;
            color: #92400e;
            margin-bottom: 28px;
        }

        .warning-text i { color: #d97706; margin-top: 1px; flex-shrink: 0; }

        /* Buttons */
        .btn-group {
            display: flex;
            gap: 12px;
        }

        .btn-delete {
            flex: 2;
            padding: 14px 24px;
            background: linear-gradient(135deg, var(--danger), var(--danger-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            box-shadow: 0 4px 15px rgba(229, 62, 62, 0.35);
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(229, 62, 62, 0.45);
        }

        .btn-cancel {
            flex: 1;
            padding: 14px 20px;
            background: var(--bg);
            color: var(--text-muted);
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: all 0.25s;
        }

        .btn-cancel:hover { background: #f0e8e8; color: var(--primary); border-color: var(--primary-light); }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <h2>Phoebe's <span>Suite</span></h2>
        <br>
        <small>Admin Panel</small>
    </div>
    <nav>
        <a href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
        <a href="tampil_menu.php" class="active"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
        <a href="laporan.php"><i class="fa-solid fa-file-invoice"></i> Laporan</a>
        <a href="kelola_user.php"><i class="fa-solid fa-users"></i> Pengguna</a>
        <a href="transaksi.php"><i class="fa-solid fa-cash-register"></i> Transaksi</a>
    </nav>
    <div class="sidebar-logout">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <div class="breadcrumb">
            <a href="dashboard.php">Dashboard</a>
            <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
            <a href="tampil_menu.php">Kelola Menu</a>
            <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
            <span>Hapus Menu</span>
        </div>
        <h1>Hapus Data Menu</h1>
        <p>Konfirmasi penghapusan permanen data dari sistem</p>
    </div>

    <div class="confirm-card">
        <div class="confirm-card-header">
            <div class="danger-icon">
                <i class="fa-solid fa-trash-can"></i>
            </div>
            <h3>Konfirmasi Hapus</h3>
            <p>Anda akan menghapus item berikut secara permanen</p>
        </div>
        <div class="confirm-body">
            <div class="item-detail">
                <div class="item-detail-row">
                    <span class="item-detail-label">Nama Menu</span>
                    <span class="item-detail-value"><?= htmlspecialchars($data['nama_menu']); ?></span>
                </div>
                <div class="item-detail-row">
                    <span class="item-detail-label">Kategori</span>
                    <span class="item-detail-value"><?= htmlspecialchars($data['kategori']); ?></span>
                </div>
                <div class="item-detail-row">
                    <span class="item-detail-label">Harga</span>
                    <span class="item-detail-value">Rp <?= number_format($data['harga'], 0, ',', '.'); ?></span>
                </div>
                <div class="item-detail-row">
                    <span class="item-detail-label">Stok</span>
                    <span class="item-detail-value"><?= $data['stok']; ?> porsi</span>
                </div>
            </div>

            <div class="warning-text">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Tindakan ini <strong>tidak dapat dibatalkan</strong>. Data menu akan dihapus secara permanen dari database dan tidak dapat dipulihkan kembali.</span>
            </div>

            <form method="POST">
                <div class="btn-group">
                    <button type="submit" name="hapus" class="btn-delete">
                        <i class="fa-solid fa-trash-can"></i> Ya, Hapus Sekarang
                    </button>
                    <a href="tampil_menu.php" class="btn-cancel">
                        <i class="fa-solid fa-arrow-left"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>