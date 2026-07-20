<?php
$pageTitle = 'Advisories';
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!$isLoggedIn) {
    header('Location: ' . APP_URL . '/public/login.php');
    exit;
}

// Get user's farms
$farms = $db->fetchAll(
    "SELECT id, farm_name FROM farms WHERE user_id = ? AND is_active = 1 AND deleted_at IS NULL",
    [$session->getUserId()]
);

// Filter by farm if selected
$selectedFarmId = $_GET['farm_id'] ?? null;
$whereClause = "f.user_id = ?";
$params = [$session->getUserId()];

if ($selectedFarmId) {
    $whereClause .= " AND f.id = ?";
    $params[] = $selectedFarmId;
}

// Get advisories
$advisories = $db->fetchAll(
    "SELECT a.*, f.farm_name 
     FROM advisories a 
     JOIN farms f ON a.farm_id = f.id 
     WHERE {$whereClause}
     AND (a.expires_at IS NULL OR a.expires_at > NOW())
     ORDER BY 
        CASE a.priority 
            WHEN 'critical' THEN 1 
            WHEN 'high' THEN 2 
            WHEN 'medium' THEN 3 
            WHEN 'low' THEN 4 
        END,
        a.generated_at DESC 
     LIMIT 50",
    $params
);

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $advisoryId = $_POST['advisory_id'] ?? null;
        $rating = $_POST['rating'] ?? null;
        $feedback = Security::sanitize($_POST['feedback'] ?? '');
        $followed = isset($_POST['followed']) ? 1 : 0;
        
        if ($advisoryId && $rating) {
            $db->update('advisories', [
                'rating' => $rating,
                'feedback' => $feedback,
                'is_followed' => $followed,
                'is_read' => 1
            ], 'id = ? AND farm_id IN (SELECT id FROM farms WHERE user_id = ?)', [$advisoryId, $session->getUserId()]);
            
            $session->setFlash('success', 'Thank you for your feedback!');
            header('Location: ' . APP_URL . '/public/advisories.php');
            exit;
        }
    }
}

