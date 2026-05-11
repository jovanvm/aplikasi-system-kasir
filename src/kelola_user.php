<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama_user = $_SESSION['nama'];

$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran = 'pending'");
$res_pending = mysqli_fetch_assoc($q_pending);

$query = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Phoebe's Suite</title>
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
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; }
        .page-header p { color: var(--text-muted); margin-top: 6px; font-size: 0.9rem; }
        .btn-add { display: flex; align-items: center; gap: 8px; padding: 12px 22px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; text-decoration: none; border-radius: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(200,88,108,0.35); white-space: nowrap; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(200,88,108,0.45); }
        .table-card { background: var(--card-bg); border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow); overflow: hidden; }
        .table-card-header { padding: 22px 28px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .table-card-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .table-card-header h3 i { color: var(--primary); font-size: 1rem; }
        .user-count { background: var(--primary-light); color: var(--primary); font-size: 0.75rem; font-weight: 700; padding: 4px 12px; border-radius: 50px; }
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: var(--bg); }
        thead th { padding: 14px 20px; text-align: left; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); border-bottom: 1px solid var(--border); }
        thead th:last-child { text-align: center; }
        tbody tr { border-bottom: 1px solid var(--border); transition: background 0.2s; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: #fffaf9; }
        tbody td { padding: 16px 20px; font-size: 0.875rem; vertical-align: middle; }
        tbody td:last-child { text-align: center; }
        .user-info { display: flex; align-items: center; gap: 12px; }
        .avatar { width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 700; flex-shrink: 0; }
        .avatar-admin { background: var(--primary-light); color: var(--primary); }
        .avatar-kasir { background: #dbeafe; color: #2563eb; }
        .user-name { font-weight: 600; color: var(--text-dark); }
        .username-tag { font-size: 0.78rem; color: var(--text-muted); margin-top: 2px; }
        .role-badge { display: inline-block; padding: 5px 14px; border-radius: 50px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; }
        .badge-admin { background: var(--primary-light); color: var(--primary); }
        .badge-kasir { background: #dbeafe; color: #2563eb; }
        .no-badge { width: 32px; height: 32px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; color: var(--text-muted); }
        .btn-delete { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #fff1f1; color: #e53e3e; border: 1px solid #fecaca; border-radius: 10px; font-size: 0.8rem; font-weight: 600; text-decoration: none; transition: all 0.25s; }
        .btn-delete:hover { background: #e53e3e; color: white; border-color: #e53e3e; }
        .self-label { font-size: 0.78rem; color: #ccc; font-style: italic; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="assets/logo_phoebes.jpg" alt="Logo" class="sidebar-logo">
        <div class="sidebar-brand-text">
            <h2>Phoebe's <span>Suite</span></h2>
            <small>Admin Panel</small>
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
            <h1>Manajemen Pengguna</h1>
            <p>Kelola hak akses staf Admin dan Kasir.</p>
        </div>
        <a href="tambah_user.php" class="btn-add"><i class="fa-solid fa-user-plus"></i> Tambah Staf Baru</a>
    </div>

    <div class="table-card">
        <div class="table-card-header">
            <h3><i class="fa-solid fa-users"></i> Daftar Pengguna</h3>
            <span class="user-count"><?= mysqli_num_rows(mysqli_query($conn, "SELECT id_user FROM users")); ?> Akun Terdaftar</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width:52px;">No</th>
                    <th>Pengguna</th>
                    <th>Hak Akses</th>
                    <th style="text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $query2 = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC");
                while($u = mysqli_fetch_assoc($query2)) :
                    $is_admin = $u['role'] === 'admin';
                    $initial = strtoupper(substr($u['nama_lengkap'], 0, 1));
                ?>
                <tr>
                    <td><span class="no-badge"><?= $no++ ?></span></td>
                    <td>
                        <div class="user-info">
                            <div class="avatar <?= $is_admin ? 'avatar-admin' : 'avatar-kasir' ?>"><?= $initial ?></div>
                            <div>
                                <div class="user-name"><?= htmlspecialchars($u['nama_lengkap']); ?></div>
                                <div class="username-tag">@<?= htmlspecialchars($u['username']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="role-badge <?= $is_admin ? 'badge-admin' : 'badge-kasir' ?>">
                            <i class="fa-solid <?= $is_admin ? 'fa-shield-halved' : 'fa-cash-register' ?>"></i>
                            <?= ucfirst($u['role']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if($u['username'] !== $_SESSION['username']) : ?>
                            <a href="hapus_user.php?id=<?= $u['id_user']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                <i class="fa-solid fa-trash"></i> Hapus
                            </a>
                        <?php else : ?>
                            <span class="self-label"><i class="fa-solid fa-circle-user"></i> Anda</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>