<?php
include 'koneksi.php';

// Jika sudah login, redirect ke katalog customer
if (isset($_SESSION['customer_id'])) {
    header('Location: katalog_customer.php');
    exit;
}

$error = '';
$success = '';
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'login'; // 'login' atau 'register'

// ---- PROSES REGISTER ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $nama  = trim(mysqli_real_escape_string($conn, $_POST['nama']));
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $pass  = $_POST['password'];
    $pass2 = $_POST['password2'];

    if (empty($nama) || empty($email) || empty($pass)) {
        $error = 'Semua field wajib diisi.';
        $mode = 'register';
    } elseif ($pass !== $pass2) {
        $error = 'Konfirmasi password tidak cocok.';
        $mode = 'register';
    } elseif (strlen($pass) < 6) {
        $error = 'Password minimal 6 karakter.';
        $mode = 'register';
    } else {
        // Cek email sudah terdaftar
        $cek = mysqli_query($conn, "SELECT id FROM customer WHERE email='$email'");
        if (mysqli_num_rows($cek) > 0) {
            $error = 'Email sudah terdaftar. Silakan login.';
            $mode = 'register';
        } else {
            $hash = md5($pass);
            mysqli_query($conn, "INSERT INTO customer (nama, email, password) VALUES ('$nama','$email','$hash')");
            $success = 'Akun berhasil dibuat! Silakan login.';
            $mode = 'login';
        }
    }
}

// ---- PROSES LOGIN ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $pass  = md5($_POST['password']);

    $result = mysqli_query($conn, "SELECT * FROM customer WHERE email='$email' AND password='$pass'");
    if (mysqli_num_rows($result) > 0) {
        $customer = mysqli_fetch_assoc($result);
        $_SESSION['customer_id']   = $customer['id'];
        $_SESSION['customer_nama'] = $customer['nama'];
        header('Location: katalog_customer.php');
        exit;
    } else {
        $error = 'Email atau password salah.';
        $mode = 'login';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $mode === 'register' ? 'Daftar' : 'Login' ?> Customer - Phoebe's Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary:#c8586c; --primary-light:#f7d4da; --gold:#c9a84c;
            --bg:#fdf8f5; --text-dark:#1e1118; --text-muted:#8a7070; --border:#f0e8e8;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'DM Sans',sans-serif; background:var(--bg); min-height:100vh; display:flex; flex-direction:column; }

        .navbar { background:rgba(253,248,245,0.95); backdrop-filter:blur(16px); padding:18px 8%; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border); }
        .logo-text { font-family:'Cormorant Garamond',serif; font-size:1.4rem; font-weight:700; color:var(--text-dark); text-decoration:none; }
        .logo-text span { color:var(--primary); }
        .logo-sub { font-size:0.6rem; letter-spacing:2.5px; text-transform:uppercase; color:var(--gold); font-weight:500; display:block; }

        .page-wrap { flex:1; display:flex; align-items:center; justify-content:center; padding:40px 20px; }
        .auth-card {
            background:#fff; border-radius:24px; padding:44px 40px;
            border:1px solid var(--border); width:100%; max-width:440px;
            box-shadow:0 20px 60px rgba(200,88,108,0.08);
        }
        .auth-icon { width:64px; height:64px; border-radius:50%; background:var(--primary-light); display:flex; align-items:center; justify-content:center; margin:0 auto 20px; color:var(--primary); font-size:1.4rem; }
        .auth-title { font-family:'Cormorant Garamond',serif; font-size:1.8rem; font-weight:700; text-align:center; margin-bottom:6px; }
        .auth-sub { text-align:center; color:var(--text-muted); font-size:0.85rem; margin-bottom:28px; }

        .form-group { margin-bottom:18px; }
        label { display:block; font-size:0.82rem; font-weight:600; color:var(--text-dark); margin-bottom:7px; }
        input[type="text"], input[type="email"], input[type="password"] {
            width:100%; padding:12px 16px; border:1.5px solid var(--border); border-radius:12px;
            font-family:'DM Sans',sans-serif; font-size:0.88rem; color:var(--text-dark);
            background:#fdf8f5; transition:all 0.2s; outline:none;
        }
        input:focus { border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px rgba(200,88,108,0.1); }

        .btn-submit {
            width:100%; padding:14px; background:var(--primary); color:#fff; border:none;
            border-radius:12px; font-family:'DM Sans',sans-serif; font-size:0.95rem; font-weight:600;
            cursor:pointer; transition:all 0.25s; margin-top:6px;
        }
        .btn-submit:hover { background:#a03a4e; transform:translateY(-1px); box-shadow:0 8px 24px rgba(200,88,108,0.3); }

        .alert { padding:12px 16px; border-radius:10px; font-size:0.83rem; margin-bottom:18px; }
        .alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
        .alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; }

        .toggle-link { text-align:center; margin-top:20px; font-size:0.83rem; color:var(--text-muted); }
        .toggle-link a { color:var(--primary); font-weight:600; text-decoration:none; }
        .toggle-link a:hover { text-decoration:underline; }

        .back-link { text-align:center; margin-top:14px; }
        .back-link a { font-size:0.8rem; color:var(--text-muted); text-decoration:none; }
        .back-link a:hover { color:var(--primary); }

        .footer { background:var(--text-dark); color:rgba(255,255,255,0.4); text-align:center; padding:24px; font-size:0.8rem; }
        .footer strong { color:var(--primary); }
    </style>
