<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$nama    = $_SESSION['nama'];
$username = $_SESSION['username'];

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_baru = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $pw_lama   = $_POST['password_lama'] ?? '';
    $pw_baru   = $_POST['password_baru'] ?? '';

    if (empty($nama_baru)) {
        $error = "Nama tidak boleh kosong.";
    } else {
        // Update nama
        mysqli_query($conn, "UPDATE users SET nama_lengkap='$nama_baru' WHERE id_user='$id_user'");
        $_SESSION['nama'] = $nama_baru;
        $nama = $nama_baru;
        $success = "Profil berhasil diperbarui.";

        // Ganti password jika diisi
        if (!empty($pw_baru)) {
            $cek = mysqli_query($conn, "SELECT password FROM users WHERE id_user='$id_user'");
            $u   = mysqli_fetch_assoc($cek);
            if ($u['password'] !== $pw_lama) {
                $error = "Password lama tidak sesuai.";
                $success = '';
            } elseif (strlen($pw_baru) < 6) {
                $error = "Password baru minimal 6 karakter.";
                $success = '';
            } else {
                $pw_esc = mysqli_real_escape_string($conn, $pw_baru);
                mysqli_query($conn, "UPDATE users SET password='$pw_esc' WHERE id_user='$id_user'");
                $success = "Profil & password berhasil diperbarui.";
            }
        }
    }
}

// Statistik customer
$q_pesanan   = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE id_user='$id_user'");
$total_order = mysqli_fetch_assoc($q_pesanan)['total'] ?? 0;

$q_spend     = mysqli_query($conn, "SELECT SUM(total_harga) as total FROM transaksi WHERE id_user='$id_user' AND status='selesai'");
$total_spend = mysqli_fetch_assoc($q_spend)['total'] ?? 0;

