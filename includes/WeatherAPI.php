<?php
/**
 * Weather API Class
 * Handles integration with OpenWeatherMap API
 */

class WeatherAPI {
    private $apiKey;
    private $apiUrl;
    private $cache;
    
    public function __construct() {
        $this->apiKey = OPENWEATHER_API_KEY;
        $this->apiUrl = OPENWEATHER_API_URL;
        $this->cache = Cache::getInstance();
    }
    
    /**
     * Get current weather for a location
     */
    public function getCurrentWeather($lat, $lng) {
        $cacheKey = "weather_current_{$lat}_{$lng}";
        
        return $this->cache->remember($cacheKey, function() use ($lat, $lng) {
            $url = "{$this->apiUrl}/weather?lat={$lat}&lon={$lng}&appid={$this->apiKey}&units=metric";
            
            $response = $this->makeRequest($url);
            
            if (!$response) {
                return null;
            }
            
            return $this->parseCurrentWeather($response);
        }, CACHE_TTL);
    }
    
    /**
     * Get 7-day forecast for a location
     */
    public function getForecast($lat, $lng) {
        $cacheKey = "weather_forecast_{$lat}_{$lng}";
        
        return $this->cache->remember($cacheKey, function() use ($lat, $lng) {
            $url = "{$this->apiUrl}/forecast?lat={$lat}&lon={$lng}&appid={$this->apiKey}&units=metric";
            
            $response = $this->makeRequest($url);
            
            if (!$response) {
                return null;
            }
            
            return $this->parseForecast($response);
        }, CACHE_TTL);
    }
    
