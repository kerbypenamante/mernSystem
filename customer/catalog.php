<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['customer']);
$pdo = db();
$q = input('q');
$cat = (int)input('category');
$sort = input('sort', 'new');
$where = ['p.is_deleted = 0', 'p.availability <> "discontinued"'];
$args = [];
if ($q !== '') {
  $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.model LIKE ?)';
  array_push($args, "%$q%", "%$q%", "%$q%");
}
if ($cat > 0) {
  $where[] = 'p.category_id = ?';
  $args[] = $cat;
}
$order = ['new' => 'p.created_at DESC', 'name' => 'p.name ASC', 'low' => 'p.price ASC', 'high' => 'p.price DESC'][$sort] ?? 'p.created_at DESC';
$W = implode(' AND ', $where);
$c = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $W");
$c->execute($args);
$pg = paginate((int)$c->fetchColumn(), 8);
$st = $pdo->prepare("SELECT p.*, c.name category FROM products p JOIN categories c ON c.id = p.category_id WHERE $W ORDER BY $order LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$pageTitle = 'Product Catalog';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-4"><input name="q" class="form-control" placeholder="Search products" value="<?= e($q) ?>"></div>
      <div class="col-md-3"><select name="category" class="form-select">
          <option value="0">All categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-3"><select name="sort" class="form-select"><?php foreach (['new' => 'Newest', 'name' => 'Name A-Z', 'low' => 'Price low to high', 'high' => 'Price high to low'] as $k => $v): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy">Search</button><a class="btn btn-light" href="?">Reset</a></div>
    </form>
  </div>
</div>
<div class="row g-3">
  <?php foreach ($rows as $p): ?>
    <div class="col-sm-6 col-lg-4 col-xxl-3">
      <div class="card h-100"><?= product_image_html($p['image'], 'product-img') ?>
        <div class="card-body">
          <div class="small text-muted"><?= e($p['category']) ?></div>
          <div class="fw-semibold"><?= e($p['name']) ?></div>
          <div class="small text-muted mb-1"><?= e($p['brand']) ?> <?= e($p['model']) ?></div>
          <div class="d-flex justify-content-between align-items-center"><span class="fw-semibold"><?= money($p['price']) ?></span>
            <?= $p['availability'] === 'available' && $p['quantity'] > 0 ? badge('available') : '<span class="badge bg-secondary">Out of stock</span>' ?></div>
        </div>
        <div class="card-footer bg-white border-0"><a class="btn btn-sm btn-navy w-100" href="<?= e(url('customer/product.php?id=' . $p['id'])) ?>">View details</a></div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$rows): ?><div class="col-12">
      <div class="card p-4 text-center text-muted">No products match your search. Try fewer keywords or reset the filters.</div>
    </div><?php endif; ?>
</div>
<div class="mt-3"><?= pagination_html($pg) ?></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>