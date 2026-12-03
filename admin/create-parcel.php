<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$siteName = siteSetting('site_name', SITE_NAME);
$siteDomain = siteSetting('site_domain', SITE_DOMAIN);
$success  = '';
$error    = '';
$createdId = 0;
$createdTn = '';
$selectedCarrier = isValidCarrier((string)($_POST['carrier'] ?? '')) ? strtolower((string)$_POST['carrier']) : 'swiftway';
$newTN    = generateTrackingNumber($selectedCarrier);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security check failed. Please try again.';
    } else {
        $customTn   = strtoupper(trim((string)($_POST['tracking_number'] ?? '')));
        $carrier    = isValidCarrier((string)($_POST['carrier'] ?? '')) ? strtolower((string)$_POST['carrier']) : 'swiftway';
        $carrierMeta = getCarrier($carrier);
        $tn         = $customTn !== '' ? preg_replace('/[^A-Z0-9\-]/', '', $customTn) : generateTrackingNumber($carrier);
        $senderName = trim((string)($_POST['sender_name'] ?? ''));
        $senderPh   = trim((string)($_POST['sender_phone'] ?? ''));
        $senderEm   = trim((string)($_POST['sender_email'] ?? ''));
        $senderAd   = trim((string)($_POST['sender_address'] ?? ''));
        $recipName  = trim((string)($_POST['recipient_name'] ?? ''));
        $recipPh    = trim((string)($_POST['recipient_phone'] ?? ''));
        $recipEm    = trim((string)($_POST['recipient_email'] ?? ''));
        $recipAd    = trim((string)($_POST['recipient_address'] ?? ''));
        $originLoc  = trim((string)($_POST['origin_location'] ?? 'Origin Dispatch Hub'));
        $weightRaw  = trim((string)($_POST['weight'] ?? ''));
        $weight     = $weightRaw !== '' ? (float)$weightRaw : null;
        $pieces     = max(1, (int)($_POST['pieces'] ?? 1));
        $cost       = trim((string)($_POST['shipping_cost'] ?? ''));
        $desc       = trim((string)($_POST['description'] ?? ''));
        $service    = array_key_exists($_POST['service_type'] ?? '', allServices()) ? $_POST['service_type'] : 'standard';
        $status     = in_array($_POST['status'] ?? '', allStatuses(), true) ? $_POST['status'] : 'pending';
        $estRaw     = trim((string)($_POST['estimated_delivery'] ?? ''));
        $est        = $estRaw !== '' ? $estRaw : null;

        if ($senderName === '' || $senderAd === '' || $recipName === '' || $recipAd === '') {
            $error = 'Please fill in all required fields (sender & recipient name and address).';
        } elseif ($tn === '') {
            $error = 'Invalid tracking number format.';
        } else {
            $stmt = db()->prepare("INSERT INTO parcels
                (tracking_number, carrier, sender_name, sender_phone, sender_email, sender_address,
                 recipient_name, recipient_phone, recipient_email, recipient_address,
                 current_location, weight, pieces, shipping_cost, description, service_type, status, estimated_delivery)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param(
                'sssssssssssdisssss',
                $tn, $carrier, $senderName, $senderPh, $senderEm, $senderAd,
                $recipName, $recipPh, $recipEm, $recipAd,
                $originLoc, $weight, $pieces, $cost, $desc, $service, $status, $est
            );

            if ($stmt->execute()) {
                $pid = $stmt->insert_id;
                $stmt->close();

                $cName      = $carrierMeta['name'];
                $initStatus = statusLabel($status) === 'Pending' ? 'Shipment Created' : statusLabel($status);
                $initDesc   = match($status) {
                    'picked_up'  => "Parcel collected by {$cName} courier and scanned into dispatch.",
                    'in_transit' => "Shipment registered with {$cName} and dispatched into transit network.",
                    default      => "Electronic waybill issued via {$cName} and shipment manifest registered.",
                };
                $eStmt = db()->prepare("INSERT INTO tracking_events (parcel_id, status, location, description) VALUES (?, ?, ?, ?)");
                $eStmt->bind_param('isss', $pid, $initStatus, $originLoc, $initDesc);
                $eStmt->execute();
                $eStmt->close();

                $createdId = $pid;
                $createdTn = $tn;
                $success   = "Shipment created under <strong>" . htmlspecialchars($cName) . "</strong>! Tracking #: <strong>" . htmlspecialchars($tn) . "</strong>";
                $selectedCarrier = 'swiftway';
                $newTN     = generateTrackingNumber('swiftway');
                $_POST     = [];
            } else {
                $error = (db()->errno === 1062)
                    ? 'That tracking number already exists. Please use a different one.'
                    : 'Failed to create shipment. Please check your inputs and try again.';
                $stmt->close();
            }
        }
    }
}

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Shipment — <?php echo htmlspecialchars($siteName) ?> Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .carrier-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
  .carrier-option { position: relative; cursor: pointer; }
  .carrier-option input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
  .carrier-card { display: flex; flex-direction: column; align-items: center; gap: 7px; padding: 12px 10px; border: 2px solid var(--border); border-radius: 12px; background: #fff; transition: .18s ease; text-align: center; }
  .carrier-card:hover { border-color: #94A3B8; transform: translateY(-1px); }
  .carrier-option input:checked + .carrier-card { border-color: #F59E0B; background: #FFFBEB; box-shadow: 0 4px 14px rgba(245,158,11,.18); }
  .carrier-card-name { font-size: .78rem; font-weight: 700; color: var(--ink); line-height: 1.2; }
  .carrier-card-tag { font-size: .68rem; color: var(--muted); font-family: var(--font-mono); }
  .mockup-preview { border-radius: 14px; overflow: hidden; border: 1px solid var(--border); background: #fff; box-shadow: var(--shadow-sm); }
  .mockup-preview-hdr { padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
  .mockup-preview-sub { padding: 10px 18px; background: #F8FAFC; border-top: 1px solid var(--border); font-size: .78rem; color: var(--muted); display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
</style>
</head>
<body>

<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <div class="admin-main">
    <div class="admin-topbar">
      <div style="display:flex; align-items:center; gap:12px;">
        <button type="button" id="adminSidebarToggle" class="btn btn-secondary btn-sm mobile-only-btn">☰</button>
        <div class="topbar-title">Create New Shipment</div>
      </div>
      <div class="topbar-right">
        <a href="parcels.php" class="btn btn-secondary btn-sm">← All Shipments</a>
      </div>
    </div>

    <div class="admin-content">

      <?php if ($success): ?>
      <div class="alert alert-success" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <span>✅ <?php echo $success ?></span>
        <span style="display:flex; gap:8px;">
          <a href="edit-parcel.php?id=<?php echo $createdId ?>" class="btn btn-secondary btn-sm">Manage Timeline</a>
          <a href="/print-receipt.php?tn=<?php echo urlencode($createdTn) ?>" target="_blank" class="btn btn-primary btn-sm">🖨️ Print Waybill</a>
        </span>
      </div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-error">⚠ <?php echo htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="create-parcel.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf) ?>">
        <div class="form-card">
          <div class="form-grid">

            <div class="form-section-title">🚚 Fulfillment Carrier &amp; Live Mockup</div>

            <div class="form-group full">
              <label class="form-label">Select Delivery Company (creates carrier logo &amp; branded waybill mockup)</label>
              <div class="carrier-grid" id="carrierGrid">
                <?php foreach (allCarriers() as $cid => $c): ?>
                <label class="carrier-option">
                  <input type="radio" name="carrier" value="<?php echo htmlspecialchars($cid) ?>"
                         data-name="<?php echo htmlspecialchars($c['name']) ?>"
                         data-prefix="<?php echo htmlspecialchars($c['prefix']) ?>"
                         data-primary="<?php echo htmlspecialchars($c['primary']) ?>"
                         data-accent="<?php echo htmlspecialchars($c['accent']) ?>"
                         data-text="<?php echo htmlspecialchars($c['text']) ?>"
                         data-tagline="<?php echo htmlspecialchars($c['tagline']) ?>"
                         <?php echo $selectedCarrier === $cid ? 'checked' : '' ?>>
                  <div class="carrier-card">
                    <div><?php echo renderCarrierLogo($cid, 32) ?></div>
                    <div class="carrier-card-name"><?php echo htmlspecialchars($c['name']) ?></div>
                    <div class="carrier-card-tag"><?php echo $c['is_house'] ? 'In-House Fleet' : 'Prefix: ' . htmlspecialchars($c['prefix']) ?></div>
                  </div>
                </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-group full">
              <div class="mockup-preview" id="carrierMockupPreview">
                <?php $initC = getCarrier($selectedCarrier); ?>
                <div class="mockup-preview-hdr" id="mockupHdr" style="background:<?php echo htmlspecialchars($initC['primary']) ?>; color:<?php echo htmlspecialchars($initC['text']) ?>; border-bottom:3px solid <?php echo htmlspecialchars($initC['accent']) ?>;">
                  <div style="display:flex; align-items:center; gap:12px;">
                    <div id="mockupLogo"><?php echo renderCarrierLogo($initC['id'], 36) ?></div>
                    <div>
                      <div style="font-weight:800; font-size:.96rem;" id="mockupName"><?php echo htmlspecialchars($initC['name']) ?></div>
                      <div style="font-size:.74rem; opacity:.8;" id="mockupTagline"><?php echo htmlspecialchars($initC['tagline']) ?></div>
                    </div>
                  </div>
                  <div style="text-align:right;">
                    <div style="font-size:.66rem; text-transform:uppercase; letter-spacing:.08em; opacity:.75;">Waybill Preview</div>
                    <div style="font-family:var(--font-mono); font-weight:700; font-size:.95rem;" id="mockupTn"><?php echo htmlspecialchars($_POST['tracking_number'] ?? $newTN) ?></div>
                  </div>
                </div>
                <div class="mockup-preview-sub">
                  <span>Portal: <strong><?php echo htmlspecialchars($siteDomain) ?></strong></span>
                  <span>Tracking &amp; Printable Receipt will display this carrier's branding</span>
                </div>
              </div>
            </div>

            <div class="form-section-title" style="margin-top:8px;">🔑 Waybill / Tracking Identifier</div>

            <div class="form-group full">
              <label class="form-label">Tracking Number (Auto-generated per carrier — editable if needed)</label>
              <input type="text" name="tracking_number" id="trackingNumberInput" class="form-control" style="font-family:'Courier New',monospace; font-weight:700; letter-spacing:.06em;" value="<?php echo htmlspecialchars($_POST['tracking_number'] ?? $newTN) ?>" required>
            </div>

            <div class="form-section-title" style="margin-top:8px;">📤 Sender Information</div>

            <div class="form-group">
              <label class="form-label">Sender Name <span style="color:#EF4444;">*</span></label>
              <input type="text" name="sender_name" class="form-control" placeholder="Full name or company" value="<?php echo htmlspecialchars($_POST['sender_name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label">Sender Phone</label>
              <input type="tel" name="sender_phone" class="form-control" placeholder="+1 (555) 000-0000" value="<?php echo htmlspecialchars($_POST['sender_phone'] ?? '') ?>">
            </div>

            <div class="form-group">
              <label class="form-label">Sender Email</label>
              <input type="email" name="sender_email" class="form-control" placeholder="sender@example.com" value="<?php echo htmlspecialchars($_POST['sender_email'] ?? '') ?>">
            </div>

            <div class="form-group">
              <label class="form-label">Origin / Dispatch Hub</label>
              <input type="text" name="origin_location" class="form-control" placeholder="e.g. Dallas Commerce Hub, TX" value="<?php echo htmlspecialchars($_POST['origin_location'] ?? '') ?>">
            </div>

            <div class="form-group full">
              <label class="form-label">Sender Address <span style="color:#EF4444;">*</span></label>
              <textarea name="sender_address" class="form-control" rows="2" placeholder="Street, city, state/country, postal code" required><?php echo htmlspecialchars($_POST['sender_address'] ?? '') ?></textarea>
            </div>

            <div class="form-section-title" style="margin-top:8px;">📥 Recipient Information</div>

            <div class="form-group">
              <label class="form-label">Recipient Name <span style="color:#EF4444;">*</span></label>
              <input type="text" name="recipient_name" class="form-control" placeholder="Full name or company" value="<?php echo htmlspecialchars($_POST['recipient_name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label">Recipient Phone</label>
              <input type="tel" name="recipient_phone" class="form-control" placeholder="+1 (555) 000-0000" value="<?php echo htmlspecialchars($_POST['recipient_phone'] ?? '') ?>">
            </div>

            <div class="form-group full">
              <label class="form-label">Recipient Email</label>
              <input type="email" name="recipient_email" class="form-control" placeholder="recipient@example.com" value="<?php echo htmlspecialchars($_POST['recipient_email'] ?? '') ?>">
            </div>

            <div class="form-group full">
              <label class="form-label">Recipient Address <span style="color:#EF4444;">*</span></label>
              <textarea name="recipient_address" class="form-control" rows="2" placeholder="Full delivery address including city, state, country" required><?php echo htmlspecialchars($_POST['recipient_address'] ?? '') ?></textarea>
            </div>

            <div class="form-section-title" style="margin-top:8px;">📦 Cargo &amp; Service Details</div>

            <div class="form-group">
              <label class="form-label">Service Tier</label>
              <select name="service_type" class="form-control">
                <?php foreach (allServices() as $key => $lbl): ?>
                <option value="<?php echo $key ?>" <?php echo ($_POST['service_type'] ?? 'express') === $key ? 'selected' : '' ?>><?php echo htmlspecialchars($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Weight (kg)</label>
              <input type="number" name="weight" class="form-control" placeholder="e.g. 2.5" step="0.01" min="0" value="<?php echo htmlspecialchars($_POST['weight'] ?? '') ?>">
            </div>

            <div class="form-group">
              <label class="form-label">Pieces / Cartons</label>
              <input type="number" name="pieces" class="form-control" min="1" value="<?php echo htmlspecialchars($_POST['pieces'] ?? '1') ?>">
            </div>

            <div class="form-group">
              <label class="form-label">Declared Shipping Fee</label>
              <input type="text" name="shipping_cost" class="form-control" placeholder="e.g. $85.00" value="<?php echo htmlspecialchars($_POST['shipping_cost'] ?? '') ?>">
            </div>

            <div class="form-group full">
              <label class="form-label">Contents / Manifest Description</label>
              <textarea name="description" class="form-control" rows="2" placeholder="Brief description of package contents"><?php echo htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="form-section-title" style="margin-top:8px;">🚦 Initial Status &amp; Schedule</div>

            <div class="form-group">
              <label class="form-label">Initial Status</label>
              <select name="status" class="form-control">
                <option value="pending"    <?php echo ($_POST['status'] ?? 'pending') === 'pending'    ? 'selected' : '' ?>>Pending</option>
                <option value="picked_up"  <?php echo ($_POST['status'] ?? '') === 'picked_up'  ? 'selected' : '' ?>>Picked Up</option>
                <option value="in_transit" <?php echo ($_POST['status'] ?? '') === 'in_transit' ? 'selected' : '' ?>>In Transit</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Estimated Delivery Date</label>
              <input type="date" name="estimated_delivery" class="form-control" value="<?php echo htmlspecialchars($_POST['estimated_delivery'] ?? date('Y-m-d', strtotime('+3 days'))) ?>">
            </div>

          </div>

          <div style="margin-top:28px; display:flex; gap:12px; align-items:center;">
            <button type="submit" class="btn btn-primary">📦 Create Shipment &amp; Issue Waybill</button>
            <a href="parcels.php" class="btn btn-secondary">Cancel</a>
          </div>
        </div>
      </form>

    </div>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
<script>
(function() {
  var tnInput = document.getElementById('trackingNumberInput');
  var mockupHdr = document.getElementById('mockupHdr');
  var mockupLogo = document.getElementById('mockupLogo');
  var mockupName = document.getElementById('mockupName');
  var mockupTagline = document.getElementById('mockupTagline');
  var mockupTn = document.getElementById('mockupTn');
  var userEditedTn = false;
  var baseSuffix = (tnInput.value.match(/(\d{9,})$/) || [null, '<?php echo date('Y') . str_pad((string)random_int(100, 99999), 5, '0', STR_PAD_LEFT) ?>'])[1];

  tnInput.addEventListener('input', function() {
    userEditedTn = true;
    mockupTn.textContent = tnInput.value.trim() || '—';
  });

  document.querySelectorAll('#carrierGrid input[type="radio"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
      var card = radio.nextElementSibling;
      var svg = card.querySelector('svg');
      if (svg && mockupLogo) {
        mockupLogo.innerHTML = svg.outerHTML;
      }
      mockupHdr.style.background = radio.dataset.primary;
      mockupHdr.style.color = radio.dataset.text;
      mockupHdr.style.borderBottom = '3px solid ' + radio.dataset.accent;
      mockupName.textContent = radio.dataset.name;
      mockupTagline.textContent = radio.dataset.tagline;

      if (!userEditedTn) {
        tnInput.value = radio.dataset.prefix + baseSuffix;
      }
      mockupTn.textContent = tnInput.value;
    });
  });
})();
</script>
</body>
</html>
