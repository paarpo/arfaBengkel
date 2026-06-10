<?php
session_start();
if (isset($_SESSION['login'])) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? 'dashboard_admin.php' : 'dashboard_user.php'));
    exit;
}

include 'koneksi.php';

$error = '';
if (isset($_POST['login'])) {
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $result = mysqli_query($conn, "SELECT * FROM user WHERE email = '$email'");
    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            $_SESSION['login']   = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            header("Location: " . ($user['role'] == 'admin' ? 'dashboard_admin.php' : 'dashboard_user.php'));
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Email tidak terdaftar!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Bengkel AutoPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            background: #0f172a;
            overflow: hidden;
        }

        /* Left panel */
        .panel-left {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
            background: linear-gradient(135deg, #1e3a5f 0%, #0f172a 60%);
            position: relative;
            overflow: hidden;
        }
        .panel-left::before {
            content: '';
            position: absolute;
            width: 500px; height: 500px;
            border-radius: 50%;
            background: rgba(59,130,246,0.08);
            top: -100px; left: -100px;
        }
        .panel-left::after {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            border-radius: 50%;
            background: rgba(99,102,241,0.07);
            bottom: -80px; right: 80px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 48px;
            position: relative;
            z-index: 1;
        }
        .brand-icon {
            width: 44px; height: 44px;
            background: #3b82f6;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
        }
        .brand-name {
            font-size: 20px;
            font-weight: 700;
            color: #f1f5f9;
            letter-spacing: -0.3px;
        }
        .brand-name span { color: #3b82f6; }
        .hero-title {
            font-size: 40px;
            font-weight: 700;
            color: #f1f5f9;
            line-height: 1.2;
            letter-spacing: -0.5px;
            margin-bottom: 16px;
            position: relative; z-index: 1;
        }
        .hero-title span { color: #3b82f6; }
        .hero-sub {
            font-size: 16px;
            color: #94a3b8;
            line-height: 1.6;
            position: relative; z-index: 1;
        }
        .features {
            margin-top: 48px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            position: relative; z-index: 1;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .feature-dot {
            width: 8px; height: 8px;
            background: #3b82f6;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .feature-text { font-size: 14px; color: #94a3b8; }

        /* Right panel */
        .panel-right {
            width: 480px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background: #ffffff;
        }
        .form-box { width: 100%; max-width: 380px; }
        .form-title {
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
            letter-spacing: -0.4px;
        }
        .form-subtitle { font-size: 14px; color: #64748b; margin-bottom: 36px; }

        .form-group { margin-bottom: 18px; }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #374151;
            margin-bottom: 6px;
        }
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            color: #0f172a;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
            background: #f8fafc;
        }
        .form-input:focus {
            border-color: #3b82f6;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: #1d4ed8;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            margin-top: 8px;
        }
        .btn-login:hover { background: #1e40af; }
        .btn-login:active { transform: scale(0.99); }

        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            color: #dc2626;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 24px 0;
        }
        .divider-line { flex: 1; height: 1px; background: #e2e8f0; }
        .divider-text { font-size: 12px; color: #94a3b8; }

        .register-link {
            text-align: center;
            font-size: 14px;
            color: #64748b;
        }
        .register-link a {
            color: #1d4ed8;
            font-weight: 500;
            text-decoration: none;
        }
        .register-link a:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .panel-left { display: none; }
            .panel-right { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="panel-left">
        <div class="brand">
            <div class="brand-icon">🔧</div>
            <div class="brand-name">Auto<span>Pro</span></div>
        </div>
        <h1 class="hero-title">Kelola Bengkel<br>Lebih <span>Efisien</span></h1>
        <p class="hero-sub">Platform manajemen bengkel lengkap untuk memantau servis, stok, dan transaksi secara real-time.</p>
        <div class="features">
            <div class="feature-item">
                <div class="feature-dot"></div>
                <span class="feature-text">Manajemen stok suku cadang otomatis</span>
            </div>
            <div class="feature-item">
                <div class="feature-dot"></div>
                <span class="feature-text">Riwayat servis kendaraan pelanggan</span>
            </div>
            <div class="feature-item">
                <div class="feature-dot"></div>
                <span class="feature-text">Laporan transaksi & pendapatan harian</span>
            </div>
            <div class="feature-item">
                <div class="feature-dot"></div>
                <span class="feature-text">Manajemen mekanik & jadwal kerja</span>
            </div>
        </div>
    </div>

    <div class="panel-right">
        <div class="form-box">
            <h2 class="form-title">Selamat datang</h2>
            <p class="form-subtitle">Masuk ke akun Anda untuk melanjutkan</p>

            <?php if ($error): ?>
            <div class="error-box">⚠ <?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Alamat Email</label>
                    <input class="form-input" type="email" name="email" placeholder="nama@email.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input class="form-input" type="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button class="btn-login" type="submit" name="login">Masuk →</button>
            </form>

            <div class="divider">
                <div class="divider-line"></div>
                <span class="divider-text">atau</span>
                <div class="divider-line"></div>
            </div>

            <p class="register-link">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
        </div>
    </div>
</body>
</html>
