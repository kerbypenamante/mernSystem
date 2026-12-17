<?php
// Inventory monitoring and adjustment (admin + staff). Every change is logged.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin', 'staff']);
$pdo = db();
$tab = input('tab') === 'history' ? 'history' : 'stock';

if (is_post()) {
    csrf_verify();
    $pid = (int)input('product_id');
    $newQty = input('new_quantity');
    $reason = input('reason');
    if (!ctype_digit($newQty) || (int)$newQty > 1000000) {
        flash('error', 'New quantity must be a whole number (0 or more).');
    } elseif (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
        flash('error', 'Give a reason for the adjustment (3 to 255 characters).');
    } else {
        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare('SELECT name, quantity, low_stock_threshold FROM products WHERE id = ? AND is_deleted = 0 FOR UPDATE');
            $s->execute([$pid]);
            $p = $s->fetch();
            if (!$p) {
                throw new RuntimeException('missing');
            }
            if ((int)$p['quantity'] === (int)$newQty) {
                throw new RuntimeException('same');
            }
            $pdo->prepare('UPDATE products SET quantity = ? WHERE id = ?')->execute([(int)$newQty, $pid]);
            $pdo->prepare('INSERT INTO inventory_logs (product_id, previous_quantity, new_quantity, user_id, reason) VALUES (?,?,?,?,?)')
                ->execute([$pid, $p['quantity'], (int)$newQty, $_SESSION['user_id'], $reason]);
            if ((int)$p['quantity'] > (int)$p['low_stock_threshold'] && (int)$newQty <= (int)$p['low_stock_threshold']) {
                notify_roles(
                    ['admin', 'staff'],
                    'Low-stock alert',
                    $p['name'] . ' is now at ' . (int)$newQty . ' units, at or below its alert level of ' . (int)$p['low_stock_threshold'] . '.',
                    'admin/inventory/index.php?low=1'
                );
            }
            $pdo->commit();
            audit('Inventory Adjusted', '"' . $p['name'] . '" (#' . $pid . ') ' . $p['quantity'] . ' to ' . (int)$newQty . '. Reason: ' . $reason);
            flash('success', 'Stock updated for ' . $p['name'] . '.');
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            flash('error', $ex->getMessage() === 'same' ? 'The new quantity equals the current quantity.' : 'Product not found.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($ex->getMessage());
            flash('error', 'Could not update stock.');
        }
    }
    redirect_back();
}

