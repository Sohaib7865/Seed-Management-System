USE food_website;

-- 1. Users Table (Refactoring customers)
-- Check if table exists before renaming to avoid errors if run multiple times (though MySQL doesn't support IF EXISTS in RENAME directly, we assume base state)
RENAME TABLE customers TO users;

ALTER TABLE users 
ADD COLUMN password VARCHAR(255) NOT NULL AFTER email,
ADD COLUMN role ENUM('buyer', 'seller', 'admin', 'visitor') DEFAULT 'buyer' AFTER password,
ADD COLUMN bio TEXT DEFAULT NULL,
ADD COLUMN image_path VARCHAR(255) DEFAULT NULL,
ADD COLUMN payment_preference ENUM('cash', 'online', 'both') DEFAULT 'both';

-- 2. Seeds Table (Refactoring food_items)
RENAME TABLE food_items TO seeds;

ALTER TABLE seeds 
CHANGE title name VARCHAR(100) NOT NULL,
ADD COLUMN stock_quantity INT DEFAULT 0,
ADD COLUMN expiry_date DATE DEFAULT NULL,
ADD COLUMN quality VARCHAR(50) DEFAULT NULL,
ADD COLUMN seller_id INT DEFAULT NULL,
ADD KEY `seller_id` (`seller_id`);

-- 3. Cleanup Unused Tables
DROP TABLE IF EXISTS chefs;

-- 4. Update Order Items to reference Seeds
ALTER TABLE order_items CHANGE food_item_id seed_id INT(11) NOT NULL;

-- Add delivery_fee to orders
ALTER TABLE orders ADD COLUMN delivery_fee DECIMAL(10,2) DEFAULT 0.00 AFTER total_amount;

-- 5. Inventory Table
CREATE TABLE IF NOT EXISTS `inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `seed_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL, -- Seller
  `quantity_change` int(11) NOT NULL,
  `transaction_type` enum('add','sold','removed','adjustment') NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `seed_id` (`seed_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `inventory_ibfk_1` FOREIGN KEY (`seed_id`) REFERENCES `seeds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Deliveries Table
CREATE TABLE IF NOT EXISTS `deliveries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `delivery_person_id` int(11) DEFAULT NULL,
  `status` enum('pending','picked_up','in_transit','delivered','failed') NOT NULL DEFAULT 'pending',
  `tracking_code` varchar(50) DEFAULT NULL,
  `pickup_date` timestamp NULL DEFAULT NULL,
  `delivery_date` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `delivery_person_id` (`delivery_person_id`),
  CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `deliveries_ibfk_2` FOREIGN KEY (`delivery_person_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','credit_card','debit_card','online_payment') DEFAULT 'cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Add Foreign Key for Seller in Seeds
ALTER TABLE seeds
ADD CONSTRAINT `seeds_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
