<?php
header('Content-Type: application/json; charset=utf-8');

$wsPort = 8765;
$conn = @fsockopen('127.0.0.1', $wsPort, $errno, $errstr, 0.5);
$isRunning = is_resource($conn);

if ($isRunning) {
    fclose($conn);
}

echo json_encode([
    'python_active' => $isRunning,
    'ws_port' => $wsPort,
    'host' => $_SERVER['SERVER_NAME'] ?? 'localhost'
]);
