<?php
session_start();
require_once __DIR__ . '/../includes/conn.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/midtrans.php';

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

$id_pelanggan = (int)$_SESSION['id_pelanggan'];
$existing_snap_token = '';
$order_id = '';
$ongkir_info = null;
$total_produk_display = null;

if (isset($_SESSION['pending_order'])) {
    if ((int)($_SESSION['pending_order']['id_pelanggan'] ?? 0) !== $id_pelanggan) {
        unset($_SESSION['pending_order']);
        header("Location: keranjang.php");
        exit;
    }
    $total_harga = (int)$_SESSION['pending_order']['total_harga'];
    $kode_pembayaran = $_SESSION['pending_order']['kode_pembayaran'];
    $ongkir_info = $_SESSION['pending_order']['ongkir'] ?? null;
    $total_produk_display = isset($_SESSION['pending_order']['total_produk'])
        ? (int)$_SESSION['pending_order']['total_produk']
        : null;
    $id_transaksi = 0;
} elseif (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM transaksi WHERE id_transaksi = ? AND id_pelanggan = ?");
    $stmt->bind_param("ii", $id, $id_pelanggan);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$data) {
        header("Location: pesanan_user.php");
        exit;
    }

    if ($data['status_pembayaran'] === 'Lunas') {
        header("Location: pesanan_user.php?status=success");
        exit;
    }

    if (in_array($data['status_pembayaran'], ['Dibatalkan', 'Refund'], true)) {
        header("Location: pesanan_user.php?status=cancelled");
        exit;
    }

    $total_harga = (int)$data['total_harga'];
    $kode_pembayaran = $data['kode_pembayaran'] ?: ('TRX-00' . $data['id_transaksi']);
    $id_transaksi = (int)$data['id_transaksi'];
    $order_id = (string)($data['midtrans_order_id'] ?? '');
    $existing_snap_token = (string)($data['snap_token'] ?? '');
} else {
    header("Location: keranjang.php");
    exit;
}

