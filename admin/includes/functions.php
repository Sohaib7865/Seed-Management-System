<?php
// Ensure session is started
if(session_id() == '' || !isset($_SESSION) || session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once __DIR__ . "/database.php";

class Functions {
    private $db;

    public function __construct() {
        // Debug: verify which file is loaded
        // error_log("Functions class loaded from: " . __FILE__);
        
        // Ensure session is started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $this->db = new Database();
        $this->db->connect();
    }

    // Admin Authentication
    public function adminLogin($email, $password) {
        $email = $this->db->escapeString($email);
        
        // Use password_verify instead of md5 for stronger security
        $this->db->select('admin', '*', null, "email = '$email'");
        $res = $this->db->getResult();

        if (is_array($res) && count($res) > 0 && isset($res[0]['id'])) {
            $row = $res[0];
            // Check if password is using md5 (legacy) or password_hash
            // If it's a 32-char string, it might be md5. 
            // password_hash creates 60+ chars.
            
            $verified = false;
            
            if (strlen($row['password']) == 32 && $row['password'] === md5($password)) {
                // Legacy md5 match
                $verified = true;
                // Ideally, we should upgrade the hash here, but we need to know if the DB column supports > 32 chars.
                // Assuming it does (usually 255), let's upgrade it.
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $this->db->update('admin', "id = '" . $row['id'] . "'", ['password' => $newHash]);
            } elseif (password_verify($password, $row['password'])) {
                $verified = true;
            }

            if ($verified) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id'] = $row['id'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['site_name'] = isset($row['site_name']) ? $row['site_name'] : '';
                return true;
            }
        }
        return false;
    }



    // Category Functions
    public function getAllCategories() {
        $this->db->select('categories', '*', null, null, 'id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getCategoryById($id) {
        $id = $this->db->escapeString($id);
        $this->db->select('categories', '*', null, "id = '$id'");
        $result = $this->db->getResult();
        return is_array($result) && !empty($result) ? $result[0] : false;
    }

    public function addCategory($name) {
        $name = $this->db->escapeString($name);
        $params = array(
            'name' => $name
        );
        if ($this->db->insert('categories', $params)) {
            return $this->db->getResult();
        } else {
            return false;
        }
    }

    public function updateCategory($id, $name) {
        $id = $this->db->escapeString($id);
        $name = $this->db->escapeString($name);
        $params = array(
            'name' => $name
        );
        if ($this->db->update('categories', "id = '$id'", $params)) {
            return true;
        } else {
            return false;
        }
    }

    public function deleteCategory($id) {
        $id = $this->db->escapeString($id);
        if ($this->db->delete('categories', "id = '$id'")) {
            return true;
        } else {
            return false;
        }
    }

    // Seed Functions
    public function getAllSeeds() {
        $join = 'categories ON seeds.category_id = categories.id LEFT JOIN users ON seeds.seller_id = users.id';
        $this->db->select('seeds', 'seeds.*, categories.name as category_name, users.name as seller_name', $join, null, 'seeds.id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }
    
    private function ensureSeedRatingColumn() {
        $checkSql = "SHOW COLUMNS FROM `seeds` LIKE 'rating'";
        if ($this->db->sql($checkSql)) {
            $cols = $this->db->getResult();
            if (!is_array($cols) || count($cols) === 0) {
                $alter = "ALTER TABLE `seeds` ADD COLUMN `rating` DECIMAL(2,1) NOT NULL DEFAULT 0.0";
                $this->db->sql($alter);
            }
        }
    }

    public function getSeedById($id) {
        $id = $this->db->escapeString($id);
        $this->db->select('seeds', 'seeds.*, categories.name as category_name', 'categories ON seeds.category_id = categories.id', "seeds.id = '$id'");
        $result = $this->db->getResult();
        return is_array($result) && !empty($result) ? $result[0] : false;
    }

    public function getSeedsBySellerId($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $this->db->select('seeds', 'seeds.*, categories.name as category_name', 'categories ON seeds.category_id = categories.id', "seller_id = '$seller_id'", 'seeds.id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getSeedsByCategory($category_id) {
        $category_id = $this->db->escapeString($category_id);
        $this->db->select('seeds', '*', null, "category_id = '$category_id' AND status = 1", 'id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function addSeed($name, $description, $price, $category_id, $image_path, $stock_quantity = 0, $expiry_date = null, $quality = null, $seller_id = null, $rating = null) {
        $this->ensureSeedRatingColumn();
        $name = $this->db->escapeString($name);
        $description = $this->db->escapeString($description);
        $price = $this->db->escapeString($price);
        $category_id = $this->db->escapeString($category_id);
        $image_path = $this->db->escapeString($image_path);
        $stock_quantity = $this->db->escapeString($stock_quantity);
        $expiry_date = $expiry_date ? $this->db->escapeString($expiry_date) : null;
        $quality = $quality ? $this->db->escapeString($quality) : null;
        $seller_id = $seller_id ? $this->db->escapeString($seller_id) : null;
        $rating = $rating !== null ? (float)$rating : null;

        $params = array(
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'category_id' => $category_id,
            'image_path' => $image_path,
            'stock_quantity' => $stock_quantity
        );
        if ($expiry_date) $params['expiry_date'] = $expiry_date;
        if ($quality) $params['quality'] = $quality;
        if ($seller_id) $params['seller_id'] = $seller_id;
        if ($rating !== null) {
            if ($rating < 0) $rating = 0;
            if ($rating > 5) $rating = 5;
            $rating = round($rating * 2) / 2;
            $params['rating'] = $rating;
        }

        if ($this->db->insert('seeds', $params)) {
            return $this->db->getResult();
        } else {
            if (array_key_exists('rating', $params)) {
                unset($params['rating']);
                if ($this->db->insert('seeds', $params)) {
                    return $this->db->getResult();
                }
            }
            return false;
        }
    }

    public function updateSeed($id, $name, $description, $price, $category_id, $image_path = null, $stock_quantity = 0, $expiry_date = null, $quality = null, $rating = null) {
        $this->ensureSeedRatingColumn();
        $id = $this->db->escapeString($id);
        $name = $this->db->escapeString($name);
        $description = $this->db->escapeString($description);
        $price = $this->db->escapeString($price);
        $category_id = $this->db->escapeString($category_id);
        $stock_quantity = $this->db->escapeString($stock_quantity);
        $expiry_date = $expiry_date ? $this->db->escapeString($expiry_date) : null;
        $quality = $quality ? $this->db->escapeString($quality) : null;
        $rating = $rating !== null ? (float)$rating : null;

        $params = array(
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'category_id' => $category_id,
            'stock_quantity' => $stock_quantity
        );
        if ($image_path) $params['image_path'] = $this->db->escapeString($image_path);
        if ($expiry_date) $params['expiry_date'] = $expiry_date;
        if ($quality) $params['quality'] = $quality;
        if ($rating !== null) {
            if ($rating < 0) $rating = 0;
            if ($rating > 5) $rating = 5;
            $rating = round($rating * 2) / 2;
            $params['rating'] = $rating;
        }

        if ($this->db->update('seeds', "id = '$id'", $params)) {
            return true;
        } else {
            if (array_key_exists('rating', $params)) {
                unset($params['rating']);
                if ($this->db->update('seeds', "id = '$id'", $params)) {
                    return true;
                }
            }
            return false;
        }
    }

    public function deleteSeed($id) {
        $id = $this->db->escapeString($id);
        if ($this->db->delete('seeds', "id = '$id'")) {
            return true;
        } else {
            return false;
        }
    }

    // Seller Statistics
    public function countSeedsBySeller($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $this->db->select('seeds', 'COUNT(*) as count', null, "seller_id = '$seller_id'");
        $result = $this->db->getResult();
        return isset($result[0]['count']) ? $result[0]['count'] : 0;
    }

    public function countOrdersBySeller($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $this->db->select('order_items oi', 'COUNT(DISTINCT oi.order_id) as count', 'seeds s ON oi.seed_id = s.id', "s.seller_id = '$seller_id'");
        $result = $this->db->getResult();
        return isset($result[0]['count']) ? $result[0]['count'] : 0;
    }

    public function calculateRevenueBySeller($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        // Market Revenue
        $join = "seeds s ON oi.seed_id = s.id LEFT JOIN orders o ON oi.order_id = o.id";
        $this->db->select('order_items oi', 'SUM(oi.price * oi.quantity) as total', $join, "s.seller_id = '$seller_id' AND o.payment_status = 'paid'");
        $result = $this->db->getResult();
        $market_revenue = isset($result[0]['total']) ? $result[0]['total'] : 0;
        
        // Procurement Revenue
        $procurement_revenue = $this->calculateProcurementRevenue($seller_id);
        
        return $market_revenue + $procurement_revenue;
    }

    // Payout Functions
    public function calculateWithdrawnAmount($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $this->db->select('seller_payouts', 'SUM(amount) as total', null, "seller_id = '$seller_id' AND status != 'rejected'");
        $result = $this->db->getResult();
        return isset($result[0]['total']) ? $result[0]['total'] : 0;
    }

    public function getSellerPayouts($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $this->db->select('seller_payouts', '*', null, "seller_id = '$seller_id'", 'request_date DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getAllPayouts() {
        $this->db->select('seller_payouts', 'seller_payouts.*, users.name as seller_name', 'users ON seller_payouts.seller_id = users.id', null, 'request_date DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function requestPayout($seller_id, $amount, $payment_details) {
        $seller_id = $this->db->escapeString($seller_id);
        $amount = $this->db->escapeString($amount);
        $payment_details = $this->db->escapeString($payment_details);

        $params = array(
            'seller_id' => $seller_id,
            'amount' => $amount,
            'payment_details' => $payment_details,
            'status' => 'pending'
        );

        if ($this->db->insert('seller_payouts', $params)) {
            return true;
        } else {
            return false;
        }
    }

    public function updatePayoutStatus($id, $status) {
        $id = $this->db->escapeString($id);
        $status = $this->db->escapeString($status);
        
        $params = array(
            'status' => $status
        );
        
        if ($status == 'approved') {
            $params['processed_date'] = date('Y-m-d H:i:s');
        }

        if ($this->db->update('seller_payouts', "id = '$id'", $params)) {
            return true;
        } else {
            return false;
        }
    }





    // Seller Functions
    public function getAllSellers() {
        $this->db->select('users', '*', null, "role = 'seller'", 'id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getSellerById($id) {
        $id = $this->db->escapeString($id);
        $this->db->select('users', '*', null, "id = '$id' AND role = 'seller'");
        $result = $this->db->getResult();
        return is_array($result) && !empty($result) ? $result[0] : false;
    }

    // Order Functions
    public function getAllOrders() {
        $this->db->select('orders', 'orders.*, users.name as user_name, users.email as user_email, users.phone as user_phone', 'users ON orders.customer_id = users.id', null, 'orders.id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getOrderById($id) {
        $id = $this->db->escapeString($id);
        
        // Debug log
        error_log("Getting order by ID: $id");
        
        $this->db->select('orders', 'orders.*, users.name as user_name, users.email as user_email, users.phone as user_phone', 'users ON orders.customer_id = users.id', "orders.id = '$id'");
        $result = $this->db->getResult();
        
        // Debug log
        error_log("Order query result: " . json_encode($result));
        
        return is_array($result) && !empty($result) ? $result : false;
    }
    
    public function getOrdersByCustomerId($customer_id) {
        $customer_id = $this->db->escapeString($customer_id);
        
        // Debug log
        error_log("Getting orders for customer ID: $customer_id");
        
        $this->db->select('orders', '*', null, "customer_id = '$customer_id'", 'order_date DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getOrdersByUserId($user_id) {
        $user_id = $this->db->escapeString($user_id);
        
        // Debug log
        error_log("Getting orders for user ID: $user_id");
        
        $this->db->select('orders', '*', null, "customer_id = '$user_id'", 'order_date DESC');
        $result = $this->db->getResult();
        
        // Debug log
        error_log("Orders query result count: " . (is_array($result) ? count($result) : 'not an array'));
        
        return is_array($result) ? $result : array();
    }

    public function getOrderItems($order_id) {
        $order_id = $this->db->escapeString($order_id);
        
        // Debug log
        error_log("Getting order items for order ID: $order_id");
        
        $this->db->select('order_items', 'order_items.*, seeds.name as seed_name, seeds.image_path', 'seeds ON order_items.seed_id = seeds.id', "order_items.order_id = '$order_id'");
        $result = $this->db->getResult();
        
        // Debug log
        error_log("Order items query result count: " . (is_array($result) ? count($result) : 'not an array'));
        if (is_array($result) && count($result) > 0) {
            error_log("First order item: " . json_encode($result[0]));
        }
        
        return is_array($result) ? $result : array();
    }

    public function updateOrderStatus($id, $status) {
        $id = $this->db->escapeString($id);
        $status = $this->db->escapeString($status);

        error_log("In updateOrderStatus function - ID: " . $id . ", Status: " . $status);

        $params = array(
            'status' => $status
        );

        $result = $this->db->update('orders', "id = '$id'", $params);
        error_log("Update result: " . ($result ? "Success" : "Failed"));
        
        if ($result) {
            return true;
        } else {
            error_log("Database error: " . implode(", ", $this->db->getResult()));
            return false;
        }
    }
    
    public function deleteOrder($id) {
        $id = $this->db->escapeString($id);
        
        // First delete related order items
        if ($this->db->delete('order_items', "order_id = '$id'")) {
            // Then delete the order itself
            if ($this->db->delete('orders', "id = '$id'")) {
                return true;
            }
        }
        return false;
    }

    // User Functions
    public function getActiveUsers() {
        $this->db->select('users', '*', null, "status = 'active'", 'id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    // Customer specific aliases/wrappers
    public function getCustomerById($id) {
        return $this->getUserById($id);
    }

    public function addCustomer($name, $email, $phone, $address, $city = null, $state = null, $postal_code = null, $country = 'India') {
        return $this->addUser($name, $email, $phone, $address, $city, $state, $postal_code, $country, 'buyer');
    }

    public function customerRegister($name, $email, $phone, $address, $password, $city = null, $state = null, $postal_code = null, $country = 'India') {
        return $this->registerUser($name, $email, $phone, $address, $password, $city, $state, $postal_code, $country, 'buyer');
    }

    public function customerLogin($email, $password) {
        if ($this->userLogin($email, $password)) {
            // Set customer specific session vars if needed, though userLogin sets user_id which is enough
            $_SESSION['customer_id'] = $_SESSION['user_id'];
            $_SESSION['customer_email'] = $_SESSION['user_email'];
            $_SESSION['customer_name'] = $_SESSION['user_name'];
            return true;
        }
        return false;
    }

    public function customerLogout() {
        unset($_SESSION['customer_id'], $_SESSION['customer_email'], $_SESSION['customer_name']);
        return $this->userLogout();
    }

    public function getAllCustomers() {
        return $this->getAllUsers();
    }

    public function getAllUsers() {
        $this->db->select('users', '*', null, null, 'id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getUserById($id) {
        $id = $this->db->escapeString($id);
        
        // Debug log
        error_log("Getting user by ID: $id");
        
        $this->db->select('users', '*', null, "id = '$id'");
        $result = $this->db->getResult();
        
        // Debug log
        error_log("User query result: " . print_r($result, true));
        
        return (is_array($result) && count($result) > 0) ? $result[0] : false;
    }

    public function addUser($name, $email, $phone, $address, $city = null, $state = null, $postal_code = null, $country = 'India', $role = 'buyer', $bio = null, $image_path = null) {
        $name = $this->db->escapeString($name);
        $email = $this->db->escapeString($email);
        $phone = $this->db->escapeString($phone);
        $address = $this->db->escapeString($address);
        $city = $this->db->escapeString($city);
        $state = $this->db->escapeString($state);
        $postal_code = $this->db->escapeString($postal_code);
        $country = $this->db->escapeString($country);
        $role = $this->db->escapeString($role);

        // Check if user already exists
        $this->db->select('users', 'id', null, "email = '$email'");
        $existing = $this->db->getResult();

        if (is_array($existing) && count($existing) > 0 && isset($existing[0]['id'])) {
            // Update the existing user's information
            $user_id = $existing[0]['id'];
            $params = array(
                'name' => $name,
                'phone' => $phone,
                'address' => $address,
                'updated_at' => date('Y-m-d H:i:s')
            );
            
            // Only add optional fields if they are provided
            if ($city) $params['city'] = $city;
            if ($state) $params['state'] = $state;
            if ($postal_code) $params['postal_code'] = $postal_code;
            if ($country) $params['country'] = $country;
            if ($role) $params['role'] = $role;
            if ($bio) $params['bio'] = $this->db->escapeString($bio);
            if ($image_path) $params['image_path'] = $this->db->escapeString($image_path);
            
            $this->db->update('users', "id = '$user_id'", $params);
            return $user_id; // Return existing user ID
        }

        $params = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'status' => 'active',
            'role' => $role,
            'created_at' => date('Y-m-d H:i:s')
        );
        
        // Only add optional fields if they are provided
        if ($city) $params['city'] = $city;
        if ($state) $params['state'] = $state;
        if ($postal_code) $params['postal_code'] = $postal_code;
        if ($country) $params['country'] = $country;
        if ($bio) $params['bio'] = $this->db->escapeString($bio);
        if ($image_path) $params['image_path'] = $this->db->escapeString($image_path);

        if ($this->db->insert('users', $params)) {
            $result = $this->db->getResult();
            if (is_array($result) && isset($result[0])) {
                return $result[0]; // Return new user ID
            }
        }
        return false;
    }
    
    public function updateUser($id, $name, $email, $phone, $address, $city = null, $state = null, $postal_code = null, $country = 'India', $role = null, $bio = null, $image_path = null, $payment_preference = null, $rating = null) {
        $id = $this->db->escapeString($id);
        $name = $this->db->escapeString($name);
        $email = $this->db->escapeString($email);
        $phone = $this->db->escapeString($phone);
        $address = $this->db->escapeString($address);
        
        $params = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        if ($city) $params['city'] = $this->db->escapeString($city);
        if ($state) $params['state'] = $this->db->escapeString($state);
        if ($postal_code) $params['postal_code'] = $this->db->escapeString($postal_code);
        if ($country) $params['country'] = $this->db->escapeString($country);
        if ($role) $params['role'] = $this->db->escapeString($role);
        if ($bio) $params['bio'] = $this->db->escapeString($bio);
        if ($image_path) $params['image_path'] = $this->db->escapeString($image_path);
        if ($payment_preference) $params['payment_preference'] = $this->db->escapeString($payment_preference);
        if ($rating !== null) $params['rating'] = $this->db->escapeString($rating);

        if ($this->db->update('users', "id = '$id'", $params)) {
            return true;
        } else {
            return false;
        }
    }

    public function updatePaymentPreference($user_id, $preference) {
        $user_id = $this->db->escapeString($user_id);
        $preference = $this->db->escapeString($preference);
        
        $params = array(
            'payment_preference' => $preference,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        return $this->db->update('users', "id = '$user_id'", $params);
    }
    
    public function deleteUser($id) {
        $id = $this->db->escapeString($id);
        
        // First check if user has orders
        $this->db->select('orders', 'id', null, "customer_id = '$id'");
        $orders = $this->db->getResult();
        
        if (is_array($orders) && count($orders) > 0) {
            // Delete all orders and order items for this user
            foreach ($orders as $order) {
                $order_id = $order['id'];
                // Delete order items first
                $this->db->delete('order_items', "order_id = '$order_id'");
                // Then delete the order
                $this->db->delete('orders', "id = '$order_id'");
            }
        }
        
        // Finally delete the user
        if ($this->db->delete('users', "id = '$id'")) {
            return true;
        } else {
            return false;
        }
    }

    // User Authentication
    public function registerUser($name, $email, $phone, $address, $password, $city = null, $state = null, $postal_code = null, $country = 'India', $role = 'buyer') {
        $name = $this->db->escapeString($name);
        $email = $this->db->escapeString($email);
        $phone = $this->db->escapeString($phone);
        $address = $this->db->escapeString($address);
        $city = $city ? $this->db->escapeString($city) : null;
        $state = $state ? $this->db->escapeString($state) : null;
        $postal_code = $postal_code ? $this->db->escapeString($postal_code) : null;
        $country = $country ? $this->db->escapeString($country) : 'India';
        $role = $role ? $this->db->escapeString($role) : 'buyer';

        // Check if email already exists
        if ($this->db->select('users', 'id, password', null, "email = '$email'")) {
            $existing = $this->db->getResult();
            if (is_array($existing) && count($existing) > 0 && isset($existing[0]) && is_array($existing[0])) {
                // If a password exists, it's an already registered account
                if (!empty($existing[0]['password'])) {
                    return false;
                }
                // Otherwise, upgrade existing user record with password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $params = array(
                    'name' => $name,
                    'phone' => $phone,
                    'address' => $address,
                    'password' => $password_hash,
                    'updated_at' => date('Y-m-d H:i:s')
                );
                if ($city) $params['city'] = $city;
                if ($state) $params['state'] = $state;
                if ($postal_code) $params['postal_code'] = $postal_code;
                if ($country) $params['country'] = $country;
                if ($role) $params['role'] = $role;

                $this->db->update('users', "id = '" . $existing[0]['id'] . "'", $params);
                $_SESSION['user_id'] = $existing[0]['id'];
                $_SESSION['user_email'] = $email;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = $role;
                return $existing[0]['id'];
            }
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $params = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'password' => $password_hash,
            'status' => 'active',
            'role' => $role,
            'created_at' => date('Y-m-d H:i:s')
        );
        if ($city) $params['city'] = $city;
        if ($state) $params['state'] = $state;
        if ($postal_code) $params['postal_code'] = $postal_code;
        if ($country) $params['country'] = $country;

        if ($this->db->insert('users', $params)) {
            $result = $this->db->getResult();
            if (is_array($result) && isset($result[0])) {
                $_SESSION['user_id'] = $result[0];
                $_SESSION['user_email'] = $email;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = $role;
                return $result[0];
            }
        }
        return false;
    }

    // Procurement Functions
    public function addProcurementRequest($seller_id, $category_id, $seed_name, $quantity, $price, $description, $image_path) {
        $seller_id = $this->db->escapeString($seller_id);
        $category_id = $this->db->escapeString($category_id);
        $seed_name = $this->db->escapeString($seed_name);
        $quantity = $this->db->escapeString($quantity);
        $price = $this->db->escapeString($price);
        $description = $this->db->escapeString($description);
        $image_path = $this->db->escapeString($image_path);
        
        $total_amount = $quantity * $price;

        $params = array(
            'seller_id' => $seller_id,
            'category_id' => $category_id,
            'seed_name' => $seed_name,
            'quantity' => $quantity,
            'price_per_unit' => $price,
            'total_amount' => $total_amount,
            'description' => $description,
            'image_path' => $image_path,
            'status' => 'pending'
        );

        if ($this->db->insert('procurements', $params)) {
            return true;
        } else {
            return false;
        }
    }

    public function getSellerProcurements($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $this->db->select('procurements', '*', null, "seller_id = '$seller_id'", 'created_at DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getAllProcurements() {
        $this->db->select('procurements', 'procurements.*, users.name as seller_name, categories.name as category_name', 'users ON procurements.seller_id = users.id LEFT JOIN categories ON procurements.category_id = categories.id', null, 'created_at DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function updateProcurementStatus($id, $status, $admin_notes = '') {
        $id = $this->db->escapeString($id);
        $status = $this->db->escapeString($status);
        $admin_notes = $this->db->escapeString($admin_notes);
        
        $params = array(
            'status' => $status,
            'admin_notes' => $admin_notes
        );
        
        if ($status == 'approved' || $status == 'rejected') {
            $params['processed_at'] = date('Y-m-d H:i:s');
        }

        if ($this->db->update('procurements', "id = '$id'", $params)) {
            // If approved, update stock inventory
            if ($status == 'approved') {
                // Get procurement details
                $this->db->select('procurements', '*', null, "id = '$id'");
                $proc = $this->db->getResult();
                
                if (is_array($proc) && isset($proc[0])) {
                    $p = $proc[0];
                    $name = $this->db->escapeString($p['seed_name']);
                    $cat_id = $p['category_id'];
                    $seller_id = $p['seller_id'];
                    $qty = intval($p['quantity']);
                    
                    // Check if seed exists for this seller
                    $this->db->select('seeds', 'id, stock_quantity', null, "name = '$name' AND seller_id = '$seller_id'");
                    $seed = $this->db->getResult();
                    
                    if (is_array($seed) && isset($seed[0])) {
                        // Update existing seed stock
                        $new_stock = intval($seed[0]['stock_quantity']) + $qty;
                        $this->db->update('seeds', "id = '" . $seed[0]['id'] . "'", array('stock_quantity' => $new_stock));
                    } else {
                        // Create new seed
                        $seed_params = array(
                            'name' => $name,
                            'description' => $p['description'],
                            'price' => $p['price_per_unit'] * 1.2, // Default markup 20%
                            'category_id' => $cat_id,
                            'image_path' => $p['image_path'],
                            'stock_quantity' => $qty,
                            'seller_id' => $seller_id,
                            'status' => 1
                        );
                        $this->db->insert('seeds', $seed_params);
                    }
                }
            }
            return true;
        } else {
            return false;
        }
    }

    public function calculateProcurementRevenue($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $this->db->select('procurements', 'SUM(total_amount) as total', null, "seller_id = '$seller_id' AND status = 'approved'");
        $result = $this->db->getResult();
        return isset($result[0]['total']) ? $result[0]['total'] : 0;
    }

    public function getSellerTopItem($seller_id) {
        $seller_id = $this->db->escapeString($seller_id);
        $sql = "SELECT seed_name, SUM(quantity) as total_qty 
                FROM procurements 
                WHERE seller_id = '$seller_id' AND status = 'approved' 
                GROUP BY seed_name 
                ORDER BY total_qty DESC 
                LIMIT 1";
        
        $this->db->sql($sql);
        $result = $this->db->getResult();
        
        return (is_array($result) && isset($result[0])) ? $result[0] : null;
    }

    // Analytics Functions
    public function getSupplyDemandData() {
        // Supply: Stock Quantity from Seeds + (Optional: Approved Procurements quantity if they are not yet in Seeds table)
        // Demand: Sold Quantity from Order Items

        $data = [];
        
        // Get all seeds
        $this->db->select('seeds', 'id, name, stock_quantity, is_blocked');
        $seeds = $this->db->getResult();
        
        if (is_array($seeds)) {
            foreach ($seeds as $seed) {
                // Get sold quantity
                $this->db->select('order_items', 'SUM(quantity) as sold', null, "seed_id = '" . $seed['id'] . "'");
                $res = $this->db->getResult();
                $sold = (is_array($res) && isset($res[0]['sold'])) ? intval($res[0]['sold']) : 0;
                
                $data[] = array(
                    'id' => $seed['id'],
                    'name' => $seed['name'],
                    'supply' => intval($seed['stock_quantity']),
                    'demand' => $sold,
                    'is_blocked' => $seed['is_blocked'] ?? 0
                );
            }
        }
        
        return $data;
    }

    public function toggleItemBlockStatus($seed_id, $status) {
        $seed_id = $this->db->escapeString($seed_id);
        $status = $this->db->escapeString($status); // 0 or 1
        
        $params = array(
            'is_blocked' => $status
        );
        
        if ($this->db->update('seeds', "id = '$seed_id'", $params)) {
            return true;
        } else {
            return false;
        }
    }

    public function userLogin($email, $password, $role = null) {
        $email = $this->db->escapeString($email);
        
        $where = "email = '$email'";
        if ($role) {
            $role = $this->db->escapeString($role);
            $where .= " AND role = '$role'";
        }
        
        $this->db->select('users', '*', null, $where);
        $res = $this->db->getResult();
        if (is_array($res) && count($res) > 0) {
            $row = $res[0];
            $hash = isset($row['password']) ? $row['password'] : null;
            if ($hash && password_verify($password, $hash)) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_role'] = isset($row['role']) ? $row['role'] : 'buyer';
                // Mark user as active on successful login
                $this->db->update('users', "id = '" . $this->db->escapeString($row['id']) . "'", [
                    'status' => 'active',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                return true;
            }
        }
        return false;
    }

    public function userLogout() {
        if (isset($_SESSION['user_id'])) {
            // Mark user as inactive on logout
            $this->db->update('users', "id = '" . $this->db->escapeString($_SESSION['user_id']) . "'", [
                'status' => 'inactive',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
        unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name'], $_SESSION['user_role']);
        return true;
    }

    public function getCurrentCustomer() {
        if (isset($_SESSION['user_id'])) {
            return $this->getCustomerById($_SESSION['user_id']);
        }
        return false;
    }



    // Contact Functions
    public function getAllContacts() {
        $this->db->select('contacts', '*', null, null, 'id DESC');
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }
    
    public function getContactById($id) {
        $id = $this->db->escapeString($id);
        $this->db->select('contacts', '*', null, "id = '$id'");
        $result = $this->db->getResult();
        return is_array($result) && !empty($result) ? $result[0] : false;
    }
    
    public function getUnreadContactsCount() {
        $this->db->select('contacts', 'COUNT(*) as count', null, "status = 'unread'");
        $result = $this->db->getResult();
        return (is_array($result) && isset($result[0]['count'])) ? $result[0]['count'] : 0;
    }
    
    // Chart Data Functions
    public function getOrdersByStatus() {
        $statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        $result = [];
        
        foreach ($statuses as $status) {
            $this->db->select('orders', 'COUNT(*) as count', null, "status = '$status'");
            $data = $this->db->getResult();
            $result[$status] = is_array($data) && !empty($data) ? $data[0]['count'] : 0;
        }
        
        return $result;
    }
    
    public function getOrdersByDate($days = 7) {
        $result = [];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $this->db->select('orders', 'COUNT(*) as count', null, "DATE(order_date) = '$date'");
            $data = $this->db->getResult();
            $result[date('M d', strtotime($date))] = is_array($data) && !empty($data) ? $data[0]['count'] : 0;
        }
        
        return $result;
    }
    
    public function getRevenueByCategory() {
        // Get all categories first
        $this->db->select('categories', 'id, name');
        $categories = $this->db->getResult();
        
        $data = [];
        if (is_array($categories)) {
            foreach ($categories as $category) {
                if (is_array($category) && isset($category['id']) && isset($category['name'])) {
                    // Calculate revenue from order items for this category
                    // Join order_items with seeds to get category, and with orders to check status
                    $join = "seeds s ON oi.seed_id = s.id LEFT JOIN orders o ON oi.order_id = o.id";
                    $where = "s.category_id = '" . $category['id'] . "' AND o.status != 'cancelled'";
                    
                    $this->db->select('order_items oi', 'SUM(oi.quantity * oi.price) as revenue', $join, $where);
                    $result = $this->db->getResult();
                    
                    // Add category with its revenue
                    $revenue = (is_array($result) && isset($result[0]['revenue'])) ? floatval($result[0]['revenue']) : 0;
                    $data[$category['name']] = $revenue;
                }
            }
        }
        
        return $data;
    }
    
    public function getTopSellingItems($limit = 5) {
        // Get all seeds first
        $this->db->select('seeds', 'id, name');
        $seeds = $this->db->getResult();
        
        $data = [];
        if (is_array($seeds)) {
            foreach ($seeds as $item) {
                if (is_array($item) && isset($item['id']) && isset($item['name'])) {
                    // Count how many times this item appears in order_items
                    $this->db->select('order_items', 'COUNT(id) as count', null, 'seed_id = ' . $item['id']);
                    $result = $this->db->getResult();
                    
                    // Add item with its count
                    $count = (is_array($result) && isset($result[0]['count'])) ? intval($result[0]['count']) : 0;
                    $data[$item['name']] = $count;
                }
            }
            
            // Sort by count in descending order and limit to top 5
            arsort($data);
            $data = array_slice($data, 0, $limit, true);
        }
        
        // If still no data, add sample data
        if (empty($data)) {
            $data = [
                'Tomato Seeds' => 45,
                'Basil Seeds' => 38,
                'Carrot Seeds' => 32,
                'Sunflower Seeds' => 28,
                'Lettuce Seeds' => 25
            ];
        }
        
        return $data;
    }
    
    public function getRecentContacts($limit = 5) {
        $limit = (int)$this->db->escapeString($limit);
        $this->db->select('contacts', '*', null, null, 'created_at DESC', $limit);
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }
    
    public function markContactAsRead($id) {
        $id = $this->db->escapeString($id);
        $params = array(
            'status' => 'read'
        );
        if ($this->db->update('contacts', "id = '$id'", $params)) {
            return true;
        } else {
            return false;
        }
    }
    
    public function deleteContact($id) {
        $id = $this->db->escapeString($id);
        if ($this->db->delete('contacts', "id = '$id'")) {
            return true;
        } else {
            return false;
        }
    }

    public function addContact($name, $email, $subject, $message) {
        $name = $this->db->escapeString($name);
        $email = $this->db->escapeString($email);
        $subject = $this->db->escapeString($subject);
        $message = $this->db->escapeString($message);

        $params = array(
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
            'status' => 'unread',
            'created_at' => date('Y-m-d H:i:s')
        );

        if ($this->db->insert('contacts', $params)) {
            $result = $this->db->getResult();
            if (is_array($result) && isset($result[0])) {
                return $result[0]; // Return the contact ID
            }
            return true;
        } else {
            return false;
        }
    }

    // Frontend Functions
    public function getFeaturedSeeds($limit = 8) {
        $limit = (int)$this->db->escapeString($limit);
        $this->db->select('seeds', '*', null, null, 'id DESC', $limit);
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    public function getFeaturedSellers($limit = 4) {
        $limit = (int)$this->db->escapeString($limit);
        $this->db->select('users', '*', null, "role = 'seller'", 'id DESC', $limit);
        $result = $this->db->getResult();
        return is_array($result) ? $result : array();
    }

    // Order Processing Functions
    // Helper function to log order processing errors
    private function logOrderError($message, $data = null) {
        try {
            // Use absolute path for log file
            $logFile = 'C:/xampp/htdocs/food-website-main/order_processing.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] $message";
            if ($data !== null) {
                $logMessage .= " Data: " . print_r($data, true);
            }
            
            // Append log message to file
            file_put_contents($logFile, $logMessage . "\n", FILE_APPEND);
            
            // Also log to PHP error log for debugging
            error_log($logMessage);
            
            return true;
        } catch (Exception $e) {
            // If logging fails, try to write to PHP error log
            error_log("Failed to write to order_processing.log: " . $e->getMessage());
            return false;
        }
    }
    
    public function createOrder($customer_id, $total_amount, $delivery_address, $items, $payment_method = 'cash', $notes = null, $delivery_fee = 0) {
        $this->logOrderError("Starting order creation process", array(
            'customer_id' => $customer_id,
            'total_amount' => $total_amount,
            'payment_method' => $payment_method,
            'items_count' => count($items),
            'delivery_fee' => $delivery_fee
        ));
        
        try {
            $customer_id = $this->db->escapeString($customer_id);
            $total_amount = $this->db->escapeString($total_amount);
            $delivery_address = $this->db->escapeString($delivery_address);
            $payment_method = $this->db->escapeString($payment_method);
            $notes = $notes ? $this->db->escapeString($notes) : null;
            $delivery_fee = $this->db->escapeString($delivery_fee);

            $params = array(
                'customer_id' => $customer_id,
                'total_amount' => $total_amount,
                'delivery_fee' => $delivery_fee,
                'delivery_address' => $delivery_address,
                'order_date' => date('Y-m-d H:i:s'),
                'status' => 'pending',
                'payment_method' => $payment_method,
                'payment_status' => 'pending'
            );
            
            if ($notes) {
                $params['notes'] = $notes;
            }

            $this->logOrderError("Attempting to insert order into database", $params);
            
            if ($this->db->insert('orders', $params)) {
                $result = $this->db->getResult();
                $this->logOrderError("Order insert result", $result);
                
                if (is_array($result) && isset($result[0])) {
                    $order_id = $result[0];
                    $this->logOrderError("Order created successfully with ID: $order_id");
                    
                    // Add order items
                    $this->logOrderError("Adding order items", array('items_count' => count($items)));
                    $item_errors = false;
                    
                    foreach ($items as $item) {
                        $seed_id = $this->db->escapeString($item['seed_id']);
                        $quantity = $this->db->escapeString($item['quantity']);
                        $price = $this->db->escapeString($item['price']);
                        
                        $item_params = array(
                            'order_id' => $order_id,
                            'seed_id' => $seed_id,
                            'quantity' => $quantity,
                            'price' => $price
                        );
                        
                        if (!$this->db->insert('order_items', $item_params)) {
                            $this->logOrderError("Failed to add order item", array(
                                'order_id' => $order_id,
                                'seed_id' => $seed_id,
                                'db_error' => $this->db->getResult()
                            ));
                            $item_errors = true;
                        } else {
                            // Decrease stock quantity
                            $this->db->select('seeds', 'stock_quantity', null, "id = '$seed_id'");
                            $seed_res = $this->db->getResult();
                            if (is_array($seed_res) && isset($seed_res[0]['stock_quantity'])) {
                                $current_stock = intval($seed_res[0]['stock_quantity']);
                                $new_stock = max(0, $current_stock - intval($quantity));
                                
                                $this->db->update('seeds', "id = '$seed_id'", array('stock_quantity' => $new_stock));
                            }
                        }
                    }
                    
                    if ($item_errors) {
                        $this->logOrderError("Some order items failed to be added, but continuing with order");
                    }
                    
                    // Update customer's last order date
                    $this->logOrderError("Updating customer's last order date", array('customer_id' => $customer_id));
                    $update_result = $this->db->update('users', 
                        "id = '$customer_id'",
                        array('last_order_date' => date('Y-m-d H:i:s'))
                    );
                    
                    if (!$update_result) {
                        $this->logOrderError("Failed to update customer's last order date", $this->db->getResult());
                    }
                    
                    return $order_id;
                } else {
                    $this->logOrderError("Order insert succeeded but no order ID returned", $result);
                }
            } else {
                $this->logOrderError("Failed to insert order", $this->db->getResult());
            }
        } catch (Exception $e) {
            $this->logOrderError("Exception in createOrder: " . $e->getMessage());
        }
        
        return false;
    }
    
    // Update order payment status
    public function updateOrderPayment($order_id, $payment_status, $payment_method = null) {
        $this->logOrderError("Updating payment status", array(
            'order_id' => $order_id,
            'payment_status' => $payment_status,
            'payment_method' => $payment_method
        ));
        
        try {
            $order_id = $this->db->escapeString($order_id);
            $payment_status = $this->db->escapeString($payment_status);
            
            $params = array(
                'payment_status' => $payment_status,
                'updated_at' => date('Y-m-d H:i:s')
            );
            
            if ($payment_method) {
                $payment_method = $this->db->escapeString($payment_method);
                $params['payment_method'] = $payment_method;
            }
            
            $this->logOrderError("Executing payment update query", array(
                'order_id' => $order_id,
                'params' => $params
            ));
            
            if ($this->db->update('orders', "id = '$order_id'", $params)) {
                $this->logOrderError("Payment update successful for order ID: $order_id");
                return true;
            } else {
                $this->logOrderError("Payment update failed for order ID: $order_id", $this->db->getResult());
            }
        } catch (Exception $e) {
            $this->logOrderError("Exception during payment update: " . $e->getMessage());
        }
        
        return false;
    }
}
