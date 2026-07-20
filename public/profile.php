<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!$isLoggedIn) {
    header('Location: ' . APP_URL . '/public/login.php');
    exit;
}

// Get user data
$user = $db->fetchOne(
    "SELECT id, full_name, email, phone, role, language, profile_photo, created_at, last_login FROM users WHERE id = ?",
    [$session->getUserId()]
);

// Get notification preferences
$preferences = $db->fetchOne(
    "SELECT * FROM notification_preferences WHERE user_id = ?",
    [$session->getUserId()]
);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $fullName = Security::sanitize($_POST['full_name'] ?? '');
        $phone = Security::sanitize($_POST['phone'] ?? '');
        $language = Security::sanitize($_POST['language'] ?? 'en');
        
        $errors = [];
        
        if (empty($fullName)) {
            $errors[] = 'Full name is required';
        }
        
        if (!Security::validatePhone($phone)) {
            $errors[] = 'Invalid phone number';
        }
        
        if (empty($errors)) {
            // Handle photo upload
            $profilePhoto = $user['profile_photo'];
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $validation = Security::validateFileUpload($_FILES['profile_photo']);
                if (!$validation['valid']) {
                    $errors[] = $validation['error'];
                } else {
                    $profilePhoto = Security::sanitizeFilename($_FILES['profile_photo']['name']);
                    $uploadPath = UPLOADS_PATH . '/' . $profilePhoto;
                    if (!move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadPath)) {
                        $errors[] = 'Failed to upload profile photo';
                    }
                }
            }
            
            if (empty($errors)) {
                $success = $db->update('users', [
                    'full_name' => $fullName,
                    'phone' => $phone,
                    'language' => $language,
                    'profile_photo' => $profilePhoto
                ], 'id = ?', [$session->getUserId()]);
                
                if ($success) {
                    $session->set('user_data', [
                        'full_name' => $fullName,
                        'email' => $user['email'],
                        'phone' => $phone
                    ]);
                    $session->setFlash('success', 'Profile updated successfully!');
                    header('Location: ' . APP_URL . '/public/profile.php');
                    exit;
                } else {
                    $errors[] = 'Failed to update profile';
                }
            }
        }
        
        if (!empty($errors)) {
            $session->setFlash('error', implode('<br>', $errors));
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        if (empty($currentPassword)) {
            $errors[] = 'Current password is required';
        }
        
        if (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters';
        }
        
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }
        
        if (empty($errors)) {
            // Verify current password
            if (!Security::verifyPassword($currentPassword, $user['password'])) {
                $errors[] = 'Current password is incorrect';
            } else {
                $hashedPassword = Security::hashPassword($newPassword);
                $success = $db->update('users', ['password' => $hashedPassword], 'id = ?', [$session->getUserId()]);
                
                if ($success) {
                    Security::logSecurityEvent('password_changed', ['user_id' => $session->getUserId()]);
                    $session->setFlash('success', 'Password changed successfully!');
                    header('Location: ' . APP_URL . '/public/profile.php');
                    exit;
                } else {
                    $errors[] = 'Failed to change password';
                }
            }
        }
        
        if (!empty($errors)) {
            $session->setFlash('error', implode('<br>', $errors));
        }
    }
}

