<?php
/**
 * Check Authentication Status
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';

sendJSONResponse([
    'success' => true,
    'logged_in' => isLoggedIn(),
    'is_admin' => isAdmin(),
    'user' => isLoggedIn() ? [
        'id' => $_SESSION['user_id'],
        'email' => $_SESSION['user_email'],
        'name' => $_SESSION['user_name'],
        'type' => $_SESSION['user_type']
    ] : null
]);

