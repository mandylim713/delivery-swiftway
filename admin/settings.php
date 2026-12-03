<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$success   = '';
$error     = '';
$activeTab = 'branding';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security check failed. Please reload and try again.';
    } elseif (isset($_POST['save_branding'])) {
        $activeTab = 'branding';
        $fields = [
            'site_name'       => trim((string)($_POST['site_name'] ?? '')),
            'site_domain'     => trim((string)($_POST['site_domain'] ?? '')),
            'site_tagline'    => trim((string)($_POST['site_tagline'] ?? '')),
            'support_email'   => trim((string)($_POST['support_email'] ?? '')),
            'support_phone'   => trim((string)($_POST['support_phone'] ?? '')),
            'office_address'  => trim((string)($_POST['office_address'] ?? '')),
            'office_hours'    => trim((string)($_POST['office_hours'] ?? '')),
            'tracking_prefix' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['tracking_prefix'] ?? 'SWL'))),
        ];
        if ($fields['site_name'] === '' || $fields['site_domain'] === '') {
            $error = 'Site name and domain are required.';
        } else {
            foreach ($fields as $k => $v) {
                saveSiteSetting($k, $v);
            }
            $success = 'Brand & contact settings updated across the live site.';
        }
    } elseif (isset($_POST['update_profile'])) {
        $activeTab = 'profile';
        $fullName  = trim((string)($_POST['full_name'] ?? ''));
        $username  = (string)($_SESSION['admin_username'] ?? '');
        if ($fullName !== '') {
            $stmt = db()->prepare("UPDATE admins SET full_name = ? WHERE username = ?");
            $stmt->bind_param('ss', $fullName, $username);
            $stmt->execute();
            $stmt->close();
            $_SESSION['admin_name'] = $fullName;
            $success = 'Admin profile updated.';
        }
    } elseif (isset($_POST['change_password'])) {
        $activeTab = 'password';
        $current   = (string)($_POST['current_password'] ?? '');
        $newPass   = (string)($_POST['new_password'] ?? '');
        $confirm   = (string)($_POST['confirm_password'] ?? '');
        $username  = (string)($_SESSION['admin_username'] ?? '');

        $stmt = db()->prepare("SELECT id, password FROM admins WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $adminRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$adminRow || !password_verify($current, $adminRow['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($newPass !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $aid  = (int)$adminRow['id'];
            $uStmt = db()->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $uStmt->bind_param('si', $hash, $aid);
            $uStmt->execute();
            $uStmt->close();
            $success = 'Password updated successfully.';
        }
    }
}

// Reload admin & settings fresh from DB
$username = (string)($_SESSION['admin_username'] ?? '');
$aStmt = db()->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
$aStmt->bind_param('s', $username);
$aStmt->execute();
$admin = $aStmt->get_result()->fetch_assoc();
$aStmt->close();

$settings = [];
$sRes = query("SELECT setting_key, setting_value FROM site_settings");
if ($sRes) {
    while ($row = $sRes->fetch_assoc()) $settings[$row['setting_key']] = $row['setting_value'];
}

$siteName     = $settings['site_name'] ?? SITE_NAME;
$totalParcels = (int)(query("SELECT COUNT(*) AS n FROM parcels")->fetch_assoc()['n'] ?? 0);
$totalEvents  = (int)(query("SELECT COUNT(*) AS n FROM tracking_events")->fetch_assoc()['n'] ?? 0);
$csrf         = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings — <?php echo htmlspecialchars($siteName) ?> Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .settings-tabs { display: flex; gap: 8px; margin-bottom: 24px; border-bottom: 2px solid #e5e7eb; flex-wrap: wrap; }
  .stab { padding: 10px 18px; cursor: pointer; font-size: .86rem; font-weight: 600; color: var(--muted); border-bottom: 2px solid transparent; margin-bottom: -2px; background: none; border-top: none; border-left: none; border-right: none; transition: .2s; }
  .stab.active { color: var(--navy); border-bottom-color: var(--gold); }
  .stab-panel { display: none; }
  .stab-panel.active { display: block; }
  .info-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: .86rem; gap: 12px; }
  .info-row:last-child { border-bottom: none; }
  .info-row-label { color: var(--muted); }
  .info-row-val { font-weight: 600; font-family: monospace; font-size: .84rem; }
