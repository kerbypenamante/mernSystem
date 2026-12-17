<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['customer']);
$pdo = db();
$uid = (int)$_SESSION['user_id'];
$q = $pdo->prepare('SELECT COUNT(*) total, SUM(status = "pending") pending, SUM(status = "approved_for_simulation") approved FROM orders WHERE user_id = ?');
$q->execute([$uid]);
$s = $q->fetch();
$available = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_deleted = 0 AND availability = "available"')->fetchColumn();
$featured = $pdo->query('SELECT p.*, c.name category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_deleted = 0 AND p.availability = "available" ORDER BY p.created_at DESC LIMIT 4')->fetchAll();
$o = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 5');
$o->execute([$uid]);
$orders = $o->fetchAll();
$pageTitle = 'My Dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3">
    <div class="card stat">
      <div class="num"><?= $available ?></div>
      <div class="lbl">Catalog listings available</div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat">
      <div class="num"><?= (int)$s['total'] ?></div>
      <div class="lbl">Requests submitted</div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat warn">
      <div class="num"><?= (int)$s['pending'] ?></div>
      <div class="lbl">Pending requests</div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat ok">
      <div class="num"><?= (int)$s['approved'] ?></div>
      <div class="lbl">Approved (simulation only)</div>
    </div>
  </div>
</div>
<h5 class="mb-2">Newest in the catalog</h5>
<div class="row g-3 mb-4">
  <?php foreach ($featured as $p): ?>
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100"><?= product_image_html($p['image'], 'product-img') ?>
        <div class="card-body">
          <div class="small text-muted"><?= e($p['category']) ?></div>
          <div class="fw-semibold"><?= e($p['name']) ?></div>
          <div><?= money($p['price']) ?></div>
        </div>
        <div class="card-footer bg-white border-0"><a class="btn btn-sm btn-navy w-100" href="<?= e(url('customer/product.php?id=' . $p['id'])) ?>">View details</a></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<div class="card">
  <div class="card-header d-flex justify-content-between">Recent requests <a class="small" href="<?= e(url('customer/orders.php')) ?>">Full history</a></div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead>
        <tr>
          <th>Request</th>
          <th>Date</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $r): ?><tr>
            <td><?= e($r['order_number']) ?></td>
            <td><?= e($r['created_at']) ?></td>
            <td><?= badge($r['status']) ?></td>
            <td><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('customer/order_view.php?id=' . $r['id'])) ?>">View</a></td>
          </tr><?php endforeach; ?>
        <?php if (!$orders): ?><tr>
            <td colspan="4" class="text-muted p-3">No requests yet. Browse the <a href="<?= e(url('customer/catalog.php')) ?>">catalog</a> to submit your first simulated request.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>