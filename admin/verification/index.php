<?php
// Mock verification records (admin only). No real documents are stored.
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$errors = [];
$types = ['Mock Age Declaration', 'Mock Parent Consent', 'Mock Student Record'];
$statuses = ['not_submitted', 'pending_review', 'verified', 'rejected'];

if (is_post()) {
  csrf_verify();
  $act = input('action');
  $id = (int)input('id');
  if ($act === 'review') {
    $status = input('status');
    $remarks = input('remarks');
    if (!in_array($status, $statuses, true)) {
      $errors[] = 'Invalid status.';
    }
    if (mb_strlen($remarks) > 255) {
      $errors[] = 'Remarks are too long.';
    }
    if (!$errors) {
      $recordSt = $pdo->prepare('SELECT user_id, verification_type, status FROM verification_records WHERE id = ?');
      $recordSt->execute([$id]);
      $record = $recordSt->fetch();
      if (!$record) {
        $errors[] = 'Verification record not found.';
      }
    }
    if (!$errors) {
      $pdo->beginTransaction();
      $pdo->prepare('UPDATE verification_records SET status = ?, remarks = ?, reviewer_id = ?, reviewed_at = NOW() WHERE id = ?')->execute([$status, $remarks ?: null, $_SESSION['user_id'], $id]);
      if ($status !== $record['status']) {
        create_notification((int)$record['user_id'], 'Verification status updated', 'Your ' . $record['verification_type'] . ' status is now ' . label($status) . '.', 'profile.php');
      }
      $pdo->commit();
      audit('Verification Reviewed', 'Verification record #' . $id . ' set to ' . $status . '.');
      flash('success', 'Verification record updated.');
      redirect_back();
    }
  } elseif ($act === 'add') {
    $uid = (int)input('user_id');
    $type = input('verification_type');
    $status = input('status');
    $ck = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id = ? AND role = "customer"');
    $ck->execute([$uid]);
    if (!$ck->fetchColumn()) {
      $errors[] = 'Choose a customer.';
    }
    if (!in_array($type, $types, true)) {
      $errors[] = 'Choose a verification type.';
    }
    if (!in_array($status, $statuses, true)) {
      $errors[] = 'Invalid status.';
    }
    if (!$errors) {
      $rev = in_array($status, ['verified', 'rejected'], true);
      $pdo->beginTransaction();
      $pdo->prepare('INSERT INTO verification_records (user_id, verification_type, status, reviewer_id, reviewed_at, remarks) VALUES (?,?,?,?,?,?)')
        ->execute([$uid, $type, $status, $rev ? $_SESSION['user_id'] : null, $rev ? date('Y-m-d H:i:s') : null, input('remarks') ?: null]);
      create_notification($uid, 'Mock verification record added', 'An administrator added a ' . $type . ' record with status ' . label($status) . '.', 'profile.php');
      $pdo->commit();
      audit('Verification Created', 'Mock verification record created for user #' . $uid . '.');
      flash('success', 'Record added.');
      redirect_back();
    }
  } elseif ($act === 'delete') {
    $pdo->prepare('DELETE FROM verification_records WHERE id = ?')->execute([$id]);
    audit('Verification Deleted', 'Verification record #' . $id . ' deleted.');
    flash('success', 'Record deleted.');
    redirect_back();
  }
}
$status = input('status_filter');
$q = input('q');
$where = ['1=1'];
$args = [];
if (in_array($status, $statuses, true)) {
  $where[] = 'v.status = ?';
  $args[] = $status;
}
if ($q !== '') {
  $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)';
  array_push($args, "%$q%", "%$q%");
}
$W = implode(' AND ', $where);
$c = $pdo->prepare("SELECT COUNT(*) FROM verification_records v JOIN users u ON u.id = v.user_id WHERE $W");
$c->execute($args);
$pg = paginate((int)$c->fetchColumn(), 10);
$st = $pdo->prepare("SELECT v.*, u.full_name, u.email, r.full_name reviewer FROM verification_records v JOIN users u ON u.id = v.user_id LEFT JOIN users r ON r.id = v.reviewer_id WHERE $W ORDER BY (v.status = 'pending_review') DESC, v.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();
$customers = $pdo->query('SELECT id, full_name, email FROM users WHERE role = "customer" ORDER BY full_name')->fetchAll();
$pageTitle = 'Verification Records';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger">
    <ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div><?php endif; ?>
<div class="alert alert-info small">These are mock records for the academic demo. Do not store real government IDs or sensitive documents.</div>
<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-4"><input name="q" class="form-control" placeholder="Search customer" value="<?= e($q) ?>"></div>
      <div class="col-md-3"><select name="status_filter" class="form-select">
          <option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-5 d-flex gap-2"><button class="btn btn-navy">Filter</button><a class="btn btn-light" href="?">Reset</a><button type="button" class="btn btn-success ms-auto" data-bs-toggle="modal" data-bs-target="#addV"><i class="bi bi-plus-lg"></i> Add record</button></div>
    </form>
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Customer</th>
          <th>Type</th>
          <th>Status</th>
          <th>Reviewer</th>
          <th>Review date</th>
          <th>Remarks</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?><tr>
            <td><?= (int)$r['id'] ?></td>
            <td><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['email']) ?></div>
            </td>
            <td><?= e($r['verification_type']) ?><div class="small text-muted"><?= e($r['customer_note']) ?></div>
            </td>
            <td><?= badge($r['status']) ?></td>
            <td><?= e($r['reviewer'] ?? '-') ?></td>
            <td class="small"><?= e($r['reviewed_at'] ?? '-') ?></td>
            <td class="small"><?= e($r['remarks'] ?? '') ?></td>
            <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#rev" data-id="<?= $r['id'] ?>" data-status="<?= e($r['status']) ?>" data-remarks="<?= e($r['remarks']) ?>"><i class="bi bi-clipboard-check"></i> Review</button>
              <form method="post" class="d-inline" data-confirm="Delete this verification record?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            </td>
          </tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr>
            <td colspan="8" class="text-center text-muted py-4">No verification records.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white"><?= pagination_html($pg) ?></div>
</div>

<div class="modal fade" id="rev" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="review"><input type="hidden" name="id" id="revId">
      <div class="modal-header">
        <h5 class="modal-title">Review record</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2"><label class="form-label">Status</label><select name="status" id="revStatus" class="form-select"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"><?= e(label($s)) ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Administrative remarks</label><input name="remarks" id="revRemarks" maxlength="255" class="form-control"></div>
      </div>
      <div class="modal-footer"><button class="btn btn-navy">Save review</button></div>
    </form>
  </div>
</div>
<div class="modal fade" id="addV" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="modal-header">
        <h5 class="modal-title">Add mock record</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2"><label class="form-label">Customer</label><select name="user_id" class="form-select" required>
            <option value="">Select...</option><?php foreach ($customers as $cu): ?><option value="<?= $cu['id'] ?>"><?= e($cu['full_name']) ?> (<?= e($cu['email']) ?>)</option><?php endforeach; ?>
          </select></div>
        <div class="mb-2"><label class="form-label">Type</label><select name="verification_type" class="form-select" required><?php foreach ($types as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $s === 'pending_review' ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Remarks</label><input name="remarks" maxlength="255" class="form-control"></div>
      </div>
      <div class="modal-footer"><button class="btn btn-navy">Add record</button></div>
    </form>
  </div>
</div>
<script>
  document.getElementById('rev').addEventListener('show.bs.modal', ev => {
    const b = ev.relatedTarget;
    revId.value = b.dataset.id;
    revStatus.value = b.dataset.status;
    revRemarks.value = b.dataset.remarks;
  });
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>