// Handle notification preferences update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_preferences'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $emailEnabled = isset($_POST['email_enabled']) ? 1 : 0;
        $appEnabled = isset($_POST['app_enabled']) ? 1 : 0;
        $pushEnabled = isset($_POST['push_enabled']) ? 1 : 0;
        $frequency = Security::sanitize($_POST['frequency'] ?? 'realtime');
        $preferredLanguage = Security::sanitize($_POST['preferred_language'] ?? 'en');
        $quietHoursStart = Security::sanitize($_POST['quiet_hours_start'] ?? '');
        $quietHoursEnd = Security::sanitize($_POST['quiet_hours_end'] ?? '');
        
        $success = $db->update('notification_preferences', [
            'email_enabled' => $emailEnabled,
            'app_enabled' => $appEnabled,
            'push_enabled' => $pushEnabled,
            'frequency' => $frequency,
            'preferred_language' => $preferredLanguage,
            'quiet_hours_start' => $quietHoursStart ?: null,
            'quiet_hours_end' => $quietHoursEnd ?: null
        ], 'user_id = ?', [$session->getUserId()]);
        
        if ($success) {
            $session->setFlash('success', 'Notification preferences updated!');
            header('Location: ' . APP_URL . '/public/profile.php');
            exit;
        } else {
            $session->setFlash('error', 'Failed to update preferences');
        }
    }
}
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row">
        <div class="col-12">
            <h1 style="margin-bottom: var(--spacing-xl);">My Profile</h1>
            
            <div class="row">
                <!-- Profile Information -->
                <div class="col-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Profile Information</h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center" style="margin-bottom: var(--spacing-lg);">
                                <?php if ($user['profile_photo']): ?>
                                    <img src="<?php echo UPLOADS_URL . '/' . htmlspecialchars($user['profile_photo']); ?>" 
                                         alt="Profile Photo"
                                         style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;">
                                <?php else: ?>
                                    <div style="width: 120px; height: 120px; border-radius: 50%; background-color: var(--color-gray-300); display: flex; align-items: center; justify-content: center; font-size: 3rem; margin: 0 auto;">
                                        👤
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <form method="POST" action="" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="form-group">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" required
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                    <small class="form-text">Email cannot be changed</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" required
                                           value="<?php echo htmlspecialchars($user['phone']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="language" class="form-label">Preferred Language</label>
                                    <select id="language" name="language" class="form-control">
                                        <option value="en" <?php echo $user['language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                        <option value="sw" <?php echo $user['language'] === 'sw' ? 'selected' : ''; ?>>Swahili</option>
                                        <option value="lg" <?php echo $user['language'] === 'lg' ? 'selected' : ''; ?>>Luganda</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="profile_photo" class="form-label">Profile Photo</label>
                                    <input type="file" id="profile_photo" name="profile_photo" class="form-control" accept="image/*">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    Update Profile
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Change Password -->
                <div class="col-6">
                    <div class="card" style="margin-bottom: var(--spacing-xl);">
                        <div class="card-header">
                            <h3 class="card-title">Change Password</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                                <input type="hidden" name="change_password" value="1">
                                
                                <div class="form-group">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
                                    <small class="form-text">Must be at least 8 characters</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Account Info -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Account Information</h3>
                        </div>
                        <div class="card-body">
                            <table class="table">
                                <tr>
                                    <td><strong>Role:</strong></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Member Since:</strong></td>
                                    <td><?php echo date('F d, Y', strtotime($user['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Last Login:</strong></td>
                                    <td><?php echo $user['last_login'] ? date('F d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Notification Preferences -->
            <div class="card" style="margin-top: var(--spacing-xl);">
                <div class="card-header">
                    <h3 class="card-title">Notification Preferences</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                        <input type="hidden" name="update_preferences" value="1">
                        
                        <div class="row">
                            <div class="col-4">
                                <h4 style="margin-bottom: var(--spacing-md);">Notification Channels</h4>
                                <div class="form-check">
                                    <input type="checkbox" id="email_enabled" name="email_enabled" class="form-check-input"
                                           <?php echo $preferences && $preferences['email_enabled'] ? 'checked' : ''; ?>>
                                    <label for="email_enabled" class="form-check-label">Email Notifications</label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" id="app_enabled" name="app_enabled" class="form-check-input"
                                           <?php echo $preferences && $preferences['app_enabled'] ? 'checked' : ''; ?>>
                                    <label for="app_enabled" class="form-check-label">In-App Notifications</label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" id="push_enabled" name="push_enabled" class="form-check-input"
                                           <?php echo $preferences && $preferences['push_enabled'] ? 'checked' : ''; ?>>
                                    <label for="push_enabled" class="form-check-label">Push Notifications</label>
                                </div>
                            </div>
                            
                            <div class="col-4">
                                <h4 style="margin-bottom: var(--spacing-md);">Frequency</h4>
                                <div class="form-group">
                                    <select id="frequency" name="frequency" class="form-control">
                                        <option value="realtime" <?php echo $preferences && $preferences['frequency'] === 'realtime' ? 'selected' : ''; ?>>Real-time</option>
                                        <option value="daily" <?php echo $preferences && $preferences['frequency'] === 'daily' ? 'selected' : ''; ?>>Daily Digest</option>
                                        <option value="weekly" <?php echo $preferences && $preferences['frequency'] === 'weekly' ? 'selected' : ''; ?>>Weekly Summary</option>
                                    </select>
                                </div>
                                
                                <h4 style="margin-bottom: var(--spacing-md);">Language</h4>
                                <div class="form-group">
                                    <select id="preferred_language" name="preferred_language" class="form-control">
                                        <option value="en" <?php echo $preferences && $preferences['preferred_language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                        <option value="sw" <?php echo $preferences && $preferences['preferred_language'] === 'sw' ? 'selected' : ''; ?>>Swahili</option>
                                        <option value="lg" <?php echo $preferences && $preferences['preferred_language'] === 'lg' ? 'selected' : ''; ?>>Luganda</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-4">
                                <h4 style="margin-bottom: var(--spacing-md);">Quiet Hours</h4>
                                <div class="form-group">
                                    <label for="quiet_hours_start" class="form-label">Start Time</label>
                                    <input type="time" id="quiet_hours_start" name="quiet_hours_start" class="form-control"
                                           value="<?php echo $preferences && $preferences['quiet_hours_start'] ? substr($preferences['quiet_hours_start'], 0, 5) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label for="quiet_hours_end" class="form-label">End Time</label>
                                    <input type="time" id="quiet_hours_end" name="quiet_hours_end" class="form-control"
                                           value="<?php echo $preferences && $preferences['quiet_hours_end'] ? substr($preferences['quiet_hours_end'], 0, 5) : ''; ?>">
                                </div>
                                <small class="form-text">No notifications will be sent during quiet hours</small>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="margin-top: var(--spacing-lg);">
                            Save Preferences
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
