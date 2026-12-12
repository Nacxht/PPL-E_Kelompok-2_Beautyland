<?php
$current = basename($_SERVER['PHP_SELF']);
$is_produk = in_array($current, ['produk.php', 'tambah_produk.php', 'edit_produk.php'], true);
?>
<div id="mobileNavBackdrop" class="mobile-nav-backdrop" aria-hidden="true"></div>

<header class="floating-header">
  <nav class="floating-nav-pill" aria-label="Navigasi Admin">
    <div class="nav-brand-group">
      <a href="<?= BASE_URL ?>/admin/dashboard_admin.php" class="wordmark">Beautyland</a>
      <span class="nav-role-tag">Admin</span>
    </div>

    <div class="nav-menu-links">
      <a href="<?= BASE_URL ?>/admin/dashboard_admin.php" <?= $current == 'dashboard_admin.php' ? 'class="active"' : '' ?>>Dashboard</a>
      <a href="<?= BASE_URL ?>/admin/produk.php" <?= $is_produk ? 'class="active"' : '' ?>>Produk</a>
      <a href="<?= BASE_URL ?>/admin/pesanan.php" <?= $current == 'pesanan.php' ? 'class="active"' : '' ?>>Pesanan</a>
      <a href="<?= BASE_URL ?>/admin/pengiriman.php" <?= $current == 'pengiriman.php' ? 'class="active"' : '' ?>>Pengiriman</a>
      <a href="<?= BASE_URL ?>/admin/laporan.php" <?= $current == 'laporan.php' ? 'class="active"' : '' ?>>Laporan</a>
    </div>

    <div class="nav-actions">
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

  <div id="mobileNavDrawer" class="mobile-nav-drawer" aria-label="Menu Admin">
    <ul class="mobile-drawer-links">
      <li><a href="<?= BASE_URL ?>/admin/dashboard_admin.php" <?= $current == 'dashboard_admin.php' ? 'class="active"' : '' ?>>Dashboard</a></li>
      <li><a href="<?= BASE_URL ?>/admin/produk.php" <?= $is_produk ? 'class="active"' : '' ?>>Produk</a></li>
      <li><a href="<?= BASE_URL ?>/admin/pesanan.php" <?= $current == 'pesanan.php' ? 'class="active"' : '' ?>>Pesanan</a></li>
      <li><a href="<?= BASE_URL ?>/admin/pengiriman.php" <?= $current == 'pengiriman.php' ? 'class="active"' : '' ?>>Pengiriman</a></li>
      <li><a href="<?= BASE_URL ?>/admin/laporan.php" <?= $current == 'laporan.php' ? 'class="active"' : '' ?>>Laporan</a></li>
    </ul>

    <div class="mobile-drawer-footer">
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
