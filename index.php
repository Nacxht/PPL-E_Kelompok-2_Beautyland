<?php
session_start();
require_once __DIR__ . '/includes/conn.php';

$is_logged_in = isset($_SESSION['user']) && isset($_SESSION['role']);
$dashboard_url = ($is_logged_in && $_SESSION['role'] === 'admin')
    ? BASE_URL . '/admin/dashboard_admin.php'
    : BASE_URL . '/pelanggan/dashboard.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Beautyland — Skincare Pilihan</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/assets/css/global.css') ?: '3' ?>">
<style>
  :root {
    --bg-canvas: #FCF9FA;
    --surface-glass: rgba(255, 255, 255, 0.90);
    --surface-pure: #FFFFFF;
    --surface-soft: #F5EFF2;
    --text-main: #1E1418;
    --text-secondary: #5C4D53;
    --text-muted: #7F6E75;
    --brand-primary: #C83264;
    --brand-rose: #DE4477;
    --primary-soft-bg: #FAF0F4;
    --border-subtle: rgba(30, 20, 24, 0.09);
    --divider-line: rgba(30, 20, 24, 0.08);
    --border-rose: rgba(200, 50, 100, 0.25);
    --font-display: 'Playfair Display', Georgia, serif;
    --font-body: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    --ease-editorial: cubic-bezier(0.22, 1, 0.36, 1);
  }

  body {
    display: block;
    overflow-x: hidden;
    font-family: var(--font-body);
    color: var(--text-main);
    background-color: var(--bg-canvas);
    background-image: linear-gradient(180deg, #FCF9FA 0%, #F9F4F6 100%);
    background-attachment: scroll;
  }

  .ambient-bg-glow {
    display: none !important;
  }

  .scroll-progress-bar {
    background: linear-gradient(90deg, var(--brand-rose), var(--brand-primary));
  }

  .page-container {
    width: 100%;
    max-width: 1360px;
    margin: 0 auto;
    padding: 0 24px;
    position: relative;
    z-index: 1;
  }

  /* ===== FLOATING PILL NAVBAR ===== */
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

  .nav-actions {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .btn-capsule-primary,
  .btn-capsule-ghost {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    border-radius: 999px;
    font-family: var(--font-body);
    font-size: 14px;
    font-weight: 600;
    padding: 11px 24px;
    transition: transform 0.22s var(--ease-editorial), box-shadow 0.22s ease, background 0.22s ease, border-color 0.22s ease;
    cursor: pointer;
    white-space: nowrap;
  }

  .btn-capsule-primary {
    background: linear-gradient(135deg, var(--brand-rose), var(--brand-primary));
    color: #ffffff;
    border: none;
    box-shadow: 0 6px 18px rgba(200, 50, 100, 0.20);
  }

  .btn-capsule-primary:hover {
    transform: translateY(-1.5px);
    box-shadow: 0 10px 24px rgba(200, 50, 100, 0.28);
  }

  .btn-capsule-ghost {
    background: var(--surface-soft);
    color: var(--text-main);
    border: 1px solid var(--border-subtle);
  }

  .btn-capsule-ghost:hover {
    background: var(--primary-soft-bg);
    border-color: var(--border-rose);
    color: var(--brand-primary);
  }

  .nav-actions .btn-capsule-primary,
  .nav-actions .btn-capsule-ghost {
    padding: 8px 18px;
    font-size: 13.5px;
  }

  /* ===== HERO SECTION ===== */
  .hero-section {
    padding: 46px 0 54px;
  }

  .hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    gap: 44px;
    align-items: center;
  }

  .hero-title {
    font-family: var(--font-display);
    font-size: clamp(34px, 3.8vw, 50px);
    font-weight: 700;
    line-height: 1.18;
    letter-spacing: -0.015em;
    color: var(--text-main);
    margin-bottom: 16px;
  }

  .hero-title em {
    font-style: italic;
    color: var(--brand-primary);
  }

  .hero-lead {
    font-size: 16px;
    line-height: 1.7;
    color: var(--text-secondary);
    max-width: 520px;
    margin-bottom: 28px;
  }

  .hero-cta-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
  }

  /* ===== NATURAL SLIDER FRAME ===== */
  .hero-slider-frame {
    position: relative;
    width: 100%;
    height: 360px;
    border-radius: 24px;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.72);
    border: 1px solid var(--border-subtle);
    box-shadow: 0 18px 46px rgba(26, 10, 18, 0.08);
  }

  .slide {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0;
    transition: opacity 0.6s ease;
  }

  .slide.active {
    opacity: 1;
  }

  .dots {
    position: absolute;
    bottom: 16px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.78);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
  }

  .dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: rgba(26, 10, 18, 0.22);
    cursor: pointer;
    transition: all 0.25s ease;
  }

  .dot.active {
    width: 22px;
    border-radius: 999px;
    background: var(--brand-rose);
  }

  /* ===== KOLEKSI BRAND PILIHAN ===== */
  .brands-section {
    padding: 46px 0 60px;
    border-top: 1px solid var(--divider-line);
  }

  .section-intro {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 26px;
  }

  .section-heading {
    font-family: var(--font-display);
    font-size: clamp(26px, 2.6vw, 34px);
    font-weight: 700;
    color: var(--text-main);
    line-height: 1.2;
  }

  .section-sub {
    font-size: 15px;
    line-height: 1.6;
    color: var(--text-secondary);
    max-width: 560px;
    margin: 0;
  }

  .brand-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
  }

  .brand-card {
    background: var(--surface-pure);
    border: 1px solid #EAE2E5;
    border-radius: 16px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 2px 10px rgba(30, 20, 24, 0.025);
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
  }

  .brand-card:hover {
    border-color: rgba(30, 20, 24, 0.20);
    box-shadow: 0 10px 26px rgba(30, 20, 24, 0.06);
  }

  .brand-media {
    width: 100%;
    aspect-ratio: 4 / 3;
    background: #FFFFFF;
    padding: 20px 20px 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-bottom: 1px solid #F2EBEE;
  }

  .brand-media img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform 0.35s var(--ease-editorial);
  }

  .brand-card:hover .brand-media img {
    transform: scale(1.03);
  }

  .brand-body {
    padding: 18px 20px 20px;
    display: flex;
    flex-direction: column;
    flex: 1;
    text-align: left;
  }

  .brand-card h3 {
    font-family: var(--font-display);
    font-size: 20px;
    font-weight: 700;
    color: var(--text-main);
    margin-bottom: 6px;
  }

  .brand-card p {
    font-size: 13.5px;
    line-height: 1.58;
    color: var(--text-secondary);
    margin-bottom: 16px;
    flex: 1;
  }

  .brand-card-footer {
    padding-top: 12px;
    border-top: 1px solid #F2EBEE;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .brand-link {
    display: inline-block;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--brand-primary);
    text-decoration: none;
    transition: color 0.2s ease;
  }

  .brand-link:hover {
    color: #9E234D;
    text-decoration: none;
  }

  /* ===== FOOTER BERSIH & ALAMI ===== */
  .site-footer {
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-top: 1px solid var(--divider-line);
    padding: 32px 0;
    position: relative;
    z-index: 1;
  }

  .footer-inner {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px 24px;
    flex-wrap: wrap;
  }

  .footer-brand-desc {
    font-size: 13.5px;
    color: var(--text-secondary);
    margin-top: 6px;
    max-width: 380px;
  }

  .footer-copy {
    font-size: 13px;
    color: var(--text-muted);
    white-space: nowrap;
  }

  /* ===== RESPONSIVE ===== */
  @media (max-width: 1024px) {
    .hero-grid {
      grid-template-columns: 1fr;
      gap: 32px;
    }

    .brand-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  @media (max-width: 767px) {
    .page-container,
    .floating-header {
      padding: 0 16px;
    }

    .floating-header {
      top: 8px;
      margin-top: 8px;
    }

    .floating-nav-pill {
      padding: 8px 10px 8px 16px;
      gap: 10px;
    }

    .wordmark {
      font-size: 15px;
      letter-spacing: 0.12em;
    }

    .nav-actions {
      gap: 6px;
    }

    .nav-actions .btn-capsule-primary,
    .nav-actions .btn-capsule-ghost {
      padding: 7px 14px;
      font-size: 12.5px;
    }

    .hero-section {
      padding: 26px 0 36px;
    }

    .hero-grid {
      gap: 24px;
    }

    .hero-title {
      font-size: clamp(28px, 7.5vw, 36px);
      margin-bottom: 12px;
    }

    .hero-lead {
      font-size: 14.5px;
      line-height: 1.65;
      margin-bottom: 22px;
    }

    .hero-slider-frame {
      height: 240px;
      border-radius: 18px;
    }

    .dots {
      bottom: 12px;
      padding: 5px 10px;
      gap: 6px;
    }

    .dot {
      width: 8px;
      height: 8px;
    }

    .dot.active {
      width: 18px;
    }

    .brands-section {
      padding: 34px 0 44px;
    }

    .section-intro {
      gap: 10px;
      margin-bottom: 22px;
    }

    .brand-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .brand-media {
      padding: 16px 16px 12px;
    }

    .brand-body {
      padding: 14px 16px 16px;
    }

    .site-footer {
      padding: 26px 0;
    }

    .footer-inner {
      flex-direction: column;
      align-items: flex-start;
      gap: 14px;
    }
  }

  @media (max-width: 540px) {
    .brand-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 480px) {
    .hero-cta-row {
      flex-direction: column;
      align-items: stretch;
    }

    .hero-cta-row .btn-capsule-primary,
    .hero-cta-row .btn-capsule-ghost {
      width: 100%;
    }

    .hero-slider-frame {
      height: 210px;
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

    .nav-actions .btn-capsule-primary,
    .nav-actions .btn-capsule-ghost {
      padding: 6px 11px;
      font-size: 12px;
    }
  }
</style>
</head>
<body>

<header class="floating-header">
  <nav class="floating-nav-pill" aria-label="Navigasi Utama">
    <a href="#beranda" class="wordmark">Beautyland</a>

    <div class="nav-actions">
      <?php if ($is_logged_in): ?>
        <a href="<?= $dashboard_url ?>" class="btn-capsule-primary">Dashboard</a>
        <a href="<?= BASE_URL ?>/logout.php" class="btn-capsule-ghost">Keluar</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/register.php" class="btn-capsule-ghost">Daftar</a>
        <a href="<?= BASE_URL ?>/login.php" class="btn-capsule-primary">Masuk</a>
      <?php endif; ?>
    </div>
  </nav>
</header>

<main class="page-container">
  <section id="beranda" class="hero-section">
    <div class="hero-grid">
      <div class="reveal-on-scroll">
        <h1 class="hero-title">
          Kulit sehat, <em>percaya diri</em> setiap hari
        </h1>
        <p class="hero-lead">
          Dapatkan produk skincare pilihan untuk menjaga kelembapan, kecerahan, dan kesehatan kulitmu setiap hari.
        </p>

        <div class="hero-cta-row">
          <?php if ($is_logged_in): ?>
            <a href="<?= $dashboard_url ?>" class="btn-capsule-primary">Buka Dashboard</a>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/login.php" class="btn-capsule-primary">Masuk &amp; Belanja</a>
          <?php endif; ?>
          <a href="#koleksi" class="btn-capsule-ghost">Lihat Brand Pilihan</a>
        </div>
      </div>

      <div class="hero-slider-frame reveal-on-scroll">
        <img src="<?= BASE_URL ?>/assets/gambar/scincare.jpeg" alt="Koleksi Perawatan Wajah Beautyland" class="slide active">
        <img src="<?= BASE_URL ?>/assets/gambar/g2g.jpg" alt="Koleksi Glad2Glow Skincare" class="slide">
        <img src="<?= BASE_URL ?>/assets/gambar/wardah.png" alt="Koleksi Wardah Skincare" class="slide">

        <div class="dots">
          <span class="dot active" onclick="manualSlide(0)"></span>
          <span class="dot" onclick="manualSlide(1)"></span>
          <span class="dot" onclick="manualSlide(2)"></span>
        </div>
      </div>
    </div>
  </section>

  <section id="koleksi" class="brands-section">
    <div class="section-intro reveal-on-scroll">
      <h2 class="section-heading">Brand Pilihan</h2>
      <p class="section-sub">
        Empat merek skincare terpercaya yang aman, lembut, dan cocok untuk rutinitas harianmu.
      </p>
    </div>

    <div class="brand-grid">
      <article class="brand-card reveal-on-scroll">
        <div class="brand-media">
          <img src="<?= BASE_URL ?>/assets/gambar/wardah2.png" alt="Wardah">
        </div>
        <div class="brand-body">
          <h3>Wardah</h3>
          <p>Produk skincare halal dengan kualitas terbaik untuk perawatan wajah sehari-hari.</p>
          <div class="brand-card-footer">
            <a href="<?= $is_logged_in ? BASE_URL . '/pelanggan/produk_user.php?search=wardah' : BASE_URL . '/login.php' ?>" class="brand-link">Lihat Katalog</a>
          </div>
        </div>
      </article>

      <article class="brand-card reveal-on-scroll">
        <div class="brand-media">
          <img src="<?= BASE_URL ?>/assets/gambar/skintific2.png" alt="Skintific">
        </div>
        <div class="brand-body">
          <h3>Skintific</h3>
          <p>Skincare modern dengan teknologi untuk membantu memperbaiki dan menjaga skin barrier.</p>
          <div class="brand-card-footer">
            <a href="<?= $is_logged_in ? BASE_URL . '/pelanggan/produk_user.php?search=skintific' : BASE_URL . '/login.php' ?>" class="brand-link">Lihat Katalog</a>
          </div>
        </div>
      </article>

      <article class="brand-card reveal-on-scroll">
        <div class="brand-media">
          <img src="<?= BASE_URL ?>/assets/gambar/g2g1.png" alt="Glad2Glow">
        </div>
        <div class="brand-body">
          <h3>Glad2Glow</h3>
          <p>Skincare viral yang diformulasikan ringan untuk kulit remaja maupun pemula.</p>
          <div class="brand-card-footer">
            <a href="<?= $is_logged_in ? BASE_URL . '/pelanggan/produk_user.php?search=glad2glow' : BASE_URL . '/login.php' ?>" class="brand-link">Lihat Katalog</a>
          </div>
        </div>
      </article>

      <article class="brand-card reveal-on-scroll">
        <div class="brand-media">
          <img src="<?= BASE_URL ?>/assets/gambar/b-erl.png" alt="B ERL">
        </div>
        <div class="brand-body">
          <h3>B ERL</h3>
          <p>Produk pencerah serta perawatan kulit yang aman, halal, dan terdaftar resmi BPOM.</p>
          <div class="brand-card-footer">
            <a href="<?= $is_logged_in ? BASE_URL . '/pelanggan/produk_user.php?search=b+erl' : BASE_URL . '/login.php' ?>" class="brand-link">Lihat Katalog</a>
          </div>
        </div>
      </article>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="page-container">
    <div class="footer-inner">
      <div>
        <a href="#beranda" class="wordmark">Beautyland</a>
        <p class="footer-brand-desc">Toko skincare pilihan dengan cek ongkir otomatis dan pembayaran instan.</p>
      </div>
      <span class="footer-copy">&copy; <?= date('Y'); ?> Beautyland Skincare</span>
    </div>
  </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/ui-effects.js?v=<?= @filemtime(__DIR__ . '/assets/js/ui-effects.js') ?: '3' ?>" defer></script>
<script>
const slides = document.querySelectorAll('.hero-slider-frame .slide');
const dots = document.querySelectorAll('.hero-slider-frame .dot');

let index = 0;
let interval;

function showSlide(n) {
  if (!slides.length) return;
  slides.forEach(s => s.classList.remove('active'));
  dots.forEach(d => d.classList.remove('active'));

  index = n;
  if (index >= slides.length) index = 0;
  if (index < 0) index = slides.length - 1;

  slides[index].classList.add('active');
  dots[index].classList.add('active');
}

function nextSlide() {
  showSlide(index + 1);
}

function manualSlide(n) {
  clearInterval(interval);
  showSlide(n);
  startAuto();
}

function startAuto() {
  interval = setInterval(nextSlide, 3500);
}

startAuto();
</script>
</body>
</html>
