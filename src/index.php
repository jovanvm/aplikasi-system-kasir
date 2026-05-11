<?php
session_start();
include 'koneksi.php';
$item_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$query = mysqli_query($conn, "SELECT * FROM menu WHERE stok > 0 ORDER BY kategori ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Menu - Phoebe's Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c;
            --primary-light: #f7d4da;
            --primary-dark: #a03a4e;
            --gold: #c9a84c;
            --gold-light: #fdf3dc;
            --bg: #fdf8f5;
            --card-bg: #ffffff;
            --text-dark: #1e1118;
            --text-muted: #8a7070;
            --border: #f0e8e8;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--text-dark); }

        /* NAVBAR */
        .navbar {
            background: rgba(253,248,245,0.9);
            backdrop-filter: blur(16px);
            padding: 15px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            position: sticky; top:0; z-index:1000;
        }

        .navbar-brand { 
            display: flex; 
            align-items: center;
            gap: 15px; 
            text-decoration: none;
        }

        /* Logo Style */
        .brand-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
            border-radius: 50%;
            background: #1e1118;
            padding: 3px;
            transition: transform 0.3s ease;
        }
        .navbar-brand:hover .brand-logo { transform: rotate(-5deg) scale(1.05); }

        .brand-info { display: flex; flex-direction: column; }
        .brand-info .logo-text { font-family:'Cormorant Garamond',serif; font-size:1.5rem; font-weight:700; color:var(--text-dark); line-height:1; }
        .brand-info .logo-text span { color:var(--primary); }
        .brand-info small { font-size:0.65rem; letter-spacing:2.5px; text-transform:uppercase; color:var(--gold); font-weight:500; }
        
        .btn-login {
            display:flex; align-items:center; gap:8px;
            padding:10px 22px;
            background:var(--text-dark); color:#fff;
            text-decoration:none; border-radius:50px;
            font-size:0.82rem; font-weight:500; transition:all 0.3s;
        }
        .btn-login:hover { background:var(--primary); transform:translateY(-1px); box-shadow:0 6px 20px rgba(200,88,108,0.35); }

        .floating-cart { position: fixed; bottom: 30px; right: 30px; background: var(--primary); color: white; width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(200,88,108,0.4); text-decoration: none; z-index: 999; transition: 0.3s; }
        .cart-badge { position: absolute; top: 0; right: 0; background: var(--text-dark); color: white; font-size: 10px; padding: 4px 7px; border-radius: 50%; border: 2px solid var(--bg); }
        .hero { text-align:center; padding:90px 20px 70px; position:relative; overflow:hidden; }
        .hero-eyebrow { display:inline-flex; align-items:center; gap:8px; background:var(--gold-light); border:1px solid rgba(201,168,76,0.3); color:#9a7528; padding:7px 18px; border-radius:50px; font-size:0.75rem; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; margin-bottom:22px; }
        .hero h1 { font-family:'Cormorant Garamond',serif; font-size:clamp(2.6rem,5vw,4rem); font-weight:700; color:var(--text-dark); line-height:1.15; margin-bottom:16px; }
        .hero h1 em { font-style:italic; color:var(--primary); }
        .hero p { color:var(--text-muted); font-size:1.05rem; max-width:480px; margin:0 auto; line-height:1.7; }
        .catalog-section { max-width:1200px; margin:0 auto; padding:20px 32px 80px; }
        .menu-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:26px; }
        .menu-card { background:var(--card-bg); border-radius:22px; padding:30px 26px 24px; border:1px solid var(--border); text-align:center; position:relative; overflow:hidden; transition:all 0.35s ease; }
        .order-controls { margin-top: 20px; display: flex; flex-direction: column; gap: 12px; }
        .qty-input-group { display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-order { background: var(--primary); color: white; border: none; padding: 12px; border-radius: 50px; font-weight: 600; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .footer { background:var(--text-dark); color:rgba(255,255,255,0.4); text-align:center; padding:36px 20px; font-size:0.82rem; }
        .stok-badge { display:inline-flex; align-items:center; gap:6px; background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; font-size:0.78rem; font-weight:600; padding:6px 14px; border-radius:50px; }
        .menu-price { font-family:'Cormorant Garamond',serif; font-size:1.6rem; font-weight:700; color:var(--text-dark); margin-bottom:14px; }
    </style>
</head>
<body>

<?php if($item_count > 0): ?>
<a href="keranjang.php" class="floating-cart">
    <i class="fa-solid fa-cart-shopping"></i>
    <span class="cart-badge"><?= $item_count ?></span>
</a>
<?php endif; ?>

<nav class="navbar">
    <a href="index.php" class="navbar-brand">
        <img src="assets/logo_phoebes.jpg" alt="Logo Phoebe's Kitchen" class="brand-logo">
        <div class="brand-info">
            <div class="logo-text">Phoebe's <span>Kitchen</span></div>
            <small>Homemade Bakery</small>
        </div>
    </a>

    <div style="display:flex;gap:12px;align-items:center;">
        <a href="keranjang.php" style="color:var(--text-dark); text-decoration:none; margin-right:15px; position:relative;">
            <i class="fa-solid fa-basket-shopping fa-lg"></i>
            <?php if($item_count > 0): ?><span style="position:absolute; top:-8px; right:-8px; background:var(--primary); color:white; font-size:10px; border-radius:50%; padding:2px 5px;"><?= $item_count ?></span><?php endif; ?>
        </a>
        <a href="login.php" class="btn-login">
            <i class="fa-solid fa-user-lock"></i> Staff Login
        </a>
    </div>
</nav>

<header class="hero">
    <div class="hero-eyebrow"><i class="fa-solid fa-star"></i> Freshly Baked Daily</div>
    <h1>Crafted with <em>Love</em><br>& Premium Ingredients</h1>
    <p>Setiap produk kami dibuat dengan tangan menggunakan bahan-bahan pilihan berkualitas tinggi.</p>
</header>

<section class="catalog-section">
    <div class="menu-grid">
        <?php
        $has_menu = false;
        while ($row = mysqli_fetch_assoc($query)) :
            $has_menu = true;
            $kat = strtolower($row['kategori']);
            $icon = ($kat == 'cookies') ? 'fa-cookie' : (($kat == 'pastry') ? 'fa-bread-slice' : 'fa-cake-candles');
        ?>
        <div class="menu-card">
            <div class="card-badge"><?= htmlspecialchars($row['kategori']); ?></div>
            <h3><?= htmlspecialchars($row['nama_menu']); ?></h3>
            <div class="menu-price"><span>Rp</span><?= number_format($row['harga'], 0, ',', '.'); ?></div>
            <div class="stok-badge">Tersedia <?= $row['stok']; ?> porsi</div>

            <form action="keranjang_aksi.php" method="POST" class="order-controls">
                <input type="hidden" name="id_menu" value="<?= $row['id_menu']; ?>">
                <input type="number" name="qty" value="1" min="1" max="<?= $row['stok']; ?>" style="width:60px; padding:5px; border-radius:5px; border:1px solid #ddd;">
                <button type="submit" class="btn-order">Tambah ke Keranjang</button>
            </form>
        </div>
        <?php endwhile; ?>
    </div>
</section>

<footer class="footer">
    <p>&copy; 2026 <strong>Phoebe's Kitchen</strong>. All rights reserved.</p>
</footer>

</body>
</html>