$snapJsUrl = \Midtrans\Config::$isProduction
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js';
$clientKey = \Midtrans\Config::$clientKey;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran — Beautyland</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">
    <script src="<?= $snapJsUrl ?>" data-client-key="<?= htmlspecialchars($clientKey) ?>"></script>
    <style>
        @media (min-width: 961px) {
            .main {
                padding: 18px 24px 22px;
            }
            .topbar-modern {
                margin-bottom: 16px;
                padding-bottom: 12px;
            }
        }
        .pay-wrapper {
            width: 100%;
        }
        .card {
            width: 100%;
            padding: 20px 24px;
            border-radius: 18px;
        }
        .pay-columns {
            display: grid;
            grid-template-columns: minmax(290px, 0.92fr) minmax(360px, 1.28fr);
            gap: 28px;
            align-items: start;
        }
        .pay-col-summary,
        .pay-col-embed {
            min-width: 0;
        }
        .pay-col-summary {
            position: sticky;
            top: 88px;
        }
        .pay-col-embed {
            border-left: 1px solid var(--divider-line);
            padding-left: 28px;
        }
        .section-title {
            font-family: var(--font-body);
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.07em;
            margin: 0 0 10px 0;
        }
        .pay-summary {
            margin-bottom: 0;
        }
        .pay-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            padding: 10px 0;
            font-size: 14px;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--divider-line);
        }
        .pay-row:first-child {
            padding-top: 2px;
        }
        .pay-row strong {
            color: var(--text-main);
            font-weight: 600;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .pay-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: var(--surface-soft);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 15px 18px;
            margin-top: 16px;
        }
        .total-label {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-main);
        }
        .total-amount {
            font-size: clamp(20px, 2.5vw, 24px);
            font-weight: 700;
            color: var(--brand-primary);
            font-variant-numeric: tabular-nums;
        }
        .methods-info {
            background: var(--surface-soft);
            border: 1px solid var(--divider-line);
            padding: 14px 16px;
            border-radius: 12px;
            margin-top: 16px;
            margin-bottom: 14px;
            font-size: 13px;
            color: var(--text-secondary);
            line-height: 1.55;
        }
        .methods-info strong {
            color: var(--text-main);
            display: block;
            margin-bottom: 3px;
        }
        .snap-embed-box {
            width: 100%;
            height: clamp(560px, calc(100vh - 210px), 680px);
            height: clamp(560px, calc(100dvh - 210px), 680px);
            min-height: 560px;
            border-radius: 14px;
            border: 1px solid var(--divider-line);
            background: var(--surface-pure);
            overflow: hidden;
        }
        .snap-embed-box > iframe {
            width: 100% !important;
            height: 100% !important;
            min-height: 560px;
            border: 0;
            display: block;
        }
        .snap-loading {
            background: var(--surface-soft);
            border: 1px dashed var(--border-subtle);
            border-radius: 14px;
            padding: 44px 20px;
            text-align: center;
            font-size: 13.5px;
            color: var(--text-muted);
            line-height: 1.55;
        }
        .btn-pay {
            width: 100%;
            padding: 14px 20px;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 12px;
        }
        .btn-cancel {
            width: 100%;
            background: transparent;
            color: var(--text-muted);
            padding: 11px 16px;
            border: 1px solid var(--border-subtle);
            border-radius: 999px;
            font-family: var(--font-body);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        }
        .btn-cancel:hover {
            background: var(--danger-soft-bg);
            color: var(--danger-soft-text);
            border-color: rgba(220, 38, 38, 0.22);
        }
        .alert-box {
            display: none;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 13px;
            margin-bottom: 14px;
            text-align: left;
            line-height: 1.45;
        }
        .alert-error {
            background: var(--danger-soft-bg);
            color: var(--danger-soft-text);
            border: 1px solid rgba(220, 38, 38, 0.22);
        }
        .alert-info {
            background: var(--ocean-soft-bg);
            color: var(--ocean-soft-text);
            border: 1px solid rgba(11, 58, 83, 0.2);
        }
        @media (max-width: 960px) {
            .pay-columns {
                grid-template-columns: 1fr;
                gap: 24px;
            }
            .pay-col-summary {
                position: static;
            }
            .pay-col-embed {
                border-left: none;
                padding-left: 0;
                border-top: 1px solid var(--divider-line);
                padding-top: 22px;
            }
            .snap-embed-box {
                height: clamp(560px, 78vh, 700px);
                min-height: 560px;
            }
            .snap-embed-box > iframe {
                min-height: 560px;
            }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

<div class="main">
  <div class="topbar-modern">
    <div class="header-text">
      <h1>Konfirmasi Pembayaran</h1>
      <p>Pilih metode dan selesaikan pembayaran pesanan Anda dengan aman melalui Midtrans</p>
    </div>
  </div>

  <div class="pay-wrapper">
    <div class="card">
      <div class="pay-columns">
        <div class="pay-col-summary">
          <div class="section-title">Rincian Tagihan</div>
          <div class="pay-summary">
            <div class="pay-row">
              <span>Kode Pembayaran</span>
              <strong><?= htmlspecialchars($kode_pembayaran) ?></strong>
            </div>

            <?php if (is_array($ongkir_info) && $total_produk_display !== null): ?>
              <div class="pay-row">
                <span>Subtotal Produk</span>
                <strong>Rp <?= number_format($total_produk_display, 0, ',', '.') ?></strong>
              </div>
              <div class="pay-row">
                <span>Ongkir (<?= htmlspecialchars(strtoupper((string)($ongkir_info['kurir'] ?? '')) . ' ' . (string)($ongkir_info['service'] ?? '')) ?>)</span>
                <strong>Rp <?= number_format((int)($ongkir_info['harga'] ?? 0), 0, ',', '.') ?></strong>
              </div>
            <?php endif; ?>

            <div class="pay-total-row">
              <span class="total-label">Total Pembayaran</span>
              <span class="total-amount">Rp <?= number_format($total_harga, 0, ',', '.') ?></span>
            </div>
          </div>

          <div class="methods-info">
            <strong>Metode Pembayaran Tersedia</strong>
            QRIS, Virtual Account (BCA, BNI, BRI, Mandiri), GoPay, ShopeePay, dan Kartu Kredit/Debit.
          </div>

          <form action="proses_pembayaran.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan transaksi ini? Stok yang direservasi akan dilepaskan.');">
            <input type="hidden" name="id_transaksi" value="<?= $id_transaksi ?>">
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="redirect_to" value="pesanan_user.php?status=cancelled">
            <button type="submit" class="btn-cancel">Batalkan Pesanan</button>
          </form>
        </div>

        <div class="pay-col-embed">
          <div class="section-title">Pilih Metode Pembayaran</div>
          <div id="alertBox" class="alert-box"></div>

          <div id="snapLoadingState" class="snap-loading">
            Menyiapkan formulir pembayaran Midtrans...
          </div>

          <div id="snap-container" class="snap-embed-box" hidden></div>

          <button id="btnPay" class="btn-pay" onclick="triggerPayment()" hidden>
            Muat Ulang Pembayaran
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let snapToken = <?= json_encode($existing_snap_token) ?>;
const idTransaksi = <?= (int)$id_transaksi ?>;

function showAlert(message, type = 'error') {
    const box = document.getElementById('alertBox');
    box.className = 'alert-box ' + (type === 'info' ? 'alert-info' : 'alert-error');
    box.innerText = message;
    box.style.display = 'block';
}

function hideAlert() {
    const box = document.getElementById('alertBox');
    if (box) {
        box.style.display = 'none';
        box.innerText = '';
    }
}

function handleSnapCallback(result, status) {
    const orderId = (result && result.order_id) ? result.order_id : '';
    window.location.href = 'pesanan_user.php?status=' + encodeURIComponent(status) + '&order_id=' + encodeURIComponent(orderId);
}

function showRetryButton(label) {
    const btn = document.getElementById('btnPay');
    if (btn) {
        btn.hidden = false;
        btn.disabled = false;
        btn.innerText = label;
    }
}

function payWithToken(token) {
    const loadingEl = document.getElementById('snapLoadingState');
    const container = document.getElementById('snap-container');
    const btn = document.getElementById('btnPay');

    if (!window.snap || (typeof window.snap.embed !== 'function' && typeof window.snap.pay !== 'function')) {
        if (loadingEl) loadingEl.hidden = true;
        if (container) container.hidden = true;
        showAlert('Midtrans Snap SDK gagal dimuat. Periksa koneksi internet Anda lalu coba muat ulang.');
        showRetryButton('Muat Ulang Pembayaran');
        return;
    }

    const callbacks = {
        language: 'id',
        onSuccess: function(result) {
            handleSnapCallback(result, 'success');
        },
        onPending: function(result) {
            handleSnapCallback(result, 'pending');
        },
        onError: function(result) {
            if (loadingEl) loadingEl.hidden = true;
            showAlert('Terjadi kendala saat memproses pembayaran melalui Midtrans.');
            showRetryButton('Coba Bayar Lagi');
        },
        onClose: function() {
            if (loadingEl) loadingEl.hidden = true;
            showAlert('Sesi formulir pembayaran ditutup sebelum transaksi tuntas. Klik "Lanjutkan Pembayaran" untuk membuka kembali.', 'info');
            showRetryButton('Lanjutkan Pembayaran');
        }
    };

    if (typeof window.snap.embed === 'function' && container) {
        if (loadingEl) loadingEl.hidden = true;
        if (btn) btn.hidden = true;
        container.replaceChildren();
        container.hidden = false;
        window.snap.embed(token, Object.assign({ embedId: 'snap-container' }, callbacks));
        return;
    }

    if (loadingEl) loadingEl.hidden = true;
    showRetryButton('Bayar Sekarang');
    window.snap.pay(token, callbacks);
}

function triggerPayment() {
    const loadingEl = document.getElementById('snapLoadingState');
    const container = document.getElementById('snap-container');
    const btn = document.getElementById('btnPay');

    hideAlert();
    if (loadingEl) loadingEl.hidden = false;
    if (container) container.hidden = true;
    if (btn) {
        btn.disabled = true;
        btn.innerText = 'Memuat Pembayaran...';
    }

    if (snapToken && snapToken.trim() !== '') {
        payWithToken(snapToken);
        return;
    }

    fetch('create_snap_token.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ id_transaksi: idTransaksi })
    })
    .then(async function(response) {
        const data = await response.json().catch(function() { return null; });
        if (!response.ok || !data || !data.success) {
            const msg = (data && data.message) ? data.message : 'Gagal menginisiasi sesi pembayaran. Silakan coba kembali.';
            throw new Error(msg);
        }
        return data;
    })
    .then(function(data) {
        snapToken = data.snap_token;
        payWithToken(data.snap_token);
    })
    .catch(function(err) {
        if (loadingEl) loadingEl.hidden = true;
        if (container) container.hidden = true;
        showAlert(err.message || 'Terjadi kesalahan sistem.');
        showRetryButton('Coba Bayar Lagi');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    triggerPayment();
});
</script>
</body>
</html>
