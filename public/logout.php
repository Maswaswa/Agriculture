<?php
define('APP_ACCESS', true);
require_once __DIR__ . '/../config/config.php';

$session = new Session();

// Logout user
$session->logout();

// Redirect to home page
header('Location: ' . APP_URL . '/public/index.php');
exit;
