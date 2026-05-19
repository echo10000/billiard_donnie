<?php
define('ALLOWED', true);
require_once __DIR__ . '/includes/auth.php';
require_login();

$baseUrl = rtrim(BASE_URL, '/');
$user = current_user();

function ensureFeedbackTable(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS feedback (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        category ENUM('general','tournament','scoring','schedule','checkin','other') NOT NULL DEFAULT 'general',
        rating TINYINT UNSIGNED NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_feedback_user_id (user_id),
        KEY idx_feedback_created_at (created_at),
        CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) REFERENCES users (id)
            ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB");
}

ensureFeedbackTable($pdo);

$category = 'general';
$rating = 5;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);

    $category = $_POST['category'] ?? 'general';
    $rating = (int)($_POST['rating'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $allowedCategories = ['general', 'tournament', 'scoring', 'schedule', 'checkin', 'other'];

    if (!in_array($category, $allowedCategories, true)) {
        $category = 'general';
    }

    if ($rating < 1 || $rating > 5) {
        flash('danger', 'Choose a rating from 1 to 5.');
    } elseif ($message === '') {
        flash('danger', 'Please enter your feedback.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO feedback (user_id, category, rating, message) VALUES (?, ?, ?, ?)');
        $stmt->execute([(int)$user['id'], $category, $rating, $message]);
        flash('success', 'Thank you. Your feedback has been submitted.');
        header('Location: ' . $baseUrl . '/feedback.php');
        exit;
    }
}

$recentFeedback = [];
if (($user['role'] ?? '') === 'admin') {
    $recentFeedback = $pdo->query('SELECT f.category, f.rating, f.message, f.created_at, u.name
        FROM feedback f
        JOIN users u ON u.id = f.user_id
        ORDER BY f.created_at DESC
        LIMIT 5')->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-0">Feedback</h1>
        <p class="text-muted mb-0">Share what would make tournament day smoother.</p>
    </div>
    <span class="badge text-bg-success"><?= e(ucfirst($user['role'])) ?></span>
</div>

<div class="feedback-layout">
    <section class="feedback-card">
        <h2 class="h5 mb-3">Send Feedback</h2>
        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="col-md-6">
                <label class="form-label" for="category">Category</label>
                <select class="form-select" id="category" name="category" required>
                    <?php foreach ([
                        'general' => 'General',
                        'tournament' => 'Tournament Management',
                        'scoring' => 'Live Scoring',
                        'schedule' => 'Match Scheduling',
                        'checkin' => 'Player Check-in',
                        'other' => 'Other',
                    ] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $category === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Rating</label>
                <div class="rating-options">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <input type="radio" id="rating<?= $i ?>" name="rating" value="<?= $i ?>" <?= (int)$rating === $i ? 'checked' : '' ?>>
                        <label for="rating<?= $i ?>"><?= $i ?></label>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label" for="message">Message</label>
                <textarea class="form-control" id="message" name="message" placeholder="Tell us what worked, what felt slow, or what should be clearer." required><?= e($message) ?></textarea>
            </div>

            <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-send me-1"></i> Submit Feedback
                </button>
            </div>
        </form>
    </section>

    <aside class="feedback-card feedback-side">
        <h2 class="h5 text-white mb-3">Tournament Operations</h2>
        <p class="mb-4">Feedback helps directors, scorekeepers, and admins improve brackets, table flow, check-in, and scoring screens.</p>
        <?php if ($recentFeedback): ?>
            <div class="activity-list">
                <?php foreach ($recentFeedback as $item): ?>
                    <div class="activity-item">
                        <div>
                            <strong><?= e($item['name']) ?></strong>
                            <div class="small"><?= e(ucfirst($item['category'])) ?>, rating <?= (int)$item['rating'] ?></div>
                        </div>
                        <time class="small" datetime="<?= e($item['created_at']) ?>"><?= e($item['created_at']) ?></time>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mb-0">Your note will be stored with your account and role so admins can review it later.</p>
        <?php endif; ?>
    </aside>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
