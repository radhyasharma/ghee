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

$phone = $_SESSION['pending_phone'] ?? null;
if (!$phone) {
    echo json_encode(['ok' => false, 'message' => 'Session expired. Please start again.']); exit;
}

$code = input('code');
$res = verify_whatsapp_otp($phone, $code);
if (!$res['ok']) { echo json_encode($res); exit; }

// Find or create customer
$cust = db_fetch("SELECT * FROM customers WHERE whatsapp_number = ?", [$phone]);
if (!$cust) {
    $name = input('name');
    $id = db_insert(
        "INSERT INTO customers (whatsapp_number, name, is_verified) VALUES (?, ?, 1)",
        [$phone, $name]
    );
} else {
    $id = $cust['id'];
    // Optionally update name if customer typed one
    $name = input('name');
    if ($name && empty($cust['name'])) {
        db_query("UPDATE customers SET name = ? WHERE id = ?", [$name, $id]);
    }
}

login_customer($id);
unset($_SESSION['pending_phone']);

$return_to = $_SESSION['login_return_to'] ?? '/account.php';
unset($_SESSION['login_return_to']);

echo json_encode(['ok' => true, 'redirect' => $return_to]);
