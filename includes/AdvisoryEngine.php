<?php
/**
 * Advisory Engine Class
 * Generates personalized agricultural recommendations based on weather and farm data
 */

class AdvisoryEngine {
    private $db;
    private $weatherAPI;
    
    // Crop growth stage models (days since planting)
    private $cropModels = [
        'maize' => [
            'germination' => ['min' => 0, 'max' => 10],
            'vegetative' => ['min' => 10, 'max' => 50],
            'flowering' => ['min' => 50, 'max' => 65],
            'grain_filling' => ['min' => 65, 'max' => 90],
            'maturity' => ['min' => 90, 'max' => 120]
        ],
        'rice' => [
            'nursery' => ['min' => 0, 'max' => 20],
            'tillering' => ['min' => 20, 'max' => 40],
            'panicle_initiation' => ['min' => 40, 'max' => 60],
            'flowering' => ['min' => 60, 'max' => 75],
            'maturity' => ['min' => 75, 'max' => 120]
        ],
        'cassava' => [
            'establishment' => ['min' => 0, 'max' => 30],
            'canopy_development' => ['min' => 30, 'max' => 90],
            'root_bulking' => ['min' => 90, 'max' => 270],
            'maturity' => ['min' => 270, 'max' => 365]
        ],
        'beans' => [
            'germination' => ['min' => 0, 'max' => 10],
            'vegetative' => ['min' => 10, 'max' => 30],
            'flowering' => ['min' => 30, 'max' => 45],
            'pod_filling' => ['min' => 45, 'max' => 55],
            'maturity' => ['min' => 55, 'max' => 70]
        ],
        'wheat' => [
            'germination' => ['min' => 0, 'max' => 10],
            'tillering' => ['min' => 10, 'max' => 30],
            'stem_elongation' => ['min' => 30, 'max' => 50],
            'flowering' => ['min' => 50, 'max' => 65],
            'grain_filling' => ['min' => 65, 'max' => 85],
            'maturity' => ['min' => 85, 'max' => 110]
        ],
        'potatoes' => [
            'sprouting' => ['min' => 0, 'max' => 15],
            'vegetative' => ['min' => 15, 'max' => 45],
            'tuber_initiation' => ['min' => 45, 'max' => 60],
            'tuber_bulking' => ['min' => 60, 'max' => 90],
            'maturity' => ['min' => 90, 'max' => 120]
        ],
        'tomatoes' => [
            'germination' => ['min' => 0, 'max' => 10],
            'vegetative' => ['min' => 10, 'max' => 35],
            'flowering' => ['min' => 35, 'max' => 50],
            'fruit_set' => ['min' => 50, 'max' => 65],
            'fruit_ripening' => ['min' => 65, 'max' => 90],
            'maturity' => ['min' => 90, 'max' => 120]
        ]
    ];
    
