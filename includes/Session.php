<?php
/**
 * Session Management Class
 * Handles user sessions with security features
 */

class Session {
    
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path' => '/',
                'domain' => '',
                'secure' => APP_ENV === 'production',
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
            session_start();
        }
        $this->validateSession();
    }
    
    /**
     * Set session variable
     */
    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get session variable
     */
    public function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Check if session variable exists
     */
    public function has($key) {
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove session variable
     */
    public function remove($key) {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    /**
     * Destroy session
     */
    public function destroy() {
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        session_destroy();
    }
    
    /**
     * Regenerate session ID
     */
    public function regenerate() {
        session_regenerate_id(true);
    }
    
    /**
     * Set flash message
     */
    public function setFlash($type, $message) {
        $this->set('flash_' . $type, $message);
    }
    
    /**
     * Get flash message
     */
    public function getFlash($type) {
        $message = $this->get('flash_' . $type);
        $this->remove('flash_' . $type);
        return $message;
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return $this->has('user_id');
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $this->get('user_id');
    }
    
    /**
     * Get current user role
     */
    public function getUserRole() {
        return $this->get('user_role');
    }
    
    /**
     * Check if user has specific role
     */
    public function hasRole($role) {
        return $this->getUserRole() === $role;
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin() {
        return $this->hasRole(ROLE_ADMIN);
    }
    
    /**
     * Validate session
     */
    private function validateSession() {
        // Check for session hijacking
        if ($this->has('user_ip') && $this->get('user_ip') !== $this->getClientIp()) {
            $this->destroy();
            return;
        }
        
        if ($this->has('user_agent') && $this->get('user_agent') !== $this->getUserAgent()) {
            $this->destroy();
            return;
        }
        
        // Set session security data
        if (!$this->has('user_ip')) {
            $this->set('user_ip', $this->getClientIp());
        }
        
        if (!$this->has('user_agent')) {
            $this->set('user_agent', $this->getUserAgent());
        }
        
        // Check session expiration
        if ($this->has('last_activity')) {
            $inactive = time() - $this->get('last_activity');
            if ($inactive > SESSION_LIFETIME) {
                $this->destroy();
                return;
            }
        }
        
        $this->set('last_activity', time());
    }
    
    /**
     * Get client IP address
     */
    private function getClientIp() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        }
        
        return $ip;
    }
    
    /**
     * Get user agent
     */
    private function getUserAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    }
    
    /**
     * Login user
     */
    public function login($userId, $role, $userData = []) {
        $this->regenerate();
        $this->set('user_id', $userId);
        $this->set('user_role', $role);
        $this->set('user_data', $userData);
        $this->set('login_time', time());
    }
    
    /**
     * Logout user
     */
    public function logout() {
        Security::logSecurityEvent('user_logout', [
            'user_id' => $this->getUserId()
        ]);
        $this->destroy();
    }
}
