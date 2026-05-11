<?php
session_start();
include 'koneksi.php';

// Proteksi Halaman: Hanya Admin yang boleh masuk
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];

// Hitung notifikasi pesanan pending untuk sidebar
$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_pending = mysqli_fetch_assoc($q_pending);

// --- LOGIC SIMPAN MENU ---
if (isset($_POST['simpan'])) {
    $nama_menu = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    
    // LOGIC KATEGORI BARU: Cek jika user memilih 'Lainnya'
    if ($_POST['kategori'] == 'Lainnya' && !empty($_POST['kategori_baru'])) {
        $kategori = mysqli_real_escape_string($conn, $_POST['kategori_baru']);
    } else {
        $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    }

    $harga     = $_POST['harga'];
    $stok      = $_POST['stok'];
    $desc      = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    if (!is_numeric($harga) || !is_numeric($stok) || $harga < 0 || $stok < 0) {
        echo "<script>alert('Harga dan Stok harus berupa angka positif!');</script>";
    } else {
        $query = "INSERT INTO menu (nama_menu, kategori, harga, stok, deskripsi) 
                  VALUES ('$nama_menu', '$kategori', '$harga', '$stok', '$desc')";
        
        if (mysqli_query($conn, $query)) {
            echo "<script>alert('Menu berhasil ditambahkan!'); window.location='tampil_menu.php';</script>";
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Menu - Phoebe's Suite</title>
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
        .sidebar-logo { width: 46px; height: 46px; border-radius: 50%; object-fit: contain; background: #1e1118; border: 2px solid rgba(200,88,108,0.4); flex-shrink: 0; }
        .sidebar-brand-text h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.35rem; color: #fff; font-weight: 700; line-height: 1.1; }
        .sidebar-brand-text h2 span { color: var(--primary); }
        .sidebar-brand-text small { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 2px; color: var(--gold); font-weight: 500; display: block; margin-top: 2px; }
        .sidebar nav { padding: 20px 16px; flex: 1; display: flex; flex-direction: column; }
        .sidebar nav a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: var(--sidebar-text); text-decoration: none; border-radius: 12px; font-size: 0.875rem; margin-bottom: 4px; transition: all 0.25s ease; }
        .sidebar nav a.active { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; font-weight: 600; box-shadow: 0 4px 15px rgba(200,88,108,0.4); }
        .badge-notif { background: var(--danger); color: white; font-size: 0.7rem; padding: 2px 8px; border-radius: 50px; margin-left: auto; }
        .sidebar-logout { padding: 16px; border-top: 1px solid rgba(255,255,255,0.06); }
        .sidebar-logout a { display: flex; align-items: center; gap: 10px; padding: 12px 14px; color: #e87b8a; text-decoration: none; border-radius: 12px; font-size: 0.875rem; }

        /* ===== MAIN ===== */
        .main-content { margin-left: 260px; flex: 1; padding: 40px 44px; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 36px; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; color: var(--text-dark); line-height: 1.1; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }
        .time-badge { background: var(--card-bg); border: 1px solid var(--border); border-radius: 50px; padding: 9px 18px; font-size: 0.8rem; color: var(--text-muted); box-shadow: var(--shadow); display: flex; align-items: center; gap: 8px; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 10px; }
        .breadcrumb a { color: var(--primary); text-decoration: none; }

        /* ===== FORM LAYOUT ===== */
        .form-layout { display: flex; gap: 24px; align-items: flex-start; }
        .card { background: var(--card-bg); border-radius: 20px; padding: 32px; border: 1px solid var(--border); box-shadow: var(--shadow); flex: 2; max-width: 680px; }
        .card-title { font-family: 'Cormorant Garamond', serif; font-size: 1.35rem; font-weight: 700; margin-bottom: 28px; display: flex; align-items: center; gap: 10px; padding-bottom: 16px; border-bottom: 1px solid var(--border); }
        .card-title i { color: var(--primary); }

        .form-group { margin-bottom: 22px; }
        .form-label { display: block; margin-bottom: 8px; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-muted); }
        .input-wrap { position: relative; }
        .input-wrap i.icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #ccc; font-size: 0.85rem; pointer-events: none; }
        .form-control { width: 100%; padding: 13px 16px 13px 44px; border: 1.5px solid var(--border); border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; color: var(--text-dark); background: var(--bg); transition: all 0.25s ease; outline: none; }
        .form-control:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(200, 88, 108, 0.1); }

        /* ===== CATEGORY RADIO CHIPS ===== */
        .kategori-grid { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px; }
        .kategori-grid input[type="radio"] { display: none; }
        .kategori-chip { display: flex; align-items: center; gap: 7px; padding: 10px 18px; border: 1.5px solid var(--border); border-radius: 50px; cursor: pointer; font-size: 0.85rem; font-weight: 500; color: var(--text-muted); background: var(--bg); transition: all 0.25s; }
        .kategori-grid input:checked + .kategori-chip { border-color: var(--primary); background: var(--primary-light); color: var(--primary); font-weight: 600; box-shadow: 0 0 0 3px rgba(200,88,108,0.12); }

        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn-group { display: flex; gap: 14px; margin-top: 32px; }
        .btn-primary { flex: 2; padding: 14px 24px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 15px rgba(200,88,108,0.35); text-decoration: none; }
        .btn-secondary { flex: 1; padding: 14px 24px; background: var(--bg); color: var(--text-muted); border: 1.5px solid var(--border); border-radius: 12px; font-weight: 500; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; }

        /* SIDE PANEL */
        .side-panel { flex: 1; min-width: 220px; display: flex; flex-direction: column; gap: 16px; }
        .mini-stat { background: var(--card-bg); border: 1px solid var(--border); border-radius: 18px; padding: 18px 20px; box-shadow: var(--shadow); display: flex; align-items: center; gap: 14px; }
        .mini-stat-icon { width: 40px; height: 40px; border-radius: 10px; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; }
        .hint-box { background: var(--gold-light); border: 1px solid #e8d5a3; border-radius: 18px; padding: 20px 22px; }
        .hint-box h4 { font-size: 0.82rem; font-weight: 700; color: #92690f; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
        .hint-box ul { list-style: none; }
        .hint-box ul li { font-size: 0.82rem; color: #7a5a0f; padding: 7px 0; border-bottom: 1px solid rgba(201,168,76,0.2); display: flex; align-items: flex-start; gap: 8px; }
        
        /* Input Tambahan untuk Kategori Baru */
        #input-kategori-baru { display: none; margin-top: 10px; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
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
        <a href="tampil_menu.php" class="active"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
        <a href="laporan.php"><i class="fa-solid fa-file-invoice"></i> Laporan</a>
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
            <div class="breadcrumb">
                <a href="tampil_menu.php"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
                <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
                <span>Tambah Menu Baru</span>
            </div>
            <h1>Tambah Menu Baru</h1>
            <p>Lengkapi detail produk untuk menambahkan item ke katalog.</p>
        </div>
        <div class="time-badge">
            <i class="fa-regular fa-clock"></i> <?= date('H:i') ?> WIB — <?= date('d M Y') ?>
        </div>
    </div>

    <div class="form-layout">
        <div class="card">
            <div class="card-title">
                <i class="fa-solid fa-plus-circle"></i> Detail Produk Baru
            </div>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nama Menu</label>
                    <div class="input-wrap">
                        <input type="text" name="nama_menu" class="form-control" placeholder="Contoh: Brownies Kukus Coklat" required>
                        <i class="fa-solid fa-cookie-bite icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <div class="kategori-grid">
                        <div>
                            <input type="radio" name="kategori" id="kat-cake" value="Cake" checked onclick="toggleKategoriBaru(false)">
                            <label class="kategori-chip" for="kat-cake"><i class="fa-solid fa-birthday-cake"></i> Cake</label>
                        </div>
                        <div>
                            <input type="radio" name="kategori" id="kat-pastry" value="Pastry" onclick="toggleKategoriBaru(false)">
                            <label class="kategori-chip" for="kat-pastry"><i class="fa-solid fa-bread-slice"></i> Pastry</label>
                        </div>
                        <div>
                            <input type="radio" name="kategori" id="kat-cookies" value="Cookies" onclick="toggleKategoriBaru(false)">
                            <label class="kategori-chip" for="kat-cookies"><i class="fa-solid fa-cookie"></i> Cookies</label>
                        </div>
                        <div>
                            <input type="radio" name="kategori" id="kat-lainnya" value="Lainnya" onclick="toggleKategoriBaru(true)">
                            <label class="kategori-chip" for="kat-lainnya"><i class="fa-solid fa-plus"></i> Lainnya</label>
                        </div>
                    </div>

                    <div id="input-kategori-baru">
                        <div class="input-wrap">
                            <input type="text" name="kategori_baru" class="form-control" placeholder="Masukkan nama kategori baru...">
                            <i class="fa-solid fa-tag icon"></i>
                        </div>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp)</label>
                        <div class="input-wrap">
                            <input type="number" name="harga" class="form-control" placeholder="0" min="0" required>
                            <i class="fa-solid fa-coins icon"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Awal</label>
                        <div class="input-wrap">
                            <input type="number" name="stok" class="form-control" placeholder="0" min="0" required>
                            <i class="fa-solid fa-boxes-stacked icon"></i>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Produk</label>
                    <textarea name="deskripsi" class="form-control no-icon" rows="4" style="padding-left:16px;" placeholder="Tuliskan deskripsi singkat menu..."></textarea>
                </div>

                <div class="btn-group">
                    <button type="submit" name="simpan" class="btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Menu Baru
                    </button>
                    <a href="tampil_menu.php" class="btn-secondary">
                        <i class="fa-solid fa-xmark"></i> Batal
                    </a>
                </div>
            </form>
        </div>

        <div class="side-panel">
            <div class="mini-stat">
                <div class="mini-stat-icon"><i class="fa-solid fa-utensils"></i></div>
                <div class="mini-stat-text">
                    <small style="display:block; font-size:0.7rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Total Menu Aktif</small>
                    <?php
                    $q_menu = mysqli_query($conn, "SELECT COUNT(*) as total FROM menu");
                    $r_menu = mysqli_fetch_assoc($q_menu);
                    ?>
                    <strong style="font-family:'Cormorant Garamond',serif; font-size:1.5rem;"><?= $r_menu['total'] ?></strong>
                </div>
            </div>

            <div class="hint-box">
                <h4><i class="fa-solid fa-lightbulb"></i> Tips Pengisian</h4>
                <ul>
                    <li><i class="fa-solid fa-check"></i> Gunakan nama produk yang jelas.</li>
                    <li><i class="fa-solid fa-check"></i> Pilih "Lainnya" jika kategori belum ada.</li>
                    <li><i class="fa-solid fa-check"></i> Harga diisi tanpa titik atau koma.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleKategoriBaru(show) {
        const inputDiv = document.getElementById('input-kategori-baru');
        const inputField = inputDiv.querySelector('input');
        if (show) {
            inputDiv.style.display = 'block';
            inputField.required = true;
            inputField.focus();
        } else {
            inputDiv.style.display = 'none';
            inputField.required = false;
        }
    }
</script>

</body>
</html>