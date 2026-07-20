<?php
$pageTitle = 'My Farms';
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!$isLoggedIn) {
    header('Location: ' . APP_URL . '/public/login.php');
    exit;
}

// Handle actions
$action = $_GET['action'] ?? 'list';
$farmId = $_GET['id'] ?? null;

// Handle form submission for add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request. Please try again.');
        header('Location: ' . APP_URL . '/public/farms.php');
        exit;
    }
    
    // Sanitize inputs
    $farmName = Security::sanitize($_POST['farm_name'] ?? '');
    $latitude = Security::sanitize($_POST['latitude'] ?? '');
    $longitude = Security::sanitize($_POST['longitude'] ?? '');
    $altitude = Security::sanitize($_POST['altitude'] ?? '');
    $primaryCrop = Security::sanitize($_POST['primary_crop'] ?? '');
    $cropVariety = Security::sanitize($_POST['crop_variety'] ?? '');
    $plantingDate = Security::sanitize($_POST['planting_date'] ?? '');
    $soilType = Security::sanitize($_POST['soil_type'] ?? '');
    $soilPh = Security::sanitize($_POST['soil_ph'] ?? '');
    $nitrogenLevel = Security::sanitize($_POST['nitrogen_level'] ?? '');
    $phosphorusLevel = Security::sanitize($_POST['phosphorus_level'] ?? '');
    $potassiumLevel = Security::sanitize($_POST['potassium_level'] ?? '');
    $irrigationMethod = Security::sanitize($_POST['irrigation_method'] ?? '');
    $farmSize = Security::sanitize($_POST['farm_size'] ?? '');
    $sizeUnit = Security::sanitize($_POST['size_unit'] ?? 'hectares');
    
    // Validation
    $errors = [];
    
    if (empty($farmName)) {
        $errors[] = 'Farm name is required';
    }
    
    if (!Security::validateCoordinates($latitude, $longitude)) {
        $errors[] = 'Invalid GPS coordinates';
    }
    
    if (empty($primaryCrop)) {
        $errors[] = 'Crop type is required';
    }
    
    if (!Security::validateDate($plantingDate)) {
        $errors[] = 'Invalid planting date';
    }
    
    if (!Security::validateNumeric($farmSize, 0.01, 10000)) {
        $errors[] = 'Farm size must be between 0.01 and 10000';
    }
    
    if (!empty($soilPh) && !Security::validateNumeric($soilPh, 0, 14)) {
        $errors[] = 'Soil pH must be between 0 and 14';
    }
    
    // Handle file upload
    $farmPhoto = null;
    if (isset($_FILES['farm_photo']) && $_FILES['farm_photo']['error'] === UPLOAD_ERR_OK) {
        $validation = Security::validateFileUpload($_FILES['farm_photo']);
        if (!$validation['valid']) {
            $errors[] = $validation['error'];
        } else {
            $farmPhoto = Security::sanitizeFilename($_FILES['farm_photo']['name']);
            $uploadPath = UPLOADS_PATH . '/' . $farmPhoto;
            if (!move_uploaded_file($_FILES['farm_photo']['tmp_name'], $uploadPath)) {
                $errors[] = 'Failed to upload farm photo';
            }
        }
    }
    
    if (empty($errors)) {
        $farmData = [
            'user_id' => $session->getUserId(),
            'farm_name' => $farmName,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'altitude' => $altitude ?: null,
            'primary_crop' => $primaryCrop,
            'crop_variety' => $cropVariety ?: null,
            'planting_date' => $plantingDate,
            'soil_type' => $soilType ?: null,
            'soil_ph' => $soilPh ?: null,
            'nitrogen_level' => $nitrogenLevel ?: null,
            'phosphorus_level' => $phosphorusLevel ?: null,
            'potassium_level' => $potassiumLevel ?: null,
            'irrigation_method' => $irrigationMethod ?: null,
            'farm_size' => $farmSize,
            'size_unit' => $sizeUnit,
            'is_active' => 1,
            'is_verified' => 0
        ];
        
        if ($farmPhoto) {
            $farmData['farm_photo'] = $farmPhoto;
        }
        
        if ($action === 'edit' && $farmId) {
            // Update existing farm
            $success = $db->update('farms', $farmData, 'id = ? AND user_id = ?', [$farmId, $session->getUserId()]);
            if ($success) {
                $session->setFlash('success', 'Farm updated successfully!');
                header('Location: ' . APP_URL . '/public/farms.php');
                exit;
            } else {
                $errors[] = 'Failed to update farm';
            }
        } else {
            // Add new farm
            $newFarmId = $db->insert('farms', $farmData);
            if ($newFarmId) {
                Security::logSecurityEvent('farm_created', [
                    'user_id' => $session->getUserId(),
                    'farm_id' => $newFarmId,
                    'farm_name' => $farmName
                ]);
                $session->setFlash('success', 'Farm registered successfully!');
                header('Location: ' . APP_URL . '/public/farms.php');
                exit;
            } else {
                $errors[] = 'Failed to register farm';
            }
        }
    }
    
    if (!empty($errors)) {
        $session->setFlash('error', implode('<br>', $errors));
    }
}

