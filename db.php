<?php
/**
 * Database Connection Setup (db.php)
 * 
 * Handles MySQL connection using MySQLi with robust auto-detection 
 * for ports (3307 & 3306), passwords, and automatic database/table setup.
 */

// OPTIONAL: If your MySQL root user requires a specific password, enter it here:
$custom_password = ''; // e.g., 'your_mysql_password'

$host = '127.0.0.1';
$user = 'root';

// Connection candidates (ports 3307 & 3306, default passwords)
$ports = [3307, 3306];
$passwords = array_values(array_unique(array_filter([$custom_password, '', 'root', 'admin', 'password', '123456'], function($val) {
    return $val !== null;
})));

$conn = null;
$last_error = '';

foreach ($ports as $port) {
    foreach ($passwords as $pass) {
        // Attempt connection
        $tempConn = @new mysqli($host, $user, $pass, '', $port);
        if (!$tempConn->connect_error) {
            $conn = $tempConn;
            break 2;
        } else {
            $last_error = $tempConn->connect_error;
        }
    }
}

// 1. Check if connection succeeded
if (!$conn) {
    die("<div style='padding: 20px; font-family: sans-serif; color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px;'>
            <h3>Database Connection Error</h3>
            <p>Unable to connect to MySQL server at <strong>{$host}</strong>.</p>
            <p><strong>Details:</strong> " . htmlspecialchars($last_error) . "</p>
            <hr>
            <p><strong>Fixing Password Issues:</strong></p>
            <p>If your MySQL root account requires a password, open <code>C:\xampp\htdocs\employee-onboarding\db.php</code> and set line 9 to your MySQL root password:</p>
            <pre style='background: #fff; padding: 10px; border-radius: 4px;'>\$custom_password = 'your_actual_password';</pre>
         </div>");
}

$dbname = 'employee_onboarding';

// 2. Automatically create database if it doesn't exist
$sqlCreateDB = "CREATE DATABASE IF NOT EXISTS `$dbname` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!$conn->query($sqlCreateDB)) {
    die("Database creation failed: " . $conn->error);
}

// 3. Select database
$conn->select_db($dbname);

// 4. Automatically create onboarding_submissions table if it doesn't exist
$sqlCreateTable = "CREATE TABLE IF NOT EXISTS `onboarding_submissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `bank_account_no` VARCHAR(50) NOT NULL,
    `tax_id` VARCHAR(50) NOT NULL,
    `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (!$conn->query($sqlCreateTable)) {
    die("Table creation failed: " . $conn->error);
}
?>
