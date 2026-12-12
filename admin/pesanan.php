<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';
require_once __DIR__ . '/../includes/stock_reservation.php';
expire_stale_reservations($conn);

function formatMetodePembayaran(?string $metode, ?string $paymentType): string
{
    $type = strtolower(trim((string)$paymentType));
    $map = [
        'qris'          => 'QRIS',
        'gopay'         => 'GoPay',
        'shopeepay'     => 'ShopeePay',
        'dana'          => 'DANA',
        'ovo'           => 'OVO',
        'bank_transfer' => 'Bank VA',
        'echannel'      => 'Mandiri Bill',
        'permata'       => 'Permata VA',
        'bca_va'        => 'BCA VA',
        'bni_va'        => 'BNI VA',
        'bri_va'        => 'BRI VA',
        'cimb_va'       => 'CIMB VA',
        'cstore'        => 'Convenience Store',
        'credit_card'   => 'Kartu Kredit',
        'akulaku'       => 'Akulaku',
        'kredivo'       => 'Kredivo',
    ];
    if ($type !== '') {
        return $map[$type] ?? strtoupper(str_replace('_', ' ', $type));
    }
    $m = trim((string)$metode);
    return $m !== '' ? $m : 'Midtrans';
}

$filter_status = trim((string)($_GET['filter'] ?? ''));
$search = trim((string)($_GET['search'] ?? ''));

$min_per_page = 5;
$max_per_page = 100;
$default_per_page = 10;
$per_page_options = [5, 10, 25, 50, 100];
$per_page_raw = isset($_GET['per_page']) ? (int)$_GET['per_page'] : $default_per_page;
$per_page = max($min_per_page, min($max_per_page, $per_page_raw));
if (!in_array($per_page, $per_page_options, true)) {
    $per_page_options[] = $per_page;
    sort($per_page_options);
}

$where_sql = "";
$params = [];
$types = "";

if ($filter_status === 'menunggu') {
    $where_sql .= " AND (t.status_pembayaran LIKE '%menunggu%' OR t.status_pembayaran LIKE '%belum%' OR t.status_pembayaran IS NULL)";
} elseif ($filter_status === 'lunas') {
    $where_sql .= " AND LOWER(t.status_pembayaran) = 'lunas'";
} elseif ($filter_status === 'dibatalkan' || $filter_status === 'batal') {
    $where_sql .= " AND (LOWER(t.status_pembayaran) LIKE '%batal%')";
} elseif ($filter_status === 'refund') {
    $where_sql .= " AND LOWER(t.status_pembayaran) = 'refund'";
}

if ($search !== '') {
    $where_sql .= " AND (
        p.nama LIKE ?
        OR CONCAT('TRX-00', t.id_transaksi) LIKE ?
        OR CAST(t.id_transaksi AS CHAR) LIKE ?
        OR t.kode_pembayaran LIKE ?
        OR t.status_pembayaran LIKE ?
    )";
    $like_search = '%' . $search . '%';
    $params = [$like_search, $like_search, $like_search, $like_search, $like_search];
    $types = "sssss";
}

$count_sql = "
    SELECT COUNT(*) AS total
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    WHERE 1=1
    $where_sql
