<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];

$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_pending = mysqli_fetch_assoc($q_pending);

$query_menu = mysqli_query($conn, "SELECT * FROM menu WHERE stok > 0 ORDER BY nama_menu ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Phoebe's Suite</title>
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
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 36px; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; line-height: 1.1; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }
        .kasir-badge { background: var(--card-bg); border: 1px solid var(--border); border-radius: 50px; padding: 9px 18px; font-size: 0.8rem; color: var(--text-muted); box-shadow: var(--shadow); display: flex; align-items: center; gap: 8px; }
        .kasir-badge strong { color: var(--primary); }

        .layout { display: flex; gap: 24px; align-items: flex-start; }
        .card { background: var(--card-bg); border-radius: 20px; padding: 32px; border: 1px solid var(--border); box-shadow: var(--shadow); }
        .card-title { font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; font-weight: 700; margin-bottom: 28px; display: flex; align-items: center; gap: 10px; padding-bottom: 16px; border-bottom: 1px solid var(--border); }
        .card-title i { color: var(--primary); font-size: 1rem; }
        .form-group { margin-bottom: 22px; }
        .form-label { display: block; margin-bottom: 8px; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-muted); }
        .input-wrap { position: relative; }
        .input-wrap i.icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #ccc; font-size: 0.85rem; pointer-events: none; transition: color 0.25s; }
        .form-control { width: 100%; padding: 13px 16px 13px 44px; border: 1.5px solid var(--border); border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; color: var(--text-dark); background: var(--bg); transition: all 0.25s; outline: none; appearance: none; }
        .form-control:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(200,88,108,0.1); }
        .input-wrap:focus-within i.icon { color: var(--primary); }
        .form-control::placeholder { color: #d5c8c8; }
        select.form-control { cursor: pointer; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%238a7070' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 16px center; padding-right: 40px; }
        .metode-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 2px; }
        .metode-option { position: relative; }
        .metode-option input[type="radio"] { position: absolute; opacity: 0; width: 0; height: 0; }
        .metode-label { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border: 1.5px solid var(--border); border-radius: 12px; cursor: pointer; font-size: 0.85rem; color: var(--text-muted); background: var(--bg); transition: all 0.2s; font-weight: 500; }
        .metode-label i { font-size: 1rem; width: 20px; text-align: center; color: #ccc; transition: color 0.2s; }
        .metode-option input[type="radio"]:checked + .metode-label { border-color: var(--primary); background: var(--primary-light); color: var(--primary-dark); }
        .metode-option input[type="radio"]:checked + .metode-label i { color: var(--primary); }
        .metode-label:hover { border-color: var(--primary); color: var(--primary-dark); }
        .btn-bayar { width: 100%; padding: 16px 24px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; border-radius: 14px; font-family: 'DM Sans', sans-serif; font-size: 1rem; font-weight: 700; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 6px 20px rgba(200,88,108,0.4); margin-top: 28px; }
        .btn-bayar:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(200,88,108,0.5); }
        .btn-bayar:active { transform: translateY(0); }
        .side-panel { flex: 0 0 280px; }
        .panduan-card { background: var(--card-bg); border-radius: 20px; padding: 26px; border: 1px solid var(--border); box-shadow: var(--shadow); margin-bottom: 18px; }
        .panduan-card h4 { font-family: 'Cormorant Garamond', serif; font-size: 1.1rem; font-weight: 700; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .panduan-card h4 i { color: var(--gold); }
        .panduan-item { display: flex; align-items: flex-start; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); }
        .panduan-item:last-child { border-bottom: none; padding-bottom: 0; }
        .panduan-num { width: 24px; height: 24px; background: var(--primary-light); color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 700; flex-shrink: 0; margin-top: 1px; }
        .panduan-item p { font-size: 0.82rem; color: var(--text-muted); line-height: 1.6; }
        .status-mini { background: var(--card-bg); border-radius: 16px; padding: 18px 22px; border: 1px solid var(--border); box-shadow: var(--shadow); display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; }
        .status-label { color: var(--text-muted); font-size: 0.8rem; }
        .status-value-online { display: flex; align-items: center; gap: 6px; color: #059669; font-weight: 600; font-size: 0.82rem; }
        .dot-online { width: 8px; height: 8px; border-radius: 50%; background: #059669; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(1.3); } }
        .preview-harga { background: var(--bg); border: 1px solid var(--border); border-radius: 12px; padding: 16px 20px; margin-bottom: 6px; display: flex; justify-content: space-between; align-items: center; }
        .preview-harga .label { font-size: 0.8rem; color: var(--text-muted); }
        .preview-harga .amount { font-family: 'Cormorant Garamond', serif; font-size: 1.5rem; font-weight: 700; color: var(--primary); }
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
        <?php if ($role == 'admin') : ?>
            <a href="tampil_menu.php"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
            <a href="laporan.php"><i class="fa-solid fa-file-invoice"></i> Laporan</a>
            <a href="kelola_user.php"><i class="fa-solid fa-users"></i> Pengguna</a>
        <?php endif; ?>
        <a href="transaksi.php" class="active"><i class="fa-solid fa-cash-register"></i> Transaksi Kasir</a>
    </nav>
    <div class="sidebar-logout">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>Input Transaksi</h1>
            <p>Proses penjualan produk Phoebe's Kitchen.</p>
        </div>
        <div class="kasir-badge">
            <i class="fa-solid fa-user-tie"></i> Kasir: <strong><?= htmlspecialchars($nama); ?></strong>
        </div>
    </div>

    <div class="layout">
        <div class="card" style="flex: 2;">
            <div class="card-title"><i class="fa-solid fa-cart-plus"></i> Formulir Pemesanan</div>
            <form action="proses_transaksi.php" method="POST" id="formTransaksi">
                <div class="form-group">
                    <label class="form-label">Pilih Produk Kue</label>
                    <div class="input-wrap">
                        <select name="id_menu" id="selectMenu" class="form-control" required onchange="updatePreview()">
                            <option value="">-- Pilih Menu --</option>
                            <?php while ($m = mysqli_fetch_assoc($query_menu)) { ?>
                                <option value="<?= $m['id_menu']; ?>" data-harga="<?= $m['harga']; ?>" data-stok="<?= $m['stok']; ?>">
                                    <?= htmlspecialchars($m['nama_menu']); ?> (Stok: <?= $m['stok']; ?>) — Rp <?= number_format($m['harga'], 0, ',', '.'); ?>
                                </option>
                            <?php } ?>
                        </select>
                        <i class="fa-solid fa-cookie-bite icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Jumlah Pembelian</label>
                    <div class="input-wrap">
                        <input type="number" name="jumlah" id="inputJumlah" class="form-control" min="1" placeholder="Masukkan jumlah item..." required oninput="updatePreview()">
                        <i class="fa-solid fa-hashtag icon"></i>
                    </div>
                </div>

                <div class="preview-harga" id="previewHarga" style="display:none;">
                    <span class="label"><i class="fa-solid fa-calculator"></i> Estimasi Total</span>
                    <span class="amount" id="totalAmount">Rp 0</span>
                </div>

                <div class="form-group" style="margin-top:22px;">
                    <label class="form-label">Metode Pembayaran</label>
                    <div class="metode-grid">
                        <div class="metode-option">
                            <input type="radio" name="metode_pembayaran" id="m_tunai" value="Tunai" checked>
                            <label class="metode-label" for="m_tunai"><i class="fa-solid fa-money-bill-wave"></i> Tunai (Cash)</label>
                        </div>
                        <div class="metode-option">
                            <input type="radio" name="metode_pembayaran" id="m_qris" value="QRIS">
                            <label class="metode-label" for="m_qris"><i class="fa-solid fa-qrcode"></i> QRIS / LinkAja</label>
                        </div>
                        <div class="metode-option">
                            <input type="radio" name="metode_pembayaran" id="m_ewallet" value="E-Wallet">
                            <label class="metode-label" for="m_ewallet"><i class="fa-solid fa-wallet"></i> E-Wallet</label>
                        </div>
                        <div class="metode-option">
                            <input type="radio" name="metode_pembayaran" id="m_transfer" value="Transfer">
                            <label class="metode-label" for="m_transfer"><i class="fa-solid fa-building-columns"></i> Bank Transfer</label>
                        </div>
                    </div>
                </div>

                <button type="submit" name="bayar" class="btn-bayar">
                    <i class="fa-solid fa-receipt"></i> Konfirmasi & Proses Bayar
                </button>
            </form>
        </div>

        <div class="side-panel">
            <div class="panduan-card">
                <h4><i class="fa-solid fa-circle-info"></i> Panduan Kasir</h4>
                <div class="panduan-item"><div class="panduan-num">1</div><p>Pilih produk dan verifikasi stok sesuai kondisi fisik di etalase.</p></div>
                <div class="panduan-item"><div class="panduan-num">2</div><p>Masukkan jumlah yang dipesan oleh pelanggan.</p></div>
                <div class="panduan-item"><div class="panduan-num">3</div><p>Untuk pembayaran digital, pastikan dana diterima sebelum konfirmasi.</p></div>
                <div class="panduan-item"><div class="panduan-num">4</div><p>Stok akan dipotong otomatis setelah transaksi diproses.</p></div>
            </div>
            <div class="status-mini">
                <span class="status-label">Status Sistem</span>
                <span class="status-value-online"><span class="dot-online"></span> Online</span>
            </div>
        </div>
    </div>
</div>

<script>
function updatePreview() {
    const select = document.getElementById('selectMenu');
    const jumlah = document.getElementById('inputJumlah').value;
    const preview = document.getElementById('previewHarga');
    const totalEl = document.getElementById('totalAmount');
    const harga = parseInt(select.options[select.selectedIndex].getAttribute('data-harga')) || 0;
    if (harga > 0 && jumlah > 0) {
        totalEl.textContent = 'Rp ' + (harga * parseInt(jumlah)).toLocaleString('id-ID');
        preview.style.display = 'flex';
    } else {
        preview.style.display = 'none';
    }
}
</script>
</body>
</html>