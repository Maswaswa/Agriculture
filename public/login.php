<?php
$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';

// Check if user is already logged in
if ($isLoggedIn) {
    header('Location: ' . APP_URL . '/public/dashboard.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request. Please try again.');
        header('Location: ' . APP_URL . '/public/login.php');
        exit;
    }
    
    // Sanitize inputs
    $email = Security::sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validation
    $errors = [];
    
    if (empty($email)) {
        $errors[] = 'Email is required';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    // Check rate limiting
    if (!Security::checkRateLimit('login_' . $email, MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_TIME)) {
        $errors[] = 'Too many failed login attempts. Please try again later.';
    }
    
    if (empty($errors)) {
        // Get user by email
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE email = ? AND is_active = 1 AND deleted_at IS NULL",
            [$email]
        );
        
        if ($user && Security::verifyPassword($password, $user['password'])) {
            // Check if account is verified (optional based on settings)
            $requireVerification = $db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'email_verification_required'");
            $requireVerification = $requireVerification ? ($requireVerification['setting_value'] === '1') : false;
            
            if ($requireVerification && !$user['is_verified']) {
                $errors[] = 'Please verify your email address before logging in.';
            } else {
                // Login successful
                $session->login($user['id'], $user['role'], [
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'phone' => $user['phone']
                ]);
                
                // Update last login
                $db->update('users', [
                    'last_login' => date('Y-m-d H:i:s')
                ], 'id = ?', [$user['id']]);
                
                // Log login
                Security::logSecurityEvent('user_login', [
                    'user_id' => $user['id'],
                    'email' => $email
                ]);
                
                // Clear rate limit
                Security::clearRateLimit('login_' . $email);
                
                // Redirect to dashboard
                $session->setFlash('success', 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!');
                header('Location: ' . APP_URL . '/public/dashboard.php');
                exit;
            }
        } else {
            $errors[] = 'Invalid email or password';
        }
    }
    
    // Display errors
    if (!empty($errors)) {
        $session->setFlash('error', implode('<br>', $errors));
    }
}
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row justify-content-center">
        <div class="col-5">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title text-center">Login</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" id="remember" name="remember" class="form-check-input">
                            <label for="remember" class="form-check-label">Remember me</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block" style="margin-top: var(--spacing-lg);">
                            Login
                        </button>
                    </form>
                    
                    <div class="text-center" style="margin-top: var(--spacing-lg);">
                        <p class="text-muted">
                            <a href="<?php echo APP_URL; ?>/public/forgot-password.php">Forgot password?</a>
                        </p>
                        <p class="text-muted">
                            Don't have an account? <a href="<?php echo APP_URL; ?>/public/register.php">Register here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
