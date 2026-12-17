<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['staff']);
$pdo = db();
$inv = $pdo->query('SELECT COUNT(*) products, COALESCE(SUM(quantity),0) units,
    SUM(quantity <= low_stock_threshold AND quantity > 0) low, SUM(quantity = 0) out_of_stock FROM products WHERE is_deleted = 0')->fetch();
$pending = (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status IN ("pending","under_review")')->fetchColumn();
$low = $pdo->query('SELECT p.id, p.name, p.quantity, p.low_stock_threshold FROM products p WHERE p.is_deleted = 0 AND p.quantity <= p.low_stock_threshold ORDER BY p.quantity LIMIT 6')->fetchAll();
$recent = $pdo->query('SELECT o.id, o.order_number, o.status, o.updated_at, u.full_name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.updated_at DESC LIMIT 6')->fetchAll();
$pageTitle = 'Staff Dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3">
    <div class="card stat">
      <div class="num"><?= (int)$inv['products'] ?></div>
      <div class="lbl">Products on record</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card stat ok">
      <div class="num"><?= (int)$inv['units'] ?></div>
      <div class="lbl">Total units in stock</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card stat warn">
      <div class="num"><?= (int)$inv['low'] + (int)$inv['out_of_stock'] ?></div>
      <div class="lbl">Low or out of stock</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card stat bad">
      <div class="num"><?= $pending ?></div>
      <div class="lbl">Requests needing review</div>
    </div>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">Stock to check <a class="small" href="<?= e(url('staff/inventory.php')) ?>">Open inventory</a></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead>
            <tr>
              <th>Product</th>
              <th>On hand</th>
              <th>Alert at</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($low as $r): ?><tr class="low-stock">
                <td><?= e($r['name']) ?></td>
                <td><?= (int)$r['quantity'] ?></td>
                <td><?= (int)$r['low_stock_threshold'] ?></td>
              </tr><?php endforeach; ?>
            <?php if (!$low): ?><tr>
                <td colspan="3" class="text-muted">All products are above their alert level.</td>
              </tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">Recent request updates <a class="small" href="<?= e(url('staff/orders.php')) ?>">All requests</a></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
          <thead>
            <tr>
              <th>Request</th>
              <th>Customer</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $r): ?><tr>
                <td><a href="<?= e(url('admin/orders/view.php?id=' . $r['id'])) ?>"><?= e($r['order_number']) ?></a></td>
                <td><?= e($r['full_name']) ?></td>
                <td><?= badge($r['status']) ?></td>
              </tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>