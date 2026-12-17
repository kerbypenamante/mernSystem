<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'staff', 'customer']);
$pdo = db();
$uid = (int)$_SESSION['user_id'];
$isCustomer = user_role() === 'customer';
$errors = [];

if (is_post()) {
  csrf_verify();
  $action = input('action');
  if ($action === 'profile') {
    $name = input('full_name');
    $phone = input('phone');
    $addr = input('address');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
      $errors[] = 'Full name must be 2 to 100 characters.';
    }
    if ($isCustomer && $phone !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $phone)) {
      $errors[] = 'Invalid phone number.';
    }
    if (mb_strlen($addr) > 255) {
      $errors[] = 'Address is too long.';
    }
    if (!$errors) {
      $pdo->beginTransaction();
      $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?')->execute([$name, $uid]);
      if ($isCustomer) {
        $pdo->prepare('UPDATE customers SET phone = ?, address = ? WHERE user_id = ?')->execute([$phone ?: null, $addr ?: null, $uid]);
      }
      $pdo->commit();
      $_SESSION['name'] = $name;
      audit('Profile Updated', 'User updated own profile.');
      flash('success', 'Profile updated.');
      redirect_back();
    }
  } elseif ($action === 'password') {
    $cur = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $new2 = $_POST['new2'] ?? '';
    $hash = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $hash->execute([$uid]);
    if (!password_verify($cur, (string)$hash->fetchColumn())) {
      $errors[] = 'Current password is incorrect.';
    }
    $errors = array_merge($errors, password_errors($new));
    if ($new !== $new2) {
      $errors[] = 'New passwords do not match.';
    }
    if (!$errors) {
      $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
      session_regenerate_id(true);
      audit('Password Changed', 'User changed own password.');
      flash('success', 'Password changed.');
      redirect_back();
    }
  } elseif ($action === 'verification' && $isCustomer) {
    $type = input('verification_type');
    $note = input('customer_note');
    $types = ['Mock Age Declaration', 'Mock Parent Consent', 'Mock Student Record'];
    if (!in_array($type, $types, true)) {
      $errors[] = 'Choose a verification type.';
    }
    if (mb_strlen($note) > 255) {
      $errors[] = 'Note is too long.';
    }
    $open = $pdo->prepare('SELECT COUNT(*) FROM verification_records WHERE user_id = ? AND status = "pending_review"');
    $open->execute([$uid]);
    if ($open->fetchColumn() > 0) {
      $errors[] = 'You already have a verification record waiting for review.';
    }
    if (!$errors) {
      $pdo->beginTransaction();
      $pdo->prepare('INSERT INTO verification_records (user_id, verification_type, status, customer_note) VALUES (?,?,"pending_review",?)')->execute([$uid, $type, $note ?: null]);
      notify_roles(['admin'], 'New mock verification', ($_SESSION['name'] ?? 'A customer') . ' submitted ' . $type . '.', 'admin/verification/index.php');
      $pdo->commit();
      audit('Verification Submitted', 'Customer submitted mock verification: ' . $type);
      flash('success', 'Mock verification submitted for review.');
      redirect_back();
    }
  }
}

$st = $pdo->prepare('SELECT u.full_name, u.email, u.role, u.created_at, u.last_login, c.phone, c.address FROM users u LEFT JOIN customers c ON c.user_id = u.id WHERE u.id = ?');
$st->execute([$uid]);
$me = $st->fetch();
$vers = [];
if ($isCustomer) {
  $v = $pdo->prepare('SELECT * FROM verification_records WHERE user_id = ? ORDER BY id DESC');
  $v->execute([$uid]);
  $vers = $v->fetchAll();
}
$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger">
    <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div><?php endif; ?>
<div class="profile-hero mb-3">
  <div class="profile-avatar"><i class="bi bi-person-fill"></i></div>
  <div>
    <div class="profile-name"><?= e($me['full_name']) ?></div>
    <div class="profile-meta"><?= e($me['email']) ?> &middot; <?= badge($me['role']) ?></div>
  </div>
  <div class="profile-meta ms-lg-auto text-lg-end">
    Joined <?= e(date('M d, Y', strtotime($me['created_at']))) ?><br>
    <span class="text-muted">Last login <?= e($me['last_login'] ?? 'n/a') ?></span>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-person-badge me-2 text-primary"></i>Profile information</div>
      <div class="card-body">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
          <div class="mb-3"><label class="form-label">Email <span class="text-muted fw-normal">(cannot be changed)</span></label><input class="form-control" value="<?= e($me['email']) ?>" disabled></div>
          <div class="mb-3"><label class="form-label">Full name</label><input name="full_name" class="form-control" required maxlength="100" value="<?= e($me['full_name']) ?>"></div>
          <?php if ($isCustomer): ?>
            <div class="mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" maxlength="30" value="<?= e($me['phone']) ?>"></div>
            <div class="mb-3"><label class="form-label">Address</label><input name="address" class="form-control" maxlength="255" value="<?= e($me['address']) ?>"></div>
          <?php endif; ?>
          <button class="btn btn-navy">Save changes</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-shield-lock me-2 text-primary"></i>Change password</div>
      <div class="card-body">
        <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="password">
          <div class="mb-3"><label class="form-label">Current password</label><input type="password" name="current" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">New password</label><input type="password" name="new" id="pw" class="form-control" required minlength="12">
            <div id="pwHint" class="form-text">Use 12+ characters with upper case, lower case, a number, and a special character.</div>
          </div>
          <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" name="new2" class="form-control" required></div>
          <button class="btn btn-navy">Change password</button>
        </form>
      </div>
    </div>
  </div>
  <?php if ($isCustomer): ?>
    <div class="col-12">
      <div class="card">
        <div class="card-header"><i class="bi bi-patch-check me-2 text-primary"></i>Mock verification <span class="text-muted fw-normal">(academic simulation)</span></div>
        <div class="card-body">
          <div class="alert alert-info small">Do not upload or type real ID numbers. This only creates a sample record for an administrator to review.</div>
          <form method="post" class="row g-2 mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="verification">
            <div class="col-md-4"><select name="verification_type" class="form-select" required>
                <option value="">Verification type...</option>
                <?php foreach (['Mock Age Declaration', 'Mock Parent Consent', 'Mock Student Record'] as $t): ?><option><?= e($t) ?></option><?php endforeach; ?>
              </select></div>
            <div class="col-md-6"><input name="customer_note" class="form-control" maxlength="255" placeholder="Short note (optional)"></div>
            <div class="col-md-2"><button class="btn btn-navy w-100">Submit</button></div>
          </form>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Type</th>
                  <th>Status</th>
                  <th>Submitted</th>
                  <th>Reviewer remarks</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($vers as $r): ?><tr>
                    <td><?= e($r['verification_type']) ?></td>
                    <td><?= badge($r['status']) ?></td>
                    <td><?= e($r['created_at']) ?></td>
                    <td><?= e($r['remarks'] ?? '-') ?></td>
                  </tr><?php endforeach; ?>
                <?php if (!$vers): ?><tr>
                    <td colspan="4" class="text-muted">Status: Not Submitted. Submit a mock record above.</td>
                  </tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>