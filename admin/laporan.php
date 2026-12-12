<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';
require_once __DIR__ . '/../includes/produk_terlaris.php';

$min_per_page = 5;
$max_per_page = 100;
$default_per_page = 10;
$per_page_options = [5, 10, 25, 50, 100];

function resolvePerPage(string $key, int $min, int $max, int $default): int
{
    $raw = isset($_GET[$key]) ? (int)$_GET[$key] : $default;
    return max($min, min($max, $raw));
}

function buildPerPageOptions(int $current, array $baseOptions): array
{
    if (!in_array($current, $baseOptions, true)) {
        $baseOptions[] = $current;
        sort($baseOptions);
    }
    return $baseOptions;
}

$per_page_keu = resolvePerPage('per_page_keu', $min_per_page, $max_per_page, $default_per_page);
$per_page_trx = resolvePerPage('per_page_trx', $min_per_page, $max_per_page, $default_per_page);
$per_page_prd = resolvePerPage('per_page_prd', $min_per_page, $max_per_page, $default_per_page);

$page_keu = max(1, (int)($_GET['page_keu'] ?? 1));
$page_trx = max(1, (int)($_GET['page_trx'] ?? 1));
$page_prd = max(1, (int)($_GET['page_prd'] ?? 1));

function buildLaporanUrl(array $overrides): string
{
    global $page_keu, $page_trx, $page_prd, $per_page_keu, $per_page_trx, $per_page_prd;
    $params = [
        'page_keu' => $page_keu,
        'page_trx' => $page_trx,
        'page_prd' => $page_prd,
        'per_page_keu' => $per_page_keu,
        'per_page_trx' => $per_page_trx,
        'per_page_prd' => $per_page_prd,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = (int)$v;
    }
    return 'laporan.php?' . http_build_query($params);
}

function renderPaginationBar(
    int $currentPage,
    int $totalPages,
    int $totalRows,
    int $perPage,
    int $offset,
    string $pageParam,
    string $perPageParam,
    string $itemLabel,
    string $anchor,
    array $baseOptions,
    int $minPerPage,
    int $maxPerPage
): void {
    global $page_keu, $page_trx, $page_prd, $per_page_keu, $per_page_trx, $per_page_prd;
    $startItem = $totalRows > 0 ? $offset + 1 : 0;
    $endItem = $totalRows > 0 ? min($offset + $perPage, $totalRows) : 0;
    $options = buildPerPageOptions($perPage, $baseOptions);

    $hiddenParams = [
        'page_keu' => $page_keu,
        'page_trx' => $page_trx,
        'page_prd' => $page_prd,
        'per_page_keu' => $per_page_keu,
        'per_page_trx' => $per_page_trx,
        'per_page_prd' => $per_page_prd,
    ];
    $hiddenParams[$pageParam] = 1;
    unset($hiddenParams[$perPageParam]);

    echo '<div class="pagination-bar">';
    echo '<div class="pagination-left">';
    echo '<span>Menampilkan <strong>' . $startItem . '–' . $endItem . '</strong> dari <strong>' . $totalRows . '</strong> ' . htmlspecialchars($itemLabel, ENT_QUOTES, 'UTF-8') . '</span>';
    echo '<form method="GET" action="laporan.php#' . htmlspecialchars($anchor, ENT_QUOTES, 'UTF-8') . '" class="per-page-form">';
    foreach ($hiddenParams as $k => $v) {
        echo '<input type="hidden" name="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '" value="' . (int)$v . '">';
    }
    echo '<label for="' . htmlspecialchars($perPageParam, ENT_QUOTES, 'UTF-8') . '">Tampilkan</label>';
    echo '<select id="' . htmlspecialchars($perPageParam, ENT_QUOTES, 'UTF-8') . '" name="' . htmlspecialchars($perPageParam, ENT_QUOTES, 'UTF-8') . '" class="per-page-select" onchange="this.form.submit()">';
    foreach ($options as $opt) {
        $selected = $perPage === $opt ? ' selected' : '';
        echo '<option value="' . $opt . '"' . $selected . '>' . $opt . '</option>';
    }
    echo '</select>';
    echo '<span>per halaman (min ' . $minPerPage . ', maks ' . $maxPerPage . ')</span>';
    echo '</form>';
    echo '</div>';

    if ($totalPages > 1) {
        echo '<div class="pagination">';
        if ($currentPage > 1) {
            echo '<a class="page-link" href="' . htmlspecialchars(buildLaporanUrl([$pageParam => $currentPage - 1]) . '#' . $anchor, ENT_QUOTES, 'UTF-8') . '">&laquo; Sebelumnya</a>';
        }

        $window = 2;
        $startPage = max(1, $currentPage - $window);
        $endPage = min($totalPages, $currentPage + $window);

        if ($startPage > 1) {
            echo '<a class="page-link" href="' . htmlspecialchars(buildLaporanUrl([$pageParam => 1]) . '#' . $anchor, ENT_QUOTES, 'UTF-8') . '">1</a>';
            if ($startPage > 2) {
                echo '<span class="page-ellipsis">...</span>';
            }
        }

        for ($i = $startPage; $i <= $endPage; $i++) {
            $active = $i === $currentPage ? ' active' : '';
            echo '<a class="page-link' . $active . '" href="' . htmlspecialchars(buildLaporanUrl([$pageParam => $i]) . '#' . $anchor, ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
        }

        if ($endPage < $totalPages) {
            if ($endPage < $totalPages - 1) {
                echo '<span class="page-ellipsis">...</span>';
            }
            echo '<a class="page-link" href="' . htmlspecialchars(buildLaporanUrl([$pageParam => $totalPages]) . '#' . $anchor, ENT_QUOTES, 'UTF-8') . '">' . $totalPages . '</a>';
        }

        if ($currentPage < $totalPages) {
            echo '<a class="page-link" href="' . htmlspecialchars(buildLaporanUrl([$pageParam => $currentPage + 1]) . '#' . $anchor, ENT_QUOTES, 'UTF-8') . '">Berikutnya &raquo;</a>';
        }
        echo '</div>';
    }
    echo '</div>';
}

// ==========================
// TOTAL DATA
// ==========================
$produk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total_produk FROM produk"));
$pelanggan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total_pelanggan FROM pelanggan"));
$transaksi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total_transaksi FROM transaksi"));
$pendapatan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga), 0) as total_pendapatan FROM transaksi WHERE status_pembayaran='Lunas'"));