";
$stmt_count = $conn->prepare($count_sql);
if ($types !== "") {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_rows = (int)($stmt_count->get_result()->fetch_assoc()['total'] ?? 0);

$total_pages = max(1, (int)ceil($total_rows / $per_page));
$page = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * $per_page;

$sql = "
    SELECT
        t.*,
        p.nama,
        p.no_hp
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    WHERE 1=1
    $where_sql
    ORDER BY t.id_transaksi DESC
    LIMIT ? OFFSET ?
";

$data_params = $params;
$data_params[] = $per_page;
$data_params[] = $offset;
$data_types = $types . "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($data_types, ...$data_params);
$stmt->execute();
$query = $stmt->get_result();

function buildAdminPesananUrl(array $overrides, string $filter_status, string $search, int $per_page, int $page): string
{
    $params = [];
    if ($filter_status !== '') {
        $params['filter'] = $filter_status;
    }
    if ($search !== '') {
        $params['search'] = $search;
    }
    $params['per_page'] = $per_page;
    $params['page'] = $page;

    foreach ($overrides as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return 'pesanan.php?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesanan Masuk - Beautyland</title>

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

.topbar-actions{
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}

.filter-form{
    display:flex;
    align-items:center;
    gap:10px;
}

.filter-label{
    font-size:13px;
    font-weight:600;
    color:#8a6070;
}

.filter-select{
    appearance:none;
    -webkit-appearance:none;
    background-color:#ffffff;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%238a6070' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat:no-repeat;
    background-position:right 14px center;
    background-size:15px;
    border:1px solid rgba(240,221,229,0.85);
    border-radius:14px;
    padding:12px 40px 12px 16px;
    font-size:14px;
    font-weight:600;
    font-family:'DM Sans',sans-serif;
    color:#1a0a12;
    cursor:pointer;
    outline:none;
    box-shadow:0 4px 15px rgba(0,0,0,0.04);
    transition:border-color 0.2s, box-shadow 0.2s;
    min-width:210px;
}

.filter-select:hover,
.filter-select:focus{
    border-color:#ff4f81;
    box-shadow:0 4px 15px rgba(255,79,129,0.12);
}

.search-form{
    display:flex;
    align-items:center;
    background:white;
    border-radius:14px;
    padding:5px 6px;
    width:320px;
    box-shadow:0 4px 15px rgba(0,0,0,0.04);
    border:1px solid rgba(240,221,229,0.85);
}

.search-form input{
    flex:1;
    border:none;
    outline:none;
    padding:9px 12px;
    font-size:14px;
    background:transparent;
    font-family:'DM Sans',sans-serif;
    color:#1a0a12;
}

.search-form button{
    width:38px;
    height:38px;
    border:none;
    border-radius:10px;
    background:#ff4f81;
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    transition:0.2s;
    flex-shrink:0;
}

.search-form button:hover{
    background:#e63e6d;
}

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

.pagination{
    display:flex;
    justify-content:flex-end;
    align-items:center;
    gap:6px;
    flex-wrap:wrap;
}

.page-link{
    padding:7px 12px;
    border-radius:8px;
    background:#fdf2f6;
    color:#8a6070;
    text-decoration:none;
    font-size:13px;
    font-weight:600;
    border:1px solid #f0dde5;
    transition:0.2s;
}

.page-link:hover{
    background:#ffe3ec;
    color:#ff4f81;
}

.page-link.active{
    background:#ff4f81;
    color:#ffffff;
    border-color:#ff4f81;
}

.page-ellipsis{
    padding:7px 6px;
    color:#8a6070;
    font-size:13px;
}

.card-box{
    background:#ffffff;
    border-radius:20px;
    padding:30px;
    box-shadow:0 4px 15px rgba(0,0,0,0.02);
    border:1px solid rgba(240,221,229,0.4);
}

.card-header{
    margin-bottom:20px;
}

.card-header h3{
    font-family:'Playfair Display',serif;
    font-size:18px;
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

.badge-status{
    padding:6px 12px;
    border-radius:8px;
    font-size:12px;
    font-weight:600;
    display:inline-block;
}

.status-belum{
    background:#fff5e6;
    color:#f39c12;
}

.status-lunas{
    background:#eaffea;
    color:#2ecc71;
}

.status-batal{
    background:#fef2f2;
    color:#ef4444;
}

.status-refund{
    background:#e0f2fe;
    color:#0284c7;
}
</style>
</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<div class="main">

    <div class="topbar-modern">
        <div class="header-text">
            <h1>Pesanan Masuk</h1>
            <p>Pantau semua transaksi pelanggan Beautyland</p>
        </div>

        <div class="topbar-actions">
            <form method="GET" class="filter-form">
                <?php if ($search !== ''): ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <input type="hidden" name="per_page" value="<?= $per_page; ?>">
                <label for="filterStatus" class="filter-label">Status</label>
                <select id="filterStatus" name="filter" class="filter-select" onchange="this.form.submit()">
                    <option value="" <?= $filter_status === '' ? 'selected' : '' ?>>Semua Pesanan</option>
                    <option value="menunggu" <?= $filter_status === 'menunggu' ? 'selected' : '' ?>>Menunggu Pembayaran</option>
                    <option value="lunas" <?= $filter_status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                    <option value="dibatalkan" <?= ($filter_status === 'dibatalkan' || $filter_status === 'batal') ? 'selected' : '' ?>>Dibatalkan</option>
                    <option value="refund" <?= $filter_status === 'refund' ? 'selected' : '' ?>>Refund</option>
                </select>
            </form>

            <form method="GET" class="search-form">
                <?php if ($filter_status !== ''): ?>
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter_status, ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <input type="hidden" name="per_page" value="<?= $per_page; ?>">
                <input
                    type="text"
                    name="search"
                    placeholder="Cari ID transaksi / nama pelanggan..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" aria-label="Cari transaksi">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>
        </div>
    </div>

    <div class="card-box">
        <div class="card-header">
            <h3>Riwayat Transaksi</h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th width="14%">ID Transaksi</th>
                    <th width="18%">Tanggal</th>
                    <th width="26%">Nama Pelanggan</th>
                    <th width="14%">Metode</th>
                    <th width="15%">Total Tagihan</th>
                    <th width="13%">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($query->num_rows > 0): ?>
                <?php while ($row = $query->fetch_assoc()):
                    $status_pembayaran = strtolower((string)($row['status_pembayaran'] ?? ''));
                    if ($status_pembayaran === 'lunas') {
                        $badge_class = 'status-lunas';
                    } elseif ($status_pembayaran === 'batal' || $status_pembayaran === 'dibatalkan') {
                        $badge_class = 'status-batal';
                    } elseif ($status_pembayaran === 'refund') {
                        $badge_class = 'status-refund';
                    } else {
                        $badge_class = 'status-belum';
                    }

                    $tanggal = !empty($row['tgl_transaksi'])
                        ? date('d M Y, H:i', strtotime($row['tgl_transaksi']))
                        : '-';
                    $metode_label = formatMetodePembayaran($row['metode_pembayaran'] ?? null, $row['midtrans_payment_type'] ?? null);
                ?>
                <tr>
                    <td>
                        <strong style="color:#1a0a12;">TRX-00<?= (int)$row['id_transaksi']; ?></strong>
                        <?php if (!empty($row['kode_pembayaran'])): ?>
                            <div style="font-size:12px; color:#8a6070;"><?= htmlspecialchars((string)$row['kode_pembayaran'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($tanggal, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <span style="display:block; font-weight:600; color:#1a0a12;">
                            <?= htmlspecialchars((string)$row['nama'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <span style="font-size:12px; color:#888;">
                            <?= htmlspecialchars((string)$row['no_hp'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($metode_label, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="font-weight:600; color:#ff4f81;">
                        Rp <?= number_format((int)$row['total_harga'], 0, ',', '.'); ?>
                    </td>
                    <td>
                        <span class="badge-status <?= $badge_class; ?>">
                            <?= htmlspecialchars((string)($row['status_pembayaran'] ?? 'Belum Bayar'), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; color:#888; padding:30px;">
                        Data transaksi tidak ditemukan.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

        <?php
        $start_item = $total_rows > 0 ? $offset + 1 : 0;
        $end_item = $total_rows > 0 ? min($offset + $per_page, $total_rows) : 0;
        ?>
        <div class="pagination-bar">
            <div class="pagination-left">
                <span>Menampilkan <strong><?= $start_item; ?>–<?= $end_item; ?></strong> dari <strong><?= $total_rows; ?></strong> pesanan</span>
                <form method="GET" class="per-page-form">
                    <?php if ($filter_status !== ''): ?>
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter_status, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endif; ?>
                    <?php if ($search !== ''): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endif; ?>
                    <label for="perPageSelect">Tampilkan</label>
                    <select id="perPageSelect" name="per_page" class="per-page-select" onchange="this.form.submit()">
                        <?php foreach ($per_page_options as $opt): ?>
                            <option value="<?= $opt; ?>" <?= $per_page === $opt ? 'selected' : ''; ?>><?= $opt; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span>per halaman (min <?= $min_per_page; ?>, maks <?= $max_per_page; ?>)</span>
                </form>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a class="page-link" href="<?= htmlspecialchars(buildAdminPesananUrl(['page' => $page - 1], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8'); ?>">&laquo; Sebelumnya</a>
                <?php endif; ?>

                <?php
                $window = 2;
                $start_page = max(1, $page - $window);
                $end_page = min($total_pages, $page + $window);

                if ($start_page > 1) {
                    echo '<a class="page-link" href="' . htmlspecialchars(buildAdminPesananUrl(['page' => 1], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8') . '">1</a>';
                    if ($start_page > 2) {
                        echo '<span class="page-ellipsis">...</span>';
                    }
                }

                for ($i = $start_page; $i <= $end_page; $i++) {
                    $active = $i === $page ? ' active' : '';
                    echo '<a class="page-link' . $active . '" href="' . htmlspecialchars(buildAdminPesananUrl(['page' => $i], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
                }

                if ($end_page < $total_pages) {
                    if ($end_page < $total_pages - 1) {
                        echo '<span class="page-ellipsis">...</span>';
                    }
                    echo '<a class="page-link" href="' . htmlspecialchars(buildAdminPesananUrl(['page' => $total_pages], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8') . '">' . $total_pages . '</a>';
                }
                ?>

                <?php if ($page < $total_pages): ?>
                    <a class="page-link" href="<?= htmlspecialchars(buildAdminPesananUrl(['page' => $page + 1], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8'); ?>">Berikutnya &raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
