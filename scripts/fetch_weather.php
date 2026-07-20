#!/usr/bin/env php
<?php
/**
 * Weather Fetch Cron Job
 * Fetches weather data for all active farms
 * Run this script every 6 hours via cron
 */

// Change to project root
chdir(dirname(__DIR__));

// Load configuration
define('APP_ACCESS', true);
require_once __DIR__ . '/../config/config.php';

// Initialize required classes
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/WeatherAPI.php';
require_once INCLUDES_PATH . '/Cache.php';

// Initialize components
$db = Database::getInstance();
$cache = Cache::getInstance();
$weatherAPI = new WeatherAPI();

// Log start
$logFile = LOGS_PATH . '/cron_weather.log';
$timestamp = date('Y-m-d H:i:s');
$logMessage = "[{$timestamp}] Starting weather fetch for all farms\n";
file_put_contents($logFile, $logMessage, FILE_APPEND);

try {
    // Fetch weather for all farms
    $results = $weatherAPI->fetchWeatherForAllFarms();
    
    // Log results
    $successCount = 0;
    $failureCount = 0;
    
    foreach ($results as $farmId => $result) {
        if ($result['success']) {
            $successCount++;
            $logMessage = "[{$timestamp}] Success: Farm ID {$farmId}\n";
        } else {
            $failureCount++;
            $logMessage = "[{$timestamp}] Failed: Farm ID {$farmId} - {$result['error']}\n";
        }
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
    
    // Summary
    $summary = "[{$timestamp}] Weather fetch complete. Success: {$successCount}, Failed: {$failureCount}\n";
    file_put_contents($logFile, $summary, FILE_APPEND);
    
    echo "Weather fetch complete. Success: {$successCount}, Failed: {$failureCount}\n";
    
} catch (Exception $e) {
    $errorMessage = "[{$timestamp}] Error: " . $e->getMessage() . "\n";
    file_put_contents($logFile, $errorMessage, FILE_APPEND);
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
