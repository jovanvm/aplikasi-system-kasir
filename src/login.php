<?php
session_start(); 
include 'koneksi.php';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password']; 

    $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        $_SESSION['id_user']   = $row['id_user'];
        $_SESSION['username']  = $row['username'];
        $_SESSION['role']      = $row['role'];
        $_SESSION['nama']      = $row['nama_lengkap'];

        header("Location: dashboard.php");
        exit(); 
    } else {
        $error = "Username atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Phoebe's Suite</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #c8586c;
            --primary-light: #f7d4da;
            --primary-dark: #a03a4e;
            --gold: #c9a84c;
            --bg: #fdf8f5;
            --text-dark: #1e1118;
            --text-muted: #8a7070;
            --border: #f0e8e8;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            background: var(--bg);
        }

        /* ===== LEFT PANEL ===== */
        .left-panel {
            width: 45%;
            background: #1a0a0e;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 48px;
            position: relative;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute; top: -120px; right: -120px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(200,88,108,0.3) 0%, transparent 65%);
            pointer-events: none;
        }

        .left-panel::after {
            content: '';
            position: absolute; bottom: -80px; left: -60px;
            width: 300px; height: 300px;
            background: radial-gradient(circle, rgba(201,168,76,0.15) 0%, transparent 65%);
            pointer-events: none;
        }

        .brand-area {
            text-align: center;
            position: relative;
            z-index: 1;
        }

        /* ===== LOGO CONTAINER DENGAN ANIMASI ===== */
        .logo-wrapper {
            position: relative;
            width: 110px;
            height: 110px;
            margin: 0 auto 28px;
        }

        /* Cincin cahaya berputar di luar */
        .logo-ring {
            position: absolute;
            inset: -8px;
            border-radius: 50%;
            border: 2px solid transparent;
            border-top-color: rgba(200, 88, 108, 0.7);
            border-right-color: rgba(201, 168, 76, 0.4);
            animation: spin-ring 3s linear infinite;
        }

        .logo-ring-2 {
            position: absolute;
            inset: -16px;
            border-radius: 50%;
            border: 1.5px solid transparent;
            border-bottom-color: rgba(200, 88, 108, 0.3);
            border-left-color: rgba(201, 168, 76, 0.2);
            animation: spin-ring 5s linear infinite reverse;
        }

        /* Aura glow berdenyut */
        .logo-glow {
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(200,88,108,0.35) 0%, transparent 70%);
            animation: pulse-glow 2.5s ease-in-out infinite;
        }

        /* Gambar logo utama */
        .brand-logo-img {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(200,88,108,0.5);
            background: #1e1118;
            position: relative;
            z-index: 2;
            animation: float-logo 4s ease-in-out infinite;
            box-shadow:
                0 0 0 6px rgba(200,88,108,0.12),
                0 16px 40px rgba(200,88,108,0.4),
                0 4px 12px rgba(0,0,0,0.5);
            display: block;
        }

        /* ===== KEYFRAMES ===== */
        @keyframes float-logo {
            0%, 100% { transform: translateY(0px) scale(1); }
            50%       { transform: translateY(-10px) scale(1.04); }
        }

        @keyframes pulse-glow {
            0%, 100% { opacity: 0.6; transform: scale(1); }
            50%       { opacity: 1;   transform: scale(1.15); }
        }

        @keyframes spin-ring {
            from { transform: rotate(0deg); }
            to   { transform: rotate(360deg); }
        }

        /* ===== BRAND TEXT ===== */
        .brand-area h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem; font-weight: 700; color: #fff;
            line-height: 1.15; margin-bottom: 10px;
        }

        .brand-area h1 span { color: var(--primary); }

        .brand-area p {
            color: rgba(255,255,255,0.45);
            font-size: 0.875rem; line-height: 1.7;
            max-width: 280px; margin: 0 auto;
        }

        .decorative-divider {
            display: flex; align-items: center; gap: 12px;
            margin: 36px 0;
        }

        .decorative-divider span {
            height: 1px; flex: 1;
            background: rgba(255,255,255,0.1);
        }

        .decorative-divider i { color: var(--gold); font-size: 0.65rem; }

        .feature-list {
            list-style: none; text-align: left; width: 100%; max-width: 280px;
        }

        .feature-list li {
            display: flex; align-items: center; gap: 12px;
            color: rgba(255,255,255,0.5); font-size: 0.82rem;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        .feature-list li:last-child { border-bottom: none; }

        .feature-list li i {
            width: 28px; height: 28px;
            background: rgba(200,88,108,0.2);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: var(--primary); font-size: 0.75rem; flex-shrink: 0;
        }

        /* ===== RIGHT PANEL ===== */
        .right-panel {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 60px 48px;
        }

        .login-box {
            width: 100%;
            max-width: 400px;
        }

        .login-box-header {
            margin-bottom: 36px;
        }

        .login-box-header .eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .login-box-header h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem; font-weight: 700; color: var(--text-dark);
            margin-bottom: 8px;
        }

        .login-box-header p {
            color: var(--text-muted); font-size: 0.875rem;
        }

        /* ===== ALERT ===== */
        .alert-error {
            display: flex; align-items: center; gap: 10px;
            background: #fff1f1;
            color: #c53030;
            padding: 14px 16px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 24px;
            border: 1px solid #fecaca;
            font-weight: 500;
        }

        /* ===== FORM ===== */
        .form-group { margin-bottom: 20px; }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
        }

        .input-wrap { position: relative; }

        .input-wrap i {
            position: absolute; left: 16px; top: 50%;
            transform: translateY(-50%);
            color: #ccc; font-size: 0.85rem;
            pointer-events: none;
            transition: color 0.25s;
        }

        .form-control {
            width: 100%;
            padding: 13px 16px 13px 44px;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            color: var(--text-dark);
            background: var(--bg);
            transition: all 0.25s ease;
            outline: none;
        }

        .form-control:focus {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(200, 88, 108, 0.1);
        }

        .input-wrap:focus-within i { color: var(--primary); }
        .form-control::placeholder { color: #d5c8c8; }

        .toggle-pw {
            position: absolute; right: 14px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none;
            color: #ccc; cursor: pointer; font-size: 0.85rem;
            padding: 4px;
            transition: color 0.25s;
        }
        .toggle-pw:hover { color: var(--primary); }

        /* ===== SUBMIT BUTTON ===== */
        .btn-submit {
            width: 100%;
            padding: 14px 24px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white; border: none;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem; font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            box-shadow: 0 4px 15px rgba(200,88,108,0.35);
            margin-top: 28px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(200,88,108,0.45);
        }

        .btn-submit:active { transform: translateY(0); }

        .back-link {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            margin-top: 24px;
            color: var(--text-muted); text-decoration: none; font-size: 0.82rem;
            transition: color 0.25s;
        }

        .back-link:hover { color: var(--primary); }

        @media (max-width: 768px) {
            .left-panel { display: none; }
            .right-panel { padding: 40px 24px; }
        }
    </style>
</head>
<body>

<!-- LEFT PANEL: Branding -->
<div class="left-panel">
    <div class="brand-area">

        <!-- Logo dengan animasi -->
        <div class="logo-wrapper">
            <div class="logo-ring-2"></div>
            <div class="logo-ring"></div>
            <div class="logo-glow"></div>
            <img src="assets/logo_phoebes.jpg" alt="Phoebe's Logo" class="brand-logo-img">
        </div>

        <h1>Phoebe's <span>Suite</span></h1>
        <p>Sistem manajemen terintegrasi untuk dapur dan kasir Phoebe's Kitchen</p>

        <div class="decorative-divider">
            <span></span>
            <i class="fa-solid fa-diamond"></i>
            <span></span>
        </div>

        <ul class="feature-list">
            <li>
                <i class="fa-solid fa-utensils"></i>
                Kelola menu &amp; stok produk
            </li>
            <li>
                <i class="fa-solid fa-cash-register"></i>
                Proses transaksi kasir
            </li>
            <li>
                <i class="fa-solid fa-chart-line"></i>
                Laporan keuangan real-time
            </li>
            <li>
                <i class="fa-solid fa-users"></i>
                Manajemen akses staf
            </li>
        </ul>
    </div>
</div>

<!-- RIGHT PANEL: Form Login -->
<div class="right-panel">
    <div class="login-box">
        <div class="login-box-header">
            <p class="eyebrow"><i class="fa-solid fa-lock"></i> Staff Access</p>
            <h2>Selamat Datang</h2>
            <p>Masuk ke sistem dengan akun staf Anda</p>
        </div>

        <?php if(isset($error)) : ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-xmark"></i>
                <?= $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Username</label>
                <div class="input-wrap">
                    <input type="text" name="username" class="form-control"
                           placeholder="Masukkan username Anda" required autocomplete="off">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-wrap">
                    <input type="password" name="password" id="pw-input" class="form-control"
                           placeholder="Masukkan password Anda" required>
                    <i class="fa-solid fa-lock" style="pointer-events:none;"></i>
                    <button type="button" class="toggle-pw" onclick="togglePw()">
                        <i class="fa-solid fa-eye" id="eye-icon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-submit">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk ke Dashboard
            </button>
        </form>

        <a href="index.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Katalog Menu
        </a>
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