    /**
     * Make HTTP request to API
     */
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            $this->logError("cURL Error: {$error}");
            return null;
        }
        
        if ($httpCode !== 200) {
            $this->logError("HTTP Error: {$httpCode}");
            return null;
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->logError("JSON Error: " . json_last_error_msg());
            return null;
        }
        
        return $data;
    }
    
    /**
     * Parse current weather response
     */
    private function parseCurrentWeather($data) {
        return [
            'temperature' => $data['main']['temp'] ?? null,
            'temperature_min' => $data['main']['temp_min'] ?? null,
            'temperature_max' => $data['main']['temp_max'] ?? null,
            'humidity' => $data['main']['humidity'] ?? null,
            'pressure' => $data['main']['pressure'] ?? null,
            'wind_speed' => $data['wind']['speed'] ?? null,
            'wind_direction' => $data['wind']['deg'] ?? null,
            'rainfall' => isset($data['rain']['1h']) ? $data['rain']['1h'] : 0,
            'cloud_cover' => $data['clouds']['all'] ?? null,
            'weather_description' => $data['weather'][0]['description'] ?? '',
            'weather_icon' => $data['weather'][0]['icon'] ?? '',
            'visibility' => $data['visibility'] ?? null,
            'recorded_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Parse forecast response
     */
    private function parseForecast($data) {
        $forecast = [];
        
        if (isset($data['list'])) {
            foreach ($data['list'] as $item) {
                $forecast[] = [
                    'datetime' => $item['dt'] ?? null,
                    'temperature' => $item['main']['temp'] ?? null,
                    'temperature_min' => $item['main']['temp_min'] ?? null,
                    'temperature_max' => $item['main']['temp_max'] ?? null,
                    'humidity' => $item['main']['humidity'] ?? null,
                    'pressure' => $item['main']['pressure'] ?? null,
                    'wind_speed' => $item['wind']['speed'] ?? null,
                    'rainfall' => isset($item['rain']['3h']) ? $item['rain']['3h'] : 0,
                    'rainfall_probability' => $item['pop'] ?? 0,
                    'cloud_cover' => $item['clouds']['all'] ?? null,
                    'weather_description' => $item['weather'][0]['description'] ?? '',
                    'weather_icon' => $item['weather'][0]['icon'] ?? ''
                ];
            }
        }
        
        return $forecast;
    }
    
    /**
     * Save weather data to database
     */
    public function saveWeatherData($farmId, $weatherData, $forecastData = null) {
        $db = Database::getInstance();
        
        // Save current weather
        $currentWeatherId = $db->insert('weather_data', [
            'farm_id' => $farmId,
            'recorded_at' => $weatherData['recorded_at'],
            'temperature' => $weatherData['temperature'],
            'temperature_min' => $weatherData['temperature_min'],
            'temperature_max' => $weatherData['temperature_max'],
            'humidity' => $weatherData['humidity'],
            'rainfall' => $weatherData['rainfall'],
            'rainfall_probability' => null,
            'wind_speed' => $weatherData['wind_speed'],
            'pressure' => $weatherData['pressure'],
            'cloud_cover' => $weatherData['cloud_cover'],
            'uv_index' => null,
            'soil_moisture' => null,
            'vegetation_index' => null,
            'forecast_data' => $forecastData ? json_encode($forecastData) : null,
            'data_source' => 'openweathermap',
            'is_forecast' => 0
        ]);
        
        // Save forecast data as separate records
        if ($forecastData) {
            foreach ($forecastData as $forecast) {
                $forecastDateTime = date('Y-m-d H:i:s', $forecast['datetime']);
                
                $db->insert('weather_data', [
                    'farm_id' => $farmId,
                    'recorded_at' => $forecastDateTime,
                    'temperature' => $forecast['temperature'],
                    'temperature_min' => $forecast['temperature_min'],
                    'temperature_max' => $forecast['temperature_max'],
                    'humidity' => $forecast['humidity'],
                    'rainfall' => $forecast['rainfall'],
                    'rainfall_probability' => $forecast['rainfall_probability'] * 100,
                    'wind_speed' => $forecast['wind_speed'],
                    'pressure' => $forecast['pressure'],
                    'cloud_cover' => $forecast['cloud_cover'],
                    'uv_index' => null,
                    'soil_moisture' => null,
                    'vegetation_index' => null,
                    'forecast_data' => null,
                    'data_source' => 'openweathermap',
                    'is_forecast' => 1
                ]);
            }
        }
        
        return $currentWeatherId;
    }
    
    /**
     * Fetch weather for all active farms
     */
    public function fetchWeatherForAllFarms() {
        $db = Database::getInstance();
        
        // Get all active farms
        $farms = $db->fetchAll(
            "SELECT id, latitude, longitude FROM farms WHERE is_active = 1 AND deleted_at IS NULL"
        );
        
        $results = [];
        
        foreach ($farms as $farm) {
            $currentWeather = $this->getCurrentWeather($farm['latitude'], $farm['longitude']);
            $forecast = $this->getForecast($farm['latitude'], $farm['longitude']);
            
            if ($currentWeather) {
                $weatherId = $this->saveWeatherData($farm['id'], $currentWeather, $forecast);
                $results[$farm['id']] = [
                    'success' => true,
                    'weather_id' => $weatherId
                ];
            } else {
                $results[$farm['id']] = [
                    'success' => false,
                    'error' => 'Failed to fetch weather data'
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Get latest weather for a farm
     */
    public function getLatestWeather($farmId) {
        $db = Database::getInstance();
        
        return $db->fetchOne(
            "SELECT * FROM weather_data 
             WHERE farm_id = ? AND is_forecast = 0 
             ORDER BY recorded_at DESC 
             LIMIT 1",
            [$farmId]
        );
    }
    
    /**
     * Get forecast for a farm
     */
    public function getFarmForecast($farmId, $days = 7) {
        $db = Database::getInstance();
        
        return $db->fetchAll(
            "SELECT * FROM weather_data 
             WHERE farm_id = ? AND is_forecast = 1 
             ORDER BY recorded_at ASC 
             LIMIT ?",
            [$farmId, $days * 8] // 8 forecasts per day (3-hour intervals)
        );
    }
    
    /**
     * Log error
     */
    private function logError($message) {
        $logFile = LOGS_PATH . '/weather_api.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
}
