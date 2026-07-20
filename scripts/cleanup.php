#!/usr/bin/env php
<?php
/**
 * Cleanup Cron Job
 * Cleans up expired advisories, old logs, and temporary files
 * Run this script daily via cron
 */

// Change to project root
chdir(dirname(__DIR__));

// Load configuration
define('APP_ACCESS', true);
require_once __DIR__ . '/../config/config.php';

// Initialize required classes
require_once INCLUDES_PATH . '/Database.php';

// Initialize components
$db = Database::getInstance();

// Log start
$logFile = LOGS_PATH . '/cron_cleanup.log';
$timestamp = date('Y-m-d H:i:s');
$logMessage = "[{$timestamp}] Starting cleanup process\n";
file_put_contents($logFile, $logMessage, FILE_APPEND);

try {
    // Archive expired advisories (older than 30 days)
    $archivedAdvisories = $db->query(
        "UPDATE advisories SET deleted_at = NOW() 
         WHERE expires_at < NOW() 
         AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
         AND deleted_at IS NULL"
    );
    
    $logMessage = "[{$timestamp}] Archived expired advisories\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    // Clean up old rate limit files (older than 1 day)
    $rateLimitFiles = glob(LOGS_PATH . '/ratelimit_*.json');
    $cleanedFiles = 0;
    
    foreach ($rateLimitFiles as $file) {
        if (filemtime($file) < strtotime('-1 day')) {
            unlink($file);
            $cleanedFiles++;
        }
    }
    
    $logMessage = "[{$timestamp}] Cleaned {$cleanedFiles} old rate limit files\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    // Clean up old cache files (older than TTL)
    $cacheFiles = glob(LOGS_PATH . '/cache/*.cache');
    $cleanedCache = 0;
    
    foreach ($cacheFiles as $file) {
        if (filemtime($file) < strtotime('-' . CACHE_TTL . ' seconds')) {
            unlink($file);
            $cleanedCache++;
        }
    }
    
    $logMessage = "[{$timestamp}] Cleaned {$cleanedCache} old cache files\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    // Summary
    $summary = "[{$timestamp}] Cleanup process complete\n";
    file_put_contents($logFile, $summary, FILE_APPEND);
    
    echo "Cleanup process complete\n";
    
} catch (Exception $e) {
    $errorMessage = "[{$timestamp}] Error: " . $e->getMessage() . "\n";
    file_put_contents($logFile, $errorMessage, FILE_APPEND);
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
