<?php
/**
 * Header Template
 * Includes security headers, meta tags, and navigation
 */

define('APP_ACCESS', true);
require_once __DIR__ . '/../config/config.php';

// Set security headers
Security::setSecurityHeaders();

// Initialize session
$session = new Session();
$db = Database::getInstance();
$cache = Cache::getInstance();

// Check if user is logged in
$isLoggedIn = $session->isLoggedIn();
$userRole = $session->getUserRole();
$userData = $session->get('user_data');

// Generate CSRF token
$csrfToken = Security::generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Climate-Smart Agriculture Advisory System - Helping farmers make better decisions with personalized weather-based recommendations">
    <meta name="keywords" content="agriculture, climate, weather, farming, advisory, smart farming">
    <meta name="author" content="Climate-Smart Agriculture">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo ASSETS_URL; ?>/images/favicon.ico">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a href="<?php echo APP_URL; ?>/public/index.php" class="navbar-brand">
                    🌱 <?php echo APP_NAME; ?>
                </a>
                
                <ul class="navbar-nav">
                    <?php if ($isLoggedIn): ?>
                        <li><a href="<?php echo APP_URL; ?>/public/dashboard.php" class="nav-link">Dashboard</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/farms.php" class="nav-link">My Farms</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/advisories.php" class="nav-link">Advisories</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/community.php" class="nav-link">Community</a></li>
                        <?php if ($session->isAdmin() || $session->hasRole(ROLE_EXTENSION_OFFICER)): ?>
                            <li><a href="<?php echo APP_URL; ?>/public/admin.php" class="nav-link">Admin</a></li>
                        <?php endif; ?>
                        <li><a href="<?php echo APP_URL; ?>/public/profile.php" class="nav-link">Profile</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/logout.php" class="nav-link">Logout</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo APP_URL; ?>/public/index.php" class="nav-link">Home</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/about.php" class="nav-link">About</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/login.php" class="nav-link">Login</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/register.php" class="nav-link">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Flash Messages -->
    <?php if ($session->has('flash_success')): ?>
        <div class="alert alert-success">
            <div class="container">
                <?php echo htmlspecialchars($session->getFlash('success')); ?>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($session->has('flash_error')): ?>
        <div class="alert alert-danger">
            <div class="container">
                <?php echo htmlspecialchars($session->getFlash('error')); ?>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($session->has('flash_warning')): ?>
        <div class="alert alert-warning">
            <div class="container">
                <?php echo htmlspecialchars($session->getFlash('warning')); ?>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($session->has('flash_info')): ?>
        <div class="alert alert-info">
            <div class="container">
                <?php echo htmlspecialchars($session->getFlash('info')); ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Main Content -->
    <main>
