<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];

$q_pesanan = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'lunas'");
$res_pesanan = mysqli_fetch_assoc($q_pesanan);

$q_pendapatan = mysqli_query($conn, "SELECT SUM(total_harga) as total FROM transaksi WHERE status_pembayaran = 'lunas'");
$res_pendapatan = mysqli_fetch_assoc($q_pendapatan);

$q_menu = mysqli_query($conn, "SELECT COUNT(*) as total FROM menu");
$res_menu = mysqli_fetch_assoc($q_menu);

$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_pending = mysqli_fetch_assoc($q_pending);

// Data grafik penjualan 6 bulan terakhir
$chart_labels = [];
$chart_data   = [];
for ($i = 5; $i >= 0; $i--) {
    $bln   = date('m', strtotime("-$i months"));
    $thn   = date('Y', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $q = mysqli_query($conn, "SELECT SUM(total_harga) as total FROM transaksi 
                               WHERE status_pembayaran='lunas' 
                               AND MONTH(tgl_transaksi)='$bln' 
                               AND YEAR(tgl_transaksi)='$thn'");
    $r = mysqli_fetch_assoc($q);
    $chart_labels[] = $label;
    $chart_data[]   = (int)($r['total'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .main-content { margin-left: 260px; flex: 1; padding: 40px 44px; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }
        .time-badge { background: var(--card-bg); border: 1px solid var(--border); border-radius: 50px; padding: 9px 18px; font-size: 0.8rem; color: var(--text-muted); box-shadow: var(--shadow); display: flex; align-items: center; gap: 8px; white-space: nowrap; }

        /* ===== STAT CARDS ===== */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }
        .stat-card { background: var(--card-bg); border-radius: 20px; padding: 25px; border: 1px solid var(--border); box-shadow: var(--shadow); transition: 0.3s; position: relative; overflow: hidden; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(200,88,108,0.14); }
        .stat-icon { width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; margin-bottom: 15px; }
        .bg-pending { background: #fff4e5; color: #ff9800; }
        .bg-success { background: #d1fae5; color: #059669; }
        .bg-primary { background: var(--primary-light); color: var(--primary); }
        .bg-gold { background: var(--gold-light); color: #b7811b; }
        .stat-card h3 { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 5px; }
        .stat-card .value { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; font-weight: 700; }
        .stat-card .sub { font-size: 0.75rem; margin-top: 5px; }

        /* ===== BOTTOM GRID ===== */
        .bottom-grid { display: grid; grid-template-columns: 1.6fr 1fr; gap: 24px; }

        /* ===== CHART CARD ===== */
        .chart-card { background: var(--card-bg); border-radius: 20px; padding: 30px; border: 1px solid var(--border); box-shadow: var(--shadow); }
        .section-title { font-family: 'Cormorant Garamond', serif; font-size: 1.35rem; font-weight: 700; margin-bottom: 6px; display: flex; align-items: center; gap: 10px; }
        .section-title i { color: var(--primary); font-size: 1rem; }
        .section-sub { font-size: 0.8rem; color: var(--text-muted); margin-bottom: 24px; }
        .chart-wrap { position: relative; height: 240px; }

        /* ===== RECENT ORDERS TABLE ===== */
        .recent-box { background: var(--card-bg); border-radius: 20px; padding: 30px; border: 1px solid var(--border); box-shadow: var(--shadow); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 10px 12px; border-bottom: 2px solid var(--bg); color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; }
        td { padding: 12px; border-bottom: 1px solid var(--border); font-size: 0.875rem; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #fdf5f6; }
        .status-pill { padding: 4px 12px; border-radius: 50px; font-size: 0.72rem; font-weight: 700; }
        .pill-pending { background: #fff4e5; color: #ff9800; }
        .btn-view { color: var(--primary); text-decoration: none; font-weight: 600; font-size: 0.82rem; background: var(--primary-light); padding: 5px 12px; border-radius: 8px; transition: all 0.2s; }
        .btn-view:hover { background: var(--primary); color: white; }
        .empty-state { text-align: center; padding: 40px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 2rem; color: var(--border); margin-bottom: 10px; display: block; }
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
        <a href="dashboard.php" class="active"><i class="fa-solid fa-house"></i> Dashboard</a>
        <a href="pesanan_masuk.php">
            <i class="fa-solid fa-bell"></i> Pesanan Masuk
            <?php if($res_pending['total'] > 0): ?>
                <span class="badge-notif"><?= $res_pending['total'] ?></span>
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
            <h1>Dashboard</h1>
            <p>Selamat datang kembali, <strong><?= $nama; ?></strong> 👋</p>
        </div>
        <div class="time-badge">
            <i class="fa-regular fa-clock"></i>
            <span id="live-clock">--:--</span> WIB — <span id="live-date"><?= date('d M Y') ?></span>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card" style="border-left: 4px solid #ff9800;">
            <div class="stat-icon bg-pending"><i class="fa-solid fa-clock-rotate-left"></i></div>
            <h3>Pesanan Masuk</h3>
            <div class="value"><?= $res_pending['total']; ?></div>
            <p class="sub" style="color:#ff9800;">Menunggu konfirmasi</p>
        </div>
        <div class="stat-card" style="border-left: 4px solid #059669;">
            <div class="stat-icon bg-success"><i class="fa-solid fa-check-double"></i></div>
            <h3>Pesanan Lunas</h3>
            <div class="value"><?= $res_pesanan['total']; ?></div>
            <p class="sub" style="color:#059669;">Berhasil diproses</p>
        </div>
        <div class="stat-card" style="border-left: 4px solid var(--primary);">
            <div class="stat-icon bg-primary"><i class="fa-solid fa-coins"></i></div>
            <h3>Total Pendapatan</h3>
            <div class="value" style="font-size:1.4rem;">Rp<?= number_format($res_pendapatan['total'] ?? 0, 0, ',', '.'); ?></div>
            <p class="sub" style="color:var(--primary);">Akumulasi lunas</p>
        </div>
        <div class="stat-card" style="border-left: 4px solid var(--gold);">
            <div class="stat-icon bg-gold"><i class="fa-solid fa-cookie-bite"></i></div>
            <h3>Produk Aktif</h3>
            <div class="value"><?= $res_menu['total']; ?></div>
            <p class="sub" style="color:#b7811b;">Varian menu tersedia</p>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="chart-card">
            <div class="section-title"><i class="fa-solid fa-chart-area"></i> Grafik Penjualan Bulanan</div>
            <div class="section-sub">Pendapatan 6 bulan terakhir (transaksi lunas)</div>
            <div class="chart-wrap">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <div class="recent-box">
            <div class="section-title"><i class="fa-solid fa-list-ul"></i> Antrean Terbaru</div>
            <div class="section-sub">5 pesanan pending terkini</div>
            <table>
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q_recent = mysqli_query($conn, "SELECT * FROM transaksi WHERE status_pembayaran = 'pending' ORDER BY tgl_transaksi DESC LIMIT 5");
                    if (mysqli_num_rows($q_recent) == 0) {
                        echo "<tr><td colspan='4'><div class='empty-state'><i class='fa-solid fa-inbox'></i><p>Belum ada pesanan masuk.</p></div></td></tr>";
                    }
                    while ($row = mysqli_fetch_assoc($q_recent)):
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;font-size:0.85rem;"><?= htmlspecialchars($row['nama_pelanggan']) ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);"><?= date('H:i', strtotime($row['tgl_transaksi'])) ?></div>
                        </td>
                        <td style="font-weight:700;font-size:0.85rem;">Rp<?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                        <td><span class="status-pill pill-pending">Pending</span></td>
                        <td><a href="pesanan_masuk.php" class="btn-view">Proses</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function updateClock() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    document.getElementById('live-clock').textContent = hh + ':' + mm;
    const bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const dd  = String(now.getDate()).padStart(2, '0');
    const mon = bulan[now.getMonth()];
    const yyyy = now.getFullYear();
    document.getElementById('live-date').textContent = dd + ' ' + mon + ' ' + yyyy;
}
updateClock();
setInterval(updateClock, 1000);

const ctx = document.getElementById('salesChart').getContext('2d');
const labels = <?= json_encode($chart_labels) ?>;
const data   = <?= json_encode($chart_data) ?>;
const gradient = ctx.createLinearGradient(0, 0, 0, 240);
gradient.addColorStop(0, 'rgba(200, 88, 108, 0.25)');
gradient.addColorStop(1, 'rgba(200, 88, 108, 0.01)');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Pendapatan',
            data: data,
            fill: true,
            backgroundColor: gradient,
            borderColor: '#c8586c',
            borderWidth: 2.5,
            pointBackgroundColor: '#c8586c',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7,
            tension: 0.4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1a0a0e',
                titleColor: '#d4b8be',
                bodyColor: '#fff',
                padding: 12,
                cornerRadius: 10,
                callbacks: { label: ctx => ' Rp ' + ctx.raw.toLocaleString('id-ID') }
            }
        },
        scales: {
            x: { grid: { display: false }, ticks: { font: { family: 'DM Sans', size: 11 }, color: '#8a7070' } },
            y: {
                grid: { color: '#f0e8e8', drawBorder: false },
                ticks: {
                    font: { family: 'DM Sans', size: 11 },
                    color: '#8a7070',
                    callback: val => 'Rp' + (val >= 1000000 ? (val/1000000).toFixed(1)+'jt' : val >= 1000 ? (val/1000).toFixed(0)+'rb' : val)
                }
            }
        }
    }
});
</script>
</body>
</html>