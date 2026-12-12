<?php
session_start();

require_once __DIR__ . '/../includes/conn.php';
require_once __DIR__ . '/../includes/stock_reservation.php';
require_once __DIR__ . '/../includes/alamat_validator.php';

if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'pelanggan' || !isset($_SESSION['id_pelanggan'])) {
    header("Location: ../login.php");
    exit;
}

$id_pelanggan = (int)$_SESSION['id_pelanggan'];
if ($id_pelanggan <= 0) {
    header("Location: ../login.php");
    exit;
}

expire_stale_reservations($conn);

if (isset($_GET['hapus_item'])) {
    $hapus_id = (int)$_GET['hapus_item'];
    if ($hapus_id > 0 && isset($_SESSION['checkout_selection']) && is_array($_SESSION['checkout_selection'])) {
        $saved = $_SESSION['checkout_selection'];
        if (($saved['mode'] ?? '') === 'direct' && (int)($saved['id_produk'] ?? 0) === $hapus_id) {
            unset($_SESSION['checkout_selection']);
            header("Location: keranjang.php");
            exit;
        } elseif (($saved['mode'] ?? '') === 'cart' && is_array($saved['pilih_produk'] ?? null)) {
            $sisa = array_values(array_filter(
                array_map('intval', $saved['pilih_produk']),
                fn($pid) => $pid > 0 && $pid !== $hapus_id
            ));
            if (empty($sisa)) {
                unset($_SESSION['checkout_selection']);
                header("Location: keranjang.php");
                exit;
            }
            $_SESSION['checkout_selection']['pilih_produk'] = $sisa;
        }
    }
    header("Location: check_out.php");
    exit;
}

$checkout_error = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);
$checkout_old = is_array($_SESSION['checkout_old'] ?? null) ? $_SESSION['checkout_old'] : [];
unset($_SESSION['checkout_old']);

$stmt_user = $conn->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
$stmt_user->bind_param("i", $id_pelanggan);
$stmt_user->execute();
$data_user = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

if (!$data_user) {
    header("Location: ../login.php");
    exit;
}

$items = [];
$total_bayar = 0;

$selection_mode = '';
$selected_direct_id = 0;
$selected_cart_ids = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_produk'])) {
    $selected_direct_id = (int)$_POST['id_produk'];
    if ($selected_direct_id > 0) {
        $selection_mode = 'direct';
        $_SESSION['checkout_selection'] = [
            'mode' => 'direct',
            'id_produk' => $selected_direct_id,
        ];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pilih_produk']) && is_array($_POST['pilih_produk'])) {
    foreach ($_POST['pilih_produk'] as $raw_id) {
        $pid = (int)$raw_id;
        if ($pid > 0 && !in_array($pid, $selected_cart_ids, true)) {
            $selected_cart_ids[] = $pid;
        }
    }
    if (!empty($selected_cart_ids)) {
        $selection_mode = 'cart';
        $_SESSION['checkout_selection'] = [
            'mode' => 'cart',
            'pilih_produk' => $selected_cart_ids,
        ];
    }
} elseif (isset($_SESSION['checkout_selection']) && is_array($_SESSION['checkout_selection'])) {
    $saved = $_SESSION['checkout_selection'];
    if (($saved['mode'] ?? '') === 'direct' && (int)($saved['id_produk'] ?? 0) > 0) {
        $selection_mode = 'direct';
        $selected_direct_id = (int)$saved['id_produk'];
    } elseif (($saved['mode'] ?? '') === 'cart' && is_array($saved['pilih_produk'] ?? null)) {
        foreach ($saved['pilih_produk'] as $raw_id) {
            $pid = (int)$raw_id;
            if ($pid > 0 && !in_array($pid, $selected_cart_ids, true)) {
                $selected_cart_ids[] = $pid;
            }
        }
        if (!empty($selected_cart_ids)) {
            $selection_mode = 'cart';
        }
    }
}

