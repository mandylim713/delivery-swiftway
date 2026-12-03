<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$filename = 'swiftway-delivery-shipments-' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, [
    'Tracking Number', 'Carrier', 'Status', 'Service Type', 'Current Location',
    'Sender Name', 'Sender Phone', 'Sender Email', 'Sender Address',
    'Recipient Name', 'Recipient Phone', 'Recipient Email', 'Recipient Address',
    'Weight (kg)', 'Pieces', 'Declared Cost', 'Description', 'Est. Delivery', 'Created At'
]);

$res = query("SELECT * FROM parcels ORDER BY created_at DESC");
if ($res) {
    while ($p = $res->fetch_assoc()) {
        $cMeta = getCarrier($p['carrier'] ?? 'swiftway');
        fputcsv($out, [
            $p['tracking_number'],
            $cMeta['name'],
            statusLabel($p['status']),
            ucfirst($p['service_type']),
            $p['current_location'] ?? '',
            $p['sender_name'],
            $p['sender_phone'] ?? '',
            $p['sender_email'] ?? '',
            $p['sender_address'],
            $p['recipient_name'],
            $p['recipient_phone'] ?? '',
            $p['recipient_email'] ?? '',
            $p['recipient_address'],
            $p['weight'] ?? '',
            $p['pieces'] ?? 1,
            $p['shipping_cost'] ?? '',
            $p['description'] ?? '',
            $p['estimated_delivery'] ?? '',
            $p['created_at'],
        ]);
    }
}
fclose($out);
exit;
