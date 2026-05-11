<?php
session_start();

include 'koneksi.php';

// Ambil data keranjang dari session - pastikan session bernama 'cart'
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Phoebe's Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c;
            --primary-light: #f7d4da;
            --bg: #fdf8f5;
            --text-dark: #1e1118;
            --text-muted: #8a7070;
            --border: #f0e8e8;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'DM Sans', sans-serif; background:var(--bg); color:var(--text-dark); padding: 40px 20px; }

        .container { max-width: 900px; margin: auto; }
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-family:'Cormorant Garamond', serif; font-size: 2.5rem; color: var(--text-dark); }
        .header p { color: var(--text-muted); margin-top: 5px; }

        .card { background: white; border-radius: 20px; padding: 30px; border: 1px solid var(--border); box-shadow: 0 10px 30px rgba(0,0,0,0.03); }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { text-align: left; padding: 15px; border-bottom: 2px solid var(--bg); color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; }
        td { padding: 15px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        
        .item-name { font-weight: 600; color: var(--text-dark); }
        .item-category { font-size: 0.75rem; color: var(--primary); text-transform: uppercase; display: block; }
        
        .btn-remove { color: #ff4d4d; text-decoration: none; font-size: 1.1rem; transition: 0.3s; }
        .btn-remove:hover { color: #cc0000; }

        .total-section { text-align: right; margin-bottom: 40px; padding: 20px; background: var(--bg); border-radius: 15px; }
        .total-section h2 { font-family:'Cormorant Garamond', serif; font-size: 2rem; color: var(--primary); }

        .checkout-form { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group label { font-size: 0.85rem; font-weight: 600; color: var(--text-muted); }
        .form-group input { padding: 12px 15px; border: 1px solid var(--border); border-radius: 10px; font-family: inherit; outline: none; transition: 0.3s; }
        .form-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-light); }

        .btn-checkout { 
            grid-column: span 2; background: var(--text-dark); color: white; border: none; padding: 15px; 
            border-radius: 50px; font-weight: 700; cursor: pointer; transition: 0.3s; margin-top: 10px;
            font-size: 1rem; text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-checkout:hover { background: var(--primary); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(200,88,108,0.3); }

        .empty-cart { text-align: center; padding: 50px; }
        .empty-cart i { font-size: 4rem; color: var(--border); margin-bottom: 20px; }
        .btn-back { display: inline-block; margin-top: 20px; color: var(--primary); text-decoration: none; font-weight: 600; }
        
        @media (max-width: 600px) {
            .checkout-form { grid-template-columns: 1fr; }
            .btn-checkout { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Pesanan Takeaway</h1>
        <p>Tinjau kembali pilihan menu lezat Anda</p>
    </div>

    <div class="card">
        <?php if (!empty($cart)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Harga</th>
                        <th style="text-align:center;">Jumlah</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_bayar = 0;
                    // Loop menggunakan data dari session cart
                    foreach ($cart as $id => $qty): 
                        // Melakukan query ulang untuk mendapatkan detail item terbaru
                        $res = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = '$id'");
                        $m = mysqli_fetch_assoc($res);

                        // Cek jika data menu ditemukan di database
                        if ($m) :
                            $subtotal = $m['harga'] * $qty;
                            $total_bayar += $subtotal;
                    ?>
                    <tr>
                        <td>
                            <span class="item-category"><?= htmlspecialchars($m['kategori']) ?></span>
                            <span class="item-name"><?= htmlspecialchars($m['nama_menu']) ?></span>
                        </td>
                        <td>Rp <?= number_format($m['harga'], 0, ',', '.') ?></td>
                        <td style="text-align:center;"><?= $qty ?></td>
                        <td><strong>Rp <?= number_format($subtotal, 0, ',', '.') ?></strong></td>
                        <td style="text-align:right;">
                            <a href="keranjang_aksi.php?remove=<?= $id ?>" class="btn-remove" title="Hapus" onclick="return confirm('Hapus menu ini?')">
                                <i class="fa-solid fa-circle-xmark"></i>
                            </a>
                        </td>
                    </tr>
                    <?php 
                        endif; // Tutup if($m)
                    endforeach; 
                    ?>
                </tbody>
            </table>

            <div class="total-section">
                <p style="font-size: 0.9rem; color: var(--text-muted);">Total Keseluruhan</p>
                <h2>Rp <?= number_format($total_bayar, 0, ',', '.') ?></h2>
            </div>

            <form action="proses_checkout.php" method="POST" enctype="multipart/form-data" class="checkout-form">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama_pelanggan" placeholder="Nama untuk pengambilan" required>
                </div>
                
                <div class="form-group">
                    <label for="hp">Nomor WhatsApp</label>
                    <input type="number" id="hp" name="no_hp" placeholder="Contoh: 0812345678" required>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label>Metode Pembayaran</label>
                    <div style="display: flex; gap: 15px; margin-top: 10px;">
                        <label style="flex: 1; border: 1px solid var(--border); padding: 15px; border-radius: 12px; cursor: pointer; display: flex; align-items: center; gap: 10px;">
                            <input type="radio" name="metode_pembayaran" value="Tunai" onclick="toggleUpload(false)" checked>
                            <span><i class="fa-solid fa-money-bill-wave" style="color: #2ecc71;"></i> Bayar di Kasir</span>
                        </label>
                        <label style="flex: 1; border: 1px solid var(--border); padding: 15px; border-radius: 12px; cursor: pointer; display: flex; align-items: center; gap: 10px;">
                            <input type="radio" name="metode_pembayaran" value="Transfer" onclick="toggleUpload(true)">
                            <span><i class="fa-solid fa-credit-card" style="color: var(--primary);"></i> Transfer / E-Wallet</span>
                        </label>
                    </div>
                </div>

                <div id="upload-section" class="form-group" style="grid-column: span 2; display: none; background: #fff5f6; padding: 20px; border-radius: 12px; border: 1px dashed var(--primary);">
                    <label style="color: var(--primary); font-weight: 700;">Unggah Bukti Transfer</label>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 10px;">Silahkan transfer ke <strong>BCA 12345678 a/n Phoebe</strong>, lalu upload buktinya di sini:</p>
                    <input type="file" name="bukti_transfer" id="input_bukti" accept="image/*">
                </div>

                <button type="submit" class="btn-checkout">Konfirmasi Pesanan</button>
            </form>

            <script>
            function toggleUpload(show) {
                const section = document.getElementById('upload-section');
                const input = document.getElementById('input_bukti');
                section.style.display = show ? 'block' : 'none';
                input.required = show; 
            }
            </script>

        <?php else: ?>
            <div class="empty-cart">
                <i class="fa-solid fa-basket-shopping"></i>
                <h3>Keranjang Anda Kosong</h3>
                <p>Sepertinya Anda belum memilih menu apapun.</p>
                <a href="index.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Katalog</a>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>