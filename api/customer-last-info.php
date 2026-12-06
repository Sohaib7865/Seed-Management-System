<?php
header('Content-Type: application/json');
include_once __DIR__ . '/../admin/includes/functions.php';
$func = new Functions();

$response = [ 'success' => false ];

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

try {
    $customer = $func->getCustomerById($_SESSION['customer_id']);
    // Base info from profile
    $info = [
        'name' => $customer['name'] ?? '',
        'email' => $customer['email'] ?? '',
        'phone' => $customer['phone'] ?? '',
        'address' => $customer['address'] ?? '',
        'city' => $customer['city'] ?? '',
        'state' => $customer['state'] ?? '',
        'postal_code' => $customer['postal_code'] ?? '',
        'country' => $customer['country'] ?? ''
    ];

    // Try last order delivery address if present
    $orders = $func->getOrdersByCustomerId($_SESSION['customer_id']);
    if (is_array($orders) && count($orders) > 0) {
        $last = $orders[0];
        if (!empty($last['delivery_address'])) {
            $info['address'] = $last['delivery_address'];
        }
    }

    $response['success'] = true;
    $response['info'] = $info;
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);