if ($selection_mode === 'direct' && $selected_direct_id > 0) {
    $stmt_prod = $conn->prepare("SELECT id_produk, nama_produk, harga, stok, stok_direservasi, gambar FROM produk WHERE id_produk = ?");
    $stmt_prod->bind_param("i", $selected_direct_id);
    $stmt_prod->execute();
    $produk = $stmt_prod->get_result()->fetch_assoc();
    $stmt_prod->close();

    if ($produk) {
        $stok_tersedia = max(0, (int)$produk['stok'] - (int)$produk['stok_direservasi']);
        $qty_awal = isset($checkout_old['jumlah'][$selected_direct_id])
            ? max(1, (int)$checkout_old['jumlah'][$selected_direct_id])
            : 1;
        if ($stok_tersedia > 0 && $qty_awal > $stok_tersedia) {
            $qty_awal = $stok_tersedia;
        }

        $items[] = [
            'id_produk'     => (int)$produk['id_produk'],
            'nama_produk'   => $produk['nama_produk'],
            'harga'         => (int)$produk['harga'],
            'jumlah'        => $qty_awal,
            'stok_tersedia' => $stok_tersedia,
            'gambar'        => $produk['gambar']
        ];
    }
} elseif ($selection_mode === 'cart' && !empty($selected_cart_ids)) {
    foreach ($selected_cart_ids as $id_produk) {
        $stmt_cart = $conn->prepare("
            SELECT
                k.*,
                p.nama_produk,
                p.harga,
                p.stok,
                p.stok_direservasi,
                p.gambar
            FROM keranjang k
            JOIN produk p
            ON k.id_produk = p.id_produk
            WHERE
                k.id_pelanggan = ?
                AND k.id_produk = ?
        ");
        $stmt_cart->bind_param("ii", $id_pelanggan, $id_produk);
        $stmt_cart->execute();
        $row = $stmt_cart->get_result()->fetch_assoc();
        $stmt_cart->close();

        if ($row) {
            $stok_tersedia = max(0, (int)$row['stok'] - (int)$row['stok_direservasi']);
            $qty_awal = isset($checkout_old['jumlah'][$id_produk])
                ? max(1, (int)$checkout_old['jumlah'][$id_produk])
                : max(1, (int)$row['jumlah']);
            if ($stok_tersedia > 0 && $qty_awal > $stok_tersedia) {
                $qty_awal = $stok_tersedia;
            }
            $row['jumlah'] = $qty_awal;
            $row['stok_tersedia'] = $stok_tersedia;
            $items[] = $row;
        }
    }
}

if (count($items) === 0) {
    unset($_SESSION['checkout_selection']);
    header("Location: keranjang.php");
    exit;
}

$alamat_profil = trim((string)($data_user['alamat'] ?? ''));
$alamat_default = isset($checkout_old['alamat'])
    ? trim((string)$checkout_old['alamat'])
    : '';

// ======================================
// TOTAL
// ======================================
foreach ($items as $item) {
    $total_bayar += ((int)$item['harga'] * (int)$item['jumlah']);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Beautyland</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">

    <style>
        .checkout-shell {
            width: 100%;
        }

        .checkout-grid {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .card {
            border-radius: 18px;
            padding: 24px 26px;
        }

        .card-title {
            font-family: var(--font-display);
            font-size: 20px;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--divider-line);
            color: var(--text-main);
            font-weight: 700;
        }

        .product-item {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 18px 0;
            border-bottom: 1px solid var(--divider-line);
        }

        .product-item:first-child {
            padding-top: 4px;
        }

        .product-item:last-child {
            border-bottom: none;
            padding-bottom: 4px;
        }

        .product-item img {
            width: 74px;
            height: 74px;
            border-radius: 12px;
            object-fit: cover;
            background: var(--surface-soft);
            border: 1px solid var(--divider-line);
            flex-shrink: 0;
        }

        .product-info {
            flex: 1;
            min-width: 0;
        }

        .product-info h4 {
            font-size: 15.5px;
            color: var(--text-main);
            margin: 0 0 4px 0;
            font-weight: 600;
        }

        .product-meta {
            font-size: 13.5px;
            color: var(--text-muted);
            margin: 0;
        }

        .product-stock {
            font-size: 12px;
            margin-top: 3px;
        }

        .product-price {
            font-weight: 700;
            color: var(--text-main);
            font-size: 15.5px;
            min-width: 112px;
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .qty-stepper {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: var(--surface-soft);
            border: 1px solid var(--input-border);
            border-radius: 999px;
            padding: 3px 4px;
        }

        .qty-btn {
            width: 28px;
            height: 28px;
            border: none;
            border-radius: 50%;
            background: transparent;
            color: var(--text-main);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.18s ease, color 0.18s ease;
        }

        .qty-btn:hover {
            background: var(--primary-soft-bg);
            color: var(--brand-primary);
        }

        .qty-input {
            width: 34px;
            text-align: center;
            border: none;
            background: transparent;
            font-family: var(--font-body);
            font-size: 14px;
            font-weight: 600;
            color: var(--text-main);
            outline: none;
        }

        .btn-remove-item {
            background: transparent;
            color: var(--text-muted);
            border: none;
            border-radius: 8px;
            padding: 5px 9px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            font-family: var(--font-body);
            transition: background 0.18s ease, color 0.18s ease;
        }

        .btn-remove-item:hover {
            background: var(--danger-soft-bg);
            color: var(--danger-soft-text);
        }

        /* --- STYLING NOTA / STRUK BELANJA --- */
        .nota-box {
            padding: 24px 26px;
            border-radius: 18px;
        }

        .nota-title {
            font-family: var(--font-display);
            font-size: 20px;
            color: var(--text-main);
            font-weight: 700;
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--divider-line);
            text-align: left;
        }

        .nota-columns {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 32px;
            align-items: start;
        }

        .nota-col-shipping,
        .nota-col-summary {
            min-width: 0;
        }

        .nota-col-summary {
            border-left: 1px solid var(--divider-line);
            padding-left: 32px;
        }

        .section-title {
            font-family: var(--font-body);
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.07em;
            margin-bottom: 12px;
            margin-top: 4px;
        }

        /* Data Penerima & Pengiriman */
        .customer-details {
            font-size: 14px;
            color: var(--text-main);
            line-height: 1.65;
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 1px dashed var(--divider-line);
        }

        .customer-details div span {
            color: var(--text-muted);
            display: inline-block;
            width: 70px;
        }

        .shipping-fields {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-bottom: 4px;
        }

        /* Item List Struk */
        .nota-item-container {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .nota-item-row {
            font-size: 14px;
        }

        .nota-item-main {
            display: flex;
            justify-content: space-between;
            color: var(--text-main);
            font-weight: 600;
        }

        .nota-item-name {
            flex: 1;
            padding-right: 10px;
        }

        .nota-item-subtotal-calc {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
            display: flex;
            justify-content: space-between;
        }

        .divider-nota {
            height: 1px;
            border-top: 1px solid var(--divider-line);
            margin: 20px 0;
        }

        /* Ringkasan Biaya */
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 11px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .total-row-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 15.5px;
            font-weight: 700;
            background: var(--surface-soft);
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
            padding: 15px 18px;
            border-radius: 14px;
            margin: 16px 0;
        }

        .total-row-box .price-grand {
            font-size: 19px;
            color: var(--brand-primary);
            font-variant-numeric: tabular-nums;
        }

        .payment-box {
            background: var(--surface-soft);
            border: 1px solid var(--divider-line);
            padding: 13px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
        }

        .payment-box h5 {
            color: var(--text-main);
            margin: 0 0 4px 0;
            font-size: 13px;
            font-weight: 700;
        }

        .payment-box p {
            font-size: 12.5px;
            color: var(--text-muted);
            line-height: 1.55;
            margin: 0;
        }

        .btn-checkout {
            width: 100%;
            padding: 15px;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .checkout-alert-error {
            background: var(--danger-soft-bg);
            color: var(--danger-soft-text);
            border: 1px solid rgba(220, 38, 38, 0.2);
            padding: 14px 18px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 24px;
        }

        .form-field {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 14px;
            border-radius: 12px;
            font-family: var(--font-body);
            font-size: 14px;
            color: var(--text-main);
            background: var(--surface-soft);
            outline: none;
        }

        textarea.form-field {
            resize: vertical;
            min-height: 72px;
            line-height: 1.5;
        }

        .form-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 6px;
        }

        .label-with-action {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 6px;
        }

        .label-with-action .form-label {
            margin-bottom: 0;
        }

        .btn-inline-chip {
            border: 1px solid var(--border-rose);
            background: var(--primary-soft-bg);
            color: var(--brand-primary);
            border-radius: 999px;
            padding: 4px 11px;
            font-family: var(--font-body);
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .btn-inline-chip:hover {
            background: var(--brand-primary);
            color: #ffffff;
        }

        .form-field.is-invalid {
            border-color: var(--danger-soft-text) !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.10) !important;
        }

        .btn-cek-ongkir {
            margin-top: 10px;
            padding: 10px 16px;
            border-radius: 999px;
            background: var(--primary-soft-bg);
            color: var(--brand-primary);
            border: 1px solid var(--border-rose);
            font-family: var(--font-body);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-cek-ongkir:hover:not(:disabled) {
            background: var(--brand-primary);
            color: #ffffff;
        }

        .btn-cek-ongkir:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .status-text {
            font-size: 12.5px;
            color: var(--text-muted);
            margin: 6px 0 0 0;
        }

        .status-text.is-selected {
            color: var(--brand-primary);
            font-weight: 500;
        }

        .status-text.is-error {
            color: var(--danger-soft-text);
            font-weight: 500;
        }

        .lokasi-autocomplete {
            position: relative;
        }

        .lokasi-suggestions {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            z-index: 30;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(14px);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            box-shadow: 0 14px 34px rgba(26, 10, 18, 0.12);
            max-height: 220px;
            overflow-y: auto;
        }

        .lokasi-suggestion-item {
            display: block;
            width: 100%;
            text-align: left;
            padding: 10px 14px;
            border: none;
            border-bottom: 1px solid var(--divider-line);
            background: transparent;
            font-family: var(--font-body);
            font-size: 13px;
            color: var(--text-main);
            cursor: pointer;
            transition: background 0.15s;
        }

        .lokasi-suggestion-item:last-child {
            border-bottom: none;
        }

        .lokasi-suggestion-item:hover,
        .lokasi-suggestion-item.active {
            background: var(--primary-soft-bg);
            color: var(--brand-primary);
        }

        .quick-chips {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
        }

        .quick-chips-label {
            font-size: 12px;
            color: var(--text-muted);
            margin-right: 2px;
        }

        .quick-chip {
            border: 1px solid var(--input-border);
            background: var(--surface-soft);
            color: var(--text-secondary);
            border-radius: 999px;
            padding: 5px 12px;
            font-family: var(--font-body);
            font-size: 12px;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .quick-chip:hover {
            border-color: var(--brand-rose);
            color: var(--brand-primary);
            background: var(--primary-soft-bg);
        }

        .empty {
            text-align: center;
            color: var(--text-muted);
            padding: 30px;
        }

        /* Custom Modal */
        .custom-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(30, 20, 24, 0.42);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }

        .custom-modal-overlay.is-open {
            opacity: 1;
            visibility: visible;
        }

        .custom-modal-card {
            background: var(--surface-pure);
            border: 1px solid var(--border-subtle);
            border-radius: 20px;
            padding: 24px 24px 22px;
            width: 100%;
            max-width: 410px;
            box-shadow: 0 22px 52px rgba(30, 20, 24, 0.16);
            transform: translateY(8px) scale(0.97);
            transition: transform 0.22s var(--ease-editorial);
            text-align: left;
            box-sizing: border-box;
        }

        .custom-modal-overlay.is-open .custom-modal-card {
            transform: translateY(0) scale(1);
        }

        .custom-modal-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 14px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--divider-line);
        }

        .custom-modal-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--primary-soft-bg);
            border: 1px solid var(--border-rose);
            color: var(--brand-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .custom-modal-title {
            font-family: var(--font-display);
            font-size: 19px;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
            line-height: 1.25;
        }

        .custom-modal-message {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.55;
            margin: 0 0 18px 0;
            word-break: break-word;
        }

        .custom-modal-detail {
            background: var(--surface-soft);
            border: 1px solid var(--divider-line);
            border-radius: 12px;
            padding: 12px 14px;
            margin: -6px 0 18px 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .custom-modal-detail[hidden] {
            display: none;
        }

        .custom-modal-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            font-size: 13px;
        }

        .custom-modal-detail-label {
            color: var(--text-muted);
            white-space: nowrap;
        }

        .custom-modal-detail-value {
            color: var(--text-main);
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }

        .custom-modal-detail-value.is-conflict {
            color: var(--danger-soft-text);
        }

        .custom-modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .custom-modal-btn {
            flex: 1;
            padding: 11px 18px;
            border-radius: 999px;
            border: none;
            font-family: var(--font-body);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }

        .custom-modal-btn-primary {
            background: linear-gradient(135deg, var(--brand-rose), var(--brand-primary));
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(200, 50, 100, 0.2);
        }

        .custom-modal-btn-primary:hover {
            filter: brightness(1.03);
            box-shadow: 0 8px 20px rgba(200, 50, 100, 0.26);
        }

        .custom-modal-btn-secondary {
            background: var(--surface-soft);
            color: var(--text-secondary);
            border: 1px solid var(--border-subtle);
        }

        .custom-modal-btn-secondary:hover {
            background: var(--surface-muted);
            color: var(--text-main);
        }

        @media (max-width: 960px) {
            .nota-columns {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .nota-col-summary {
                border-left: none;
                padding-left: 0;
                border-top: 1px solid var(--divider-line);
                padding-top: 22px;
            }
        }

        @media (max-width: 767px) {
            .product-item {
                flex-wrap: wrap;
                gap: 12px;
                padding: 16px 0;
            }

            .product-item img {
                width: 64px;
                height: 64px;
            }

            .product-info {
                flex: 1 1 calc(100% - 88px);
            }

            .product-price {
                text-align: left;
                min-width: 0;
            }

            .btn-remove-item {
                margin-left: auto;
            }

            .total-row-box {
                padding: 13px 16px;
                font-size: 15px;
            }
        }
    </style>

    <script>
        let harga = [
            <?php foreach ($items as $item): ?>
                <?= (int)$item['harga']; ?>,
            <?php endforeach; ?>
        ];

        let maxStok = [
            <?php foreach ($items as $item): ?>
                <?= (int)$item['stok_tersedia']; ?>,
            <?php endforeach; ?>
        ];

        function formatRupiah(angka) {
            return new Intl.NumberFormat('id-ID').format(angka);
        }

        function updateSubtotal(input, hargaItem, index) {
            let jumlah = parseInt(input.value);
            let subtotal = jumlah * hargaItem;
            document.getElementById('subtotal' + index).innerHTML = 'Rp ' + formatRupiah(subtotal);
            document.getElementById('calcRow' + index).innerHTML = '<span>' + jumlah + 'x @ Rp ' + formatRupiah(hargaItem) + '</span> <b>Rp ' + formatRupiah(subtotal) + '</b>';
            updateTotal();
        }

        let daftarTarif = [];
        let ongkirTerpilih = null;

        function hitungTotalProduk() {
            const inputs = document.getElementsByName('jumlah[]');
            let total = 0;
            for (let i = 0; i < inputs.length; i++) {
                total += Number(inputs[i].value) * Number(harga[i]);
            }
            return total;
        }

        function setCheckoutReady(ready) {
            const btn = document.getElementById('btnCheckout');
            if (btn) btn.disabled = !ready;
        }

        function tampilkanTotal() {
            const grandTotal = document.getElementById('grandTotal');
            const totalInput = document.getElementById('totalHargaInput');
            if (ongkirTerpilih === null) {
                grandTotal.textContent = 'Belum dihitung';
                totalInput.value = '';
                setCheckoutReady(false);
                return;
            }
            const total = hitungTotalProduk() + ongkirTerpilih;
            grandTotal.textContent = 'Rp ' + formatRupiah(total);
            totalInput.value = String(total);
            setCheckoutReady(true);
        }

        function updateTotal() {
            const inputs = document.getElementsByName('jumlah[]');
            let totalItem = 0;
            for (const input of inputs) totalItem += Number(input.value);
            document.getElementById('totalItemCount').textContent = totalItem;
            tampilkanTotal();
        }

        function tambahJumlah(index, hargaItem) {
            let input = document.getElementById('jumlah' + index);
            let current = parseInt(input.value);
            let batas = maxStok[index] ?? 0;
            if (batas > 0 && current >= batas) {
                showAlertModal('Stok Terbatas', 'Jumlah melebihi stok tersedia (' + batas + ').');
                return;
            }
            input.value = current + 1;
            updateSubtotal(input, hargaItem, index);
        }

        function kurangJumlah(index, hargaItem) {
            let input = document.getElementById('jumlah' + index);
            let jumlah = parseInt(input.value);
            if (jumlah > 1) {
                input.value = jumlah - 1;
                updateSubtotal(input, hargaItem, index);
            } else {
                showAlertModal('Jumlah Minimal', 'Minimal pembelian adalah 1 produk.');
            }
        }

        function hapusItemCheckout(idProduk, namaProduk) {
            showConfirmModal(
                'Hapus Produk',
                'Hapus "' + namaProduk + '" dari daftar checkout?',
                function () {
                    window.location.href = 'check_out.php?hapus_item=' + encodeURIComponent(idProduk);
                }
            );
        }
    </script>
</head>

<body>

    <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

    <div class="main">
      <div class="checkout-shell">
        <div class="topbar-modern">
            <div class="header-text">
                <h1>Checkout Pesanan</h1>
                <p>Periksa kembali produk sebelum melanjutkan pembayaran</p>
            </div>
        </div>

        <?php if (!empty($checkout_error)): ?>
            <div class="checkout-alert-error" role="alert">
                <?= htmlspecialchars((string)$checkout_error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form action="proses_checkout.php" method="POST" id="formCheckout">
            <div class="checkout-grid">

                <!-- BAGIAN ATAS: PRODUK DIPILIH -->
                <div class="card">
                    <div class="card-title">Produk Dipilih</div>

                    <?php if(count($items) > 0): ?>
                        <?php foreach($items as $key => $item): ?>
                        <div class="product-item">
                            <img src="<?= BASE_URL ?>/assets/gambar/<?= rawurlencode((string)$item['gambar']); ?>" alt="<?= htmlspecialchars((string)$item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>">

                            <div class="product-info">
                                <h4><?= htmlspecialchars((string)$item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <p class="product-meta">Rp <?= number_format($item['harga'],0,',','.'); ?> / pcs</p>
                                <div class="product-stock" style="color: <?= (int)$item['stok_tersedia'] > 0 ? 'var(--text-muted)' : '#dc2626'; ?>;">
                                    Sisa stok tersedia: <?= (int)$item['stok_tersedia']; ?>
                                </div>
                            </div>

                            <div class="qty-stepper">
                                <!-- MINUS -->
                                <button type="button" class="qty-btn" onclick="kurangJumlah(<?= $key; ?>, <?= $item['harga']; ?>)" aria-label="Kurangi jumlah">-</button>

                                <!-- INPUT QUANTITY -->
                                <input type="text" name="jumlah[]" id="jumlah<?= $key; ?>" class="qty-input" value="<?= $item['jumlah']; ?>" readonly>

                                <!-- PLUS -->
                                <button type="button" class="qty-btn" onclick="tambahJumlah(<?= $key; ?>, <?= $item['harga']; ?>)" aria-label="Tambah jumlah">+</button>
                            </div>

                            <div class="product-price" id="subtotal<?= $key; ?>">
                                Rp <?= number_format($item['harga'] * $item['jumlah'], 0, ',', '.'); ?>
                            </div>

                            <button type="button" class="btn-remove-item" onclick='hapusItemCheckout(<?= (int)$item["id_produk"]; ?>, <?= json_encode((string)$item["nama_produk"]); ?>)'>Hapus</button>
                        </div>

                        <!-- HIDDEN DATA PER ITEM -->
                        <input type="hidden" name="id_produk[]" value="<?= $item['id_produk']; ?>">
                        <?php endforeach; ?>

                    <?php else: ?>
                        <div class="empty">Tidak ada produk dipilih</div>
                    <?php endif; ?>
                </div>

                <!-- BAGIAN BAWAH: NOTA / STRUK BELANJA -->
                <div class="nota-box">
                    <div class="nota-title">Struk Belanja Anda</div>

                    <div class="nota-columns">
                    <div class="nota-col-shipping">
                    <!-- DATA PENERIMA & TUJUAN PENGIRIMAN -->
                    <div class="section-title">Tujuan &amp; Ongkos Kirim</div>
                    <div class="customer-details">
                        <div><span>Nama :</span> <b><?= htmlspecialchars((string)($data_user['nama'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></b></div>
                        <div><span>No HP :</span> <?= htmlspecialchars((string)($data_user['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>

                    <div class="shipping-fields">
                        <div>
                            <label for="cariTujuan" class="form-label">Kecamatan / Kelurahan Tujuan</label>
                            <div class="lokasi-autocomplete">
                                <input type="text" id="cariTujuan" class="form-field" placeholder="Ketik kecamatan, kelurahan, atau kode pos (misal: Kamal)" autocomplete="off" maxlength="60" aria-autocomplete="list" aria-controls="saranLokasi">
                                <div id="saranLokasi" class="lokasi-suggestions" role="listbox" hidden aria-label="Saran lokasi pengiriman"></div>
                            </div>
                            <p id="statusLokasi" role="status" class="status-text">Ketik minimal 3 karakter, lalu pilih wilayah dari daftar saran.</p>
                            <div class="quick-chips" aria-label="Contoh kata kunci pencarian lokasi">
                                <span class="quick-chips-label">Contoh cari:</span>
                                <button type="button" class="quick-chip" data-lokasi-q="Kamal">Kamal</button>
                                <button type="button" class="quick-chip" data-lokasi-q="Bangkalan">Bangkalan</button>
                                <button type="button" class="quick-chip" data-lokasi-q="Surabaya">Surabaya</button>
                                <button type="button" class="quick-chip" data-lokasi-q="Sidoarjo">Sidoarjo</button>
                                <button type="button" class="quick-chip" data-lokasi-q="Jakarta">Jakarta</button>
                                <button type="button" class="quick-chip" data-lokasi-q="Bandung">Bandung</button>
                            </div>
                            <input type="hidden" id="idTujuan" value="">
                        </div>

                        <div>
                            <div class="label-with-action">
                                <label for="alamatPengiriman" class="form-label">Detail Alamat (Jalan, No. Rumah, RT/RW, Patokan)</label>
                                <?php if ($alamat_profil !== ''): ?>
                                    <button type="button" id="btnPakaiAlamatProfil" class="btn-inline-chip">Gunakan alamat profil</button>
                                <?php endif; ?>
                            </div>
                            <textarea name="alamat" id="alamatPengiriman" class="form-field" rows="2" required minlength="5" spellcheck="false" placeholder="Contoh: Perum Telang Indah Blok C No. 12, dekat Masjid (wilayah ikut pilihan di atas)"><?= htmlspecialchars($alamat_default, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <p id="statusAlamat" role="status" class="status-text">Isi detail jalan, nomor rumah, RT/RW, atau patokan sesuai wilayah tujuan di atas.</p>
                        </div>

                        <div>
                            <label for="pilihanOngkir" class="form-label">Layanan Pengiriman</label>
                            <select id="pilihanOngkir" disabled class="form-field">
                                <option value="">Pilih layanan pengiriman</option>
                            </select>
                            <p id="pesanOngkir" role="status" class="status-text">Pilih kecamatan/kelurahan tujuan di atas terlebih dahulu untuk melihat tarif kurir.</p>
                        </div>
                    </div>
                    </div>

                    <div class="nota-col-summary">
                    <!-- DAFTAR BARANG -->
                    <div class="section-title">Produk Belanja</div>
                    <div class="nota-item-container">
                        <?php
                        $jumlah_item = 0;
                        foreach($items as $key => $item):
                            $subtotal = $item['harga'] * $item['jumlah'];
                            $jumlah_item += $item['jumlah'];
                        ?>
                        <div class="nota-item-row">
                            <div class="nota-item-main">
                                <span class="nota-item-name"><?= $item['nama_produk']; ?></span>
                                <span>Rp <?= number_format($item['harga'], 0, ',', '.'); ?></span>
                            </div>

                            <div class="nota-item-subtotal-calc" id="calcRow<?= $key; ?>">
                                <span><?= $item['jumlah']; ?>x @ Rp <?= number_format($item['harga'], 0, ',', '.'); ?></span>
                                <b>Rp <?= number_format($subtotal, 0, ',', '.'); ?></b>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="divider-nota"></div>

                    <!-- RINGKASAN METODE, ONGKIR, & TOTAL -->
                    <div class="summary-row">
                        <span>Total Qty</span>
                        <span id="totalItemCount" style="font-weight: 600; color: var(--text-main);"><?= $jumlah_item; ?></span>
                    </div>

                    <div class="summary-row">
                        <span>Ongkos Kirim</span>
                        <span style="font-weight: 600; color: var(--text-main);" id="ongkirDisplay">Belum dipilih</span>
                    </div>

                    <div class="summary-row">
                        <span>Metode Pembayaran</span>
                        <span style="font-weight: 600; color: var(--text-main);">Midtrans (QRIS, VA, E-Wallet)</span>
                    </div>

                    <div class="total-row-box">
                        <span>Total Bayar</span>
                        <span id="grandTotal" class="price-grand">Belum dihitung</span>
                    </div>

                    <input type="hidden" name="metode_pembayaran" value="Midtrans">
                    <input type="hidden" name="total_harga" id="totalHargaInput" value="">
                    <input type="hidden" name="ongkir_destination_id" id="ongkirDestinationId" value="">
                    <input type="hidden" name="ongkir_destination_label" id="ongkirDestinationLabel" value="">
                    <input type="hidden" name="ongkir_kurir" id="ongkirKurir" value="">
                    <input type="hidden" name="ongkir_service" id="ongkirService" value="">
                    <input type="hidden" name="ongkir_etd" id="ongkirEtd" value="">
                    <input type="hidden" name="ongkir_harga" id="ongkirHarga" value="">

                    <div class="payment-box">
                        <h5>Pembayaran Instan & Aman</h5>
                        <p>Pilih lokasi dan layanan pengiriman terlebih dahulu. Total bayar dihitung setelah ongkir dipilih, lalu pembayaran diproses via Midtrans Snap.</p>
                    </div>

                    <button type="submit" class="btn-checkout" id="btnCheckout" disabled>Lanjut ke Pembayaran</button>
                    </div>
                    </div>
                </div>

            </div>
        </form>
      </div>

        <script>
            const inputTujuan = document.getElementById('idTujuan');
            const pilihan = document.getElementById('pilihanOngkir');
            const pesan = document.getElementById('pesanOngkir');
            const formCheckout = document.getElementById('formCheckout');

            function resetOngkir() {
                ongkirTerpilih = null;
                daftarTarif = [];
                pilihan.innerHTML = '<option value="">Pilih layanan pengiriman</option>';
                pilihan.disabled = true;
                document.getElementById('ongkirDisplay').textContent = 'Belum dipilih';
                document.getElementById('ongkirKurir').value = '';
                document.getElementById('ongkirService').value = '';
                document.getElementById('ongkirEtd').value = '';
                document.getElementById('ongkirHarga').value = '';
                tampilkanTotal();
            }

            async function parseJsonResponse(response, fallbackMessage) {
                const rawText = await response.text();
                let result = null;

                try {
                    result = rawText ? JSON.parse(rawText) : null;
                } catch (e) {
                    const isHtml = /^\s*</.test(rawText);
                    if (response.status === 401) {
                        throw new Error('Sesi login Anda telah berakhir. Silakan login kembali.');
                    }
                    if (isHtml) {
                        throw new Error(`Server mengembalikan halaman HTML, bukan data JSON (HTTP ${response.status}). Silakan muat ulang halaman atau coba beberapa saat lagi.`);
                    }
                    throw new Error(fallbackMessage || `Respons server tidak valid (HTTP ${response.status}).`);
                }

                if (!response.ok || !result || !result.success) {
                    throw new Error((result && result.message) || fallbackMessage || 'Permintaan gagal diproses.');
                }

                return result;
            }

            async function cekOngkirUntukTujuan(destination) {
                const dest = String(destination || '').trim();
                resetOngkir();
                if (!/^[1-9]\d*$/.test(dest)) {
                    pesan.textContent = 'Pilih lokasi tujuan pengiriman terlebih dahulu.';
                    return;
                }
                pesan.textContent = 'Mengambil tarif ongkos kirim...';
                try {
                    const response = await fetch('cek_ongkir.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'Accept': 'application/json'
                        },
                        body: new URLSearchParams({ destination: dest })
                    });
                    const result = await parseJsonResponse(response, 'Gagal mengambil ongkir.');
                    if (inputTujuan.value.trim() !== dest) return;
                    daftarTarif = (result.data || []).filter(item => Number.isSafeInteger(Number(item.ongkir)) && Number(item.ongkir) >= 0);
                    if (daftarTarif.length === 0) throw new Error('Tidak ada tarif tersedia.');
                    daftarTarif.forEach((item, index) => {
                        const option = document.createElement('option');
                        option.value = String(index);
                        option.textContent = `${item.kurir} - ${item.service} | Rp ${formatRupiah(item.ongkir)} | ${item.estimasi}`;
                        pilihan.appendChild(option);
                    });
                    pilihan.disabled = false;
                    pesan.textContent = `Tersedia ${daftarTarif.length} pilihan kurir. Pilih salah satu untuk menghitung total bayar.`;
                } catch (error) {
                    pesan.textContent = error.message;
                }
            }

            inputTujuan.addEventListener('input', () => {
                resetOngkir();
                pesan.textContent = inputTujuan.value.trim() !== ''
                    ? 'Memuat ongkos kirim...'
                    : 'Pilih kecamatan/kelurahan tujuan di atas terlebih dahulu untuk melihat tarif kurir.';
            });

            pilihan.addEventListener('change', function () {
                if (this.value === '') {
                    ongkirTerpilih = null;
                    document.getElementById('ongkirDisplay').textContent = 'Belum dipilih';
                    document.getElementById('ongkirKurir').value = '';
                    document.getElementById('ongkirService').value = '';
                    document.getElementById('ongkirEtd').value = '';
                    document.getElementById('ongkirHarga').value = '';
                    pesan.textContent = daftarTarif.length > 0
                        ? `Pilih salah satu dari ${daftarTarif.length} layanan pengiriman yang tersedia.`
                        : 'Pilih kecamatan/kelurahan tujuan di atas terlebih dahulu untuk melihat tarif kurir.';
                    tampilkanTotal();
                    return;
                }
                const item = daftarTarif[Number(this.value)];
                if (!item) return;
                ongkirTerpilih = Number(item.ongkir);
                document.getElementById('ongkirDisplay').textContent = 'Rp ' + formatRupiah(ongkirTerpilih);
                document.getElementById('ongkirKurir').value = String(item.kode || item.kurir || '').toLowerCase();
                document.getElementById('ongkirService').value = String(item.service || '');
                document.getElementById('ongkirEtd').value = String(item.estimasi || '-');
                document.getElementById('ongkirHarga').value = String(ongkirTerpilih);
                pesan.textContent = `${item.kurir} - ${item.service} (${item.estimasi}) • Ongkir Rp ${formatRupiah(ongkirTerpilih)}`;
                tampilkanTotal();
            });

            const WILAYAH_KONFLIK_GROUPS = <?= json_encode(get_wilayah_konflik_groups(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
            const WILAYAH_AWALAN_JALAN = <?= json_encode(get_wilayah_awalan_jalan(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
            const ALAMAT_PROFIL_DEFAULT = <?= json_encode($alamat_profil, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;

            function normalisasiTeksWilayah(text) {
                return String(text || '')
                    .toLowerCase()
                    .replace(/[^a-z0-9\s]/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
            }

            function escapeRegexWilayah(str) {
                return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            }

            function ringkasLabelTujuanWilayah(destinationLabel) {
                const rawParts = String(destinationLabel || '')
                    .split(',')
                    .map(p => p.trim())
                    .filter(p => p !== '' && !/^\d{4,6}$/.test(p));
                if (rawParts.length === 0) return String(destinationLabel || '').trim();

                let picked;
                if (rawParts.length >= 4) {
                    picked = [rawParts[1], rawParts[2]];
                } else if (rawParts.length >= 2) {
                    picked = [rawParts[0], rawParts[1]];
                } else {
                    picked = [rawParts[0]];
                }

                const uniquePicked = [...new Set(picked)];
                return uniquePicked
                    .map(part => part
                        .toLowerCase()
                        .replace(/\b[a-z]/g, ch => ch.toUpperCase())
                        .replace(/\bDki\b/g, 'DKI')
                        .replace(/\bDi\b/g, 'DI'))
                    .join(', ');
            }

            function cekKonflikWilayahAlamatDetail(alamat, destinationLabel) {
                const normAlamat = normalisasiTeksWilayah(alamat);
                const normTujuan = normalisasiTeksWilayah(destinationLabel);
                if (!normAlamat || !normTujuan) return null;

                const awalanRegex = new RegExp('(?:^|\\s)(?:' + WILAYAH_AWALAN_JALAN.map(escapeRegexWilayah).join('|') + ')$');
                let workingAlamat = normAlamat;

                for (const group of WILAYAH_KONFLIK_GROUPS) {
                    if (!Array.isArray(group.terms) || group.terms.length === 0) continue;
                    const termsPattern = group.terms.map(escapeRegexWilayah).join('|');
                    const re = new RegExp('\\b(?:' + termsPattern + ')\\b', 'g');
                    const matches = Array.from(workingAlamat.matchAll(re));
                    if (matches.length === 0) continue;

                    let hasNonStreetMention = false;
                    for (const m of matches) {
                        const before = workingAlamat.slice(0, m.index).trimEnd();
                        if (before !== '' && awalanRegex.test(before)) {
                            continue;
                        }
                        hasNonStreetMention = true;
                        break;
                    }

                    if (!hasNonStreetMention) continue;

                    for (const m of matches) {
                        const start = m.index;
                        const len = m[0].length;
                        workingAlamat = workingAlamat.slice(0, start) + ' '.repeat(len) + workingAlamat.slice(start + len);
                    }

                    const tujuanRe = new RegExp('\\b(?:' + termsPattern + ')\\b');
                    if (!tujuanRe.test(normTujuan)) {
                        const tujuanRingkas = ringkasLabelTujuanWilayah(destinationLabel);
                        return {
                            region: group.label,
                            destinationShort: tujuanRingkas,
                            message: `Detail alamat menyebut ${group.label}, berbeda dengan tujuan (${tujuanRingkas}).`
                        };
                    }
                }

                return null;
            }

            function cekKonflikWilayahAlamat(alamat, destinationLabel) {
                const detail = cekKonflikWilayahAlamatDetail(alamat, destinationLabel);
                return detail ? detail.message : null;
            }

            const alamatEl = document.getElementById('alamatPengiriman');
            const statusAlamatEl = document.getElementById('statusAlamat');
            const destLabelEl = document.getElementById('ongkirDestinationLabel');
            const btnPakaiAlamatProfil = document.getElementById('btnPakaiAlamatProfil');

            function perbaruiStatusKonflikAlamat() {
                const alamatVal = (alamatEl?.value || '').trim();
                const destLabelVal = (destLabelEl?.value || '').trim();
                const konflik = cekKonflikWilayahAlamat(alamatVal, destLabelVal);

                if (alamatEl) {
                    alamatEl.classList.toggle('is-invalid', Boolean(konflik));
                }
                if (statusAlamatEl) {
                    if (konflik) {
                        statusAlamatEl.classList.add('is-error');
                        statusAlamatEl.textContent = konflik;
                    } else {
                        statusAlamatEl.classList.remove('is-error');
                        statusAlamatEl.textContent = 'Isi detail jalan, nomor rumah, RT/RW, atau patokan sesuai wilayah tujuan di atas.';
                    }
                }
                return konflik;
            }

            if (alamatEl) {
                alamatEl.addEventListener('input', perbaruiStatusKonflikAlamat);
            }
            if (inputTujuan) {
                inputTujuan.addEventListener('input', perbaruiStatusKonflikAlamat);
            }
            if (btnPakaiAlamatProfil && alamatEl) {
                btnPakaiAlamatProfil.addEventListener('click', () => {
                    alamatEl.value = ALAMAT_PROFIL_DEFAULT;
                    alamatEl.focus();
                    perbaruiStatusKonflikAlamat();
                });
            }

            if (formCheckout) {
                formCheckout.addEventListener('submit', function (e) {
                    const alamatVal = (alamatEl?.value || '').trim();
                    const destVal = (document.getElementById('ongkirDestinationId')?.value || '').trim();
                    const destLabelVal = (destLabelEl?.value || '').trim();
                    const hargaVal = (document.getElementById('ongkirHarga')?.value || '').trim();
                    if (alamatVal.length < 5) {
                        e.preventDefault();
                        showAlertModal(
                            'Alamat Belum Lengkap',
                            {
                                message: 'Isi detail alamat minimal 5 karakter (jalan, nomor rumah, atau patokan).',
                                confirmText: 'Isi Alamat'
                            },
                            function () {
                                alamatEl?.focus();
                            }
                        );
                        return;
                    }
                    if (!destVal || !destLabelVal || hargaVal === '' || ongkirTerpilih === null) {
                        e.preventDefault();
                        showAlertModal(
                            'Pengiriman Belum Lengkap',
                            {
                                message: 'Pilih kecamatan tujuan dan layanan pengiriman terlebih dahulu.',
                                confirmText: 'Mengerti'
                            }
                        );
                        return;
                    }
                    const konflikDetail = cekKonflikWilayahAlamatDetail(alamatVal, destLabelVal);
                    if (konflikDetail) {
                        e.preventDefault();
                        perbaruiStatusKonflikAlamat();
                        showAlertModal(
                            'Alamat Tidak Sesuai',
                            {
                                message: 'Detail alamat menyebut wilayah yang berbeda dari tujuan pengiriman.',
                                details: [
                                    { label: 'Wilayah Tujuan', value: konflikDetail.destinationShort },
                                    { label: 'Di Detail Alamat', value: konflikDetail.region, isConflict: true }
                                ],
                                confirmText: 'Perbaiki Alamat'
                            },
                            function () {
                                alamatEl?.focus();
                            }
                        );
                    }
                });
            }
        </script>

        <script>
            (() => {
                const cari = document.getElementById('cariTujuan');
                const saran = document.getElementById('saranLokasi');
                const idTujuan = document.getElementById('idTujuan');
                const status = document.getElementById('statusLokasi');
                const chips = document.querySelectorAll('.quick-chip[data-lokasi-q]');
                let timer; let controller; let versiPencarian = 0; let activeIndex = -1;

                function resetTujuan() {
                    idTujuan.value = '';
                    status.classList.remove('is-selected');
                    const destInput = document.getElementById('ongkirDestinationId');
                    if (destInput) destInput.value = '';
                    const labelInput = document.getElementById('ongkirDestinationLabel');
                    if (labelInput) labelInput.value = '';
                    idTujuan.dispatchEvent(new Event('input', { bubbles: true }));
                }

                function tutupSaran() {
                    saran.replaceChildren();
                    saran.hidden = true;
                    activeIndex = -1;
                }

                function pilihSaranLokasi(id, label) {
                    cari.value = label;
                    tutupSaran();
                    idTujuan.value = String(id);
                    const destInput = document.getElementById('ongkirDestinationId');
                    if (destInput) destInput.value = String(id);
                    const labelInput = document.getElementById('ongkirDestinationLabel');
                    if (labelInput) labelInput.value = label;
                    idTujuan.dispatchEvent(new Event('input', { bubbles: true }));
                    status.classList.add('is-selected');
                    status.textContent = 'Wilayah tujuan dipilih. Ketik ulang di kolom ini jika ingin mengganti.';
                    cekOngkirUntukTujuan(String(id));
                }

                function updateActiveItem(items) {
                    items.forEach((btn, idx) => {
                        btn.classList.toggle('active', idx === activeIndex);
                    });
                    if (activeIndex >= 0 && items[activeIndex]) {
                        items[activeIndex].scrollIntoView({ block: 'nearest' });
                    }
                }

                function jalankanPencarianLokasi(keywordRaw) {
                    clearTimeout(timer);
                    if (controller) controller.abort();
                    const versi = ++versiPencarian;
                    const keyword = keywordRaw.trim();
                    resetTujuan();
                    tutupSaran();
                    if (keyword.length < 3) {
                        status.textContent = 'Ketik minimal 3 karakter, lalu pilih wilayah dari daftar saran.';
                        return;
                    }
                    status.textContent = 'Mencari saran lokasi...';
                    timer = setTimeout(async () => {
                        controller = new AbortController();
                        try {
                            const response = await fetch('cari_lokasi.php?q=' + encodeURIComponent(keyword), {
                                signal: controller.signal,
                                cache: 'no-store',
                                headers: { 'Accept': 'application/json' }
                            });
                            const result = await parseJsonResponse(response, 'Pencarian gagal.');
                            if (versi !== versiPencarian) return;
                            const lokasi = result.data || [];
                            if (!Array.isArray(lokasi) || lokasi.length === 0) {
                                status.textContent = 'Lokasi tidak ditemukan. Coba kata kunci kecamatan/kota lain.';
                                return;
                            }
                            saran.replaceChildren();
                            lokasi.forEach(item => {
                                const id = Number(item.id);
                                const label = String(item.label || '').trim();
                                if (!Number.isSafeInteger(id) || id <= 0 || !label) return;
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.className = 'lokasi-suggestion-item';
                                btn.setAttribute('role', 'option');
                                btn.textContent = label;
                                btn.addEventListener('click', () => pilihSaranLokasi(id, label));
                                saran.appendChild(btn);
                            });
                            if (saran.children.length > 0) {
                                saran.hidden = false;
                                activeIndex = -1;
                                status.textContent = 'Pilih salah satu saran lokasi di bawah.';
                            } else {
                                status.textContent = 'Lokasi tidak ditemukan.';
                            }
                        } catch (error) {
                            if (error.name === 'AbortError') return;
                            if (versi === versiPencarian) {
                                status.textContent = error.message || 'Gagal mencari lokasi. Coba lagi.';
                            }
                        }
                    }, 300);
                }

                cari.addEventListener('input', () => jalankanPencarianLokasi(cari.value));

                cari.addEventListener('keydown', (e) => {
                    if (saran.hidden) return;
                    const items = Array.from(saran.querySelectorAll('.lokasi-suggestion-item'));
                    if (items.length === 0) return;
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        activeIndex = (activeIndex + 1) % items.length;
                        updateActiveItem(items);
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        activeIndex = (activeIndex - 1 + items.length) % items.length;
                        updateActiveItem(items);
                    } else if (e.key === 'Enter' && activeIndex >= 0 && items[activeIndex]) {
                        e.preventDefault();
                        items[activeIndex].click();
                    } else if (e.key === 'Escape') {
                        tutupSaran();
                    }
                });

                chips.forEach(chip => {
                    chip.addEventListener('click', () => {
                        const q = chip.getAttribute('data-lokasi-q') || '';
                        cari.value = q;
                        cari.focus();
                        jalankanPencarianLokasi(q);
                    });
                });

                document.addEventListener('click', (e) => {
                    if (!e.target.closest('.lokasi-autocomplete') && !e.target.closest('.quick-chips')) {
                        saran.hidden = true;
                    }
                });
            })();
        </script>
    </div>

    <div id="customModal" class="custom-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="customModalTitle" aria-describedby="customModalMessage" hidden>
        <div class="custom-modal-card">
            <div class="custom-modal-head">
                <div class="custom-modal-icon" id="customModalIcon" aria-hidden="true">!</div>
                <h3 class="custom-modal-title" id="customModalTitle">Pemberitahuan</h3>
            </div>
            <p class="custom-modal-message" id="customModalMessage"></p>
            <div class="custom-modal-detail" id="customModalDetail" hidden></div>
            <div class="custom-modal-actions">
                <button type="button" class="custom-modal-btn custom-modal-btn-secondary" id="customModalCancel" hidden>Batal</button>
                <button type="button" class="custom-modal-btn custom-modal-btn-primary" id="customModalConfirm">Mengerti</button>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const overlay = document.getElementById('customModal');
            const iconEl = document.getElementById('customModalIcon');
            const titleEl = document.getElementById('customModalTitle');
            const msgEl = document.getElementById('customModalMessage');
            const detailEl = document.getElementById('customModalDetail');
            const btnCancel = document.getElementById('customModalCancel');
            const btnConfirm = document.getElementById('customModalConfirm');

            let onConfirmCb = null;
            let onCloseCb = null;
            let lastFocusedEl = null;

            function renderDetails(details) {
                if (!detailEl) return;
                detailEl.replaceChildren();
                if (!Array.isArray(details) || details.length === 0) {
                    detailEl.hidden = true;
                    return;
                }
                details.forEach((item) => {
                    if (!item || !item.label) return;
                    const row = document.createElement('div');
                    row.className = 'custom-modal-detail-row';

                    const labelSpan = document.createElement('span');
                    labelSpan.className = 'custom-modal-detail-label';
                    labelSpan.textContent = String(item.label);

                    const valueSpan = document.createElement('span');
                    valueSpan.className = 'custom-modal-detail-value' + (item.isConflict ? ' is-conflict' : '');
                    valueSpan.textContent = String(item.value || '-');

                    row.appendChild(labelSpan);
                    row.appendChild(valueSpan);
                    detailEl.appendChild(row);
                });
                detailEl.hidden = detailEl.children.length === 0;
            }

            function closeModal(confirmed) {
                overlay.classList.remove('is-open');
                overlay.hidden = true;
                const confirmFn = onConfirmCb;
                const closeFn = onCloseCb;
                const prevFocus = lastFocusedEl;
                onConfirmCb = null;
                onCloseCb = null;
                lastFocusedEl = null;

                if (confirmed && typeof confirmFn === 'function') {
                    confirmFn();
                    return;
                }
                if (typeof closeFn === 'function') {
                    closeFn();
                } else if (prevFocus && typeof prevFocus.focus === 'function') {
                    prevFocus.focus();
                }
            }

            window.showAlertModal = function (title, messageOrOptions, onClose) {
                lastFocusedEl = document.activeElement;
                const opts = (typeof messageOrOptions === 'object' && messageOrOptions !== null)
                    ? messageOrOptions
                    : { message: String(messageOrOptions || '') };

                iconEl.textContent = '!';
                titleEl.textContent = String(title || 'Pemberitahuan');
                msgEl.textContent = String(opts.message || '');
                renderDetails(opts.details);
                btnCancel.hidden = true;
                btnConfirm.textContent = String(opts.confirmText || 'Mengerti');
                onConfirmCb = null;
                onCloseCb = typeof onClose === 'function' ? onClose : null;
                overlay.hidden = false;
                requestAnimationFrame(() => overlay.classList.add('is-open'));
                btnConfirm.focus();
            };

            window.showConfirmModal = function (title, message, onConfirm) {
                lastFocusedEl = document.activeElement;
                iconEl.textContent = '?';
                titleEl.textContent = String(title || 'Konfirmasi');
                msgEl.textContent = String(message || '');
                renderDetails([]);
                btnCancel.hidden = false;
                btnConfirm.textContent = 'Ya, Hapus';
                onConfirmCb = typeof onConfirm === 'function' ? onConfirm : null;
                onCloseCb = null;
                overlay.hidden = false;
                requestAnimationFrame(() => overlay.classList.add('is-open'));
                btnCancel.focus();
            };

            btnConfirm.addEventListener('click', () => closeModal(true));
            btnCancel.addEventListener('click', () => closeModal(false));

            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) closeModal(false);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !overlay.hidden) {
                    closeModal(false);
                }
            });
        })();
    </script>

</body>
</html>
