<?php
/**
 * setup.php - Automated Database & Table Creation
 * Anti-Gravity Taxi Booking System
 * 
 * This script auto-creates the database and all required tables.
 * Included by index.php on every page load — safe to run multiple times.
 */

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'antigravity_taxi';

// SMS Provider Selection: 'demo', 'msg91', 'twilio', 'fast2sms', 'firebase'
define('SMS_PROVIDER', 'firebase');

// ─── WhatsApp Admin Notification (Auto-Send via CallMeBot) ───────────────────
// இங்கே உங்கள் WhatsApp number போடுங்க (country code உடன், + உடன்)
// Example: India +91 63822 83246  →  +916382283246
define('ADMIN_WHATSAPP_NUMBER', '916382283246'); // ← உங்கள் number மாற்றவும்

// CallMeBot API Key - FREE WhatsApp API
// Step 1: உங்கள் phone-ல் +34 644 71 81 99 இந்த number-க்கு WhatsApp message அனுப்புங்க:
//         "I allow callmebot to send me messages"
// Step 2: அவர்கள் உங்களுக்கு ஒரு API key reply பண்ணுவார்கள்
// Step 3: அந்த key-ஐ கீழே போடுங்க
define('CALLMEBOT_API_KEY', ''); // ← உங்கள் CallMeBot API key இங்கே போடுங்க

// 1. MSG91 Configuration
define('MSG91_AUTHKEY', '');
define('MSG91_TEMPLATE_ID', '');

// 2. Twilio Configuration
define('TWILIO_SID', '');
define('TWILIO_AUTH_TOKEN', '');
define('TWILIO_FROM_NUMBER', '');

// 3. Fast2SMS Configuration
define('FAST2SMS_API_KEY', '');

// 4. Firebase Configuration
define('FIREBASE_PROJECT_ID', 'taxi-booking-website-9cb12');
define('FIREBASE_API_KEY', 'AIzaSyD1IcyiXLCIp-Q6r-vsFdNm0bWr1V5Jh8k');
define('FIREBASE_AUTH_DOMAIN', 'taxi-booking-website-9cb12.firebaseapp.com');
define('FIREBASE_STORAGE_BUCKET', 'taxi-booking-website-9cb12.firebasestorage.app');
define('FIREBASE_MESSAGING_SENDER_ID', '220723438351');
define('FIREBASE_APP_ID', '1:220723438351:web:bd221f9c1d8837087c947a');


try {
    // Step 1: Connect to MySQL server (no database selected)
    $pdo = new PDO("mysql:host=$DB_HOST", $DB_USER, $DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Step 2: Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$DB_NAME`");

    // Step 3: Create 'users' table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) DEFAULT NULL,
            `phone` VARCHAR(20) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // Step 4: Create 'bookings' table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `bookings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `pickup_location` VARCHAR(255) NOT NULL,
            `drop_location` VARCHAR(255) NOT NULL,
            `anti_grav_level` ENUM('Low', 'Medium', 'High') NOT NULL,
            `booking_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `status` ENUM('Pending', 'Confirmed', 'Completed') DEFAULT 'Pending',
            CONSTRAINT `fk_bookings_users` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:40px;text-align:center;color:#ef4444;'>
        <h2>⚠️ Database Connection Failed</h2>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
        <p style='color:#888;'>Please ensure MySQL is running (XAMPP/WAMP).</p>
    </div>");
}
?>
