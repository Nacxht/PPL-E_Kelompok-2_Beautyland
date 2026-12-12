<?php
session_start();
require_once __DIR__ . '/includes/conn.php';

if (isset($_POST['login'])) {
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    $data  = mysqli_fetch_assoc($query);

    if ($data && $data['password'] === md5($password)) {
        $_SESSION['user']         = $data;
        $_SESSION['role']         = $data['role'];
        $_SESSION['id_pelanggan'] = $data['id_pelanggan'];

        if ($data['role'] == 'admin') {
            header("Location: admin/dashboard_admin.php");
        } else {
            header("Location: pelanggan/dashboard.php");
        }
        exit;
    } else {
        $error = "Email atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — Beautyland</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/assets/css/global.css') ?: '1' ?>">
  <style>
    :root {
      --bg-canvas: #FCF9FA;
      --surface-pure: #FFFFFF;
      --surface-soft: #FAF7F8;
      --text-main: #1E1418;
      --text-secondary: #5C4D53;
      --text-muted: #7F6E75;
      --brand-primary: #C83264;
      --brand-rose: #DE4477;
      --primary-soft-bg: #FAF0F4;
      --teal-soft-bg: #EDF7F4;
      --teal-soft-text: #0E6254;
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
      padding: 18px 24px 28px;
    }

    .auth-shell {
      width: 100%;
      max-width: 440px;
      background: var(--surface-pure);
      border: 1px solid var(--border-subtle);
      border-radius: 22px;
      padding: 28px 28px 30px;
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
      margin-bottom: 22px;
    }

    .auth-tab {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 8px 12px;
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
      margin-bottom: 20px;
    }

    .form-header h1 {
      font-family: var(--font-display);
      font-size: clamp(24px, 2.3vw, 28px);
      font-weight: 700;
      color: var(--text-main);
      margin-bottom: 4px;
      line-height: 1.2;
    }

    .form-header p {
      font-size: 13.5px;
      color: var(--text-secondary);
      line-height: 1.5;
    }

    .error-msg,
    .success-msg {
      padding: 11px 14px;
      border-radius: 12px;
      font-size: 13.5px;
      line-height: 1.45;
      margin-bottom: 16px;
    }

    .error-msg {
      background: var(--danger-soft-bg);
      border: 1px solid rgba(220, 38, 38, 0.20);
      color: var(--danger-soft-text);
    }

    .success-msg {
      background: var(--teal-soft-bg);
      border: 1px solid rgba(14, 98, 84, 0.20);
      color: var(--teal-soft-text);
    }

    .field-stack {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .field-box {
      background: var(--surface-soft);
      border: 1px solid var(--input-border);
      border-radius: 12px;
      padding: 8px 14px 9px;
      transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .field-box:focus-within {
      background: var(--surface-pure);
      border-color: var(--brand-primary);
      box-shadow: 0 0 0 3px rgba(200, 50, 100, 0.10);
    }

    .field-box label {
      display: block;
      font-family: var(--font-body);
      font-size: 11.5px;
      font-weight: 600;
      color: var(--text-muted);
      margin-bottom: 2px;
      transition: color 0.2s ease;
    }

    .field-box:focus-within label {
      color: var(--brand-primary);
    }

    .field-box input {
      width: 100%;
      border: none;
      background: transparent;
      padding: 0;
      font-family: var(--font-body);
      font-size: 14.5px;
      line-height: 1.4;
      color: var(--text-main);
      outline: none;
      -webkit-box-shadow: 0 0 0 100px var(--surface-soft) inset;
      transition: -webkit-box-shadow 0.2s ease;
    }

    .field-box:focus-within input {
      -webkit-box-shadow: 0 0 0 100px var(--surface-pure) inset;
    }

    .field-box input::placeholder {
      color: #A6979D;
    }

    .btn-submit {
      width: 100%;
      padding: 13px 20px;
      border-radius: 999px;
      border: none;
      background: linear-gradient(135deg, var(--brand-rose), var(--brand-primary));
      color: #ffffff;
      font-family: var(--font-body);
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 18px;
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
        padding: 22px 18px 24px;
      }

      .field-box input {
        font-size: 16px;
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
      <a href="<?= BASE_URL ?>/login.php" class="auth-tab is-active" aria-current="page">Masuk</a>
      <a href="<?= BASE_URL ?>/register.php" class="auth-tab">Daftar</a>
    </div>

    <div class="form-header">
      <h1>Selamat Datang</h1>
      <p>Masuk ke akun Beautyland untuk melanjutkan belanja skincare</p>
    </div>

    <?php if (isset($_GET['pesan']) && $_GET['pesan'] === 'berhasil_daftar'): ?>
      <div class="success-msg">Pendaftaran berhasil. Silakan masuk dengan akun Anda.</div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
      <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="field-stack">
        <div class="field-box">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
        </div>

        <div class="field-box">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Masukkan password" required>
        </div>
      </div>

      <button type="submit" name="login" class="btn-submit">Masuk Sekarang</button>
    </form>
  </div>
</main>

</body>
</html>
