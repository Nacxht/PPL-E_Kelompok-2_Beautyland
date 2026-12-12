<?php
session_start();

// Cek apakah user sudah login dan rolenya admin
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';


// ======================================
// SEARCH PRODUK
// ======================================
$search = $_GET['search'] ?? '';

if($search != ''){

    $query = mysqli_query($conn, "
        SELECT *
        FROM produk
        WHERE nama_produk LIKE '%$search%'
        ORDER BY id_produk DESC
    ");

}else{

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

<title>Produk - Beautyland</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">

<style>
/* ACTION */
.header-actions{
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}

/* SEARCH BAR */
.search-form{
    display:flex;
    align-items:center;
    width:360px;
}

.search-form input{
    flex:1;
    border:none;
    outline:none;
    padding:10px 12px;
    font-size:14px;
    background:transparent;
    font-family:var(--font-body);
    color:var(--text-main);
}

.search-form button{
    width:40px;
    height:40px;
    border:none;
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    flex-shrink:0;
}

/* BUTTON TAMBAH */
.btn-add{
    text-decoration:none;
    padding:11px 20px;
    border-radius:999px;
    font-size:13.5px;
    font-weight:600;
    white-space:nowrap;
}

/* CARD */
.card-box{
    border-radius:18px;
    padding:24px 26px;
}

.card-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
    padding-bottom:12px;
    border-bottom:1px solid var(--divider-line);
}

.card-header h3{
    font-family:var(--font-display);
    font-size:20px;
    color:var(--text-main);
}

td{
    padding:15px 14px;
    font-size:14px;
    color:var(--text-secondary);
    vertical-align:middle;
}

/* IMAGE */
.product-img{
    width:54px;
    height:54px;
    border-radius:12px;
    object-fit:cover;
    border:1px solid var(--divider-line);
}

/* PRODUCT */
.product-name{
    font-weight:600;
    color:var(--text-main);
}

/* BADGE */
.badge-stok{
    padding:5px 12px;
    border-radius:999px;
    font-family:var(--font-body);
    font-size:11px;
    font-weight:600;
    display:inline-block;
}

/* BUTTON AKSI */
.btn-action{
    padding:7px 14px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
    text-decoration:none;
    margin-right:6px;
    display:inline-block;
    transition:0.2s;
}

.btn-edit{
    background:var(--primary-soft-bg);
    color:var(--brand-primary);
    border:1px solid rgba(255,79,129,0.2);
}

.btn-edit:hover{
    background:var(--brand-primary);
    color:white;
}

.btn-delete{
    background:var(--danger-soft-bg);
    color:var(--danger-soft-text);
    border:1px solid rgba(220,38,38,0.18);
}

.btn-delete:hover{
    background:#DC2626;
    color:white;
}

/* EMPTY */
.empty{
    text-align:center;
    padding:40px;
    color:var(--text-muted);
}

</style>

</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

<div class="main">

    <div class="topbar-modern">

        <div class="header-text">
            <h1>Daftar Produk</h1>

            <p>
                Kelola katalog dan stok skincare Beautyland
            </p>

        </div>


        <div class="header-actions">

            <!-- SEARCH -->
            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Cari produk skincare..."
                    value="<?= $_GET['search'] ?? ''; ?>"
                >

                <button type="submit" aria-label="Cari produk">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </button>

            </form>


            <!-- BUTTON -->
            <a href="<?= BASE_URL ?>/admin/tambah_produk.php" class="btn-add">

                + Tambah Baru

            </a>

        </div>

    </div>



    <!-- TABLE -->
    <div class="card-box">

        <div class="card-header">

            <h3>Semua Produk</h3>

        </div>


        <div class="table-responsive">
        <table>

            <thead>

                <tr>

                    <th width="5%">No</th>
                    <th width="10%">Foto</th>
                    <th width="30%">Nama Produk</th>
                    <th width="15%">Harga</th>
                    <th width="15%">Stok</th>
                    <th width="25%">Aksi</th>

                </tr>

            </thead>

            <tbody>

            <?php
            if(mysqli_num_rows($query) > 0){

                $no = 1;

                while($row = mysqli_fetch_assoc($query)){

                    $stok_class = (
                        $row['stok'] > 5
                    ) ? 'badge-stok' : 'badge-stok tipis';
            ?>

                <tr>

                    <td><?= $no++; ?></td>

                    <td>

                        <img
                            src="<?= BASE_URL ?>/assets/gambar/<?= rawurlencode((string)$row['gambar']); ?>"
                            alt="<?= htmlspecialchars((string)$row['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>"
                            class="product-img"
                        >

                    </td>

                    <td class="product-name">

                        <?= $row['nama_produk']; ?>

                    </td>

                    <td style="font-weight:600;">

                        Rp <?= number_format(
                            $row['harga'],
                            0,
                            ',',
                            '.'
                        ); ?>

                    </td>

                    <td>

                        <span class="<?= $stok_class; ?>">

                            <?= $row['stok']; ?> Unit

                        </span>

                    </td>

                    <td>

                        <a
                            href="<?= BASE_URL ?>/admin/edit_produk.php?id=<?= $row['id_produk']; ?>"
                            class="btn-action btn-edit"
                        >
                            Edit
                        </a>

                        <a
                            href="<?= BASE_URL ?>/admin/hapus_produk.php?id=<?= $row['id_produk']; ?>"
                            class="btn-action btn-delete"
                            onclick="return confirm('Yakin ingin menghapus produk ini?')"
                        >
                            Hapus
                        </a>

                    </td>

                </tr>

            <?php
                }
            }else{
            ?>

                <tr>

                    <td colspan="6" class="empty">

                        Produk tidak ditemukan

                    </td>

                </tr>

            <?php } ?>

            </tbody>

        </table>
        </div>

    </div>

</div>

</body>
</html>