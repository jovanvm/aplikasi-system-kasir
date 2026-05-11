<?php
session_start();
include 'koneksi.php';

// Proteksi Halaman: Cek apakah sudah login
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];

// Ambil jumlah pesanan pending untuk notifikasi sidebar
$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_pending = mysqli_fetch_assoc($q_pending);

// Penanganan Pencarian
$keyword = "";
$query = "SELECT * FROM menu ORDER BY id_menu DESC"; // Default query

if (isset($_POST['search'])) {
    $keyword = mysqli_real_escape_string($conn, $_POST['keyword']);
    $query = "SELECT * FROM menu WHERE nama_menu LIKE '%$keyword%' OR kategori LIKE '%$keyword%' ORDER BY id_menu DESC";
}

$result = mysqli_query($conn, $query);
$total_menu = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - Phoebe's Suite</title>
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
        .sidebar-brand-text h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.35rem; color: #fff; font-weight: 700; line-height: 1.1; }
        .sidebar-brand-text h2 span { color: var(--primary); }
        .sidebar-brand-text small { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 2px; color: var(--gold); font-weight: 500; display: block; margin-top: 2px; }

        .sidebar nav { padding: 20px 16px; flex: 1; display: flex; flex-direction: column; }
        .sidebar nav a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: var(--sidebar-text); text-decoration: none; border-radius: 12px; font-size: 0.875rem; margin-bottom: 4px; transition: all 0.25s ease; }
        .sidebar nav a i { width: 18px; font-size: 0.85rem; opacity: 0.7; }
        .sidebar nav a:hover { background: rgba(255,255,255,0.07); color: #fff; }
        .sidebar nav a.active { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; font-weight: 600; box-shadow: 0 4px 15px rgba(200,88,108,0.4); }
        .badge-notif { background: var(--danger); color: white; font-size: 0.7rem; padding: 2px 8px; border-radius: 50px; margin-left: auto; }
        .sidebar-logout { padding: 16px; border-top: 1px solid rgba(255,255,255,0.06); }
        .sidebar-logout a { display: flex; align-items: center; gap: 10px; padding: 12px 14px; color: #e87b8a; text-decoration: none; border-radius: 12px; font-size: 0.875rem; transition: all 0.25s; }

        /* ===== MAIN ===== */
        .main-content { margin-left: 260px; flex: 1; padding: 40px 44px; min-height: 100vh; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 36px; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; line-height: 1.1; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }

        .btn-primary { display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; box-shadow: 0 4px 15px rgba(200,88,108,0.35); font-size: 0.875rem; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(200,88,108,0.45); }

        /* ===== SEARCH BAR ===== */
        .search-card { background: var(--card-bg); border-radius: 16px; padding: 18px 22px; border: 1px solid var(--border); box-shadow: var(--shadow); margin-bottom: 20px; display: flex; gap: 12px; align-items: center; }
        .search-wrap { position: relative; flex: 1; }
        .search-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #ccc; font-size: 0.85rem; }
        .search-input { width: 100%; padding: 11px 16px 11px 40px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 0.875rem; color: var(--text-dark); background: var(--bg); outline: none; transition: all 0.25s; }
        .search-input:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 3px rgba(200,88,108,0.1); }
        .btn-search { display: inline-flex; align-items: center; gap: 8px; padding: 11px 20px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; transition: all 0.25s; font-size: 0.85rem; }
        .btn-reset { display: inline-flex; align-items: center; gap: 8px; padding: 11px 18px; background: var(--bg); color: var(--text-muted); border: 1.5px solid var(--border); border-radius: 10px; font-weight: 500; text-decoration: none; transition: all 0.25s; font-size: 0.85rem; }

        /* ===== TABLE ===== */
        .table-card { background: var(--card-bg); border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow); overflow: hidden; }
        .table-card-header { padding: 22px 28px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .table-card-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .badge-count { background: var(--primary-light); color: var(--primary); font-size: 0.75rem; font-weight: 700; padding: 4px 12px; border-radius: 50px; }

        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--bg); padding: 14px 20px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); text-align: left; border-bottom: 1px solid var(--border); }
        tbody td { padding: 16px 20px; font-size: 0.875rem; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tbody tr:hover { background: #fdf5f6; }

        .menu-name { font-weight: 600; color: var(--text-dark); margin-bottom: 3px; }
        .menu-desc { font-size: 0.78rem; color: var(--text-muted); line-height: 1.4; }
        
        /* Badge Kategori Dinamis */
        .badge-kategori { display: inline-block; padding: 4px 12px; border-radius: 50px; font-size: 0.72rem; font-weight: 700; text-transform: capitalize; }
        .badge-kategori.cake { background: var(--primary-light); color: var(--primary); }
        .badge-kategori.pastry { background: var(--gold-light); color: #b7811b; }
        .badge-kategori.cookies { background: #e8f5e9; color: #2e7d32; }

        .stok-ok { color: #059669; font-weight: 700; }
        .stok-low { display: inline-flex; align-items: center; gap: 5px; color: #dc2626; font-weight: 700; background: #fee2e2; padding: 4px 10px; border-radius: 8px; font-size: 0.82rem; }
        .harga { font-weight: 700; color: var(--text-dark); }
        
        .action-btn { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 9px; text-decoration: none; font-size: 0.8rem; transition: all 0.2s; margin: 0 2px; }
        .action-edit { background: #f3f4f6; color: #4b5563; }
        .action-edit:hover { background: #dbeafe; color: #1d4ed8; transform: scale(1.1); }
        .action-delete { background: #fee2e2; color: #ef4444; }
        .action-delete:hover { background: #fca5a5; color: #991b1b; transform: scale(1.1); }
        
        .empty-state { text-align: center; padding: 60px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 2.5rem; color: var(--border); margin-bottom: 14px; display: block; }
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
            <a href="tampil_menu.php" class="active"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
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
            <h1>Kelola Menu</h1>
            <p>Manajemen inventaris produk Phoebe's Kitchen.</p>
        </div>
        <?php if ($role == 'admin') : ?>
            <a href="tambah_menu.php" class="btn-primary"><i class="fa-solid fa-plus"></i> Tambah Menu Baru</a>
        <?php endif; ?>
    </div>

    <div class="search-card">
        <form method="POST" style="display:flex; gap:12px; width:100%; align-items:center;">
            <div class="search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="keyword" class="search-input" placeholder="Cari nama kue atau kategori..." value="<?= htmlspecialchars($keyword); ?>">
            </div>
            <button type="submit" name="search" class="btn-search"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
            <?php if ($keyword != "") : ?>
                <a href="tampil_menu.php" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-card">
        <div class="table-card-header">
            <h3><i class="fa-solid fa-list"></i> Daftar Menu</h3>
            <span class="badge-count"><?= $total_menu; ?> produk tersedia</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width:50px; text-align:center;">No</th>
                    <th>Informasi Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <?php if ($role == 'admin') : ?><th style="text-align:center;">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                if ($total_menu > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        // Class dinamis untuk warna kategori
                        $kat_class = strtolower($row['kategori']);
                ?>
                <tr>
                    <td style="text-align:center; color:var(--text-muted); font-weight:500;"><?= $no++; ?></td>
                    <td>
                        <div class="menu-name"><?= htmlspecialchars($row['nama_menu']); ?></div>
                        <div class="menu-desc">
                            <?= (!empty($row['deskripsi'])) ? htmlspecialchars(substr($row['deskripsi'], 0, 50)) . '...' : '<i style="color:#ddd">Tidak ada deskripsi</i>'; ?>
                        </div>
                    </td>
                    <td><span class="badge-kategori <?= $kat_class; ?>"><?= htmlspecialchars($row['kategori']); ?></span></td>
                    <td class="harga">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>
                    <td>
                        <?php if ($row['stok'] <= 5) : ?>
                            <span class="stok-low"><i class="fa-solid fa-triangle-exclamation"></i><?= $row['stok']; ?> — Low</span>
                        <?php else : ?>
                            <span class="stok-ok"><?= $row['stok']; ?></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($role == 'admin') : ?>
                    <td style="text-align:center;">
                        <a href="edit_menu.php?id=<?= $row['id_menu']; ?>" class="action-btn action-edit" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                        <a href="hapus_menu.php?id=<?= $row['id_menu']; ?>" class="action-btn action-delete" title="Hapus" onclick="return confirm('Hapus menu ini?')"><i class="fa-solid fa-trash"></i></a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php
                    }
                } else {
                    $cols = ($role == 'admin') ? 6 : 5;
                    echo "<tr><td colspan='$cols'><div class='empty-state'><i class='fa-solid fa-box-open'></i><p>Menu tidak ditemukan atau masih kosong.</p></div></td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>