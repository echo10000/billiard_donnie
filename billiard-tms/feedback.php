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
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete' && ($user['role'] ?? '') === 'admin') {
        $stmt = $pdo->prepare('DELETE FROM feedback WHERE id = ?');
        $stmt->execute([(int)$_POST['feedback_id']]);
        flash('success', 'Feedback deleted.');
        header('Location: ' . $baseUrl . '/feedback.php?' . http_build_query(['q' => $_POST['q'] ?? '']));
        exit;
    }

    $category = $_POST['category'] ?? 'general';
    $rating = (int)($_POST['rating'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $allowedCategories = ['general', 'tournament', 'scoring', 'schedule', 'checkin', 'other'];

    if ($action === 'update' && ($user['role'] ?? '') === 'admin') {
        if (!in_array($category, $allowedCategories, true)) {
            $category = 'general';
        }
        if ($rating < 1 || $rating > 5 || $message === '') {
            flash('danger', 'Feedback needs a rating from 1 to 5 and a message.');
        } else {
            $stmt = $pdo->prepare('UPDATE feedback SET category = ?, rating = ?, message = ? WHERE id = ?');
            $stmt->execute([$category, $rating, $message, (int)$_POST['feedback_id']]);
            flash('success', 'Feedback updated.');
        }
        header('Location: ' . $baseUrl . '/feedback.php?' . http_build_query(['q' => $_POST['q'] ?? '']));
        exit;
    }

    if ($action === 'create') {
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
}

$recentFeedback = [];
if (($user['role'] ?? '') === 'admin') {
    $feedbackSql = 'SELECT f.id, f.category, f.rating, f.message, f.created_at, u.name
        FROM feedback f
        JOIN users u ON u.id = f.user_id
        WHERE 1 = 1';
    $feedbackParams = [];
    if ($search !== '') {
        $feedbackSql .= ' AND (u.name LIKE ? OR f.category LIKE ? OR f.rating LIKE ? OR f.message LIKE ? OR f.created_at LIKE ?)';
        $like = '%' . $search . '%';
        $feedbackParams = [$like, $like, $like, $like, $like];
    }
    $feedbackSql .= ' ORDER BY f.created_at DESC LIMIT 25';
    $recentStmt = $pdo->prepare($feedbackSql);
    $recentStmt->execute($feedbackParams);
    $recentFeedback = $recentStmt->fetchAll();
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
            <input type="hidden" name="action" value="create">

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
        <?php if (($user['role'] ?? '') === 'admin'): ?>
            <form method="get" class="mb-3">
                <label class="form-label text-white" for="feedbackSearch">Search Feedback</label>
                <div class="input-group">
                    <input class="form-control" id="feedbackSearch" name="q" value="<?= e($search) ?>" placeholder="Name, category, rating, message, or date">
                    <button class="btn btn-light" type="submit">Search</button>
                    <?php if ($search !== ''): ?>
                        <a class="btn btn-outline-light" href="<?= $baseUrl ?>/feedback.php">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
        <?php if ($recentFeedback): ?>
            <div class="activity-list">
                <?php foreach ($recentFeedback as $item): ?>
                    <div class="activity-item">
                        <form method="post" class="feedback-admin-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="feedback_id" value="<?= (int)$item['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($search) ?>">
                            <strong><?= e($item['name']) ?></strong>
                            <div class="row g-2 mt-2">
                                <div class="col-sm-7">
                                    <select class="form-select form-select-sm" name="category">
                                        <?php foreach ([
                                            'general' => 'General',
                                            'tournament' => 'Tournament Management',
                                            'scoring' => 'Live Scoring',
                                            'schedule' => 'Match Scheduling',
                                            'checkin' => 'Player Check-in',
                                            'other' => 'Other',
                                        ] as $value => $label): ?>
                                            <option value="<?= e($value) ?>" <?= $item['category'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-5">
                                    <select class="form-select form-select-sm" name="rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <option value="<?= $i ?>" <?= (int)$item['rating'] === $i ? 'selected' : '' ?>>Rating <?= $i ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <textarea class="form-control form-control-sm" name="message" rows="2" required><?= e($item['message']) ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-light">Save</button>
                                </div>
                            </div>
                        </form>
                        <div class="text-end">
                            <time class="small d-block mb-2" datetime="<?= e($item['created_at']) ?>"><?= e($item['created_at']) ?></time>
                            <form method="post" data-confirm="Delete this feedback?">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="feedback_id" value="<?= (int)$item['id'] ?>">
                                <input type="hidden" name="q" value="<?= e($search) ?>">
                                <button class="btn btn-sm btn-outline-light">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mb-0">Your note will be stored with your account and role so admins can review it later.</p>
        <?php endif; ?>
    </aside>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
