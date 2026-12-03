<?php
require_once __DIR__ . '/includes/config.php';

$siteName     = siteSetting('site_name', SITE_NAME);
$siteDomain   = siteSetting('site_domain', SITE_DOMAIN);
$supportEmail = siteSetting('support_email', 'support@' . $siteDomain);
$supportPhone = siteSetting('support_phone', '+1 (800) 555-0194');

$tn = strtoupper(trim((string)($_GET['tn'] ?? '')));
if ($tn === '') { header('Location: /'); exit; }

$stmt = db()->prepare("SELECT * FROM parcels WHERE tracking_number = ? LIMIT 1");
$stmt->bind_param('s', $tn);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) { header('Location: /'); exit; }
$p = $res->fetch_assoc();
$stmt->close();

$pid = (int)$p['id'];
$evStmt = db()->prepare("SELECT * FROM tracking_events WHERE parcel_id = ? ORDER BY event_time ASC, id ASC");
$evStmt->bind_param('i', $pid);
$evStmt->execute();
$evRes = $evStmt->get_result();
$events = [];
while ($ev = $evRes->fetch_assoc()) $events[] = $ev;
$evStmt->close();

$status  = $p['status'];
$color   = statusColor($status);
$label   = statusLabel($status);
$carrier = getCarrier($p['carrier'] ?? 'swiftway');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($carrier['short']) ?> Electronic Waybill — <?php echo htmlspecialchars($tn) ?> | <?php echo htmlspecialchars($siteName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Inter', sans-serif; background: #F1F5F9; color: #0F172A; padding: 32px 16px; -webkit-font-smoothing: antialiased; }
  .receipt { background: #fff; max-width: 780px; margin: 0 auto; border-radius: 18px; overflow: hidden; box-shadow: 0 18px 50px rgba(7,11,20,.12); border: 1px solid #E2E8F0; }
  .receipt-header { background: <?php echo htmlspecialchars($carrier['primary']) ?>; color: <?php echo htmlspecialchars($carrier['text']) ?>; border-bottom: 4px solid <?php echo htmlspecialchars($carrier['accent']) ?>; padding: 28px 34px; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap; }
  .brand-wrap { display: flex; align-items: center; gap: 14px; }
  .receipt-logo { font-family: 'Plus Jakarta Sans', sans-serif; color: <?php echo htmlspecialchars($carrier['text']) ?>; font-size: 1.25rem; font-weight: 800; letter-spacing: -.02em; }
  .receipt-logo span { color: <?php echo htmlspecialchars($carrier['text']) ?>; opacity: .78; font-family: 'Inter', sans-serif; font-size: .75rem; font-weight: 500; display: block; margin-top: 2px; }
  .receipt-tn { color: <?php echo htmlspecialchars($carrier['text']) ?>; opacity: .88; font-size: .74rem; text-align: right; }
  .receipt-tn strong { display: block; color: <?php echo htmlspecialchars($carrier['accent']) ?>; font-size: 1.15rem; font-family: 'JetBrains Mono', monospace; letter-spacing: .04em; margin: 3px 0; <?php echo ($carrier['primary'] === '#FFCC00') ? 'background:#111827;padding:2px 8px;border-radius:6px;' : '' ?> }
  .barcode-strip { background: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 14px 34px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
  .barcode-bars { display: flex; align-items: center; gap: 2px; height: 34px; }
  .barcode-bars span { display: inline-block; height: 100%; background: #0F172A; }
  .receipt-body { padding: 30px 34px; }
  .status-row { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid #E2E8F0; }
  .status-pill { padding: 6px 15px; border-radius: 999px; font-weight: 700; font-size: .82rem; }
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 26px; }
  .info-block { padding: 16px 18px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; }
  .info-label { font-size: .68rem; text-transform: uppercase; letter-spacing: .09em; color: #64748B; font-weight: 700; margin-bottom: 6px; }
  .info-value { font-size: .94rem; font-weight: 700; color: #0F172A; }
  .info-sub { font-size: .82rem; color: #475569; margin-top: 3px; line-height: 1.45; }
  .timeline-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: .8rem; text-transform: uppercase; letter-spacing: .09em; color: #64748B; font-weight: 700; margin-bottom: 16px; }
  .tl { position: relative; padding-left: 24px; }
  .tl::before { content: ''; position: absolute; left: 6px; top: 6px; bottom: 0; width: 2px; background: #E2E8F0; }
  .tl-item { position: relative; margin-bottom: 16px; }
  .tl-item:last-child { margin-bottom: 0; }
  .tl-dot { position: absolute; left: -24px; top: 4px; width: 14px; height: 14px; border-radius: 50%; background: #CBD5E1; border: 3px solid #fff; }
  .tl-item:first-child .tl-dot { background: <?php echo $color ?>; }
  .tl-status { font-weight: 700; font-size: .88rem; color: #0F172A; }
  .tl-loc { font-size: .8rem; color: #475569; margin-top: 2px; }
  .tl-time { font-size: .74rem; color: #94A3B8; font-family: 'JetBrains Mono', monospace; margin-top: 2px; }
  .receipt-footer { background: #F8FAFC; padding: 18px 34px; text-align: center; font-size: .76rem; color: #64748B; border-top: 1px solid #E2E8F0; line-height: 1.6; }
  .print-actions { display: flex; justify-content: center; gap: 12px; margin: 22px auto 0; }
  .print-actions button, .print-actions a { padding: 11px 24px; border-radius: 10px; font-weight: 600; font-size: .88rem; cursor: pointer; text-decoration: none; border: none; font-family: inherit; display: inline-flex; align-items: center; gap: 8px; }
  .btn-print { background: #F59E0B; color: #070B14; }
  .btn-back { background: #070B14; color: #fff; }
  @media (max-width: 600px) { .info-grid { grid-template-columns: 1fr; } .receipt-tn { text-align: left; } }
  @media print { body { background: #fff; padding: 0; } .receipt { box-shadow: none; border: none; border-radius: 0; } .print-actions { display: none; } }
</style>
</head>
<body>
<div class="receipt">
  <div class="receipt-header">
    <div class="brand-wrap">
      <?php echo renderCarrierLogo($carrier['id'], 44) ?>
      <div class="receipt-logo">
        <?php echo htmlspecialchars($carrier['name']) ?>
        <span><?php echo htmlspecialchars($carrier['network']) ?> · <?php echo htmlspecialchars($siteDomain) ?></span>
      </div>
    </div>
    <div class="receipt-tn">
      Electronic Air Waybill
      <strong><?php echo htmlspecialchars($tn) ?></strong>
      Issued <?php echo date('M j, Y', strtotime($p['created_at'])) ?>
    </div>
  </div>

  <div class="barcode-strip">
    <div class="barcode-bars" aria-hidden="true">
      <?php
        $seed = md5($tn);
        for ($i = 0; $i < 34; $i++) {
            $w = (hexdec($seed[$i % 32]) % 3) + 1;
            echo '<span style="width:' . $w . 'px;"></span>';
        }
      ?>
    </div>
    <div style="font-family:'JetBrains Mono',monospace; font-size:.82rem; font-weight:700; letter-spacing:.12em; color:#334155;">
      *<?php echo htmlspecialchars($tn) ?>*
    </div>
  </div>

  <div class="receipt-body">
    <div class="status-row">
      <span class="status-pill" style="background:<?php echo $color ?>1f; color:<?php echo $color ?>;"><?php echo htmlspecialchars($label) ?></span>
      <span style="font-size:.84rem; color:#475569;">Carrier: <strong style="color:#0F172A;"><?php echo htmlspecialchars($carrier['name']) ?></strong></span>
      <span style="font-size:.84rem; color:#475569;">Service: <strong style="text-transform:capitalize; color:#0F172A;"><?php echo htmlspecialchars($p['service_type']) ?></strong></span>
      <?php if (!empty($p['current_location'])): ?>
      <span style="font-size:.84rem; color:#475569;">Checkpoint: <strong style="color:#0F172A;"><?php echo htmlspecialchars($p['current_location']) ?></strong></span>
      <?php endif; ?>
      <?php if (!empty($p['estimated_delivery'])): ?>
      <span style="font-size:.84rem; color:#475569; margin-left:auto;">Est. Delivery: <strong style="color:#0F172A;"><?php echo date('D, M j, Y', strtotime($p['estimated_delivery'])) ?></strong></span>
      <?php endif; ?>
    </div>

    <div class="info-grid">
      <div class="info-block">
        <div class="info-label">From (Sender)</div>
        <div class="info-value"><?php echo htmlspecialchars($p['sender_name']) ?></div>
        <?php if (!empty($p['sender_phone'])): ?><div class="info-sub"><?php echo htmlspecialchars($p['sender_phone']) ?></div><?php endif; ?>
        <?php if (!empty($p['sender_email'])): ?><div class="info-sub"><?php echo htmlspecialchars($p['sender_email']) ?></div><?php endif; ?>
        <div class="info-sub"><?php echo htmlspecialchars($p['sender_address']) ?></div>
      </div>
      <div class="info-block">
        <div class="info-label">To (Recipient)</div>
        <div class="info-value"><?php echo htmlspecialchars($p['recipient_name']) ?></div>
        <?php if (!empty($p['recipient_phone'])): ?><div class="info-sub"><?php echo htmlspecialchars($p['recipient_phone']) ?></div><?php endif; ?>
        <?php if (!empty($p['recipient_email'])): ?><div class="info-sub"><?php echo htmlspecialchars($p['recipient_email']) ?></div><?php endif; ?>
        <div class="info-sub"><?php echo htmlspecialchars($p['recipient_address']) ?></div>
      </div>
      <div class="info-block">
        <div class="info-label">Cargo Details</div>
        <div class="info-value">
          <?php echo $p['weight'] ? htmlspecialchars($p['weight']) . ' kg' : 'Standard' ?>
          · <?php echo (int)($p['pieces'] ?? 1) ?> Piece<?php echo (int)($p['pieces'] ?? 1) !== 1 ? 's' : '' ?>
        </div>
        <div class="info-sub"><?php echo htmlspecialchars($p['description'] ?: 'General Commercial Cargo') ?></div>
      </div>
      <div class="info-block">
        <div class="info-label">Waybill Summary</div>
        <div class="info-value" style="font-family:'JetBrains Mono',monospace; font-size:.88rem;"><?php echo htmlspecialchars($tn) ?></div>
        <?php if (!empty($p['shipping_cost'])): ?><div class="info-sub">Declared Fee: <?php echo htmlspecialchars($p['shipping_cost']) ?></div><?php endif; ?>
        <div class="info-sub">Created: <?php echo date('M j, Y · g:i A', strtotime($p['created_at'])) ?></div>
      </div>
    </div>

    <?php if (!empty($events)): ?>
    <div class="timeline-title">Verified Scan History</div>
    <div class="tl">
      <?php foreach (array_reverse($events) as $ev): ?>
      <div class="tl-item">
        <div class="tl-dot"></div>
        <div class="tl-status"><?php echo htmlspecialchars($ev['status']) ?></div>
        <?php if (!empty($ev['location'])): ?><div class="tl-loc"><?php echo htmlspecialchars($ev['location']) ?></div><?php endif; ?>
        <?php if (!empty($ev['description'])): ?><div class="tl-loc"><?php echo htmlspecialchars($ev['description']) ?></div><?php endif; ?>
        <div class="tl-time"><?php echo date('D, M j, Y · g:i A', strtotime($ev['event_time'])) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="receipt-footer">
    Official electronic waybill issued by <strong><?php echo htmlspecialchars($siteName) ?></strong> (<?php echo htmlspecialchars($siteDomain) ?>).<br>
    Dispatch Support: <?php echo htmlspecialchars($supportEmail) ?> · <?php echo htmlspecialchars($supportPhone) ?>
  </div>
</div>

<div class="print-actions">
  <button class="btn-print" onclick="window.print()">Print / Save PDF</button>
  <a class="btn-back" href="/?tn=<?php echo urlencode($tn) ?>">Back to Tracking</a>
</div>
</body>
</html>
