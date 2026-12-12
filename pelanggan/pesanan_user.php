<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';
require_once __DIR__ . '/../includes/stock_reservation.php';
expire_stale_reservations($conn);

function formatMetodePembayaranUser(?string $metode, ?string $paymentType): string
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

$id_pelanggan = (int)$_SESSION['id_pelanggan'];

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
$params = [$id_pelanggan];
$types = "i";

if ($filter_status === 'menunggu') {
    $where_sql .= " AND (t.status_pembayaran LIKE '%menunggu%' OR t.status_pembayaran LIKE '%belum%' OR t.status_pembayaran IS NULL)";
} elseif ($filter_status === 'lunas') {
    $where_sql .= " AND t.status_pembayaran LIKE '%lunas%'";
} elseif ($filter_status === 'dibatalkan' || $filter_status === 'batal') {
    $where_sql .= " AND (t.status_pembayaran LIKE '%batal%' OR t.status_pembayaran LIKE '%dibatalkan%')";
}

if ($search !== '') {
    $where_sql .= " AND (CAST(t.id_transaksi AS CHAR) LIKE ? OR CONCAT('TRX-00', t.id_transaksi) LIKE ? OR t.metode_pembayaran LIKE ? OR t.kode_pembayaran LIKE ? OR p.nomor_resi LIKE ?)";
    $like_search = '%' . $search . '%';
    $params[] = $like_search;
    $params[] = $like_search;
    $params[] = $like_search;
    $params[] = $like_search;
    $params[] = $like_search;
    $types .= "sssss";
}

$count_sql = "
    SELECT COUNT(*) AS total
    FROM transaksi t
    LEFT JOIN pengiriman p ON t.id_transaksi = p.id_transaksi
    WHERE t.id_pelanggan = ?
    $where_sql
";
$stmt_count = $conn->prepare($count_sql);
$stmt_count->bind_param($types, ...$params);
$stmt_count->execute();
$total_rows = (int)($stmt_count->get_result()->fetch_assoc()['total'] ?? 0);

$total_pages = max(1, (int)ceil($total_rows / $per_page));
$page = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * $per_page;

$sql = "
    SELECT
        t.*,
        p.status_pengiriman,
        p.jasa_kirim,
        p.nomor_resi,
        p.alamat_tujuan,
        p.tujuan_lokasi,
        p.tanggal_kirim
    FROM transaksi t
    LEFT JOIN pengiriman p ON t.id_transaksi = p.id_transaksi
    WHERE t.id_pelanggan = ?
    $where_sql
    ORDER BY t.tgl_transaksi DESC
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