// Handle delete
if ($action === 'delete' && $farmId) {
    if (!isset($_GET['csrf_token']) || !Security::validateCsrfToken($_GET['csrf_token'])) {
        $session->setFlash('error', 'Invalid request. Please try again.');
        header('Location: ' . APP_URL . '/public/farms.php');
        exit;
    }
    
    // Soft delete
    $success = $db->update('farms', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ? AND user_id = ?', [$farmId, $session->getUserId()]);
    
    if ($success) {
        Security::logSecurityEvent('farm_deleted', [
            'user_id' => $session->getUserId(),
            'farm_id' => $farmId
        ]);
        $session->setFlash('success', 'Farm deleted successfully!');
    } else {
        $session->setFlash('error', 'Failed to delete farm');
    }
    
    header('Location: ' . APP_URL . '/public/farms.php');
    exit;
}

// Get farm data for edit/view
$farm = null;
if (($action === 'edit' || $action === 'view') && $farmId) {
    $farm = $db->fetchOne(
        "SELECT * FROM farms WHERE id = ? AND user_id = ? AND deleted_at IS NULL",
        [$farmId, $session->getUserId()]
    );
    
    if (!$farm) {
        $session->setFlash('error', 'Farm not found');
        header('Location: ' . APP_URL . '/public/farms.php');
        exit;
    }
}

// Get all user's farms for list view
$allFarms = $db->fetchAll(
    "SELECT * FROM farms WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC",
    [$session->getUserId()]
);
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: var(--spacing-xl);">
                <h1>My Farms</h1>
                <?php if ($action === 'list'): ?>
                    <a href="<?php echo APP_URL; ?>/public/farms.php?action=add" class="btn btn-primary">
                        ➕ Register New Farm
                    </a>
                <?php else: ?>
                    <a href="<?php echo APP_URL; ?>/public/farms.php" class="btn btn-outline">
                        ← Back to Farms
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if ($action === 'list'): ?>
                <!-- List View -->
                <?php if (empty($allFarms)): ?>
                    <div class="card">
                        <div class="card-body text-center" style="padding: var(--spacing-3xl);">
                            <div style="font-size: 4rem; margin-bottom: var(--spacing-lg);">🌾</div>
                            <h3 style="margin-bottom: var(--spacing-md);">No Farms Registered Yet</h3>
                            <p class="text-muted" style="margin-bottom: var(--spacing-xl);">
                                Register your first farm to start receiving personalized agricultural advisories.
                            </p>
                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=add" class="btn btn-primary btn-lg">
                                Register Your First Farm
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($allFarms as $farmItem): ?>
                            <div class="col-4">
                                <div class="card">
                                    <?php if ($farmItem['farm_photo']): ?>
                                        <img src="<?php echo UPLOADS_URL . '/' . htmlspecialchars($farmItem['farm_photo']); ?>" 
                                             alt="<?php echo htmlspecialchars($farmItem['farm_name']); ?>"
                                             style="width: 100%; height: 200px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <h4 style="margin-bottom: var(--spacing-sm);"><?php echo htmlspecialchars($farmItem['farm_name']); ?></h4>
                                        <p class="text-muted" style="font-size: var(--font-size-sm);">
                                            <strong>Crop:</strong> <?php echo htmlspecialchars($farmItem['primary_crop']); ?><br>
                                            <strong>Planted:</strong> <?php echo date('M d, Y', strtotime($farmItem['planting_date'])); ?><br>
                                            <strong>Size:</strong> <?php echo $farmItem['farm_size']; ?> <?php echo $farmItem['size_unit']; ?>
                                        </p>
                                        <div style="margin-top: var(--spacing-md);">
                                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=view&id=<?php echo $farmItem['id']; ?>" class="btn btn-sm btn-outline">
                                                View
                                            </a>
                                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=edit&id=<?php echo $farmItem['id']; ?>" class="btn btn-sm btn-outline">
                                                Edit
                                            </a>
                                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=delete&id=<?php echo $farmItem['id']; ?>&csrf_token=<?php echo Security::generateCsrfToken(); ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Are you sure you want to delete this farm?');">
                                                Delete
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
            <?php elseif ($action === 'add' || $action === 'edit'): ?>
                <!-- Add/Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?php echo $action === 'add' ? 'Register New Farm' : 'Edit Farm'; ?></h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="farm_name" class="form-label">Farm Name *</label>
                                        <input type="text" id="farm_name" name="farm_name" class="form-control" required
                                               value="<?php echo $farm ? htmlspecialchars($farm['farm_name']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="primary_crop" class="form-label">Primary Crop *</label>
                                        <select id="primary_crop" name="primary_crop" class="form-control" required>
                                            <option value="">Select Crop</option>
                                            <option value="maize" <?php echo $farm && $farm['primary_crop'] === 'maize' ? 'selected' : ''; ?>>Maize</option>
                                            <option value="rice" <?php echo $farm && $farm['primary_crop'] === 'rice' ? 'selected' : ''; ?>>Rice</option>
                                            <option value="cassava" <?php echo $farm && $farm['primary_crop'] === 'cassava' ? 'selected' : ''; ?>>Cassava</option>
                                            <option value="beans" <?php echo $farm && $farm['primary_crop'] === 'beans' ? 'selected' : ''; ?>>Beans</option>
                                            <option value="wheat" <?php echo $farm && $farm['primary_crop'] === 'wheat' ? 'selected' : ''; ?>>Wheat</option>
                                            <option value="sorghum" <?php echo $farm && $farm['primary_crop'] === 'sorghum' ? 'selected' : ''; ?>>Sorghum</option>
                                            <option value="millet" <?php echo $farm && $farm['primary_crop'] === 'millet' ? 'selected' : ''; ?>>Millet</option>
                                            <option value="potatoes" <?php echo $farm && $farm['primary_crop'] === 'potatoes' ? 'selected' : ''; ?>>Potatoes</option>
                                            <option value="tomatoes" <?php echo $farm && $farm['primary_crop'] === 'tomatoes' ? 'selected' : ''; ?>>Tomatoes</option>
                                            <option value="other" <?php echo $farm && $farm['primary_crop'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="latitude" class="form-label">Latitude *</label>
                                        <input type="number" id="latitude" name="latitude" class="form-control" step="any" required
                                               value="<?php echo $farm ? htmlspecialchars($farm['latitude']) : ''; ?>"
                                               placeholder="-1.2921">
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="longitude" class="form-label">Longitude *</label>
                                        <input type="number" id="longitude" name="longitude" class="form-control" step="any" required
                                               value="<?php echo $farm ? htmlspecialchars($farm['longitude']) : ''; ?>"
                                               placeholder="36.8219">
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="altitude" class="form-label">Altitude (m)</label>
                                        <input type="number" id="altitude" name="altitude" class="form-control" step="any"
                                               value="<?php echo $farm ? htmlspecialchars($farm['altitude']) : ''; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="crop_variety" class="form-label">Crop Variety</label>
                                        <input type="text" id="crop_variety" name="crop_variety" class="form-control"
                                               value="<?php echo $farm ? htmlspecialchars($farm['crop_variety']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="planting_date" class="form-label">Planting Date *</label>
                                        <input type="date" id="planting_date" name="planting_date" class="form-control" required
                                               value="<?php echo $farm ? htmlspecialchars($farm['planting_date']) : ''; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="farm_size" class="form-label">Farm Size *</label>
                                        <input type="number" id="farm_size" name="farm_size" class="form-control" step="0.01" required
                                               value="<?php echo $farm ? htmlspecialchars($farm['farm_size']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="size_unit" class="form-label">Unit *</label>
                                        <select id="size_unit" name="size_unit" class="form-control" required>
                                            <option value="hectares" <?php echo $farm && $farm['size_unit'] === 'hectares' ? 'selected' : ''; ?>>Hectares</option>
                                            <option value="acres" <?php echo $farm && $farm['size_unit'] === 'acres' ? 'selected' : ''; ?>>Acres</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="irrigation_method" class="form-label">Irrigation Method</label>
                                        <select id="irrigation_method" name="irrigation_method" class="form-control">
                                            <option value="">Select Method</option>
                                            <option value="rainfed" <?php echo $farm && $farm['irrigation_method'] === 'rainfed' ? 'selected' : ''; ?>>Rainfed</option>
                                            <option value="drip" <?php echo $farm && $farm['irrigation_method'] === 'drip' ? 'selected' : ''; ?>>Drip Irrigation</option>
                                            <option value="sprinkler" <?php echo $farm && $farm['irrigation_method'] === 'sprinkler' ? 'selected' : ''; ?>>Sprinkler</option>
                                            <option value="flood" <?php echo $farm && $farm['irrigation_method'] === 'flood' ? 'selected' : ''; ?>>Flood Irrigation</option>
                                            <option value="manual" <?php echo $farm && $farm['irrigation_method'] === 'manual' ? 'selected' : ''; ?>>Manual</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="soil_type" class="form-label">Soil Type</label>
                                        <select id="soil_type" name="soil_type" class="form-control">
                                            <option value="">Select Soil Type</option>
                                            <option value="sandy" <?php echo $farm && $farm['soil_type'] === 'sandy' ? 'selected' : ''; ?>>Sandy</option>
                                            <option value="loamy" <?php echo $farm && $farm['soil_type'] === 'loamy' ? 'selected' : ''; ?>>Loamy</option>
                                            <option value="clay" <?php echo $farm && $farm['soil_type'] === 'clay' ? 'selected' : ''; ?>>Clay</option>
                                            <option value="silty" <?php echo $farm && $farm['soil_type'] === 'silty' ? 'selected' : ''; ?>>Silty</option>
                                            <option value="peaty" <?php echo $farm && $farm['soil_type'] === 'peaty' ? 'selected' : ''; ?>>Peaty</option>
                                            <option value="chalky" <?php echo $farm && $farm['soil_type'] === 'chalky' ? 'selected' : ''; ?>>Chalky</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="soil_ph" class="form-label">Soil pH (0-14)</label>
                                        <input type="number" id="soil_ph" name="soil_ph" class="form-control" step="0.1" min="0" max="14"
                                               value="<?php echo $farm ? htmlspecialchars($farm['soil_ph']) : ''; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="nitrogen_level" class="form-label">Nitrogen Level (mg/kg)</label>
                                        <input type="number" id="nitrogen_level" name="nitrogen_level" class="form-control" step="0.01"
                                               value="<?php echo $farm ? htmlspecialchars($farm['nitrogen_level']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="phosphorus_level" class="form-label">Phosphorus Level (mg/kg)</label>
                                        <input type="number" id="phosphorus_level" name="phosphorus_level" class="form-control" step="0.01"
                                               value="<?php echo $farm ? htmlspecialchars($farm['phosphorus_level']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="potassium_level" class="form-label">Potassium Level (mg/kg)</label>
                                        <input type="number" id="potassium_level" name="potassium_level" class="form-control" step="0.01"
                                               value="<?php echo $farm ? htmlspecialchars($farm['potassium_level']) : ''; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="farm_photo" class="form-label">Farm Photo</label>
                                <input type="file" id="farm_photo" name="farm_photo" class="form-control" accept="image/*">
                                <small class="form-text">Upload a photo of your farm (optional)</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <?php echo $action === 'add' ? 'Register Farm' : 'Update Farm'; ?>
                            </button>
                            <a href="<?php echo APP_URL; ?>/public/farms.php" class="btn btn-outline">
                                Cancel
                            </a>
                        </form>
                    </div>
                </div>
                
            <?php elseif ($action === 'view'): ?>
                <!-- View Farm Details -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?php echo htmlspecialchars($farm['farm_name']); ?></h3>
                    </div>
                    <div class="card-body">
                        <?php if ($farm['farm_photo']): ?>
                            <img src="<?php echo UPLOADS_URL . '/' . htmlspecialchars($farm['farm_photo']); ?>" 
                                 alt="<?php echo htmlspecialchars($farm['farm_name']); ?>"
                                 style="width: 100%; max-height: 400px; object-fit: cover; margin-bottom: var(--spacing-xl);">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-6">
                                <h4 style="margin-bottom: var(--spacing-md);">Farm Information</h4>
                                <table class="table">
                                    <tr>
                                        <td><strong>Crop:</strong></td>
                                        <td><?php echo htmlspecialchars($farm['primary_crop']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Variety:</strong></td>
                                        <td><?php echo $farm['crop_variety'] ? htmlspecialchars($farm['crop_variety']) : 'Not specified'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Planting Date:</strong></td>
                                        <td><?php echo date('F d, Y', strtotime($farm['planting_date'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Farm Size:</strong></td>
                                        <td><?php echo $farm['farm_size']; ?> <?php echo $farm['size_unit']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Irrigation:</strong></td>
                                        <td><?php echo $farm['irrigation_method'] ? htmlspecialchars($farm['irrigation_method']) : 'Not specified'; ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-6">
                                <h4 style="margin-bottom: var(--spacing-md);">Location</h4>
                                <table class="table">
                                    <tr>
                                        <td><strong>Latitude:</strong></td>
                                        <td><?php echo htmlspecialchars($farm['latitude']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Longitude:</strong></td>
                                        <td><?php echo htmlspecialchars($farm['longitude']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Altitude:</strong></td>
                                        <td><?php echo $farm['altitude'] ? htmlspecialchars($farm['altitude']) . ' m' : 'Not specified'; ?></td>
                                    </tr>
                                </table>
                                
                                <h4 style="margin-bottom: var(--spacing-md);">Soil Information</h4>
                                <table class="table">
                                    <tr>
                                        <td><strong>Soil Type:</strong></td>
                                        <td><?php echo $farm['soil_type'] ? htmlspecialchars($farm['soil_type']) : 'Not specified'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>pH Level:</strong></td>
                                        <td><?php echo $farm['soil_ph'] ? htmlspecialchars($farm['soil_ph']) : 'Not specified'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nitrogen:</strong></td>
                                        <td><?php echo $farm['nitrogen_level'] ? htmlspecialchars($farm['nitrogen_level']) . ' mg/kg' : 'Not specified'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Phosphorus:</strong></td>
                                        <td><?php echo $farm['phosphorus_level'] ? htmlspecialchars($farm['phosphorus_level']) . ' mg/kg' : 'Not specified'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Potassium:</strong></td>
                                        <td><?php echo $farm['potassium_level'] ? htmlspecialchars($farm['potassium_level']) . ' mg/kg' : 'Not specified'; ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div style="margin-top: var(--spacing-xl);">
                            <a href="<?php echo APP_URL; ?>/public/farms.php?action=edit&id=<?php echo $farm['id']; ?>" class="btn btn-primary">
                                Edit Farm
                            </a>
                            <a href="<?php echo APP_URL; ?>/public/farms.php" class="btn btn-outline">
                                Back to Farms
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