$cart_count = 0;
$qc = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM keranjang WHERE id_user='$id_user'");
if ($rc = mysqli_fetch_assoc($qc)) $cart_count = $rc['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c; --primary-light: #fde8ec;
            --gold: #a07040; --gold-light: #f5ecd5;
            --bg: #fdf8f5; --white: #ffffff;
            --text: #2b1a1e; --text-muted: #9c7c82;
            --border: #f0e4e4;
            --shadow-sm: 0 2px 12px rgba(200,88,108,0.07);
            --radius: 18px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Nunito', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        .navbar {
            background: white; border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 100;
            padding: 0 48px; display: flex; align-items: center; justify-content: space-between;
            height: 68px; box-shadow: 0 2px 16px rgba(200,88,108,0.06);
        }
        .nav-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .nav-logo { width: 40px; height: 40px; background: var(--primary); border-radius: 12px;
            display: flex; align-items: center; justify-content: center; color: white; font-weight: 900; font-size: 1.1rem; }
        .nav-brand span { font-size: 1.05rem; font-weight: 800; color: var(--text); }
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a {
            display: flex; align-items: center; gap: 7px; padding: 9px 16px;
            border-radius: 12px; text-decoration: none; color: var(--text-muted);
            font-size: 0.9rem; font-weight: 600; transition: all 0.2s; position: relative;
        }
        .nav-links a:hover, .nav-links a.active { background: var(--primary-light); color: var(--primary); }
        .cart-badge {
            position: absolute; top: 4px; right: 6px; background: var(--primary); color: white;
            font-size: 0.6rem; font-weight: 800; width: 16px; height: 16px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
        }
        .btn-logout {
            display: flex; align-items: center; gap: 8px; padding: 9px 20px;
            background: var(--text); color: white; border-radius: 12px; text-decoration: none;
            font-size: 0.875rem; font-weight: 700; transition: all 0.2s; margin-left: 8px;
        }
        .btn-logout:hover { background: var(--primary); }

        .main { max-width: 640px; margin: 0 auto; padding: 52px 24px 80px; }

        .page-title {
            display: flex; align-items: center; gap: 14px;
            font-size: 1.7rem; font-weight: 900; color: var(--text); margin-bottom: 32px;
        }
        .page-title i { color: var(--primary); }

        /* AVATAR CARD */
        .profile-avatar-card {
            background: white; border-radius: var(--radius); border: 1px solid var(--border);
            box-shadow: var(--shadow-sm); padding: 32px;
            display: flex; align-items: center; gap: 24px; margin-bottom: 20px;
        }
        .avatar-circle {
            width: 80px; height: 80px; border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #e8908d);
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; font-weight: 900; color: white; flex-shrink: 0;
        }
        .avatar-info h2 { font-size: 1.2rem; font-weight: 900; color: var(--text); }
        .avatar-info p { font-size: 0.85rem; color: var(--text-muted); font-weight: 600; margin-top: 4px; }
        .role-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: var(--primary-light); color: var(--primary);
            font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;
            padding: 4px 12px; border-radius: 30px; margin-top: 8px;
        }

        /* STAT CARDS */
        .stat-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        .stat-mini {
            background: white; border-radius: 16px; border: 1px solid var(--border);
            box-shadow: var(--shadow-sm); padding: 20px 22px;
        }
        .stat-mini-label { font-size: 0.78rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 6px; }
        .stat-mini-value { font-size: 1.5rem; font-weight: 900; color: var(--text); }
        .stat-mini-value.gold { color: var(--gold); }

        /* FORM CARD */
        .form-card {
            background: white; border-radius: var(--radius); border: 1px solid var(--border);
            box-shadow: var(--shadow-sm); padding: 28px 32px;
        }
        .form-card h3 {
            font-size: 1rem; font-weight: 800; color: var(--text);
            display: flex; align-items: center; gap: 8px; margin-bottom: 22px;
        }
        .form-card h3 i { color: var(--primary); }

        .form-group { margin-bottom: 16px; }
        .form-label { display: block; margin-bottom: 7px; font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-muted); }
        .input-wrap { position: relative; }
        .input-wrap i.icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #ccc; font-size: 0.85rem; pointer-events: none; }
        .form-control {
            width: 100%; padding: 13px 16px 13px 44px;
            border: 1.5px solid var(--border); border-radius: 12px;
            font-family: 'Nunito', sans-serif; font-size: 0.9rem; font-weight: 600;
            color: var(--text); background: var(--bg); outline: none; transition: all 0.25s;
        }
        .form-control:focus { border-color: var(--primary); background: white; box-shadow: 0 0 0 4px rgba(200,88,108,0.1); }
        .form-control:disabled { opacity: 0.55; cursor: not-allowed; }
        .input-wrap:focus-within i.icon { color: var(--primary); }

        .section-divider {
            display: flex; align-items: center; gap: 10px; margin: 22px 0 16px;
            font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted);
        }
        .section-divider::before, .section-divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }

        .btn-save {
            width: 100%; padding: 14px; border: none; border-radius: 12px;
            background: var(--primary); color: white;
            font-family: 'Nunito', sans-serif; font-size: 0.95rem; font-weight: 800;
            cursor: pointer; transition: all 0.25s; margin-top: 6px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-save:hover { background: #b04560; transform: translateY(-1px); }

        .alert-success { display: flex; align-items: center; gap: 10px; background: #f0fdf4; color: #166534; padding: 14px 16px; border-radius: 12px; font-size: 0.875rem; margin-bottom: 20px; border: 1px solid #bbf7d0; font-weight: 700; }
        .alert-error   { display: flex; align-items: center; gap: 10px; background: #fff1f1; color: #c53030; padding: 14px 16px; border-radius: 12px; font-size: 0.875rem; margin-bottom: 20px; border: 1px solid #fecaca; font-weight: 700; }

        .help-btn {
            position: fixed; bottom: 28px; right: 28px; width: 48px; height: 48px;
            background: var(--text); color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; text-decoration: none; box-shadow: 0 6px 28px rgba(200,88,108,0.12);
        }
        .help-btn:hover { background: var(--primary); }
    </style>
</head>
<body>
<nav class="navbar">
    <a class="nav-brand" href="index.php">
        <div class="nav-logo">P</div>
        <span>Phoebe's Suite</span>
    </a>
    <div class="nav-links">
        <a href="keranjang.php">
            <i class="fa-solid fa-cart-shopping"></i> Keranjang
            <?php if ($cart_count > 0): ?><span class="cart-badge"><?= $cart_count ?></span><?php endif; ?>
        </a>
        <a href="riwayat.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat</a>
        <a href="profil.php" class="active"><i class="fa-regular fa-circle-user"></i> Profil</a>
        <a href="../logout.php" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
    </div>
</nav>

<main class="main">
    <div class="page-title">
        <i class="fa-regular fa-circle-user"></i> Profil Saya
    </div>

    <!-- Avatar Card -->
    <div class="profile-avatar-card">
        <div class="avatar-circle"><?= strtoupper(substr($nama, 0, 1)) ?></div>
        <div class="avatar-info">
            <h2><?= htmlspecialchars($nama) ?></h2>
            <p>@<?= htmlspecialchars($username) ?></p>
            <span class="role-badge"><i class="fa-solid fa-user"></i> Customer</span>
        </div>
    </div>

    <!-- Stats -->
    <div class="stat-row">
        <div class="stat-mini">
            <div class="stat-mini-label"><i class="fa-solid fa-bag-shopping"></i> Total Pesanan</div>
            <div class="stat-mini-value"><?= $total_order ?></div>
        </div>
        <div class="stat-mini">
            <div class="stat-mini-label"><i class="fa-solid fa-coins"></i> Total Belanja</div>
            <div class="stat-mini-value gold">Rp<?= number_format($total_spend, 0, ',', '.') ?></div>
        </div>
    </div>

    <!-- Form -->
    <div class="form-card">
        <h3><i class="fa-solid fa-pen-to-square"></i> Edit Profil</h3>

        <?php if ($success): ?>
            <div class="alert-success"><i class="fa-solid fa-circle-check"></i> <?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-error"><i class="fa-solid fa-circle-xmark"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <div class="input-wrap">
                    <input type="text" name="nama_lengkap" class="form-control"
                           value="<?= htmlspecialchars($nama) ?>" required>
                    <i class="fa-solid fa-id-card icon"></i>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Username</label>
                <div class="input-wrap">
                    <input type="text" class="form-control" value="<?= htmlspecialchars($username) ?>" disabled>
                    <i class="fa-solid fa-at icon"></i>
                </div>
            </div>

            <div class="section-divider">Ganti Password (opsional)</div>

            <div class="form-group">
                <label class="form-label">Password Lama</label>
                <div class="input-wrap">
                    <input type="password" name="password_lama" class="form-control" placeholder="Kosongkan jika tidak ingin ganti">
                    <i class="fa-solid fa-lock icon"></i>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru</label>
                <div class="input-wrap">
                    <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter">
                    <i class="fa-solid fa-lock-open icon"></i>
                </div>
            </div>

            <button type="submit" class="btn-save">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
            </button>
        </form>
    </div>
</main>

<a href="#" class="help-btn" title="Bantuan"><i class="fa-solid fa-question"></i></a>
</body>
</html>