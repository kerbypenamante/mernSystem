<?php
// Create / edit a product (admin only). Stock changes after creation go through Inventory so they are logged.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$id = (int)input('id');
$p = ['name' => '', 'category_id' => '', 'brand' => 'Nerf', 'model' => '', 'description' => '', 'price' => '0.00', 'quantity' => '0', 'low_stock_threshold' => '5', 'availability' => 'available', 'image' => null];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_deleted = 0');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) {
        flash('error', 'Product not found.');
        redirect(url('admin/products/index.php'));
    }
    $p = $found;
}
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];

if (is_post()) {
    csrf_verify();
    $in = [
        'name' => input('name'),
        'category_id' => (int)input('category_id'),
        'brand' => input('brand'),
        'model' => input('model'),
        'description' => input('description'),
        'price' => input('price'),
        'quantity' => input('quantity', '0'),
        'low_stock_threshold' => input('low_stock_threshold'),
        'availability' => input('availability')
    ];
    if (mb_strlen($in['name']) < 2 || mb_strlen($in['name']) > 120) {
        $errors[] = 'Product name must be 2 to 120 characters.';
    }
    $ck = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
    $ck->execute([$in['category_id']]);
    if (!$ck->fetchColumn()) {
        $errors[] = 'Choose a valid category.';
    }
    if ($in['brand'] === '' || mb_strlen($in['brand']) > 60) {
        $errors[] = 'Brand is required (max 60 characters).';
    }
    if (mb_strlen($in['model']) > 60) {
        $errors[] = 'Model is too long.';
    }
    if (mb_strlen($in['description']) > 2000) {
        $errors[] = 'Description is too long (max 2000).';
    }
    if (!is_numeric($in['price']) || $in['price'] < 0 || $in['price'] > 9999999) {
        $errors[] = 'Price must be a positive number.';
    }
    if (!$id && (!ctype_digit($in['quantity']) || (int)$in['quantity'] > 100000)) {
        $errors[] = 'Quantity must be a whole number (0 or more).';
    }
    if (!ctype_digit($in['low_stock_threshold'])) {
        $errors[] = 'Low-stock level must be a whole number.';
    }
    if (!in_array($in['availability'], ['available', 'unavailable', 'discontinued'], true)) {
        $errors[] = 'Invalid availability.';
    }
    [$newImage, $imgErr] = save_product_image($_FILES['image'] ?? []);
    if ($imgErr) {
        $errors[] = $imgErr;
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare('UPDATE products SET category_id=?, name=?, brand=?, model=?, description=?, price=?, low_stock_threshold=?, availability=?, image=COALESCE(?, image) WHERE id=?')
                    ->execute([$in['category_id'], $in['name'], $in['brand'], $in['model'] ?: null, $in['description'] ?: null, $in['price'], $in['low_stock_threshold'], $in['availability'], $newImage, $id]);
                if ($newImage) {
                    delete_product_image($p['image']);
                }
                audit('Product Updated', 'Product #' . $id . ' "' . $in['name'] . '" updated.');
            } else {
                $pdo->prepare('INSERT INTO products (category_id, name, brand, model, description, price, quantity, low_stock_threshold, availability, image) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$in['category_id'], $in['name'], $in['brand'], $in['model'] ?: null, $in['description'] ?: null, $in['price'], $in['quantity'], $in['low_stock_threshold'], $in['availability'], $newImage]);
                $newId = (int)$pdo->lastInsertId();
                if ((int)$in['quantity'] > 0) {
                    $pdo->prepare('INSERT INTO inventory_logs (product_id, previous_quantity, new_quantity, user_id, reason) VALUES (?,0,?,?,?)')
                        ->execute([$newId, $in['quantity'], $_SESSION['user_id'], 'Initial stock when product was created']);
                }
                audit('Product Created', 'Product #' . $newId . ' "' . $in['name'] . '" created.');
            }
            $pdo->commit();
            flash('success', $id ? 'Product updated.' : 'Product created.');
            redirect(url('admin/products/index.php'));
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            delete_product_image($newImage);
            error_log($e->getMessage());
            $errors[] = 'The product could not be saved. Please try again.';
        }
    }
    if ($id) {
        unset($in['quantity']);
    }
    $p = array_merge($p, $in);   // keep what the admin typed
}
$pageTitle = $id ? 'Edit Product' : 'Add Product';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div><?php endif; ?>
<div class="card">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" class="row g-3">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <div class="col-md-6"><label class="form-label">Product name</label><input name="name" class="form-control" required maxlength="120" value="<?= e($p['name']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Category</label><select name="category_id" class="form-select" required>
                    <option value="">Select...</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)$p['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-4"><label class="form-label">Brand</label><input name="brand" class="form-control" required maxlength="60" value="<?= e($p['brand']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Model</label><input name="model" class="form-control" maxlength="60" value="<?= e($p['model']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Price (display-only sample)</label><input name="price" type="number" step="0.01" min="0" class="form-control" required value="<?= e($p['price']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Quantity on record</label><input name="quantity" type="number" min="0" class="form-control" <?= $id ? 'disabled' : 'required' ?> value="<?= e($p['quantity']) ?>"><?php if ($id): ?><div class="form-text">Change stock from the Inventory page so it is logged.</div><?php endif; ?></div>
            <div class="col-md-4"><label class="form-label">Low-stock alert level</label><input name="low_stock_threshold" type="number" min="0" class="form-control" required value="<?= e($p['low_stock_threshold']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Availability</label><select name="availability" class="form-select"><?php foreach (['available', 'unavailable', 'discontinued'] as $a): ?><option value="<?= $a ?>" <?= $p['availability'] === $a ? 'selected' : '' ?>><?= e(label($a)) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control" maxlength="2000"><?= e($p['description']) ?></textarea></div>
            <div class="col-md-8"><label class="form-label">Product image (JPG, PNG or WEBP, max 2 MB)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
            <div class="col-md-4"><?php if ($p['image']): ?><div class="small text-muted mb-1">Current image</div><?= product_image_html($p['image'], 'thumb') ?><?php endif; ?></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-navy">Save product</button><a class="btn btn-light" href="<?= e(url('admin/products/index.php')) ?>">Cancel</a></div>
        </form>
    </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>