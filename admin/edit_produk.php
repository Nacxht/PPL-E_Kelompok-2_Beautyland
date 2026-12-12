<?php
session_start();

// Cek apakah user sudah login dan rolenya admin
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';

// Ambil ID produk dari URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data produk yang saat ini ada di database
$stmt_data = $conn->prepare("SELECT * FROM produk WHERE id_produk = ?");
$stmt_data->bind_param("i", $id);
$stmt_data->execute();
$data = $stmt_data->get_result()->fetch_assoc();

// Jika data tidak ditemukan, kembalikan ke halaman produk
if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='produk.php';</script>";
    exit;
}

// PROSES UPDATE DATA
if (isset($_POST['update'])) {
    $id_produk   = (int)($_POST['id_produk'] ?? 0);
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $harga       = (int)($_POST['harga'] ?? 0);
    $stok        = (int)($_POST['stok'] ?? 0);
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $gambar_lama = trim($_POST['gambar_lama'] ?? '');

    $ada_gambar = isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK && !empty($_FILES['gambar']['name']);
    $upload_error = isset($_FILES['gambar']['error']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE && $_FILES['gambar']['error'] !== UPLOAD_ERR_OK;

    $ada_perubahan = (
        $nama_produk !== ($data['nama_produk'] ?? '') ||
        $harga !== (int)($data['harga'] ?? 0) ||
        $stok !== (int)($data['stok'] ?? 0) ||
        $deskripsi !== ($data['deskripsi'] ?? '') ||
        $ada_gambar ||
        $upload_error
    );

    if ($ada_perubahan) {
        $update = false;

        if ($upload_error) {
            $error = "Gagal mengunggah gambar produk.";
        } elseif ($ada_gambar) {
            $gambar = basename($_FILES['gambar']['name']);
            $tmp    = $_FILES['gambar']['tmp_name'];
            $ukuran = (int)($_FILES['gambar']['size'] ?? 0);
            $ext    = strtolower(pathinfo($gambar, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed_ext, true) || @getimagesize($tmp) === false) {
                $error = "Format foto harus berupa gambar JPG, JPEG, PNG, atau WEBP!";
            } elseif ($ukuran > 2048000) {
                $error = "Ukuran gambar terlalu besar! Maksimal 2MB.";
            } else {
                $nama_gambar = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $gambar);
                $upload_dir  = __DIR__ . "/../assets/gambar/";

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (move_uploaded_file($tmp, $upload_dir . $nama_gambar)) {
                    if ($gambar_lama !== '' && file_exists($upload_dir . $gambar_lama)) {
                        unlink($upload_dir . $gambar_lama);
                    }

                    $stmt_update = $conn->prepare("
                        UPDATE produk
                        SET nama_produk = ?, deskripsi = ?, harga = ?, stok = ?, gambar = ?
                        WHERE id_produk = ?
                    ");
                    $stmt_update->bind_param("ssiisi", $nama_produk, $deskripsi, $harga, $stok, $nama_gambar, $id_produk);
                    $update = $stmt_update->execute();
                } else {
                    $error = "Gagal mengunggah gambar produk.";
                }
            }
        } else {
            $stmt_update = $conn->prepare("
                UPDATE produk
                SET nama_produk = ?, deskripsi = ?, harga = ?, stok = ?
                WHERE id_produk = ?
            ");
            $stmt_update->bind_param("ssiii", $nama_produk, $deskripsi, $harga, $stok, $id_produk);
            $update = $stmt_update->execute();
        }

        if ($update) {
            echo "<script>alert('Produk berhasil diperbarui!'); window.location='produk.php';</script>";
            exit;
        } elseif (!isset($error)) {
            $error = "Gagal memperbarui data di database.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Produk - Beautyland</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css">
  <style>
    /* Styling identik dengan tambah_produk.php */
    body { font-family: 'DM Sans', sans-serif; background-color: #fbf6f8; display: flex; }
    .main { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; }
    .topbar-modern { margin-bottom: 30px; }
    .header-text h1 { font-family: 'Playfair Display', serif; font-size: 28px; color: #1a0a12; margin-bottom: 6px; }
    .header-text p { color: #8a6070; font-size: 14px; }
    .card-box { background: #ffffff; border-radius: 20px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); max-width: 800px; }
    .error-msg { background: #fef2f2; color: #ef4444; padding: 12px 15px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; border: 1px solid #fee2e2; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .form-group { margin-bottom: 15px; }
    .form-group.full { grid-column: 1 / -1; }
    .form-group label { display: block; margin-bottom: 8px; color: #1a0a12; font-size: 13px; font-weight: 600; }
    .form-control { width: 100%; padding: 12px 15px; border: 1px solid #eee; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 14px; background: #fbf6f8; outline: none; transition: 0.2s; }
    .form-control:focus { background: #ffffff; border-color: #ff4f81; }
    textarea.form-control { height: 100px; resize: vertical; }
    .product-photo-section { text-align: center; margin-bottom: 28px; }
    .product-edit-wrap {
      position: relative;
      display: inline-block;
      width: 150px;
      height: 150px;
      border-radius: 18px;
      overflow: hidden;
      border: 4px solid #ffe4ee;
      cursor: pointer;
      background: #fbf6f8;
    }
    .product-edit-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
      transition: transform 0.25s ease;
    }
    .product-edit-wrap:hover img {
      transform: scale(1.05);
    }
    .product-inisial {
      width: 100%;
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #ff7aa2, #ff4f81);
      color: #ffffff;
      font-family: 'Playfair Display', serif;
      font-size: 48px;
      font-weight: 700;
      letter-spacing: 1px;
      text-transform: uppercase;
      user-select: none;
    }
    .product-overlay {
      position: absolute;
      inset: 0;
      background: rgba(26, 10, 18, 0.5);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 4px;
      color: #ffffff;
      opacity: 0;
      transition: opacity 0.25s ease;
      font-size: 12px;
      font-weight: 600;
    }
    .product-edit-wrap:hover .product-overlay {
      opacity: 1;
    }
    .product-photo-hint {
      margin-top: 10px;
      color: #8a6070;
      font-size: 12px;
    }
    .btn-submit { background: #ff4f81; color: white; border: none; padding: 12px 25px; border-radius: 10px; font-size: 14px; font-weight: 500; cursor: pointer; margin-top: 10px; display: inline-block; }
    .btn-submit:not(:disabled):hover { background: #e63e6d; }
    .btn-submit:disabled { background: #f5b8c9; cursor: not-allowed; opacity: 0.7; }
    .btn-kembali { background: #f0f0f0; color: #444; text-decoration: none; padding: 12px 25px; border-radius: 10px; font-size: 14px; font-weight: 500; margin-left: 10px; display: inline-block; }
    .btn-kembali:hover { background: #e0e0e0; }
  </style>
</head>
<body>

  <?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

  <div class="main">
    <div class="topbar-modern">
      <div class="header-text">
        <h1>Edit Produk</h1>
        <p>Perbarui informasi detail produk atau stok barang.</p>
      </div>
    </div>

    <div class="card-box">
      <?php if (isset($error)): ?>
        <div class="error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>

      <?php
      $punya_gambar = !empty($data['gambar']);
      $gambar_url = $punya_gambar
          ? BASE_URL . '/assets/gambar/' . htmlspecialchars($data['gambar'], ENT_QUOTES, 'UTF-8')
          : '';

      $nama_prod_teks = trim((string)($data['nama_produk'] ?? ''));
      $inisial_prod = '';
      if ($nama_prod_teks !== '') {
          $ambil_inisial = function ($teks) {
              return function_exists('mb_substr')
                  ? mb_strtoupper(mb_substr($teks, 0, 1))
                  : strtoupper(substr($teks, 0, 1));
          };
          $kata_prod = preg_split('/\s+/', $nama_prod_teks);
          $inisial_prod = $ambil_inisial($kata_prod[0]);
          if (count($kata_prod) > 1) {
              $inisial_prod .= $ambil_inisial($kata_prod[count($kata_prod) - 1]);
          }
      }
      ?>

      <div class="product-photo-section">
        <label for="gambar" class="product-edit-wrap" title="Ubah Foto Produk">
          <span id="preview-inisial" class="product-inisial"<?= $punya_gambar ? ' style="display:none;"' : ''; ?>><?= htmlspecialchars($inisial_prod, ENT_QUOTES, 'UTF-8'); ?></span>
          <img id="preview-foto"<?= $punya_gambar ? ' src="' . $gambar_url . '"' : ''; ?> alt="Foto Produk"<?= $punya_gambar ? '' : ' style="display:none;"'; ?>>
          <span class="product-overlay">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
            <span>Ubah Foto</span>
          </span>
        </label>
        <div class="product-photo-hint">Klik foto untuk mengganti gambar produk (JPG, PNG, WEBP, maks. 2MB)</div>
      </div>

      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id_produk" value="<?= (int)$data['id_produk']; ?>">
        <input type="hidden" name="gambar_lama" value="<?= htmlspecialchars((string)($data['gambar'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        <input
          type="file"
          name="gambar"
          id="gambar"
          accept="image/jpeg,image/png,image/webp"
          hidden
        >

        <div class="form-grid">
          <div class="form-group full">
            <label for="nama_produk">Nama Produk</label>
            <input type="text" name="nama_produk" id="nama_produk" class="form-control" value="<?= htmlspecialchars((string)$data['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>" required>
          </div>

          <div class="form-group">
            <label for="harga">Harga (Rp)</label>
            <input type="number" name="harga" id="harga" class="form-control" value="<?= (int)$data['harga']; ?>" required>
          </div>

          <div class="form-group">
            <label for="stok">Stok Produk</label>
            <input type="number" name="stok" id="stok" class="form-control" value="<?= (int)$data['stok']; ?>" required>
          </div>

          <div class="form-group full">
            <label for="deskripsi">Deskripsi Produk</label>
            <textarea name="deskripsi" id="deskripsi" class="form-control"><?= htmlspecialchars((string)$data['deskripsi'], ENT_QUOTES, 'UTF-8'); ?></textarea>
          </div>
        </div>

        <button type="submit" name="update" id="btn-submit" class="btn-submit" disabled>Simpan Perubahan</button>
        <a href="<?= BASE_URL ?>/admin/produk.php" class="btn-kembali">Batal</a>
      </form>
    </div>
  </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const namaInput = document.getElementById('nama_produk');
    const hargaInput = document.getElementById('harga');
    const stokInput = document.getElementById('stok');
    const deskripsiInput = document.getElementById('deskripsi');
    const gambarInput = document.getElementById('gambar');
    const btnSubmit = document.getElementById('btn-submit');
    const previewFoto = document.getElementById('preview-foto');
    const previewInisial = document.getElementById('preview-inisial');

    const punyaGambarAwal = <?= $punya_gambar ? 'true' : 'false'; ?>;
    const initialNama = namaInput.value.trim();
    const initialHarga = hargaInput.value.trim();
    const initialStok = stokInput.value.trim();
    const initialDeskripsi = deskripsiInput.value.trim();
    const initialGambarSrc = punyaGambarAwal ? previewFoto.src : '';

    function tampilkanFoto(src) {
        previewFoto.src = src;
        previewFoto.style.display = 'block';
        previewInisial.style.display = 'none';
    }

    function tampilkanInisial() {
        previewFoto.removeAttribute('src');
        previewFoto.style.display = 'none';
        previewInisial.style.display = 'flex';
    }

    function cekPerubahan() {
        const berubah = (
            namaInput.value.trim() !== initialNama ||
            hargaInput.value.trim() !== initialHarga ||
            stokInput.value.trim() !== initialStok ||
            deskripsiInput.value.trim() !== initialDeskripsi ||
            gambarInput.files.length > 0
        );
        btnSubmit.disabled = !berubah;
    }

    namaInput.addEventListener('input', cekPerubahan);
    hargaInput.addEventListener('input', cekPerubahan);
    stokInput.addEventListener('input', cekPerubahan);
    deskripsiInput.addEventListener('input', cekPerubahan);

    gambarInput.addEventListener('change', function () {
        if (gambarInput.files && gambarInput.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                tampilkanFoto(e.target.result);
            };
            reader.readAsDataURL(gambarInput.files[0]);
        } else if (punyaGambarAwal) {
            tampilkanFoto(initialGambarSrc);
        } else {
            tampilkanInisial();
        }
        cekPerubahan();
    });
});
</script>

</body>
</html>