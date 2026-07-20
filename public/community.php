<?php
$pageTitle = 'Community';
require_once __DIR__ . '/../includes/header.php';

// Check if user is logged in
if (!$isLoggedIn) {
    header('Location: ' . APP_URL . '/public/login.php');
    exit;
}

// Handle new topic creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_topic'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $title = Security::sanitize($_POST['title'] ?? '');
        $content = Security::sanitize($_POST['content'] ?? '');
        $category = Security::sanitize($_POST['category'] ?? 'general');
        
        $errors = [];
        
        if (empty($title)) {
            $errors[] = 'Title is required';
        }
        
        if (empty($content)) {
            $errors[] = 'Content is required';
        }
        
        if (strlen($title) < 5) {
            $errors[] = 'Title must be at least 5 characters';
        }
        
        if (strlen($content) < 10) {
            $errors[] = 'Content must be at least 10 characters';
        }
        
        if (empty($errors)) {
            $topicId = $db->insert('forum_topics', [
                'user_id' => $session->getUserId(),
                'title' => $title,
                'content' => $content,
                'category' => $category,
                'is_pinned' => 0,
                'is_closed' => 0,
                'view_count' => 0,
                'reply_count' => 0
            ]);
            
            if ($topicId) {
                $session->setFlash('success', 'Topic created successfully!');
                header('Location: ' . APP_URL . '/public/community.php');
                exit;
            } else {
                $errors[] = 'Failed to create topic';
            }
        }
        
        if (!empty($errors)) {
            $session->setFlash('error', implode('<br>', $errors));
        }
    }
}

// Handle reply creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_reply'])) {
    if (!isset($_POST['csrf_token']) || !Security::validateCsrfToken($_POST['csrf_token'])) {
        $session->setFlash('error', 'Invalid request');
    } else {
        $topicId = $_POST['topic_id'] ?? null;
        $content = Security::sanitize($_POST['content'] ?? '');
        
        $errors = [];
        
        if (!$topicId) {
            $errors[] = 'Topic ID is required';
        }
        
        if (empty($content)) {
            $errors[] = 'Content is required';
        }
        
        if (strlen($content) < 10) {
            $errors[] = 'Content must be at least 10 characters';
        }
        
        if (empty($errors)) {
            // Check if topic exists and is not closed
            $topic = $db->fetchOne("SELECT * FROM forum_topics WHERE id = ?", [$topicId]);
            
            if (!$topic) {
                $errors[] = 'Topic not found';
            } elseif ($topic['is_closed']) {
                $errors[] = 'This topic is closed for replies';
            } else {
                $replyId = $db->insert('forum_replies', [
                    'topic_id' => $topicId,
                    'user_id' => $session->getUserId(),
                    'content' => $content,
                    'is_solution' => 0,
                    'is_approved' => 1
                ]);
                
                if ($replyId) {
                    // Update reply count
                    $db->update('forum_topics', ['reply_count' => $topic['reply_count'] + 1], 'id = ?', [$topicId]);
                    $session->setFlash('success', 'Reply posted successfully!');
                    header('Location: ' . APP_URL . '/public/community.php?topic=' . $topicId);
                    exit;
                } else {
                    $errors[] = 'Failed to post reply';
                }
            }
        }
        
        if (!empty($errors)) {
            $session->setFlash('error', implode('<br>', $errors));
        }
    }
}

// Get filter parameters
$categoryFilter = $_GET['category'] ?? '';
$selectedTopicId = $_GET['topic'] ?? null;

// Build query
$whereClause = "1=1";
$params = [];

if ($categoryFilter) {
    $whereClause .= " AND category = ?";
    $params[] = $categoryFilter;
}

// Get topics
$topics = $db->fetchAll(
    "SELECT t.*, u.full_name, u.profile_photo,
     (SELECT COUNT(*) FROM forum_replies WHERE topic_id = t.id) as reply_count
     FROM forum_topics t
     JOIN users u ON t.user_id = u.id
     WHERE {$whereClause}
     ORDER BY t.is_pinned DESC, t.updated_at DESC
     LIMIT 50",
    $params
);

