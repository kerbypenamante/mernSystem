<?php
// Read-only audit trail. There is deliberately no edit or delete code here,
// and the database triggers also block UPDATE/DELETE on audit_logs.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$q = input('q'); $act = input('activity'); $from = input('from'); $to = input('to');
$where = ['1=1']; $args = [];
if ($q !== '') { $where[] = '(a.description LIKE ? OR u.full_name LIKE ? OR a.ip_address LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if ($act !== '') { $where[] = 'a.activity = ?'; $args[] = $act; }
if (valid_date($from)) { $where[] = 'a.created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if (valid_date($to)) { $where[] = 'a.created_at <= ?'; $args[] = $to . ' 23:59:59'; }
$W = implode(' AND ', $where);
$c = $pdo->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $W"); $c->execute($args);
$pg = paginate((int)$c->fetchColumn(), 15);
$st = $pdo->prepare("SELECT a.*, u.full_name, u.role FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $W ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args); $rows = $st->fetchAll();
$acts = $pdo->query('SELECT DISTINCT activity FROM audit_logs ORDER BY activity')->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'Audit Logs';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="card mb-3"><div class="card-body"><form class="row g-2" method="get">
  <div class="col-md-3"><input name="q" class="form-control" placeholder="Search description, user, IP" value="<?= e($q) ?>"></div>
  <div class="col-md-2"><select name="activity" class="form-select"><option value="">All activities</option><?php foreach ($acts as $a): ?><option <?= $act === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
  <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-navy">Filter</button><a class="btn btn-light" href="?">Reset</a></div>
</form></div></div>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Log ID</th><th>Timestamp</th><th>User</th><th>Activity</th><th>Description</th><th>IP address</th></tr></thead><tbody>
<?php foreach ($rows as $r): $bad = str_contains($r['activity'], 'Failed') || str_contains($r['activity'], 'Denied') || str_contains($r['activity'], 'Locked'); ?>
  <tr class="<?= $bad ? 'table-danger' : '' ?>"><td><?= (int)$r['id'] ?></td><td class="text-nowrap small"><?= e($r['created_at']) ?></td><td><?= e($r['full_name'] ?? 'Guest / unknown') ?> <?= $r['role'] ? badge($r['role']) : '' ?></td><td><?= e($r['activity']) ?></td><td class="small"><?= e($r['description']) ?></td><td><code><?= e($r['ip_address']) ?></code></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No log entries match.</td></tr><?php endif; ?>
</tbody></table></div><div class="card-footer bg-white d-flex justify-content-between"><span class="small text-muted"><?= $pg['total'] ?> entries (read-only)</span><?= pagination_html($pg) ?></div></div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
