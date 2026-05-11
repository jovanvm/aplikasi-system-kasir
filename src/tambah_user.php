<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama = $_SESSION['nama'];

$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_pending = mysqli_fetch_assoc($q_pending);

if (isset($_POST['simpan_user'])) {
    $nama_input = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = $_POST['password'];
    $role_input = $_POST['role'];

    $query = "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('$user', '$pass', '$nama_input', '$role_input')";
    
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('User berhasil ditambahkan!'); window.location='kelola_user.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah User - Phoebe's Suite</title>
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

        /* --- Brand dengan logo (sama seperti dashboard) --- */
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

        /* ===== PAGE HEADER ===== */
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 36px; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; color: var(--text-dark); line-height: 1.1; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }
        .time-badge { background: var(--card-bg); border: 1px solid var(--border); border-radius: 50px; padding: 9px 18px; font-size: 0.8rem; color: var(--text-muted); box-shadow: var(--shadow); display: flex; align-items: center; gap: 8px; white-space: nowrap; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 10px; }
        .breadcrumb a { color: var(--primary); text-decoration: none; }
        .breadcrumb a:hover { text-decoration: underline; }

        /* ===== LAYOUT ===== */
        .form-layout { display: flex; gap: 24px; align-items: flex-start; }

        /* ===== FORM CARD ===== */
        .form-card { background: var(--card-bg); border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow); overflow: hidden; flex: 2; max-width: 680px; }
        .form-card-header { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); padding: 24px 32px; color: white; display: flex; align-items: center; gap: 14px; }
        .header-icon { width: 46px; height: 46px; background: rgba(255,255,255,0.2); border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .form-card-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-weight: 700; }
        .form-card-header p { font-size: 0.82rem; opacity: 0.8; margin-top: 2px; }
        .form-body { padding: 32px; }

        /* ===== FORM ELEMENTS ===== */
        .form-group { margin-bottom: 22px; }
        .form-label { display: block; margin-bottom: 8px; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-muted); }
        .input-wrap { position: relative; }
        .input-wrap > i:first-child { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #d5c8c8; font-size: 0.85rem; pointer-events: none; transition: color 0.25s; }
        .form-control { width: 100%; padding: 13px 16px 13px 44px; border: 1.5px solid var(--border); border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; color: var(--text-dark); background: var(--bg); transition: all 0.25s ease; outline: none; }
        .form-control:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(200, 88, 108, 0.1); }
        .input-wrap:focus-within > i:first-child { color: var(--primary); }
        .form-control::placeholder { color: #d5c8c8; }

        .toggle-pw { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #ccc; cursor: pointer; font-size: 0.85rem; transition: color 0.25s; padding: 4px; }
        .toggle-pw:hover { color: var(--primary); }

        .role-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .role-card input[type="radio"] { display: none; }
        .role-card label { display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 18px 14px; border: 1.5px solid var(--border); border-radius: 14px; cursor: pointer; background: var(--bg); text-align: center; transition: all 0.25s; font-size: 0.85rem; }
        .role-card label i { font-size: 1.3rem; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; transition: all 0.25s; }
        .role-kasir label i { background: #dbeafe; color: #2563eb; }
        .role-admin label i  { background: var(--primary-light); color: var(--primary); }
        .role-card label strong { display: block; font-weight: 600; color: var(--text-dark); }
        .role-card label small  { color: var(--text-muted); font-size: 0.75rem; }
        .role-card input:checked + label { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(200,88,108,0.1); }

        /* ===== BUTTONS ===== */
        .btn-group { display: flex; gap: 12px; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border); }
        .btn-save { flex: 2; padding: 14px 24px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 15px rgba(200,88,108,0.35); }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(200,88,108,0.45); }
        .btn-cancel { flex: 1; padding: 14px 20px; background: var(--bg); color: var(--text-muted); border: 1.5px solid var(--border); border-radius: 12px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; font-weight: 500; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.25s; }
        .btn-cancel:hover { background: #f0e8e8; color: var(--primary); border-color: var(--primary-light); }

        /* ===== SIDE PANEL ===== */
        .side-panel { flex: 1; min-width: 220px; display: flex; flex-direction: column; gap: 16px; }

        .mini-stat { background: var(--card-bg); border: 1px solid var(--border); border-radius: 18px; padding: 18px 20px; box-shadow: var(--shadow); display: flex; align-items: center; gap: 14px; }
        .mini-stat-icon { width: 40px; height: 40px; border-radius: 10px; background: #dbeafe; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
        .mini-stat-text small { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-muted); font-weight: 700; display: block; }
        .mini-stat-text strong { font-family: 'Cormorant Garamond', serif; font-size: 1.5rem; font-weight: 700; color: var(--text-dark); line-height: 1; }

        .access-box { background: var(--card-bg); border: 1px solid var(--border); border-radius: 18px; padding: 20px 22px; box-shadow: var(--shadow); }
        .access-box h4 { font-size: 0.82rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-muted); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
        .access-row { display: flex; flex-direction: column; gap: 10px; }
        .access-item { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border-radius: 10px; }
        .access-item.kasir { background: #eff6ff; }
        .access-item.admin { background: var(--primary-light); }
        .access-item i { font-size: 0.85rem; margin-top: 2px; flex-shrink: 0; }
        .access-item.kasir i { color: #2563eb; }
        .access-item.admin i { color: var(--primary); }
        .access-item div strong { display: block; font-size: 0.82rem; font-weight: 700; }
        .access-item.kasir div strong { color: #1d4ed8; }
        .access-item.admin div strong { color: var(--primary-dark); }
        .access-item div small { font-size: 0.75rem; color: var(--text-muted); line-height: 1.4; margin-top: 2px; display: block; }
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
        <a href="tampil_menu.php"><i class="fa-solid fa-utensils"></i> Kelola Menu</a>
        <a href="laporan.php"><i class="fa-solid fa-file-invoice"></i> Laporan</a>
        <a href="kelola_user.php" class="active"><i class="fa-solid fa-users"></i> Pengguna</a>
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
                <a href="dashboard.php">Dashboard</a>
                <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
                <a href="kelola_user.php">Pengguna</a>
                <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
                <span>Tambah Staf</span>
            </div>
            <h1>Tambah Staf Baru</h1>
            <p>Daftarkan akun pengguna baru ke dalam sistem</p>
        </div>
        <div class="time-badge">
            <i class="fa-regular fa-clock"></i> <?= date('H:i') ?> WIB — <?= date('d M Y') ?>
        </div>
    </div>

    <div class="form-layout">

        <div class="form-card">
            <div class="form-card-header">
                <div class="header-icon"><i class="fa-solid fa-user-plus"></i></div>
                <div>
                    <h3>Form Pendaftaran Staf</h3>
                    <p>Isi data lengkap dan tentukan hak akses pengguna</p>
                </div>
            </div>

            <div class="form-body">
                <form method="POST">

                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-id-card"></i>
                            <input type="text" name="nama_lengkap" class="form-control"
                                   placeholder="Contoh: Siti Rahayu" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-at"></i>
                            <input type="text" name="username" class="form-control"
                                   placeholder="Digunakan untuk login" required autocomplete="off">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" id="pw-input" class="form-control"
                                   placeholder="Minimal 6 karakter" required>
                            <button type="button" class="toggle-pw" onclick="togglePw()">
                                <i class="fa-solid fa-eye" id="eye-icon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Role / Hak Akses</label>
                        <div class="role-grid">
                            <div class="role-card role-kasir">
                                <input type="radio" name="role" id="role-kasir" value="kasir" checked>
                                <label for="role-kasir">
                                    <i class="fa-solid fa-cash-register"></i>
                                    <strong>Kasir</strong>
                                    <small>Hanya akses transaksi</small>
                                </label>
                            </div>
                            <div class="role-card role-admin">
                                <input type="radio" name="role" id="role-admin" value="admin">
                                <label for="role-admin">
                                    <i class="fa-solid fa-shield-halved"></i>
                                    <strong>Admin</strong>
                                    <small>Akses penuh ke semua fitur</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="btn-group">
                        <button type="submit" name="simpan_user" class="btn-save">
                            <i class="fa-solid fa-user-check"></i> Daftarkan Pengguna
                        </button>
                        <a href="kelola_user.php" class="btn-cancel">
                            <i class="fa-solid fa-xmark"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="side-panel">
            <div class="mini-stat">
                <div class="mini-stat-icon"><i class="fa-solid fa-users"></i></div>
                <div class="mini-stat-text">
                    <small>Total Pengguna</small>
                    <?php
                    $q_users = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
                    $r_users = mysqli_fetch_assoc($q_users);
                    ?>
                    <strong><?= $r_users['total'] ?></strong>
                </div>
            </div>

            <div class="access-box">
                <h4><i class="fa-solid fa-shield-halved"></i> Hak Akses</h4>
                <div class="access-row">
                    <div class="access-item kasir">
                        <i class="fa-solid fa-cash-register"></i>
                        <div>
                            <strong>Kasir</strong>
                            <small>Akses transaksi & pesanan masuk saja</small>
                        </div>
                    </div>
                    <div class="access-item admin">
                        <i class="fa-solid fa-shield-halved"></i>
                        <div>
                            <strong>Admin</strong>
                            <small>Kelola menu, laporan, pengguna & semua fitur</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
function togglePw() {
    const input = document.getElementById('pw-input');
    const icon  = document.getElementById('eye-icon');
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
}
</script>

</body>
</html>