<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];

if (isset($_GET['aksi']) && $_GET['aksi'] == 'konfirmasi') {
    $id_t = $_GET['id'];
    $id_admin = $_SESSION['id_user'];
    $update = mysqli_query($conn, "UPDATE transaksi 
                                   SET status_pembayaran = 'lunas', 
                                       status = 'selesai', 
                                       id_user = '$id_admin' 
                                   WHERE id_transaksi = '$id_t'");
    if ($update) {
        echo "<script>alert('Pesanan berhasil dikonfirmasi!'); window.location='pesanan_masuk.php';</script>";
    }
}

if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus') {
    $id_t = $_GET['id'];
    $res_detail = mysqli_query($conn, "SELECT * FROM detail_transaksi WHERE id_transaksi = '$id_t'");
    while($d = mysqli_fetch_assoc($res_detail)) {
        $qty = $d['jumlah'];
        $id_m = $d['id_menu'];
        mysqli_query($conn, "UPDATE menu SET stok = stok + $qty WHERE id_menu = '$id_m'");
    }
    mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi = '$id_t'");
    echo "<script>window.location='pesanan_masuk.php';</script>";
}

$q_notif = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_notif = mysqli_fetch_assoc($q_notif);

$query = mysqli_query($conn, "SELECT * FROM transaksi WHERE status_pembayaran = 'pending' ORDER BY tgl_transaksi DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Masuk - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c;
            --primary-light: #f7d4da;
            --primary-dark: #a03a4e;
            --gold: #c9a84c;
            --gold-light: #f5ecd5;
            --sidebar-bg: #1a0a0e;
            --sidebar-text: #d4b8be;
            --bg: #fdf8f5;
            --card-bg: #ffffff;
            --text-dark: #1e1118;
            --text-muted: #8a7070;
            --border: #f0e8e8;
            --shadow: 0 4px 30px rgba(200, 88, 108, 0.08);
            --danger: #e74c3c;
            --success: #2ecc71;
            --info: #3498db;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); display: flex; min-height: 100vh; color: var(--text-dark); }

        /* ===== SIDEBAR ===== */
        .sidebar { width: 260px; min-height: 100vh; background: var(--sidebar-bg); position: fixed; top: 0; left: 0; display: flex; flex-direction: column; z-index: 100; overflow: hidden; }
        .sidebar::before { content: ''; position: absolute; top: -80px; right: -80px; width: 250px; height: 250px; background: radial-gradient(circle, rgba(200,88,108,0.25) 0%, transparent 70%); pointer-events: none; }
        .sidebar-brand { padding: 24px 20px 20px; border-bottom: 1px solid rgba(255,255,255,0.06); display: flex; align-items: center; gap: 12px; }
        .sidebar-logo { width: 46px; height: 46px; border-radius: 50%; object-fit: contain; background: #1e1118; border: 2px solid rgba(200,88,108,0.4); flex-shrink: 0; transition: transform 0.3s ease; }
        .sidebar-logo:hover { transform: rotate(-5deg) scale(1.05); }
        .sidebar-brand-text h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.35rem; color: #fff; font-weight: 700; line-height: 1.1; }
        .sidebar-brand-text h2 span { color: var(--primary); }
        .sidebar-brand-text small { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 2px; color: var(--gold); font-weight: 500; display: block; margin-top: 2px; }
        .sidebar nav { padding: 20px 16px; flex: 1; display: flex; flex-direction: column; }
        .sidebar nav a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: var(--sidebar-text); text-decoration: none; border-radius: 12px; font-size: 0.875rem; margin-bottom: 4px; transition: all 0.25s ease; }
        .sidebar nav a i { width: 18px; font-size: 0.85rem; opacity: 0.7; }
        .sidebar nav a:hover { background: rgba(255,255,255,0.07); color: #fff; }
        .sidebar nav a.active { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; font-weight: 600; box-shadow: 0 4px 15px rgba(200,88,108,0.4); }
        .sidebar nav a.active i { opacity: 1; }
        .badge-notif { background: var(--danger); color: white; font-size: 0.7rem; padding: 2px 8px; border-radius: 50px; margin-left: auto; }
        .sidebar-logout { padding: 16px; border-top: 1px solid rgba(255,255,255,0.06); }
        .sidebar-logout a { display: flex; align-items: center; gap: 10px; padding: 12px 14px; color: #e87b8a; text-decoration: none; border-radius: 12px; font-size: 0.875rem; transition: all 0.25s; }
        .sidebar-logout a:hover { background: rgba(232,123,138,0.15); }

        /* ===== MAIN ===== */
        .main-content { margin-left: 260px; flex: 1; padding: 40px 44px; min-height: 100vh; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 36px; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; line-height: 1.1; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }

        .pending-badge { background: #fff4e5; border: 1px solid #ffd580; color: #b76f00; padding: 9px 20px; border-radius: 50px; font-size: 0.82rem; font-weight: 700; display: flex; align-items: center; gap: 8px; white-space: nowrap; }
        .pending-dot { width: 8px; height: 8px; border-radius: 50%; background: #ff9800; animation: pulse 2s infinite; }
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)} }

        .table-card { background: var(--card-bg); border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow); overflow: hidden; }
        .table-card-header { padding: 22px 28px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .table-card-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .table-card-header h3 i { color: var(--primary); font-size: 0.95rem; }
        .badge-count { background: var(--primary-light); color: var(--primary); font-size: 0.75rem; font-weight: 700; padding: 4px 12px; border-radius: 50px; }

        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--bg); padding: 14px 20px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); text-align: left; border-bottom: 1px solid var(--border); }
        tbody td { padding: 16px 20px; font-size: 0.875rem; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr { transition: background 0.2s; }
        tbody tr:hover { background: #fdf5f6; }

        .customer-name { font-weight: 600; color: var(--text-dark); display: block; margin-bottom: 2px; }
        .order-time { font-size: 0.75rem; color: var(--text-muted); }
        .wa-link { color: #25d366; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; font-size: 0.875rem; transition: opacity 0.2s; }
        .wa-link:hover { opacity: 0.75; }
        .badge-payment { padding: 4px 12px; border-radius: 50px; font-size: 0.72rem; font-weight: 700; color: white; display: inline-block; margin-bottom: 5px; letter-spacing: 0.4px; }
        .bg-tunai { background: #059669; }
        .bg-transfer { background: #2563eb; }
        .view-proof { font-size: 0.75rem; color: var(--primary); text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px; }
        .view-proof:hover { text-decoration: underline; }
        .no-proof { font-size: 0.72rem; color: var(--danger); }
        .list-items { font-size: 0.8rem; color: var(--text-muted); padding-left: 18px; line-height: 1.9; }
        .amount { font-weight: 700; color: var(--text-dark); font-size: 0.95rem; }
        .actions-wrap { display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-confirm { display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; border: none; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 0.8rem; font-weight: 700; cursor: pointer; text-decoration: none; transition: all 0.25s; box-shadow: 0 3px 10px rgba(46,204,113,0.3); }
        .btn-confirm:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(46,204,113,0.4); }
        .btn-cancel { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #fee2e2; color: #ef4444; text-decoration: none; font-size: 0.85rem; transition: all 0.2s; border: none; cursor: pointer; }
        .btn-cancel:hover { background: #fca5a5; color: #991b1b; transform: scale(1.1); }
        .empty-state { text-align: center; padding: 80px 20px; color: var(--text-muted); }
        .empty-icon { width: 72px; height: 72px; background: var(--bg); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; border: 2px dashed var(--border); }
        .empty-icon i { font-size: 1.8rem; color: var(--border); }
        .empty-state h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-weight: 700; margin-bottom: 8px; color: var(--text-dark); }
        .empty-state p { font-size: 0.875rem; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="assets/logo_phoebes.jpg" alt="Logo" class="sidebar-logo">
        <div class="sidebar-brand-text">
            <h2>Phoebe's <span>Suite</span></h2>
            <small><?= ucfirst($role); ?> Panel</small>
        </div>
    </div>
    <nav>
        <a href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
        <a href="pesanan_masuk.php" class="active">
            <i class="fa-solid fa-bell"></i> Pesanan Masuk
            <?php if($res_notif['total'] > 0): ?>
                <span class="badge-notif"><?= $res_notif['total'] ?></span>
            <?php endif; ?>
        </a>
        <?php if ($role == 'admin') : ?>
            <a href="tampil_menu.php"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
            <a href="laporan.php"><i class="fa-solid fa-file-invoice"></i> Laporan</a>
            <a href="kelola_user.php"><i class="fa-solid fa-users"></i> Pengguna</a>
        <?php endif; ?>
        <a href="transaksi.php"><i class="fa-solid fa-cash-register"></i> Transaksi Kasir</a>
    </nav>
    <div class="sidebar-logout">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>Pesanan Masuk</h1>
            <p>Kelola permintaan pickup pelanggan secara real-time.</p>
        </div>
        <div class="pending-badge">
            <span class="pending-dot"></span>
            <?= $res_notif['total'] ?> Antrean Pending
        </div>
    </div>

    <div class="table-card">
        <div class="table-card-header">
            <h3><i class="fa-solid fa-bell"></i> Daftar Pesanan Menunggu</h3>
            <span class="badge-count"><?= $res_notif['total'] ?> pesanan</span>
        </div>

        <?php if (mysqli_num_rows($query) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Pelanggan & Waktu</th>
                    <th>Kontak</th>
                    <th>Metode Bayar</th>
                    <th>Rincian Pesanan</th>
                    <th>Total</th>
                    <th style="text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($query)): ?>
                <tr>
                    <td>
                        <span class="customer-name"><?= htmlspecialchars($row['nama_pelanggan']) ?></span>
                        <span class="order-time"><i class="fa-regular fa-clock" style="font-size:0.7rem;"></i> <?= date('d M Y, H:i', strtotime($row['tgl_transaksi'])) ?> WIB</span>
                    </td>
                    <td>
                        <a href="https://wa.me/<?= $row['no_hp'] ?>" target="_blank" class="wa-link">
                            <i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($row['no_hp']) ?>
                        </a>
                    </td>
                    <td>
                        <?php if ($row['metode_pembayaran'] == 'Transfer'): ?>
                            <span class="badge-payment bg-transfer">Transfer</span><br>
                            <?php if (!empty($row['bukti_transfer'])): ?>
                                <a href="assets/bukti/<?= $row['bukti_transfer'] ?>" target="_blank" class="view-proof">
                                    <i class="fa-solid fa-image"></i> Lihat Bukti
                                </a>
                            <?php else: ?>
                                <span class="no-proof"><i class="fa-solid fa-triangle-exclamation"></i> Bukti belum ada</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge-payment bg-tunai">Tunai / Kasir</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <ul class="list-items">
                            <?php
                            $id_t = $row['id_transaksi'];
                            $details = mysqli_query($conn, "SELECT detail_transaksi.*, menu.nama_menu 
                                                           FROM detail_transaksi 
                                                           JOIN menu ON detail_transaksi.id_menu = menu.id_menu 
                                                           WHERE id_transaksi = '$id_t'");
                            while ($d = mysqli_fetch_assoc($details)) {
                                echo "<li>" . htmlspecialchars($d['nama_menu']) . " <strong>({$d['jumlah']})</strong></li>";
                            }
                            ?>
                        </ul>
                    </td>
                    <td><span class="amount">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></span></td>
                    <td>
                        <div class="actions-wrap">
                            <a href="pesanan_masuk.php?aksi=konfirmasi&id=<?= $row['id_transaksi'] ?>" class="btn-confirm" onclick="return confirm('Selesaikan pesanan ini?')">
                                <i class="fa-solid fa-check"></i> Selesai
                            </a>
                            <a href="pesanan_masuk.php?aksi=hapus&id=<?= $row['id_transaksi'] ?>" class="btn-cancel" title="Batalkan pesanan" onclick="return confirm('Batalkan pesanan ini?')">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-mug-hot"></i></div>
            <h3>Dapur Sedang Tenang</h3>
            <p>Semua pesanan masuk sudah diproses. Tidak ada antrean saat ini.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>