</head>
<body>
<nav class="navbar">
    <a href="index.php" style="text-decoration:none;">
        <div class="logo-text">Phoebe's <span>Kitchen</span></div>
        <span class="logo-sub">Homemade Bakery</span>
    </a>
</nav>

<div class="page-wrap">
    <div class="auth-card">
        <div class="auth-icon">
            <i class="fa-solid <?= $mode === 'register' ? 'fa-user-plus' : 'fa-user' ?>"></i>
        </div>
        <div class="auth-title"><?= $mode === 'register' ? 'Buat Akun' : 'Selamat Datang' ?></div>
        <div class="auth-sub"><?= $mode === 'register' ? 'Daftar untuk mulai memesan' : 'Login untuk melanjutkan belanja' ?></div>

        <?php if ($error): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($mode === 'register'): ?>
        <!-- FORM REGISTER -->
        <form method="POST">
            <input type="hidden" name="action" value="register">
            <div class="form-group">
                <label><i class="fa-solid fa-user" style="color:var(--primary);margin-right:6px;"></i> Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Nama Anda" required>
            </div>
            <div class="form-group">
                <label><i class="fa-solid fa-envelope" style="color:var(--primary);margin-right:6px;"></i> Email</label>
                <input type="email" name="email" placeholder="email@example.com" required>
            </div>
            <div class="form-group">
                <label><i class="fa-solid fa-lock" style="color:var(--primary);margin-right:6px;"></i> Password</label>
                <input type="password" name="password" placeholder="Min. 6 karakter" required>
            </div>
            <div class="form-group">
                <label><i class="fa-solid fa-lock" style="color:var(--primary);margin-right:6px;"></i> Konfirmasi Password</label>
                <input type="password" name="password2" placeholder="Ulangi password" required>
            </div>
            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-user-plus"></i> Daftar Sekarang
            </button>
        </form>
        <div class="toggle-link">Sudah punya akun? <a href="login_customer.php">Login di sini</a></div>

        <?php else: ?>
        <!-- FORM LOGIN -->
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label><i class="fa-solid fa-envelope" style="color:var(--primary);margin-right:6px;"></i> Email</label>
                <input type="email" name="email" placeholder="email@example.com" required>
            </div>
            <div class="form-group">
                <label><i class="fa-solid fa-lock" style="color:var(--primary);margin-right:6px;"></i> Password</label>
                <input type="password" name="password" placeholder="Password Anda" required>
            </div>
            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-right-to-bracket"></i> Login
            </button>
        </form>
        <div class="toggle-link">Belum punya akun? <a href="login_customer.php?mode=register">Daftar di sini</a></div>
        <?php endif; ?>

        <div class="back-link"><a href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Katalog</a></div>
    </div>
</div>

<footer class="footer">
    <p>&copy; 2026 <strong>Phoebe's Kitchen</strong>. All rights reserved.</p>
</footer>
</body>
</html>