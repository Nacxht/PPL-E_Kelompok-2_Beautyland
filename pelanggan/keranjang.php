<?php
session_start();

// PROTEKSI HALAMAN
if (
    !isset($_SESSION['user']) ||
    $_SESSION['role'] !== 'pelanggan'
){
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';

$id_pelanggan = $_SESSION['id_pelanggan'];


// ======================================
// TAMBAH KE KERANJANG
// ======================================
if(isset($_POST['id_produk'])){

    $id_produk = $_POST['id_produk'];

    // CEK PRODUK SUDAH ADA ATAU BELUM
    $cek = mysqli_query($conn, "
        SELECT *
        FROM keranjang
        WHERE
            id_pelanggan='$id_pelanggan'
            AND id_produk='$id_produk'
    ");

    // JIKA SUDAH ADA → TAMBAH JUMLAH
    if(mysqli_num_rows($cek) > 0){

        mysqli_query($conn, "
            UPDATE keranjang
            SET jumlah = jumlah + 1
            WHERE
                id_pelanggan='$id_pelanggan'
                AND id_produk='$id_produk'
        ");

    }else{

        // JIKA BELUM ADA → INSERT
        mysqli_query($conn, "
            INSERT INTO keranjang
            (
                id_pelanggan,
                id_produk,
                jumlah
            )
            VALUES
            (
                '$id_pelanggan',
                '$id_produk',
                1
            )
        ");
    }

    header("Location: keranjang.php");
    exit;
}

// ======================================
// TAMBAH JUMLAH
// ======================================
if(isset($_GET['tambah'])){

    $id_keranjang = $_GET['tambah'];

    mysqli_query($conn, "
        UPDATE keranjang
        SET jumlah = jumlah + 1
        WHERE id_keranjang='$id_keranjang'
    ");

    header("Location: keranjang.php");
    exit;
}


// ======================================
// KURANG JUMLAH
// ======================================
if(isset($_GET['kurang'])){

    $id_keranjang = (int)$_GET['kurang'];

    if ($id_keranjang > 0) {
        $stmt_cek = $conn->prepare("
            SELECT jumlah
            FROM keranjang
            WHERE id_keranjang = ? AND id_pelanggan = ?
        ");
        $stmt_cek->bind_param("ii", $id_keranjang, $id_pelanggan);
        $stmt_cek->execute();
        $dataJumlah = $stmt_cek->get_result()->fetch_assoc();
        $stmt_cek->close();

        if ($dataJumlah && (int)$dataJumlah['jumlah'] > 1) {
            $stmt_upd = $conn->prepare("
                UPDATE keranjang
                SET jumlah = jumlah - 1
                WHERE id_keranjang = ? AND id_pelanggan = ?
            ");
            $stmt_upd->bind_param("ii", $id_keranjang, $id_pelanggan);
            $stmt_upd->execute();
            $stmt_upd->close();
        }
    }

    header("Location: keranjang.php");
    exit;
}

// ======================================
// HAPUS ITEM
// ======================================
if(isset($_GET['hapus'])){

    $id_keranjang = $_GET['hapus'];

    mysqli_query($conn, "
        DELETE FROM keranjang
        WHERE id_keranjang='$id_keranjang'
    ");

    header("Location: keranjang.php");
    exit;
}


// ======================================
// AMBIL DATA KERANJANG
// ======================================
$data = mysqli_query($conn, "
    SELECT
        k.*,
        p.nama_produk,
        p.harga,
        p.gambar
    FROM keranjang k
    JOIN produk p
    ON k.id_produk = p.id_produk
    WHERE k.id_pelanggan='$id_pelanggan'
    ORDER BY k.id_keranjang DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Keranjang Saya - Beautyland</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">

<style>
.cart-container{
    display:grid;
    grid-template-columns:2fr 1fr;
    gap:26px;
    align-items:start;
}

.cart-items{
    background:var(--surface-pure);
    border:1px solid var(--border-subtle);
    border-radius:18px;
    padding:4px 24px;
    box-shadow:var(--shadow-soft);
}

.cart-item{
    padding:18px 0;
    border-bottom:1px solid var(--divider-line);
    display:flex;
    align-items:center;
    gap:18px;
}

.cart-item:last-child{
    border-bottom:none;
}

.checkbox-item{
    width:19px;
    height:19px;
    accent-color:var(--brand-primary);
    cursor:pointer;
    flex-shrink:0;
}

.cart-item img{
    width:74px;
    height:74px;
    object-fit:cover;
    border-radius:12px;
    background:var(--surface-soft);
    border:1px solid var(--divider-line);
    flex-shrink:0;
}

.cart-info{
    flex:1;
    min-width:0;
}

.cart-info h4{
    font-size:15.5px;
    color:var(--text-main);
    margin-bottom:3px;
    font-weight:600;
}

.cart-info p{
    color:var(--text-muted);
    font-size:13.5px;
}

.qty-stepper{
    display:inline-flex;
    align-items:center;
    gap:4px;
    background:var(--surface-soft);
    border:1px solid var(--input-border);
    border-radius:999px;
    padding:3px 4px;
}

.qty-btn{
    width:28px;
    height:28px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    border-radius:50%;
    text-decoration:none;
    color:var(--text-main);
    font-weight:600;
    font-size:16px;
    line-height:1;
    transition:background 0.18s ease, color 0.18s ease;
}

.qty-btn:hover{
    background:var(--primary-soft-bg);
    color:var(--brand-primary);
}

.qty-val{
    min-width:24px;
    text-align:center;
    font-weight:600;
    font-size:14px;
    color:var(--text-main);
    font-variant-numeric:tabular-nums;
}

.cart-subtotal{
    font-weight:700;
    color:var(--text-main);
    font-size:15.5px;
    min-width:112px;
    text-align:right;
    font-variant-numeric:tabular-nums;
}

.btn-hapus{
    background:transparent;
    color:var(--text-muted);
    border:none;
    padding:6px 10px;
    border-radius:8px;
    text-decoration:none;
    font-size:13px;
    font-weight:600;
    transition:background 0.2s ease, color 0.2s ease;
}

.btn-hapus:hover{
    background:var(--danger-soft-bg);
    color:var(--danger-soft-text);
}

.summary-box{
    padding:26px;
    border-radius:18px;
    position:sticky;
    top:90px;
}

.summary-box h3{
    font-family:var(--font-display);
    font-size:20px;
    margin-bottom:20px;
    padding-bottom:12px;
    border-bottom:1px solid var(--divider-line);
    color:var(--text-main);
}

.summary-row{
    display:flex;
    justify-content:space-between;
    margin-bottom:14px;
    color:var(--text-secondary);
    font-size:14px;
}

.summary-total{
    display:flex;
    justify-content:space-between;
    margin-top:18px;
    padding-top:18px;
    border-top:1px dashed rgba(30,20,24,0.16);
    font-weight:700;
    font-size:18px;
    color:var(--brand-primary);
    font-variant-numeric:tabular-nums;
}

.btn-checkout{
    width:100%;
    padding:14px;
    border-radius:999px;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
    margin-top:22px;
}

.empty-cart{
    text-align:center;
    padding:54px 24px;
    background:var(--surface-pure);
    border-radius:18px;
    color:var(--text-muted);
    border:1px solid var(--border-subtle);
}

/* Custom Modal */
.custom-modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(30,20,24,0.42);
    backdrop-filter:blur(4px);
    -webkit-backdrop-filter:blur(4px);
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
    z-index:9999;
    opacity:0;
    visibility:hidden;
    transition:opacity 0.2s ease, visibility 0.2s ease;
}

.custom-modal-overlay.is-open{
    opacity:1;
    visibility:visible;
}

.custom-modal-card{
    background:var(--surface-pure);
    border:1px solid var(--border-subtle);
    border-radius:20px;
    padding:24px 24px 22px;
    width:100%;
    max-width:410px;
    box-shadow:0 22px 52px rgba(30,20,24,0.16);
    transform:translateY(8px) scale(0.97);
    transition:transform 0.22s var(--ease-editorial);
    text-align:left;
    box-sizing:border-box;
}

.custom-modal-overlay.is-open .custom-modal-card{
    transform:translateY(0) scale(1);
}

.custom-modal-head{
    display:flex;
    align-items:center;
    gap:12px;
    padding-bottom:14px;
    margin-bottom:14px;
    border-bottom:1px solid var(--divider-line);
}

.custom-modal-icon{
    width:38px;
    height:38px;
    border-radius:50%;
    background:var(--primary-soft-bg);
    border:1px solid var(--border-rose);
    color:var(--brand-primary);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:16px;
    font-weight:700;
    flex-shrink:0;
}

.custom-modal-title{
    font-family:var(--font-display);
    font-size:19px;
    font-weight:700;
    color:var(--text-main);
    margin:0;
    line-height:1.25;
}

.custom-modal-message{
    font-size:14px;
    color:var(--text-secondary);
    line-height:1.55;
    margin:0 0 18px 0;
    word-break:break-word;
}

.custom-modal-actions{
    display:flex;
    gap:10px;
    justify-content:flex-end;
}

.custom-modal-btn{
    flex:1;
    padding:11px 18px;
    border-radius:999px;
    border:none;
    font-family:var(--font-body);
    font-size:13.5px;
    font-weight:600;
    cursor:pointer;
    transition:transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
}

.custom-modal-btn-primary{
    background:linear-gradient(135deg, var(--brand-rose), var(--brand-primary));
    color:#ffffff;
    box-shadow:0 6px 16px rgba(200,50,100,0.2);
}

.custom-modal-btn-primary:hover{
    filter:brightness(1.03);
    box-shadow:0 8px 20px rgba(200,50,100,0.26);
}

.custom-modal-btn-secondary{
    background:var(--surface-soft);
    color:var(--text-secondary);
    border:1px solid var(--border-subtle);
}

.custom-modal-btn-secondary:hover{
    background:var(--surface-muted);
    color:var(--text-main);
}

@media (max-width: 767px){
    .cart-items{
        padding:2px 16px;
        border-radius:16px;
    }

    .cart-item{
        flex-wrap:wrap;
        gap:12px;
        padding:16px 0;
    }

    .cart-item img{
        width:64px;
        height:64px;
    }

    .cart-info{
        flex:1 1 calc(100% - 108px);
    }

    .cart-subtotal{
        text-align:left;
        min-width:0;
    }

    .btn-hapus{
        margin-left:auto;
    }

    .summary-box{
        position:static;
    }
}

</style>

</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

<div class="main">

    <div class="topbar-modern">

        <div class="header-text">
            <h1>Keranjang Belanja</h1>

            <p>
                Pilih produk yang ingin kamu checkout
            </p>

        </div>

    </div>

<?php if(mysqli_num_rows($data) > 0): ?>

<form action="check_out.php" method="POST" id="formCheckout">

<div class="cart-container">

    <!-- LIST PRODUK -->
    <div class="cart-items">

        <?php while($row = mysqli_fetch_assoc($data)): ?>

        <?php
            $subtotal = $row['harga'] * $row['jumlah'];
        ?>

        <div class="cart-item">

            <!-- CHECKBOX -->
            <input
                type="checkbox"
                name="pilih_produk[]"
                value="<?= $row['id_produk']; ?>"
                class="checkbox-item pilih-item"
                data-harga="<?= $subtotal; ?>"
                data-jumlah="<?= $row['jumlah']; ?>"
            >

            <!-- GAMBAR -->
            <img src="<?= BASE_URL ?>/assets/gambar/<?= rawurlencode((string)$row['gambar']); ?>" alt="<?= htmlspecialchars((string)$row['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>">

            <!-- INFO -->
            <div class="cart-info">

                <h4><?= $row['nama_produk']; ?></h4>

                <p>
                    Rp <?= number_format($row['harga'],0,',','.'); ?>
                    / pcs
                </p>

            </div>

            <!-- JUMLAH -->
            <div class="qty-stepper">
                <!-- MINUS -->
                <a href="<?= BASE_URL ?>/pelanggan/keranjang.php?kurang=<?= $row['id_keranjang']; ?>"
                onclick="if (<?= (int)$row['jumlah']; ?> <= 1) { showAlertModal('Jumlah Minimal', 'Minimal 1'); return false; }"
                class="qty-btn" aria-label="Kurangi jumlah">-</a>

                <!-- JUMLAH -->
                <span class="qty-val"><?= $row['jumlah']; ?></span>

                <!-- PLUS -->
                <a href="<?= BASE_URL ?>/pelanggan/keranjang.php?tambah=<?= $row['id_keranjang']; ?>"
                class="qty-btn" aria-label="Tambah jumlah">+</a>
            </div>

            <!-- SUBTOTAL -->
            <div class="cart-subtotal">

                Rp <?= number_format($subtotal,0,',','.'); ?>

            </div>

            <!-- HAPUS -->
            <a
                href="<?= BASE_URL ?>/pelanggan/keranjang.php?hapus=<?= $row['id_keranjang']; ?>"
                class="btn-hapus"
                onclick="const url = this.href; showConfirmModal('Hapus Produk', 'Yakin ingin menghapus item ini dari keranjang?', function() { window.location.href = url; }); return false;"
            >
                Hapus
            </a>

        </div>

        <?php endwhile; ?>

    </div>



    <!-- RINGKASAN -->
    <div class="summary-box">

        <h3>Ringkasan Belanja</h3>

        <div class="summary-row">

            <span>Total Barang</span>

            <span id="total-item">
                0 item
            </span>

        </div>

        <div class="summary-row">

            <span>Biaya Pengiriman</span>

            <span style="color:var(--teal-soft-text); font-weight:600;">
                Gratis
            </span>

        </div>

        <div class="summary-total">

            <span>Total Bayar</span>

            <span id="total-harga">
                Rp 0
            </span>

        </div>

        <button class="btn-checkout">
            Lanjut ke Pembayaran
        </button>

    </div>

</div>

</form>

<?php else: ?>

<div class="empty-cart">

    <h3 style="
        font-family:'Playfair Display',serif;
        color:#1a0a12;
        font-size:22px;
        margin-bottom:10px;
    ">
        Keranjangmu masih kosong 
    </h3>

    <p style="margin-bottom:20px;">
        Yuk lihat produk skincare favoritmu!
    </p>

    <a href="<?= BASE_URL ?>/pelanggan/produk_user.php"
       style="
       background:#ff4f81;
       color:white;
       padding:10px 20px;
       border-radius:10px;
       text-decoration:none;
       font-weight:500;
    ">
        Mulai Belanja
    </a>

</div>

<?php endif; ?>

</div>


<div id="customModal" class="custom-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="customModalTitle" aria-describedby="customModalMessage" hidden>
    <div class="custom-modal-card">
        <div class="custom-modal-head">
            <div class="custom-modal-icon" id="customModalIcon" aria-hidden="true">!</div>
            <h3 class="custom-modal-title" id="customModalTitle">Pemberitahuan</h3>
        </div>
        <p class="custom-modal-message" id="customModalMessage"></p>
        <div class="custom-modal-actions">
            <button type="button" class="custom-modal-btn custom-modal-btn-secondary" id="customModalCancel" hidden>Batal</button>
            <button type="button" class="custom-modal-btn custom-modal-btn-primary" id="customModalConfirm">Mengerti</button>
        </div>
    </div>
</div>

<!-- JAVASCRIPT -->
<script>

(() => {
    const overlay = document.getElementById('customModal');
    const iconEl = document.getElementById('customModalIcon');
    const titleEl = document.getElementById('customModalTitle');
    const msgEl = document.getElementById('customModalMessage');
    const btnCancel = document.getElementById('customModalCancel');
    const btnConfirm = document.getElementById('customModalConfirm');

    let onConfirmCb = null;
    let onCloseCb = null;
    let lastFocusedEl = null;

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

    window.showAlertModal = function (title, message, onClose) {
        lastFocusedEl = document.activeElement;
        iconEl.textContent = '!';
        titleEl.textContent = String(title || 'Pemberitahuan');
        msgEl.textContent = String(message || '');
        btnCancel.hidden = true;
        btnConfirm.textContent = 'Mengerti';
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

const checkbox = document.querySelectorAll('.pilih-item');

const totalHarga = document.getElementById('total-harga');

const totalItem = document.getElementById('total-item');

const formCheckout = document.getElementById('formCheckout');


// HITUNG TOTAL
function hitungTotal(){

    let total = 0;

    let item = 0;

    checkbox.forEach(function(box){

        if(box.checked){

            total += parseInt(box.dataset.harga);

            item += parseInt(box.dataset.jumlah);

        }

    });

    totalHarga.innerHTML =
        'Rp ' + total.toLocaleString('id-ID');

    totalItem.innerHTML =
        item + ' item';
}


// EVENT CHECKBOX
checkbox.forEach(function(box){

    box.addEventListener('change', hitungTotal);

});


// VALIDASI SUBMIT
if (formCheckout) {
    formCheckout.addEventListener('submit', function(e){

        let adaDipilih = false;

        checkbox.forEach(function(box){

            if(box.checked){

                adaDipilih = true;

            }

        });

        if(!adaDipilih){

            e.preventDefault();

            showAlertModal('Belum Ada Produk', 'Pilih minimal 1 produk terlebih dahulu!');

        }

    });
}

</script>

</body>
</html>