</style>
</head>
<body>

<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <div class="admin-main">
    <div class="admin-topbar">
      <div style="display:flex; align-items:center; gap:12px;">
        <button type="button" id="adminSidebarToggle" class="btn btn-secondary btn-sm mobile-only-btn">☰</button>
        <div class="topbar-title">Site &amp; Account Settings</div>
      </div>
      <div class="topbar-right">
        <a href="/" target="_blank" class="btn btn-secondary btn-sm">🌐 View Live Site</a>
      </div>
    </div>

    <div class="admin-content" style="max-width:760px;">

      <?php if ($success): ?><div class="alert alert-success">✅ <?php echo htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($error):   ?><div class="alert alert-error">⚠ <?php echo htmlspecialchars($error) ?></div><?php endif; ?>

      <div class="settings-tabs">
        <button type="button" class="stab <?php echo $activeTab === 'branding' ? 'active' : '' ?>" data-tab="branding" onclick="showTab('branding', this)">🌐 Site &amp; Brand</button>
        <button type="button" class="stab <?php echo $activeTab === 'profile' ? 'active' : '' ?>" data-tab="profile" onclick="showTab('profile', this)">👤 Profile</button>
        <button type="button" class="stab <?php echo $activeTab === 'password' ? 'active' : '' ?>" data-tab="password" onclick="showTab('password', this)">🔒 Password</button>
        <button type="button" class="stab <?php echo $activeTab === 'system' ? 'active' : '' ?>" data-tab="system" onclick="showTab('system', this)">🖥️ System</button>
      </div>

      <!-- Site & Brand Tab -->
      <div class="stab-panel <?php echo $activeTab === 'branding' ? 'active' : '' ?>" id="tab-branding">
        <div class="form-card">
          <div class="form-section-title" style="grid-column:auto;">🌐 Live Brand &amp; Contact Settings</div>
          <p style="color:var(--muted); font-size:.84rem; margin:8px 0 20px;">Changes here immediately update your public homepage, footer, contact links, waybill receipts, and auto-generated tracking prefix.</p>
          <form method="POST" style="display:flex; flex-direction:column; gap:16px;">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Company / Brand Name</label>
                <input type="text" name="site_name" class="form-control" value="<?php echo htmlspecialchars($settings['site_name'] ?? SITE_NAME) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">Domain Name</label>
                <input type="text" name="site_domain" class="form-control" value="<?php echo htmlspecialchars($settings['site_domain'] ?? SITE_DOMAIN) ?>" required>
              </div>
              <div class="form-group full">
                <label class="form-label">Brand Tagline</label>
                <input type="text" name="site_tagline" class="form-control" value="<?php echo htmlspecialchars($settings['site_tagline'] ?? SITE_TAGLINE) ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Support Email</label>
                <input type="email" name="support_email" class="form-control" value="<?php echo htmlspecialchars($settings['support_email'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Support Phone</label>
                <input type="text" name="support_phone" class="form-control" value="<?php echo htmlspecialchars($settings['support_phone'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Office / HQ Address</label>
                <input type="text" name="office_address" class="form-control" value="<?php echo htmlspecialchars($settings['office_address'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Operating Hours</label>
                <input type="text" name="office_hours" class="form-control" value="<?php echo htmlspecialchars($settings['office_hours'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Tracking # Prefix (2–5 chars)</label>
                <input type="text" name="tracking_prefix" class="form-control" maxlength="5" style="text-transform:uppercase; font-family:monospace; font-weight:700;" value="<?php echo htmlspecialchars($settings['tracking_prefix'] ?? 'SWL') ?>">
              </div>
            </div>
            <button type="submit" name="save_branding" class="btn btn-primary" style="width:fit-content;">💾 Save Brand Settings</button>
          </form>
        </div>
      </div>

      <!-- Profile Tab -->
      <div class="stab-panel <?php echo $activeTab === 'profile' ? 'active' : '' ?>" id="tab-profile">
        <div class="form-card">
          <div class="form-section-title" style="grid-column:auto;">👤 Admin Profile</div>
          <div style="display:flex; gap:18px; align-items:center; margin: 16px 0 24px;">
            <div style="width:60px; height:60px; background:var(--steel); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.7rem; color:#fff; font-family:var(--font-display); font-weight:800;">
              <?php echo strtoupper(substr($admin['full_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div>
              <div style="font-weight:700; font-size:1.02rem;"><?php echo htmlspecialchars($admin['full_name'] ?? '') ?></div>
              <div style="color:var(--muted); font-size:.84rem;">@<?php echo htmlspecialchars($admin['username'] ?? '') ?> · Administrator</div>
            </div>
          </div>
          <form method="POST" style="display:flex; flex-direction:column; gap:16px;">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
            <div class="form-group">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($admin['full_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Username</label>
              <input type="text" class="form-control" value="<?php echo htmlspecialchars($admin['username'] ?? '') ?>" disabled style="opacity:.6;">
            </div>
            <button type="submit" name="update_profile" class="btn btn-primary" style="width:fit-content;">Save Profile</button>
          </form>
        </div>
      </div>

      <!-- Password Tab -->
      <div class="stab-panel <?php echo $activeTab === 'password' ? 'active' : '' ?>" id="tab-password">
        <div class="form-card">
          <div class="form-section-title" style="grid-column:auto;">🔒 Change Admin Password</div>
          <form method="POST" style="margin-top:16px; display:flex; flex-direction:column; gap:16px;">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">New Password (min 8 characters)</label>
              <input type="password" name="new_password" class="form-control" minlength="8" required>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" name="change_password" class="btn btn-primary" style="width:fit-content;">Update Password</button>
          </form>
        </div>
      </div>

      <!-- System Tab -->
      <div class="stab-panel <?php echo $activeTab === 'system' ? 'active' : '' ?>" id="tab-system">
        <div class="form-card">
          <div class="form-section-title" style="grid-column:auto;">🖥️ System &amp; Runtime</div>
          <div style="background:#f8f9fb; border-radius:10px; padding:16px; margin-top:16px;">
            <div class="info-row"><span class="info-row-label">PHP Runtime</span><span class="info-row-val"><?php echo PHP_VERSION ?></span></div>
            <div class="info-row"><span class="info-row-label">Database Engine</span><span class="info-row-val"><?php echo htmlspecialchars(db()->server_info) ?></span></div>
            <div class="info-row"><span class="info-row-label">Database Host</span><span class="info-row-val"><?php echo htmlspecialchars(DB_HOST) ?>:<?php echo DB_PORT ?></span></div>
            <div class="info-row"><span class="info-row-label">Total Shipments</span><span class="info-row-val"><?php echo number_format($totalParcels) ?></span></div>
            <div class="info-row"><span class="info-row-label">Total Scan Events</span><span class="info-row-val"><?php echo number_format($totalEvents) ?></span></div>
            <div class="info-row"><span class="info-row-label">Tracking API Endpoint</span><span class="info-row-val">/api/track.php?tn=SWL202600001</span></div>
            <div class="info-row"><span class="info-row-label">Server Time</span><span class="info-row-val"><?php echo date('D, M j Y · g:i A T') ?></span></div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
<script>
function showTab(name, btn) {
  document.querySelectorAll('.stab').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.stab-panel').forEach(p => p.classList.remove('active'));
  const panel = document.getElementById('tab-' + name);
  if (panel) panel.classList.add('active');
  if (btn) btn.classList.add('active');
}
</script>
</body>
</html>
