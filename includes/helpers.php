<?php
/**
 * Helper Functions for Municipal Engineering Office System
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Get database connection
 * @return mysqli Database connection object
 */
function getDbConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli("localhost", "root", "", "municipal_engineering");
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
    }
    return $conn;
}

/**
 * Redirect to a URL
 * @param string $url Target URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Set a flash message
 * @param string $key Session key
 * @param string $message Message to store
 */
function setFlashMessage($key, $message) {
    $_SESSION[$key] = $message;
}

/**
 * Get and clear a flash message
 * @param string $key Session key
 * @return string|null Message or null if not set
 */
function getFlashMessage($key) {
    if (isset($_SESSION[$key])) {
        $message = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $message;
    }
    return null;
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user has specific role
 * @param string $role Role to check
 * @return bool True if user has the role
 */
function hasRole($role) {
    return isset($_SESSION['role']) && strtolower(trim($_SESSION['role'])) === strtolower($role);
}

/**
 * Get current user ID
 * @return int|null User ID or null if not logged in
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Sanitize input data
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

/**
 * Format currency amount
 * @param float $amount Amount to format
 * @return string Formatted currency string
 */
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

/**
 * Get current timestamp
 * @return string Current timestamp
 */
function getCurrentTimestamp() {
    return date('Y-m-d H:i:s');
}

/**
 * Check if table column exists
 * @param mysqli $conn Database connection
 * @param string $table Table name
 * @param string $column Column name
 * @return bool True if column exists
 */
function tableColumnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result && $result->num_rows > 0;
}

/**
 * Add column to table if it doesn't exist
 * @param mysqli $conn Database connection
 * @param string $table Table name
 * @param string $column Column definition
 * @return bool True if successful
 */
function addColumnIfNotExists($conn, $table, $column) {
    if (!tableColumnExists($conn, $table, trim(explode(' ', $column)[1]))) {
        return $conn->query("ALTER TABLE $table ADD COLUMN $column");
    }
    return true;
}