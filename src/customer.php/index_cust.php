<?php
session_start();
include '../koneksi.php';

// Proteksi: hanya customer
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$nama = $_SESSION['nama'];
$id_user = $_SESSION['id_user'];

// Ambil menu
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';
$where  = $search ? "WHERE nama_menu LIKE '%$search%'" : "";
$q_menu = mysqli_query($conn, "SELECT * FROM menu $where ORDER BY id_menu ASC");

// Hitung item di keranjang
$q_cart = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM keranjang WHERE id_user = '$id_user'");
$res_cart = mysqli_fetch_assoc($q_cart);
$cart_count = $res_cart['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c;
            --primary-light: #fde8ec;
            --primary-hover: #b04560;
            --gold: #a07040;
            --bg: #fdf8f5;
            --bg2: #fff9f7;
            --white: #ffffff;
            --text: #2b1a1e;
            --text-muted: #9c7c82;
            --border: #f0e4e4;
            --nav-bg: #ffffff;
            --hero-bg: linear-gradient(160deg, #fde8ec 0%, #fdf5ee 60%, #fdf8f5 100%);
            --shadow-sm: 0 2px 12px rgba(200,88,108,0.07);
            --shadow-md: 0 6px 28px rgba(200,88,108,0.12);
            --radius: 18px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Nunito', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            background: var(--nav-bg);
            border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 100;
            padding: 0 48px;
            display: flex; align-items: center; justify-content: space-between;
            height: 68px;
            box-shadow: 0 2px 16px rgba(200,88,108,0.06);
        }

        .nav-brand {
            display: flex; align-items: center; gap: 12px;
            text-decoration: none;
        }

        .nav-logo {
            width: 40px; height: 40px;
            background: var(--primary);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 900; font-size: 1.1rem;
        }

        .nav-brand span {
            font-size: 1.05rem; font-weight: 800;
            color: var(--text);
        }

        .nav-links {
            display: flex; align-items: center; gap: 6px;
        }

        .nav-links a {
            display: flex; align-items: center; gap: 7px;
            padding: 9px 16px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 0.9rem; font-weight: 600;
            transition: all 0.2s;
            position: relative;
        }

        .nav-links a:hover {
            background: var(--primary-light);
            color: var(--primary);
        }

        .nav-links a i { font-size: 0.85rem; }

        .cart-badge {
            position: absolute; top: 4px; right: 6px;
            background: var(--primary); color: white;
            font-size: 0.6rem; font-weight: 800;
            width: 16px; height: 16px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            <?= $cart_count > 0 ? '' : 'display: none;' ?>
        }

        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            padding: 9px 20px;
            background: var(--text);
            color: white;
            border-radius: 12px;
            text-decoration: none;
            font-size: 0.875rem; font-weight: 700;
            transition: all 0.2s;
            margin-left: 8px;
        }

        .btn-logout:hover { background: var(--primary); }

        /* ===== HERO ===== */
        .hero {
            background: var(--hero-bg);
            padding: 72px 48px 80px;
            text-align: center;
        }

        .hero h1 {
            font-size: 3rem; font-weight: 900;
            color: var(--text);
            line-height: 1.15;
            margin-bottom: 14px;
        }

        .hero p {
            color: var(--text-muted);
            font-size: 1.05rem; font-weight: 500;
            margin-bottom: 36px;
        }

        .search-wrap {
            max-width: 600px; margin: 0 auto;
            position: relative;
        }

        .search-wrap i {
            position: absolute; left: 22px; top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted); font-size: 0.95rem;
        }

        .search-input {
            width: 100%;
            padding: 18px 24px 18px 52px;
            border: none;
            border-radius: 18px;
            background: white;
            box-shadow: 0 8px 30px rgba(200,88,108,0.12);
            font-family: 'Nunito', sans-serif;
            font-size: 0.95rem; font-weight: 600;
            color: var(--text);
            outline: none;
            transition: box-shadow 0.25s;
        }

        .search-input:focus {
            box-shadow: 0 8px 30px rgba(200,88,108,0.22);
        }

        .search-input::placeholder { color: #c9a8b0; font-weight: 500; }

        /* ===== MAIN ===== */
        .main { padding: 48px 48px 80px; }

        .section-title {
            font-size: 1.3rem; font-weight: 800;
            color: var(--text); margin-bottom: 28px;
        }

        /* ===== MENU GRID ===== */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .menu-card {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .menu-img-wrap {
            background: var(--primary-light);
            aspect-ratio: 1 / 0.85;
            display: flex; align-items: center; justify-content: center;
            font-size: 5rem;
        }

        .menu-img-wrap img {
            width: 100%; height: 100%;
            object-fit: cover;
        }

        .menu-info {
            padding: 20px 22px 22px;
        }

        .menu-name {
            font-size: 1rem; font-weight: 800;
            color: var(--text); margin-bottom: 4px;
        }

        .menu-desc {
            font-size: 0.8rem; color: var(--text-muted);
            font-weight: 500; margin-bottom: 16px;
            line-height: 1.5;
        }

        .menu-footer {
            display: flex; align-items: center;
            justify-content: space-between;
        }

        .menu-price {
            font-size: 1rem; font-weight: 800;
            color: var(--gold);
        }

        .btn-tambah {
            display: flex; align-items: center; gap: 7px;
            padding: 9px 18px;
            background: var(--primary-light);
            color: var(--primary);
            border: none; border-radius: 12px;
            font-family: 'Nunito', sans-serif;
            font-size: 0.85rem; font-weight: 700;
            cursor: pointer; transition: all 0.2s;
        }

        .btn-tambah:hover {
            background: var(--primary);
            color: white;
            transform: scale(1.04);
        }

        /* empty state */
        .empty-state {
            text-align: center; padding: 80px 20px;
            color: var(--text-muted);
            grid-column: 1/-1;
        }

        .empty-state i { font-size: 3rem; margin-bottom: 16px; display: block; }

        /* ===== TOAST ===== */
        .toast {
            position: fixed; bottom: 30px; left: 50%;
            transform: translateX(-50%) translateY(80px);
            background: var(--text);
            color: white; padding: 14px 28px;
            border-radius: 50px; font-size: 0.875rem; font-weight: 700;
            box-shadow: 0 8px 30px rgba(0,0,0,0.2);
            transition: transform 0.35s cubic-bezier(.34,1.56,.64,1);
            z-index: 999; white-space: nowrap;
        }

        .toast.show { transform: translateX(-50%) translateY(0); }

        /* ===== HELP BTN ===== */
        .help-btn {
            position: fixed; bottom: 28px; right: 28px;
            width: 48px; height: 48px;
            background: var(--text);
            color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; text-decoration: none;
            box-shadow: var(--shadow-md);
            transition: background 0.2s;
        }

        .help-btn:hover { background: var(--primary); }

        @media (max-width: 1024px) { .menu-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 640px)  { 
            .navbar { padding: 0 20px; }
            .hero { padding: 48px 20px 56px; }
            .hero h1 { font-size: 2rem; }
            .main { padding: 32px 20px 60px; }
            .menu-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a class="nav-brand" href="index.php">
        <div class="nav-logo">P</div>
        <span>Phoebe's Suite</span>
    </a>
    <div class="nav-links">
        <a href="keranjang.php">
            <i class="fa-solid fa-cart-shopping"></i> Keranjang
            <?php if ($cart_count > 0): ?>
                <span class="cart-badge" style="display:flex;"><?= $cart_count ?></span>
            <?php endif; ?>
        </a>
        <a href="riwayat.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat</a>
        <a href="profil.php"><i class="fa-regular fa-circle-user"></i> Profil</a>
        <a href="../logout.php" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <h1>Selamat Datang di<br>Phoebe's Suite</h1>
    <p>Temukan berbagai kue dan roti segar yang dibuat dengan cinta</p>
    <form method="GET" action="index.php" class="search-wrap">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="q" class="search-input"
               placeholder="Cari menu..."
               value="<?= htmlspecialchars($search) ?>" autocomplete="off">
    </form>
</section>

<!-- MENU -->
<main class="main">
    <div class="section-title">Menu Kami</div>
    <div class="menu-grid">
        <?php if (mysqli_num_rows($q_menu) === 0): ?>
            <div class="empty-state">
                <i class="fa-solid fa-cookie-bite"></i>
                <p>Menu tidak ditemukan.</p>
            </div>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($q_menu)): ?>
            <div class="menu-card">
                <div class="menu-img-wrap">
                    <?php if (!empty($row['gambar']) && file_exists('../uploads/' . $row['gambar'])): ?>
                        <img src="../uploads/<?= htmlspecialchars($row['gambar']) ?>" alt="<?= htmlspecialchars($row['nama_menu']) ?>">
                    <?php else: ?>
                        <span>🍰</span>
                    <?php endif; ?>
                </div>
                <div class="menu-info">
                    <div class="menu-name"><?= htmlspecialchars($row['nama_menu']) ?></div>
                    <?php if (!empty($row['deskripsi'])): ?>
                        <div class="menu-desc"><?= htmlspecialchars($row['deskripsi']) ?></div>
                    <?php endif; ?>
                    <div class="menu-footer">
                        <div class="menu-price">Rp<?= number_format($row['harga'], 0, ',', '.') ?></div>
                        <button class="btn-tambah" onclick="tambahKeranjang(<?= $row['id_menu'] ?>, '<?= addslashes($row['nama_menu']) ?>')">
                            <i class="fa-solid fa-plus"></i> Tambah
                        </button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</main>

<a href="#" class="help-btn" title="Bantuan"><i class="fa-solid fa-question"></i></a>
<div class="toast" id="toast"></div>

<script>
function tambahKeranjang(id, nama) {
    fetch('ajax_keranjang.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=tambah&id_menu=' + id
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('✓ ' + nama + ' ditambahkan ke keranjang');
        }
    })
    .catch(() => showToast('Terjadi kesalahan'));
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}
</script>

</body>
</html>