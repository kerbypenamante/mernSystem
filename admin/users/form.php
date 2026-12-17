<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$id = (int)input('id');
$errors = [];
$u = ['full_name' => '', 'email' => '', 'role' => 'staff', 'status' => 'active'];
if ($id) {
    $s = $pdo->prepare('SELECT id, full_name, email, role, status FROM users WHERE id = ? AND role IN ("admin","staff")');
    $s->execute([$id]);
    $u = $s->fetch();
    if (!$u) {
        flash('error', 'Account not found.');
        redirect(url('admin/users/index.php'));
    }
}
$self = $id === (int)$_SESSION['user_id'];

if (is_post()) {
    csrf_verify();
    $in = ['full_name' => input('full_name'), 'email' => strtolower(input('email')), 'role' => input('role'), 'status' => input('status')];
    $pw = $_POST['password'] ?? '';
    if ($self) {
        $in['role'] = $u['role'];
        $in['status'] = 'active';
    }   // cannot demote or lock yourself out
    if (mb_strlen($in['full_name']) < 2 || mb_strlen($in['full_name']) > 100) {
        $errors[] = 'Full name must be 2 to 100 characters.';
    }
    if (!$id && (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || strlen($in['email']) > 150)) {
        $errors[] = 'Enter a valid email.';
    }
    if (!in_array($in['role'], ['admin', 'staff'], true)) {
        $errors[] = 'Role must be Admin or Staff.';
    }
    if (!in_array($in['status'], ['active', 'inactive', 'suspended'], true)) {
        $errors[] = 'Invalid status.';
    }
    if (!$id || $pw !== '') {
        $errors = array_merge($errors, password_errors($pw));
    }
    if (!$errors) {
        try {
            if ($id) {
                $pdo->prepare('UPDATE users SET full_name = ?, role = ?, status = ? WHERE id = ?')->execute([$in['full_name'], $in['role'], $in['status'], $id]);
                if ($pw !== '') {
                    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                }
                audit('Staff Account Changed', 'Account #' . $id . ' updated: role ' . $in['role'] . ', status ' . $in['status'] . ($pw !== '' ? ', password reset' : '') . '.');
            } else {
                $pdo->prepare('INSERT INTO users (role, full_name, email, password_hash, status) VALUES (?,?,?,?,?)')->execute([$in['role'], $in['full_name'], $in['email'], password_hash($pw, PASSWORD_DEFAULT), $in['status']]);
                audit('Staff Account Created', ucfirst($in['role']) . ' account created for ' . $in['email'] . '.');
            }
            flash('success', 'Account saved.');
            redirect(url('admin/users/index.php'));
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'That email is already in use.' : 'Could not save the account.';
        }
    }
    $u = array_merge($u, $in);
}
$pageTitle = $id ? 'Edit Account' : 'Add Staff / Admin Account';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div><?php endif; ?>
<div class="card" style="max-width:640px">
    <div class="card-body">
        <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <div class="mb-2"><label class="form-label">Full name</label><input name="full_name" class="form-control" required maxlength="100" value="<?= e($u['full_name']) ?>"></div>
            <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required maxlength="150" <?= $id ? 'disabled' : '' ?> value="<?= e($u['email']) ?>"></div>
            <div class="row g-2 mb-2">
                <div class="col"><label class="form-label">Role</label><select name="role" class="form-select" <?= $self ? 'disabled' : '' ?>><?php foreach (['staff', 'admin'] as $r): ?><option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= e(label($r)) ?></option><?php endforeach; ?></select></div>
                <div class="col"><label class="form-label">Status</label><select name="status" class="form-select" <?= $self ? 'disabled' : '' ?>><?php foreach (['active', 'inactive', 'suspended'] as $s): ?><option value="<?= $s ?>" <?= $u['status'] === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="mb-3"><label class="form-label"><?= $id ? 'Reset password (leave blank to keep)' : 'Password' ?></label><input type="password" name="password" id="pw" class="form-control" minlength="12" <?= $id ? '' : 'required' ?>>
                <div id="pwHint" class="form-text">Use 12+ characters with upper case, lower case, a number, and a special character.</div>
            </div>
            <button class="btn btn-navy">Save account</button> <a class="btn btn-light" href="<?= e(url('admin/users/index.php')) ?>">Cancel</a>
        </form>
    </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>