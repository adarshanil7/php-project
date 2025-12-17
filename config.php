<?php
/**
 * Database Configuration File
 * PHP Dynamic Form Builder
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dynamic_forms');

// Create Database Connection
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
    }
    
    return $conn;
}

// Helper function to sanitize input
function sanitize($data) {
    $conn = getDBConnection();
    return $conn->real_escape_string(trim($data));
}

// Helper function to execute query
function executeQuery($sql) {
    $conn = getDBConnection();
    return $conn->query($sql);
}

// Helper function to get single row
function fetchSingle($sql) {
    $result = executeQuery($sql);
    return $result ? $result->fetch_assoc() : null;
}

// Helper function to get all rows
function fetchAll($sql) {
    $result = executeQuery($sql);
    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}

// Helper function to get last insert ID
function getLastInsertId() {
    $conn = getDBConnection();
    return $conn->insert_id;
}

// Display success message
function showSuccess($message) {
    return '<div class="alert alert-success">' . htmlspecialchars($message) . '</div>';
}

// Display error message
function showError($message) {
    return '<div class="alert alert-error">' . htmlspecialchars($message) . '</div>';
}

// Simple session-based user (In real application, use proper authentication)
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default user for demo
}

// Base URL
define('BASE_URL', 'http://localhost/Job/');
?>
