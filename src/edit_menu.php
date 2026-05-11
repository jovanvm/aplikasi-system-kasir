<?php
session_start();
include 'koneksi.php';

// Proteksi Halaman
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

// 1. Ambil data lama berdasarkan ID
if (!isset($_GET['id'])) {
    header("Location: tampil_menu.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query_ambil = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = '$id'");
$data = mysqli_fetch_assoc($query_ambil);

if (!$data) {
    echo "<script>alert('Data menu tidak ditemukan!'); window.location='tampil_menu.php';</script>";
    exit;
}

// LOGIK DETECTION: Cek apakah kategori saat ini termasuk standar atau custom
$kategori_standar = ['Cake', 'Pastry', 'Cookies'];
$is_custom = !in_array($data['kategori'], $kategori_standar);

// 2. Logika Update
if (isset($_POST['update'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    
    // LOGIC KATEGORI: Ambil dari input teks jika 'Lainnya' dipilih
    if ($_POST['kategori'] == 'Lainnya' && !empty($_POST['kategori_baru'])) {
        $kategori = mysqli_real_escape_string($conn, $_POST['kategori_baru']);
    } else {
        $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    }

    $harga    = $_POST['harga'];
    $stok     = $_POST['stok'];
    $desc     = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    if (!is_numeric($harga) || !is_numeric($stok)) {
        echo "<script>alert('Harga dan Stok harus angka!');</script>";
    } else {
        $query_update = "UPDATE menu SET 
                        nama_menu = '$nama', 
                        kategori = '$kategori', 
                        harga = '$harga', 
                        stok = '$stok', 
                        deskripsi = '$desc' 
                        WHERE id_menu = '$id'";

        if (mysqli_query($conn, $query_update)) {
            echo "<script>alert('Menu berhasil diperbarui!'); window.location='tampil_menu.php';</script>";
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
    <title>Edit Menu - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c;
            --primary-light: #f7d4da;
            --primary-dark: #a03a4e;
            --gold: #c9a84c;
            --sidebar-bg: #1a0a0e;
            --sidebar-text: #d4b8be;
            --bg: #fdf8f5;
            --card-bg: #ffffff;
            --text-dark: #1e1118;
            --text-muted: #8a7070;
            --border: #f0e8e8;
            --shadow: 0 4px 30px rgba(200, 88, 108, 0.08);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); display: flex; min-height: 100vh; color: var(--text-dark); }

        /* SIDEBAR */
        .sidebar { width: 260px; min-height: 100vh; background: var(--sidebar-bg); position: fixed; top: 0; left: 0; display: flex; flex-direction: column; z-index: 100; overflow: hidden; }
        .sidebar-brand { padding: 32px 28px 24px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .sidebar-brand h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.5rem; color: #fff; font-weight: 700; }
        .sidebar-brand h2 span { color: var(--primary); }
        .sidebar nav { padding: 20px 16px; flex: 1; display: flex; flex-direction: column; }
        .sidebar nav a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: var(--sidebar-text); text-decoration: none; border-radius: 12px; font-size: 0.875rem; margin-bottom: 4px; transition: all 0.25s ease; }
        .sidebar nav a.active { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; font-weight: 600; box-shadow: 0 4px 15px rgba(200,88,108,0.4); }
        .sidebar-logout { padding: 16px; border-top: 1px solid rgba(255,255,255,0.06); }
        .sidebar-logout a { display: flex; align-items: center; gap: 10px; padding: 12px 14px; color: #e87b8a; text-decoration: none; border-radius: 12px; font-size: 0.875rem; }

        /* MAIN CONTENT */
        .main-content { margin-left: 260px; flex: 1; padding: 40px 44px; min-height: 100vh; }
        .page-header { margin-bottom: 36px; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 12px; }
        .breadcrumb a { color: var(--primary); text-decoration: none; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.2rem; font-weight: 700; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }

        /* FORM CARD */
        .form-card { background: var(--card-bg); border-radius: 24px; border: 1px solid var(--border); box-shadow: var(--shadow); overflow: hidden; max-width: 720px; }
        .form-card-header { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); padding: 24px 32px; color: white; }
        .form-card-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-weight: 600; }
        .form-body { padding: 32px; }

        .form-group { margin-bottom: 22px; }
        .form-label { display: block; margin-bottom: 8px; font-size: 0.82rem; font-weight: 600; text-transform: uppercase; color: var(--text-muted); }
        .form-control { width: 100%; padding: 13px 16px; border: 1.5px solid var(--border); border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; background: var(--bg); outline: none; }
        .form-control:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(200, 88, 108, 0.1); }

        /* CATEGORY CHIPS */
        .category-chips { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
        .chip-label input[type="radio"] { display: none; }
        .chip-label span { display: inline-block; padding: 9px 20px; border-radius: 50px; border: 1.5px solid var(--border); font-size: 0.85rem; color: var(--text-muted); background: var(--bg); cursor: pointer; transition: 0.2s; font-weight: 500; }
        .chip-label input:checked + span { background: var(--primary-light); border-color: var(--primary); color: var(--primary); font-weight: 600; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn-group { display: flex; gap: 12px; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border); }
        .btn-save { flex: 2; padding: 14px 24px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 15px rgba(200,88,108,0.35); }
        .btn-cancel { flex: 1; padding: 14px 20px; background: var(--bg); color: var(--text-muted); border: 1.5px solid var(--border); border-radius: 12px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; }

        /* Logic Hidden Input */
        #input-kategori-baru { display: <?= $is_custom ? 'block' : 'none'; ?>; margin-top: 15px; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <h2>Phoebe's <span>Suite</span></h2>
        <br>
        <small>Admin Panel</small>
    </div>
    <nav>
        <a href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
        <a href="tampil_menu.php" class="active"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
        <a href="laporan.php"><i class="fa-solid fa-file-invoice"></i> Laporan</a>
        <a href="kelola_user.php"><i class="fa-solid fa-users"></i> Pengguna</a>
        <a href="transaksi.php"><i class="fa-solid fa-cash-register"></i> Transaksi</a>
    </nav>
    <div class="sidebar-logout">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <div class="breadcrumb">
            <a href="dashboard.php">Dashboard</a>
            <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
            <a href="tampil_menu.php">Kelola Menu</a>
            <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
            <span>Edit Menu</span>
        </div>
        <h1>Edit Data Menu</h1>
        <p>Perbarui informasi produk: <strong><?= htmlspecialchars($data['nama_menu']); ?></strong></p>
    </div>

    <div class="form-card">
        <div class="form-card-header">
            <h3><i class="fa-solid fa-pen-to-square"></i> Form Edit Menu</h3>
            <p>Semua perubahan akan langsung tersimpan ke database</p>
        </div>
        <div class="form-body">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nama Menu</label>
                    <input type="text" name="nama_menu" class="form-control"
                           value="<?= htmlspecialchars($data['nama_menu']); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <div class="category-chips">
                        <?php foreach(['Cake','Pastry','Cookies'] as $kat): ?>
                        <label class="chip-label">
                            <input type="radio" name="kategori" value="<?= $kat ?>"
                                   <?= ($data['kategori'] == $kat) ? 'checked' : ''; ?> 
                                   onclick="toggleKategoriBaru(false)">
                            <span><?= $kat ?></span>
                        </label>
                        <?php endforeach; ?>

                        <label class="chip-label">
                            <input type="radio" name="kategori" value="Lainnya" 
                                   <?= $is_custom ? 'checked' : ''; ?>
                                   onclick="toggleKategoriBaru(true)">
                            <span><i class="fa-solid fa-plus"></i> Lainnya</span>
                        </label>
                    </div>

                    <div id="input-kategori-baru">
                        <input type="text" name="kategori_baru" class="form-control" 
                               placeholder="Masukkan kategori baru..."
                               value="<?= $is_custom ? htmlspecialchars($data['kategori']) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number" name="harga" class="form-control"
                               value="<?= $data['harga']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Tersedia</label>
                        <input type="number" name="stok" class="form-control"
                               value="<?= $data['stok']; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"><?= htmlspecialchars($data['deskripsi']); ?></textarea>
                </div>

                <div class="btn-group">
                    <button type="submit" name="update" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                    <a href="tampil_menu.php" class="btn-cancel">
                        <i class="fa-solid fa-xmark"></i> Batal
                    </a>
                </div>
            </form>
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