// Get selected topic with replies
$selectedTopic = null;
$replies = [];

if ($selectedTopicId) {
    $selectedTopic = $db->fetchOne(
        "SELECT t.*, u.full_name, u.profile_photo, u.role
         FROM forum_topics t
         JOIN users u ON t.user_id = u.id
         WHERE t.id = ?",
        [$selectedTopicId]
    );
    
    if ($selectedTopic) {
        // Increment view count
        $db->update('forum_topics', ['view_count' => $selectedTopic['view_count'] + 1], 'id = ?', [$selectedTopicId]);
        
        // Get replies
        $replies = $db->fetchAll(
            "SELECT r.*, u.full_name, u.profile_photo, u.role
             FROM forum_replies r
             JOIN users u ON r.user_id = u.id
             WHERE r.topic_id = ? AND r.is_approved = 1
             ORDER BY r.is_solution DESC, r.created_at ASC",
            [$selectedTopicId]
        );
    }
}

// Get categories
$categories = $db->fetchAll("SELECT DISTINCT category FROM forum_topics ORDER BY category");
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row">
        <div class="col-12">
            <h1 style="margin-bottom: var(--spacing-xl);">Community Forum</h1>
            
            <div class="row">
                <!-- Topics List -->
                <div class="col-8">
                    <?php if ($selectedTopic): ?>
                        <!-- Single Topic View -->
                        <div class="card" style="margin-bottom: var(--spacing-xl);">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h3 class="card-title"><?php echo htmlspecialchars($selectedTopic['title']); ?></h3>
                                <a href="<?php echo APP_URL; ?>/public/community.php" class="btn btn-sm btn-outline">
                                    ← Back to Topics
                                </a>
                            </div>
                            <div class="card-body">
                                <div class="d-flex align-items-start" style="margin-bottom: var(--spacing-lg);">
                                    <div style="margin-right: var(--spacing-md);">
                                        <?php if ($selectedTopic['profile_photo']): ?>
                                            <img src="<?php echo UPLOADS_URL . '/' . htmlspecialchars($selectedTopic['profile_photo']); ?>" 
                                                 alt="Avatar"
                                                 style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                            <div style="width: 50px; height: 50px; border-radius: 50%; background-color: var(--color-gray-300); display: flex; align-items: center; justify-content: center;">
                                                👤
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="flex: 1;">
                                        <div class="d-flex justify-content-between align-items-center" style="margin-bottom: var(--spacing-sm);">
                                            <strong><?php echo htmlspecialchars($selectedTopic['full_name']); ?></strong>
                                            <span class="badge badge-<?php echo $selectedTopic['role'] === 'admin' ? 'danger' : ($selectedTopic['role'] === 'extension_officer' ? 'warning' : 'secondary'); ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $selectedTopic['role'])); ?>
                                            </span>
                                        </div>
                                        <p class="text-muted" style="font-size: var(--font-size-sm); margin-bottom: var(--spacing-sm);">
                                            <?php echo date('M d, Y H:i', strtotime($selectedTopic['created_at'])); ?> • 
                                            <?php echo $selectedTopic['view_count']; ?> views • 
                                            <?php echo count($replies); ?> replies
                                        </p>
                                        <div style="line-height: 1.8;">
                                            <?php echo nl2br(htmlspecialchars($selectedTopic['content'])); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if ($selectedTopic['is_closed']): ?>
                                    <div class="alert alert-warning">
                                        This topic is closed for new replies.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Replies -->
                        <?php foreach ($replies as $reply): ?>
                            <div class="card" style="margin-bottom: var(--spacing-lg); <?php echo $reply['is_solution'] ? 'border: 2px solid var(--color-success);' : ''; ?>">
                                <div class="card-body">
                                    <div class="d-flex align-items-start">
                                        <div style="margin-right: var(--spacing-md);">
                                            <?php if ($reply['profile_photo']): ?>
                                                <img src="<?php echo UPLOADS_URL . '/' . htmlspecialchars($reply['profile_photo']); ?>" 
                                                     alt="Avatar"
                                                     style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                            <?php else: ?>
                                                <div style="width: 40px; height: 40px; border-radius: 50%; background-color: var(--color-gray-300); display: flex; align-items: center; justify-content: center;">
                                                    👤
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div style="flex: 1;">
                                            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: var(--spacing-sm);">
                                                <strong><?php echo htmlspecialchars($reply['full_name']); ?></strong>
                                                <div>
                                                    <?php if ($reply['is_solution']): ?>
                                                        <span class="badge badge-success">✓ Solution</span>
                                                    <?php endif; ?>
                                                    <span class="badge badge-<?php echo $reply['role'] === 'admin' ? 'danger' : ($reply['role'] === 'extension_officer' ? 'warning' : 'secondary'); ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $reply['role'])); ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <p class="text-muted" style="font-size: var(--font-size-sm); margin-bottom: var(--spacing-sm);">
                                                <?php echo date('M d, Y H:i', strtotime($reply['created_at'])); ?>
                                            </p>
                                            <div style="line-height: 1.8;">
                                                <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Reply Form -->
                        <?php if (!$selectedTopic['is_closed']): ?>
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Post a Reply</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                                        <input type="hidden" name="create_reply" value="1">
                                        <input type="hidden" name="topic_id" value="<?php echo $selectedTopicId; ?>">
                                        
                                        <div class="form-group">
                                            <textarea name="content" class="form-control" rows="4" required minlength="10" placeholder="Write your reply..."></textarea>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            Post Reply
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <!-- Topics List View -->
                        <div class="card" style="margin-bottom: var(--spacing-xl);">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h3 class="card-title">Discussion Topics</h3>
                                <button class="btn btn-primary" onclick="document.getElementById('createTopicForm').style.display = 'block';">
                                    ➕ New Topic
                                </button>
                            </div>
                            <div class="card-body">
                                <!-- Create Topic Form -->
                                <div id="createTopicForm" style="display: none; margin-bottom: var(--spacing-xl); padding: var(--spacing-lg); background-color: var(--color-gray-50); border-radius: var(--border-radius-md);">
                                    <h4 style="margin-bottom: var(--spacing-md);">Create New Topic</h4>
                                    <form method="POST" action="">
                                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                                        <input type="hidden" name="create_topic" value="1">
                                        
                                        <div class="form-group">
                                            <label for="title" class="form-label">Title *</label>
                                            <input type="text" id="title" name="title" class="form-control" required minlength="5" placeholder="Enter a descriptive title">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="category" class="form-label">Category</label>
                                            <select id="category" name="category" class="form-control">
                                                <option value="general">General</option>
                                                <option value="crops">Crops & Farming</option>
                                                <option value="pests">Pests & Diseases</option>
                                                <option value="weather">Weather & Climate</option>
                                                <option value="market">Market & Prices</option>
                                                <option value="technology">Technology</option>
                                                <option value="success_stories">Success Stories</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="content" class="form-label">Content *</label>
                                            <textarea id="content" name="content" class="form-control" rows="6" required minlength="10" placeholder="Share your question, experience, or knowledge..."></textarea>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            Create Topic
                                        </button>
                                        <button type="button" class="btn btn-outline" onclick="document.getElementById('createTopicForm').style.display = 'none';">
                                            Cancel
                                        </button>
                                    </form>
                                </div>
                                
                                <?php if (empty($topics)): ?>
                                    <div class="text-center text-muted" style="padding: var(--spacing-2xl);">
                                        <p>No topics yet. Be the first to start a discussion!</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($topics as $topic): ?>
                                        <div class="card" style="margin-bottom: var(--spacing-md); cursor: pointer;" onclick="window.location.href='<?php echo APP_URL; ?>/public/community.php?topic=<?php echo $topic['id']; ?>';">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div style="flex: 1;">
                                                        <div class="d-flex align-items-center" style="margin-bottom: var(--spacing-sm);">
                                                            <?php if ($topic['is_pinned']): ?>
                                                                <span class="badge badge-warning" style="margin-right: var(--spacing-sm);">📌 Pinned</span>
                                                            <?php endif; ?>
                                                            <span class="badge badge-primary" style="margin-right: var(--spacing-sm);">
                                                                <?php echo ucfirst($topic['category']); ?>
                                                            </span>
                                                            <h5 style="margin: 0;"><?php echo htmlspecialchars($topic['title']); ?></h5>
                                                        </div>
                                                        <p class="text-muted" style="font-size: var(--font-size-sm); margin-bottom: var(--spacing-sm);">
                                                            By <?php echo htmlspecialchars($topic['full_name']); ?> • 
                                                            <?php echo date('M d, Y', strtotime($topic['created_at'])); ?>
                                                        </p>
                                                        <p class="text-muted" style="font-size: var(--font-size-sm); margin: 0;">
                                                            <?php echo htmlspecialchars(substr($topic['content'], 0, 150)); ?>...
                                                        </p>
                                                    </div>
                                                    <div class="text-center" style="margin-left: var(--spacing-lg); min-width: 80px;">
                                                        <div style="font-size: var(--font-size-xl); font-weight: 600;"><?php echo $topic['reply_count']; ?></div>
                                                        <div class="text-muted" style="font-size: var(--font-size-sm);">replies</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Sidebar -->
                <div class="col-4">
                    <!-- Categories -->
                    <div class="card" style="margin-bottom: var(--spacing-xl);">
                        <div class="card-header">
                            <h4 class="card-title">Categories</h4>
                        </div>
                        <div class="card-body">
                            <ul style="list-style: none; padding: 0;">
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php" class="<?php echo !$categoryFilter ? 'text-primary' : 'text-muted'; ?>">
                                        All Topics
                                    </a>
                                </li>
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php?category=general" class="<?php echo $categoryFilter === 'general' ? 'text-primary' : 'text-muted'; ?>">
                                        General
                                    </a>
                                </li>
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php?category=crops" class="<?php echo $categoryFilter === 'crops' ? 'text-primary' : 'text-muted'; ?>">
                                        Crops & Farming
                                    </a>
                                </li>
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php?category=pests" class="<?php echo $categoryFilter === 'pests' ? 'text-primary' : 'text-muted'; ?>">
                                        Pests & Diseases
                                    </a>
                                </li>
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php?category=weather" class="<?php echo $categoryFilter === 'weather' ? 'text-primary' : 'text-muted'; ?>">
                                        Weather & Climate
                                    </a>
                                </li>
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php?category=market" class="<?php echo $categoryFilter === 'market' ? 'text-primary' : 'text-muted'; ?>">
                                        Market & Prices
                                    </a>
                                </li>
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php?category=technology" class="<?php echo $categoryFilter === 'technology' ? 'text-primary' : 'text-muted'; ?>">
                                        Technology
                                    </a>
                                </li>
                                <li style="margin-bottom: var(--spacing-sm);">
                                    <a href="<?php echo APP_URL; ?>/public/community.php?category=success_stories" class="<?php echo $categoryFilter === 'success_stories' ? 'text-primary' : 'text-muted'; ?>">
                                        Success Stories
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Forum Guidelines -->
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Forum Guidelines</h4>
                        </div>
                        <div class="card-body">
                            <ul style="font-size: var(--font-size-sm); line-height: 1.8;">
                                <li>Be respectful and constructive</li>
                                <li>Share accurate information</li>
                                <li>Stay on topic</li>
                                <li>No spam or self-promotion</li>
                                <li>Report inappropriate content</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
