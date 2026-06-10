<?php
session_start();
if (isset($_SESSION['login'])) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? 'dashboard_admin.php' : 'dashboard_user.php'));
    exit;
}

include 'koneksi.php';

$error = '';
if (isset($_POST['register'])) {
    $name     = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $no_hp    = mysqli_real_escape_string($conn, trim($_POST['no_hp']));
    $alamat   = mysqli_real_escape_string($conn, trim($_POST['alamat']));
    $password = $_POST['password'];
    $repeat   = $_POST['repeat_password'];

    if (empty($name) || empty($email) || empty($password) || empty($repeat)) {
        $error = "Nama, email, dan password wajib diisi!";
    } elseif ($password !== $repeat) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        $check = mysqli_query($conn, "SELECT id FROM user WHERE email = '$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $q = "INSERT INTO user (name, email, password, no_hp, alamat, role)
                  VALUES ('$name', '$email', '$hashed', '$no_hp', '$alamat', 'pelanggan')";
            if (mysqli_query($conn, $q)) {
                echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='login.php';</script>";
                exit;
            } else {
                $error = "Gagal mendaftar: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar — Bengkel AutoPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            padding: 40px 16px;
        }

        .card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(15,23,42,0.08);
            width: 100%;
            max-width: 520px;
            padding: 48px 40px;
        }

        .card-header { text-align: center; margin-bottom: 36px; }
        .logo {
            width: 56px; height: 56px;
            background: #dbeafe;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 26px;
            margin: 0 auto 16px;
        }
        .card-title {
            font-size: 26px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.4px;
        }
        .card-subtitle { font-size: 14px; color: #64748b; margin-top: 6px; }

        .row { display: flex; gap: 16px; }
        .row .form-group { flex: 1; }

        .form-group { margin-bottom: 18px; }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #374151;
            margin-bottom: 6px;
        }
        .form-label .req { color: #ef4444; }
        .form-input {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            color: #0f172a;
            background: #f8fafc;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-input:focus {
            border-color: #3b82f6;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
        }
        textarea.form-input { resize: vertical; min-height: 80px; }

        .btn-register {
            width: 100%;
            padding: 13px;
            background: #16a34a;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 6px;
        }
        .btn-register:hover { background: #15803d; }

        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            color: #dc2626;
            margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }

        .section-divider {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #94a3b8;
            margin: 24px 0 16px;
            display: flex; align-items: center; gap: 8px;
        }
        .section-divider::before, .section-divider::after {
            content: ''; flex: 1; height: 1px; background: #e2e8f0;
        }

        .login-link {
            text-align: center;
            font-size: 14px;
            color: #64748b;
            margin-top: 24px;
        }
        .login-link a { color: #1d4ed8; font-weight: 500; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <div class="logo">🔧</div>
            <h1 class="card-title">Buat Akun Baru</h1>
            <p class="card-subtitle">Daftar sebagai pelanggan Bengkel AutoPro</p>
        </div>

        <?php if ($error): ?>
        <div class="error-box">⚠ <?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="section-divider">Informasi Akun</div>

            <div class="form-group">
                <label class="form-label">Nama Lengkap <span class="req">*</span></label>
                <input class="form-input" type="text" name="name" placeholder="Nama lengkap Anda" required>
            </div>

            <div class="form-group">
                <label class="form-label">Alamat Email <span class="req">*</span></label>
                <input class="form-input" type="email" name="email" placeholder="nama@email.com" required>
            </div>

            <div class="row">
                <div class="form-group">
                    <label class="form-label">Password <span class="req">*</span></label>
                    <input class="form-input" type="password" name="password" placeholder="Min. 6 karakter" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Konfirmasi <span class="req">*</span></label>
                    <input class="form-input" type="password" name="repeat_password" placeholder="Ulangi password" required>
                </div>
            </div>

            <div class="section-divider">Data Kontak (Opsional)</div>

            <div class="form-group">
                <label class="form-label">Nomor HP</label>
                <input class="form-input" type="text" name="no_hp" placeholder="08xx-xxxx-xxxx">
            </div>

            <div class="form-group">
                <label class="form-label">Alamat</label>
                <textarea class="form-input" name="alamat" placeholder="Alamat lengkap Anda"></textarea>
            </div>

            <button class="btn-register" type="submit" name="register">Daftar Sekarang ✓</button>
        </form>

        <p class="login-link">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
    </div>
</body>
</html>
