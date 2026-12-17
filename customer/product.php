<?php
// Product details + simulated order request form.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['customer']);
$pdo = db();
$id = (int)input('id');
$uid = (int)$_SESSION['user_id'];
$errors = [];
$st = $pdo->prepare('SELECT p.*, c.name category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.is_deleted = 0');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
  flash('error', 'Product not found.');
  redirect(url('customer/catalog.php'));
}
$orderable = $p['availability'] === 'available' && $p['quantity'] > 0;

if (is_post()) {
  csrf_verify();
  $qty = input('quantity');
  $notes = input('customer_notes');
  if (!$orderable) {
    $errors[] = 'This item is not available for requests right now.';
  }
  if (!ctype_digit($qty) || (int)$qty < 1 || (int)$qty > 5) {
    $errors[] = 'Quantity must be between 1 and 5.';
  }
  if (mb_strlen($notes) < 5 || mb_strlen($notes) > 500) {
    $errors[] = 'Tell us the purpose of this simulated request (5 to 500 characters).';
  }
  if (input('declaration') !== '1') {
    $errors[] = 'You must confirm the academic simulation declaration.';
  }
  if (!$errors) {
    try {
      $pdo->beginTransaction();   // order header + line item must both be saved
      $num = 'NRF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
      $pdo->prepare('INSERT INTO orders (order_number, user_id, customer_notes) VALUES (?,?,?)')->execute([$num, $uid, $notes]);
      $oid = (int)$pdo->lastInsertId();
      $pdo->prepare('INSERT INTO order_details (order_id, product_id, quantity, unit_price) VALUES (?,?,?,?)')->execute([$oid, $id, (int)$qty, $p['price']]);
      notify_roles(['admin', 'staff'], 'New order request', $num . ' from ' . ($_SESSION['name'] ?? 'Customer') . '.', 'admin/orders/view.php?id=' . $oid);
      $pdo->commit();   // note: inventory is NOT deducted automatically
      audit('Order Submitted', 'Order request ' . $num . ' submitted for product #' . $id . ' x' . (int)$qty . '.');
      flash('success', 'Request ' . $num . ' submitted. Status: Pending.');
      redirect(url('customer/order_view.php?id=' . $oid));
    } catch (PDOException $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      error_log($e->getMessage());
      $errors[] = 'Could not submit the request. Please try again.';
    }
  }
}
$pageTitle = $p['name'];
require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger">
    <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card"><?= product_image_html($p['image'], 'product-img product-img-lg') ?>
      <div class="card-body">
        <div class="small text-muted"><?= e($p['category']) ?></div>
        <h4><?= e($p['name']) ?></h4>
        <div class="mb-2"><?= e($p['brand']) ?> &middot; Model <?= e($p['model'] ?: 'n/a') ?></div>
        <p><?= nl2br(e($p['description'])) ?></p>
        <div class="d-flex gap-3 align-items-center"><span class="fs-5 fw-semibold"><?= money($p['price']) ?></span><span class="small text-muted">(display-only sample price)</span>
          <?= $orderable ? badge('available') : '<span class="badge bg-secondary">Not available</span>' ?></div>
        <div class="small text-muted mt-2">Quantity on record: <?= (int)$p['quantity'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Submit a simulated order request</div>
      <div class="card-body">
        <?php if ($orderable): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <div class="mb-2"><label class="form-label">Quantity (1 to 5)</label><input type="number" name="quantity" min="1" max="5" value="1" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Purpose of this request</label><textarea name="customer_notes" rows="3" class="form-control" required minlength="5" maxlength="500" placeholder="Example: class demonstration of the ordering workflow"></textarea></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="declaration" value="1" id="decl" required><label class="form-check-label small" for="decl">I understand this is an academic simulation. No payment, shipping or real purchase happens, and approval is only a workflow status.</label></div>
            <button class="btn btn-navy">Submit request</button>
          </form>
        <?php else: ?><p class="text-muted mb-0">This item cannot be requested right now.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>