<?php
// API for customer signup/login/profile
header('Content-Type: application/json');

include_once __DIR__ . '/../admin/includes/functions.php';
$func = new Functions();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

$response = [ 'success' => false ];

try {
    if ($method === 'POST' && $action === 'signup') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $password = $_POST['password'] ?? '';
        $city = $_POST['city'] ?? null;
        $state = $_POST['state'] ?? null;
        $postal_code = $_POST['postal_code'] ?? null;
        $country = $_POST['country'] ?? 'India';

        if (!$name || !$email || !$phone || !$address || !$password) {
            throw new Exception('Missing required fields');
        }

        $customer_id = $func->customerRegister($name, $email, $phone, $address, $password, $city, $state, $postal_code, $country);
        if ($customer_id) {
            $response['success'] = true;
            $response['customer_id'] = $customer_id;
        } else {
            $response['message'] = 'Signup failed. Email may already be registered.';
        }
    } elseif ($method === 'POST' && $action === 'login') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) {
            throw new Exception('Missing email or password');
        }
        if ($func->customerLogin($email, $password)) {
            $response['success'] = true;
            $response['profile'] = [
                'id' => $_SESSION['customer_id'],
                'name' => $_SESSION['customer_name'],
                'email' => $_SESSION['customer_email']
            ];
        } else {
            $response['message'] = 'Invalid credentials';
        }
    } elseif ($method === 'GET' && $action === 'profile') {
        $current = $func->getCurrentCustomer();
        if ($current) {
            $response['success'] = true;
            $response['profile'] = $current;
        } else {
            $response['message'] = 'Not logged in';
        }
    } elseif ($method === 'POST' && $action === 'logout') {
        $func->customerLogout();
        $response['success'] = true;
    } else {
        $response['message'] = 'Unsupported action';
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);