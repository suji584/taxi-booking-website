<?php
/**
 * admin/includes/db.php - Database initialization for Admin Panel
 */

// Include main setup.php to inherit config and base tables
require_once dirname(__DIR__, 2) . '/setup.php';

// Now $pdo is available and connected to the database.
// Let's create administrative tables if they don't exist.
try {
    // 1. admin_users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(50) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `role` ENUM('Superadmin', 'Manager') DEFAULT 'Superadmin',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // Seed default admin if none exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM `admin_users`");
    if ($stmt->fetchColumn() == 0) {
        $defaultHash = password_hash('admin123', PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO `admin_users` (username, password_hash, email, role) VALUES ('admin', :hash, 'admin@antigravitytaxi.com', 'Superadmin')");
        $ins->execute(['hash' => $defaultHash]);
    }

    // 2. drivers
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `drivers` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `phone` VARCHAR(20) DEFAULT NULL,
            `status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
            `kyc_status` ENUM('Pending', 'Verified', 'Rejected') DEFAULT 'Pending',
            `online_status` ENUM('Online', 'Offline') DEFAULT 'Offline',
            `rating` DECIMAL(3,2) DEFAULT 5.00,
            `earnings` DECIMAL(10,2) DEFAULT 0.00,
            `vehicle_type` VARCHAR(50) DEFAULT NULL,
            `vehicle_number` VARCHAR(50) DEFAULT NULL,
            `is_blocked` TINYINT(1) DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // 3. driver_documents
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `driver_documents` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `driver_id` INT NOT NULL,
            `doc_type` VARCHAR(50) NOT NULL,
            `file_path` VARCHAR(255) NOT NULL,
            `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_driver_docs` FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // 4. vehicles
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `vehicles` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `category` VARCHAR(50) NOT NULL UNIQUE,
            `name` VARCHAR(100) NOT NULL,
            `description` TEXT,
            `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // Seed default vehicle types
    $vCount = $pdo->query("SELECT COUNT(*) FROM `vehicles`")->fetchColumn();
    if ($vCount == 0) {
        $pdo->exec("
            INSERT INTO `vehicles` (category, name, description, status) VALUES 
            ('Mini', 'Hover Mini', 'Compact 2-seater gravity pod for quick transits.', 'Active'),
            ('Sedan', 'Hover Cruiser', 'Comfortable 4-seater executive hovercar.', 'Active'),
            ('SUV', 'Grand Hover SUV', 'Heavy-duty 6-seater anti-gravity vehicle with extra storage.', 'Active')
        ");
    }

    // 5. Alter bookings table to extend functionality (adding driver_id, fare, etc.)
    // Check if columns exist first to prevent syntax errors
    $columns = $pdo->query("DESCRIBE `bookings`")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('driver_id', $columns)) {
        $pdo->exec("ALTER TABLE `bookings` ADD COLUMN `driver_id` INT DEFAULT NULL");
        // Add foreign key constraint safely
        $pdo->exec("ALTER TABLE `bookings` ADD CONSTRAINT `fk_bookings_drivers` FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE SET NULL");
    }
    if (!in_array('distance', $columns)) {
        $pdo->exec("ALTER TABLE `bookings` ADD COLUMN `distance` DECIMAL(10,2) DEFAULT NULL");
    }
    if (!in_array('fare', $columns)) {
        $pdo->exec("ALTER TABLE `bookings` ADD COLUMN `fare` DECIMAL(10,2) DEFAULT NULL");
    }
    if (!in_array('duration', $columns)) {
        $pdo->exec("ALTER TABLE `bookings` ADD COLUMN `duration` INT DEFAULT NULL");
    }
    if (!in_array('payment_method', $columns)) {
        $pdo->exec("ALTER TABLE `bookings` ADD COLUMN `payment_method` ENUM('Cash', 'Online') DEFAULT 'Cash'");
    }
    if (!in_array('payment_status', $columns)) {
        $pdo->exec("ALTER TABLE `bookings` ADD COLUMN `payment_status` ENUM('Pending', 'Paid', 'Refunded') DEFAULT 'Pending'");
    }
    
    // Modify status column in bookings to support Cancelled
    $pdo->exec("ALTER TABLE `bookings` MODIFY COLUMN `status` ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled') DEFAULT 'Pending'");

    // 6. payments
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `payments` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `booking_id` INT NOT NULL,
            `amount` DECIMAL(10,2) NOT NULL,
            `payment_method` ENUM('Cash', 'Online') DEFAULT 'Cash',
            `transaction_id` VARCHAR(100) DEFAULT NULL,
            `status` ENUM('Pending', 'Completed', 'Refunded') DEFAULT 'Pending',
            `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_payments_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // 7. coupons
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `coupons` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `code` VARCHAR(50) NOT NULL UNIQUE,
            `discount_percent` DECIMAL(5,2) NOT NULL,
            `expiry_date` DATE NOT NULL,
            `usage_limit` INT NOT NULL DEFAULT 100,
            `usage_count` INT NOT NULL DEFAULT 0,
            `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // 8. coupon_usage
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `coupon_usage` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `coupon_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `used_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_coupon_usage_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_coupon_usage_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // 9. reviews
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `reviews` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `booking_id` INT NOT NULL,
            `rating` INT NOT NULL,
            `review_text` TEXT,
            `user_id` INT NOT NULL,
            `driver_id` INT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_reviews_bookings` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_reviews_users` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_reviews_drivers` FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // 10. notifications
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `message` TEXT NOT NULL,
            `audience` ENUM('All', 'Users', 'Drivers') DEFAULT 'All',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // 11. pricing_config
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `pricing_config` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `vehicle_category` VARCHAR(50) NOT NULL UNIQUE,
            `base_fare` DECIMAL(10,2) NOT NULL DEFAULT 50.00,
            `per_km` DECIMAL(10,2) NOT NULL DEFAULT 15.00,
            `per_min` DECIMAL(10,2) NOT NULL DEFAULT 2.00,
            `surge_multiplier` DECIMAL(3,2) NOT NULL DEFAULT 1.00,
            `peak_hours` VARCHAR(100) DEFAULT '17:00-20:00',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // Seed default pricing configs
    $pCount = $pdo->query("SELECT COUNT(*) FROM `pricing_config`")->fetchColumn();
    if ($pCount == 0) {
        $pdo->exec("
            INSERT INTO `pricing_config` (vehicle_category, base_fare, per_km, per_min, surge_multiplier, peak_hours) VALUES 
            ('Mini', 40.00, 12.00, 1.50, 1.00, '08:00-10:00,17:00-20:00'),
            ('Sedan', 60.00, 18.00, 2.00, 1.00, '08:00-10:00,17:00-20:00'),
            ('SUV', 100.00, 25.00, 3.00, 1.00, '08:00-10:00,17:00-20:00')
        ");
    }

    // 12. admin_settings
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `setting_key` VARCHAR(100) NOT NULL UNIQUE,
            `setting_value` TEXT DEFAULT NULL
        ) ENGINE=InnoDB;
    ");

    // Seed default settings
    $sCount = $pdo->query("SELECT COUNT(*) FROM `admin_settings`")->fetchColumn();
    if ($sCount == 0) {
        $pdo->exec("
            INSERT INTO `admin_settings` (setting_key, setting_value) VALUES 
            ('site_name', 'AntiGravity Taxi'),
            ('contact_email', 'support@antigravitytaxi.com'),
            ('admin_commission', '15'),
            ('default_surge', '1.0')
        ");
    }

    // 13. admin_activity_logs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `admin_id` INT NOT NULL,
            `action` VARCHAR(255) NOT NULL,
            `details` TEXT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // Seed mock drivers if empty
    $dCount = $pdo->query("SELECT COUNT(*) FROM `drivers`")->fetchColumn();
    if ($dCount == 0) {
        // Seed 5 drivers
        $pdo->exec("
            INSERT INTO `drivers` (name, email, phone, status, kyc_status, online_status, rating, earnings, vehicle_type, vehicle_number) VALUES 
            ('Ramesh Kumar', 'ramesh@gmail.com', '9876543210', 'Approved', 'Verified', 'Online', 4.80, 4500.00, 'Sedan', 'TN-01-AB-1234'),
            ('Suresh Mani', 'suresh@gmail.com', '9876543211', 'Approved', 'Verified', 'Online', 4.50, 3200.00, 'Mini', 'TN-02-CD-5678'),
            ('Vijay Raj', 'vijay@gmail.com', '9876543212', 'Approved', 'Verified', 'Online', 4.90, 8900.00, 'SUV', 'TN-09-EF-9012'),
            ('Anand Sundar', 'anand@gmail.com', '9876543213', 'Pending', 'Pending', 'Offline', 5.00, 0.00, 'Sedan', 'TN-07-GH-3456'),
            ('Karthik Raja', 'karthik@gmail.com', '9876543214', 'Approved', 'Verified', 'Online', 4.20, 1500.00, 'Mini', 'TN-10-JK-7890')
        ");
        
        // Seed a default customer if empty
        $uCount = $pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
        if ($uCount == 0) {
            $pdo->exec("
                INSERT INTO `users` (name, email, phone) VALUES 
                ('Amit Patel', 'amit@gmail.com', '919000000001'),
                ('Deepa Selvam', 'deepa@gmail.com', '919000000002'),
                ('John Doe', 'john@gmail.com', '919000000003'),
                ('Priya Dharshini', 'priya@gmail.com', '919000000004'),
                ('Ganesh Iyer', 'ganesh@gmail.com', '919000000005')
            ");
        }

        // Get driver IDs and user IDs for mapping bookings
        $drivers = $pdo->query("SELECT id FROM drivers")->fetchAll(PDO::FETCH_COLUMN);
        $users = $pdo->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN);

        if (count($users) >= 3 && count($drivers) >= 3) {
            // Seed mock bookings/rides spanning the last few days
            $stmt = $pdo->prepare("
                INSERT INTO `bookings` (user_id, driver_id, pickup_location, drop_location, anti_grav_level, booking_date, status, distance, fare, duration, payment_method, payment_status) VALUES 
                (:uid1, :did1, 'Chennai Central Station', 'T-Nagar Shopping Mall', 'Medium', DATE_SUB(NOW(), INTERVAL 5 DAY), 'Completed', 8.5, 210.00, 22, 'Cash', 'Paid'),
                (:uid2, :did2, 'Guindy National Park', 'Adyar Signal', 'Low', DATE_SUB(NOW(), INTERVAL 4 DAY), 'Completed', 6.2, 115.00, 15, 'Online', 'Paid'),
                (:uid3, :did3, 'Velachery Flyover', 'OMR IT Park', 'High', DATE_SUB(NOW(), INTERVAL 3 DAY), 'Completed', 12.4, 410.00, 30, 'Online', 'Paid'),
                (:uid1, :did2, 'Koyambedu Bus Stand', 'Marina Beach', 'Medium', DATE_SUB(NOW(), INTERVAL 2 DAY), 'Completed', 14.2, 310.00, 35, 'Cash', 'Paid'),
                (:uid2, :did1, 'Adyar Signal', 'Chennai Airport', 'High', DATE_SUB(NOW(), INTERVAL 1 DAY), 'Completed', 11.0, 375.00, 25, 'Online', 'Paid'),
                (:uid3, :did3, 'Nungambakkam High Road', 'Guindy National Park', 'Medium', NOW(), 'Pending', 7.8, 195.00, 18, 'Cash', 'Pending'),
                (:uid1, :did1, 'T-Nagar Shopping Mall', 'Velachery Flyover', 'Low', DATE_SUB(NOW(), INTERVAL 12 HOUR), 'Cancelled', 10.5, 0.00, 0, 'Cash', 'Pending'),
                (:uid2, :did2, 'Marina Beach', 'Koyambedu Bus Stand', 'Medium', DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Confirmed', 14.2, 310.00, 35, 'Online', 'Pending')
            ");
            $stmt->execute([
                'uid1' => $users[0],
                'uid2' => $users[1],
                'uid3' => $users[2],
                'did1' => $drivers[0],
                'did2' => $drivers[1],
                'did3' => $drivers[2]
            ]);

            // Seed some payments and reviews
            $bookings = $pdo->query("SELECT id, fare, payment_method, payment_status FROM bookings WHERE status='Completed'")->fetchAll();
            foreach ($bookings as $b) {
                $payStmt = $pdo->prepare("INSERT INTO `payments` (booking_id, amount, payment_method, transaction_id, status) VALUES (:bid, :amount, :method, :tx, 'Completed')");
                $payStmt->execute([
                    'bid' => $b['id'],
                    'amount' => $b['fare'],
                    'method' => $b['payment_method'],
                    'tx' => 'TXN-' . rand(100000, 999999)
                ]);
            }
        }
    }

} catch (PDOException $e) {
    die("Database migration/initialization error: " . $e->getMessage());
}
