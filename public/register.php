<?php
$pageTitle = 'Register';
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
        header('Location: ' . APP_URL . '/public/register.php');
        exit;
    }
    
    // Sanitize and validate inputs
    $fullName = Security::sanitize($_POST['full_name'] ?? '');
    $email = Security::sanitize($_POST['email'] ?? '');
    $phone = Security::sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = Security::sanitize($_POST['role'] ?? ROLE_FARMER);
    $language = Security::sanitize($_POST['language'] ?? 'en');
    
    // Validation
    $errors = [];
    
    if (empty($fullName)) {
        $errors[] = 'Full name is required';
    }
    
    if (!Security::validateEmail($email)) {
        $errors[] = 'Invalid email address';
    }
    
    if (!Security::validatePhone($phone)) {
        $errors[] = 'Invalid phone number';
    }
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match';
    }
    
    // Check rate limiting
    if (!Security::checkRateLimit('register_' . $email, 5, 3600)) {
        $errors[] = 'Too many registration attempts. Please try again later.';
    }
    
    if (empty($errors)) {
        // Check if email or phone already exists
        $existingUser = $db->fetchOne(
            "SELECT id FROM users WHERE email = ? OR phone = ?",
            [$email, $phone]
        );
        
        if ($existingUser) {
            $errors[] = 'Email or phone number already registered';
        }
    }
    
    if (empty($errors)) {
        // Hash password
        $hashedPassword = Security::hashPassword($password);
        
        // Generate verification token
        $verificationToken = Security::generateToken();
        
        // Insert user
        $userId = $db->insert('users', [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'password' => $hashedPassword,
            'role' => $role,
            'language' => $language,
            'verification_token' => $verificationToken,
            'is_verified' => 0,
            'is_active' => 1
        ]);
        
        if ($userId) {
            // Create notification preferences
            $db->insert('notification_preferences', [
                'user_id' => $userId,
                'email_enabled' => 1,
                'app_enabled' => 1,
                'push_enabled' => 0,
                'frequency' => 'realtime',
                'preferred_language' => $language
            ]);
            
            // Log registration
            Security::logSecurityEvent('user_registration', [
                'user_id' => $userId,
                'email' => $email,
                'role' => $role
            ]);
            
            // Clear rate limit
            Security::clearRateLimit('register_' . $email);
            
            $session->setFlash('success', 'Registration successful! Please login to continue.');
            header('Location: ' . APP_URL . '/public/login.php');
            exit;
        } else {
            $errors[] = 'Registration failed. Please try again.';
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
        <div class="col-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title text-center">Create Account</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="full_name" class="form-label">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" class="form-control" required
                                   value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" class="form-control" required
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                   placeholder="+254 700 000 000">
                        </div>
                        
                        <div class="form-group">
                            <label for="role" class="form-label">I am a *</label>
                            <select id="role" name="role" class="form-control" required>
                                <option value="<?php echo ROLE_FARMER; ?>" selected>Farmer</option>
                                <option value="<?php echo ROLE_EXTENSION_OFFICER; ?>">Extension Officer</option>
                                <option value="<?php echo ROLE_COOPERATIVE_ADMIN; ?>">Cooperative Admin</option>
                                <option value="<?php echo ROLE_AGRIBUSINESS; ?>">Agri-Business</option>
                                <option value="<?php echo ROLE_RESEARCHER; ?>">Researcher</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="language" class="form-label">Preferred Language</label>
                            <select id="language" name="language" class="form-control">
                                <option value="en" selected>English</option>
                                <option value="sw">Swahili</option>
                                <option value="lg">Luganda</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" id="password" name="password" class="form-control" required
                                   minlength="8">
                            <small class="form-text">Must be at least 8 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required
                                   minlength="8">
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" id="terms" name="terms" class="form-check-input" required>
                            <label for="terms" class="form-check-label">
                                I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block" style="margin-top: var(--spacing-lg);">
                            Create Account
                        </button>
                    </form>
                    
                    <div class="text-center" style="margin-top: var(--spacing-lg);">
                        <p class="text-muted">
                            Already have an account? <a href="<?php echo APP_URL; ?>/public/login.php">Login here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
