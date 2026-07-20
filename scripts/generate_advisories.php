#!/usr/bin/env php
<?php
/**
 * Advisory Generation Cron Job
 * Generates advisories for all active farms
 * Run this script every 12 hours via cron
 */

// Change to project root
chdir(dirname(__DIR__));

// Load configuration
define('APP_ACCESS', true);
require_once __DIR__ . '/../config/config.php';

// Initialize required classes
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/WeatherAPI.php';
require_once INCLUDES_PATH . '/AdvisoryEngine.php';
require_once INCLUDES_PATH . '/Cache.php';

// Initialize components
$db = Database::getInstance();
$cache = Cache::getInstance();
$weatherAPI = new WeatherAPI();
$advisoryEngine = new AdvisoryEngine();

// Log start
$logFile = LOGS_PATH . '/cron_advisories.log';
$timestamp = date('Y-m-d H:i:s');
$logMessage = "[{$timestamp}] Starting advisory generation for all farms\n";
file_put_contents($logFile, $logMessage, FILE_APPEND);

try {
    // Generate advisories for all farms
    $results = $advisoryEngine->generateAdvisoriesForAllFarms();
    
    // Log results
    $successCount = 0;
    $failureCount = 0;
    $totalAdvisories = 0;
    
    foreach ($results as $farmId => $result) {
        if ($result['success']) {
            $successCount++;
            $totalAdvisories += $result['advisory_count'];
            $logMessage = "[{$timestamp}] Success: Farm ID {$farmId} - Generated {$result['advisory_count']} advisories\n";
        } else {
            $failureCount++;
            $logMessage = "[{$timestamp}] Failed: Farm ID {$farmId}\n";
        }
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
    
    // Summary
    $summary = "[{$timestamp}] Advisory generation complete. Farms processed: {$successCount}, Failed: {$failureCount}, Total advisories: {$totalAdvisories}\n";
    file_put_contents($logFile, $summary, FILE_APPEND);
    
    echo "Advisory generation complete. Farms processed: {$successCount}, Failed: {$failureCount}, Total advisories: {$totalAdvisories}\n";
    
} catch (Exception $e) {
    $errorMessage = "[{$timestamp}] Error: " . $e->getMessage() . "\n";
    file_put_contents($logFile, $errorMessage, FILE_APPEND);
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
