<?php
// includes/admin_sidebar.php — modern SaaS admin navigation
$current  = basename($_SERVER['PHP_SELF']);
$siteName = siteSetting('site_name', SITE_NAME);
?>
<aside class="admin-sidebar">
  <div class="sidebar-logo">
    <?php echo renderBrandSvg(32) ?>
    <div style="display:flex; flex-direction:column; line-height:1.15;">
      <span style="font-family:var(--font-display); font-size:.98rem; font-weight:800; color:#fff; letter-spacing:-.02em;"><?php echo htmlspecialchars($siteName) ?></span>
      <span style="font-size:.66rem; color:rgba(255,255,255,.42); font-weight:600; letter-spacing:.06em; text-transform:uppercase;">Operations</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="sidebar-section-label">Overview</div>
    <a href="index.php" class="sidebar-link <?php echo $current === 'index.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
      Dashboard
    </a>

    <div class="sidebar-section-label" style="margin-top:8px;">Shipments</div>
    <a href="parcels.php" class="sidebar-link <?php echo in_array($current, ['parcels.php', 'edit-parcel.php'], true) ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
      All Shipments
    </a>
    <a href="create-parcel.php" class="sidebar-link <?php echo $current === 'create-parcel.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
      Create Shipment
    </a>
    <a href="export-parcels.php" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Export CSV
    </a>

    <div class="sidebar-section-label" style="margin-top:8px;">System</div>
    <a href="settings.php" class="sidebar-link <?php echo $current === 'settings.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
      Site &amp; Settings
    </a>
    <a href="/" target="_blank" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
      View Live Site
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Sign Out
    </a>
    <div style="font-size:.72rem; color:rgba(255,255,255,.35); padding: 10px 12px 0;">
      Signed in as <strong style="color:rgba(255,255,255,.7);"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?></strong>
    </div>
  </div>
</aside>
