<?php
require_once __DIR__ . '/includes/config.php';

$siteName      = siteSetting('site_name', SITE_NAME);
$siteDomain    = siteSetting('site_domain', SITE_DOMAIN);
$siteTagline   = siteSetting('site_tagline', SITE_TAGLINE);
$supportEmail  = siteSetting('support_email', 'support@' . $siteDomain);
$supportPhone  = siteSetting('support_phone', '+1 (800) 555-0194');
$officeAddress = siteSetting('office_address', '420 Commerce Plaza, Dallas, TX 75201');
$officeHours   = siteSetting('office_hours', 'Mon–Sat: 7:00 AM – 9:00 PM');

$trackingResult = null;
$trackingEvents = [];
$trackingError  = '';
$searchedNumber = '';

$rawTn = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tracking_number'])) {
    $rawTn = $_POST['tracking_number'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['tn'])) {
    $rawTn = $_GET['tn'];
}

if ($rawTn !== null) {
    $tn = strtoupper(trim((string)$rawTn));
    $searchedNumber = $tn;
    if ($tn === '') {
        $trackingError = 'Please enter a valid waybill or tracking number.';
    } else {
        $stmt = db()->prepare("SELECT * FROM parcels WHERE tracking_number = ? LIMIT 1");
        $stmt->bind_param('s', $tn);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $trackingResult = $res->fetch_assoc();
            $pid = (int)$trackingResult['id'];
            $evStmt = db()->prepare("SELECT * FROM tracking_events WHERE parcel_id = ? ORDER BY event_time ASC, id ASC");
            $evStmt->bind_param('i', $pid);
            $evStmt->execute();
            $evRes = $evStmt->get_result();
            while ($ev = $evRes->fetch_assoc()) {
                $trackingEvents[] = $ev;
            }
            $evStmt->close();
        } else {
            $trackingError = 'No shipment record found for <strong>' . htmlspecialchars($tn) . '</strong>. Please verify your waybill number or contact dispatch.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($siteName) ?> — <?php echo htmlspecialchars($siteTagline) ?></title>
<meta name="description" content="<?php echo htmlspecialchars($siteName) ?> (<?php echo htmlspecialchars($siteDomain) ?>) — Global express courier, priority air cargo, heavy freight, and real-time shipment tracking.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/visual.css">
</head>
<body>

<!-- ░░ HEADER ░░ -->
<header class="site-header" id="site-header">
  <div class="container header-inner">
    <a href="/" class="logo">
      <div class="logo-mark"><?php echo renderBrandSvg(36) ?></div>
      <div class="logo-words">
        <span class="logo-main"><?php echo htmlspecialchars($siteName) ?></span>
        <span class="logo-domain"><?php echo htmlspecialchars($siteDomain) ?></span>
      </div>
    </a>
    <nav class="header-nav">
      <a href="#tracker">Track</a>
      <a href="#services">Services</a>
      <a href="#how-it-works">How It Works</a>
      <a href="#why-us">Network</a>
      <a href="#contact" class="nav-cta">Request Dispatch</a>
    </nav>
    <button class="hamburger" id="hamburger" aria-label="Toggle navigation">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>

<!-- ░░ HERO SLIDER ░░ -->
<section class="hero" id="tracker">
  <div class="hero-slider" id="heroSlider" aria-hidden="true">
    <div class="hero-slide active" style="background-image:url('assets/images/hero-freight.jpg');" data-eyebrow="Air &amp; Ground Express · 11 Global Carriers"></div>
    <div class="hero-slide" style="background-image:url('assets/images/harbor-freight.jpg');" data-eyebrow="Ocean &amp; Port Freight · Global Maritime Corridors"></div>
    <div class="hero-slide" style="background-image:url('assets/images/courier-delivery.jpg'); background-position:center 22%;" data-eyebrow="Last-Mile Delivery · Verified Doorstep Handover"></div>
  </div>
  <div class="hero-overlay"></div>
  <div class="hero-grid-pattern"></div>

  <div class="container hero-content">
    <div class="hero-text">
      <div class="hero-eyebrow">
        <span class="eyebrow-pulse"></span>
        <span id="heroSlideEyebrow">Air &amp; Ground Express · 11 Global Carriers</span>
      </div>
      <h1 class="hero-headline">
        Precision Global Logistics.<br>
        <span class="headline-gold">Real-Time Visibility.</span>
      </h1>
      <p class="hero-sub">
        <?php echo htmlspecialchars($siteName) ?> moves commercial freight, priority air express, and high-value parcels across international trade corridors with verified checkpoint telemetry at every mile.
      </p>
      <div class="hero-trust-row">
        <div class="trust-badge">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
          100% Insured Cargo
        </div>
        <div class="trust-badge">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
          Customs Cleared
        </div>
        <div class="trust-badge">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          On-Time SLA
        </div>
      </div>

      <!-- Hero Slider Controls -->
      <div class="hero-slider-controls" aria-label="Hero slide controls">
        <button type="button" class="hero-slide-btn" id="heroPrev" aria-label="Previous slide">‹</button>
        <div class="hero-slide-dots" id="heroSlideDots">
          <button type="button" class="hero-dot active" data-slide="0" aria-label="Slide 1"></button>
          <button type="button" class="hero-dot" data-slide="1" aria-label="Slide 2"></button>
          <button type="button" class="hero-dot" data-slide="2" aria-label="Slide 3"></button>
        </div>
        <button type="button" class="hero-slide-btn" id="heroNext" aria-label="Next slide">›</button>
      </div>
    </div>

    <!-- Clean Tracker Card (No Examples) -->
    <div class="hero-tracker-card">
      <div class="tracker-card-header">
        <div class="tracker-card-label">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#F59E0B" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          Track Shipment
        </div>
        <span class="tracker-status-chip">
          <span class="live-dot"></span>
          System Online
        </span>
      </div>

      <form method="GET" action="index.php" class="tracker-form" id="trackerForm">
        <div class="tracker-input-wrap">
          <svg class="tracker-input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h6M7 16h4"/></svg>
          <input
            type="text"
            name="tn"
            id="trackingInput"
            class="tracker-input"
            placeholder="Enter waybill or tracking number"
            value="<?php echo htmlspecialchars($searchedNumber) ?>"
            autocomplete="off"
            required
          >
        </div>
        <button type="submit" class="tracker-btn-full">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          Track Shipment
        </button>
      </form>

      <div class="tracker-caption">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <span>Enter your Swift-Way, DHL, FedEx, UPS, or partner carrier waybill ID to inspect live transit checkpoints and download your branded receipt.</span>
      </div>

      <div class="tracker-demo-chips">
        <span class="demo-chip-lbl">Live Mockups:</span>
        <a href="?tn=SWL202600001#tracking-result" class="demo-chip">SWL202600001 · Swift-Way</a>
        <a href="?tn=DHL202600002#tracking-result" class="demo-chip">DHL202600002 · DHL</a>
        <a href="?tn=FDX202600003#tracking-result" class="demo-chip">FDX202600003 · FedEx</a>
      </div>
    </div>
  </div>
</section>

<!-- ░░ GLOBAL CARRIER NETWORK STRIP ░░ -->
<section class="carrier-strip-section" aria-label="Supported Delivery Carriers">
  <div class="container">
    <div class="carrier-strip-head">
      <span class="carrier-strip-kicker">MULTI-CARRIER DISPATCH NETWORK</span>
      <span class="carrier-strip-sub">Unified live tracking &amp; electronic waybills across 11 global &amp; regional carriers</span>
    </div>
    <div class="carrier-strip-grid">
      <?php foreach (allCarriers() as $cid => $cMeta): ?>
      <div class="carrier-strip-item" title="<?php echo htmlspecialchars($cMeta['name'] . ' — ' . $cMeta['tagline']) ?>">
        <?php echo renderCarrierLogo($cid, 30) ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ░░ TRACKING RESULT ░░ -->
<?php if ($trackingError): ?>
<section class="section-result" id="tracking-result">
  <div class="container">
    <div class="result-error">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <div><?php echo $trackingError ?></div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($trackingResult):
  $status      = $trackingResult['status'];
  $color       = statusColor($status);
  $label       = statusLabel($status);
  $progress    = statusProgress($status);
  $live        = isLiveStatus($status);
  $carrier     = getCarrier($trackingResult['carrier'] ?? 'swiftway');
  $latestEvent = !empty($trackingEvents) ? $trackingEvents[count($trackingEvents) - 1] : null;
  $currentLoc  = trim((string)($trackingResult['current_location'] ?? ''));
  if ($currentLoc === '' && $latestEvent && !empty($latestEvent['location'])) {
      $currentLoc = $latestEvent['location'];
  }
  $lastUpdated = $latestEvent ? $latestEvent['event_time'] : $trackingResult['updated_at'];
?>
<section class="section-result" id="tracking-result">
  <div class="container">
    <div class="result-card" style="border-top: 4px solid <?php echo htmlspecialchars($carrier['accent']) ?>;">

      <!-- Carrier Branded Banner -->
      <div class="carrier-banner" style="background:<?php echo htmlspecialchars($carrier['primary']) ?>; color:<?php echo htmlspecialchars($carrier['text']) ?>; border-bottom: 2px solid <?php echo htmlspecialchars($carrier['accent']) ?>;">
        <div class="carrier-banner-left">
          <div class="carrier-banner-logo"><?php echo renderCarrierLogo($carrier['id'], 42) ?></div>
          <div>
            <div class="carrier-banner-name"><?php echo htmlspecialchars($carrier['name']) ?></div>
            <div class="carrier-banner-net"><?php echo htmlspecialchars($carrier['network']) ?></div>
          </div>
        </div>
        <div class="carrier-banner-right">
          <span class="carrier-portal-chip" style="border-color:<?php echo htmlspecialchars($carrier['accent']) ?>55;">
            <?php echo $carrier['is_house'] ? 'Direct In-House Fleet' : 'Dispatched via ' . htmlspecialchars($siteName) ?>
          </span>
        </div>
      </div>

      <!-- Telemetry Header -->
      <div class="result-strip" style="background:linear-gradient(120deg, #070B14 0%, #111B2E 65%, <?php echo $color ?>55 100%); border-bottom:3px solid <?php echo $color ?>;">
        <div class="result-strip-inner">
          <div>
            <div class="result-tn-row">
              <span class="result-tn">Waybill</span>
              <span class="result-tn-code tn-mono" title="Click to copy"><?php echo htmlspecialchars($trackingResult['tracking_number']) ?></span>
              <?php if ($live): ?>
              <span class="live-pill"><span class="live-dot"></span> LIVE TELEMETRY</span>
              <?php endif; ?>
            </div>
            <div class="result-status-label"><?php echo htmlspecialchars($label) ?></div>
          </div>
          <div class="result-strip-right">
            <div class="result-service-badge"><?php echo htmlspecialchars(ucfirst($trackingResult['service_type'])) ?> Service</div>
            <div class="result-updated">Last scan: <?php echo date('M j, Y · g:i A', strtotime($lastUpdated)) ?></div>
          </div>
        </div>
      </div>

      <!-- Progress Bar -->
      <div class="progress-wrap">
        <div class="progress-bar" style="width:<?php echo $progress ?>%; background:<?php echo $color ?>;"></div>
      </div>

      <!-- Visual Route Corridor -->
      <div class="route-corridor">
        <div class="route-node">
          <div class="route-node-tag">ORIGIN</div>
          <div class="route-node-title"><?php echo htmlspecialchars($trackingResult['sender_name']) ?></div>
          <div class="route-node-sub"><?php echo htmlspecialchars($trackingResult['sender_address']) ?></div>
        </div>

        <div class="route-track">
          <div class="route-track-line">
            <div class="route-track-fill" style="width:<?php echo $progress ?>%; background:<?php echo htmlspecialchars($carrier['accent']) ?>;"></div>
          </div>
          <div class="route-checkpoint-pill" style="border-color:<?php echo $color ?>44; color:<?php echo $color ?>;">
            <span class="live-dot" style="background:<?php echo $color ?>;"></span>
            <span><?php echo htmlspecialchars($currentLoc !== '' ? $currentLoc : $label) ?></span>
          </div>
        </div>

        <div class="route-node route-node-end">
          <div class="route-node-tag">DESTINATION</div>
          <div class="route-node-title"><?php echo htmlspecialchars($trackingResult['recipient_name']) ?></div>
          <div class="route-node-sub"><?php echo htmlspecialchars($trackingResult['recipient_address']) ?></div>
        </div>
      </div>

      <!-- Milestone Stepper -->
      <?php
        $milestones      = ['pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered'];
        $milestoneLabels = ['Label Created', 'Picked Up', 'In Transit', 'Out for Delivery', 'Delivered'];
        $reached         = array_search($status, $milestones, true);
        if ($status === 'failed' || $status === 'returned') $reached = 3;
      ?>
      <div class="milestones">
        <?php foreach ($milestones as $i => $ms):
          $isDone    = ($reached !== false && $i <= $reached);
          $isCurrent = ($reached !== false && $i === $reached);
        ?>
        <div class="milestone <?php echo $isDone ? 'done' : '' ?> <?php echo $isCurrent ? 'current' : '' ?>" style="<?php echo $isDone ? '--mc:' . $color . ';' : '' ?>">
          <div class="milestone-dot">
            <?php if ($isDone && !$isCurrent): ?>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
            <?php else: ?>
              <?php echo $i + 1 ?>
            <?php endif; ?>
          </div>
          <div class="milestone-lbl"><?php echo $milestoneLabels[$i] ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Live Interactive Route Map -->
      <div class="route-map-panel">
        <div class="route-map-bar">
          <div class="route-map-legend">
            <span><i style="background:#10B981;"></i> Origin</span>
            <span><i style="background:<?php echo $color ?>;"></i> Live Checkpoint</span>
            <span><i style="background:#0F172A;"></i> Destination</span>
          </div>
          <div class="route-map-actions">
            <button type="button" class="map-ctrl-btn" id="mapThemeToggle">🌙 Dark Map</button>
            <button type="button" class="map-ctrl-btn" id="mapRecenterBtn">⌖ Recenter Route</button>
          </div>
        </div>
        <div
          id="shipmentRouteMap"
          class="shipment-route-map"
          data-origin="<?php echo htmlspecialchars($trackingResult['sender_address']) ?>"
          data-current="<?php echo htmlspecialchars($currentLoc) ?>"
          data-dest="<?php echo htmlspecialchars($trackingResult['recipient_address']) ?>"
          data-accent="<?php echo htmlspecialchars($carrier['accent']) ?>"
          data-status-color="<?php echo htmlspecialchars($color) ?>"
          data-status-label="<?php echo htmlspecialchars($label) ?>"
          data-carrier="<?php echo htmlspecialchars($carrier['name']) ?>"
          data-tn="<?php echo htmlspecialchars($trackingResult['tracking_number']) ?>"
        ></div>
      </div>

      <!-- Modern 2-Column Tracking Body -->
      <div class="tracking-split">
        <!-- Left: Scan History Timeline -->
        <div class="tracking-split-main">
          <div class="timeline-header-row">
            <h3 class="timeline-title">Verified Scan History</h3>
            <span class="timeline-count"><?php echo count($trackingEvents) ?> checkpoint<?php echo count($trackingEvents) !== 1 ? 's' : '' ?></span>
          </div>
          <?php if (!empty($trackingEvents)): ?>
          <div class="timeline">
            <?php foreach (array_reverse($trackingEvents) as $i => $ev): ?>
            <div class="tl-item <?php echo $i === 0 ? 'tl-latest' : '' ?>">
              <div class="tl-dot" style="<?php echo $i === 0 ? 'background:' . $color . '; box-shadow:0 0 0 4px ' . $color . '2e;' : '' ?>"></div>
              <div class="tl-body">
                <div class="tl-top">
                  <div class="tl-status"><?php echo htmlspecialchars($ev['status']) ?></div>
                  <div class="tl-time"><?php echo date('M j, Y · g:i A', strtotime($ev['event_time'])) ?></div>
                </div>
                <?php if (!empty($ev['location'])): ?>
                <div class="tl-location"><?php echo htmlspecialchars($ev['location']) ?></div>
                <?php endif; ?>
                <?php if (!empty($ev['description'])): ?>
                <div class="tl-desc"><?php echo htmlspecialchars($ev['description']) ?></div>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <p style="color:var(--muted); font-size:.9rem;">Awaiting initial facility scan.</p>
          <?php endif; ?>
        </div>

        <!-- Right: Consignment Dossier -->
        <aside class="tracking-split-side">
          <div class="dossier-card">
            <div class="dossier-title">Shipment Dossier</div>
            <div class="dossier-row">
              <span>Carrier</span>
              <strong><?php echo htmlspecialchars($carrier['name']) ?></strong>
            </div>
            <div class="dossier-row">
              <span>Service Tier</span>
              <strong style="text-transform:capitalize;"><?php echo htmlspecialchars($trackingResult['service_type']) ?></strong>
            </div>
            <div class="dossier-row">
              <span>Est. Delivery</span>
              <strong><?php echo $trackingResult['estimated_delivery'] ? date('D, M j, Y', strtotime($trackingResult['estimated_delivery'])) : 'Pending Schedule' ?></strong>
            </div>
            <div class="dossier-row">
              <span>Weight &amp; Pieces</span>
              <strong><?php echo $trackingResult['weight'] ? htmlspecialchars($trackingResult['weight']) . ' kg' : 'Standard' ?> · <?php echo (int)($trackingResult['pieces'] ?? 1) ?> pc<?php echo (int)($trackingResult['pieces'] ?? 1) !== 1 ? 's' : '' ?></strong>
            </div>
            <?php if (!empty($trackingResult['shipping_cost'])): ?>
            <div class="dossier-row">
              <span>Declared Fee</span>
              <strong><?php echo htmlspecialchars($trackingResult['shipping_cost']) ?></strong>
            </div>
            <?php endif; ?>
            <?php if (!empty($trackingResult['description'])): ?>
            <div class="dossier-desc">
              <div class="dossier-desc-lbl">Manifest Description</div>
              <div><?php echo htmlspecialchars($trackingResult['description']) ?></div>
            </div>
            <?php endif; ?>
          </div>
        </aside>
      </div>

      <!-- Actions -->
      <div class="result-actions">
        <a href="print-receipt.php?tn=<?php echo urlencode($trackingResult['tracking_number']) ?>" target="_blank" class="btn-action-primary">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          Print / Download Waybill
        </a>
        <button type="button" onclick="copyTrackLink('<?php echo htmlspecialchars($trackingResult['tracking_number'], ENT_QUOTES) ?>')" class="btn-action-outline">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
          Copy Shareable Link
        </button>
        <a href="/" class="btn-action-ghost">Track Another</a>
      </div>

    </div>
  </div>
</section>
<?php endif; ?>

<!-- ░░ METRICS BAND ░░ -->
<section class="metrics-band">
  <div class="container">
    <div class="metrics-grid">
      <div class="metric-card">
        <div class="metric-num"><span data-target="99">99</span>.4<span>%</span></div>
        <div class="metric-lbl">On-Time Delivery SLA</div>
      </div>
      <div class="metric-card">
        <div class="metric-num"><span data-target="140">140</span><span>+</span></div>
        <div class="metric-lbl">Global Transit Hubs</div>
      </div>
      <div class="metric-card">
        <div class="metric-num">24<span>/7</span></div>
        <div class="metric-lbl">Live Telemetry Portal</div>
      </div>
      <div class="metric-card">
        <div class="metric-num"><span data-target="85000">85K</span><span>+</span></div>
        <div class="metric-lbl">Consignments Delivered</div>
      </div>
    </div>
  </div>
</section>

<!-- ░░ BENTO SERVICES ░░ -->
<section class="section-pad" id="services">
  <div class="container">
    <div class="section-header-center">
      <div class="section-eyebrow">Logistics Capabilities</div>
      <h2 class="section-heading">Built for Speed, Scale &amp; Certainty</h2>
      <p class="section-subheading">Flexible multi-modal shipping engineered for time-critical documents, commercial supply chains, and international freight.</p>
    </div>

    <div class="bento-services">
      <div class="svc-card svc-card-featured">
        <div class="svc-img-wrap">
          <div class="svc-img" style="background-image:url('assets/images/hero-freight.jpg');"></div>
        </div>
        <div class="svc-body">
          <span class="svc-pill">Most Popular</span>
          <h3>Express Air &amp; Priority Ground</h3>
          <p>Direct airport-to-door and intercity express corridors with priority line-haul capacity, real-time barcode scan telemetry, and signature-verified handoff.</p>
          <div class="svc-meta">
            <span>1–2 Business Days</span>
            <span>Global Air Corridors</span>
            <span>Full Insurance</span>
          </div>
        </div>
      </div>

      <div class="svc-card">
        <div class="svc-img-wrap">
          <div class="svc-img" style="background-image:url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?w=600&q=80&fit=crop');"></div>
        </div>
        <div class="svc-body">
          <span class="svc-pill">Urgent</span>
          <h3>Overnight Priority</h3>
          <p>Late-evening collection with guaranteed next-morning doorstep arrival for critical legal, medical, and commercial consignments.</p>
          <div class="svc-meta"><span>Next-Morning SLA</span></div>
        </div>
      </div>

      <div class="svc-card">
        <div class="svc-img-wrap">
          <div class="svc-img" style="background-image:url('https://images.unsplash.com/photo-1553413077-190dd305871c?w=600&q=80&fit=crop');"></div>
        </div>
        <div class="svc-body">
          <span class="svc-pill">Fulfillment</span>
          <h3>Smart Warehousing</h3>
          <p>Climate-controlled storage, automated inventory staging, and same-day dispatch across our regional distribution centers.</p>
          <div class="svc-meta"><span>24/7 Monitored Hubs</span></div>
        </div>
      </div>

      <div class="svc-card">
        <div class="svc-img-wrap">
          <div class="svc-img" style="background-image:url('assets/images/harbor-freight.jpg');"></div>
        </div>
        <div class="svc-body">
          <span class="svc-pill">Heavy Cargo</span>
          <h3>Freight &amp; Bulk Forwarding</h3>
          <p>Palletized commercial cargo, LTL/FTL trucking, and customs-brokered international freight with chain-of-custody documentation.</p>
          <div class="svc-meta"><span>Any Weight Class</span></div>
        </div>
      </div>

      <div class="svc-card">
        <div class="svc-img-wrap">
          <div class="svc-img" style="background-image:url('assets/images/courier-delivery.jpg');"></div>
        </div>
        <div class="svc-body">
          <span class="svc-pill">Everyday</span>
          <h3>Standard Door-to-Door</h3>
          <p>Reliable 2–5 day scheduled delivery offering transparent pricing, electronic waybills, and live checkpoint tracking.</p>
          <div class="svc-meta"><span>2–5 Business Days</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ░░ HOW IT WORKS ░░ -->
<section class="section-pad section-alt" id="how-it-works">
  <div class="container">
    <div class="section-header-center">
      <div class="section-eyebrow">Streamlined Process</div>
      <h2 class="section-heading">From Pickup to Proof of Delivery</h2>
      <p class="section-subheading">Every shipment follows a verified three-stage operational workflow designed for zero blind spots.</p>
    </div>
    <div class="steps-grid">
      <div class="step-card">
        <div class="step-num">01</div>
        <h3>Manifest &amp; Collection</h3>
        <p>Schedule dispatch with our team. Your consignment is issued an official electronic waybill and scanned immediately upon courier pickup.</p>
      </div>
      <div class="step-card">
        <div class="step-num">02</div>
        <h3>Priority Transit &amp; Customs</h3>
        <p>Cargo moves through our secured air and ground sorting hubs with automated customs clearance and real-time checkpoint updates.</p>
      </div>
      <div class="step-card">
        <div class="step-num">03</div>
        <h3>Verified Final Delivery</h3>
        <p>Local couriers complete doorstep delivery with recipient verification, instant status confirmation, and downloadable waybill receipts.</p>
      </div>
    </div>
  </div>
</section>

<!-- ░░ GLOBAL DISPATCH HUB MAP ░░ -->
<section class="section-network-map" id="network-map">
  <div class="container">
    <div class="network-map-head">
      <div>
        <div class="section-eyebrow" style="color:var(--accent-hover);">Live Infrastructure</div>
        <h2 class="section-heading" style="color:#fff; margin-bottom:6px;">Global Transit Hub &amp; Corridor Map</h2>
        <p style="color:rgba(255,255,255,.65); max-width:620px; font-size:.94rem;">Interactive view of our primary air cargo gateways, regional sorting hubs, and multi-carrier dispatch corridors across 4 continents.</p>
      </div>
      <div class="network-map-badge">
        <span class="live-dot"></span>
        11 Active SuperHubs · Real-Time Telemetry
      </div>
    </div>
    <div class="network-map-frame">
      <div id="globalNetworkMap" class="global-network-map"></div>
    </div>
  </div>
</section>

<!-- ░░ WHY SWIFT-WAY ░░ -->
<section class="section-whyus" id="why-us">
  <div class="container whyus-grid">
    <div class="whyus-visual">
      <div class="whyus-visual-img" style="background-image:url('assets/images/harbor-freight.jpg');"></div>
      <div class="whyus-visual-overlay"></div>
      <div class="whyus-floating-stat">
        <div>
          <div style="font-size:.72rem; text-transform:uppercase; letter-spacing:.08em; color:rgba(255,255,255,.55); font-weight:700;">Global Operations</div>
          <div style="font-family:var(--font-display); font-size:1.25rem; font-weight:800; color:#fff; margin-top:2px;">12+ Years of Logistics Excellence</div>
        </div>
        <div style="background:rgba(16,185,129,.18); color:#6EE7B7; border:1px solid rgba(16,185,129,.35); padding:6px 12px; border-radius:999px; font-size:.74rem; font-weight:700; white-space:nowrap;">ISO Compliant</div>
      </div>
    </div>

    <div>
      <div class="section-eyebrow" style="color:var(--accent-hover);">Global Network</div>
      <h2 class="section-heading" style="color:#fff;">Engineered for Mission-Critical Freight</h2>
      <p style="color:rgba(255,255,255,.64); line-height:1.75;">
        Whether you are shipping a single high-priority parcel or coordinating multi-pallet supply chains, <?php echo htmlspecialchars($siteName) ?> combines modern tracking infrastructure with hands-on dispatch accountability.
      </p>

      <div class="whyus-features">
        <div class="why-card">
          <div class="why-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          </div>
          <strong>End-to-End Protection</strong>
          <p>Comprehensive cargo coverage and tamper-evident handling from origin hub to final sign-off.</p>
        </div>

        <div class="why-card">
          <div class="why-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
          </div>
          <strong>Live Scan Telemetry</strong>
          <p>Real-time facility updates and shareable tracking links accessible from any device, 24/7.</p>
        </div>

        <div class="why-card">
          <div class="why-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <strong>Customs Brokerage</strong>
          <p>Proactive clearance documentation to keep cross-border air and ocean freight moving smoothly.</p>
        </div>

        <div class="why-card">
          <div class="why-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </div>
          <strong>Dedicated Dispatch Desk</strong>
          <p>Direct access to experienced coordinators for routing changes, urgent pickups, and quotes.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ░░ CONTACT CTA BANNER ░░ -->
<section class="contact-section" id="contact">
  <div class="container">
    <div class="contact-banner">
      <div>
        <div class="section-eyebrow" style="color:var(--accent-hover); margin-bottom:8px;">24/7 Dispatch Desk</div>
        <h2 class="section-heading" style="color:#fff; margin-bottom:8px;">Ready to Move Your Next Shipment?</h2>
        <p style="color:rgba(255,255,255,.68); max-width:520px;">Connect directly with our operations team to schedule a pickup, arrange customs clearance, or request a commercial freight quote.</p>
      </div>
      <div class="contact-actions">
        <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $supportPhone)) ?>" class="btn-contact">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13.6a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.62 3h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 10.6a16 16 0 0 0 6 6l.96-.96a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
          Call Dispatch
        </a>
        <a href="mailto:<?php echo htmlspecialchars($supportEmail) ?>" class="btn-contact btn-contact-outline">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          Email Support
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ░░ FOOTER ░░ -->
<footer class="site-footer-full">
  <div class="container footer-full-inner">
    <div class="footer-col">
      <a href="/" class="logo" style="margin-bottom:8px;">
        <div class="logo-mark"><?php echo renderBrandSvg(36) ?></div>
        <div class="logo-words">
          <span class="logo-main"><?php echo htmlspecialchars($siteName) ?></span>
          <span class="logo-domain"><?php echo htmlspecialchars($siteDomain) ?></span>
        </div>
      </a>
      <p style="font-size:.86rem; line-height:1.7; max-width:290px;">
        <?php echo htmlspecialchars($siteTagline) ?>. Global express courier, air cargo, and freight forwarding with 24/7 live checkpoint visibility.
      </p>
    </div>

    <div class="footer-col">
      <div class="footer-col-title">Services</div>
      <a href="#services">Express Air &amp; Ground</a>
      <a href="#services">Overnight Priority</a>
      <a href="#services">Smart Warehousing</a>
      <a href="#services">Freight &amp; Bulk Cargo</a>
      <a href="#services">Standard Door-to-Door</a>
    </div>

    <div class="footer-col">
      <div class="footer-col-title">Platform</div>
      <a href="#tracker">Track Shipment</a>
      <a href="#how-it-works">How It Works</a>
      <a href="#why-us">Global Network</a>
      <a href="#contact">Contact Dispatch</a>
    </div>

    <div class="footer-col">
      <div class="footer-col-title">Operations Desk</div>
      <div class="footer-contact-list">
        <div class="footer-contact-item">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
          <span><?php echo htmlspecialchars($supportPhone) ?></span>
        </div>
        <div class="footer-contact-item">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          <span><?php echo htmlspecialchars($supportEmail) ?></span>
        </div>
        <div class="footer-contact-item">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <span><?php echo htmlspecialchars($officeAddress) ?></span>
        </div>
        <div class="footer-contact-item">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span><?php echo htmlspecialchars($officeHours) ?></span>
        </div>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
      <span>© <?php echo date('Y') ?> <?php echo htmlspecialchars($siteName) ?>. All rights reserved.</span>
      <span><?php echo htmlspecialchars($siteDomain) ?></span>
    </div>
  </div>
