<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php"); exit;
}
include 'koneksi.php';

// Stats
$total_user     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM user WHERE role='pelanggan'"))[0] ?? 0;
$total_mekanik  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM user WHERE role='mekanik'"))[0] ?? 0;
$total_service  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM service"))[0] ?? 0;
$total_barang   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM barang"))[0] ?? 0;
$total_transaksi= mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM transaksi"))[0] ?? 0;
$pendapatan     = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status='selesai'"))[0] ?? 0;

// Recent transactions
$recent_trx = mysqli_query($conn, "
    SELECT t.id, t.tanggal, t.total_harga, t.status, p.name AS pelanggan, s.name AS service_name
    FROM transaksi t
    JOIN user p ON t.id_pelanggan = p.id
    JOIN service s ON t.id_service = s.id
    ORDER BY t.tanggal DESC LIMIT 8
");

// Low stock
$low_stock = mysqli_query($conn, "SELECT * FROM barang WHERE stock < 5 ORDER BY stock ASC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — Bengkel AutoPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --nav-w: 240px;
            --bg: #f8fafc;
            --sidebar: #0f172a;
            --text: #0f172a;
            --text-m: #64748b;
            --blue: #1d4ed8;
            --card: #ffffff;
            --border: #e2e8f0;
        }

        body { font-family: 'Inter', sans-serif; background: var(--bg); display: flex; min-height: 100vh; color: var(--text); }

        /* Sidebar */
        .sidebar {
            width: var(--nav-w);
            background: var(--sidebar);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
        }
        .sidebar-brand {
            padding: 28px 20px 20px;
            display: flex; align-items: center; gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .brand-icon { font-size: 22px; }
        .brand-text { font-size: 16px; font-weight: 700; color: #f1f5f9; }
        .brand-text span { color: #3b82f6; }

        .sidebar-nav { flex: 1; padding: 16px 12px; }
        .nav-section { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #475569; margin: 16px 8px 6px; }

        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            color: #94a3b8;
            font-size: 14px;
            text-decoration: none;
            margin-bottom: 2px;
            transition: background 0.15s, color 0.15s;
        }
        .nav-item:hover, .nav-item.active { background: rgba(255,255,255,0.07); color: #f1f5f9; }
        .nav-item.active { background: rgba(59,130,246,0.15); color: #3b82f6; }
        .nav-icon { font-size: 16px; width: 20px; text-align: center; }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }
        .admin-profile {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 10px; border-radius: 8px;
            margin-bottom: 8px;
        }
        .avatar {
            width: 32px; height: 32px;
            background: #1d4ed8;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700; color: #fff;
        }
        .admin-info { flex: 1; min-width: 0; }
        .admin-name { font-size: 13px; font-weight: 500; color: #f1f5f9; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .admin-role { font-size: 11px; color: #475569; }

        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            width: 100%; padding: 9px 12px;
            background: rgba(239,68,68,0.1);
            color: #f87171;
            border: none; border-radius: 8px;
            font-size: 13px; font-family: inherit;
            cursor: pointer; text-decoration: none;
            transition: background 0.15s;
        }
        .btn-logout:hover { background: rgba(239,68,68,0.2); }

        /* Main */
        .main { margin-left: var(--nav-w); flex: 1; padding: 32px; }

        .page-header { margin-bottom: 32px; }
        .page-title { font-size: 24px; font-weight: 700; color: var(--text); letter-spacing: -0.3px; }
        .page-sub { font-size: 14px; color: var(--text-m); margin-top: 4px; }

        /* Stat cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; margin-bottom: 32px; }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
        }
        .stat-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            margin-bottom: 14px;
        }
        .stat-icon.blue { background: #dbeafe; }
        .stat-icon.green { background: #dcfce7; }
        .stat-icon.amber { background: #fef9c3; }
        .stat-icon.purple { background: #ede9fe; }
        .stat-icon.red { background: #fee2e2; }
        .stat-icon.teal { background: #ccfbf1; }

        .stat-value { font-size: 26px; font-weight: 700; color: var(--text); letter-spacing: -0.5px; }
        .stat-label { font-size: 12px; color: var(--text-m); margin-top: 4px; }

        /* Sections */
        .section-grid { display: grid; grid-template-columns: 1fr 320px; gap: 20px; margin-bottom: 24px; }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
        }
        .card-title { font-size: 15px; font-weight: 600; color: var(--text); margin-bottom: 18px; }

        table { width: 100%; border-collapse: collapse; }
        th {
            font-size: 11px; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.5px; color: var(--text-m);
            padding: 0 12px 10px; text-align: left;
        }
        td { padding: 10px 12px; font-size: 13px; border-top: 1px solid #f1f5f9; }
        tr:hover td { background: #f8fafc; }

        .badge {
            display: inline-flex; align-items: center;
            padding: 3px 10px; border-radius: 20px;
            font-size: 11px; font-weight: 500;
        }
        .badge-success { background: #dcfce7; color: #16a34a; }
        .badge-warning { background: #fef9c3; color: #ca8a04; }
        .badge-info    { background: #dbeafe; color: #1d4ed8; }
        .badge-danger  { background: #fee2e2; color: #dc2626; }

        .stock-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .stock-item:last-child { border-bottom: none; }
        .stock-name { font-size: 13px; color: var(--text); }
        .stock-num { font-size: 13px; font-weight: 600; }
        .stock-bar { height: 4px; background: #f1f5f9; border-radius: 99px; margin-top: 4px; }
        .stock-fill { height: 4px; border-radius: 99px; background: #ef4444; }

        /* Quick actions */
        .actions-row { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 32px; }
        .btn-action {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px; font-weight: 500; font-family: inherit;
            cursor: pointer; text-decoration: none;
            transition: opacity 0.15s;
            border: none;
        }
        .btn-action:hover { opacity: 0.85; }
        .btn-action.primary { background: #1d4ed8; color: #fff; }
        .btn-action.secondary { background: #e2e8f0; color: #374151; }
        .btn-action.success { background: #16a34a; color: #fff; }
        .btn-action.warning { background: #d97706; color: #fff; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="brand-icon">🔧</span>
            <span class="brand-text">Auto<span>Pro</span></span>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">Utama</div>
            <a href="dashboard_admin.php" class="nav-item active">
                <span class="nav-icon">📊</span> Dashboard
            </a>
            <div class="nav-section">Manajemen</div>
            <a href="kelola_service.php" class="nav-item">
                <span class="nav-icon">🔩</span> Jenis Service
            </a>
            <a href="kelola_barang.php" class="nav-item">
                <span class="nav-icon">📦</span> Stok Barang
            </a>
            <a href="kelola_mekanik.php" class="nav-item">
                <span class="nav-icon">👷</span> Mekanik
            </a>
            <a href="kelola_pelanggan.php" class="nav-item">
                <span class="nav-icon">👥</span> Pelanggan
            </a>
            <div class="nav-section">Transaksi</div>
            <a href="transaksi.php" class="nav-item">
                <span class="nav-icon">📋</span> Semua Transaksi
            </a>
            <a href="laporan.php" class="nav-item">
                <span class="nav-icon">📈</span> Laporan
            </a>
        </nav>
        <div class="sidebar-footer">
            <div class="admin-profile">
                <div class="avatar"><?= strtoupper(substr($_SESSION['name'], 0, 2)) ?></div>
                <div class="admin-info">
                    <div class="admin-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
                    <div class="admin-role">Administrator</div>
                </div>
            </div>
            <a href="logout.php" class="btn-logout">⬅ Keluar</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main">
        <div class="page-header">
            <h1 class="page-title">Dashboard Admin</h1>
            <p class="page-sub">Selamat datang kembali, <?= htmlspecialchars($_SESSION['name']) ?>! — <?= date('l, d F Y') ?></p>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-value"><?= number_format($total_user) ?></div>
                <div class="stat-label">Total Pelanggan</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon teal">👷</div>
                <div class="stat-value"><?= number_format($total_mekanik) ?></div>
                <div class="stat-label">Total Mekanik</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon amber">🔩</div>
                <div class="stat-value"><?= number_format($total_service) ?></div>
                <div class="stat-label">Jenis Service</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">📦</div>
                <div class="stat-value"><?= number_format($total_barang) ?></div>
                <div class="stat-label">Jenis Barang</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">📋</div>
                <div class="stat-value"><?= number_format($total_transaksi) ?></div>
                <div class="stat-label">Total Transaksi</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">💰</div>
                <div class="stat-value">Rp<?= number_format($pendapatan/1000, 0, ',', '.') ?>k</div>
                <div class="stat-label">Pendapatan Selesai</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="actions-row">
            <a href="tambah_transaksi.php" class="btn-action primary">➕ Transaksi Baru</a>
            <a href="kelola_barang.php" class="btn-action success">📦 Tambah Barang</a>
            <a href="kelola_service.php" class="btn-action warning">🔩 Tambah Service</a>
            <a href="laporan.php" class="btn-action secondary">📈 Lihat Laporan</a>
        </div>

        <!-- Table + Low Stock -->
        <div class="section-grid">
            <div class="card">
                <div class="card-title">Transaksi Terbaru</div>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Pelanggan</th>
                            <th>Service</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($recent_trx && mysqli_num_rows($recent_trx) > 0): ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($recent_trx)): ?>
                        <tr>
                            <td style="color:var(--text-m)"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['pelanggan']) ?></td>
                            <td><?= htmlspecialchars($row['service_name']) ?></td>
                            <td>Rp<?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                            <td>
                                <?php
                                $badge = ['selesai'=>'badge-success','proses'=>'badge-warning','antri'=>'badge-info','batal'=>'badge-danger'];
                                $cls = $badge[$row['status']] ?? 'badge-info';
                                ?>
                                <span class="badge <?= $cls ?>"><?= ucfirst($row['status']) ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;color:var(--text-m);padding:30px">Belum ada transaksi</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <div class="card-title">⚠ Stok Menipis</div>
                <?php if ($low_stock && mysqli_num_rows($low_stock) > 0): ?>
                    <?php while ($b = mysqli_fetch_assoc($low_stock)): ?>
                    <div class="stock-item">
                        <div>
                            <div class="stock-name"><?= htmlspecialchars($b['name']) ?></div>
                            <div class="stock-bar"><div class="stock-fill" style="width:<?= min(100, $b['stock']*20) ?>%"></div></div>
                        </div>
                        <span class="stock-num" style="color:#ef4444"><?= $b['stock'] ?></span>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="font-size:13px;color:var(--text-m);text-align:center;padding:20px 0">✅ Semua stok aman</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
