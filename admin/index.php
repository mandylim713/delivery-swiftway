<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$siteName = siteSetting('site_name', SITE_NAME);

function getCount(string $where = ''): int {
    $sql = "SELECT COUNT(*) AS n FROM parcels" . ($where ? " WHERE $where" : '');
    $r   = query($sql);
    return $r ? (int)($r->fetch_assoc()['n'] ?? 0) : 0;
}

$total            = getCount();
$delivered        = getCount("status = 'delivered'");
$inTransit        = getCount("status = 'in_transit'");
$outForDelivery   = getCount("status = 'out_for_delivery'");
$pending          = getCount("status IN ('pending','picked_up')");
$exceptions       = getCount("status IN ('failed','returned')");
$today            = getCount("DATE(created_at) = CURDATE()");

$recentRes = query("SELECT * FROM parcels ORDER BY updated_at DESC, created_at DESC LIMIT 10");
$recent    = [];
if ($recentRes) {
    while ($row = $recentRes->fetch_assoc()) {
        $recent[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — <?php echo htmlspecialchars($siteName) ?> Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <div class="admin-main">
    <div class="admin-topbar">
      <div style="display:flex; align-items:center; gap:12px;">
        <button type="button" id="adminSidebarToggle" class="btn btn-secondary btn-sm mobile-only-btn">☰</button>
        <div class="topbar-title">Operations Dashboard</div>
      </div>
      <div class="topbar-right">
        <form method="GET" action="parcels.php" style="display:flex; gap:6px; align-items:center;">
          <input type="text" name="search" class="form-control" placeholder="Quick search tracking #…" style="padding:6px 12px; font-size:.82rem; width:210px;">
        </form>
        <a href="create-parcel.php" class="btn btn-primary btn-sm">+ New Shipment</a>
      </div>
    </div>

    <div class="admin-content">

      <!-- KPI Cards -->
      <div class="stat-cards">
        <div class="stat-card">
          <div class="stat-card-top">
            <div>
              <div class="stat-card-num"><?php echo number_format($total) ?></div>
              <div class="stat-card-lbl">Total Shipments</div>
            </div>
            <div class="stat-card-icon" style="background:#EFF6FF;">📦</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-top">
            <div>
              <div class="stat-card-num" style="color:#F59E0B;"><?php echo number_format($inTransit) ?></div>
              <div class="stat-card-lbl">In Transit</div>
            </div>
            <div class="stat-card-icon" style="background:#FEF3C7;">🚚</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-top">
            <div>
              <div class="stat-card-num" style="color:#8B5CF6;"><?php echo number_format($outForDelivery) ?></div>
              <div class="stat-card-lbl">Out for Delivery</div>
            </div>
            <div class="stat-card-icon" style="background:#EDE9FE;">📍</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-top">
            <div>
              <div class="stat-card-num" style="color:#10B981;"><?php echo number_format($delivered) ?></div>
              <div class="stat-card-lbl">Delivered</div>
            </div>
            <div class="stat-card-icon" style="background:#D1FAE5;">✅</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-top">
            <div>
              <div class="stat-card-num" style="color:#64748B;"><?php echo number_format($pending) ?></div>
              <div class="stat-card-lbl">Pending / Picked Up</div>
            </div>
            <div class="stat-card-icon" style="background:#F1F5F9;">⏳</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-card-top">
            <div>
              <div class="stat-card-num" style="color:#EF4444;"><?php echo number_format($exceptions) ?></div>
              <div class="stat-card-lbl">Exceptions</div>
            </div>
            <div class="stat-card-icon" style="background:#FEE2E2;">⚠️</div>
          </div>
        </div>
      </div>

      <!-- Status Distribution Bar -->
      <?php if ($total > 0): ?>
      <div class="data-card" style="margin-bottom:24px; padding:18px 24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; font-size:.82rem;">
          <strong style="color:var(--navy);">Fleet Status Distribution</strong>
          <span style="color:var(--muted);"><?php echo $today ?> created today</span>
        </div>
        <div style="display:flex; height:10px; border-radius:999px; overflow:hidden; background:#E5E7EB;">
          <?php if ($delivered > 0): ?><div title="Delivered: <?php echo $delivered ?>" style="width:<?php echo round($delivered / $total * 100, 1) ?>%; background:#10B981;"></div><?php endif; ?>
          <?php if ($outForDelivery > 0): ?><div title="Out for Delivery: <?php echo $outForDelivery ?>" style="width:<?php echo round($outForDelivery / $total * 100, 1) ?>%; background:#8B5CF6;"></div><?php endif; ?>
          <?php if ($inTransit > 0): ?><div title="In Transit: <?php echo $inTransit ?>" style="width:<?php echo round($inTransit / $total * 100, 1) ?>%; background:#F59E0B;"></div><?php endif; ?>
          <?php if ($pending > 0): ?><div title="Pending/Picked Up: <?php echo $pending ?>" style="width:<?php echo round($pending / $total * 100, 1) ?>%; background:#64748B;"></div><?php endif; ?>
          <?php if ($exceptions > 0): ?><div title="Exceptions: <?php echo $exceptions ?>" style="width:<?php echo round($exceptions / $total * 100, 1) ?>%; background:#EF4444;"></div><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Recent Shipments -->
      <div class="data-card">
        <div class="data-card-header">
          <div class="data-card-title">Recent Shipment Activity</div>
          <div style="display:flex; gap:8px;">
            <a href="export-parcels.php" class="btn btn-secondary btn-sm">📥 Export CSV</a>
            <a href="parcels.php" class="btn btn-secondary btn-sm">View All</a>
          </div>
        </div>
        <div class="table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Tracking #</th>
                <th>Carrier</th>
                <th>Sender → Recipient</th>
                <th>Current Location</th>
                <th>Service</th>
                <th>Status</th>
                <th>Updated</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recent)): ?>
              <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">📭</div><p>No shipments yet. <a href="create-parcel.php">Create your first shipment</a>.</p></div></td></tr>
              <?php else: foreach ($recent as $p): ?>
              <tr>
                <td><span class="tn-mono"><?php echo htmlspecialchars($p['tracking_number']) ?></span></td>
                <td><?php echo renderCarrierBadge($p['carrier'] ?? 'swiftway'); ?></td>
                <td>
                  <div style="font-weight:600; font-size:.86rem;"><?php echo htmlspecialchars($p['sender_name']) ?> → <?php echo htmlspecialchars($p['recipient_name']) ?></div>
                  <div style="font-size:.74rem; color:var(--muted);"><?php echo htmlspecialchars($p['description'] ?: 'Standard Parcel') ?></div>
                </td>
                <td style="font-size:.82rem; color:var(--steel-lt);"><?php echo htmlspecialchars($p['current_location'] ?: '—') ?></td>
                <td style="text-transform:capitalize; font-size:.84rem;"><?php echo htmlspecialchars($p['service_type']) ?></td>
                <td>
                  <span class="status-badge" style="background:<?php echo statusColor($p['status']) ?>22; color:<?php echo statusColor($p['status']) ?>;">
                    <?php echo statusLabel($p['status']) ?>
                  </span>
                </td>
                <td style="font-size:.8rem; color:var(--muted);"><?php echo date('M j, g:i A', strtotime($p['updated_at'])) ?></td>
                <td style="white-space:nowrap;">
                  <a href="edit-parcel.php?id=<?php echo (int)$p['id'] ?>" class="btn btn-secondary btn-sm">Manage</a>
                  <a href="/?tn=<?php echo urlencode($p['tracking_number']) ?>" target="_blank" class="btn btn-secondary btn-sm" title="View Public Tracking">🌐</a>
                  <a href="/print-receipt.php?tn=<?php echo urlencode($p['tracking_number']) ?>" target="_blank" class="btn btn-secondary btn-sm" title="Print Waybill">🖨️</a>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
</body>
</html>
