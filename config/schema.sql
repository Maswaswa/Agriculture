-- Climate-Smart Agriculture Advisory System
-- Complete Database Schema
-- MySQL/MariaDB

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Create database
CREATE DATABASE IF NOT EXISTS `climate_smart_agriculture` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `climate_smart_agriculture`;

-- --------------------------------------------------------

-- Table: users
-- Stores all user account information
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('farmer', 'extension_officer', 'admin', 'cooperative_admin', 'agribusiness', 'researcher') NOT NULL DEFAULT 'farmer',
    `language` VARCHAR(10) NOT NULL DEFAULT 'en',
    `profile_photo` VARCHAR(255) DEFAULT NULL,
    `verification_token` VARCHAR(64) DEFAULT NULL,
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_email` (`email`),
    UNIQUE KEY `idx_phone` (`phone`),
    KEY `idx_role` (`role`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: user_sessions
-- Tracks user sessions for security
CREATE TABLE `user_sessions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `session_id` VARCHAR(128) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `last_activity` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_session_id` (`session_id`),
    KEY `idx_last_activity` (`last_activity`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: farms
-- Stores farm information
CREATE TABLE `farms` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `farm_name` VARCHAR(255) NOT NULL,
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `altitude` DECIMAL(8, 2) DEFAULT NULL,
    `primary_crop` VARCHAR(100) NOT NULL,
    `crop_variety` VARCHAR(100) DEFAULT NULL,
    `planting_date` DATE NOT NULL,
    `soil_type` VARCHAR(100) DEFAULT NULL,
    `soil_ph` DECIMAL(3, 1) DEFAULT NULL,
    `nitrogen_level` DECIMAL(5, 2) DEFAULT NULL,
    `phosphorus_level` DECIMAL(5, 2) DEFAULT NULL,
    `potassium_level` DECIMAL(5, 2) DEFAULT NULL,
    `irrigation_method` VARCHAR(100) DEFAULT NULL,
    `farm_size` DECIMAL(10, 2) NOT NULL,
    `size_unit` ENUM('hectares', 'acres') NOT NULL DEFAULT 'hectares',
    `farm_photo` VARCHAR(255) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_primary_crop` (`primary_crop`),
    KEY `idx_planting_date` (`planting_date`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_coordinates` (`latitude`, `longitude`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: farm_crops
-- For intercropping or multiple fields
CREATE TABLE `farm_crops` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` INT UNSIGNED NOT NULL,
    `crop_type` VARCHAR(100) NOT NULL,
    `crop_variety` VARCHAR(100) DEFAULT NULL,
    `planting_date` DATE NOT NULL,
    `area_planted` DECIMAL(10, 2) DEFAULT NULL,
    `estimated_yield` DECIMAL(10, 2) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_farm_id` (`farm_id`),
    KEY `idx_crop_type` (`crop_type`),
    KEY `idx_planting_date` (`planting_date`),
    FOREIGN KEY (`farm_id`) REFERENCES `farms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: crop_varieties
-- Stores crop variety characteristics
CREATE TABLE `crop_varieties` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `crop_type` VARCHAR(100) NOT NULL,
    `variety_name` VARCHAR(100) NOT NULL,
    `maturity_days` INT UNSIGNED NOT NULL,
    `water_requirement` ENUM('low', 'medium', 'high') NOT NULL,
    `temperature_tolerance_min` DECIMAL(5, 2) DEFAULT NULL,
    `temperature_tolerance_max` DECIMAL(5, 2) DEFAULT NULL,
    `drought_resistance` ENUM('low', 'medium', 'high') DEFAULT 'medium',
    `pest_resistance` TEXT DEFAULT NULL,
    `disease_resistance` TEXT DEFAULT NULL,
    `optimal_ph_min` DECIMAL(3, 1) DEFAULT NULL,
    `optimal_ph_max` DECIMAL(3, 1) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_crop_type` (`crop_type`),
    KEY `idx_variety_name` (`variety_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: weather_data
-- Stores weather information for each farm
CREATE TABLE `weather_data` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` INT UNSIGNED NOT NULL,
    `recorded_at` DATETIME NOT NULL,
    `temperature` DECIMAL(5, 2) DEFAULT NULL,
    `temperature_min` DECIMAL(5, 2) DEFAULT NULL,
    `temperature_max` DECIMAL(5, 2) DEFAULT NULL,
    `humidity` DECIMAL(5, 2) DEFAULT NULL,
    `rainfall` DECIMAL(5, 2) DEFAULT NULL,
    `rainfall_probability` DECIMAL(5, 2) DEFAULT NULL,
    `wind_speed` DECIMAL(5, 2) DEFAULT NULL,
    `pressure` DECIMAL(7, 2) DEFAULT NULL,
    `cloud_cover` DECIMAL(5, 2) DEFAULT NULL,
    `uv_index` DECIMAL(3, 1) DEFAULT NULL,
    `soil_moisture` DECIMAL(5, 2) DEFAULT NULL,
    `vegetation_index` DECIMAL(5, 4) DEFAULT NULL,
    `forecast_data` JSON DEFAULT NULL,
    `data_source` VARCHAR(50) DEFAULT 'openweathermap',
    `is_forecast` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_farm_id` (`farm_id`),
    KEY `idx_recorded_at` (`recorded_at`),
    KEY `idx_is_forecast` (`is_forecast`),
    KEY `idx_farm_recorded` (`farm_id`, `recorded_at`),
    FOREIGN KEY (`farm_id`) REFERENCES `farms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: advisory_rules
-- Stores editable advisory rules
CREATE TABLE `advisory_rules` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rule_name` VARCHAR(255) NOT NULL,
    `rule_type` ENUM('irrigation', 'fertilizer', 'pest', 'planting', 'harvest', 'general') NOT NULL,
    `crop_type` VARCHAR(100) DEFAULT NULL,
    `growth_stage` VARCHAR(50) DEFAULT NULL,
    `conditions` JSON NOT NULL,
    `actions` JSON NOT NULL,
    `priority` ENUM('critical', 'high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rule_type` (`rule_type`),
    KEY `idx_crop_type` (`crop_type`),
    KEY `idx_growth_stage` (`growth_stage`),
    KEY `idx_is_active` (`is_active`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: advisories
-- Stores generated recommendations
CREATE TABLE `advisories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` INT UNSIGNED NOT NULL,
    `generated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `advisory_type` ENUM('irrigation', 'fertilizer', 'pest', 'planting', 'harvest', 'general') NOT NULL,
    `crop_stage` VARCHAR(50) DEFAULT NULL,
    `weather_conditions` JSON DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `action_required` TEXT NOT NULL,
    `priority` ENUM('critical', 'high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    `is_followed` TINYINT(1) DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `rating` TINYINT UNSIGNED DEFAULT NULL,
    `feedback` TEXT DEFAULT NULL,
    `expires_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_farm_id` (`farm_id`),
    KEY `idx_advisory_type` (`advisory_type`),
    KEY `idx_priority` (`priority`),
    KEY `idx_is_read` (`is_read`),
    KEY `idx_generated_at` (`generated_at`),
    KEY `idx_expires_at` (`expires_at`),
    KEY `idx_farm_priority` (`farm_id`, `priority`, `is_read`),
    FOREIGN KEY (`farm_id`) REFERENCES `farms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: notification_queue
-- Queue for processing notifications
CREATE TABLE `notification_queue` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `advisory_id` INT UNSIGNED DEFAULT NULL,
    `channel` ENUM('email', 'app', 'push') NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `priority` ENUM('critical', 'high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    `status` ENUM('pending', 'processing', 'sent', 'delivered', 'failed') NOT NULL DEFAULT 'pending',
    `retry_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `max_retries` INT UNSIGNED NOT NULL DEFAULT 3,
    `error_message` TEXT DEFAULT NULL,
    `scheduled_at` DATETIME DEFAULT NULL,
    `sent_at` DATETIME DEFAULT NULL,
    `delivered_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_status` (`status`),
    KEY `idx_channel` (`channel`),
    KEY `idx_priority` (`priority`),
    KEY `idx_scheduled_at` (`scheduled_at`),
    KEY `idx_status_priority` (`status`, `priority`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`advisory_id`) REFERENCES `advisories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: notifications
-- Stores notification history
CREATE TABLE `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `advisory_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `priority` ENUM('critical', 'high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    `channel` ENUM('email', 'app', 'push') NOT NULL,
    `is_sent` TINYINT(1) NOT NULL DEFAULT 0,
    `is_delivered` TINYINT(1) NOT NULL DEFAULT 0,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `sent_at` DATETIME DEFAULT NULL,
    `delivered_at` DATETIME DEFAULT NULL,
    `read_at` DATETIME DEFAULT NULL,
    `external_id` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_advisory_id` (`advisory_id`),
    KEY `idx_is_read` (`is_read`),
    KEY `idx_sent_at` (`sent_at`),
    KEY `idx_user_read` (`user_id`, `is_read`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`advisory_id`) REFERENCES `advisories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: notification_preferences
-- Stores user notification preferences
CREATE TABLE `notification_preferences` (
    `user_id` INT UNSIGNED NOT NULL,
    `email_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `app_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `push_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `priority_settings` JSON DEFAULT NULL,
    `quiet_hours_start` TIME DEFAULT NULL,
    `quiet_hours_end` TIME DEFAULT NULL,
    `frequency` ENUM('realtime', 'daily', 'weekly') NOT NULL DEFAULT 'realtime',
    `preferred_language` VARCHAR(10) NOT NULL DEFAULT 'en',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: forum_topics
-- Stores forum discussion topics
CREATE TABLE `forum_topics` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `category` VARCHAR(100) DEFAULT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `is_closed` TINYINT(1) NOT NULL DEFAULT 0,
    `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `reply_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_category` (`category`),
    KEY `idx_created_at` (`created_at`),
    KEY `idx_is_pinned` (`is_pinned`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: forum_replies
-- Stores forum topic replies
CREATE TABLE `forum_replies` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `topic_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    `is_solution` TINYINT(1) NOT NULL DEFAULT 0,
    `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_topic_id` (`topic_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_created_at` (`created_at`),
    FOREIGN KEY (`topic_id`) REFERENCES `forum_topics`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: knowledge_base
-- Stores educational articles
CREATE TABLE `knowledge_base` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `category` VARCHAR(100) DEFAULT NULL,
    `tags` VARCHAR(255) DEFAULT NULL,
    `featured_image` VARCHAR(255) DEFAULT NULL,
    `is_published` TINYINT(1) NOT NULL DEFAULT 0,
    `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_category` (`category`),
    KEY `idx_is_published` (`is_published`),
    KEY `idx_created_at` (`created_at`),
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: market_prices
-- Stores commodity prices from local markets
CREATE TABLE `market_prices` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `commodity` VARCHAR(100) NOT NULL,
    `market_name` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `price_unit` VARCHAR(50) NOT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
    `recorded_at` DATETIME NOT NULL,
    `data_source` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_commodity` (`commodity`),
    KEY `idx_market_name` (`market_name`),
    KEY `idx_recorded_at` (`recorded_at`),
    KEY `idx_commodity_date` (`commodity`, `recorded_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: insurance_enrollments
-- Stores farmer insurance policies
CREATE TABLE `insurance_enrollments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` INT UNSIGNED NOT NULL,
    `policy_type` VARCHAR(100) NOT NULL,
    `premium_paid` DECIMAL(10, 2) NOT NULL,
    `coverage_amount` DECIMAL(10, 2) NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('active', 'expired', 'claimed') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_farm_id` (`farm_id`),
    KEY `idx_status` (`status`),
    KEY `idx_end_date` (`end_date`),
    FOREIGN KEY (`farm_id`) REFERENCES `farms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: audit_logs
-- Tracks all system activities
CREATE TABLE `audit_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(100) DEFAULT NULL,
    `entity_id` INT UNSIGNED DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `details` JSON DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_action` (`action`),
    KEY `idx_entity_type` (`entity_type`),
    KEY `idx_created_at` (`created_at`),
    KEY `idx_user_action` (`user_id`, `action`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: system_settings
-- Stores system configuration
CREATE TABLE `system_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT NOT NULL,
    `setting_type` ENUM('string', 'integer', 'boolean', 'json') NOT NULL DEFAULT 'string',
    `description` TEXT DEFAULT NULL,
    `updated_by` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_setting_key` (`setting_key`),
    FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Insert default system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('site_name', 'Climate-Smart Agriculture Advisory System', 'string', 'Site name'),
('maintenance_mode', '0', 'boolean', 'Maintenance mode flag'),
('registration_enabled', '1', 'boolean', 'Allow new user registration'),
('email_verification_required', '0', 'boolean', 'Require email verification'),
('default_language', 'en', 'string', 'Default application language'),
('advisory_generation_interval', '12', 'integer', 'Hours between advisory generation'),
('weather_fetch_interval', '6', 'integer', 'Hours between weather data fetch');

COMMIT;
