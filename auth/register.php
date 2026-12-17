<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth_layout.php';
if (is_logged_in()) {
    redirect(dashboard_url(user_role()));
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => ''];
if (is_post()) {
    csrf_verify();
    $old = ['full_name' => input('full_name'), 'email' => strtolower(input('email')), 'phone' => input('phone'), 'address' => input('address')];
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';

    if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Full name must be 2 to 100 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $old['phone'])) {
        $errors[] = 'Phone may only contain digits, spaces, + - ( ).';
    }
    if (mb_strlen($old['address']) > 255) {
        $errors[] = 'Address is too long.';
    }
    $errors = array_merge($errors, password_errors($pw));
    if ($pw !== $pw2) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();                              // users + customers must succeed together
            $pdo->prepare('INSERT INTO users (role, full_name, email, password_hash) VALUES ("customer",?,?,?)')
                ->execute([$old['full_name'], $old['email'], password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO customers (user_id, phone, address) VALUES (?,?,?)')
                ->execute([$uid, $old['phone'] ?: null, $old['address'] ?: null]);
            $pdo->commit();
            audit('Account Registered', 'New customer registered: ' . $old['email'], $uid);
            flash('success', 'Account created. You can now log in.');
            redirect(url('auth/login.php'));
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getCode() === '23000' ? 'That email is already registered.' : 'Registration failed. Please try again.';
            if ($e->getCode() !== '23000') {
                error_log($e->getMessage());
            }
        }
    }
}
auth_header('Register', 'auth-background-page');
?>
<h5 class="mb-3">Create a customer account</h5>
<?php if ($errors): ?><div class="alert alert-danger mb-3">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div><?php endif; ?>
<form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-2"><label class="form-label">Full name</label><input name="full_name" class="form-control" required maxlength="100" value="<?= e($old['full_name']) ?>"></div>
    <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required maxlength="150" value="<?= e($old['email']) ?>"></div>
    <div class="row g-2 mb-2">
        <div class="col-sm-5"><label class="form-label">Phone <span class="text-muted">(optional)</span></label><input name="phone" class="form-control" maxlength="30" value="<?= e($old['phone']) ?>"></div>
        <div class="col-sm-7"><label class="form-label">Address <span class="text-muted">(optional)</span></label><input name="address" class="form-control" maxlength="255" value="<?= e($old['address']) ?>"></div>
    </div>
    <div class="mb-2"><label class="form-label">Password</label><input type="password" name="password" id="pw" class="form-control" required minlength="12">
        <div id="pwHint" class="form-text">Use 12+ characters with upper case, lower case, a number, and a special character.</div>
    </div>
    <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" name="password2" class="form-control" required></div>
    <button class="btn btn-navy w-100">Create account</button>
</form>
<p class="text-center mt-3 mb-0 small">Already registered? <a href="<?= e(url('auth/login.php')) ?>">Log in</a></p>
<?php auth_footer(); ?>