<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$siteName = siteSetting('site_name', SITE_NAME);
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: parcels.php'); exit; }

function loadParcel(int $id): ?array {
    $stmt = db()->prepare("SELECT * FROM parcels WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row;
}

$parcel = loadParcel($id);
if (!$parcel) { header('Location: parcels.php'); exit; }

$success = '';
$error   = '';

// ── Handle parcel update ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_parcel'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security check failed.';
    } else {
        $senderName = trim((string)($_POST['sender_name'] ?? ''));
        $carrier    = isValidCarrier((string)($_POST['carrier'] ?? '')) ? strtolower((string)$_POST['carrier']) : ($parcel['carrier'] ?? 'swiftway');
        $senderPh   = trim((string)($_POST['sender_phone'] ?? ''));
        $senderEm   = trim((string)($_POST['sender_email'] ?? ''));
        $senderAd   = trim((string)($_POST['sender_address'] ?? ''));
        $recipName  = trim((string)($_POST['recipient_name'] ?? ''));
        $recipPh    = trim((string)($_POST['recipient_phone'] ?? ''));
        $recipEm    = trim((string)($_POST['recipient_email'] ?? ''));
        $recipAd    = trim((string)($_POST['recipient_address'] ?? ''));
        $currLoc    = trim((string)($_POST['current_location'] ?? ''));
        $weightRaw  = trim((string)($_POST['weight'] ?? ''));
        $weight     = $weightRaw !== '' ? (float)$weightRaw : null;
        $pieces     = max(1, (int)($_POST['pieces'] ?? 1));
        $cost       = trim((string)($_POST['shipping_cost'] ?? ''));
        $desc       = trim((string)($_POST['description'] ?? ''));
        $service    = array_key_exists($_POST['service_type'] ?? '', allServices()) ? $_POST['service_type'] : 'standard';
        $status     = in_array($_POST['status'] ?? '', allStatuses(), true) ? $_POST['status'] : 'pending';
        $estRaw     = trim((string)($_POST['estimated_delivery'] ?? ''));
        $est        = $estRaw !== '' ? $estRaw : null;

        if ($senderName === '' || $recipName === '') {
            $error = 'Sender and recipient names are required.';
        } else {
            $stmt = db()->prepare("UPDATE parcels SET
                carrier = ?,
                sender_name = ?, sender_phone = ?, sender_email = ?, sender_address = ?,
                recipient_name = ?, recipient_phone = ?, recipient_email = ?, recipient_address = ?,
                current_location = ?, weight = ?, pieces = ?, shipping_cost = ?, description = ?,
                service_type = ?, status = ?, estimated_delivery = ?
                WHERE id = ?");
            $stmt->bind_param(
                'ssssssssssdisssssi',
                $carrier,
                $senderName, $senderPh, $senderEm, $senderAd,
                $recipName, $recipPh, $recipEm, $recipAd,
                $currLoc, $weight, $pieces, $cost, $desc,
                $service, $status, $est, $id
            );
            if ($stmt->execute()) {
                $success = 'Shipment details updated successfully.';
                $parcel  = loadParcel($id);
            } else {
                $error = 'Could not update shipment.';
            }
            $stmt->close();
        }
    }
}

// ── Handle add tracking event (+ optional live status sync) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security check failed.';
    } else {
        $evStatus = trim((string)($_POST['ev_status'] ?? ''));
        $evLoc    = trim((string)($_POST['ev_location'] ?? ''));
        $evDesc   = trim((string)($_POST['ev_description'] ?? ''));
        $evTime   = trim((string)($_POST['ev_time'] ?? ''));
        $syncStat = trim((string)($_POST['sync_status'] ?? ''));

        if ($evStatus === '') {
            $error = 'Checkpoint status title is required.';
        } else {
            $ts = $evTime !== '' ? date('Y-m-d H:i:s', strtotime($evTime)) : date('Y-m-d H:i:s');
            $stmt = db()->prepare("INSERT INTO tracking_events (parcel_id, status, location, description, event_time) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('issss', $id, $evStatus, $evLoc, $evDesc, $ts);
            if ($stmt->execute()) {
                $stmt->close();
                // Sync parcel current_location and optional status
                if ($syncStat !== '' && in_array($syncStat, allStatuses(), true)) {
                    $uStmt = db()->prepare("UPDATE parcels SET status = ?, current_location = IF(? != '', ?, current_location) WHERE id = ?");
                    $uStmt->bind_param('sssi', $syncStat, $evLoc, $evLoc, $id);
                    $uStmt->execute();
                    $uStmt->close();
                } elseif ($evLoc !== '') {
                    $uStmt = db()->prepare("UPDATE parcels SET current_location = ? WHERE id = ?");
                    $uStmt->bind_param('si', $evLoc, $id);
                    $uStmt->execute();
                    $uStmt->close();
                }
                $parcel  = loadParcel($id);
                $success = 'Tracking checkpoint added and live status synced.';
            } else {
                $stmt->close();
                $error = 'Failed to add tracking event.';
            }
        }
    }
}

