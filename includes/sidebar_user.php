<?php
$current = basename($_SERVER['PHP_SELF']);
$is_cart = in_array($current, ['keranjang.php', 'check_out.php'], true);
?>
<div id="mobileNavBackdrop" class="mobile-nav-backdrop" aria-hidden="true"></div>

<header class="floating-header">
  <nav class="floating-nav-pill" aria-label="Navigasi Pelanggan">
    <div class="nav-brand-group">
      <a href="<?= BASE_URL ?>/index.php" class="wordmark">Beautyland</a>
    </div>

    <div class="nav-menu-links">
      <a href="<?= BASE_URL ?>/pelanggan/dashboard.php" <?= $current == 'dashboard.php' ? 'class="active"' : '' ?>>Dashboard</a>
      <a href="<?= BASE_URL ?>/pelanggan/produk_user.php" <?= $current == 'produk_user.php' ? 'class="active"' : '' ?>>Produk</a>
      <a href="<?= BASE_URL ?>/pelanggan/keranjang.php" <?= $is_cart ? 'class="active"' : '' ?>>Keranjang</a>
      <a href="<?= BASE_URL ?>/pelanggan/pesanan_user.php" <?= $current == 'pesanan_user.php' ? 'class="active"' : '' ?>>Pesanan Saya</a>
    </div>

    <div class="nav-actions">
      <a href="<?= BASE_URL ?>/pelanggan/profil.php" class="nav-profile-btn <?= $current == 'profil.php' ? 'active' : '' ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Profil</span>
      </a>
      <a href="<?= BASE_URL ?>/logout.php" class="nav-logout-btn" title="Logout" aria-label="Logout">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
          <polyline points="16 17 21 12 16 7"></polyline>
          <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
        <span>Logout</span>
      </a>
    </div>

    <button type="button" id="mobileNavToggle" class="mobile-menu-toggle" aria-expanded="false" aria-controls="mobileNavDrawer">Menu</button>
  </nav>

  <div id="mobileNavDrawer" class="mobile-nav-drawer" aria-label="Menu Pelanggan">
    <ul class="mobile-drawer-links">
      <li><a href="<?= BASE_URL ?>/pelanggan/dashboard.php" <?= $current == 'dashboard.php' ? 'class="active"' : '' ?>>Dashboard</a></li>
      <li><a href="<?= BASE_URL ?>/pelanggan/produk_user.php" <?= $current == 'produk_user.php' ? 'class="active"' : '' ?>>Produk</a></li>
      <li><a href="<?= BASE_URL ?>/pelanggan/keranjang.php" <?= $is_cart ? 'class="active"' : '' ?>>Keranjang</a></li>
      <li><a href="<?= BASE_URL ?>/pelanggan/pesanan_user.php" <?= $current == 'pesanan_user.php' ? 'class="active"' : '' ?>>Pesanan Saya</a></li>
    </ul>

    <div class="mobile-drawer-footer">
      <a href="<?= BASE_URL ?>/pelanggan/profil.php" class="nav-profile-btn <?= $current == 'profil.php' ? 'active' : '' ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Profil</span>
      </a>
      <a href="<?= BASE_URL ?>/logout.php" class="nav-logout-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
          <polyline points="16 17 21 12 16 7"></polyline>
          <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
        <span>Logout</span>
      </a>
    </div>
  </div>
</header>

<script src="<?= BASE_URL ?>/assets/js/ui-effects.js?v=<?= @filemtime(__DIR__ . '/../assets/js/ui-effects.js') ?: '1' ?>" defer></script>
