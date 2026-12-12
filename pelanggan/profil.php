<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../includes/conn.php';

$id_pelanggan = $_SESSION['id_pelanggan'];


// ==========================
// AMBIL DATA PROFIL SAAT INI
// ==========================
$stmt_profil = $conn->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
$stmt_profil->bind_param("i", $id_pelanggan);
$stmt_profil->execute();
$data = $stmt_profil->get_result()->fetch_assoc() ?? [];


// ==========================
// UPDATE PROFIL
// ==========================
if (isset($_POST['update'])) {

    $nama = trim($_POST['nama'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    $ada_foto = isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK && !empty($_FILES['foto']['name']);

    $ada_perubahan = (
        $nama !== ($data['nama'] ?? '') ||
        $no_hp !== ($data['no_hp'] ?? '') ||
        $alamat !== ($data['alamat'] ?? '') ||
        $ada_foto
    );

    if ($ada_perubahan) {
        $update = false;

        if ($ada_foto) {
            $foto = basename($_FILES['foto']['name']);
            $tmp  = $_FILES['foto']['tmp_name'];
            $ext  = strtolower(pathinfo($foto, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed_ext, true) || @getimagesize($tmp) === false) {
                $error = "Format foto harus berupa gambar JPG, JPEG, PNG, atau WEBP!";
            } else {
                $nama_foto = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $foto);
                $upload_dir = __DIR__ . "/../assets/gambar/profil/";

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (move_uploaded_file($tmp, $upload_dir . $nama_foto)) {
                    if (!empty($data['foto']) && file_exists($upload_dir . $data['foto'])) {
                        unlink($upload_dir . $data['foto']);
                    }

                    $stmt_update = $conn->prepare("
                        UPDATE pelanggan 
                        SET nama = ?, no_hp = ?, alamat = ?, foto = ?
                        WHERE id_pelanggan = ?
                    ");
                    $stmt_update->bind_param("ssssi", $nama, $no_hp, $alamat, $nama_foto, $id_pelanggan);
                    $update = $stmt_update->execute();
                } else {
                    $error = "Gagal mengunggah foto profil.";
                }
            }
        } else {
            $stmt_update = $conn->prepare("
                UPDATE pelanggan 
                SET nama = ?, no_hp = ?, alamat = ?
                WHERE id_pelanggan = ?
            ");
            $stmt_update->bind_param("sssi", $nama, $no_hp, $alamat, $id_pelanggan);
            $update = $stmt_update->execute();
        }

        if ($update) {
            $sukses = "Profil berhasil diperbarui!";
            $stmt_profil->execute();
            $data = $stmt_profil->get_result()->fetch_assoc() ?? [];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Profil Saya - Beautyland</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../assets/css/global.css') ?: '1' ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../assets/css/sidebar.css') ?: '1' ?>">

<style>
@media (min-width: 961px){
    .main{
        padding:20px 24px 24px;
    }

    .topbar-modern{
        margin-bottom:18px;
        padding-bottom:14px;
    }
}

.card-box{
    border-radius:18px;
    padding:26px 28px;
    width:100%;
    box-sizing:border-box;
}

.profile-layout{
    display:grid;
    grid-template-columns:minmax(260px, 0.72fr) minmax(0, 1.35fr);
    gap:34px;
    align-items:start;
}

.profile-side{
    border-right:1px solid var(--divider-line);
    padding-right:34px;
    text-align:center;
    min-width:0;
}

.profile-main{
    min-width:0;
}

.profile-photo{
    padding-bottom:18px;
    margin-bottom:18px;
    border-bottom:1px solid var(--divider-line);
}

.avatar-edit-wrap{
    position:relative;
    display:inline-block;
    width:112px;
    height:112px;
    border-radius:50%;
    overflow:hidden;
    border:3px solid var(--primary-soft-bg);
    box-shadow:var(--shadow-soft);
    cursor:pointer;
}

.avatar-edit-wrap img{
    width:100%;
    height:100%;
    object-fit:cover;
    display:block;
    transition:transform 0.25s ease;
}

.avatar-edit-wrap:hover img{
    transform:scale(1.05);
}

.avatar-inisial{
    width:100%;
    height:100%;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg, var(--brand-rose), var(--brand-primary));
    color:#ffffff;
    font-family:var(--font-display);
    font-size:38px;
    font-weight:700;
    letter-spacing:1px;
    text-transform:uppercase;
    user-select:none;
}

.avatar-overlay{
    position:absolute;
    inset:0;
    background:rgba(30, 20, 24, 0.5);
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:4px;
    color:#ffffff;
    opacity:0;
    transition:opacity 0.25s ease;
    font-size:12px;
    font-weight:600;
}

.avatar-edit-wrap:hover .avatar-overlay{
    opacity:1;
}

.profile-photo h3{
    margin:12px 0 4px 0;
    font-family:var(--font-display);
    font-size:21px;
    color:var(--text-main);
    line-height:1.25;
    word-break:break-word;
}

.profile-subtitle-email{
    font-size:13.5px;
    color:var(--text-muted);
    margin:0 0 12px 0;
    word-break:break-all;
}

.btn-photo-trigger{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:8px 16px;
    border-radius:999px;
    background:var(--surface-soft);
    border:1px solid var(--border-subtle);
    color:var(--text-main);
    font-family:var(--font-body);
    font-size:13px;
    font-weight:600;
    cursor:pointer;
    transition:background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}

.btn-photo-trigger:hover{
    background:var(--primary-soft-bg);
    border-color:var(--border-rose);
    color:var(--brand-primary);
}

.photo-hint{
    font-size:12px;
    color:var(--text-muted);
    margin:7px 0 0 0;
    word-break:break-word;
}

.profile-meta-list{
    text-align:left;
    display:flex;
    flex-direction:column;
    gap:10px;
}

.profile-meta-item{
    background:var(--surface-soft);
    border:1px solid var(--divider-line);
    border-radius:12px;
    padding:10px 14px;
}

.profile-meta-item span{
    display:block;
    font-size:11.5px;
    color:var(--text-muted);
    margin-bottom:2px;
}

.profile-meta-item strong{
    display:block;
    font-size:13.5px;
    font-weight:600;
    color:var(--text-main);
    word-break:break-word;
}

.section-title{
    font-family:var(--font-body);
    font-size:12px;
    font-weight:700;
    color:var(--text-muted);
    text-transform:uppercase;
    letter-spacing:0.07em;
    margin:0 0 16px 0;
    padding-bottom:12px;
    border-bottom:1px solid var(--divider-line);
}

.form-row-2{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
}

.form-group{
    margin-bottom:16px;
}

.form-group label{
    display:block;
    margin-bottom:6px;
    color:var(--text-main);
    font-family:var(--font-body);
    font-weight:600;
    font-size:13px;
}

.form-control{
    width:100%;
    box-sizing:border-box;
    padding:11px 15px;
    border-radius:12px;
    font-family:var(--font-body);
    font-size:14px;
    color:var(--text-main);
    background:var(--surface-soft);
    outline:none;
}

textarea.form-control{
    resize:vertical;
    min-height:98px;
    line-height:1.55;
}

.form-helper{
    font-size:12px;
    color:var(--text-muted);
    margin:6px 0 0 0;
}

.form-actions{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    margin-top:8px;
    padding-top:14px;
    border-top:1px solid var(--divider-line);
}

.save-hint{
    font-size:12.5px;
    color:var(--text-muted);
}

.btn-submit{
    padding:13px 28px;
    border-radius:999px;
    cursor:pointer;
    font-weight:600;
    font-size:14.5px;
    white-space:nowrap;
}

.btn-submit:disabled{
    cursor:not-allowed;
}

.alert-success{
    background:var(--teal-soft-bg);
    color:var(--teal-soft-text);
    border:1px solid rgba(13, 122, 107, 0.18);
    padding:13px 16px;
    border-radius:12px;
    margin-bottom:18px;
    font-size:13.5px;
}

.alert-error{
    background:var(--danger-soft-bg);
    color:var(--danger-soft-text);
    border:1px solid rgba(220, 38, 38, 0.18);
    padding:13px 16px;
    border-radius:12px;
    margin-bottom:18px;
    font-size:13.5px;
}

@media (max-width: 900px){
    .profile-layout{
        grid-template-columns:1fr;
        gap:26px;
    }

    .profile-side{
        border-right:none;
        padding-right:0;
        border-bottom:1px solid var(--divider-line);
        padding-bottom:24px;
    }
}

@media (max-width: 640px){
    .form-row-2{
        grid-template-columns:1fr;
        gap:0;
    }

    .form-actions{
        flex-direction:column;
        align-items:stretch;
    }

    .btn-submit{
        width:100%;
    }
}

</style>

</head>

<body>

<?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

<div class="main">

    <div class="topbar-modern">
        <div class="header-text">
            <h1>Profil Saya</h1>
            <p>Perbarui informasi kontak dan alamat pengiriman</p>
        </div>
    </div>

    <div class="card-box">

        <?php
        $punya_foto = !empty($data['foto']);
        $foto_url = $punya_foto
            ? BASE_URL . '/assets/gambar/profil/' . rawurlencode((string)$data['foto'])
            : '';

        $nama_user = trim($data['nama'] ?? '');
        $inisial = '';
        if ($nama_user !== '') {
            $ambil_inisial = function ($teks) {
                return function_exists('mb_substr')
                    ? mb_strtoupper(mb_substr($teks, 0, 1))
                    : strtoupper(substr($teks, 0, 1));
            };
            $kata = preg_split('/\s+/', $nama_user);
            $inisial = $ambil_inisial($kata[0]);
            if (count($kata) > 1) {
                $inisial .= $ambil_inisial($kata[count($kata) - 1]);
            }
        }
        ?>

        <div class="profile-layout">

            <!-- KOLOM KIRI: IDENTITAS & FOTO -->
            <div class="profile-side">

                <div class="profile-photo">
                    <label for="foto" class="avatar-edit-wrap" title="Ubah Foto Profil">
                        <span id="preview-inisial" class="avatar-inisial"<?= $punya_foto ? ' style="display:none;"' : ''; ?>><?= htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8'); ?></span>
                        <img id="preview-foto"<?= $punya_foto ? ' src="' . $foto_url . '"' : ''; ?> alt="Foto Profil"<?= $punya_foto ? '' : ' style="display:none;"'; ?>>
                        <span class="avatar-overlay">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                            <span>Ubah Foto</span>
                        </span>
                    </label>

                    <h3><?= htmlspecialchars($data['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="profile-subtitle-email"><?= htmlspecialchars($data['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>

                    <label for="foto" class="btn-photo-trigger">Ganti Foto Profil</label>
                    <p id="photo-hint" class="photo-hint">Format JPG, PNG, atau WEBP</p>
                </div>

                <div class="profile-meta-list">
                    <div class="profile-meta-item">
                        <span>Email Terdaftar</span>
                        <strong><?= htmlspecialchars($data['email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                    </div>
                    <div class="profile-meta-item">
                        <span>Status Akun</span>
                        <strong>Pelanggan Beautyland</strong>
                    </div>
                </div>

            </div>

            <!-- KOLOM KANAN: FORM DATA KONTAK & ALAMAT -->
            <div class="profile-main">

                <?php if(isset($sukses)): ?>
                    <div class="alert-success" role="status">
                        <?= htmlspecialchars((string)$sukses, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <?php if(isset($error)): ?>
                    <div class="alert-error" role="alert">
                        <?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <div class="section-title">Informasi Kontak &amp; Alamat</div>

                <form action="" method="POST" enctype="multipart/form-data">

                    <input
                        type="file"
                        name="foto"
                        id="foto"
                        accept="image/jpeg,image/png,image/webp"
                        hidden
                    >

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="nama">Nama Lengkap</label>
                            <input 
                                type="text"
                                name="nama"
                                id="nama"
                                class="form-control"
                                value="<?= htmlspecialchars($data['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="no_hp">Nomor HP</label>
                            <input 
                                type="text"
                                name="no_hp"
                                id="no_hp"
                                class="form-control"
                                value="<?= htmlspecialchars($data['no_hp'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Lengkap Default</label>
                        <textarea 
                            name="alamat"
                            id="alamat"
                            class="form-control"
                            spellcheck="false"
                            placeholder="Contoh: Perum Telang Indah Blok C No. 12, dekat Masjid"
                            required
                        ><?= htmlspecialchars($data['alamat'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <p class="form-helper">Digunakan sebagai alamat awal otomatis saat Anda melakukan checkout pesanan.</p>
                    </div>

                    <div class="form-actions">
                        <span id="save-hint" class="save-hint">Ubah data kontak atau foto untuk menyimpan.</span>
                        <button 
                            type="submit"
                            name="update"
                            id="btn-submit"
                            class="btn-submit"
                            disabled
                        >
                            Simpan Perubahan
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const namaInput = document.getElementById('nama');
    const noHpInput = document.getElementById('no_hp');
    const alamatInput = document.getElementById('alamat');
    const fotoInput = document.getElementById('foto');
    const btnSubmit = document.getElementById('btn-submit');
    const saveHint = document.getElementById('save-hint');
    const photoHint = document.getElementById('photo-hint');
    const previewFoto = document.getElementById('preview-foto');
    const previewInisial = document.getElementById('preview-inisial');

    const punyaFotoAwal = <?= $punya_foto ? 'true' : 'false'; ?>;
    const initialNama = namaInput.value.trim();
    const initialNoHp = noHpInput.value.trim();
    const initialAlamat = alamatInput.value.trim();
    const initialFotoSrc = punyaFotoAwal ? previewFoto.src : '';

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
            noHpInput.value.trim() !== initialNoHp ||
            alamatInput.value.trim() !== initialAlamat ||
            fotoInput.files.length > 0
        );
        btnSubmit.disabled = !berubah;
        if (saveHint) {
            saveHint.textContent = berubah
                ? 'Perubahan siap disimpan.'
                : 'Ubah data kontak atau foto untuk menyimpan.';
        }
    }

    namaInput.addEventListener('input', cekPerubahan);
    noHpInput.addEventListener('input', cekPerubahan);
    alamatInput.addEventListener('input', cekPerubahan);

    fotoInput.addEventListener('change', function () {
        if (fotoInput.files && fotoInput.files[0]) {
            if (photoHint) {
                photoHint.textContent = 'Foto baru dipilih: ' + fotoInput.files[0].name;
            }
            const reader = new FileReader();
            reader.onload = function (e) {
                tampilkanFoto(e.target.result);
            };
            reader.readAsDataURL(fotoInput.files[0]);
        } else {
            if (photoHint) {
                photoHint.textContent = 'Format JPG, PNG, atau WEBP';
            }
            if (punyaFotoAwal) {
                tampilkanFoto(initialFotoSrc);
            } else {
                tampilkanInisial();
            }
        }
        cekPerubahan();
    });
});
</script>

</body>
</html>