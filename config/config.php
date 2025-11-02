<?php
/**
 * Application Configuration
 * Mugarura Steel E-Commerce
 */

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS

session_start();

// Set timezone
date_default_timezone_set('Africa/Kigali');

// Enable error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Changed to 0 to prevent HTML output, use logs instead
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../error.log');

// CORS headers (adjust for production) - only set if headers not already sent
if (!headers_sent()) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

// Handle preflight requests - only if headers not already sent
if (!headers_sent() && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// JSON response helper
function sendJSONResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        sendJSONResponse([
            'success' => false,
            'message' => 'Authentication required'
        ], 401);
    }
}

// Require admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        sendJSONResponse([
            'success' => false,
            'message' => 'Admin access required'
        ], 403);
    }
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Generate order number
function generateOrderNumber() {
    return 'ORD-' . strtoupper(uniqid()) . '-' . date('Ymd');
}

