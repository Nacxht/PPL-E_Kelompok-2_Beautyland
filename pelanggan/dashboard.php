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
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css">

  <style>
    body {
      font-family: 'DM Sans', sans-serif;
      background-color: #fbf6f8;
      display: flex;
    }

    .main {
      flex: 1;
      padding: 40px;
      height: 100vh;
      overflow-y: auto;
    }

    .topbar-modern {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 35px;
    }

    .header-text h1 {
      font-family: 'Playfair Display', serif;
      font-size: 28px;
      color: #1a0a12;
    }

    /* CARDS STATISTIK */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-bottom: 35px;
    }

    .stat-card {
      background: white;
      padding: 25px;
      border-radius: 20px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.02);
      border: 1px solid rgba(240, 221, 229, 0.4);
    }

    .stat-card h4 {
      color: #8a6070;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 10px;
    }

    .stat-card p {
      font-size: 22px;
      font-weight: 700;
      color: #1a0a12;
    }

    /* 5 PRODUK TERLARIS */
    .content-section {
      display: grid;
      grid-template-columns: 1fr;
      gap: 25px;
    }

    .box-card {
      background: white;
      padding: 30px;
      border-radius: 24px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.02);
      border: 1px solid rgba(240, 221, 229, 0.4);
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    .card-header h3 {
      font-family: 'Playfair Display', serif;
      font-size: 20px;
      color: #1a0a12;
      margin-bottom: 0;
    }

    .card-header a {
      color: #ff4f81;
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
    }

    .product-list {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .product-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 15px;
      padding: 14px 16px;
      border-radius: 15px;
      background: #fdf8fa;
      border: 1px solid #f4e2ea;
      transition: background 0.2s;
    }

    .product-left {
      display: flex;
      align-items: center;
      gap: 14px;
      min-width: 0;
    }

    .bestseller-rank {
      width: 32px;
      height: 32px;
      border-radius: 10px;
      background: #ffe5ec;
      color: #ff4f81;
      font-weight: 700;
      font-size: 13px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .bestseller-rank.top-1 {
      background: #ff4f81;
      color: #ffffff;
    }

    .product-item img {
      width: 56px;
      height: 56px;
      border-radius: 12px;
      object-fit: cover;
      background: #ffffff;
      border: 1px solid #f0dde5;
      flex-shrink: 0;
    }

    .product-info {
      min-width: 0;
    }

    .product-info h5 {
      font-size: 15px;
      color: #1a0a12;
      margin-bottom: 4px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .product-info .product-meta {
      color: #8a6070;
      font-size: 13px;
    }

    .product-info .product-price {
      color: #ff4f81;
      font-weight: 700;
    }

    .product-actions {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-shrink: 0;
    }

    .bestseller-sold {
      display: inline-block;
      background: #eaffea;
      color: #1e9e54;
      padding: 4px 10px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 700;
    }

    .btn-buy {
      background: #ff7aa2;
      color: white;
      text-decoration: none;
      padding: 8px 16px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 500;
      white-space: nowrap;
    }

    .empty-state {
      text-align: center;
      padding: 25px 10px;
      color: #8a6070;
      font-size: 14px;
    }
  </style>
</head>
<body>

  <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

  <div class="main">
    <div class="topbar-modern">
      <div class="header-text">
        <h1>Halo, <?= $nama_user; ?></h1>
        <p style="color: #8a6070; font-size: 14px;">Mau cari skincare apa hari ini?</p>
      </div>
    </div>

    <div class="stats-grid">
     <div class="stat-card">
        <h4>Di Keranjang</h4>
        <p><?= $total_keranjang; ?></p>
      </div>
      <div class="stat-card">
        <h4>Total Pesanan</h4>
        <p><?= $total_pesanan; ?></p>
      </div>
      <div class="stat-card">
        <h4>Pesanan Selesai</h4>
        <p><?= $pesanan_selesai; ?></p>
      </div>
      <div class="stat-card">
        <h4>Total Belanja</h4>
        <p style="color: #ff4f81;">Rp <?= number_format($total_belanja, 0, ',', '.'); ?></p>
      </div>
      
    </div>

    <div class="content-section">
      <div class="box-card">
        <div class="card-header">
          <h3>5 Produk Terlaris</h3>
          <a href="<?= BASE_URL ?>/pelanggan/produk_user.php">Lihat semua &rarr;</a>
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
                  <span class="bestseller-rank <?= $rank === 1 ? 'top-1' : ''; ?>">#<?= $rank; ?></span>
                  <?php if ($has_img): ?>
                    <img src="<?= BASE_URL ?>/assets/gambar/<?= rawurlencode($img_file); ?>" alt="<?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>">
                  <?php endif; ?>
                  <div class="product-info">
                    <h5><?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></h5>
                    <p class="product-meta">
                      <span class="product-price">Rp <?= number_format($item['harga'], 0, ',', '.'); ?></span>
                      &bull; Sisa stok: <?= $item['stok']; ?>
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