<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];

$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_pending = mysqli_fetch_assoc($q_pending);

$filter    = isset($_GET['filter']) ? $_GET['filter'] : 'semua';
$tgl_dari  = isset($_GET['tgl_dari'])  ? $_GET['tgl_dari']  : '';
$tgl_sampai= isset($_GET['tgl_sampai'])? $_GET['tgl_sampai']: '';

$hari_ini   = date('Y-m-d');
$bulan_ini  = date('m');
$tahun_ini  = date('Y');

$where = "1=1";
$label_periode = "Semua Periode";

if ($filter === 'hari_ini') {
    $where = "DATE(tgl_transaksi) = '$hari_ini'";
    $label_periode = "Hari Ini — " . date('d M Y');
} elseif ($filter === 'minggu_ini') {
    $minggu_mulai = date('Y-m-d', strtotime('monday this week'));
    $minggu_akhir = date('Y-m-d', strtotime('sunday this week'));
    $where = "DATE(tgl_transaksi) BETWEEN '$minggu_mulai' AND '$minggu_akhir'";
    $label_periode = "Minggu Ini (" . date('d M', strtotime($minggu_mulai)) . " – " . date('d M Y', strtotime($minggu_akhir)) . ")";
} elseif ($filter === 'bulan_ini') {
    $where = "MONTH(tgl_transaksi) = '$bulan_ini' AND YEAR(tgl_transaksi) = '$tahun_ini'";
    $label_periode = "Bulan Ini — " . date('F Y');
} elseif ($filter === 'tahun_ini') {
    $where = "YEAR(tgl_transaksi) = '$tahun_ini'";
    $label_periode = "Tahun " . $tahun_ini;
} elseif ($filter === 'custom' && $tgl_dari && $tgl_sampai) {
    $tgl_dari_esc   = mysqli_real_escape_string($conn, $tgl_dari);
    $tgl_sampai_esc = mysqli_real_escape_string($conn, $tgl_sampai);
    $where = "DATE(tgl_transaksi) BETWEEN '$tgl_dari_esc' AND '$tgl_sampai_esc'";
    $label_periode  = date('d M Y', strtotime($tgl_dari)) . " – " . date('d M Y', strtotime($tgl_sampai));
}

$q_hari  = mysqli_query($conn, "SELECT SUM(total_harga) as total FROM transaksi WHERE DATE(tgl_transaksi)='$hari_ini'");
$res_hari= mysqli_fetch_assoc($q_hari);

$q_bulan  = mysqli_query($conn, "SELECT SUM(total_harga) as total FROM transaksi WHERE MONTH(tgl_transaksi)='$bulan_ini' AND YEAR(tgl_transaksi)='$tahun_ini'");
$res_bulan= mysqli_fetch_assoc($q_bulan);

$q_total_tx  = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi");
$res_total_tx= mysqli_fetch_assoc($q_total_tx);

