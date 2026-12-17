<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$q = input('q');
$status = input('status');
$ver = input('verification');
$where = ['u.role = "customer"'];
$args = [];
if ($q !== '') {
  $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR c.phone LIKE ?)';
  array_push($args, "%$q%", "%$q%", "%$q%");
}
if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
  $where[] = 'u.status = ?';
  $args[] = $status;
}
// Latest verification status per customer (derived, not duplicated)
$verSql = 'COALESCE((SELECT v.status FROM verification_records v WHERE v.user_id = u.id ORDER BY v.id DESC LIMIT 1), "not_submitted")';
if (in_array($ver, ['not_submitted', 'pending_review', 'verified', 'rejected'], true)) {
  $where[] = "$verSql = ?";
  $args[] = $ver;
}
$W = implode(' AND ', $where);
$c = $pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN customers c ON c.user_id = u.id WHERE $W");
$c->execute($args);
$pg = paginate((int)$c->fetchColumn(), 10);
$st = $pdo->prepare("SELECT u.id, u.full_name, u.email, u.status, u.created_at, c.phone, $verSql AS verification,
    (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders
    FROM users u LEFT JOIN customers c ON c.user_id = u.id WHERE $W ORDER BY u.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();
$pageTitle = 'Customer Accounts';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-4"><input name="q" class="form-control" placeholder="Search name, email, phone" value="<?= e($q) ?>"></div>
      <div class="col-md-3"><select name="status" class="form-select">
          <option value="">Any account status</option><?php foreach (['active', 'inactive', 'suspended'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-3"><select name="verification" class="form-select">
          <option value="">Any verification</option><?php foreach (['not_submitted', 'pending_review', 'verified', 'rejected'] as $s): ?><option value="<?= $s ?>" <?= $ver === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy">Filter</button><a class="btn btn-light" href="?">Reset</a></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Account</th>
          <th>Verification</th>
          <th>Requests</th>
          <th>Registered</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?><tr>
            <td><?= (int)$r['id'] ?></td>
            <td><strong><?= e($r['full_name']) ?></strong></td>
            <td><?= e($r['email']) ?></td>
            <td><?= e($r['phone'] ?? '-') ?></td>
            <td><?= badge($r['status']) ?></td>
            <td><?= badge($r['verification']) ?></td>
            <td><?= (int)$r['orders'] ?></td>
            <td class="small"><?= e(date('M d, Y', strtotime($r['created_at']))) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/customers/edit.php?id=' . $r['id'])) ?>"><i class="bi bi-pencil"></i> Manage</a></td>
          </tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr>
            <td colspan="9" class="text-center text-muted py-4">No customers found.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white d-flex justify-content-between"><span class="small text-muted"><?= $pg['total'] ?> customer(s)</span><?= pagination_html($pg) ?></div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>