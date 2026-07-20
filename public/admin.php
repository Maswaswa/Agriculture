<?php
$pageTitle = 'Admin Panel';
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in and is admin
if (!$isLoggedIn || (!$session->isAdmin() && !$session->hasRole(ROLE_EXTENSION_OFFICER))) {
    $session->setFlash('error', 'Access denied. Admin only.');
    header('Location: ' . APP_URL . '/public/dashboard.php');
    exit;
}

// Get admin stats
$userCount = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL")['count'];
$farmCount = $db->fetchOne("SELECT COUNT(*) as count FROM farms WHERE deleted_at IS NULL")['count'];
$advisoryCount = $db->fetchOne("SELECT COUNT(*) as count FROM advisories")['count'];
$activeUsers = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL")['count'];

// Handle actions
$action = $_GET['action'] ?? 'dashboard';
$section = $_GET['section'] ?? 'users';

// User management actions
if ($action === 'user_activate' && isset($_GET['user_id'])) {
    if (!isset($_GET['csrf_token']) || !Security::validateCsrfToken($_GET['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $userId = $_GET['user_id'];
        $db->update('users', ['is_active' => 1], 'id = ?', [$userId]);
        Security::logSecurityEvent('user_activated', ['admin_id' => $session->getUserId(), 'target_user_id' => $userId]);
        $session->setFlash('success', 'User activated successfully');
        header('Location: ' . APP_URL . '/public/admin.php?section=users');
        exit;
    }
}

if ($action === 'user_deactivate' && isset($_GET['user_id'])) {
    if (!isset($_GET['csrf_token']) || !Security::validateCsrfToken($_GET['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $userId = $_GET['user_id'];
        $db->update('users', ['is_active' => 0], 'id = ?', [$userId]);
        Security::logSecurityEvent('user_deactivated', ['admin_id' => $session->getUserId(), 'target_user_id' => $userId]);
        $session->setFlash('success', 'User deactivated successfully');
        header('Location: ' . APP_URL . '/public/admin.php?section=users');
        exit;
    }
}

// Farm verification
if ($action === 'farm_verify' && isset($_GET['farm_id'])) {
    if (!isset($_GET['csrf_token']) || !Security::validateCsrfToken($_GET['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $farmId = $_GET['farm_id'];
        $db->update('farms', ['is_verified' => 1], 'id = ?', [$farmId]);
        $session->setFlash('success', 'Farm verified successfully');
        header('Location: ' . APP_URL . '/public/admin.php?section=farms');
        exit;
    }
}

// Get data based on section
$users = [];
$farms = [];
$advisories = [];
$systemLogs = [];

if ($section === 'users') {
    $users = $db->fetchAll(
        "SELECT id, full_name, email, phone, role, is_active, is_verified, created_at, last_login 
         FROM users 
         WHERE deleted_at IS NULL 
         ORDER BY created_at DESC 
         LIMIT 50"
    );
} elseif ($section === 'farms') {
    $farms = $db->fetchAll(
        "SELECT f.*, u.full_name, u.email 
         FROM farms f 
         JOIN users u ON f.user_id = u.id 
         WHERE f.deleted_at IS NULL 
         ORDER BY f.created_at DESC 
         LIMIT 50"
    );
} elseif ($section === 'advisories') {
    $advisories = $db->fetchAll(
        "SELECT a.*, f.farm_name, u.full_name 
         FROM advisories a 
         JOIN farms f ON a.farm_id = f.id 
         JOIN users u ON f.user_id = u.id 
         ORDER BY a.generated_at DESC 
         LIMIT 50"
    );
} elseif ($section === 'logs') {
    $systemLogs = $db->fetchAll(
        "SELECT al.*, u.full_name 
         FROM audit_logs al 
         LEFT JOIN users u ON al.user_id = u.id 
         ORDER BY al.created_at DESC 
         LIMIT 100"
    );
}
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row">
        <div class="col-12">
            <h1 style="margin-bottom: var(--spacing-xl);">Admin Panel</h1>
            
            <!-- Dashboard Stats -->
            <?php if ($section === 'dashboard'): ?>
                <div class="row" style="margin-bottom: var(--spacing-xl);">
                    <div class="col-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-primary);">
                                    <?php echo $userCount; ?>
                                </div>
                                <div class="text-muted">Total Users</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-secondary);">
                                    <?php echo $farmCount; ?>
                                </div>
                                <div class="text-muted">Total Farms</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-warning);">
                                    <?php echo $advisoryCount; ?>
                                </div>
                                <div class="text-muted">Advisories Generated</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-success);">
                                    <?php echo $activeUsers; ?>
                                </div>
                                <div class="text-muted">Active Users (7d)</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card" style="margin-bottom: var(--spacing-xl);">
                    <div class="card-header">
                        <h3 class="card-title">Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-4">
                                <button class="btn btn-primary btn-block" onclick="location.href='<?php echo APP_URL; ?>/public/admin.php?section=users'">
                                    👥 Manage Users
                                </button>
                            </div>
                            <div class="col-4">
                                <button class="btn btn-secondary btn-block" onclick="location.href='<?php echo APP_URL; ?>/public/admin.php?section=farms'">
                                    🌾 Manage Farms
                                </button>
                            </div>
                            <div class="col-4">
                                <button class="btn btn-outline btn-block" onclick="location.href='<?php echo APP_URL; ?>/public/admin.php?section=advisories'">
                                    📋 View Advisories
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- System Settings -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">System Settings</h3>
                    </div>
                    <div class="card-body">
                        <?php
                        $settings = $db->fetchAll("SELECT * FROM system_settings ORDER BY setting_key");
                        foreach ($settings as $setting):
                        ?>
                        <div class="row align-items-center" style="margin-bottom: var(--spacing-md); padding-bottom: var(--spacing-md); border-bottom: 1px solid var(--color-gray-200);">
                            <div class="col-4">
                                <strong><?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($setting['setting_key']))); ?></strong>
                            </div>
                            <div class="col-4">
                                <code><?php echo htmlspecialchars(substr($setting['setting_value'], 0, 50)); ?></code>
                            </div>
                            <div class="col-4">
                                <span class="badge badge-<?php echo $setting['setting_type'] === 'boolean' ? 'success' : 'info'; ?>">
                                    <?php echo ucfirst($setting['setting_type']); ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
            <?php elseif ($section === 'users'): ?>
                <!-- User Management -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">User Management</h3>
                        <a href="<?php echo APP_URL; ?>/public/admin.php?section=dashboard" class="btn btn-sm btn-outline">
                            ← Back to Dashboard
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'danger' : 'secondary'; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['is_active']): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactive</span>
                                            <?php endif; ?>
                                            <?php if ($user['is_verified']): ?>
                                                <span class="badge badge-info">Verified</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td><?php echo $user['last_login'] ? date('M d, Y', strtotime($user['last_login'])) : 'Never'; ?></td>
                                        <td>
                                            <?php if ($user['id']
 !== $session->getUserId()): ?>
                                                <?php if ($user['is_active']): ?>
                                                    <a href="<?php echo APP_URL; ?>/public/admin.php?action=user_deactivate&user_id=<?php echo $user['id']; ?>&csrf_token=<?php echo Security::generateCsrfToken(); ?>" 
                                                       class="btn btn-sm btn-danger"
                                                       onclick="return confirm('Deactivate this user?');">
                                                        Deactivate
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?php echo APP_URL; ?>/public/admin.php?action=user_activate&user_id=<?php echo $user['id']; ?>&csrf_token=<?php echo Security::generateCsrfToken(); ?>" 
                                                       class="btn btn-sm btn-success">
                                                        Activate
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
            <?php elseif ($section === 'farms'): ?>
                <!-- Farm Management -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Farm Management</h3>
                        <a href="<?php echo APP_URL; ?>/public/admin.php?section=dashboard" class="btn btn-sm btn-outline">
                            ← Back to Dashboard
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Farm Name</th>
                                        <th>Owner</th>
                                        <th>Crop</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($farms as $farm): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($farm['farm_name']); ?></td>
                                        <td><?php echo htmlspecialchars($farm['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($farm['primary_crop']); ?></td>
                                        <td><?php echo htmlspecialchars($farm['latitude']); ?>, <?php echo htmlspecialchars($farm['longitude']); ?></td>
                                        <td>
                                            <?php if ($farm['is_active']): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactive</span>
                                            <?php endif; ?>
                                            <?php if ($farm['is_verified']): ?>
                                                <span class="badge badge-info">Verified</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($farm['created_at'])); ?></td>
                                        <td>
                                            <?php if (!$farm['is_verified']): ?>
                                                <a href="<?php echo APP_URL; ?>/public/admin.php?action=farm_verify&farm_id=<?php echo $farm['id']; ?>&csrf_token=<?php echo Security::generateCsrfToken(); ?>" 
                                                   class="btn btn-sm btn-success">
                                                    Verify
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=view&id=<?php echo $farm['id']; ?>" 
                                               class="btn btn-sm btn-outline">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
            <?php elseif ($section === 'advisories'): ?>
                <!-- Advisory Management -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Advisories</h3>
                        <a href="<?php echo APP_URL; ?>/public/admin.php?section=dashboard" class="btn btn-sm btn-outline">
                            ← Back to Dashboard
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Farm</th>
                                        <th>Owner</th>
                                        <th>Type</th>
                                        <th>Priority</th>
                                        <th>Generated</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($advisories as $advisory): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($advisory['title']); ?></td>
                                        <td><?php echo htmlspecialchars($advisory['farm_name']); ?></td>
                                        <td><?php echo htmlspecialchars($advisory['full_name']); ?></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $advisory['advisory_type'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $advisory['priority'] === 'critical' ? 'danger' : ($advisory['priority'] === 'high' ? 'warning' : 'info'); ?>">
                                                <?php echo ucfirst($advisory['priority']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y H:i', strtotime($advisory['generated_at'])); ?></td>
                                        <td>
                                            <?php if ($advisory['is_read']): ?>
                                                <span class="badge badge-success">Read</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Unread</span>
                                            <?php endif; ?>
                                            <?php if ($advisory['is_followed']): ?>
                                                <span class="badge badge-info">Followed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
            <?php elseif ($section === 'logs'): ?>
                <!-- Audit Logs -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Audit Logs</h3>
                        <a href="<?php echo APP_URL; ?>/public/admin.php?section=dashboard" class="btn btn-sm btn-outline">
                            ← Back to Dashboard
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Timestamp</th>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Entity</th>
                                        <th>IP Address</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($systemLogs as $log): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                        <td><?php echo $log['full_name'] ? htmlspecialchars($log['full_name']) : 'System'; ?></td>
                                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                                        <td><?php echo $log['entity_type'] ? htmlspecialchars($log['entity_type']) : '-'; ?></td>
                                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
