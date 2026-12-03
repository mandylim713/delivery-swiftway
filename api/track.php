<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$tn = strtoupper(trim((string)($_GET['tn'] ?? '')));
if ($tn === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing tracking number parameter (?tn=).']);
    exit;
}

$stmt = db()->prepare("SELECT * FROM parcels WHERE tracking_number = ? LIMIT 1");
$stmt->bind_param('s', $tn);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Shipment not found.']);
    exit;
}

$parcel = $res->fetch_assoc();
$stmt->close();

$pid = (int)$parcel['id'];
$evStmt = db()->prepare("SELECT id, status, location, description, event_time FROM tracking_events WHERE parcel_id = ? ORDER BY event_time DESC, id DESC");
$evStmt->bind_param('i', $pid);
$evStmt->execute();
$evRes = $evStmt->get_result();
$events = [];
while ($row = $evRes->fetch_assoc()) {
    $events[] = $row;
}
$evStmt->close();

$carrier = getCarrier($parcel['carrier'] ?? 'swiftway');

echo json_encode([
    'ok'       => true,
    'parcel'   => [
        'tracking_number'    => $parcel['tracking_number'],
        'carrier'            => [
            'id'      => $carrier['id'],
            'name'    => $carrier['name'],
            'short'   => $carrier['short'],
            'network' => $carrier['network'],
            'primary' => $carrier['primary'],
            'accent'  => $carrier['accent'],
        ],
        'status'             => $parcel['status'],
        'status_label'       => statusLabel($parcel['status']),
        'progress'           => statusProgress($parcel['status']),
        'service_type'       => $parcel['service_type'],
        'current_location'   => $parcel['current_location'],
        'sender_name'        => $parcel['sender_name'],
        'sender_address'     => $parcel['sender_address'],
        'recipient_name'     => $parcel['recipient_name'],
        'recipient_address'  => $parcel['recipient_address'],
        'weight'             => $parcel['weight'],
        'pieces'             => (int)($parcel['pieces'] ?? 1),
        'description'        => $parcel['description'],
        'estimated_delivery' => $parcel['estimated_delivery'],
        'updated_at'         => $parcel['updated_at'],
    ],
    'events'   => $events,
]);
