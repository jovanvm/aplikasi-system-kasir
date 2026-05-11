<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

$q = mysqli_query($conn,
    "SELECT t.id_transaksi, t.tanggal, t.total_harga, t.status,
            GROUP_CONCAT(m.nama_menu ORDER BY m.nama_menu SEPARATOR ', ') as menu_list
     FROM transaksi t
     LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
     LEFT JOIN menu m ON dt.id_menu = m.id_menu
     WHERE t.id_user = '$id_user'
     GROUP BY t.id_transaksi
     ORDER BY t.tanggal DESC");

$cart_count = 0;
$qc = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM keranjang WHERE id_user='$id_user'");
if ($rc = mysqli_fetch_assoc($qc)) $cart_count = $rc['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c; --primary-light: #fde8ec;
            --gold: #a07040; --bg: #fdf8f5; --white: #ffffff;
            --text: #2b1a1e; --text-muted: #9c7c82;
            --border: #f0e4e4;
            --shadow-sm: 0 2px 12px rgba(200,88,108,0.07);
            --radius: 18px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Nunito', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        .navbar {
            background: white; border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 100;
            padding: 0 48px; display: flex; align-items: center; justify-content: space-between;
            height: 68px; box-shadow: 0 2px 16px rgba(200,88,108,0.06);
        }
        .nav-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .nav-logo { width: 40px; height: 40px; background: var(--primary); border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 900; font-size: 1.1rem; }
        .nav-brand span { font-size: 1.05rem; font-weight: 800; color: var(--text); }
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a {
            display: flex; align-items: center; gap: 7px; padding: 9px 16px;
            border-radius: 12px; text-decoration: none; color: var(--text-muted);
            font-size: 0.9rem; font-weight: 600; transition: all 0.2s; position: relative;
        }
        .nav-links a:hover, .nav-links a.active { background: var(--primary-light); color: var(--primary); }
        .cart-badge {
            position: absolute; top: 4px; right: 6px;
            background: var(--primary); color: white;
            font-size: 0.6rem; font-weight: 800;
            width: 16px; height: 16px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
        }
        .btn-logout {
            display: flex; align-items: center; gap: 8px; padding: 9px 20px;
            background: var(--text); color: white; border-radius: 12px;
            text-decoration: none; font-size: 0.875rem; font-weight: 700;
            transition: all 0.2s; margin-left: 8px;
        }
        .btn-logout:hover { background: var(--primary); }

        .main { max-width: 820px; margin: 0 auto; padding: 52px 24px 80px; }

        .page-title {
            display: flex; align-items: center; gap: 14px;
            font-size: 1.7rem; font-weight: 900; color: var(--text); margin-bottom: 36px;
        }
        .page-title i { color: var(--primary); }

        .order-list { display: flex; flex-direction: column; gap: 16px; }

        .order-card {
            background: white; border-radius: var(--radius);
            border: 1px solid var(--border); box-shadow: var(--shadow-sm);
            padding: 22px 28px; transition: box-shadow 0.2s;
        }
        .order-card:hover { box-shadow: 0 6px 28px rgba(200,88,108,0.12); }

        .order-top {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 12px;
        }
        .order-id { font-size: 0.78rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }
        .order-date { font-size: 0.78rem; color: var(--text-muted); }

        .order-menu { font-size: 0.9rem; font-weight: 600; color: var(--text); margin-bottom: 16px; }

        .order-bottom {
            display: flex; justify-content: space-between; align-items: center;
        }
        .order-total { font-size: 1rem; font-weight: 900; color: var(--gold); }

        .status-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 50px;
            font-size: 0.78rem; font-weight: 700;
        }
        .status-badge.menunggu { background: #fef3c7; color: #92400e; }
        .status-badge.diproses { background: #dbeafe; color: #1d4ed8; }
        .status-badge.selesai  { background: #dcfce7; color: #166534; }
        .status-badge.batal    { background: #fee2e2; color: #991b1b; }

        .empty-state {
            text-align: center; padding: 80px 20px; color: var(--text-muted);
        }
        .empty-state i { font-size: 4rem; color: var(--border); margin-bottom: 20px; display: block; }
        .empty-state h3 { font-size: 1.1rem; font-weight: 800; margin-bottom: 8px; }
        .empty-state a {
            display: inline-flex; align-items: center; gap: 8px;
            margin-top: 20px; padding: 12px 24px;
            background: var(--primary); color: white;
            border-radius: 12px; text-decoration: none;
            font-weight: 700; font-size: 0.9rem; transition: all 0.2s;
        }

        .help-btn {
            position: fixed; bottom: 28px; right: 28px;
            width: 48px; height: 48px; background: var(--text);
            color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; text-decoration: none; box-shadow: 0 6px 28px rgba(200,88,108,0.12);
        }
        .help-btn:hover { background: var(--primary); }
    </style>
</head>
<body>
<nav class="navbar">
    <a class="nav-brand" href="index.php">
        <div class="nav-logo">P</div>
        <span>Phoebe's Suite</span>
    </a>
    <div class="nav-links">
        <a href="keranjang.php">
            <i class="fa-solid fa-cart-shopping"></i> Keranjang
            <?php if ($cart_count > 0): ?><span class="cart-badge"><?= $cart_count ?></span><?php endif; ?>
        </a>
        <a href="riwayat.php" class="active"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat</a>
        <a href="profil.php"><i class="fa-regular fa-circle-user"></i> Profil</a>
        <a href="../logout.php" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
    </div>
</nav>

<main class="main">
    <div class="page-title">
        <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Pesanan
    </div>

    <?php if (mysqli_num_rows($q) === 0): ?>
        <div class="empty-state">
            <i class="fa-solid fa-receipt"></i>
            <h3>Belum ada pesanan</h3>
            <p>Pesanan kamu akan muncul di sini</p>
            <a href="index.php"><i class="fa-solid fa-utensils"></i> Lihat Menu</a>
        </div>
    <?php else: ?>
        <div class="order-list">
            <?php while ($row = mysqli_fetch_assoc($q)):
                $status = strtolower($row['status'] ?? 'menunggu');
                $status_icon = match($status) {
                    'selesai'  => 'fa-circle-check',
                    'diproses' => 'fa-spinner',
                    'batal'    => 'fa-circle-xmark',
                    default    => 'fa-clock'
                };
                $status_label = match($status) {
                    'selesai'  => 'Selesai',
                    'diproses' => 'Diproses',
                    'batal'    => 'Dibatalkan',
                    default    => 'Menunggu'
                };
            ?>
            <div class="order-card">
                <div class="order-top">
                    <span class="order-id">#<?= str_pad($row['id_transaksi'], 5, '0', STR_PAD_LEFT) ?></span>
                    <span class="order-date"><?= date('d M Y, H:i', strtotime($row['tanggal'])) ?></span>
                </div>
                <div class="order-menu"><?= htmlspecialchars($row['menu_list'] ?? '-') ?></div>
                <div class="order-bottom">
                    <span class="order-total">Rp<?= number_format($row['total_harga'], 0, ',', '.') ?></span>
                    <span class="status-badge <?= $status ?>">
                        <i class="fa-solid <?= $status_icon ?>"></i> <?= $status_label ?>
                    </span>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</main>

<a href="#" class="help-btn" title="Bantuan"><i class="fa-solid fa-question"></i></a>
</body>
</html>