// Mark as read
if (isset($_GET['mark_read']) && $_GET['mark_read'] === '1') {
    if (isset($_GET['advisory_id']) && isset($_GET['csrf_token'])) {
        if (Security::validateCsrfToken($_GET['csrf_token'])) {
            $advisoryId = $_GET['advisory_id'];
            $db->update('advisories', ['is_read' => 1], 'id = ? AND farm_id IN (SELECT id FROM farms WHERE user_id = ?)', [$advisoryId, $session->getUserId()]);
        }
    }
    header('Location: ' . APP_URL . '/public/advisories.php');
    exit;
}
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row">
        <div class="col-12">
            <h1 style="margin-bottom: var(--spacing-xl);">My Advisories</h1>
            
            <!-- Farm Filter -->
            <?php if (!empty($farms)): ?>
                <div class="card" style="margin-bottom: var(--spacing-xl);">
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row align-items-center">
                                <div class="col-4">
                                    <label for="farm_id" class="form-label">Filter by Farm</label>
                                    <select id="farm_id" name="farm_id" class="form-control">
                                        <option value="">All Farms</option>
                                        <?php foreach ($farms as $farm): ?>
                                            <option value="<?php echo $farm['id']; ?>" <?php echo $selectedFarmId == $farm['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($farm['farm_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-4">
                                    <button type="submit" class="btn btn-primary" style="margin-top: var(--spacing-lg);">
                                        Apply Filter
                                    </button>
                                    <a href="<?php echo APP_URL; ?>/public/advisories.php" class="btn btn-outline" style="margin-top: var(--spacing-lg);">
                                        Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Advisories List -->
            <?php if (empty($advisories)): ?>
                <div class="card">
                    <div class="card-body text-center" style="padding: var(--spacing-3xl);">
                        <div style="font-size: 4rem; margin-bottom: var(--spacing-lg);">📋</div>
                        <h3 style="margin-bottom: var(--spacing-md);">No Advisories Yet</h3>
                        <p class="text-muted" style="margin-bottom: var(--spacing-xl);">
                            <?php if (empty($farms)): ?>
                                Register a farm to start receiving personalized agricultural advisories.
                            <?php else: ?>
                                Advisories will be generated based on your farm's weather data and crop growth stage.
                            <?php endif; ?>
                        </p>
                        <?php if (empty($farms)): ?>
                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=add" class="btn btn-primary">
                                Register Your First Farm
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($advisories as $advisory): ?>
                    <div class="card" style="margin-bottom: var(--spacing-lg); border-left: 5px solid var(--color-<?php echo $advisory['priority'] === 'critical' ? 'danger' : ($advisory['priority'] === 'high' ? 'warning' : ($advisory['priority'] === 'medium' ? 'info' : 'secondary')); ?>);">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start" style="margin-bottom: var(--spacing-md);">
                                <div>
                                    <div class="d-flex align-items-center" style="margin-bottom: var(--spacing-sm);">
                                        <span class="badge badge-<?php echo $advisory['priority'] === 'critical' ? 'danger' : ($advisory['priority'] === 'high' ? 'warning' : ($advisory['priority'] === 'medium' ? 'info' : 'secondary')); ?>" style="margin-right: var(--spacing-sm);">
                                            <?php echo ucfirst($advisory['priority']); ?>
                                        </span>
                                        <span class="badge badge-primary">
                                            <?php echo ucfirst(str_replace('_', ' ', $advisory['advisory_type'])); ?>
                                        </span>
                                        <?php if (!$advisory['is_read']): ?>
                                            <span class="badge badge-success">New</span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 style="margin-bottom: var(--spacing-sm);"><?php echo htmlspecialchars($advisory['title']); ?></h4>
                                    <p class="text-muted" style="font-size: var(--font-size-sm); margin-bottom: var(--spacing-sm);">
                                        <?php echo htmlspecialchars($advisory['farm_name']); ?> • 
                                        <?php echo date('M d, Y H:i', strtotime($advisory['generated_at'])); ?> • 
                                        Stage: <?php echo ucfirst(str_replace('_', ' ', $advisory['crop_stage'])); ?>
                                    </p>
                                </div>
                                <div>
                                    <a href="<?php echo APP_URL; ?>/public/advisories.php?mark_read=1&advisory_id=<?php echo $advisory['id']; ?>&csrf_token=<?php echo Security::generateCsrfToken(); ?>" 
                                       class="btn btn-sm btn-outline">
                                        Mark Read
                                    </a>
                                </div>
                            </div>
                            
                            <p style="margin-bottom: var(--spacing-md);">
                                <?php echo nl2br(htmlspecialchars($advisory['description'])); ?>
                            </p>
                            
                            <div class="card" style="background-color: var(--color-gray-50); margin-bottom: var(--spacing-md);">
                                <div class="card-body">
                                    <strong>Action Required:</strong> <?php echo htmlspecialchars($advisory['action_required']); ?>
                                </div>
                            </div>
                            
                            <!-- Feedback Form -->
                            <div style="margin-top: var(--spacing-lg); padding-top: var(--spacing-lg); border-top: 1px solid var(--color-gray-200);">
                                <h5 style="margin-bottom: var(--spacing-sm);">Was this advisory helpful?</h5>
                                <form method="POST" action="">
                                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                                    <input type="hidden" name="advisory_id" value="<?php echo $advisory['id']; ?>">
                                    <input type="hidden" name="feedback" value="1">
                                    
                                    <div class="form-check" style="margin-bottom: var(--spacing-sm);">
                                        <input type="checkbox" id="followed_<?php echo $advisory['id']; ?>" name="followed" class="form-check-input"
                                               <?php echo $advisory['is_followed'] ? 'checked' : ''; ?>>
                                        <label for="followed_<?php echo $advisory['id']; ?>" class="form-check-label">
                                            I followed this advice
                                        </label>
                                    </div>
                                    
                                    <div style="margin-bottom: var(--spacing-sm);">
                                        <label class="form-label">Rating:</label>
                                        <select name="rating" class="form-control" style="width: auto; display: inline-block;">
                                            <option value="">Select rating</option>
                                            <option value="5" <?php echo $advisory['rating'] == 5 ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ (Excellent)</option>
                                            <option value="4" <?php echo $advisory['rating'] == 4 ? 'selected' : ''; ?>>⭐⭐⭐⭐ (Good)</option>
                                            <option value="3" <?php echo $advisory['rating'] == 3 ? 'selected' : ''; ?>>⭐⭐⭐ (Average)</option>
                                            <option value="2" <?php echo $advisory['rating'] == 2 ? 'selected' : ''; ?>>⭐⭐ (Poor)</option>
                                            <option value="1" <?php echo $advisory['rating'] == 1 ? 'selected' : ''; ?>>⭐ (Very Poor)</option>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" name="feedback" class="btn btn-sm btn-primary">
                                        Submit Feedback
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
