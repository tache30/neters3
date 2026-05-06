<?php
require_once __DIR__ . '/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create transactions table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS transactions (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    transaction_date DATE NOT NULL,
    type ENUM('expense', 'income') NOT NULL DEFAULT 'expense',
    user_id INT(6) UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    // Check if user_id column exists (for migration)
    $check_col = $conn->query("SHOW COLUMNS FROM transactions LIKE 'user_id'");
    if ($check_col->num_rows == 0) {
        // Add user_id column. Default to 0 or nullable initially if we had existing data, 
        // but for now we'll just add it. Ideally should link to a user.
        // We will assume current single user is ID 1 for migration if needed, but let's just add it.
        $conn->query("ALTER TABLE transactions ADD COLUMN user_id INT(6) UNSIGNED NOT NULL AFTER type");
    }
} else {
    echo "Error creating table: " . $conn->error;
}

// Create users table
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_users) === TRUE) {
    // Check if username column exists (for migration)
    $check_col = $conn->query("SHOW COLUMNS FROM users LIKE 'username'");
    if ($check_col->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN username VARCHAR(100) NOT NULL AFTER id");
    }
} else {
    echo "Error creating users table: " . $conn->error;
}

// Create settings table
$sql_settings = "CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
)";
$conn->query($sql_settings);

// Create wishlist table
$sql_wishlist = "CREATE TABLE IF NOT EXISTS wishlist (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(6) UNSIGNED NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($sql_wishlist)) {
    echo "Error creating wishlist table: " . $conn->error;
}

// Create recurring_payments table
$sql_recurring = "CREATE TABLE IF NOT EXISTS recurring_payments (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(6) UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    frequency ENUM('monthly', 'weekly', 'yearly') NOT NULL DEFAULT 'monthly',
    status ENUM('active', 'paused', 'completed') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_recurring);


// Create exchange_rates table
$sql_rates = "CREATE TABLE IF NOT EXISTS exchange_rates (
    currency_pair VARCHAR(10) PRIMARY KEY,
    rate DECIMAL(10,4) NOT NULL,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($sql_rates);

// Default settings if not exist
$check_settings = $conn->query("SELECT * FROM settings");
if ($check_settings->num_rows == 0) {
    $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('currency', 'USD'), ('language', 'en')");
}

// Helper to get settings
function get_setting($conn, $key) {
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }
    return null;
}

// Helper to get exchange rate with caching
function get_exchange_rate($conn, $from, $to) {
    $pair = strtoupper($from . "_" . $to);
    
    // Check cache (allow 12 hours)
    $stmt = $conn->prepare("SELECT rate, last_updated FROM exchange_rates WHERE currency_pair = ?");
    $stmt->bind_param("s", $pair);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $last_updated = strtotime($row['last_updated']);
        if (time() - $last_updated < 43200) { // 12 hours
            return (float)$row['rate'];
        }
    }
    
    // Fetch from API
    try {
        $url = "https://open.er-api.com/v6/latest/" . strtoupper($from);
        $json = @file_get_contents($url);
        if ($json) {
            $data = json_decode($json, true);
            if (isset($data['rates'][strtoupper($to)])) {
                $rate = $data['rates'][strtoupper($to)];
                
                // Update/Insert into DB
                $stmt = $conn->prepare("INSERT INTO exchange_rates (currency_pair, rate, last_updated) 
                                        VALUES (?, ?, CURRENT_TIMESTAMP) 
                                        ON DUPLICATE KEY UPDATE rate = ?, last_updated = CURRENT_TIMESTAMP");
                $stmt->bind_param("sdd", $pair, $rate, $rate);
                $stmt->execute();
                
                return (float)$rate;
            }
        }
    } catch (Exception $e) {
        // Fallback or ignore
    }
    
    // If API fails, return cached even if old, or fallback
    if (isset($row)) return (float)$row['rate'];
    
    // Hardcoded fallbacks
    if ($pair == 'EUR_RON') return 4.97;
    if ($pair == 'USD_RON') return 4.58;
    return 1.0;
}
?>
