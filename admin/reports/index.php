<?php
// Printable reports with search and date filter. Report SQL is fixed in code; only values are bound.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$reports = [
  'users' => ['Registered users', 'SELECT u.id AS ID, u.full_name AS Name, u.email AS Email, u.role AS Role, u.status AS Status, u.created_at AS Registered FROM users u WHERE 1=1', 'u.created_at', ['u.full_name', 'u.email'], 'u.id'],
  'products' => ['Product records', 'SELECT p.id AS ID, p.name AS Product, c.name AS Category, p.brand AS Brand, p.model AS Model, p.price AS Price, p.quantity AS Quantity, p.availability AS Availability, p.created_at AS Added FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_deleted = 0', 'p.created_at', ['p.name', 'p.brand', 'c.name'], 'p.id'],
  'inventory' => ['Inventory summary', 'SELECT p.id AS ID, p.name AS Product, p.quantity AS OnRecord, p.low_stock_threshold AS AlertLevel, CASE WHEN p.quantity = 0 THEN "Out of stock" WHEN p.quantity <= p.low_stock_threshold THEN "Low stock" ELSE "OK" END AS Level, p.updated_at AS LastUpdated FROM products p WHERE p.is_deleted = 0', 'p.updated_at', ['p.name'], 'p.quantity'],
  'orders' => ['Order request summary', 'SELECT o.order_number AS Request, u.full_name AS Customer, o.status AS Status, (SELECT COALESCE(SUM(od.quantity),0) FROM order_details od WHERE od.order_id = o.id) AS Units, (SELECT COALESCE(SUM(od.quantity*od.unit_price),0) FROM order_details od WHERE od.order_id = o.id) AS SampleTotal, o.created_at AS Submitted FROM orders o JOIN users u ON u.id = o.user_id WHERE 1=1', 'o.created_at', ['o.order_number', 'u.full_name', 'o.status'], 'o.id'],
  'verification' => ['Account verification status', 'SELECT v.id AS ID, u.full_name AS Customer, v.verification_type AS Type, v.status AS Status, r.full_name AS Reviewer, v.reviewed_at AS Reviewed, v.created_at AS Submitted FROM verification_records v JOIN users u ON u.id = v.user_id LEFT JOIN users r ON r.id = v.reviewer_id WHERE 1=1', 'v.created_at', ['u.full_name', 'v.status', 'v.verification_type'], 'v.id'],
  'activity' => ['System activity history', 'SELECT a.id AS ID, a.created_at AS Time, COALESCE(u.full_name, "Guest") AS User, a.activity AS Activity, a.description AS Description, a.ip_address AS IP FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE 1=1', 'a.created_at', ['a.activity', 'a.description', 'u.full_name'], 'a.id'],
];
$key = array_key_exists(input('report'), $reports) ? input('report') : 'users';
[$title, $sql, $dateCol, $searchCols, $orderCol] = $reports[$key];
$q = input('q');
$from = input('from');
$to = input('to');
$args = [];
if ($q !== '') {
  $sql .= ' AND (' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $searchCols)) . ')';
  foreach ($searchCols as $_) {
    $args[] = "%$q%";
  }
}
if (valid_date($from)) {
  $sql .= " AND $dateCol >= ?";
  $args[] = $from . ' 00:00:00';
}
if (valid_date($to)) {
  $sql .= " AND $dateCol <= ?";
  $args[] = $to . ' 23:59:59';
}
$st = $pdo->prepare($sql . " ORDER BY $orderCol DESC LIMIT 1000");
$st->execute($args);
$rows = $st->fetchAll();
$pageTitle = 'Reports';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="card mb-3 no-print">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-3"><select name="report" class="form-select"><?php foreach ($reports as $k => $r): ?><option value="<?= $k ?>" <?= $key === $k ? 'selected' : '' ?>><?= e($r[0]) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><input name="q" class="form-control" placeholder="Search" value="<?= e($q) ?>"></div>
      <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?= e($from) ?>" title="From date"></div>
      <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?= e($to) ?>" title="To date"></div>
      <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy">Run</button><button type="button" class="btn btn-outline-secondary" data-print><i class="bi bi-printer"></i> Print</button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="card-body">
    <h5 class="mb-0"><?= e($title) ?></h5>
    <div class="small text-muted mb-3">Generated <?= e(date('M d, Y h:i A')) ?> by <?= e($_SESSION['name']) ?> &middot; <?= count($rows) ?> row(s)<?= valid_date($from) || valid_date($to) ? ' &middot; ' . e(($from ?: 'start') . ' to ' . ($to ?: 'today')) : '' ?></div>
    <div class="table-responsive">
      <table class="table table-sm table-bordered">
        <thead>
          <tr><?php foreach (array_keys($rows[0] ?? []) as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?><tr><?php foreach ($r as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
          <?php if (!$rows): ?><tr>
              <td class="text-center text-muted py-4">No data for these filters.</td>
            </tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>