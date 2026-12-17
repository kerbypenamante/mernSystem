<?php
// A customer can only open and cancel their OWN requests (ownership enforced in SQL).
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['customer']);
$pdo = db();
$uid = (int)$_SESSION['user_id'];
$id = (int)input('id');
$st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$st->execute([$id, $uid]);
$o = $st->fetch();
if (!$o) {
    audit('Access Denied', 'Customer tried to open request #' . $id . ' that is not theirs or does not exist.');
    flash('error', 'Request not found.');
    redirect(url('customer/orders.php'));
}
if (is_post()) {
    csrf_verify();
    if ($o['status'] === 'pending') {
        $pdo->prepare('UPDATE orders SET status = "cancelled" WHERE id = ? AND user_id = ? AND status = "pending"')->execute([$id, $uid]);
        audit('Order Status Changed', 'Order ' . $o['order_number'] . ': pending to cancelled (by customer).');
        flash('success', 'Request cancelled.');
    } else {
        flash('error', 'Only pending requests can be cancelled.');
    }
    redirect_back();
}
$items = $pdo->prepare('SELECT od.quantity, od.unit_price, p.name FROM order_details od JOIN products p ON p.id = od.product_id WHERE od.order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();
$pageTitle = 'Request ' . $o['order_number'];
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3">
                    <div>
                        <div class="text-muted small">Request number</div>
                        <h5 class="mb-0"><?= e($o['order_number']) ?></h5>
                    </div>
                    <div><?= badge($o['status']) ?></div>
                </div>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Sample price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $i): ?><tr>
                                <td><?= e($i['name']) ?></td>
                                <td><?= (int)$i['quantity'] ?></td>
                                <td><?= money($i['unit_price']) ?></td>
                            </tr><?php endforeach; ?></tbody>
                </table>
                <p class="mb-1"><strong>Your notes:</strong> <?= e($o['customer_notes']) ?></p>
                <?php if ($o['admin_notes']): ?><p class="mb-1"><strong>Staff notes:</strong> <?= e($o['admin_notes']) ?></p><?php endif; ?>
                <?php if ($o['rejection_reason']): ?><p class="mb-1 text-danger"><strong>Reason for rejection:</strong> <?= e($o['rejection_reason']) ?></p><?php endif; ?>
                <p class="small text-muted mt-3 mb-0">Submitted <?= e($o['created_at']) ?> &middot; Last update <?= e($o['updated_at']) ?>. Approval for simulation is a classroom workflow status only, not permission to buy or transfer anything.</p>
                <div class="mt-3 d-flex gap-2"><a class="btn btn-light" href="<?= e(url('customer/orders.php')) ?>">Back</a>
                    <?php if ($o['status'] === 'pending'): ?><form method="post" data-confirm="Cancel this request?"><?= csrf_field() ?><button class="btn btn-outline-danger">Cancel request</button></form><?php endif; ?></div>
            </div>
        </div>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>