// ==========================
// LAPORAN KEUANGAN (Lunas)
// ==========================
$total_keu_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE status_pembayaran='Lunas'"));
$total_rows_keu = (int)($total_keu_row['total'] ?? 0);
$total_pages_keu = max(1, (int)ceil($total_rows_keu / $per_page_keu));
$page_keu = min($page_keu, $total_pages_keu);
$offset_keu = ($page_keu - 1) * $per_page_keu;

$laporan_keuangan = mysqli_query($conn, "
    SELECT kode_pembayaran, total_harga, tgl_transaksi
    FROM transaksi
    WHERE status_pembayaran='Lunas'
    ORDER BY tgl_transaksi DESC
    LIMIT $per_page_keu OFFSET $offset_keu
");

// ==========================
// DATA TRANSAKSI
// ==========================
$total_rows_trx = (int)($transaksi['total_transaksi'] ?? 0);
$total_pages_trx = max(1, (int)ceil($total_rows_trx / $per_page_trx));
$page_trx = min($page_trx, $total_pages_trx);
$offset_trx = ($page_trx - 1) * $per_page_trx;

$data_transaksi = mysqli_query($conn, "
    SELECT t.*, p.nama
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    ORDER BY t.id_transaksi DESC
    LIMIT $per_page_trx OFFSET $offset_trx
");

// ==========================
// LAPORAN PRODUK
// ==========================
$total_rows_prd = (int)($produk['total_produk'] ?? 0);
$total_pages_prd = max(1, (int)ceil($total_rows_prd / $per_page_prd));
$page_prd = min($page_prd, $total_pages_prd);
$offset_prd = ($page_prd - 1) * $per_page_prd;

$produk_terlaris = mysqli_query($conn, "
    SELECT
        pr.nama_produk,
        COALESCE(SUM(CASE WHEN t.status_pembayaran = 'Lunas' THEN dt.jumlah ELSE 0 END), 0) as total_terjual,
        pr.stok as sisa_stok,
        (pr.stok + COALESCE(SUM(CASE WHEN t.status_pembayaran = 'Lunas' THEN dt.jumlah ELSE 0 END), 0)) as stok_awal
    FROM produk pr
    LEFT JOIN detail_transaksi dt ON pr.id_produk = dt.id_produk
    LEFT JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    GROUP BY pr.id_produk
    ORDER BY total_terjual DESC
    LIMIT $per_page_prd OFFSET $offset_prd
");

$grand_total = (int)($pendapatan['total_pendapatan'] ?? 0);

// ==========================
// 5 PRODUK TERLARIS (Lunas)
// ==========================
$top_5_produk = get_produk_terlaris($conn, 5);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Admin - Beautyland</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css">

<style>
body{
    font-family:'DM Sans',sans-serif;
    background-color:#fbf6f8;
    display:flex;
    margin: 0;
}

.main{
    flex:1;
    padding:40px;
    height:100vh;
    overflow-y:auto;
    box-sizing: border-box;
}

.topbar-modern{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
    gap:20px;
    flex-wrap:wrap;
}

.header-text h1{
    font-family:'Playfair Display',serif;
    font-size:28px;
    color:#1a0a12;
    margin-bottom:6px;
    margin-top: 0;
}

.header-text p{
    color:#8a6070;
    font-size:14px;
    margin:0;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 12px;
    flex-wrap: wrap;
}

.btn-print-sub {
    background: #fdf2f6;
    color: #ff4f81;
    border: 1px solid #f0dde5;
    padding: 8px 14px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: 0.2s;
}

.btn-print-sub:hover {
    background: #ff4f81;
    color: white;
}

.stats-grid{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    margin-bottom:25px;
}

.stat-card{
    background:#ffffff;
    border-radius:20px;
    padding:24px;
    box-shadow:0 4px 15px rgba(0,0,0,0.02);
    border:1px solid rgba(240,221,229,0.4);
}

.stat-card h3{
    font-size:13px;
    color:#8a6070;
    margin-bottom:10px;
    margin-top: 0;
    font-weight:600;
}

.stat-card h1{
    font-size:24px;
    color:#ff4f81;
    margin: 0;
}

.card-box{
    background:#ffffff;
    border-radius:20px;
    padding:30px;
    margin-top:25px;
    box-shadow:0 4px 15px rgba(0,0,0,0.02);
    border:1px solid rgba(240,221,229,0.4);
    page-break-inside: avoid;
}

.section-title{
    font-family:'Playfair Display',serif;
    font-size:18px;
    font-weight:700;
    color:#1a0a12;
    margin: 0;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    text-align:left;
    padding:15px 10px;
    color:#a08892;
    font-size:12px;
    text-transform:uppercase;
    letter-spacing:0.5px;
    border-bottom:2px solid #f0f0f0;
}

td{
    padding:15px 10px;
    border-bottom:1px solid #f5f5f5;
    font-size:14px;
    color:#444;
    vertical-align:middle;
}

tbody tr:hover{
    background-color:#fcfcfc;
}

.badge{
    padding:6px 12px;
    border-radius:8px;
    font-size:12px;
    font-weight:600;
    display:inline-block;
}

.lunas{ background:#eaffea; color:#2ecc71; }
.menunggu{ background:#fff5e6; color:#f39c12; }
.batal{ background:#fef2f2; color:#ef4444; }
.refund{ background:#e0f2fe; color:#0284c7; }

.pagination-bar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:16px;
    margin-top:24px;
    padding-top:18px;
    border-top:1px solid #f5e9ee;
    flex-wrap:wrap;
}

.pagination-left{
    display:flex;
    align-items:center;
    gap:16px;
    flex-wrap:wrap;
    font-size:13px;
    color:#8a6070;
}

.per-page-form{
    display:flex;
    align-items:center;
    gap:8px;
}

.per-page-select{
    appearance:none;
    -webkit-appearance:none;
    background-color:#fdf7f9;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%238a6070' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat:no-repeat;
    background-position:right 10px center;
    background-size:13px;
    border:1px solid #f0dde5;
    border-radius:8px;
    padding:6px 28px 6px 10px;
    font-size:13px;
    font-weight:600;
    font-family:'DM Sans',sans-serif;
    color:#1a0a12;
    cursor:pointer;
    outline:none;
}

.per-page-select:focus{
    border-color:#ff4f81;
}

.pagination {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.page-link {
    padding: 7px 12px;
    border-radius: 8px;
    background: #fdf2f6;
    color: #8a6070;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    border: 1px solid #f0dde5;
    transition: 0.2s;
}

.page-link:hover {
    background: #ffe3ec;
    color: #ff4f81;
}

.page-link.active {
    background: #ff4f81;
    color: #ffffff;
    border-color: #ff4f81;
}

.page-ellipsis {
    padding: 7px 6px;
    color: #8a6070;
    font-size: 13px;
}

@media (max-width: 1024px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media print {
    .sidebar,
    .btn-print-sub,
    .pagination-bar,
    .pagination {
        display: none !important;
    }

    body {
        background: white !important;
        color: black !important;
    }

    .main {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        height: auto !important;
        overflow: visible !important;
    }

    .card-box {
        box-shadow: none !important;
        border: none !important;
        padding: 20px 0 !important;
        margin-top: 20px !important;
        border-bottom: 1px dashed #ccc !important;
    }

    .stat-card {
        border: 1px solid #eee !important;
        box-shadow: none !important;
    }

    .topbar-modern {
        border-bottom: 3px double #1a0a12 !important;
        padding-bottom: 15px !important;
    }
}
</style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<div class="main">

    <div class="topbar-modern">
        <div class="header-text">
            <h1>Laporan Admin</h1>
            <p>Data penjualan Beautyland</p>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Produk</h3>
            <h1><?= (int)$produk['total_produk']; ?></h1>
        </div>

        <div class="stat-card">
            <h3>Total Pelanggan</h3>
            <h1><?= (int)$pelanggan['total_pelanggan']; ?></h1>
        </div>

        <div class="stat-card">
            <h3>Total Transaksi</h3>
            <h1><?= (int)$transaksi['total_transaksi']; ?></h1>
        </div>

        <div class="stat-card">
            <h3>Pendapatan</h3>
            <h1 style="color: #2ecc71;">
                Rp <?= number_format($grand_total, 0, ',', '.'); ?>
            </h1>
        </div>
    </div>

    <!-- LAPORAN KEUANGAN -->
    <div class="card-box" id="print-keuangan">
        <div class="section-header">
            <div class="section-title">Rincian Laporan Keuangan (Lunas)</div>
            <button class="btn-print-sub" onclick="printSpesifik('print-keuangan')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                <span>Cetak</span>
            </button>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode Pembayaran</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($keu = mysqli_fetch_assoc($laporan_keuangan)): ?>
                <tr>
                    <td><?= !empty($keu['tgl_transaksi']) ? date('d M Y', strtotime($keu['tgl_transaksi'])) : '-'; ?></td>
                    <td><?= htmlspecialchars((string)$keu['kode_pembayaran'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><strong>Rp <?= number_format((int)$keu['total_harga'], 0, ',', '.'); ?></strong></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr style="background:#fff8fb;">
                    <td colspan="2" style="text-align:right;"><strong>TOTAL PENDAPATAN:</strong></td>
                    <td><strong style="color:#ff4f81; font-size:16px;">Rp <?= number_format($grand_total, 0, ',', '.'); ?></strong></td>
                </tr>
            </tfoot>
        </table>
        <?php renderPaginationBar($page_keu, $total_pages_keu, $total_rows_keu, $per_page_keu, $offset_keu, 'page_keu', 'per_page_keu', 'data keuangan', 'print-keuangan', $per_page_options, $min_per_page, $max_per_page); ?>
    </div>

    <!-- LAPORAN TRANSAKSI -->
    <div class="card-box" id="print-transaksi">
        <div class="section-header">
            <div class="section-title">Laporan Transaksi</div>
            <button class="btn-print-sub" onclick="printSpesifik('print-transaksi')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                <span>Cetak</span>
            </button>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($t = mysqli_fetch_assoc($data_transaksi)):
                $st = strtolower((string)($t['status_pembayaran'] ?? ''));
                if ($st === 'lunas') {
                    $badge = 'lunas';
                } elseif ($st === 'refund') {
                    $badge = 'refund';
                } elseif ($st === 'batal' || $st === 'dibatalkan') {
                    $badge = 'batal';
                } else {
                    $badge = 'menunggu';
                }
            ?>
                <tr>
                    <td><strong>TRX-00<?= (int)$t['id_transaksi']; ?></strong></td>
                    <td><?= htmlspecialchars((string)$t['nama'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>Rp <?= number_format((int)$t['total_harga'], 0, ',', '.'); ?></td>
                    <td><span class="badge <?= $badge; ?>"><?= htmlspecialchars((string)$t['status_pembayaran'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php renderPaginationBar($page_trx, $total_pages_trx, $total_rows_trx, $per_page_trx, $offset_trx, 'page_trx', 'per_page_trx', 'transaksi', 'print-transaksi', $per_page_options, $min_per_page, $max_per_page); ?>
    </div>

    <!-- 5 PRODUK TERLARIS -->
    <div class="card-box" id="print-produk-terlaris">
        <div class="section-header">
            <div class="section-title">5 Produk Terlaris (Transaksi Lunas)</div>
            <button class="btn-print-sub" onclick="printSpesifik('print-produk-terlaris')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                <span>Cetak</span>
            </button>
        </div>

        <?php if (count($top_5_produk) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Peringkat</th>
                        <th>Produk</th>
                        <th>Jumlah Terjual</th>
                        <th>Total Pendapatan</th>
                        <th>Sisa Stok</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($top_5_produk as $idx => $top): ?>
                    <tr>
                        <td><strong>#<?= $idx + 1; ?></strong></td>
                        <td><?= htmlspecialchars($top['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="badge lunas"><?= $top['total_terjual']; ?> terjual</span></td>
                        <td><strong>Rp <?= number_format($top['total_pendapatan'], 0, ',', '.'); ?></strong></td>
                        <td><span class="badge menunggu"><?= $top['stok']; ?> tersedia</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color:#8a6070; font-size:14px; margin:0;">Belum ada produk terjual pada transaksi yang berstatus Lunas.</p>
        <?php endif; ?>
    </div>

    <!-- LAPORAN PRODUK -->
    <div class="card-box" id="print-produk">
        <div class="section-header">
            <div class="section-title">Laporan Produk</div>
            <button class="btn-print-sub" onclick="printSpesifik('print-produk')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                <span>Cetak</span>
            </button>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Stok Awal</th>
                    <th>Total Terjual</th>
                    <th>Sisa Stok</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($p = mysqli_fetch_assoc($produk_terlaris)): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$p['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= (int)$p['stok_awal']; ?> pcs</td>
                    <td><span class="badge lunas"><?= (int)$p['total_terjual']; ?> terjual</span></td>
                    <td><span class="badge menunggu"><?= (int)$p['sisa_stok']; ?> tersedia</span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php renderPaginationBar($page_prd, $total_pages_prd, $total_rows_prd, $per_page_prd, $offset_prd, 'page_prd', 'per_page_prd', 'produk', 'print-produk', $per_page_options, $min_per_page, $max_per_page); ?>
    </div>

</div>

<script>
function printSpesifik(idElemen) {
    var isiAsliHtml = document.body.innerHTML;
    var elemenCetak = document.getElementById(idElemen).innerHTML;

    document.body.innerHTML = `
        <div style="padding:30px; font-family:'DM Sans',sans-serif;">
            <h2 style="text-align:center; color:#1a0a12; font-family:'Playfair Display',serif; border-bottom:2px solid #ff4f81; padding-bottom:10px;">
                BEAUTYLAND - DOKUMEN LAPORAN RESMI
            </h2>
            ${elemenCetak}
        </div>
    `;

    window.print();

    document.body.innerHTML = isiAsliHtml;
    window.location.reload();
}
</script>

</body>
</html>
