<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['customer']);
$pdo = db();
$uid = (int)$_SESSION['user_id'];
$status = input('status');
$where = 'o.user_id = ?';
$args = [$uid];       // customers only ever see their own rows
if (in_array($status, order_statuses(), true)) {
    $where .= ' AND o.status = ?';
    $args[] = $status;
}
$c = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
$c->execute($args);
$pg = paginate((int)$c->fetchColumn(), 10);
$st = $pdo->prepare("SELECT o.*, (SELECT SUM(od.quantity * od.unit_price) FROM order_details od WHERE od.order_id = o.id) total,
    (SELECT GROUP_CONCAT(p.name SEPARATOR ', ') FROM order_details od JOIN products p ON p.id = od.product_id WHERE od.order_id = o.id) items
    FROM orders o WHERE $where ORDER BY o.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();
$pageTitle = 'My Order Requests';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="card mb-3">
    <div class="card-body">
        <form class="row g-2" method="get">
            <div class="col-md-4"><select name="status" class="form-select">
                    <option value="">All statuses</option><?php foreach (order_statuses() as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-auto"><button class="btn btn-navy">Filter</button> <a class="btn btn-light" href="?">Reset</a></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Request no.</th>
                    <th>Items</th>
                    <th>Sample total</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?><tr>
                        <td><?= e($r['order_number']) ?></td>
                        <td class="small"><?= e($r['items']) ?></td>
                        <td><?= money($r['total']) ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="small"><?= e($r['created_at']) ?></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('customer/order_view.php?id=' . $r['id'])) ?>">View</a></td>
                    </tr><?php endforeach; ?>
                <?php if (!$rows): ?><tr>
                        <td colspan="6" class="text-center text-muted py-4">No requests found. <a href="<?= e(url('customer/catalog.php')) ?>">Browse the catalog</a>.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white"><?= pagination_html($pg) ?></div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>