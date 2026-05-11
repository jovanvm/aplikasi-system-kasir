<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$nama    = $_SESSION['nama'];

// Ambil isi keranjang
$q = mysqli_query($conn,
    "SELECT k.id_keranjang, k.jumlah, m.id_menu, m.nama_menu, m.harga, m.gambar
     FROM keranjang k
     JOIN menu m ON k.id_menu = m.id_menu
     WHERE k.id_user = '$id_user'
     ORDER BY k.id_keranjang ASC");

$total = 0;
$items = [];
while ($row = mysqli_fetch_assoc($q)) {
    $row['subtotal'] = $row['harga'] * $row['jumlah'];
    $total += $row['subtotal'];
    $items[] = $row;
}

// Hitung badge keranjang
$cart_count = array_sum(array_column($items, 'jumlah'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - Phoebe's Suite</title>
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
            --white: #ffffff;
            --text: #2b1a1e;
            --text-muted: #9c7c82;
            --border: #f0e4e4;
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

        /* NAVBAR */
        .navbar {
            background: white;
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

        .nav-brand span { font-size: 1.05rem; font-weight: 800; color: var(--text); }

        .nav-links { display: flex; align-items: center; gap: 6px; }

        .nav-links a {
            display: flex; align-items: center; gap: 7px;
            padding: 9px 16px; border-radius: 12px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 0.9rem; font-weight: 600;
            transition: all 0.2s; position: relative;
        }

        .nav-links a:hover, .nav-links a.active {
            background: var(--primary-light);
            color: var(--primary);
        }

        .cart-badge {
            position: absolute; top: 4px; right: 6px;
            background: var(--primary); color: white;
            font-size: 0.6rem; font-weight: 800;
            width: 16px; height: 16px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
        }

        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            padding: 9px 20px;
            background: var(--text); color: white;
            border-radius: 12px; text-decoration: none;
            font-size: 0.875rem; font-weight: 700;
            transition: all 0.2s; margin-left: 8px;
        }

        .btn-logout:hover { background: var(--primary); }

        /* MAIN */
        .main { max-width: 820px; margin: 0 auto; padding: 52px 24px 80px; }

        .page-title {
            display: flex; align-items: center; gap: 14px;
            font-size: 1.7rem; font-weight: 900;
            color: var(--text); margin-bottom: 36px;
        }

        .page-title i { color: var(--gold); }

        /* CART ITEMS */
        .cart-box {
            background: white;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .cart-item {
            display: flex; align-items: center;
            padding: 22px 28px;
            border-bottom: 1px solid var(--border);
            gap: 16px;
            transition: background 0.2s;
        }

        .cart-item:last-child { border-bottom: none; }
        .cart-item:hover { background: var(--bg); }

        .item-img {
            width: 56px; height: 56px;
            background: var(--primary-light);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; flex-shrink: 0; overflow: hidden;
        }

        .item-img img { width: 100%; height: 100%; object-fit: cover; }

        .item-info { flex: 1; }

        .item-name { font-size: 0.95rem; font-weight: 800; color: var(--text); margin-bottom: 3px; }

        .item-price { font-size: 0.82rem; font-weight: 600; color: var(--text-muted); }

        .qty-controls {
            display: flex; align-items: center; gap: 0;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 50px; overflow: hidden;
        }

        .qty-btn {
            width: 36px; height: 36px;
            border: none; background: none;
            cursor: pointer; font-size: 0.9rem;
            color: var(--text-muted); font-weight: 800;
            transition: all 0.2s;
            display: flex; align-items: center; justify-content: center;
        }

        .qty-btn:hover { background: var(--primary-light); color: var(--primary); }

        .qty-num {
            min-width: 36px; text-align: center;
            font-size: 0.9rem; font-weight: 800; color: var(--text);
        }

        .item-subtotal {
            min-width: 100px; text-align: right;
            font-size: 0.95rem; font-weight: 800; color: var(--text);
        }

        .btn-hapus {
            width: 38px; height: 38px;
            border: none; background: var(--primary-light);
            border-radius: 12px; color: var(--primary);
            cursor: pointer; font-size: 0.9rem;
            transition: all 0.2s; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }

        .btn-hapus:hover { background: var(--primary); color: white; }

        /* TOTAL & CHECKOUT */
        .cart-footer {
            margin-top: 4px;
            background: white;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            padding: 24px 28px;
        }

        .total-row {
            display: flex; justify-content: space-between;
            align-items: center; margin-bottom: 18px;
        }

        .total-label { font-size: 1rem; font-weight: 700; color: var(--text); }

        .total-value {
            font-size: 1.4rem; font-weight: 900; color: var(--gold);
        }

        .btn-checkout {
            display: block; width: 100%;
            padding: 18px;
            background: #5c3d2e;
            color: white; border: none; border-radius: 14px;
            font-family: 'Nunito', sans-serif;
            font-size: 1rem; font-weight: 800;
            cursor: pointer; transition: all 0.25s;
            text-align: center; text-decoration: none;
            letter-spacing: 0.3px;
        }

        .btn-checkout:hover { background: var(--primary); transform: translateY(-1px); }

        /* EMPTY STATE */
        .empty-cart {
            text-align: center; padding: 80px 20px;
            color: var(--text-muted);
        }

        .empty-cart i { font-size: 4rem; color: var(--border); margin-bottom: 20px; display: block; }
        .empty-cart h3 { font-size: 1.1rem; font-weight: 800; margin-bottom: 8px; }
        .empty-cart a {
            display: inline-flex; align-items: center; gap: 8px;
            margin-top: 20px; padding: 12px 24px;
            background: var(--primary); color: white;
            border-radius: 12px; text-decoration: none;
            font-weight: 700; font-size: 0.9rem; transition: all 0.2s;
        }
        .empty-cart a:hover { background: var(--primary-hover); }

        /* TOAST */
        .toast {
            position: fixed; bottom: 30px; left: 50%;
            transform: translateX(-50%) translateY(80px);
            background: var(--text); color: white; padding: 14px 28px;
            border-radius: 50px; font-size: 0.875rem; font-weight: 700;
            box-shadow: 0 8px 30px rgba(0,0,0,0.2);
            transition: transform 0.35s cubic-bezier(.34,1.56,.64,1);
            z-index: 999; white-space: nowrap;
        }
        .toast.show { transform: translateX(-50%) translateY(0); }

        /* HELP BTN */
        .help-btn {
            position: fixed; bottom: 28px; right: 28px;
            width: 48px; height: 48px;
            background: var(--text); color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; text-decoration: none;
            box-shadow: var(--shadow-md); transition: background 0.2s;
        }
        .help-btn:hover { background: var(--primary); }

        @media (max-width: 640px) {
            .navbar { padding: 0 16px; }
            .main { padding: 32px 16px 60px; }
            .cart-item { padding: 16px; }
            .item-subtotal { min-width: 70px; font-size: 0.85rem; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a class="nav-brand" href="index.php">
        <div class="nav-logo">P</div>
        <span>Phoebe's Suite</span>
    </a>
    <div class="nav-links">
        <a href="keranjang.php" class="active">
            <i class="fa-solid fa-cart-shopping"></i> Keranjang
            <?php if ($cart_count > 0): ?>
                <span class="cart-badge"><?= $cart_count ?></span>
            <?php endif; ?>
        </a>
        <a href="riwayat.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat</a>
        <a href="profil.php"><i class="fa-regular fa-circle-user"></i> Profil</a>
        <a href="../logout.php" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
    </div>
</nav>

<main class="main">
    <div class="page-title">
        <i class="fa-solid fa-cart-shopping"></i> Keranjang Belanja
    </div>

    <?php if (empty($items)): ?>
        <div class="cart-box">
            <div class="empty-cart">
                <i class="fa-solid fa-cart-shopping"></i>
                <h3>Keranjang masih kosong</h3>
                <p>Yuk, pilih menu favorit kamu!</p>
                <a href="index.php"><i class="fa-solid fa-arrow-left"></i> Lihat Menu</a>
            </div>
        </div>
    <?php else: ?>
        <div class="cart-box" id="cartBox">
            <?php foreach ($items as $item): ?>
            <div class="cart-item" id="item-<?= $item['id_keranjang'] ?>">
                <div class="item-img">
                    <?php if (!empty($item['gambar']) && file_exists('../uploads/' . $item['gambar'])): ?>
                        <img src="../uploads/<?= htmlspecialchars($item['gambar']) ?>" alt="">
                    <?php else: ?>
                        🍰
                    <?php endif; ?>
                </div>
                <div class="item-info">
                    <div class="item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                    <div class="item-price">Rp<?= number_format($item['harga'], 0, ',', '.') ?></div>
                </div>
                <div class="qty-controls">
                    <button class="qty-btn" onclick="ubahJumlah(<?= $item['id_keranjang'] ?>, -1)">−</button>
                    <span class="qty-num" id="qty-<?= $item['id_keranjang'] ?>"><?= $item['jumlah'] ?></span>
                    <button class="qty-btn" onclick="ubahJumlah(<?= $item['id_keranjang'] ?>, 1)">+</button>
                </div>
                <div class="item-subtotal" id="sub-<?= $item['id_keranjang'] ?>">
                    Rp<?= number_format($item['subtotal'], 0, ',', '.') ?>
                </div>
                <button class="btn-hapus" onclick="hapusItem(<?= $item['id_keranjang'] ?>)" title="Hapus">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="cart-footer">
            <div class="total-row">
                <span class="total-label">Total</span>
                <span class="total-value" id="grandTotal">Rp<?= number_format($total, 0, ',', '.') ?></span>
            </div>
            <a href="checkout.php" class="btn-checkout">Checkout</a>
        </div>
    <?php endif; ?>
</main>

<a href="#" class="help-btn" title="Bantuan"><i class="fa-solid fa-question"></i></a>
<div class="toast" id="toast"></div>

<script>
// harga per item (untuk kalkulasi client-side)
const harga = {
    <?php foreach ($items as $item): ?>
    <?= $item['id_keranjang'] ?>: <?= $item['harga'] ?>,
    <?php endforeach; ?>
};

function ubahJumlah(id, delta) {
    fetch('ajax_keranjang.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=update&id_keranjang=' + id + '&delta=' + delta
    })
    .then(r => r.json())
    .then(data => {
        if (data.hapus) {
            document.getElementById('item-' + id).remove();
            hitungTotal();
        } else if (data.jumlah) {
            document.getElementById('qty-' + id).textContent = data.jumlah;
            document.getElementById('sub-' + id).textContent =
                'Rp' + (harga[id] * data.jumlah).toLocaleString('id-ID');
            hitungTotal();
        }
    });
}

function hapusItem(id) {
    fetch('ajax_keranjang.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=hapus&id_keranjang=' + id
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('item-' + id).remove();
            hitungTotal();
            showToast('Item dihapus dari keranjang');
        }
    });
}

function hitungTotal() {
    let total = 0;
    document.querySelectorAll('.cart-item').forEach(el => {
        const id = el.id.replace('item-', '');
        const qty = parseInt(document.getElementById('qty-' + id)?.textContent || 0);
        total += (harga[id] || 0) * qty;
    });
    document.getElementById('grandTotal').textContent =
        'Rp' + total.toLocaleString('id-ID');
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