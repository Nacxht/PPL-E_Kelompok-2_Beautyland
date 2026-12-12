<?php
session_start();

// Cek apakah user sudah login dan rolenya pelanggan
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';
require_once __DIR__ . '/../includes/produk_terlaris.php';

$id_pelanggan = $_SESSION['id_pelanggan'];

// 1. Ambil Nama Pelanggan
$q_user = mysqli_query($conn, "SELECT nama FROM pelanggan WHERE id_pelanggan = '$id_pelanggan'");
$data_user = mysqli_fetch_assoc($q_user);
$nama_user = $data_user['nama'];

// 2. Hitung Statistik Pelanggan
// 2. Hitung Statistik Pelanggan
// Total Pesanan
$q_total_pesanan = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE id_pelanggan = '$id_pelanggan'");
$total_pesanan = mysqli_fetch_assoc($q_total_pesanan)['total'];

// --- PERBAIKAN: Menggunakan JOIN karena status ada di tabel pengiriman ---
// Asumsi: Tabel 'pengiriman' memiliki kolom 'id_transaksi' dan 'status_pengiriman'
$q_selesai = mysqli_query($conn, "SELECT COUNT(*) as total 
    FROM transaksi t
    JOIN pengiriman p ON t.id_transaksi = p.id_transaksi 
    WHERE t.id_pelanggan = '$id_pelanggan' 
    AND p.status_pengiriman = 'Selesai'");
$pesanan_selesai = mysqli_fetch_assoc($q_selesai)['total'];

// Total Belanja (Opsional: disesuaikan jika ingin menghitung hanya yang sudah selesai)
$q_belanja = mysqli_query($conn, "SELECT SUM(t.total_harga) as total 
    FROM transaksi t
    JOIN pengiriman p ON t.id_transaksi = p.id_transaksi 
    WHERE t.id_pelanggan = '$id_pelanggan' 
    AND p.status_pengiriman = 'Selesai'");
$total_belanja = mysqli_fetch_assoc($q_belanja)['total'] ?? 0;

$q_keranjang = mysqli_query($conn, "SELECT COUNT(*) as total FROM keranjang WHERE id_pelanggan = '$id_pelanggan'");
$total_keranjang = mysqli_fetch_assoc($q_keranjang)['total'];

// 3. 5 Produk Terlaris (transaksi Lunas)
$top_produk = get_produk_terlaris($conn, 5);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Pelanggan - Beautyland</title>
  
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">

  <style>
    @media (min-width: 961px) {
      .main {
        padding: 20px 24px 24px;
      }

      .topbar-modern {
        margin-bottom: 18px;
        padding-bottom: 14px;
      }
    }

    .stats-strip {
      margin-bottom: 20px;
    }

    .stat-item {
      padding: 16px 22px;
    }

    /* 5 PRODUK TERLARIS (Open Editorial Flow) */
    .content-section {
      display: grid;
      grid-template-columns: 1fr;
      gap: 20px;
    }

    .box-card {
      padding: 22px 26px;
      border-radius: 18px;
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--divider-line);
    }

    .card-header h3 {
      font-family: var(--font-display);
      font-size: 19.5px;
      color: var(--text-main);
      margin-bottom: 0;
    }

    .card-header a {
      color: var(--brand-primary);
      text-decoration: none;
      font-size: 13px;
      font-weight: 600;
      padding: 6px 14px;
      border-radius: 999px;
      background: var(--primary-soft-bg);
      transition: background 0.2s ease, color 0.2s ease;
    }

    .card-header a:hover {
      background: var(--brand-primary);
      color: #ffffff;
    }

    .product-list {
      display: flex;
      flex-direction: column;
    }

    .product-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 14px;
      padding: 11px 4px;
      border-bottom: 1px solid var(--divider-line);
    }

    .product-item:last-child {
      border-bottom: none;
      padding-bottom: 2px;
    }

    .product-left {
      display: flex;
      align-items: center;
      gap: 14px;
      min-width: 0;
    }

    .bestseller-rank {
      font-family: var(--font-body);
      width: 28px;
      height: 28px;
      border-radius: 999px;
      background: var(--surface-soft);
      color: var(--text-secondary);
      font-weight: 700;
      font-size: 12.5px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .bestseller-rank.top-1 {
      background: var(--primary-soft-bg);
      color: var(--brand-primary);
    }

    .product-item img {
      width: 48px;
      height: 48px;
      border-radius: 11px;
      object-fit: cover;
      background: var(--surface-soft);
      border:1px solid var(--divider-line);
      flex-shrink: 0;
    }

    .product-info {
      min-width: 0;
    }

    .product-info h5 {
      font-size: 14.5px;
      color: var(--text-main);
      margin-bottom: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .product-info .product-meta {
      color: var(--text-muted);
      font-size: 13px;
      margin: 0;
    }

    .product-info .product-price {
      color: var(--brand-primary);
      font-weight: 700;
    }

    .product-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-shrink: 0;
    }

    .bestseller-sold {
      display: inline-block;
      padding: 4px 11px;
      border-radius: 999px;
      font-family: var(--font-body);
      font-size: 12px;
      font-weight: 600;
    }

    .btn-buy {
      text-decoration: none;
      padding: 7px 16px;
      border-radius: 999px;
      font-size: 13px;
      font-weight: 600;
      white-space: nowrap;
    }

    .empty-state {
      text-align: center;
      padding: 28px 10px;
      color: var(--text-muted);
      font-size: 14px;
    }

    @media (max-width: 640px) {
      .product-item {
        flex-direction: column;
        align-items: flex-start;
      }

      .product-actions {
        width: 100%;
        justify-content: space-between;
      }
    }
  </style>
</head>
<body>

  <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

  <div class="main">
    <div class="topbar-modern">
      <div class="header-text">
        <h1>Halo, <?= $nama_user; ?></h1>
        <p>Mau cari skincare apa hari ini?</p>
      </div>
    </div>

    <div class="stats-strip">
      <div class="stat-item">
        <h4>Di Keranjang</h4>
        <p><?= $total_keranjang; ?></p>
      </div>
      <div class="stat-item">
        <h4>Total Pesanan</h4>
        <p><?= $total_pesanan; ?></p>
      </div>
      <div class="stat-item">
        <h4>Pesanan Selesai</h4>
        <p><?= $pesanan_selesai; ?></p>
      </div>
      <div class="stat-item">
        <h4>Total Belanja</h4>
        <p style="color: var(--brand-primary);">Rp <?= number_format($total_belanja, 0, ',', '.'); ?></p>
      </div>
    </div>

    <div class="content-section">
      <div class="box-card">
        <div class="card-header">
          <h3>5 Produk Terlaris</h3>
          <a href="<?= BASE_URL ?>/pelanggan/produk_user.php">Lihat semua</a>
        </div>

        <?php if (count($top_produk) > 0): ?>
          <div class="product-list">
            <?php foreach ($top_produk as $index => $item):
              $rank = $index + 1;
              $img_file = $item['gambar'];
              $has_img = $img_file !== '' && file_exists(__DIR__ . '/../assets/gambar/' . $img_file);
            ?>
              <div class="product-item">
                <div class="product-left">
                  <span class="bestseller-rank <?= $rank === 1 ? 'top-1' : ''; ?>"><?= $rank; ?></span>
                  <?php if ($has_img): ?>
                    <img src="<?= BASE_URL ?>/assets/gambar/<?= rawurlencode($img_file); ?>" alt="<?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>">
                  <?php endif; ?>
                  <div class="product-info">
                    <h5><?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></h5>
                    <p class="product-meta">
                      <span class="product-price">Rp <?= number_format($item['harga'], 0, ',', '.'); ?></span>
                      — Sisa stok: <?= $item['stok']; ?>
                    </p>
                  </div>
                </div>
                <div class="product-actions">
                  <span class="bestseller-sold"><?= $item['total_terjual']; ?> terjual</span>
                  <a href="<?= BASE_URL ?>/pelanggan/produk_user.php?search=<?= urlencode($item['nama_produk']); ?>" class="btn-buy">Lihat</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <p>Belum ada data produk terlaris dari transaksi yang berhasil (Lunas).</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</body>
</html>