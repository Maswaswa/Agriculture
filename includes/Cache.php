<?php
/**
 * Cache Class
 * Handles caching with file-based or Redis backend
 */

class Cache {
    private static $instance = null;
    private $driver;
    
    private function __construct() {
        $this->driver = CACHE_DRIVER;
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get cached value
     */
    public function get($key, $default = null) {
        if ($this->driver === 'redis') {
            return $this->getRedis($key, $default);
        }
        return $this->getFile($key, $default);
    }
    
    /**
     * Set cached value
     */
    public function set($key, $value, $ttl = null) {
        if ($ttl === null) {
            $ttl = CACHE_TTL;
        }
        
        if ($this->driver === 'redis') {
            return $this->setRedis($key, $value, $ttl);
        }
        return $this->setFile($key, $value, $ttl);
    }
    
    /**
     * Delete cached value
     */
    public function delete($key) {
        if ($this->driver === 'redis') {
            return $this->deleteRedis($key);
        }
        return $this->deleteFile($key);
    }
    
    /**
     * Clear all cache
     */
    public function clear() {
        if ($this->driver === 'redis') {
            return $this->clearRedis();
        }
        return $this->clearFile();
    }
    
    /**
     * File-based cache get
     */
    private function getFile($key, $default = null) {
        $cacheFile = $this->getCacheFilePath($key);
        
        if (!file_exists($cacheFile)) {
            return $default;
        }
        
        $data = json_decode(file_get_contents($cacheFile), true);
        
        // Check if expired
        if ($data['expires'] < time()) {
            $this->deleteFile($key);
            return $default;
        }
        
        return $data['value'];
    }
    
    /**
     * File-based cache set
     */
    private function setFile($key, $value, $ttl) {
        $cacheFile = $this->getCacheFilePath($key);
        $cacheDir = dirname($cacheFile);
        
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $data = [
            'value' => $value,
            'expires' => time() + $ttl,
            'created' => time()
        ];
        
        return file_put_contents($cacheFile, json_encode($data)) !== false;
    }
    
    /**
     * File-based cache delete
     */
    private function deleteFile($key) {
        $cacheFile = $this->getCacheFilePath($key);
        if (file_exists($cacheFile)) {
            return unlink($cacheFile);
        }
        return true;
    }
    
    /**
     * File-based cache clear
     */
    private function clearFile() {
        $cacheDir = LOGS_PATH . '/cache';
        if (is_dir($cacheDir)) {
            $files = glob($cacheDir . '/*.cache');
            foreach ($files as $file) {
                unlink($file);
            }
        }
        return true;
    }
    
    /**
     * Get cache file path
     */
    private function getCacheFilePath($key) {
        $safeKey = md5($key);
        return LOGS_PATH . '/cache/' . $safeKey . '.cache';
    }
    
    /**
     * Redis get (placeholder for future Redis implementation)
     */
    private function getRedis($key, $default = null) {
        // Redis implementation would go here
        // For now, fall back to file cache
        return $this->getFile($key, $default);
    }
    
    /**
     * Redis set (placeholder for future Redis implementation)
     */
    private function setRedis($key, $value, $ttl) {
        // Redis implementation would go here
        // For now, fall back to file cache
        return $this->setFile($key, $value, $ttl);
    }
    
    /**
     * Redis delete (placeholder for future Redis implementation)
     */
    private function deleteRedis($key) {
        // Redis implementation would go here
        // For now, fall back to file cache
        return $this->deleteFile($key);
    }
    
    /**
     * Redis clear (placeholder for future Redis implementation)
     */
    private function clearRedis() {
        // Redis implementation would go here
        // For now, fall back to file cache
        return $this->clearFile();
    }
    
    /**
     * Remember pattern - get or set
     */
    public function remember($key, $callback, $ttl = null) {
        $value = $this->get($key);
        
        if ($value === null) {
            $value = $callback();
            $this->set($key, $value, $ttl);
        }
        
        return $value;
    }
}
