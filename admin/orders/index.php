<?php
// Order request list for admin and staff.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin', 'staff']);
$pdo = db();
$q = input('q');
$status = input('status');
$from = input('from');
$to = input('to');
$where = ['1=1'];
$args = [];
if ($q !== '') {
  $where[] = '(o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
  array_push($args, "%$q%", "%$q%", "%$q%");
}
if (in_array($status, order_statuses(), true)) {
  $where[] = 'o.status = ?';
  $args[] = $status;
}
if (valid_date($from)) {
  $where[] = 'o.created_at >= ?';
  $args[] = $from . ' 00:00:00';
}
if (valid_date($to)) {
  $where[] = 'o.created_at <= ?';
  $args[] = $to . ' 23:59:59';
}
$W = implode(' AND ', $where);
$c = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id WHERE $W");
$c->execute($args);
$pg = paginate((int)$c->fetchColumn(), 10);
$st = $pdo->prepare("SELECT o.*, u.full_name, u.email,
  (SELECT COALESCE(SUM(od.quantity * od.unit_price),0) FROM order_details od WHERE od.order_id = o.id) total,
  COALESCE((SELECT v.status FROM verification_records v WHERE v.user_id = u.id ORDER BY v.id DESC LIMIT 1), 'not_submitted') verification
  FROM orders o JOIN users u ON u.id = o.user_id WHERE $W ORDER BY FIELD(o.status,'pending','under_review') DESC, o.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();
$pageTitle = 'Order Requests';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-3"><input name="q" class="form-control" placeholder="Request no., customer, email" value="<?= e($q) ?>"></div>
      <div class="col-md-2"><select name="status" class="form-select">
          <option value="">All statuses</option><?php foreach (order_statuses() as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?= e($from) ?>" title="From"></div>
      <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?= e($to) ?>" title="To"></div>
      <div class="col-md-3 d-flex gap-2"><button class="btn btn-navy">Filter</button><a class="btn btn-light" href="?">Reset</a></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Request no.</th>
          <th>Customer</th>
          <th>Sample total</th>
          <th>Verification</th>
          <th>Status</th>
          <th>Submitted</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?><tr>
            <td><?= e($r['order_number']) ?></td>
            <td><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['email']) ?></div>
            </td>
            <td><?= money($r['total']) ?></td>
            <td><?= badge($r['verification']) ?></td>
            <td><?= badge($r['status']) ?></td>
            <td class="small"><?= e($r['created_at']) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/orders/view.php?id=' . $r['id'])) ?>">Review</a></td>
          </tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr>
            <td colspan="7" class="text-center text-muted py-4">No order requests match.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white d-flex justify-content-between"><span class="small text-muted"><?= $pg['total'] ?> request(s)</span><?= pagination_html($pg) ?></div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>