// ── Handle delete tracking event ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? null)) {
        $eid = (int)($_POST['event_id'] ?? 0);
        if ($eid > 0) {
            $stmt = db()->prepare("DELETE FROM tracking_events WHERE id = ? AND parcel_id = ?");
            $stmt->bind_param('ii', $eid, $id);
            $stmt->execute();
            $stmt->close();
            $success = 'Tracking checkpoint removed.';
        }
    }
}

// Reload timeline events
$evStmt = db()->prepare("SELECT * FROM tracking_events WHERE parcel_id = ? ORDER BY event_time DESC, id DESC");
$evStmt->bind_param('i', $id);
$evStmt->execute();
$evRes  = $evStmt->get_result();
$events = [];
while ($ev = $evRes->fetch_assoc()) $events[] = $ev;
$evStmt->close();

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage <?php echo htmlspecialchars($parcel['tracking_number']) ?> — <?php echo htmlspecialchars($siteName) ?> Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .edit-grid { display: grid; grid-template-columns: 1fr 400px; gap: 24px; align-items: start; }
  .preset-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
  .preset-chip { font-size: .72rem; font-weight: 600; padding: 4px 10px; border-radius: 999px; border: 1px solid var(--border); background: var(--light); color: var(--navy); cursor: pointer; transition: .15s; }
  .preset-chip:hover { border-color: var(--gold); background: #FFFBEB; }
  .carrier-grid-sm { display: grid; grid-template-columns: repeat(auto-fill, minmax(128px, 1fr)); gap: 8px; }
  .carrier-opt { position: relative; cursor: pointer; }
  .carrier-opt input { position: absolute; opacity: 0; pointer-events: none; }
  .carrier-opt-card { display: flex; flex-direction: column; align-items: center; gap: 5px; padding: 9px 6px; border: 2px solid var(--border); border-radius: 10px; background: #fff; text-align: center; transition: .15s; }
  .carrier-opt input:checked + .carrier-opt-card { border-color: #F59E0B; background: #FFFBEB; }
  .carrier-opt-name { font-size: .72rem; font-weight: 700; color: var(--ink); }
  @media (max-width: 1080px) { .edit-grid { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <div class="admin-main">
    <div class="admin-topbar">
      <div style="display:flex; align-items:center; gap:12px;">
        <button type="button" id="adminSidebarToggle" class="btn btn-secondary btn-sm mobile-only-btn">☰</button>
        <div class="topbar-title" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <span>Manage — <span class="tn-mono"><?php echo htmlspecialchars($parcel['tracking_number']) ?></span></span>
          <?php echo renderCarrierBadge($parcel['carrier'] ?? 'swiftway'); ?>
        </div>
      </div>
      <div class="topbar-right">
        <a href="/?tn=<?php echo urlencode($parcel['tracking_number']) ?>" target="_blank" class="btn btn-secondary btn-sm">🌐 Live Track</a>
        <a href="/print-receipt.php?tn=<?php echo urlencode($parcel['tracking_number']) ?>" target="_blank" class="btn btn-secondary btn-sm">🖨️ Waybill</a>
        <a href="parcels.php" class="btn btn-secondary btn-sm">← All Shipments</a>
      </div>
    </div>

    <div class="admin-content">

      <?php if ($success): ?>
      <div class="alert alert-success">✅ <?php echo htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-error">⚠ <?php echo htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="edit-grid">

        <!-- Left: shipment details -->
        <div>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
            <input type="hidden" name="update_parcel" value="1">
            <div class="form-card">
              <div class="form-grid">

                <div class="form-section-title">🚚 Fulfillment Carrier</div>
                <div class="form-group full">
                  <div class="carrier-grid-sm">
                    <?php $curCarrier = $parcel['carrier'] ?? 'swiftway'; ?>
                    <?php foreach (allCarriers() as $cid => $c): ?>
                    <label class="carrier-opt">
                      <input type="radio" name="carrier" value="<?php echo htmlspecialchars($cid) ?>" <?php echo $curCarrier === $cid ? 'checked' : '' ?>>
                      <div class="carrier-opt-card">
                        <?php echo renderCarrierLogo($cid, 24) ?>
                        <div class="carrier-opt-name"><?php echo htmlspecialchars($c['short']) ?></div>
                      </div>
                    </label>
                    <?php endforeach; ?>
                  </div>
                </div>

                <div class="form-section-title">📤 Sender</div>

                <div class="form-group">
                  <label class="form-label">Sender Name</label>
                  <input type="text" name="sender_name" class="form-control" value="<?php echo htmlspecialchars($parcel['sender_name']) ?>" required>
                </div>
                <div class="form-group">
                  <label class="form-label">Sender Phone</label>
                  <input type="tel" name="sender_phone" class="form-control" value="<?php echo htmlspecialchars($parcel['sender_phone'] ?? '') ?>">
                </div>
                <div class="form-group full">
                  <label class="form-label">Sender Email</label>
                  <input type="email" name="sender_email" class="form-control" value="<?php echo htmlspecialchars($parcel['sender_email'] ?? '') ?>">
                </div>
                <div class="form-group full">
                  <label class="form-label">Sender Address</label>
                  <textarea name="sender_address" class="form-control" rows="2"><?php echo htmlspecialchars($parcel['sender_address']) ?></textarea>
                </div>

                <div class="form-section-title" style="margin-top:8px;">📥 Recipient</div>

                <div class="form-group">
                  <label class="form-label">Recipient Name</label>
                  <input type="text" name="recipient_name" class="form-control" value="<?php echo htmlspecialchars($parcel['recipient_name']) ?>" required>
                </div>
                <div class="form-group">
                  <label class="form-label">Recipient Phone</label>
                  <input type="tel" name="recipient_phone" class="form-control" value="<?php echo htmlspecialchars($parcel['recipient_phone'] ?? '') ?>">
                </div>
                <div class="form-group full">
                  <label class="form-label">Recipient Email</label>
                  <input type="email" name="recipient_email" class="form-control" value="<?php echo htmlspecialchars($parcel['recipient_email'] ?? '') ?>">
                </div>
                <div class="form-group full">
                  <label class="form-label">Recipient Address</label>
                  <textarea name="recipient_address" class="form-control" rows="2"><?php echo htmlspecialchars($parcel['recipient_address']) ?></textarea>
                </div>

                <div class="form-section-title" style="margin-top:8px;">📦 Cargo &amp; Live Status</div>

                <div class="form-group">
                  <label class="form-label">Service Tier</label>
                  <select name="service_type" class="form-control">
                    <?php foreach (allServices() as $st => $lbl): ?>
                    <option value="<?php echo $st ?>" <?php echo $parcel['service_type'] === $st ? 'selected' : '' ?>><?php echo htmlspecialchars($lbl) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group">
                  <label class="form-label">Current Status</label>
                  <select name="status" class="form-control">
                    <?php foreach (allStatuses() as $st): ?>
                    <option value="<?php echo $st ?>" <?php echo $parcel['status'] === $st ? 'selected' : '' ?>><?php echo statusLabel($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group full">
                  <label class="form-label">Current Checkpoint / Location</label>
                  <input type="text" name="current_location" class="form-control" placeholder="e.g. Memphis Regional Air Hub, TN" value="<?php echo htmlspecialchars($parcel['current_location'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label class="form-label">Weight (kg)</label>
                  <input type="number" name="weight" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($parcel['weight'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label class="form-label">Pieces</label>
                  <input type="number" name="pieces" class="form-control" min="1" value="<?php echo (int)($parcel['pieces'] ?? 1) ?>">
                </div>

                <div class="form-group">
                  <label class="form-label">Declared Shipping Fee</label>
                  <input type="text" name="shipping_cost" class="form-control" value="<?php echo htmlspecialchars($parcel['shipping_cost'] ?? '') ?>">
                </div>

                <div class="form-group">
                  <label class="form-label">Est. Delivery Date</label>
                  <input type="date" name="estimated_delivery" class="form-control" value="<?php echo htmlspecialchars($parcel['estimated_delivery'] ?? '') ?>">
                </div>

                <div class="form-group full">
                  <label class="form-label">Contents / Description</label>
                  <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($parcel['description'] ?? '') ?></textarea>
                </div>

              </div>
              <div style="margin-top:24px;">
                <button type="submit" class="btn btn-primary">💾 Save Shipment Changes</button>
              </div>
            </div>
          </form>
        </div>

        <!-- Right: live scan & timeline manager -->
        <div>
          <div class="form-card" style="margin-bottom:20px;">
            <div style="font-family:var(--font-display); font-weight:800; letter-spacing:-.01em; color:var(--steel); text-transform:uppercase; margin-bottom:14px; padding-bottom:10px; border-bottom:2px solid var(--gold);">
              ➕ Log Live Checkpoint Scan
            </div>

            <!-- One-click presets -->
            <div class="preset-chips">
              <button type="button" class="preset-chip" onclick="applyPreset('Picked Up','picked_up','Collected by Swift-Way courier and scanned into dispatch.')">Picked Up</button>
              <button type="button" class="preset-chip" onclick="applyPreset('Arrived at Sorting Hub','in_transit','Package processed at regional sorting facility.')">Sorting Hub</button>
              <button type="button" class="preset-chip" onclick="applyPreset('Customs Cleared','in_transit','Import customs inspection completed and released for transit.')">Customs Cleared</button>
              <button type="button" class="preset-chip" onclick="applyPreset('Out for Delivery','out_for_delivery','Loaded onto local delivery vehicle for final handoff.')">Out for Delivery</button>
              <button type="button" class="preset-chip" onclick="applyPreset('Delivered','delivered','Delivered and signed by recipient.')">Delivered</button>
              <button type="button" class="preset-chip" onclick="applyPreset('Delivery Exception','failed','Delivery attempt unsuccessful; recipient notified.')">Exception</button>
            </div>

            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
              <input type="hidden" name="add_event" value="1">

              <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label">Scan Title <span style="color:#EF4444;">*</span></label>
                <input type="text" id="ev_status" name="ev_status" class="form-control" placeholder="e.g. Arrived at Sorting Hub" required>
              </div>
              <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label">Checkpoint Location</label>
                <input type="text" id="ev_location" name="ev_location" class="form-control" placeholder="e.g. Chicago O'Hare Air Hub, IL" value="<?php echo htmlspecialchars($parcel['current_location'] ?? '') ?>">
              </div>
              <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label">Also Update Live Shipment Status</label>
                <select id="sync_status" name="sync_status" class="form-control">
                  <option value="">Keep current (<?php echo statusLabel($parcel['status']) ?>)</option>
                  <?php foreach (allStatuses() as $st): ?>
                  <option value="<?php echo $st ?>">Set status → <?php echo statusLabel($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label">Scan Timestamp (Optional)</label>
                <input type="datetime-local" name="ev_time" class="form-control" value="<?php echo date('Y-m-d\TH:i') ?>">
              </div>
              <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Notes / Details</label>
                <textarea id="ev_description" name="ev_description" class="form-control" rows="2" placeholder="Optional scan notes…"></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-sm" style="width:100%; justify-content:center;">Add Checkpoint &amp; Sync</button>
            </form>
          </div>

          <div class="form-card">
            <div style="font-family:var(--font-display); font-weight:800; letter-spacing:-.01em; color:var(--steel); text-transform:uppercase; margin-bottom:18px; padding-bottom:10px; border-bottom:2px solid var(--gold);">
              📍 Shipment History (<?php echo count($events) ?>)
            </div>
            <?php if (empty($events)): ?>
            <div class="empty-state" style="padding:24px;"><p>No checkpoints recorded yet.</p></div>
            <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:12px; max-height:480px; overflow-y:auto;">
              <?php foreach ($events as $ev): ?>
              <div style="border:1px solid var(--border); border-radius:10px; padding:14px;">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:8px;">
                  <div>
                    <div style="font-weight:700; font-size:.88rem; color:var(--text);"><?php echo htmlspecialchars($ev['status']) ?></div>
                    <?php if (!empty($ev['location'])): ?>
                    <div style="font-size:.78rem; color:var(--steel-lt); margin:2px 0;">📍 <?php echo htmlspecialchars($ev['location']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($ev['description'])): ?>
                    <div style="font-size:.8rem; color:var(--muted); margin:2px 0;"><?php echo htmlspecialchars($ev['description']) ?></div>
                    <?php endif; ?>
                    <div style="font-size:.72rem; color:var(--muted); margin-top:4px;"><?php echo date('M j, Y · g:i A', strtotime($ev['event_time'])) ?></div>
                  </div>
                  <form method="POST" onsubmit="return confirm('Delete this tracking checkpoint?')">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="delete_event" value="1">
                    <input type="hidden" name="event_id" value="<?php echo (int)$ev['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                  </form>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
<script>
function applyPreset(title, statusVal, desc) {
  document.getElementById('ev_status').value = title;
  document.getElementById('sync_status').value = statusVal;
  document.getElementById('ev_description').value = desc;
  document.getElementById('ev_location').focus();
}
</script>
</body>
</html>