    // Pest risk models
    private $pestModels = [
        'fall_armyworm' => [
            'name' => 'Fall Armyworm',
            'conditions' => [
                'temp_min' => 25,
                'temp_max' => 35,
                'humidity_min' => 80,
                'rainfall_max' => 50
            ]
        ],
        'locusts' => [
            'name' => 'Desert Locusts',
            'conditions' => [
                'temp_min' => 30,
                'temp_max' => 40,
                'rainfall_max' => 20,
                'humidity_min' => 60
            ]
        ],
        'aphids' => [
            'name' => 'Aphids',
            'conditions' => [
                'temp_min' => 15,
                'temp_max' => 25,
                'humidity_min' => 70
            ]
        ],
        'late_blight' => [
            'name' => 'Late Blight (Potatoes)',
            'conditions' => [
                'temp_min' => 10,
                'temp_max' => 20,
                'humidity_min' => 90,
                'rainfall_min' => 10
            ]
        ],
        'maize_rust' => [
            'name' => 'Maize Rust',
            'conditions' => [
                'temp_min' => 18,
                'temp_max' => 28,
                'humidity_min' => 85,
                'rainfall_min' => 5
            ]
        ],
        'stem_borer' => [
            'name' => 'Stem Borer',
            'conditions' => [
                'temp_min' => 20,
                'temp_max' => 32,
                'humidity_min' => 75
            ]
        ]
    ];
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->weatherAPI = new WeatherAPI();
    }
    
    /**
     * Calculate crop growth stage
     */
    public function getCropStage($cropType, $plantingDate) {
        if (!isset($this->cropModels[$cropType])) {
            return 'unknown';
        }
        
        $plantingTime = strtotime($plantingDate);
        $daysSincePlanting = floor((time() - $plantingTime) / (60 * 60 * 24));
        
        $model = $this->cropModels[$cropType];
        
        foreach ($model as $stage => $range) {
            if ($daysSincePlanting >= $range['min'] && $daysSincePlanting < $range['max']) {
                return $stage;
            }
        }
        
        return 'maturity'; // Default to maturity if past all stages
    }
    
    /**
     * Generate advisories for a farm
     */
    public function generateAdvisories($farmId) {
        // Get farm data
        $farm = $this->db->fetchOne(
            "SELECT * FROM farms WHERE id = ? AND is_active = 1 AND deleted_at IS NULL",
            [$farmId]
        );
        
        if (!$farm) {
            return false;
        }
        
        // Get current weather
        $currentWeather = $this->weatherAPI->getLatestWeather($farmId);
        if (!$currentWeather) {
            return false;
        }
        
        // Get forecast
        $forecast = $this->weatherAPI->getFarmForecast($farmId, 7);
        
        // Calculate crop stage
        $cropStage = $this->getCropStage($farm['primary_crop'], $farm['planting_date']);
        
        // Generate different types of advisories
        $advisories = [];
        
        // Irrigation advisory
        $irrigationAdvisory = $this->generateIrrigationAdvisory($farm, $currentWeather, $forecast, $cropStage);
        if ($irrigationAdvisory) {
            $advisories[] = $irrigationAdvisory;
        }
        
        // Fertilizer advisory
        $fertilizerAdvisory = $this->generateFertilizerAdvisory($farm, $currentWeather, $forecast, $cropStage);
        if ($fertilizerAdvisory)) {
            $advisories[] = $fertilizerAdvisory;
        }
        
        // Pest advisory
        $pestAdvisory = $this->generatePestAdvisory($farm, $currentWeather, $forecast, $cropStage);
        if ($pestAdvisory) {
            $advisories[] = $pestAdvisory;
        }
        
        // Weather risk advisory
        $weatherAdvisory = $this->generateWeatherRiskAdvisory($farm, $currentWeather, $forecast, $cropStage);
        if ($weatherAdvisory) {
            $advisories[] = $weatherAdvisory;
        }
        
        // Save advisories to database
        foreach ($advisories as $advisory) {
            $this->saveAdvisory($farmId, $advisory);
        }
        
        return $advisories;
    }
    
    /**
     * Generate irrigation advisory
     */
    private function generateIrrigationAdvisory($farm, $currentWeather, $forecast, $cropStage) {
        // Calculate expected rainfall in next 3 days
        $expectedRainfall = 0;
        $forecastCount = 0;
        
        if ($forecast) {
            foreach (array_slice($forecast, 0, 8) as $forecastItem) { // Next 24 hours (8 x 3-hour)
                $expectedRainfall += $forecastItem['rainfall'] ?? 0;
                $forecastCount++;
            }
        }
        
        // Check if irrigation is needed
        $needsIrrigation = false;
        $priority = PRIORITY_LOW;
        $message = '';
        
        // If very low rainfall expected and crop is in critical stage
        if ($expectedRainfall < 5 && in_array($cropStage, ['flowering', 'grain_filling', 'fruit_set'])) {
            $needsIrrigation = true;
            $priority = PRIORITY_CRITICAL;
            $message = "Critical: Very low rainfall expected ({$expectedRainfall}mm) in next 24 hours. Your crop is in {$cropStage} stage which requires adequate water. Irrigate immediately to prevent yield loss.";
        } elseif ($expectedRainfall < 10 && in_array($cropStage, ['vegetative', 'tuber_bulking'])) {
            $needsIrrigation = true;
            $priority = PRIORITY_HIGH;
            $message = "High: Low rainfall expected ({$expectedRainfall}mm) in next 24 hours. Consider irrigation to support crop growth during {$cropStage} stage.";
        } elseif ($expectedRainfall > 30) {
            $needsIrrigation = true;
            $priority = PRIORITY_INFO;
            $message = "Information: Heavy rainfall expected ({$expectedRainfall}mm) in next 24 hours. No irrigation needed. Ensure proper drainage to prevent waterlogging.";
        }
        
        if (!$needsIrrigation) {
            return null;
        }
        
        return [
            'type' => ADVISORY_IRRIGATION,
            'title' => 'Irrigation Advisory',
            'description' => $message,
            'action_required' => $expectedRainfall < 10 ? 'Irrigate your crops' : 'No irrigation needed',
            'priority' => $priority,
            'crop_stage' => $cropStage
        ];
    }
    
    /**
     * Generate fertilizer advisory
     */
    private function generateFertilizerAdvisory($farm, $currentWeather, $forecast, $cropStage) {
        // Check soil nutrient levels
        $needsFertilizer = false;
        $priority = PRIORITY_MEDIUM;
        $message = '';
        $action = '';
        
        // Nitrogen check
        if ($farm['nitrogen_level'] !== null && $farm['nitrogen_level'] < 20) {
            $needsFertilizer = true;
            $priority = PRIORITY_HIGH;
            $message .= "Low nitrogen levels detected ({$farm['nitrogen_level']} mg/kg). ";
            $action .= "Apply nitrogen-rich fertilizer (e.g., urea or CAN). ";
        }
        
        // Phosphorus check
        if ($farm['phosphorus_level'] !== null && $farm['phosphorus_level'] < 15) {
            $needsFertilizer = true;
            $message .= "Low phosphorus levels detected ({$farm['phosphorus_level']} mg/kg). ";
            $action .= "Apply phosphorus fertilizer (e.g., DAP or TSP). ";
        }
        
        // Potassium check
        if ($farm['potassium_level'] !== null && $farm['potassium_level'] < 15) {
            $needsFertilizer = true;
            $message .= "Low potassium levels detected ({$farm['potassium_level']} mg/kg). ";
            $action .= "Apply potassium fertilizer (e.g., MOP). ";
        }
        
        // Stage-specific recommendations
        if (in_array($cropStage, ['vegetative', 'tillering'])) {
            if (!$needsFertilizer) {
                $needsFertilizer = true;
                $priority = PRIORITY_MEDIUM;
                $message = "Your crop is in {$cropStage} stage, which benefits from nitrogen application. ";
                $action = "Consider applying nitrogen fertilizer to support vegetative growth.";
            }
        }
        
        // Check if rain is expected for fertilizer application
        if ($needsFertilizer && $forecast) {
            $rainExpected = false;
            foreach (array_slice($forecast, 0, 8) as $forecastItem) {
                if (($forecastItem['rainfall'] ?? 0) > 5) {
                    $rainExpected = true;
                    break;
                }
            }
            
            if ($rainExpected) {
                $message .= " Rain is expected in next 24 hours - good timing for fertilizer application.";
            } else {
                $message .= " No significant rain expected - irrigate after fertilizer application.";
            }
        }
        
        if (!$needsFertilizer) {
            return null;
        }
        
        return [
            'type' => ADVISORY_FERTILIZER,
            'title' => 'Fertilizer Advisory',
            'description' => trim($message),
            'action_required' => trim($action),
            'priority' => $priority,
            'crop_stage' => $cropStage
        ];
    }
    
    /**
     * Generate pest advisory
     */
    private function generatePestAdvisory($farm, $currentWeather, $forecast, $cropStage) {
        $temp = $currentWeather['temperature'] ?? 0;
        $humidity = $currentWeather['humidity'] ?? 0;
        $rainfall = $currentWeather['rainfall'] ?? 0;
        
        $highRiskPests = [];
        
        foreach ($this->pestModels as $pestKey => $pestModel) {
            $conditions = $pestModel['conditions'];
            $riskLevel = 0;
            
            // Temperature check
            if (isset($conditions['temp_min']) && $temp < $conditions['temp_min']) {
                continue;
            }
            if (isset($conditions['temp_max']) && $temp > $conditions['temp_max']) {
                continue;
            }
            
            // Humidity check
            if (isset($conditions['humidity_min']) && $humidity < $conditions['humidity_min']) {
                continue;
            }
            
            // Rainfall check
            if (isset($conditions['rainfall_max']) && $rainfall > $conditions['rainfall_max']) {
                continue;
            }
            if (isset($conditions['rainfall_min']) && $rainfall < $conditions['rainfall_min']) {
                continue;
            }
            
            // All conditions met - high risk
            $highRiskPests[] = $pestModel['name'];
        }
        
        if (empty($highRiskPests)) {
            return null;
        }
        
        $pestNames = implode(', ', $highRiskPests);
        $priority = count($highRiskPests) > 1 ? PRIORITY_CRITICAL : PRIORITY_HIGH;
        
        return [
            'type' => ADVISORY_PEST,
            'title' => 'Pest Outbreak Warning',
            'description' => "Current weather conditions (Temp: {$temp}°C, Humidity: {$humidity}%) are favorable for {$pestNames}. Monitor your crops closely for signs of infestation.",
            'action_required' => "Inspect crops for pest damage. Consider preventive measures or contact extension officer if infestation detected.",
            'priority' => $priority,
            'crop_stage' => $cropStage
        ];
    }
    
    /**
     * Generate weather risk advisory
     */
    private function generateWeatherRiskAdvisory($farm, $currentWeather, $forecast, $cropStage) {
        $temp = $currentWeather['temperature'] ?? 0;
        $tempMax = $currentWeather['temperature_max'] ?? 0;
        $tempMin = $currentWeather['temperature_min'] ?? 0;
        
        $risks = [];
        
        // Heat stress
        if ($tempMax > 35) {
            $risks[] = "Extreme heat ({$tempMax}°C) may cause heat stress and reduce pollination";
        }
        
        // Frost risk
        if ($tempMin < 5 && in_array($cropStage, ['flowering', 'fruit_set'])) {
            $risks[] = "Frost risk detected. Low temperatures ({$tempMin}°C) can damage flowers and young fruits";
        }
        
        // Wind damage
        if (isset($currentWeather['wind_speed']) && $currentWeather['wind_speed'] > 10) {
            $risks[] = "Strong winds ({$currentWeather['wind_speed']} m/s) may cause lodging or physical damage";
        }
        
        if (empty($risks)) {
            return null;
        }
        
        $message = implode('. ', $risks) . '.';
        $priority = PRIORITY_HIGH;
        
        return [
            'type' => ADVISORY_GENERAL,
            'title' => 'Weather Risk Alert',
            'description' => $message,
            'action_required' => "Take appropriate protective measures. Consider windbreaks, shade nets, or delayed planting if conditions persist.",
            'priority' => $priority,
            'crop_stage' => $cropStage
        ];
    }
    
    /**
     * Save advisory to database
     */
    private function saveAdvisory($farmId, $advisory) {
        // Check if similar advisory already exists in last 24 hours
        $existing = $this->db->fetchOne(
            "SELECT id FROM advisories 
             WHERE farm_id = ? AND advisory_type = ? AND priority = ? 
             AND generated_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)",
            [$farmId, $advisory['type'], $advisory['priority']]
        );
        
        if ($existing) {
            return false; // Skip duplicate advisory
        }
        
        // Get current weather conditions for context
        $weather = $this->weatherAPI->getLatestWeather($farmId);
        $weatherConditions = null;
        if ($weather) {
            $weatherConditions = json_encode([
                'temperature' => $weather['temperature'],
                'humidity' => $weather['humidity'],
                'rainfall' => $weather['rainfall']
            ]);
        }

        // Set expiry based on priority
        $expiryHours = [
            PRIORITY_CRITICAL => 24,
            PRIORITY_HIGH => 48,
            PRIORITY_MEDIUM => 72,
            PRIORITY_LOW => 168
        ];
        $expiryDate = date('Y-m-d H:i:s', strtotime("+{$expiryHours[$advisory['priority']]} hours"));
        
        return $this->db->insert('advisories', [
            'farm_id' => $farmId,
            'advisory_type' => $advisory['type'],
            'crop_stage' => $advisory['crop_stage'],
            'weather_conditions' => $weatherConditions,
            'title' => $advisory['title'],
            'description' => $advisory['description'],
            'action_required' => $advisory['action_required'],
            'priority' => $advisory['priority'],
            'is_read' => 0,
            'expires_at' => $expiryDate
        ]);
    }
    
    /**
     * Generate advisories for all active farms
     */
    public function generateAdvisoriesForAllFarms() {
        $farms = $this->db->fetchAll(
            "SELECT id FROM farms WHERE is_active = 1 AND deleted_at IS NULL"
        );
        
        $results = [];
        
        foreach ($farms as $farm) {
            $advisories = $this->generateAdvisories($farm['id']);
            $results[$farm['id']] = [
                'success' => $advisories !== false,
                'advisory_count' => is_array($advisories) ? count($advisories) : 0
            ];
        }
        
        return $results;
    }
    
    /**
     * Get active advisories for a farm
     */
    public function getFarmAdvisories($farmId, $limit = 20) {
        return $this->db->fetchAll(
            "SELECT * FROM advisories 
             WHERE farm_id = ? 
             AND (expires_at IS NULL OR expires_at > NOW()) 
             ORDER BY 
                CASE priority 
                    WHEN 'critical' THEN 1 
                    WHEN 'high' THEN 2 
                    WHEN 'medium' THEN 3 
                    WHEN 'low' THEN 4 
                END,
                generated_at DESC 
             LIMIT ?",
            [$farmId, $limit]
        );
    }
}
