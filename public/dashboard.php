<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!$isLoggedIn) {
    header('Location: ' . APP_URL . '/public/login.php');
    exit;
}

// Get user's farms
$farms = $db->fetchAll(
    "SELECT * FROM farms WHERE user_id = ? AND is_active = 1 AND deleted_at IS NULL ORDER BY created_at DESC",
    [$session->getUserId()]
);

// Get recent advisories
$recentAdvisories = $db->fetchAll(
    "SELECT a.*, f.farm_name 
     FROM advisories a 
     JOIN farms f ON a.farm_id = f.id 
     WHERE f.user_id = ? 
     ORDER BY a.generated_at DESC 
     LIMIT 5",
    [$session->getUserId()]
);

// Get unread notification count
$unreadNotifications = $db->fetchOne(
    "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0",
    [$session->getUserId()]
);
$unreadCount = $unreadNotifications ? $unreadNotifications['count'] : 0;
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row">
        <div class="col-12">
            <h1 style="margin-bottom: var(--spacing-xl);">
                Welcome, <?php echo htmlspecialchars($userData['full_name']); ?>!
            </h1>
            
            <!-- Quick Stats -->
            <div class="row" style="margin-bottom: var(--spacing-xl);">
                <div class="col-3">
                    <div class="card">
                        <div class="card-body text-center">
                            <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-primary);">
                                <?php echo count($farms); ?>
                            </div>
                            <div class="text-muted">My Farms</div>
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="card">
                        <div class="card-body text-center">
                            <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-secondary);">
                                <?php echo count($recentAdvisories); ?>
                            </div>
                            <div class="text-muted">Advisories</div>
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="card">
                        <div class="card-body text-center">
                            <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-warning);">
                                <?php echo $unreadCount; ?>
                            </div>
                            <div class="text-muted">Unread Alerts</div>
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="card">
                        <div class="card-body text-center">
                            <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-success);">
                                <?php echo $session->getUserRole(); ?>
                            </div>
                            <div class="text-muted">Role</div>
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
                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=add" class="btn btn-primary btn-block">
                                ➕ Register New Farm
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="<?php echo APP_URL; ?>/public/advisories.php" class="btn btn-secondary btn-block">
                                📋 View Advisories
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="<?php echo APP_URL; ?>/public/community.php" class="btn btn-outline btn-block">
                                👥 Community Forum
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- My Farms -->
            <div class="card" style="margin-bottom: var(--spacing-xl);">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">My Farms</h3>
                    <a href="<?php echo APP_URL; ?>/public/farms.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($farms)): ?>
                        <div class="text-center text-muted" style="padding: var(--spacing-2xl);">
                            <p style="font-size: var(--font-size-lg);">You haven't registered any farms yet.</p>
                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=add" class="btn btn-primary">
                                Register Your First Farm
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach (array_slice($farms, 0, 3) as $farm): ?>
                                <div class="col-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h4 style="margin-bottom: var(--spacing-sm);"><?php echo htmlspecialchars($farm['farm_name']); ?></h4>
                                            <p class="text-muted" style="font-size: var(--font-size-sm);">
                                                <strong>Crop:</strong> <?php echo htmlspecialchars($farm['primary_crop']); ?><br>
                                                <strong>Planted:</strong> <?php echo date('M d, Y', strtotime($farm['planting_date'])); ?><br>
                                                <strong>Size:</strong> <?php echo $farm['farm_size']; ?> <?php echo $farm['size_unit']; ?>
                                            </p>
                                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=view&id=<?php echo $farm['id']; ?>" class="btn btn-sm btn-outline">
                                                View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Advisories -->
            <div class="card" style="margin-bottom: var(--spacing-xl);">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Recent Advisories</h3>
                    <a href="<?php echo APP_URL; ?>/public/advisories.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentAdvisories)): ?>
                        <div class="text-center text-muted" style="padding: var(--spacing-xl);">
                            <p>No advisories yet. Advisories will appear here once weather data is processed for your farms.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentAdvisories as $advisory): ?>
                            <div class="card" style="margin-bottom: var(--spacing-md); border-left: 4px solid var(--color-<?php echo $advisory['priority'] === 'critical' ? 'danger' : ($advisory['priority'] === 'high' ? 'warning' : 'primary'); ?>);">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 style="margin-bottom: var(--spacing-xs);">
                                                <?php echo htmlspecialchars($advisory['title']); ?>
                                            </h5>
                                            <p class="text-muted" style="font-size: var(--font-size-sm); margin-bottom: var(--spacing-sm);">
                                                <?php echo htmlspecialchars($advisory['farm_name']); ?> • 
                                                <?php echo date('M d, Y H:i', strtotime($advisory['generated_at'])); ?>
                                            </p>
                                            <p style="margin-bottom: 0;">
                                                <?php echo htmlspecialchars(substr($advisory['description'], 0, 150)) . '...'; ?>
                                            </p>
                                        </div>
                                        <div>
                                            <span class="badge badge-<?php echo $advisory['priority'] === 'critical' ? 'danger' : ($advisory['priority'] === 'high' ? 'warning' : ($advisory['priority'] === 'medium' ? 'info' : 'secondary')); ?>">
                                                <?php echo ucfirst($advisory['priority']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Weather Overview (Placeholder) -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Weather Overview</h3>
                </div>
                <div class="card-body">
                    <div class="text-center text-muted" style="padding: var(--spacing-xl);">
                        <p>Weather data will be displayed here once you register farms and the system fetches weather information.</p>
                        <a href="<?php echo APP_URL; ?>/public/farms.php?action=add" class="btn btn-primary">
                            Register a Farm to Get Weather Data
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
