<?php
// API for customer profile management
header('Content-Type: application/json');

include_once __DIR__ . '/../admin/includes/functions.php';
$func = new Functions();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

$response = [ 'success' => false ];

try {
    if ($action === 'get_profile') {
        $current = $func->getCurrentCustomer();
        if ($current) {
            $response['success'] = true;
            // Remove password from response
            unset($current['password']);
            $response['profile'] = $current;
        } else {
            $response['message'] = 'Not logged in';
        }
    } elseif ($method === 'POST' && $action === 'update_profile') {
        if (!isset($_SESSION['user_id'])) {
            throw new Exception('Not logged in');
        }

        $user_id = $_SESSION['user_id'];
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $city = $_POST['city'] ?? '';
        $state = $_POST['state'] ?? '';
        $postal_code = $_POST['postal_code'] ?? '';
        $country = $_POST['country'] ?? 'India';
        $bio = $_POST['bio'] ?? '';
        
        // Handle image upload
        $image_path = null;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($file_ext, $allowed_exts)) {
                throw new Exception('Invalid file type. Only JPG, PNG and GIF allowed.');
            }
            
            $new_filename = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
            $destination = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $destination)) {
                $image_path = 'uploads/' . $new_filename;
            } else {
                throw new Exception('Failed to upload image');
            }
        }

        // Get current user data to preserve fields if not provided
        $currentUser = $func->getCustomerById($user_id);
        if (!$currentUser) {
            throw new Exception('User not found');
        }

        // Use existing values if empty
        if (empty($name)) $name = $currentUser['name'];
        if (empty($email)) $email = $currentUser['email'];
        if (empty($phone)) $phone = $currentUser['phone'];
        if (empty($address)) $address = $currentUser['address'];
        
        // Use existing image if no new one uploaded
        if ($image_path === null) {
            $image_path = $currentUser['image_path'];
        }

        $result = $func->updateUser(
            $user_id, 
            $name, 
            $email, 
            $phone, 
            $address, 
            $city, 
            $state, 
            $postal_code, 
            $country, 
            $currentUser['role'], 
            $bio, 
            $image_path
        );

        if ($result) {
            $response['success'] = true;
            $response['message'] = 'Profile updated successfully';
            // Update session if name/email changed
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            
            // Return updated profile
            $updatedUser = $func->getCustomerById($user_id);
            unset($updatedUser['password']);
            $response['profile'] = $updatedUser;
        } else {
            throw new Exception('Failed to update profile');
        }
    } else {
        $response['message'] = 'Invalid action';
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
