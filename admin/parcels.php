<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$siteName = siteSetting('site_name', SITE_NAME);
$search   = trim((string)($_GET['search'] ?? ''));
$filter   = trim((string)($_GET['status'] ?? ''));
$service  = trim((string)($_GET['service'] ?? ''));
$carrierF = trim((string)($_GET['carrier'] ?? ''));
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 15;
$offset   = ($page - 1) * $perPage;

$where  = [];
$params = [];
$types  = '';

if ($search !== '') {
    $where[] = "(tracking_number LIKE ? OR sender_name LIKE ? OR recipient_name LIKE ? OR current_location LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}
if ($filter !== '' && $filter !== 'all' && in_array($filter, allStatuses(), true)) {
    $where[]  = "status = ?";
    $params[] = $filter;
    $types   .= 's';
}
if ($service !== '' && $service !== 'all' && array_key_exists($service, allServices())) {
    $where[]  = "service_type = ?";
    $params[] = $service;
    $types   .= 's';
}
if ($carrierF !== '' && $carrierF !== 'all' && isValidCarrier($carrierF)) {
    $where[]  = "carrier = ?";
    $params[] = strtolower($carrierF);
    $types   .= 's';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total count
$cStmt = db()->prepare("SELECT COUNT(*) AS n FROM parcels $whereSql");
if ($types !== '') $cStmt->bind_param($types, ...$params);
$cStmt->execute();
$total = (int)($cStmt->get_result()->fetch_assoc()['n'] ?? 0);
$cStmt->close();
$pages = max(1, (int)ceil($total / $perPage));

// Fetch page
$listSql = "SELECT * FROM parcels $whereSql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$lStmt   = db()->prepare($listSql);
$lParams = array_merge($params, [$perPage, $offset]);
$lTypes  = $types . 'ii';
$lStmt->bind_param($lTypes, ...$lParams);
$lStmt->execute();
$res     = $lStmt->get_result();
$parcels = [];
while ($row = $res->fetch_assoc()) $parcels[] = $row;
$lStmt->close();

$statuses = allStatuses();
$services = allServices();
$csrf     = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Shipments — <?php echo htmlspecialchars($siteName) ?> Admin</title>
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
        <div class="topbar-title">All Shipments</div>
      </div>
      <div class="topbar-right">
        <a href="export-parcels.php" class="btn btn-secondary btn-sm">📥 Export CSV</a>
        <a href="create-parcel.php" class="btn btn-primary btn-sm">+ New Shipment</a>
      </div>
    </div>

    <div class="admin-content">
      <div class="data-card">

        <!-- Filters -->
        <div class="data-card-header">
          <form method="GET" action="parcels.php" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; flex:1;">
            <input
              type="text"
              name="search"
              class="form-control"
              placeholder="Search tracking #, sender, recipient, location…"
              value="<?php echo htmlspecialchars($search) ?>"
              style="max-width:290px; padding:8px 12px; font-size:.85rem;"
            >
            <select name="status" class="form-control" style="max-width:175px; padding:8px 12px; font-size:.85rem;">
              <option value="all">All Statuses</option>
              <?php foreach ($statuses as $s): ?>
              <option value="<?php echo $s ?>" <?php echo $filter === $s ? 'selected' : '' ?>><?php echo statusLabel($s) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="service" class="form-control" style="max-width:170px; padding:8px 12px; font-size:.85rem;">
              <option value="all">All Services</option>
              <?php foreach ($services as $key => $lbl): ?>
              <option value="<?php echo $key ?>" <?php echo $service === $key ? 'selected' : '' ?>><?php echo ucfirst($key) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="carrier" class="form-control" style="max-width:175px; padding:8px 12px; font-size:.85rem;">
              <option value="all">All Carriers</option>
              <?php foreach (allCarriers() as $cid => $cm): ?>
              <option value="<?php echo htmlspecialchars($cid) ?>" <?php echo $carrierF === $cid ? 'selected' : '' ?>><?php echo htmlspecialchars($cm['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            <?php if ($search !== '' || ($filter !== '' && $filter !== 'all') || ($service !== '' && $service !== 'all') || ($carrierF !== '' && $carrierF !== 'all')): ?>
            <a href="parcels.php" class="btn btn-secondary btn-sm">Clear</a>
            <?php endif; ?>
          </form>
          <div style="font-size:.82rem; color:var(--muted); white-space:nowrap;"><?php echo number_format($total) ?> shipment<?php echo $total !== 1 ? 's' : '' ?></div>
        </div>

        <div class="table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Tracking #</th>
                <th>Carrier</th>
                <th>Sender</th>
                <th>Recipient</th>
                <th>Location</th>
                <th>Service</th>
                <th>Status</th>
                <th>Est. Delivery</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($parcels)): ?>
              <tr><td colspan="9">
                <div class="empty-state">
                  <div class="empty-icon">📭</div>
                  <p>No shipments match your filter.</p>
                </div>
              </td></tr>
              <?php else: foreach ($parcels as $p): ?>
              <tr>
                <td>
                  <span class="tn-mono"><?php echo htmlspecialchars($p['tracking_number']) ?></span>
                  <div style="font-size:.72rem; color:var(--muted); margin-top:2px;"><?php echo date('M j, Y', strtotime($p['created_at'])) ?></div>
                </td>
                <td><?php echo renderCarrierBadge($p['carrier'] ?? 'swiftway'); ?></td>
                <td>
                  <div style="font-weight:600; font-size:.86rem;"><?php echo htmlspecialchars($p['sender_name']) ?></div>
                  <div style="font-size:.74rem; color:var(--muted);"><?php echo htmlspecialchars($p['sender_phone'] ?? '') ?></div>
                </td>
                <td>
                  <div style="font-weight:600; font-size:.86rem;"><?php echo htmlspecialchars($p['recipient_name']) ?></div>
                  <div style="font-size:.74rem; color:var(--muted);"><?php echo htmlspecialchars($p['recipient_phone'] ?? '') ?></div>
                </td>
                <td style="font-size:.82rem; color:var(--steel-lt); max-width:170px;"><?php echo htmlspecialchars($p['current_location'] ?: '—') ?></td>
                <td style="text-transform:capitalize; font-size:.84rem;">
                  <?php echo htmlspecialchars($p['service_type']) ?>
                  <?php if ($p['weight']): ?><div style="font-size:.72rem; color:var(--muted);"><?php echo htmlspecialchars($p['weight']) ?> kg</div><?php endif; ?>
                </td>
                <td>
                  <span class="status-badge" style="background:<?php echo statusColor($p['status']) ?>22; color:<?php echo statusColor($p['status']) ?>;">
                    <?php echo statusLabel($p['status']) ?>
                  </span>
                </td>
                <td style="font-size:.82rem;"><?php echo $p['estimated_delivery'] ? date('M j, Y', strtotime($p['estimated_delivery'])) : '—' ?></td>
                <td style="white-space:nowrap;">
                  <a href="edit-parcel.php?id=<?php echo (int)$p['id'] ?>" class="btn btn-secondary btn-sm">Manage</a>
                  <a href="/?tn=<?php echo urlencode($p['tracking_number']) ?>" target="_blank" class="btn btn-secondary btn-sm" title="Live Track">🌐</a>
                  <a href="/print-receipt.php?tn=<?php echo urlencode($p['tracking_number']) ?>" target="_blank" class="btn btn-secondary btn-sm" title="Print Waybill">🖨️</a>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    onclick="confirmDelete(<?php echo (int)$p['id'] ?>, '<?php echo htmlspecialchars(addslashes($p['tracking_number'])) ?>')"
                    title="Delete"
                  >🗑</button>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <div class="pagination">
          <?php if ($page > 1): ?>
          <a href="?page=<?php echo $page - 1 ?>&search=<?php echo urlencode($search) ?>&status=<?php echo urlencode($filter) ?>&service=<?php echo urlencode($service) ?>" class="page-btn">← Prev</a>
          <?php endif; ?>
          <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
          <a href="?page=<?php echo $i ?>&search=<?php echo urlencode($search) ?>&status=<?php echo urlencode($filter) ?>&service=<?php echo urlencode($service) ?>" class="page-btn <?php echo $i === $page ? 'active' : '' ?>"><?php echo $i ?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?>
          <a href="?page=<?php echo $page + 1 ?>&search=<?php echo urlencode($search) ?>&status=<?php echo urlencode($filter) ?>&service=<?php echo urlencode($service) ?>" class="page-btn">Next →</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>

<!-- Delete confirmation modal -->
<div id="deleteModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:#fff; border-radius:16px; padding:32px; max-width:410px; width:90%; box-shadow:0 24px 64px rgba(0,0,0,.25);">
    <h3 style="font-family:var(--font-display); font-size:1.25rem; font-weight:800; letter-spacing:-.02em; color:#0F172A; margin-bottom:10px;">Confirm Deletion</h3>
    <p style="color:#6B7280; font-size:.9rem; margin-bottom:24px;">Delete shipment <strong id="deleteLabel"></strong> and all its tracking history? This action cannot be undone.</p>
    <div style="display:flex; gap:10px; justify-content:flex-end;">
      <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancel</button>
      <form method="POST" action="delete-parcel.php" style="display:inline;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
        <input type="hidden" name="id" id="deleteId">
        <button type="submit" class="btn btn-danger">Yes, Delete</button>
      </form>
    </div>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
<script>
function confirmDelete(id, tn) {
  document.getElementById('deleteId').value = id;
  document.getElementById('deleteLabel').textContent = tn;
  document.getElementById('deleteModal').style.display = 'flex';
}
function closeModal() {
  document.getElementById('deleteModal').style.display = 'none';
}
</script>
</body>
</html>
