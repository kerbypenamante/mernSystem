<?php
// View and manage one customer. Password hashes are never selected or shown.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$id = (int)input('id');
$errors = [];
$st = $pdo->prepare('SELECT u.id, u.full_name, u.email, u.status, u.created_at, u.last_login, c.phone, c.address FROM users u LEFT JOIN customers c ON c.user_id = u.id WHERE u.id = ? AND u.role = "customer"');
$st->execute([$id]);
$cu = $st->fetch();
if (!$cu) {
  flash('error', 'Customer not found.');
  redirect(url('admin/customers/index.php'));
}

if (is_post()) {
  csrf_verify();
  $name = input('full_name');
  $phone = input('phone');
  $addr = input('address');
  $status = input('status');
  if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    $errors[] = 'Full name must be 2 to 100 characters.';
  }
  if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $phone)) {
    $errors[] = 'Invalid phone number.';
  }
  if (mb_strlen($addr) > 255) {
    $errors[] = 'Address is too long.';
  }
  if (!in_array($status, ['active', 'inactive', 'suspended'], true)) {
    $errors[] = 'Invalid status.';
  }
  if (!$errors) {
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE users SET full_name = ?, status = ? WHERE id = ?')->execute([$name, $status, $id]);
    $pdo->prepare('UPDATE customers SET phone = ?, address = ? WHERE user_id = ?')->execute([$phone ?: null, $addr ?: null, $id]);
    $pdo->commit();
    audit('Customer Account Changed', 'Customer #' . $id . ' updated; status ' . $cu['status'] . ' to ' . $status . '.');
    flash('success', 'Customer updated.');
    redirect(url('admin/customers/index.php'));
  }
  $cu = array_merge($cu, ['full_name' => $name, 'phone' => $phone, 'address' => $addr, 'status' => $status]);
}
$orders = $pdo->prepare('SELECT id, order_number, status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 10');
$orders->execute([$id]);
$orders = $orders->fetchAll();
$vers = $pdo->prepare('SELECT verification_type, status, created_at FROM verification_records WHERE user_id = ? ORDER BY id DESC');
$vers->execute([$id]);
$vers = $vers->fetchAll();
$pageTitle = 'Manage Customer';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger">
    <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Profile</div>
      <div class="card-body">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <div class="mb-2"><label class="form-label">Email</label><input class="form-control" disabled value="<?= e($cu['email']) ?>"></div>
          <div class="mb-2"><label class="form-label">Full name</label><input name="full_name" class="form-control" required maxlength="100" value="<?= e($cu['full_name']) ?>"></div>
          <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control" maxlength="30" value="<?= e($cu['phone']) ?>"></div>
          <div class="mb-2"><label class="form-label">Address</label><input name="address" class="form-control" maxlength="255" value="<?= e($cu['address']) ?>"></div>
          <div class="mb-3"><label class="form-label">Account status</label><select name="status" class="form-select"><?php foreach (['active', 'inactive', 'suspended'] as $s): ?><option value="<?= $s ?>" <?= $cu['status'] === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?></select></div>
          <button class="btn btn-navy">Save changes</button> <a class="btn btn-light" href="<?= e(url('admin/customers/index.php')) ?>">Back</a>
        </form>
        <div class="small text-muted mt-3">Registered <?= e($cu['created_at']) ?> &middot; Last login <?= e($cu['last_login'] ?? 'never') ?></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header">Verification records</div>
      <ul class="list-group list-group-flush">
        <?php foreach ($vers as $v): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($v['verification_type']) ?></span><?= badge($v['status']) ?></li><?php endforeach; ?>
        <?php if (!$vers): ?><li class="list-group-item text-muted">Not submitted.</li><?php endif; ?></ul>
    </div>
    <div class="card">
      <div class="card-header">Recent requests</div>
      <ul class="list-group list-group-flush">
        <?php foreach ($orders as $o): ?><li class="list-group-item d-flex justify-content-between"><a href="<?= e(url('admin/orders/view.php?id=' . $o['id'])) ?>"><?= e($o['order_number']) ?></a><?= badge($o['status']) ?></li><?php endforeach; ?>
        <?php if (!$orders): ?><li class="list-group-item text-muted">No requests.</li><?php endif; ?></ul>
    </div>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>