<?php
// Review one request and update its status (admin + staff). Does NOT change inventory.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin', 'staff']);
$pdo = db();
$id = (int)input('id');
$errors = [];
$st = $pdo->prepare('SELECT o.*, u.full_name, u.email, c.phone, rv.full_name reviewer FROM orders o JOIN users u ON u.id = o.user_id LEFT JOIN customers c ON c.user_id = u.id LEFT JOIN users rv ON rv.id = o.reviewed_by WHERE o.id = ?');
$st->execute([$id]);
$o = $st->fetch();
if (!$o) {
  flash('error', 'Request not found.');
  redirect(url('admin/orders/index.php'));
}

if (is_post()) {
  csrf_verify();
  $new = input('status');
  $notes = input('admin_notes');
  $reason = input('rejection_reason');
  if (!in_array($new, order_statuses(), true)) {
    $errors[] = 'Invalid status.';
  }
  if ($o['status'] === 'cancelled') {
    $errors[] = 'Cancelled requests cannot be changed.';
  }
  if ($new === 'rejected' && mb_strlen($reason) < 3) {
    $errors[] = 'Enter a reason when rejecting a request.';
  }
  if (mb_strlen($notes) > 500 || mb_strlen($reason) > 255) {
    $errors[] = 'Notes or reason are too long.';
  }
  if (!$errors) {
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE orders SET status = ?, admin_notes = ?, rejection_reason = ?, reviewed_by = ? WHERE id = ?')
      ->execute([$new, $notes ?: null, $new === 'rejected' ? $reason : null, $_SESSION['user_id'], $id]);
    if ($new !== $o['status']) {
      create_notification((int)$o['user_id'], 'Order status updated', $o['order_number'] . ' is now ' . label($new) . '.', 'customer/order_view.php?id=' . $id);
    }
    $pdo->commit();
    if ($new !== $o['status']) {
      audit('Order Status Changed', 'Order ' . $o['order_number'] . ': ' . $o['status'] . ' to ' . $new . '.');
    } else {
      audit('Order Notes Updated', 'Notes updated on order ' . $o['order_number'] . '.');
    }
    flash('success', 'Request updated.');
    redirect_back();
  }
  $o = array_merge($o, ['admin_notes' => $notes, 'rejection_reason' => $reason]);
}
$items = $pdo->prepare('SELECT od.quantity, od.unit_price, p.name, p.quantity stock FROM order_details od JOIN products p ON p.id = od.product_id WHERE od.order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();
$ver = $pdo->prepare('SELECT verification_type, status, remarks FROM verification_records WHERE user_id = ? ORDER BY id DESC LIMIT 1');
$ver->execute([$o['user_id']]);
$ver = $ver->fetch();
$pageTitle = 'Review ' . $o['order_number'];
require dirname(__DIR__, 2) . '/includes/header.php';
$locked = $o['status'] === 'cancelled';
?>
<?php if ($errors): ?><div class="alert alert-danger">
    <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between"><span><?= e($o['order_number']) ?></span><?= badge($o['status']) ?></div>
      <div class="card-body">
        <table class="table table-sm">
          <thead>
            <tr>
              <th>Item</th>
              <th>Qty</th>
              <th>Sample price</th>
              <th>Stock on record</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $i): ?><tr>
                <td><?= e($i['name']) ?></td>
                <td><?= (int)$i['quantity'] ?></td>
                <td><?= money($i['unit_price']) ?></td>
                <td><?= (int)$i['stock'] ?></td>
              </tr><?php endforeach; ?></tbody>
        </table>
        <p class="mb-1"><strong>Customer notes:</strong> <?= e($o['customer_notes']) ?></p>
        <p class="small text-muted mb-0">Submitted <?= e($o['created_at']) ?><?= $o['reviewer'] ? ' &middot; Last reviewed by ' . e($o['reviewer']) : '' ?></p>
      </div>
    </div>
    <div class="card">
      <div class="card-header">Customer</div>
      <div class="card-body small">
        <div><strong><?= e($o['full_name']) ?></strong> &middot; <?= e($o['email']) ?> &middot; <?= e($o['phone'] ?? 'no phone') ?></div>
        <div class="mt-2">Verification: <?= badge($ver['status'] ?? 'not_submitted') ?> <?= e($ver['verification_type'] ?? '') ?> <?= $ver && $ver['remarks'] ? '<span class="text-muted"> - ' . e($ver['remarks']) . '</span>' : '' ?></div>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Update request</div>
      <div class="card-body">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select" <?= $locked ? 'disabled' : '' ?>><?php foreach (order_statuses() as $s): ?><option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?></select></div>
          <div class="mb-2"><label class="form-label">Administrative notes</label><textarea name="admin_notes" rows="3" maxlength="500" class="form-control" <?= $locked ? 'disabled' : '' ?>><?= e($o['admin_notes']) ?></textarea></div>
          <div class="mb-3"><label class="form-label">Reason for rejection (required if rejected)</label><input name="rejection_reason" maxlength="255" class="form-control" <?= $locked ? 'disabled' : '' ?> value="<?= e($o['rejection_reason']) ?>"></div>
          <div class="alert alert-warning small">"Approved for Simulation" is an academic workflow status only. It is not legal authorization, and stock is not deducted automatically.</div>
          <?php if (!$locked): ?><button class="btn btn-navy">Save update</button><?php endif; ?> <a class="btn btn-light" href="<?= e(url(is_admin() ? 'admin/orders/index.php' : 'staff/orders.php')) ?>">Back</a>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>