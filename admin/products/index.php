<?php
// Product list: search, filter, sort, pagination. Admin can edit/delete; staff is read-only.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin', 'staff']);
$pdo = db();
$canEdit = is_admin();

// ---- Delete (soft) and restore: admin only, POST + CSRF ----
if (is_post()) {
  if (!$canEdit) {
    http_response_code(403);
    exit('Forbidden');
  }
  csrf_verify();
  $id = (int)input('id');
  $act = input('action');
  $p = $pdo->prepare('SELECT name FROM products WHERE id = ?');
  $p->execute([$id]);
  $name = $p->fetchColumn();
  if ($name === false) {
    flash('error', 'Product not found.');
  } elseif ($act === 'delete') {
    $open = $pdo->prepare('SELECT COUNT(*) FROM order_details od JOIN orders o ON o.id = od.order_id WHERE od.product_id = ? AND o.status IN ("pending","under_review")');
    $open->execute([$id]);
    if ($open->fetchColumn() > 0) {
      flash('error', 'Cannot delete "' . $name . '": it is part of open order requests. Resolve those first.');
    } else {
      // Soft delete keeps order and inventory history intact
      $pdo->prepare('UPDATE products SET is_deleted = 1, deleted_at = NOW(), availability = "discontinued" WHERE id = ?')->execute([$id]);
      audit('Product Deleted', 'Product #' . $id . ' "' . $name . '" archived (soft delete).');
      flash('success', 'Product archived. Order history is preserved.');
    }
  } elseif ($act === 'restore') {
    $pdo->prepare('UPDATE products SET is_deleted = 0, deleted_at = NULL, availability = "unavailable" WHERE id = ?')->execute([$id]);
    audit('Product Restored', 'Product #' . $id . ' "' . $name . '" restored.');
    flash('success', 'Product restored (set to Unavailable until you review it).');
  }
  redirect_back();
}

// ---- Filters, sorting (whitelisted), pagination ----
$q = input('q');
$cat = (int)input('category');
$avail = input('availability');
$archived = input('archived') === '1';
$sorts = ['id' => 'p.id', 'name' => 'p.name', 'price' => 'p.price', 'quantity' => 'p.quantity', 'created_at' => 'p.created_at'];
$sort = $sorts[input('sort')] ?? 'p.id';
$dir = input('dir') === 'asc' ? 'ASC' : 'DESC';
$where = ['p.is_deleted = ' . ($archived ? 1 : 0)];
$args = [];
if ($q !== '') {
  $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.model LIKE ?)';
  array_push($args, "%$q%", "%$q%", "%$q%");
}
if ($cat > 0) {
  $where[] = 'p.category_id = ?';
  $args[] = $cat;
}
if (in_array($avail, ['available', 'unavailable', 'discontinued'], true)) {
  $where[] = 'p.availability = ?';
  $args[] = $avail;
}
$W = implode(' AND ', $where);
$c = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $W");
$c->execute($args);
$pg = paginate((int)$c->fetchColumn(), 8);
$st = $pdo->prepare("SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE $W ORDER BY $sort $dir LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$pageTitle = $archived ? 'Archived Products' : 'Product Records';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="card mb-3 no-print">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-3"><input name="q" class="form-control" placeholder="Search name, brand, model" value="<?= e($q) ?>"></div>
      <div class="col-md-2"><select name="category" class="form-select">
          <option value="0">All categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2"><select name="availability" class="form-select">
          <option value="">Any availability</option><?php foreach (['available', 'unavailable', 'discontinued'] as $a): ?><option value="<?= $a ?>" <?= $avail === $a ? 'selected' : '' ?>><?= e(label($a)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2"><select name="archived" class="form-select">
          <option value="0">Active products</option>
          <option value="1" <?= $archived ? 'selected' : '' ?>>Archived products</option>
        </select></div>
      <div class="col-md-3 d-flex gap-2"><button class="btn btn-navy"><i class="bi bi-search"></i> Filter</button><a class="btn btn-light" href="?">Reset</a>
        <?php if ($canEdit): ?><a class="btn btn-success ms-auto" href="<?= e(url('admin/products/form.php')) ?>"><i class="bi bi-plus-lg"></i> Add product</a><?php endif; ?></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th></th>
          <th><?= sort_link('id', 'ID') ?></th>
          <th><?= sort_link('name', 'Product') ?></th>
          <th>Category</th>
          <th>Brand / Model</th>
          <th><?= sort_link('price', 'Price') ?></th>
          <th><?= sort_link('quantity', 'On record') ?></th>
          <th>Availability</th>
          <th><?= sort_link('created_at', 'Added') ?></th><?php if ($canEdit): ?><th class="text-end">Actions</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= (!$archived && $r['quantity'] <= $r['low_stock_threshold']) ? 'low-stock' : '' ?>">
            <td><?= product_image_html($r['image'], 'thumb') ?></td>
            <td><?= (int)$r['id'] ?></td>
            <td><strong><?= e($r['name']) ?></strong></td>
            <td><?= e($r['category']) ?></td>
            <td><?= e($r['brand']) ?> <span class="text-muted"><?= e($r['model']) ?></span></td>
            <td><?= money($r['price']) ?></td>
            <td><?= (int)$r['quantity'] ?><?= $r['quantity'] <= $r['low_stock_threshold'] ? ' <i class="bi bi-exclamation-triangle-fill text-warning" title="Low stock"></i>' : '' ?></td>
            <td><?= badge($r['availability']) ?></td>
            <td class="small"><?= e(date('M d, Y', strtotime($r['created_at']))) ?></td>
            <?php if ($canEdit): ?><td class="text-end text-nowrap">
                <?php if (!$archived): ?>
                  <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/products/form.php?id=' . $r['id'])) ?>"><i class="bi bi-pencil"></i></a>
                  <form method="post" class="d-inline" data-confirm="Archive &quot;<?= e($r['name']) ?>&quot;? Order history will be kept."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                <?php else: ?>
                  <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="restore"><button class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-counterclockwise"></i> Restore</button></form>
                <?php endif; ?>
              </td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr>
            <td colspan="10" class="text-center text-muted py-4">No products match your filters.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white d-flex justify-content-between align-items-center"><span class="small text-muted"><?= $pg['total'] ?> record(s)</span><?= pagination_html($pg) ?></div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>