</footer>

<div id="toast"></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="assets/js/main.js"></script>
<script src="assets/js/maps.js"></script>
<script>
function copyTrackLink(tn) {
  const url = window.location.origin + '/?tn=' + encodeURIComponent(tn);
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(url).then(() => {
      showToast('Shareable tracking link copied to clipboard.');
    });
  } else {
    prompt('Copy tracking link:', url);
  }
}

<?php if ($trackingResult || $trackingError): ?>
window.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('tracking-result');
  if (el) {
    setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
  }
});
<?php endif; ?>

function animateCounters() {
  document.querySelectorAll('[data-target]').forEach(el => {
    const target = +el.dataset.target;
    const duration = 1400;
    const step = target / (duration / 16);
    let current = 0;
    const timer = setInterval(() => {
      current = Math.min(current + step, target);
      el.textContent = target >= 1000
        ? (current >= 1000 ? Math.floor(current / 1000) + 'K' : Math.floor(current))
        : Math.floor(current);
      if (current >= target) clearInterval(timer);
    }, 16);
  });
}
const metricsBand = document.querySelector('.metrics-band');
if (metricsBand && 'IntersectionObserver' in window) {
  const obs = new IntersectionObserver(entries => {
    if (entries[0].isIntersecting) { animateCounters(); obs.disconnect(); }
  }, { threshold: 0.35 });
  obs.observe(metricsBand);
}
</script>
</body>
</html>
