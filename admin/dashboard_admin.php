<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';
require_once __DIR__ . '/../includes/produk_terlaris.php';

// 1. Statistik Global

$q_penjualan = mysqli_query($conn, "
    SELECT SUM(total_harga) as total
    FROM transaksi
    WHERE status_pembayaran = 'Lunas'
");

$total_penjualan = mysqli_fetch_assoc($q_penjualan)['total'] ?? 0;

$q_pesanan = mysqli_query($conn, "
    SELECT COUNT(*) as total
    FROM transaksi
");

$total_pesanan = mysqli_fetch_assoc($q_pesanan)['total'];

$q_pelanggan = mysqli_query($conn, "
    SELECT COUNT(*) as total
    FROM pelanggan
");

$total_pelanggan = mysqli_fetch_assoc($q_pelanggan)['total'];

// 2. Pesanan Terbaru

$q_pesanan_baru = mysqli_query($conn, "
    SELECT t.*, p.nama
    FROM transaksi t
    JOIN pelanggan p
    ON t.id_pelanggan = p.id_pelanggan
    ORDER BY t.tgl_transaksi DESC
    LIMIT 4
");

// 3. Stok Menipis

$q_stok = mysqli_query($conn, "
    SELECT *
    FROM produk
    WHERE stok <= 5
    ORDER BY stok ASC
");

$ada_stok_menipis = mysqli_num_rows($q_stok) > 0;

// 4. 5 Produk Terlaris (transaksi Lunas)
$top_produk = get_produk_terlaris($conn, 5);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin - Beautyland</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">

<style>
.icon-box{
    width:30px;
    height:30px;
    border-radius:8px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
}

.bg-yellow{ background:var(--amber-soft-bg); color:var(--amber-soft-text); }
.bg-pink{ background:var(--primary-soft-bg); color:var(--brand-primary); }
.bg-purple{ background:var(--ocean-soft-bg); color:var(--ocean-soft-text); }

@media (min-width:961px){
    .main{
        padding:20px 24px 24px;
    }

    .topbar-modern{
        margin-bottom:18px;
        padding-bottom:14px;
    }
}

.stats-strip{
    margin-bottom:20px;
}

.stat-item{
    padding:16px 20px;
}

.content-grid{
    display:grid;
    grid-template-columns:1.05fr 0.85fr 1.35fr;
    gap:20px;
    align-items:stretch;
}

.content-card{
    padding:20px 22px;
    border-radius:18px;
    min-width:0;
}

.card-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
    padding-bottom:12px;
    border-bottom:1px solid var(--divider-line);
    gap:10px;
}

.card-header h3{
    font-family:var(--font-display);
    font-size:18.5px;
    color:var(--text-main);
    margin:0;
}

.card-header a{
    color:var(--brand-primary);
    text-decoration:none;
    font-size:12px;
    font-weight:600;
    padding:5px 12px;
    border-radius:999px;
    background:var(--primary-soft-bg);
    transition:background 0.2s ease, color 0.2s ease;
    white-space:nowrap;
}

.card-header a:hover{
    background:var(--brand-primary);
    color:#ffffff;
}

.order-list{
    display:flex;
    flex-direction:column;
}

.order-item{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    border-bottom:1px solid var(--divider-line);
    padding:9px 2px;
}

.order-item:last-child{
    border:none;
    padding-bottom:2px;
}

.order-info{
    min-width:0;
}

.order-info h5{
    font-size:13.5px;
    color:var(--text-main);
    margin-bottom:2px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.order-info p{
    font-family:var(--font-body);
    font-size:12px;
    color:var(--text-muted);
    margin:0;
}

.order-price{
    color:var(--brand-primary);
    font-weight:700;
    font-size:13.5px;
    white-space:nowrap;
    font-variant-numeric:tabular-nums;
}

.stok-item{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    padding:8px 0;
    border-bottom:1px solid var(--divider-line);
    font-size:13.5px;
}

.stok-item:last-child{
    border-bottom:none;
}

.stok-sisa{
    background:var(--danger-soft-bg);
    color:var(--danger-soft-text);
    border:1px solid rgba(220,38,38,0.16);
    padding:3px 9px;
    border-radius:999px;
    font-family:var(--font-body);
    font-size:11px;
    font-weight:600;
    white-space:nowrap;
}

.empty-state{
    text-align:center;
    padding:22px 10px;
    color:var(--text-muted);
    font-size:13.5px;
}

.empty-icon{
    font-size:32px;
    margin-bottom:8px;
}

.bestseller-card{
    margin-top:0;
}

.bestseller-list{
    display:flex;
    flex-direction:column;
}

.bestseller-item{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    padding:8px 2px;
    border-bottom:1px solid var(--divider-line);
}

.bestseller-item:last-child{
    border-bottom:none;
    padding-bottom:2px;
}

.bestseller-left{
    display:flex;
    align-items:center;
    gap:10px;
    min-width:0;
}

.bestseller-rank{
    font-family:var(--font-body);
    width:26px;
    height:26px;
    border-radius:999px;
    background:var(--surface-soft);
    color:var(--text-secondary);
    font-weight:700;
    font-size:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
}

.bestseller-rank.top-1{
    background:var(--primary-soft-bg);
    color:var(--brand-primary);
}

.bestseller-thumb{
    width:42px;
    height:42px;
    border-radius:10px;
    object-fit:cover;
    background:var(--surface-soft);
    border:1px solid var(--divider-line);
    flex-shrink:0;
}

.bestseller-info{
    min-width:0;
}

.bestseller-info h5{
    font-size:13.5px;
    color:var(--text-main);
    margin-bottom:2px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.bestseller-info p{
    font-size:12px;
    color:var(--text-muted);
    margin:0;
}

.bestseller-metrics{
    text-align:right;
    flex-shrink:0;
}

.bestseller-sold{
    display:inline-block;
    padding:3px 9px;
    border-radius:999px;
    font-family:var(--font-body);
    font-size:11px;
    font-weight:600;
    margin-bottom:3px;
}

.bestseller-rev{
    display:block;
    font-size:11.5px;
    color:var(--text-muted);
    font-weight:500;
    font-variant-numeric:tabular-nums;
}

@media (max-width:1120px){
    .content-grid{
        grid-template-columns:1.15fr 0.85fr;
    }

    .bestseller-card{
        grid-column:1 / -1;
    }
}

@media (max-width:640px){
    .bestseller-card{
        grid-column:auto;
    }

    .bestseller-item{
        flex-direction:column;
        align-items:flex-start;
    }

    .bestseller-metrics{
        text-align:left;
    }
}

</style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<div class="main">

    <div class="topbar-modern">
        <div class="header-text">
            <h1>Dashboard</h1>
            <p>Selamat datang kembali, Admin</p>
        </div>
    </div>

    <div class="stats-strip">

        <div class="stat-item">
            <div class="stat-item-head">
                <div class="icon-box bg-yellow">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                </div>
                <h4>Total Penjualan</h4>
            </div>
            <p>Rp <?= number_format($total_penjualan,0,',','.'); ?></p>
        </div>

        <div class="stat-item">
            <div class="stat-item-head">
                <div class="icon-box bg-pink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                </div>
                <h4>Total Pesanan</h4>
            </div>
            <p><?= $total_pesanan; ?></p>
        </div>

        <div class="stat-item">
            <div class="stat-item-head">
                <div class="icon-box bg-purple">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
                <h4>Total Pelanggan</h4>
            </div>
            <p><?= $total_pelanggan; ?></p>
        </div>

    </div>

    <div class="content-grid">
        <div class="content-card">
            <div class="card-header">
                <h3>Pesanan Terbaru</h3>
                <a href="<?= BASE_URL ?>/admin/pesanan.php">Lihat semua</a>
            </div>

            <?php if(mysqli_num_rows($q_pesanan_baru) > 0): ?>

                <div class="order-list">

                    <?php while($row = mysqli_fetch_assoc($q_pesanan_baru)): ?>

                        <div class="order-item">

                            <div class="order-info">
                                <h5><?= $row['nama']; ?></h5>
                                <p><?= date('d M Y H:i', strtotime($row['tgl_transaksi'])); ?></p>
                            </div>

                            <div class="order-price">
                                Rp <?= number_format($row['total_harga'],0,',','.'); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-card">

            <div class="card-header">
                <h3>Stok Menipis</h3>
                <a href="<?= BASE_URL ?>/admin/produk.php">Kelola</a>
            </div>

            <?php if($ada_stok_menipis): ?>

                <?php while($row = mysqli_fetch_assoc($q_stok)): ?>

                    <div class="stok-item">
                        <span><?= $row['nama_produk']; ?></span>

                        <span class="stok-sisa">
                            Sisa <?= $row['stok']; ?>
                        </span>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-state">
                    <div class="empty-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#2ecc71" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    Stok aman semua
                </div>

            <?php endif; ?>

        </div>

        <div class="content-card bestseller-card">
            <div class="card-header">
                <h3>5 Produk Terlaris</h3>
                <a href="<?= BASE_URL ?>/admin/laporan.php#print-produk-terlaris">Lihat di laporan</a>
            </div>

            <?php if (count($top_produk) > 0): ?>
                <div class="bestseller-list">
                    <?php foreach ($top_produk as $index => $item):
                        $rank = $index + 1;
                        $img_file = $item['gambar'];
                        $has_img = $img_file !== '' && file_exists(__DIR__ . '/../assets/gambar/' . $img_file);
                    ?>
                        <div class="bestseller-item">
                            <div class="bestseller-left">
                                <span class="bestseller-rank <?= $rank === 1 ? 'top-1' : ''; ?>"><?= $rank; ?></span>
                                <?php if ($has_img): ?>
                                    <img class="bestseller-thumb" src="<?= BASE_URL ?>/assets/gambar/<?= rawurlencode($img_file); ?>" alt="<?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php endif; ?>
                                <div class="bestseller-info">
                                    <h5><?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></h5>
                                    <p>Rp <?= number_format($item['harga'], 0, ',', '.'); ?> — Sisa stok: <?= $item['stok']; ?></p>
                                </div>
                            </div>

                            <div class="bestseller-metrics">
                                <span class="bestseller-sold"><?= $item['total_terjual']; ?> terjual</span>
                                <span class="bestseller-rev">Omzet Rp <?= number_format($item['total_pendapatan'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p style="color:#8a6070; font-size:14px;">Belum ada data penjualan dari transaksi yang berhasil (Lunas).</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

</div>

</body>
</html>
