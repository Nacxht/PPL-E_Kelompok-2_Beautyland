<?php
session_start();
require_once __DIR__ . '/includes/conn.php';

if (isset($_POST['daftar'])) {
  $nama     = trim($_POST['nama']);
  $email    = trim($_POST['email']);
  $no_hp    = trim($_POST['no_hp']);
  $alamat   = trim($_POST['alamat']);
  $password = $_POST['password'];

  if (empty($nama) || empty($email) || empty($no_hp) || empty($alamat) || empty($password)) {
    $error = "Semua kolom wajib diisi!";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Format email tidak valid!";
  } elseif (!preg_match('/^[0-9+]{10,15}$/', $no_hp)) {
    $error = "Nomor WhatsApp harus berupa angka (10-15 digit)!";
  } elseif (strlen($password) < 8) {
    $error = "Password minimal harus 8 karakter!";
  } else {
    $stmt_cek = $conn->prepare("SELECT id_user FROM users WHERE email = ? LIMIT 1");
    $stmt_cek->bind_param("s", $email);
    $stmt_cek->execute();
    $cek_result = $stmt_cek->get_result();

    if ($cek_result->num_rows > 0) {
      $error = "Email sudah terdaftar, silakan gunakan email lain atau login.";
    } else {
      $password_hash = md5($password);
      $stmt_pelanggan = $conn->prepare("INSERT INTO pelanggan (nama, email, no_hp, alamat, tanggal_daftar) VALUES (?, ?, ?, ?, NOW())");
      $stmt_pelanggan->bind_param("ssss", $nama, $email, $no_hp, $alamat);
      $stmt_pelanggan->execute();
      $id_pelanggan = $conn->insert_id;
      $role = 'pelanggan';
      $stmt_user = $conn->prepare("INSERT INTO users (id_pelanggan, email, password, role) VALUES (?, ?, ?, ?)");
      $stmt_user->bind_param("isss", $id_pelanggan, $email, $password_hash, $role);
      $stmt_user->execute();
      header("Location: login.php?pesan=berhasil_daftar");
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar — Beautyland</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/assets/css/global.css') ?: '1' ?>">
  <style>
    :root {
      --bg-canvas: #FCF9FA;
      --surface-pure: #FFFFFF;
      --surface-soft: #FAF7F8;
      --surface-muted: #EFE6E9;
      --text-main: #1E1418;
      --text-secondary: #5C4D53;
      --text-muted: #7F6E75;
      --brand-primary: #C83264;
      --brand-rose: #DE4477;
      --primary-soft-bg: #FAF0F4;
      --danger-soft-bg: #FEF2F2;
      --danger-soft-text: #DC2626;
      --border-subtle: #EAE2E5;
      --input-border: #E2D8DC;
      --divider-line: rgba(30, 20, 24, 0.08);
      --border-rose: rgba(200, 50, 100, 0.28);
      --font-display: 'Playfair Display', Georgia, serif;
      --font-body: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      --ease-editorial: cubic-bezier(0.22, 1, 0.36, 1);
    }

    body {
      font-family: var(--font-body);
      color: var(--text-main);
      background-color: var(--bg-canvas);
      background-image: linear-gradient(180deg, #FCF9FA 0%, #F8F3F5 100%);
      background-attachment: scroll;
      min-height: 100dvh;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
    }

    .floating-header {
      position: sticky;
      top: 12px;
      z-index: 100;
      padding: 0 24px;
      margin-top: 12px;
    }

    .floating-nav-pill {
      max-width: 1360px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      padding: 10px 14px 10px 24px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.86);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border: 1px solid var(--border-subtle);
      box-shadow: 0 8px 28px rgba(26, 10, 18, 0.05);
    }

    .wordmark {
      font-family: var(--font-display);
      font-size: 17px;
      font-weight: 700;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: var(--text-main);
      text-decoration: none;
      white-space: nowrap;
    }

    .btn-capsule-ghost {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 8px 18px;
      border-radius: 999px;
      background: #F5EFF2;
      border: 1px solid var(--border-subtle);
      color: var(--text-main);
      font-size: 13.5px;
      font-weight: 600;
      text-decoration: none;
      transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }

    .btn-capsule-ghost:hover {
      background: var(--primary-soft-bg);
      border-color: var(--border-rose);
      color: var(--brand-primary);
    }

    .auth-main {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 12px 24px 16px;
    }

    .auth-shell {
      width: 100%;
      max-width: 440px;
      background: var(--surface-pure);
      border: 1px solid var(--border-subtle);
      border-radius: 22px;
      padding: 22px 26px 24px;
      box-shadow: 0 12px 36px rgba(30, 20, 24, 0.055);
      animation: fadeUp 0.4s var(--ease-editorial) both;
    }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(12px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    .auth-tabs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 4px;
      background: #F3ECEE;
      padding: 4px;
      border-radius: 999px;
      margin-bottom: 14px;
    }

    .auth-tab {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 7px 12px;
      border-radius: 999px;
      font-size: 13.5px;
      font-weight: 600;
      color: var(--text-secondary);
      text-decoration: none;
      transition: background 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
    }

    .auth-tab:hover {
      color: var(--text-main);
    }

    .auth-tab.is-active {
      background: var(--surface-pure);
      color: var(--text-main);
      box-shadow: 0 2px 8px rgba(30, 20, 24, 0.07);
    }

    .form-header {
      text-align: left;
      margin-bottom: 12px;
    }

    .form-header h1 {
      font-family: var(--font-display);
      font-size: clamp(22px, 2.2vw, 25px);
      font-weight: 700;
      color: var(--text-main);
      margin-bottom: 3px;
      line-height: 1.2;
    }

    .form-header p {
      font-size: 13px;
      color: var(--text-secondary);
      line-height: 1.45;
    }

    .error-msg {
      background: var(--danger-soft-bg);
      border: 1px solid rgba(220, 38, 38, 0.20);
      color: var(--danger-soft-text);
      padding: 9px 13px;
      border-radius: 10px;
      font-size: 13px;
      line-height: 1.4;
      margin-bottom: 10px;
    }

    .field-stack {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .field-box {
      position: relative;
      background: var(--surface-soft);
      border: 1px solid var(--input-border);
      border-radius: 12px;
      padding: 6px 14px 7px;
      transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .field-box.has-meter {
      overflow: hidden;
      padding-bottom: 10px;
    }

    .field-box:focus-within {
      background: var(--surface-pure);
      border-color: var(--brand-primary);
      box-shadow: 0 0 0 3px rgba(200, 50, 100, 0.10);
    }

    .field-box label {
      display: block;
      font-family: var(--font-body);
      font-size: 11px;
      font-weight: 600;
      color: var(--text-muted);
      margin-bottom: 1px;
      transition: color 0.2s ease;
    }

    .field-box:focus-within label {
      color: var(--brand-primary);
    }

    .field-box input,
    .field-box textarea {
      width: 100%;
      border: none;
      background: transparent;
      padding: 0;
      font-family: var(--font-body);
      font-size: 14px;
      line-height: 1.38;
      color: var(--text-main);
      outline: none;
      resize: none;
      -webkit-box-shadow: 0 0 0 100px var(--surface-soft) inset;
      transition: -webkit-box-shadow 0.2s ease;
    }

    .field-box:focus-within input,
    .field-box:focus-within textarea {
      -webkit-box-shadow: 0 0 0 100px var(--surface-pure) inset;
    }

    .field-box textarea {
      height: 36px;
      min-height: 36px;
      max-height: 90px;
      resize: vertical;
    }

    .field-box input::placeholder,
    .field-box textarea::placeholder {
      color: #A6979D;
    }

    .strength-bar {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      height: 3px;
      background: rgba(30, 20, 24, 0.06);
    }

    .strength-fill {
      height: 100%;
      width: 0%;
      transition: width 0.25s ease, background-color 0.25s ease;
    }

    .btn-submit {
      width: 100%;
      padding: 12px 20px;
      border-radius: 999px;
      border: none;
      background: linear-gradient(135deg, var(--brand-rose), var(--brand-primary));
      color: #ffffff;
      font-family: var(--font-body);
      font-size: 14.5px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 14px;
      box-shadow: 0 6px 18px rgba(200, 50, 100, 0.20);
      transition: transform 0.2s var(--ease-editorial), box-shadow 0.2s ease;
    }

    .btn-submit:hover {
      transform: translateY(-1px);
      box-shadow: 0 10px 24px rgba(200, 50, 100, 0.28);
    }

    @media (max-width: 767px) {
      .floating-header {
        top: 8px;
        margin-top: 8px;
        padding: 0 16px;
      }

      .floating-nav-pill {
        padding: 8px 10px 8px 16px;
        gap: 10px;
      }

      .wordmark {
        font-size: 15px;
        letter-spacing: 0.12em;
      }

      .btn-capsule-ghost {
        padding: 7px 14px;
        font-size: 12.5px;
      }
    }

    @media (max-width: 540px) {
      .auth-main {
        padding: 16px 16px 24px;
        align-items: flex-start;
      }

      .auth-shell {
        border-radius: 18px;
        padding: 20px 18px 22px;
      }

      .field-box input,
      .field-box textarea {
        font-size: 16px;
      }

      .field-box textarea {
        height: 52px;
        min-height: 52px;
      }
    }

    @media (max-width: 390px) {
      .floating-nav-pill {
        padding: 7px 8px 7px 14px;
        gap: 8px;
      }

      .wordmark {
        font-size: 13.5px;
        letter-spacing: 0.1em;
      }

      .btn-capsule-ghost {
        padding: 6px 11px;
        font-size: 12px;
      }
    }
  </style>
</head>

<body>

<header class="floating-header">
  <nav class="floating-nav-pill" aria-label="Navigasi">
    <a href="<?= BASE_URL ?>/index.php" class="wordmark">Beautyland</a>
    <a href="<?= BASE_URL ?>/index.php" class="btn-capsule-ghost">Beranda</a>
  </nav>
</header>

<main class="auth-main">
  <div class="auth-shell">
    <div class="auth-tabs" role="tablist" aria-label="Pilih mode akun">
      <a href="<?= BASE_URL ?>/login.php" class="auth-tab">Masuk</a>
      <a href="<?= BASE_URL ?>/register.php" class="auth-tab is-active" aria-current="page">Daftar</a>
    </div>

    <div class="form-header">
      <h1>Buat Akun Baru</h1>
      <p>Isi data di bawah ini untuk mulai berbelanja skincare</p>
    </div>

    <?php if (isset($error)): ?>
      <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
      <div class="field-stack">
        <div class="field-box">
          <label for="nama">Nama Lengkap</label>
          <input type="text" id="nama" name="nama" autocomplete="name" placeholder="Nama lengkap" value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>" required>
        </div>

        <div class="field-box">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
        </div>

        <div class="field-box">
          <label for="no_hp">No. WhatsApp</label>
          <input type="text" id="no_hp" name="no_hp" inputmode="tel" autocomplete="tel" placeholder="0812xxxxxxxx" value="<?= isset($_POST['no_hp']) ? htmlspecialchars($_POST['no_hp']) : '' ?>" required>
        </div>

        <div class="field-box">
          <label for="alamat">Alamat</label>
          <textarea id="alamat" name="alamat" autocomplete="street-address" placeholder="Alamat lengkap pengiriman" required><?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '' ?></textarea>
        </div>

        <div class="field-box has-meter">
          <label for="password">Password</label>
          <input type="password" name="password" id="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
          <div class="strength-bar">
            <div class="strength-fill" id="strengthFill"></div>
          </div>
        </div>
      </div>

      <button type="submit" name="daftar" class="btn-submit">Daftar Sekarang</button>
    </form>
  </div>
</main>

  <script>
    const pwd = document.getElementById('password');
    const fill = document.getElementById('strengthFill');
    const colors = ['#DE4477', '#E67E22', '#C5922C', '#0D7A6B'];
    const widths = ['25%', '50%', '75%', '100%'];

    pwd.addEventListener('input', () => {
      const v = pwd.value;
      let s = 0;
      if (v.length >= 8) s++;
      if (/[A-Z]/.test(v)) s++;
      if (/[0-9]/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v)) s++;

      fill.style.width = s > 0 ? widths[s - 1] : '0%';
      fill.style.background = s > 0 ? colors[s - 1] : 'transparent';
    });
  </script>

</body>

</html>
