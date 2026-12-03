<?php
header('Content-Type: application/json');
http_response_code(200);
echo json_encode([
    'status' => 'ok',
    'service' => 'swift-way-logistics',
    'timestamp' => gmdate('c'),
]);
