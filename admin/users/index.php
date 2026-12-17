<?php
// Staff and administrator accounts (admin only).
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();

if (is_post()) {
    csrf_verify();
    $id = (int)input('id');
    if ($id === (int)$_SESSION['user_id']) {
        flash('error', 'You cannot delete your own account.');
        redirect_back();
    }
    $s = $pdo->prepare('SELECT full_name FROM users WHERE id = ? AND role IN ("admin","staff")');
    $s->execute([$id]);
    $n = $s->fetchColumn();
    if ($n === false) {
        flash('error', 'Account not found.');
    } else {
        try {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            audit('Staff Account Deleted', 'Account #' . $id . ' (' . $n . ') deleted.');
            flash('success', 'Account deleted.');
        } catch (PDOException $e) {   // has inventory/order history: keep it, deactivate instead
            flash('error', 'This account has recorded activity and cannot be deleted. Set it to Inactive instead.');
        }
    }
    redirect_back();
}
$rows = $pdo->query('SELECT id, full_name, email, role, status, last_login, created_at FROM users WHERE role IN ("admin","staff") ORDER BY role, full_name')->fetchAll();
$pageTitle = 'Staff & Administrator Accounts';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-success" href="<?= e(url('admin/users/form.php')) ?>"><i class="bi bi-plus-lg"></i> Add account</a></div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last login</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td><strong><?= e($r['full_name']) ?></strong></td>
                        <td><?= e($r['email']) ?></td>
                        <td><?= badge($r['role']) ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="small"><?= e($r['last_login'] ?? 'never') ?></td>
                        <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/users/form.php?id=' . $r['id'])) ?>"><i class="bi bi-pencil"></i></a>
                            <?php if ((int)$r['id'] !== (int)$_SESSION['user_id']): ?><form method="post" class="d-inline" data-confirm="Delete account &quot;<?= e($r['full_name']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td>
                    </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>