$query_tabel = mysqli_query($conn, "SELECT transaksi.*, users.nama_lengkap 
                                    FROM transaksi 
                                    JOIN users ON transaksi.id_user = users.id_user 
                                    WHERE $where
                                    ORDER BY tgl_transaksi DESC");

$jumlah_filter = mysqli_num_rows($query_tabel);
$total_filter_nominal = 0;
$rows_data = [];
while ($r = mysqli_fetch_assoc($query_tabel)) {
    $total_filter_nominal += $r['total_harga'];
    $rows_data[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Phoebe's Suite</title>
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
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 28px; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; line-height: 1.1; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }
        .btn-print { display: flex; align-items: center; gap: 8px; padding: 12px 22px; background: var(--card-bg); color: var(--text-dark); border: 1.5px solid var(--border); border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.875rem; font-weight: 600; cursor: pointer; transition: all 0.25s; white-space: nowrap; }
        .btn-print:hover { background: var(--text-dark); color: white; border-color: var(--text-dark); }

        .filter-bar { background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; padding: 18px 22px; margin-bottom: 24px; box-shadow: var(--shadow); display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .filter-label { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-muted); margin-right: 6px; white-space: nowrap; display: flex; align-items: center; gap: 6px; }
        .filter-btn { padding: 8px 16px; border-radius: 50px; border: 1.5px solid var(--border); background: var(--bg); color: var(--text-muted); font-family: 'DM Sans', sans-serif; font-size: 0.82rem; font-weight: 500; cursor: pointer; text-decoration: none; transition: all 0.2s; white-space: nowrap; }
        .filter-btn:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-light); }
        .filter-btn.active { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border-color: transparent; font-weight: 600; box-shadow: 0 3px 10px rgba(200,88,108,0.3); }
        .filter-divider { width: 1px; height: 28px; background: var(--border); margin: 0 4px; flex-shrink: 0; }
        .custom-range { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .custom-range input[type="date"] { padding: 8px 12px; border: 1.5px solid var(--border); border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 0.82rem; color: var(--text-dark); background: var(--bg); outline: none; cursor: pointer; transition: border-color 0.2s; }
        .custom-range input[type="date"]:focus { border-color: var(--primary); background: #fff; }
        .custom-range span { font-size: 0.82rem; color: var(--text-muted); }
        .btn-apply { padding: 8px 16px; background: var(--primary); color: white; border: none; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 0.82rem; font-weight: 600; cursor: pointer; transition: all 0.2s; }
        .btn-apply:hover { background: var(--primary-dark); }

        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; margin-bottom: 24px; }
        .stat-card { background: var(--card-bg); border-radius: 20px; padding: 28px 28px 24px; border: 1px solid var(--border); box-shadow: var(--shadow); position: relative; overflow: hidden; transition: transform 0.3s, box-shadow 0.3s; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(200,88,108,0.14); }
        .stat-card::after { content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 3px; border-radius: 0 0 20px 20px; }
        .stat-card:nth-child(1)::after { background: linear-gradient(90deg, #2ecc71, #27ae60); }
        .stat-card:nth-child(2)::after { background: linear-gradient(90deg, var(--primary), #e8908d); }
        .stat-card:nth-child(3)::after { background: linear-gradient(90deg, var(--gold), #e8b84b); }
        .stat-icon { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; margin-bottom: 18px; }
        .stat-card:nth-child(1) .stat-icon { background: #d1fae5; color: #059669; }
        .stat-card:nth-child(2) .stat-icon { background: var(--primary-light); color: var(--primary); }
        .stat-card:nth-child(3) .stat-icon { background: var(--gold-light); color: #b7811b; }
        .stat-card h3 { font-size: 0.78rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1.2px; color: var(--text-muted); margin-bottom: 8px; }
        .stat-card .value { font-family: 'Cormorant Garamond', serif; font-size: 1.9rem; font-weight: 700; line-height: 1; margin-bottom: 10px; }
        .stat-tag { font-size: 0.75rem; color: var(--text-muted); }

        .table-card { background: var(--card-bg); border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow); overflow: hidden; }
        .table-card-header { padding: 22px 28px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .table-card-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .table-card-header h3 i { color: var(--primary); font-size: 1rem; }
        .period-badge { background: var(--gold-light); color: #9a7528; font-size: 0.75rem; font-weight: 600; padding: 5px 14px; border-radius: 50px; border: 1px solid rgba(201,168,76,0.3); display: flex; align-items: center; gap: 6px; }
        .result-badge { background: var(--primary-light); color: var(--primary-dark); font-size: 0.75rem; font-weight: 600; padding: 5px 14px; border-radius: 50px; }
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: var(--bg); }
        thead th { padding: 14px 20px; text-align: left; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); border-bottom: 1px solid var(--border); }
        tbody tr { border-bottom: 1px solid var(--border); transition: background 0.2s; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: #fffaf9; }
        tbody td { padding: 16px 20px; font-size: 0.875rem; vertical-align: middle; }
        .method-badge { display: inline-block; background: var(--bg); border: 1px solid var(--border); padding: 4px 12px; border-radius: 50px; font-size: 0.72rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
        .amount { font-weight: 700; color: var(--text-dark); }
        .status-ok { display: inline-flex; align-items: center; gap: 6px; color: #059669; font-weight: 600; font-size: 0.82rem; }
        .kasir-info { display: flex; align-items: center; gap: 8px; }
        .kasir-dot { width: 28px; height: 28px; border-radius: 50%; background: #dbeafe; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; flex-shrink: 0; }
        .btn-hapus { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 9px; background: #fee2e2; color: #ef4444; border: none; cursor: pointer; font-size: 0.8rem; text-decoration: none; transition: all 0.2s; }
        .btn-hapus:hover { background: #fca5a5; color: #991b1b; transform: scale(1.1); }
        .empty-row td { text-align: center; padding: 60px 20px; color: var(--text-muted); font-size: 0.9rem; }
        .empty-row i { font-size: 2rem; margin-bottom: 10px; display: block; color: var(--border); }
        .total-row td { font-weight: 700; background: #fffaf9; border-top: 2px solid var(--border) !important; }

        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(30,17,24,0.5); backdrop-filter: blur(4px); z-index: 999; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal-box { background: var(--card-bg); border-radius: 20px; padding: 36px 32px; width: 100%; max-width: 420px; box-shadow: 0 20px 60px rgba(200,88,108,0.2); border: 1px solid var(--border); animation: slideUp 0.25s ease; }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-icon { width: 60px; height: 60px; background: #fee2e2; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; color: #ef4444; margin: 0 auto 20px; }
        .modal-box h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-weight: 700; text-align: center; margin-bottom: 10px; }
        .modal-box p { text-align: center; color: var(--text-muted); font-size: 0.875rem; line-height: 1.6; margin-bottom: 28px; }
        .modal-box p strong { color: var(--text-dark); }
        .modal-actions { display: flex; gap: 12px; }
        .btn-modal-cancel { flex: 1; padding: 12px; background: var(--bg); color: var(--text-muted); border: 1.5px solid var(--border); border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.875rem; font-weight: 600; cursor: pointer; transition: all 0.2s; }
        .btn-modal-cancel:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-light); }
        .btn-modal-confirm { flex: 1; padding: 12px; background: linear-gradient(135deg, #ef4444, #dc2626); color: white; border: none; border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.875rem; font-weight: 700; cursor: pointer; transition: all 0.3s; box-shadow: 0 4px 14px rgba(239,68,68,0.35); display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-modal-confirm:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(239,68,68,0.45); }

        @media print {
            .sidebar, .btn-print, .page-header, .btn-hapus, .modal-overlay, .filter-bar { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; }
            .table-card { box-shadow: none !important; border: 1px solid #eee !important; }
            thead th:last-child, tbody td:last-child { display: none !important; }
        }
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
        <a href="pesanan_masuk.php">
            <i class="fa-solid fa-bell"></i> Pesanan Masuk
            <?php if($res_pending['total'] > 0): ?>
                <span class="badge-notif"><?= $res_pending['total'] ?></span>
            <?php endif; ?>
        </a>
        <a href="tampil_menu.php"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
        <a href="laporan.php" class="active"><i class="fa-solid fa-file-invoice"></i> Laporan</a>
        <a href="kelola_user.php"><i class="fa-solid fa-users"></i> Pengguna</a>
        <a href="transaksi.php"><i class="fa-solid fa-cash-register"></i> Transaksi Kasir</a>
    </nav>
    <div class="sidebar-logout">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>Laporan Keuangan</h1>
            <p>Pantau performa penjualan Phoebe's Kitchen.</p>
        </div>
        <button onclick="window.print()" class="btn-print"><i class="fa-solid fa-print"></i> Cetak Laporan</button>
    </div>

    <div class="filter-bar">
        <span class="filter-label"><i class="fa-solid fa-filter"></i> Filter:</span>
        <a href="laporan.php?filter=semua" class="filter-btn <?= $filter === 'semua' ? 'active' : '' ?>">Semua</a>
        <a href="laporan.php?filter=hari_ini" class="filter-btn <?= $filter === 'hari_ini' ? 'active' : '' ?>">Hari Ini</a>
        <a href="laporan.php?filter=minggu_ini" class="filter-btn <?= $filter === 'minggu_ini' ? 'active' : '' ?>">Minggu Ini</a>
        <a href="laporan.php?filter=bulan_ini" class="filter-btn <?= $filter === 'bulan_ini' ? 'active' : '' ?>">Bulan Ini</a>
        <a href="laporan.php?filter=tahun_ini" class="filter-btn <?= $filter === 'tahun_ini' ? 'active' : '' ?>">Tahun Ini</a>
        <div class="filter-divider"></div>
        <form method="GET" action="laporan.php" class="custom-range">
            <input type="hidden" name="filter" value="custom">
            <input type="date" name="tgl_dari" value="<?= htmlspecialchars($tgl_dari) ?>" max="<?= $hari_ini ?>">
            <span>–</span>
            <input type="date" name="tgl_sampai" value="<?= htmlspecialchars($tgl_sampai) ?>" max="<?= $hari_ini ?>">
            <button type="submit" class="btn-apply"><i class="fa-solid fa-magnifying-glass"></i> Tampilkan</button>
        </form>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-calendar-day"></i></div>
            <h3>Pendapatan Hari Ini</h3>
            <div class="value" style="font-size:1.6rem;">Rp<?= number_format($res_hari['total'] ?? 0, 0, ',', '.'); ?></div>
            <div class="stat-tag"><i class="fa-regular fa-calendar"></i> <?= date('d M Y'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-chart-line"></i></div>
            <h3>Pendapatan Bulan Ini</h3>
            <div class="value" style="font-size:1.6rem;">Rp<?= number_format($res_bulan['total'] ?? 0, 0, ',', '.'); ?></div>
            <div class="stat-tag"><i class="fa-regular fa-calendar"></i> Periode <?= date('F Y'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-receipt"></i></div>
            <h3>Total Transaksi</h3>
            <div class="value"><?= $res_total_tx['total']; ?></div>
            <div class="stat-tag"><i class="fa-solid fa-layer-group"></i> Akumulasi semua periode</div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-card-header">
            <h3><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</h3>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <span class="result-badge"><?= $jumlah_filter ?> transaksi</span>
                <span class="period-badge"><i class="fa-solid fa-calendar-range"></i> <?= $label_periode ?></span>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kasir</th>
                    <th>Metode</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th style="text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows_data) > 0) : ?>
                    <?php foreach ($rows_data as $row) :
                        $initial = strtoupper(substr($row['nama_lengkap'], 0, 1));
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;font-size:0.85rem;"><?= date('d M Y', strtotime($row['tgl_transaksi'])); ?></div>
                            <div style="color:var(--text-muted);font-size:0.78rem;"><?= date('H:i', strtotime($row['tgl_transaksi'])); ?> WIB</div>
                        </td>
                        <td>
                            <div class="kasir-info">
                                <div class="kasir-dot"><?= $initial; ?></div>
                                <?= htmlspecialchars($row['nama_lengkap']); ?>
                            </div>
                        </td>
                        <td><span class="method-badge"><?= htmlspecialchars($row['metode_pembayaran']); ?></span></td>
                        <td><span class="amount">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></span></td>
                        <td><span class="status-ok"><i class="fa-solid fa-circle-check"></i><?= ucfirst($row['status_pembayaran']); ?></span></td>
                        <td style="text-align:center;">
                            <button class="btn-hapus"
                                onclick="bukaModal(<?= $row['id_transaksi']; ?>, '<?= date('d M Y H:i', strtotime($row['tgl_transaksi'])); ?>', 'Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?>')"
                                title="Hapus">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="3" style="color:var(--text-muted);font-size:0.82rem;">
                            <i class="fa-solid fa-sigma"></i> Total periode: <strong style="color:var(--text-dark);"><?= $label_periode ?></strong>
                        </td>
                        <td><span class="amount" style="color:var(--primary);font-size:1rem;">Rp <?= number_format($total_filter_nominal, 0, ',', '.'); ?></span></td>
                        <td colspan="2"></td>
                    </tr>
                <?php else : ?>
                    <tr class="empty-row">
                        <td colspan="6">
                            <i class="fa-solid fa-receipt"></i>
                            Tidak ada transaksi untuk periode <strong><?= $label_periode ?></strong>.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="modalHapus">
    <div class="modal-box">
        <div class="modal-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h3>Hapus Transaksi?</h3>
        <p>Anda akan menghapus transaksi pada<br><strong id="modalWaktu">—</strong><br>senilai <strong id="modalTotal">—</strong>.<br><br>Tindakan ini <strong>tidak dapat dibatalkan</strong>.</p>
        <div class="modal-actions">
            <button class="btn-modal-cancel" onclick="tutupModal()"><i class="fa-solid fa-xmark"></i> Batal</button>
            <a href="#" id="modalLink" class="btn-modal-confirm"><i class="fa-solid fa-trash"></i> Ya, Hapus</a>
        </div>
    </div>
</div>

<script>
function bukaModal(id, waktu, total) {
    document.getElementById('modalWaktu').textContent = waktu;
    document.getElementById('modalTotal').textContent  = total;
    document.getElementById('modalLink').href = 'hapus_transaksi.php?id=' + id;
    document.getElementById('modalHapus').classList.add('show');
}
function tutupModal() { document.getElementById('modalHapus').classList.remove('show'); }
document.getElementById('modalHapus').addEventListener('click', function(e) { if (e.target === this) tutupModal(); });
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') tutupModal(); });
document.querySelector('.custom-range').addEventListener('submit', function(e) {
    const dari   = document.querySelector('[name="tgl_dari"]').value;
    const sampai = document.querySelector('[name="tgl_sampai"]').value;
    if (!dari || !sampai) { e.preventDefault(); alert('Harap isi tanggal awal dan akhir terlebih dahulu.'); return; }
    if (dari > sampai) { e.preventDefault(); alert('Tanggal awal tidak boleh lebih besar dari tanggal akhir.'); }
});
</script>
</body>
</html>