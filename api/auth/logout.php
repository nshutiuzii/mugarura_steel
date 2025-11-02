<?php
/**
 * Logout API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';

session_destroy();

sendJSONResponse([
    'success' => true,
    'message' => 'Logged out successfully'
]);