function buildUserPesananUrl(array $overrides, string $filter_status, string $search, int $per_page, int $page): string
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
    return 'pesanan_user.php?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesanan Saya - Beautyland</title>
  
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css">

  <style>
    body { font-family: 'DM Sans', sans-serif; background-color: #fbf6f8; display: flex; margin: 0; }
    .main { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; box-sizing: border-box; }
    .topbar-modern {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 28px;
      gap: 20px;
      flex-wrap: wrap;
    }
    .header-text h1 { font-family: 'Playfair Display', serif; font-size: 28px; color: #1a0a12; margin: 0 0 6px 0; }
    .header-text p { color: #8a6070; font-size: 14px; margin: 0; }

    .topbar-actions {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .filter-form {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .filter-label {
      font-size: 13px;
      font-weight: 600;
      color: #8a6070;
    }
    .filter-select {
      appearance: none;
      -webkit-appearance: none;
      background-color: #ffffff;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%238a6070' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 14px center;
      background-size: 15px;
      border: 1px solid rgba(240, 221, 229, 0.85);
      border-radius: 14px;
      padding: 12px 40px 12px 16px;
      font-size: 14px;
      font-weight: 600;
      font-family: 'DM Sans', sans-serif;
      color: #1a0a12;
      cursor: pointer;
      outline: none;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
      transition: border-color 0.2s, box-shadow 0.2s;
      min-width: 210px;
    }
    .filter-select:hover,
    .filter-select:focus {
      border-color: #ff4f81;
      box-shadow: 0 4px 15px rgba(255, 79, 129, 0.12);
    }

    .search-form {
      display: flex;
      align-items: center;
      background: white;
      border-radius: 14px;
      padding: 5px 6px;
      width: 300px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
      border: 1px solid rgba(240, 221, 229, 0.85);
    }
    .search-form input {
      flex: 1;
      border: none;
      outline: none;
      padding: 9px 12px;
      font-size: 14px;
      background: transparent;
      font-family: 'DM Sans', sans-serif;
      color: #1a0a12;
    }
    .search-form button {
      width: 38px;
      height: 38px;
      border: none;
      border-radius: 10px;
      background: #ff4f81;
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: 0.2s;
      flex-shrink: 0;
    }
    .search-form button:hover {
      background: #e63e6f;
    }

    .card-box {
      background: white;
      border-radius: 22px;
      padding: 28px 32px;
      box-shadow: 0 6px 24px rgba(26, 10, 18, 0.03);
      border: 1px solid rgba(240, 221, 229, 0.65);
    }

    .table-responsive {
      width: 100%;
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }
    thead th {
      text-align: left;
      padding: 14px 16px;
      background: #fdf7f9;
      color: #8a6070;
      font-size: 11.5px;
      font-weight: 700;
      letter-spacing: 0.6px;
      text-transform: uppercase;
      border-bottom: 1px solid #f0dde5;
    }
    thead th:first-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
    thead th:last-child { border-top-right-radius: 12px; border-bottom-right-radius: 12px; }

    td {
      font-size: 14px;
      color: #444;
      vertical-align: middle;
    }

    .order-main-row td {
      padding: 24px 16px 14px 16px;
    }
    .order-main-row:first-child td {
      padding-top: 22px;
    }

    .order-id-code {
      color: #1a0a12;
      font-weight: 700;
      font-size: 14.5px;
      display: block;
    }
    .order-id-sub {
      font-size: 12px;
      color: #8a6070;
      margin-top: 4px;
    }
    .order-total {
      font-weight: 700;
      color: #ff4f81;
      font-size: 15px;
      white-space: nowrap;
    }

    .shipping-subrow td {
      padding: 4px 16px 26px 16px;
      border-bottom: 1px solid #f0e2e8;
    }
    tbody tr.shipping-subrow:last-child td {
      border-bottom: none;
      padding-bottom: 8px;
    }

    .shipping-strip {
      background: #fff9fb;
      border: 1px solid #f4e1e9;
      border-radius: 16px;
      padding: 18px 22px;
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 16px 22px;
      font-size: 13px;
    }

    .shipping-strip-item span {
      display: block;
      font-size: 11px;
      color: #8a6070;
      text-transform: uppercase;
      letter-spacing: 0.45px;
      margin-bottom: 5px;
    }

    .shipping-strip-item strong {
      color: #1a0a12;
      font-weight: 600;
      word-break: break-word;
      line-height: 1.45;
    }

    .shipping-strip-address {
      grid-column: 1 / -1;
      padding-top: 12px;
      border-top: 1px dashed #eed8e2;
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
    }

    .badge-status {
      padding: 7px 13px;
      border-radius: 10px;
      font-size: 12px;
      font-weight: 600;
      display: inline-block;
      letter-spacing: 0.2px;
    }

    .status-menunggu { background: #fff5e6; color: #d97706; }
    .status-lunas { background: #e8fbf0; color: #16a34a; }
    .status-batal { background: #fef2f2; color: #dc2626; }
    .status-refund { background: #e0f2fe; color: #0284c7; }

    .status-inline-actions {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }

    .btn-action-pay {
      display: inline-block;
      background: #ff4f81;
      color: white;
      padding: 7px 14px;
      border-radius: 9px;
      font-size: 12px;
      font-weight: 600;
      text-decoration: none;
      transition: 0.2s;
    }
    .btn-action-pay:hover {
      background: #e63e6f;
    }
    .btn-action-cancel {
      display: inline-block;
      background: #fff;
      color: #ef4444;
      border: 1px solid #fca5a5;
      padding: 6px 12px;
      border-radius: 9px;
      font-size: 12px;
      font-weight: 500;
      cursor: pointer;
      transition: 0.2s;
    }
    .btn-action-cancel:hover {
      background: #fef2f2;
    }
    .alert-banner {
      padding: 14px 18px;
      border-radius: 12px;
      margin-bottom: 25px;
      font-size: 14px;
      font-weight: 500;
    }
    .alert-success { background: #def7ec; color: #03543f; border: 1px solid #bcf0da; }
    .alert-warning { background: #fef08a; color: #713f12; border: 1px solid #fde047; }
    .alert-danger { background: #fde8e8; color: #9b1c1c; border: 1px solid #f8b4b4; }

    .pagination-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      margin-top: 24px;
      padding-top: 18px;
      border-top: 1px solid #f5e9ee;
      flex-wrap: wrap;
    }
    .pagination-left {
      display: flex;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      font-size: 13px;
      color: #8a6070;
    }
    .per-page-form {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .per-page-select {
      appearance: none;
      -webkit-appearance: none;
      background-color: #fdf7f9;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%238a6070' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 10px center;
      background-size: 13px;
      border: 1px solid #f0dde5;
      border-radius: 8px;
      padding: 6px 28px 6px 10px;
      font-size: 13px;
      font-weight: 600;
      font-family: 'DM Sans', sans-serif;
      color: #1a0a12;
      cursor: pointer;
      outline: none;
    }
    .per-page-select:focus {
      border-color: #ff4f81;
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

    @media (max-width: 900px) {
      .shipping-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
  </style>
</head>
<body>

  <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

  <div class="main">
    <div class="topbar-modern">
      <div class="header-text">
        <h1>Pesanan Saya</h1>
        <p>Pantau status transaksi, pembayaran, dan pengiriman pesanan kamu di sini</p>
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
          </select>
        </form>

        <form method="GET" class="search-form">
          <?php if ($filter_status !== ''): ?>
            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter_status, ENT_QUOTES, 'UTF-8'); ?>">
          <?php endif; ?>
          <input type="hidden" name="per_page" value="<?= $per_page; ?>">
          <input type="text" name="search" placeholder="Cari ID transaksi / resi..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
          <button type="submit" aria-label="Cari pesanan">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </button>
        </form>
      </div>
    </div>

    <?php if (isset($_GET['status'])): ?>
      <?php if ($_GET['status'] === 'success'): ?>
        <div class="alert-banner alert-success">
          Pembayaran Anda telah berhasil diterima! Pesanan Anda akan segera diproses oleh admin.
        </div>
      <?php elseif ($_GET['status'] === 'pending'): ?>
        <div class="alert-banner alert-warning">
          Pembayaran sedang diproses oleh sistem Midtrans. Silakan selesaikan pembayaran sesuai petunjuk pada channel pembayaran yang Anda pilih.
        </div>
      <?php elseif ($_GET['status'] === 'cancelled'): ?>
        <div class="alert-banner alert-danger">
          Pesanan telah dibatalkan dan stok produk telah dikembalikan.
        </div>
      <?php elseif ($_GET['status'] === 'error'): ?>
        <div class="alert-banner alert-danger">
          Terjadi kendala saat pembayaran. Anda dapat mencoba melakukan pembayaran kembali melalui tombol di bawah.
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="card-box">
      <div class="table-responsive">
      <table>
        <thead>
          <tr>
            <th>ID Pesanan</th>
            <th>Tanggal Pembelian</th>
            <th>Metode Pembayaran</th>
            <th>Total Tagihan</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($query->num_rows > 0): ?>
            <?php while ($row = $query->fetch_assoc()):
              $status = !empty($row['status_pembayaran'])
                  ? strtolower($row['status_pembayaran'])
                  : 'belum bayar';

              if (strpos($status, 'lunas') !== false) {
                  $badge = 'status-lunas';
              } elseif (strpos($status, 'batal') !== false) {
                  $badge = 'status-batal';
              } elseif (strpos($status, 'refund') !== false) {
                  $badge = 'status-refund';
              } else {
                  $badge = 'status-menunggu';
              }

              $tanggal = !empty($row['tgl_transaksi'])
                  ? date('d M Y', strtotime($row['tgl_transaksi']))
                  : '-';

              $is_expired = (!empty($row['snap_expires_at']) && strtotime((string)$row['snap_expires_at']) <= time());
              $is_waiting = (strpos($status, 'menunggu') !== false || strpos($status, 'belum') !== false);
              $metode_label = formatMetodePembayaranUser($row['metode_pembayaran'] ?? null, $row['midtrans_payment_type'] ?? null);

              $status_kirim = trim((string)($row['status_pengiriman'] ?? ''));
              $jasa_kirim   = trim((string)($row['jasa_kirim'] ?? ''));
              $nomor_resi   = trim((string)($row['nomor_resi'] ?? ''));
              $tujuan_lok   = trim((string)($row['tujuan_lokasi'] ?? ''));
              $alamat_tuj   = trim((string)($row['alamat_tujuan'] ?? ''));
              $tgl_kirim    = !empty($row['tanggal_kirim']) ? date('d M Y', strtotime($row['tanggal_kirim'])) : '-';
            ?>
            <tr class="order-main-row">
              <td>
                <strong class="order-id-code">TRX-00<?= (int)$row['id_transaksi']; ?></strong>
                <?php if (!empty($row['kode_pembayaran'])): ?>
                  <div class="order-id-sub"><?= htmlspecialchars((string)$row['kode_pembayaran'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($tanggal, ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?= htmlspecialchars($metode_label, ENT_QUOTES, 'UTF-8'); ?></td>
              <td class="order-total">Rp <?= number_format((int)$row['total_harga'], 0, ',', '.'); ?></td>
              <td>
                <div class="status-inline-actions">
                  <span class="badge-status <?= $badge; ?>"><?= htmlspecialchars((string)($row['status_pembayaran'] ?? 'Belum Bayar'), ENT_QUOTES, 'UTF-8'); ?></span>
                  <?php if ($is_waiting): ?>
                    <?php if ($is_expired): ?>
                      <span style="color:#ef4444; font-size:12px; font-weight:600;">Kedaluwarsa</span>
                    <?php else: ?>
                      <a href="pembayaran.php?id=<?= (int)$row['id_transaksi']; ?>" class="btn-action-pay">Bayar Sekarang</a>
                      <form action="proses_pembayaran.php" method="POST" style="display:inline;" onsubmit="return confirm('Yakin membatalkan transaksi ini? Stok yang direservasi akan dilepaskan.');">
                        <input type="hidden" name="id_transaksi" value="<?= (int)$row['id_transaksi']; ?>">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="redirect_to" value="pesanan_user.php?status=cancelled">
                        <button type="submit" class="btn-action-cancel">Batal</button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <tr class="shipping-subrow">
              <td colspan="5">
                <div class="shipping-strip">
                  <div class="shipping-strip-item">
                    <span>Status Pengiriman</span>
                    <strong><?= htmlspecialchars($status_kirim !== '' ? $status_kirim : 'Belum Diproses', ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="shipping-strip-item">
                    <span>Jasa Kirim</span>
                    <strong><?= htmlspecialchars($jasa_kirim !== '' ? $jasa_kirim : '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="shipping-strip-item">
                    <span>Nomor Resi</span>
                    <strong><?= htmlspecialchars($nomor_resi !== '' ? $nomor_resi : '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="shipping-strip-item">
                    <span>Kecamatan / Kota</span>
                    <strong><?= htmlspecialchars($tujuan_lok !== '' ? $tujuan_lok : '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="shipping-strip-item">
                    <span>Tanggal Kirim</span>
                    <strong><?= htmlspecialchars($tgl_kirim, ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>
                  <div class="shipping-strip-address">
                    <div class="shipping-strip-item" style="flex:1;">
                      <span>Alamat Pengiriman</span>
                      <strong><?= htmlspecialchars($alamat_tuj !== '' ? $alamat_tuj : '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <?php $pesan_kosong = ($filter_status !== '' || $search !== '') ? 'Tidak ada pesanan yang sesuai filter pencarian.' : 'Kamu belum pernah melakukan pesanan.'; ?>
            <tr>
              <td colspan="5" style="text-align:center; padding:40px; color:#888;">
                <?= htmlspecialchars($pesan_kosong, ENT_QUOTES, 'UTF-8'); ?>
                <br><br>
                <a href="<?= BASE_URL ?>/pelanggan/produk_user.php" style="color:#ff4f81; text-decoration:none; font-weight:600;">Mulai Belanja</a>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      </div>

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
            <a class="page-link" href="<?= htmlspecialchars(buildUserPesananUrl(['page' => $page - 1], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8'); ?>">&laquo; Sebelumnya</a>
          <?php endif; ?>

          <?php
          $window = 2;
          $start_page = max(1, $page - $window);
          $end_page = min($total_pages, $page + $window);

          if ($start_page > 1) {
              echo '<a class="page-link" href="' . htmlspecialchars(buildUserPesananUrl(['page' => 1], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8') . '">1</a>';
              if ($start_page > 2) {
                  echo '<span class="page-ellipsis">...</span>';
              }
          }

          for ($i = $start_page; $i <= $end_page; $i++) {
              $active = $i === $page ? ' active' : '';
              echo '<a class="page-link' . $active . '" href="' . htmlspecialchars(buildUserPesananUrl(['page' => $i], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
          }

          if ($end_page < $total_pages) {
              if ($end_page < $total_pages - 1) {
                  echo '<span class="page-ellipsis">...</span>';
              }
              echo '<a class="page-link" href="' . htmlspecialchars(buildUserPesananUrl(['page' => $total_pages], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8') . '">' . $total_pages . '</a>';
          }
          ?>

          <?php if ($page < $total_pages): ?>
            <a class="page-link" href="<?= htmlspecialchars(buildUserPesananUrl(['page' => $page + 1], $filter_status, $search, $per_page, $page), ENT_QUOTES, 'UTF-8'); ?>">Berikutnya &raquo;</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</body>
</html>