$q = input('q');
$lowOnly = input('low') === '1';
if ($tab === 'stock') {
    $where = ['p.is_deleted = 0'];
    $args = [];
    if ($q !== '') {
        $where[] = '(p.name LIKE ? OR p.model LIKE ?)';
        array_push($args, "%$q%", "%$q%");
    }
    if ($lowOnly) {
        $where[] = 'p.quantity <= p.low_stock_threshold';
    }
    $W = implode(' AND ', $where);
    $c = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $W");
    $c->execute($args);
    $pg = paginate((int)$c->fetchColumn(), 10);
    $st = $pdo->prepare("SELECT p.*, c.name category FROM products p JOIN categories c ON c.id = p.category_id WHERE $W ORDER BY (p.quantity <= p.low_stock_threshold) DESC, p.name LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    $st->execute($args);
    $rows = $st->fetchAll();
} else {
    $pid = (int)input('product_id_filter');
    $where = ['1=1'];
    $args = [];
    if ($pid) {
        $where[] = 'l.product_id = ?';
        $args[] = $pid;
    }
    $W = implode(' AND ', $where);
    $c = $pdo->prepare("SELECT COUNT(*) FROM inventory_logs l WHERE $W");
    $c->execute($args);
    $pg = paginate((int)$c->fetchColumn(), 12);
    $st = $pdo->prepare("SELECT l.*, p.name product, u.full_name FROM inventory_logs l JOIN products p ON p.id = l.product_id JOIN users u ON u.id = l.user_id WHERE $W ORDER BY l.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    $st->execute($args);
    $rows = $st->fetchAll();
    $plist = $pdo->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
}
$pageTitle = 'Inventory Management';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $tab === 'stock' ? 'active' : '' ?>" href="?tab=stock">Stock levels</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'history' ? 'active' : '' ?>" href="?tab=history">Adjustment history</a></li>
</ul>
<?php if ($tab === 'stock'): ?>
    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2" method="get"><input type="hidden" name="tab" value="stock">
                <div class="col-md-5"><input name="q" class="form-control" placeholder="Search product or model" value="<?= e($q) ?>"></div>
                <div class="col-md-3 pt-1">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="low" value="1" id="low" <?= $lowOnly ? 'checked' : '' ?>><label class="form-check-label" for="low">Low stock only</label></div>
                </div>
                <div class="col-md-4 d-flex gap-2"><button class="btn btn-navy">Filter</button><a class="btn btn-light" href="?">Reset</a></div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>On record</th>
                        <th>Alert level</th>
                        <th>Level</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): $low = $r['quantity'] <= $r['low_stock_threshold']; ?>
                        <tr class="<?= $low ? 'low-stock' : '' ?>">
                            <td><strong><?= e($r['name']) ?></strong>
                                <div class="small text-muted"><?= e($r['model']) ?></div>
                            </td>
                            <td><?= e($r['category']) ?></td>
                            <td class="fs-6 fw-semibold"><?= (int)$r['quantity'] ?></td>
                            <td><?= (int)$r['low_stock_threshold'] ?></td>
                            <td><?= $r['quantity'] == 0 ? '<span class="badge bg-danger">Out of stock</span>' : ($low ? '<span class="badge bg-warning text-dark">Low stock</span>' : '<span class="badge bg-success">OK</span>') ?></td>
                            <td class="small"><?= e($r['updated_at']) ?></td>
                            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#adj" data-id="<?= $r['id'] ?>" data-name="<?= e($r['name']) ?>" data-qty="<?= (int)$r['quantity'] ?>"><i class="bi bi-pencil-square"></i> Adjust</button></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr>
                            <td colspan="7" class="text-center text-muted py-4">No products found.</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white"><?= pagination_html($pg) ?></div>
    </div>
    <div class="modal fade" id="adj" tabindex="-1">
        <div class="modal-dialog">
            <form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="product_id" id="adjId">
                <div class="modal-header">
                    <h5 class="modal-title">Adjust stock: <span id="adjName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label">New quantity</label><input type="number" min="0" name="new_quantity" id="adjQty" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Reason</label><input name="reason" class="form-control" required minlength="3" maxlength="255" placeholder="Example: Physical count / restock / damaged"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-navy">Save adjustment</button></div>
            </form>
        </div>
    </div>
    <script>
        document.getElementById('adj').addEventListener('show.bs.modal', ev => {
            const b = ev.relatedTarget;
            adjId.value = b.dataset.id;
            adjName.textContent = b.dataset.name;
            adjQty.value = b.dataset.qty;
        });
    </script>
<?php else: ?>
    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2" method="get"><input type="hidden" name="tab" value="history">
                <div class="col-md-5"><select name="product_id_filter" class="form-select">
                        <option value="0">All products</option><?php foreach ($plist as $pl): ?><option value="<?= $pl['id'] ?>" <?= $pid === (int)$pl['id'] ? 'selected' : '' ?>><?= e($pl['name']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-auto"><button class="btn btn-navy">Filter</button> <a class="btn btn-light" href="?tab=history">Reset</a></div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date and time</th>
                        <th>Product ID</th>
                        <th>Product</th>
                        <th>Previous</th>
                        <th>New</th>
                        <th>Change</th>
                        <th>User</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): $d = $r['new_quantity'] - $r['previous_quantity']; ?><tr>
                            <td class="small text-nowrap"><?= e($r['created_at']) ?></td>
                            <td><?= (int)$r['product_id'] ?></td>
                            <td><?= e($r['product']) ?></td>
                            <td><?= (int)$r['previous_quantity'] ?></td>
                            <td><?= (int)$r['new_quantity'] ?></td>
                            <td class="<?= $d < 0 ? 'text-danger' : 'text-success' ?>"><?= $d > 0 ? '+' : '' ?><?= $d ?></td>
                            <td><?= e($r['full_name']) ?></td>
                            <td class="small"><?= e($r['reason']) ?></td>
                        </tr><?php endforeach; ?>
                    <?php if (!$rows): ?><tr>
                            <td colspan="8" class="text-center text-muted py-4">No adjustments recorded.</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white"><?= pagination_html($pg) ?></div>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>