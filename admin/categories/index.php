<?php
// Category CRUD on a single page (add/edit form beside the list).
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db(); $errors = [];

if (is_post()) {
    csrf_verify();
    $act = input('action'); $id = (int)input('id');
    if ($act === 'save') {
        $name = input('name'); $desc = input('description');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) { $errors[] = 'Category name must be 2 to 80 characters.'; }
        if (mb_strlen($desc) > 255) { $errors[] = 'Description is too long (max 255).'; }
        if (!$errors) {
            try {
                if ($id) {
                    $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?')->execute([$name, $desc ?: null, $id]);
                    audit('Category Updated', 'Category #' . $id . ' renamed/updated to "' . $name . '".');
                    flash('success', 'Category updated.');
                } else {
                    $pdo->prepare('INSERT INTO categories (name, description) VALUES (?,?)')->execute([$name, $desc ?: null]);
                    audit('Category Created', 'Category "' . $name . '" created.');
                    flash('success', 'Category added.');
                }
                redirect(url('admin/categories/index.php'));
            } catch (PDOException $e) {
                $errors[] = $e->getCode() === '23000' ? 'A category with that name already exists.' : 'Could not save the category.';
            }
        }
    } elseif ($act === 'delete') {
        $used = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?'); $used->execute([$id]);
        if ($used->fetchColumn() > 0) { flash('error', 'This category is used by products. Move or remove those products first.'); }
        else {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            audit('Category Deleted', 'Category #' . $id . ' deleted.');
            flash('success', 'Category deleted.');
        }
        redirect(url('admin/categories/index.php'));
    }
}
$edit = null;
if ($eid = (int)($_GET['edit'] ?? 0)) { $s = $pdo->prepare('SELECT * FROM categories WHERE id = ?'); $s->execute([$eid]); $edit = $s->fetch() ?: null; }
$rows = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS products FROM categories c ORDER BY c.name')->fetchAll();
$pageTitle = 'Product Categories';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= $edit ? 'Edit category' : 'Add category' ?></div><div class="card-body">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" required maxlength="80" value="<?= e($edit['name'] ?? '') ?>"></div>
      <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3" maxlength="255"><?= e($edit['description'] ?? '') ?></textarea></div>
      <button class="btn btn-navy">Save category</button> <?php if ($edit): ?><a class="btn btn-light" href="?">Cancel</a><?php endif; ?>
    </form></div></div></div>
  <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Products</th><th>Created</th><th class="text-end">Actions</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= (int)$r['id'] ?></td><td><strong><?= e($r['name']) ?></strong></td><td class="small"><?= e($r['description']) ?></td><td><?= (int)$r['products'] ?></td><td class="small"><?= e(date('M d, Y', strtotime($r['created_at']))) ?></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $r['id'] ?>"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline" data-confirm="Delete category &quot;<?= e($r['name']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger" <?= $r['products'] ? 'disabled title="Category is in use"' : '' ?>><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
