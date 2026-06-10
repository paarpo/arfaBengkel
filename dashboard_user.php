<?php
session_start();
if (!isset($_SESSION['login'])) { header("Location: login.php"); exit; }
include 'koneksi.php';

$uid = $_SESSION['user_id'];

// Data pelanggan
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user WHERE id = $uid"));

// Riwayat transaksi user
$riwayat = mysqli_query($conn, "
    SELECT t.id, t.tanggal, t.total_harga, t.status, t.catatan,
           s.name AS service_name, s.price, u.name AS mekanik_name
    FROM transaksi t
    JOIN service s ON t.id_service = s.id
    LEFT JOIN user u ON t.id_mekanik = u.id
    WHERE t.id_pelanggan = $uid
    ORDER BY t.tanggal DESC
");

$total_servis  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM transaksi WHERE id_pelanggan=$uid"))[0] ?? 0;
$servis_selesai = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM transaksi WHERE id_pelanggan=$uid AND status='selesai'"))[0] ?? 0;
$total_bayar   = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE id_pelanggan=$uid AND status='selesai'"))[0] ?? 0;

// Daftar service tersedia
$services = mysqli_query($conn, "SELECT * FROM service ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Bengkel AutoPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #f0fdf4;
            --card: #fff;
            --text: #0f172a;
            --text-m: #64748b;
            --green: #16a34a;
            --border: #e2e8f0;
        }

        body { font-family: 'Inter', sans-serif; background: var(--bg); min-height: 100vh; }

        /* Top navbar */
        .navbar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 0 32px;
            height: 60px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
        }
        .navbar-brand { display: flex; align-items: center; gap: 10px; }
        .nb-icon { font-size: 20px; }
        .nb-name { font-size: 16px; font-weight: 700; color: var(--text); }
        .nb-name span { color: #16a34a; }

        .navbar-right { display: flex; align-items: center; gap: 16px; }
        .user-chip {
            display: flex; align-items: center; gap: 8px;
            padding: 6px 14px 6px 8px;
            background: #f0fdf4; border: 1px solid #bbf7d0;
            border-radius: 20px;
        }
        .user-av {
            width: 26px; height: 26px;
            background: #16a34a; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700; color: #fff;
        }
        .user-n { font-size: 13px; font-weight: 500; color: var(--text); }
        .btn-logout {
            padding: 7px 14px;
            background: transparent;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 13px; font-family: inherit;
            color: #ef4444; cursor: pointer; text-decoration: none;
            transition: background 0.15s;
        }
        .btn-logout:hover { background: #fef2f2; }

        /* Content */
        .container { max-width: 1000px; margin: 0 auto; padding: 32px 24px; }

        /* Welcome banner */
        .welcome-banner {
            background: linear-gradient(120deg, #16a34a, #15803d);
            border-radius: 16px;
            padding: 28px 32px;
            color: #fff;
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 28px;
        }
        .wb-title { font-size: 22px; font-weight: 700; margin-bottom: 6px; }
        .wb-sub { font-size: 14px; opacity: 0.85; }
        .wb-icon { font-size: 56px; opacity: 0.7; }

        /* Stats */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 28px; }
        .stat-c {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px;
            text-align: center;
        }
        .stat-c .val { font-size: 28px; font-weight: 700; color: var(--text); }
        .stat-c .lbl { font-size: 12px; color: var(--text-m); margin-top: 4px; }

        /* Section */
        .section-title {
            font-size: 16px; font-weight: 600; color: var(--text);
            margin-bottom: 14px;
            display: flex; align-items: center; gap: 8px;
        }

        /* Service cards */
        .services-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin-bottom: 32px; }
        .service-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px;
            cursor: pointer;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .service-card:hover {
            border-color: #86efac;
            box-shadow: 0 2px 12px rgba(22,163,74,0.1);
        }
        .sc-icon { font-size: 26px; margin-bottom: 10px; }
        .sc-name { font-size: 13px; font-weight: 600; color: var(--text); }
        .sc-price { font-size: 13px; color: #16a34a; font-weight: 500; margin-top: 4px; }

        /* Table */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 24px;
        }

        table { width: 100%; border-collapse: collapse; }
        th { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-m); padding: 0 12px 10px; text-align: left; }
        td { padding: 10px 12px; font-size: 13px; border-top: 1px solid #f1f5f9; }

        .badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #16a34a; }
        .badge-warning { background: #fef9c3; color: #ca8a04; }
        .badge-info    { background: #dbeafe; color: #1d4ed8; }
        .badge-danger  { background: #fee2e2; color: #dc2626; }

        .empty-state { text-align: center; padding: 40px; color: var(--text-m); font-size: 14px; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-brand">
            <span class="nb-icon">🔧</span>
            <span class="nb-name">Auto<span>Pro</span></span>
        </div>
        <div class="navbar-right">
            <div class="user-chip">
                <div class="user-av"><?= strtoupper(substr($_SESSION['name'], 0, 2)) ?></div>
                <span class="user-n"><?= htmlspecialchars($_SESSION['name']) ?></span>
            </div>
            <a href="logout.php" class="btn-logout">Keluar</a>
        </div>
    </nav>

    <div class="container">
        <!-- Welcome -->
        <div class="welcome-banner">
            <div>
                <div class="wb-title">Halo, <?= htmlspecialchars($user['name']) ?>! 👋</div>
                <div class="wb-sub">Pantau servis kendaraan Anda di sini</div>
            </div>
            <div class="wb-icon">🚗</div>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-c">
                <div class="val"><?= $total_servis ?></div>
                <div class="lbl">Total Servis</div>
            </div>
            <div class="stat-c">
                <div class="val"><?= $servis_selesai ?></div>
                <div class="lbl">Selesai</div>
            </div>
            <div class="stat-c">
                <div class="val">Rp<?= number_format($total_bayar/1000, 0, ',', '.') ?>k</div>
                <div class="lbl">Total Biaya</div>
            </div>
        </div>

        <!-- Layanan Tersedia -->
        <div class="section-title">🔩 Layanan Tersedia</div>
        <div class="services-grid">
            <?php
            $icons = ['🔧','⚙️','🛞','🔋','🛢️','💡','🧰','🔩'];
            $i = 0;
            while ($s = mysqli_fetch_assoc($services)):
            ?>
            <div class="service-card">
                <div class="sc-icon"><?= $icons[$i++ % count($icons)] ?></div>
                <div class="sc-name"><?= htmlspecialchars($s['name']) ?></div>
                <div class="sc-price">Rp<?= number_format($s['price'], 0, ',', '.') ?></div>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Riwayat Servis -->
        <div class="card">
            <div class="section-title">📋 Riwayat Servis Saya</div>
            <?php if ($riwayat && mysqli_num_rows($riwayat) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis Service</th>
                        <th>Mekanik</th>
                        <th>Biaya</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                        <td><?= htmlspecialchars($r['service_name']) ?></td>
                        <td><?= htmlspecialchars($r['mekanik_name'] ?? '-') ?></td>
                        <td>Rp<?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                        <td>
                            <?php
                            $badge = ['selesai'=>'badge-success','proses'=>'badge-warning','antri'=>'badge-info','batal'=>'badge-danger'];
                            $cls = $badge[$r['status']] ?? 'badge-info';
                            ?>
                            <span class="badge <?= $cls ?>"><?= ucfirst($r['status']) ?></span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">🔧 Belum ada riwayat servis. Hubungi kami untuk booking!</div>
            <?php endif; ?>
        </div>

        <!-- Profile -->
        <div class="card">
            <div class="section-title">👤 Profil Saya</div>
            <table>
                <tr><td style="color:var(--text-m);width:160px">Nama</td><td><?= htmlspecialchars($user['name']) ?></td></tr>
                <tr><td style="color:var(--text-m)">Email</td><td><?= htmlspecialchars($user['email']) ?></td></tr>
                <tr><td style="color:var(--text-m)">No. HP</td><td><?= htmlspecialchars($user['no_hp'] ?? '-') ?></td></tr>
                <tr><td style="color:var(--text-m)">Alamat</td><td><?= htmlspecialchars($user['alamat'] ?? '-') ?></td></tr>
            </table>
        </div>
    </div>
</body>
</html>
