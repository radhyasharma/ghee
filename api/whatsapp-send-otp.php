<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/whatsapp.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'message' => 'Invalid request']); exit;
}
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['ok' => false, 'message' => 'Security check failed']); exit;
}

$phone = normalize_phone(input('phone'));
if (!$phone) {
    echo json_encode(['ok' => false, 'message' => 'Enter a valid WhatsApp number.']); exit;
}

$_SESSION['pending_phone'] = $phone;

$res = send_whatsapp_otp($phone);
echo json_encode($res + ['phone_display' => substr($phone, 0, -6) . '••••' . substr($phone, -2)]);
