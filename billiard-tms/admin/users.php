<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin']);
$baseUrl = rtrim(BASE_URL, '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            trim($_POST['name'] ?? ''),
            trim($_POST['email'] ?? ''),
            password_hash($_POST['password'] ?: 'password123', PASSWORD_BCRYPT),
            $_POST['role'] ?? 'player',
        ]);
        logAction($pdo, current_user()['id'], 'Added user ' . ($_POST['email'] ?? ''));
        flash('success', 'User added.');
    } elseif ($action === 'role') {
        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$_POST['role'], (int)$_POST['user_id']]);
        flash('success', 'Role updated.');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ? AND id <> ?');
        $stmt->execute([(int)$_POST['user_id'], current_user()['id']]);
        flash('success', 'User deleted if not currently signed in.');
    } elseif ($action === 'reset') {
        $temp = 'Temp' . random_int(100000, 999999);
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($temp, PASSWORD_BCRYPT), (int)$_POST['user_id']]);
        flash('warning', 'Temporary password: ' . $temp);
    }
    header('Location: ' . $baseUrl . '/admin/users.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$total = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$stmt = $pdo->prepare('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?');
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header d-flex justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Users</h1>
        <p class="text-muted mb-0">Manage accounts and role access for tournament staff and players.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#addUser">Add User</button>
</div>

<div class="collapse mb-4" id="addUser">
    <div class="card"><div class="card-body">
        <h2 class="h5 mb-3">Add User</h2>
        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="add">
            <div class="col-md-3"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
            <div class="col-md-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
            <div class="col-md-2"><label class="form-label">Password</label><input class="form-control" name="password" value="password123"></div>
            <div class="col-md-2"><label class="form-label">Role</label><select class="form-select" name="role"><?php foreach (['admin','director','scorekeeper','player'] as $r): ?><option value="<?= $r ?>"><?= $r ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-success w-100">Save</button></div>
        </form>
    </div></div>
</div>

<?php if ($users): ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?= e($u['name']) ?></strong></td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <form method="post" class="action-stack justify-content-start">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <select class="form-select form-select-sm" name="role">
                                <?php foreach (['admin','director','scorekeeper','player'] as $r): ?>
                                    <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Save</button>
                        </form>
                    </td>
                    <td><?= e($u['created_at']) ?></td>
                    <td>
                        <div class="action-stack">
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="reset">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button class="btn btn-sm btn-outline-warning">Reset Password</button>
                            </form>
                            <form method="post" data-confirm="Delete this user?">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <strong>No users found</strong>
        <span>Add the first account to begin assigning tournament roles.</span>
    </div>
<?php endif; ?>
<?php $pages = (int)ceil($total / $perPage); if ($pages > 1): ?>
    <nav class="mt-3"><ul class="pagination">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul></nav>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
