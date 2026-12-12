<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';

// SEARCH PRODUK
$search = $_GET['search'] ?? '';

if($search != ''){
    $query = mysqli_query($conn, "
        SELECT *
        FROM produk
        WHERE nama_produk LIKE '%$search%'
        ORDER BY id_produk DESC
    ");
} else {
    $query = mysqli_query($conn, "
        SELECT *
        FROM produk
        ORDER BY id_produk DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk - Beautyland</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">

    <style>
        /* Search */
        .search-form {
            display: flex;
            align-items: center;
            width: 390px;
        }

        .search-form input {
            flex: 1;
            border: none;
            outline: none;
            padding: 11px 12px;
            font-size: 14px;
            background: transparent;
            font-family: var(--font-body);
            color: var(--text-main);
        }

        .search-form button {
            width: 42px;
            height: 42px;
            border: none;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        /* Grid Produk */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(245px, 100%), 1fr));
            gap: 18px;
        }

        .product-card {
            border-radius: 16px;
            padding: 14px;
            display: flex;
            flex-direction: column;
        }

        .product-card img {
            width: 100%;
            height: 215px;
            object-fit: cover;
            background: var(--surface-soft);
            border-radius: 12px;
            margin-bottom: 14px;
            border: 1px solid var(--divider-line);
            transition: transform 0.3s var(--ease-editorial);
        }

        .product-card:hover img {
            transform: scale(1.015);
        }

        .product-card h4 {
            font-size: 16px;
            color: var(--text-main);
            margin-bottom: 8px;
            font-weight: 600;
            line-height: 1.35;
        }

        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--divider-line);
            gap: 8px;
        }

        .price {
            color: var(--brand-primary);
            font-weight: 700;
            font-size: 16.5px;
            margin: 0;
        }

        .stock {
            font-family: var(--font-body);
            font-size: 12.5px;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* Button */
        .action-buttons {
            display: flex;
            gap: 8px;
            margin-top: auto;
        }

        .btn-beli, 
        .btn-keranjang, 
        .btn-disabled {
            width: 100%;
            padding: 10px 12px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-family: var(--font-body);
            text-align: center;
            transition: all 0.2s var(--ease-editorial);
        }

        .btn-beli {
            background: linear-gradient(135deg, var(--brand-rose), var(--brand-primary));
            color: white;
            box-shadow: 0 4px 12px rgba(200, 50, 100, 0.20);
        }

        .btn-beli:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(200, 50, 100, 0.26);
        }

        .btn-keranjang {
            background: var(--surface-soft);
            color: var(--text-main);
            border: 1px solid var(--input-border);
        }

        .btn-keranjang:hover {
            background: var(--primary-soft-bg);
            border-color: var(--border-rose);
            color: var(--brand-primary);
        }

        .btn-disabled {
            background: var(--surface-muted);
            color: var(--text-muted);
            cursor: not-allowed;
        }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 48px 24px;
            border-radius: 18px;
            background: var(--surface-pure);
            border: 1px solid var(--border-subtle);
            color: var(--text-muted);
        }
    </style>
</head>

<body>
    <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

    <div class="main">
        <div class="topbar-modern">
            <div class="header-text">
                <h1>Produk Skincare</h1>
                <p>Pilih produk terbaik untuk kulit cantikmu</p>
            </div>
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Cari produk skincare..." value="<?= htmlspecialchars($search); ?>">
                <button type="submit" aria-label="Cari produk">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </button>
            </form>
        </div>

        <div class="product-grid">
            <?php if(mysqli_num_rows($query) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($query)): ?>
                <div class="product-card">
                    <img src="<?= BASE_URL ?>/assets/gambar/<?= rawurlencode((string)$row['gambar']); ?>" alt="<?= htmlspecialchars((string)$row['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>">
                    <h4><?= $row['nama_produk']; ?></h4>
                    <div class="product-meta">
                        <p class="price">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></p>
                        <span class="stock">Stok: <?= $row['stok']; ?></span>
                    </div>

                    <div class="action-buttons">
                        <?php if($row['stok'] > 0): ?>
                            <form action="check_out.php" method="POST" style="flex:1;">
                                <input type="hidden" name="id_produk" value="<?= $row['id_produk']; ?>">
                                <button type="submit" class="btn-beli">Beli</button>
                            </form>
                            <form action="proses_keranjang.php" method="POST" style="flex:1;">
                                <input type="hidden" name="id_produk" value="<?= $row['id_produk']; ?>">
                                <button type="submit" class="btn-keranjang">Keranjang</button>
                            </form>
                        <?php else: ?>
                            <button class="btn-disabled">Stok Habis</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state"><h3>Produk tidak ditemukan</h3></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>