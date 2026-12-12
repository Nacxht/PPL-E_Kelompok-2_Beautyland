<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';

if(isset($_POST['simpan'])){
    $id_pengiriman      = (int)($_POST['id_pengiriman'] ?? 0);
    $nomor_resi         = trim((string)($_POST['nomor_resi'] ?? ''));
    $status_pengiriman  = trim((string)($_POST['status_pengiriman'] ?? ''));

    $stmt_cek = $conn->prepare("
        SELECT p.status_pengiriman, t.status_pembayaran 
        FROM pengiriman p 
        JOIN transaksi t ON p.id_transaksi = t.id_transaksi 
        WHERE p.id_pengiriman = ?
    ");
    if ($stmt_cek) {
        $stmt_cek->bind_param("i", $id_pengiriman);
        $stmt_cek->execute();
        $data_cek = $stmt_cek->get_result()->fetch_assoc();
        $stmt_cek->close();

        if ($data_cek) {
            $pay_status = strtolower((string)($data_cek['status_pembayaran'] ?? ''));
            if ($pay_status !== 'lunas') {
                echo "<script>alert('Pengiriman hanya dapat diproses untuk pesanan yang telah lunas.'); window.location='pengiriman.php';</script>";
                exit;
            }

            if ($data_cek['status_pengiriman'] !== 'Selesai') {
                $stmt_up = $conn->prepare("
                    UPDATE pengiriman
                    SET nomor_resi = ?,
                        status_pengiriman = ?,
                        tanggal_kirim = CASE
                            WHEN ? IN ('Dikirim', 'Selesai') AND tanggal_kirim IS NULL THEN NOW()
                            ELSE tanggal_kirim
                        END
                    WHERE id_pengiriman = ?
                ");
                if ($stmt_up) {
                    $stmt_up->bind_param("sssi", $nomor_resi, $status_pengiriman, $status_pengiriman, $id_pengiriman);
                    $stmt_up->execute();
                    $stmt_up->close();
                }
            }
        }
    }

    header("Location: pengiriman.php");
    exit;
}

$data = mysqli_query($conn, "
    SELECT p.*, t.kode_pembayaran, t.total_harga, t.status_pembayaran, pl.nama
    FROM pengiriman p
    JOIN transaksi t ON p.id_transaksi = t.id_transaksi
    JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
    ORDER BY p.id_pengiriman DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengiriman - Beautyland</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">
    <style>
        .card{ border-radius:18px; padding:26px; margin-bottom:22px; }
        .card-top{ display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid var(--divider-line); }
        .order-code{ font-family:var(--font-body); font-size:16px; font-weight:700; color:var(--text-main); letter-spacing:0.02em; }
        .status-badge{ padding:5px 13px; border-radius:999px; font-family:var(--font-body); font-size:12px; font-weight:600; background:var(--primary-soft-bg); color:var(--brand-primary); border:1px solid var(--border-rose); }
        .info-box{ display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px; }
        .info-item{ background:var(--surface-soft); border:1px solid var(--divider-line); padding:13px 16px; border-radius:12px; }
        .info-item span{ display:block; font-family:var(--font-body); font-size:12px; color:var(--text-muted); margin-bottom:4px; }
        .info-item strong{ color:var(--text-main); font-size:14px; }
        .form-grid{ display:grid; grid-template-columns:repeat(3,1fr); gap:16px; }
        .input-group label{ display:block; margin-bottom:6px; font-family:var(--font-body); font-size:13px; font-weight:600; color:var(--text-main); }
        .input-group input, .input-group select{ width:100%; padding:11px 14px; border-radius:12px; border:1px solid var(--input-border); background:var(--surface-soft); outline:none; font-family:var(--font-body); font-size:14px; color:var(--text-main); }
        .input-group select:focus{ border-color:var(--brand-primary); background:var(--surface-pure); }
        .btn-simpan{ width:100%; margin-top:20px; padding:13px; border-radius:999px; font-size:14.5px; font-weight:600; cursor:pointer; }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<div class="main">
    <div class="topbar-modern">
        <div class="header-text">
            <h1>Data Pengiriman</h1>
            <p>Kelola pengiriman pesanan pelanggan</p>
        </div>
    </div>

    <?php if(mysqli_num_rows($data) > 0): ?>
        <?php while($row = mysqli_fetch_assoc($data)): 
            $is_selesai   = ($row['status_pengiriman'] == 'Selesai');
            $pay_status   = strtolower((string)($row['status_pembayaran'] ?? ''));
            $is_lunas     = ($pay_status === 'lunas');
            $is_blocked   = !$is_lunas;
            $is_disabled  = ($is_selesai || $is_blocked);
            $resi_otomatis = !empty($row['nomor_resi']) ? $row['nomor_resi'] : 'BL-131' . str_pad((string)$row['id_pengiriman'], 5, '0', STR_PAD_LEFT);
        ?>
        <div class="card">
            <div class="card-top">
                <div class="order-code">ORDER <?= $row['kode_pembayaran']; ?></div>
                <div style="display:flex; gap:10px; align-items:center;">
                    <?php if ($is_blocked): ?>
                        <span class="status-badge" style="background:#fee2e2; color:#dc2626;">Pesanan <?= htmlspecialchars((string)$row['status_pembayaran']); ?></span>
                    <?php endif; ?>
                    <div class="status-badge"><?= $row['status_pengiriman']; ?></div>
                </div>
            </div>

            <div class="info-box">
                <div class="info-item"><span>Nama Pelanggan</span><strong><?= htmlspecialchars((string)$row['nama'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div class="info-item"><span>Total Belanja</span><strong>Rp <?= number_format($row['total_harga'],0,',','.'); ?></strong></div>
                <div class="info-item"><span>Kecamatan / Kota Tujuan</span><strong><?= htmlspecialchars(trim((string)($row['tujuan_lokasi'] ?? '')) !== '' ? (string)$row['tujuan_lokasi'] : '-', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div class="info-item"><span>Alamat Tujuan</span><strong><?= htmlspecialchars((string)($row['alamat_tujuan'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
            </div>

            <form method="POST">
                <input type="hidden" name="id_pengiriman" value="<?= $row['id_pengiriman']; ?>">
                <div class="form-grid">
                    <div class="input-group">
                        <label>Jasa Kirim (Pilihan Pelanggan)</label>
                        <?php $kurir_tercatat = trim((string)($row['jasa_kirim'] ?? '')); ?>
                        <input type="text" value="<?= htmlspecialchars($kurir_tercatat !== '' ? $kurir_tercatat : '-', ENT_QUOTES, 'UTF-8'); ?>" readonly style="background:#f9f9f9; cursor:not-allowed;">
                    </div>

                    <div class="input-group">
                        <label>Nomor Resi</label>
                        <input type="text" name="nomor_resi" value="<?= $resi_otomatis; ?>" readonly style="background:#f9f9f9; cursor:not-allowed;">
                    </div>

                    <div class="input-group">
                        <label>Status Pengiriman</label>
                        <select name="status_pengiriman" <?= $is_disabled ? 'disabled' : ''; ?>>
                            <option value="Belum Diproses" <?= $row['status_pengiriman'] == 'Belum Diproses' ? 'selected' : ''; ?>>Belum Diproses</option>
                            <option value="Diproses" <?= $row['status_pengiriman'] == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="Dikirim" <?= $row['status_pengiriman'] == 'Dikirim' ? 'selected' : ''; ?>>Dikirim</option>
                            <option value="Selesai" <?= $row['status_pengiriman'] == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                        </select>
                    </div>
                </div>
                
                <?php if ($is_blocked): ?>
                    <button type="button" class="btn-simpan" style="background:#f3f4f6; color:#9ca3af; cursor:not-allowed;" disabled>Pesanan <?= htmlspecialchars((string)$row['status_pembayaran']); ?> (Pengiriman Dinonaktifkan)</button>
                <?php elseif (!$is_selesai): ?>
                    <button type="submit" name="simpan" class="btn-simpan">Simpan Pengiriman</button>
                <?php else: ?>
                    <button type="button" class="btn-simpan" style="background:#ccc; cursor:not-allowed;" disabled>Pesanan Sudah Selesai</button>
                <?php endif; ?>
            </form>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty"><h3>Belum ada data pengiriman</h3></div>
    <?php endif; ?>
</div>

</body>
</html>