<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['admin']);
$pdo = db();
$count = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$stats = [
  ['Registered users', $count('SELECT COUNT(*) FROM users'), 'people', ''],
  ['Products', $count('SELECT COUNT(*) FROM products WHERE is_deleted = 0'), 'box-seam', ''],
  ['Categories', $count('SELECT COUNT(*) FROM categories'), 'tags', ''],
  ['Order requests', $count('SELECT COUNT(*) FROM orders'), 'clipboard-check', ''],
  ['Pending requests', $count('SELECT COUNT(*) FROM orders WHERE status = "pending"'), 'hourglass-split', 'warn'],
  ['Approved (simulation)', $count('SELECT COUNT(*) FROM orders WHERE status = "approved_for_simulation"'), 'check-circle', 'ok'],
  ['Rejected', $count('SELECT COUNT(*) FROM orders WHERE status = "rejected"'), 'x-circle', 'bad'],
  ['Low-stock products', $count('SELECT COUNT(*) FROM products WHERE is_deleted = 0 AND quantity <= low_stock_threshold'), 'exclamation-triangle', 'warn'],
];
$byStatus = $pdo->query('SELECT status, COUNT(*) n FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$logs = $pdo->query('SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8')->fetchAll();
$pageTitle = 'Administrator Dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <?php foreach ($stats as $s): ?>
    <div class="col-6 col-xl-3">
      <div class="card stat <?= e($s[3]) ?>">
        <div class="d-flex justify-content-between">
          <div>
            <div class="num"><?= $s[1] ?></div>
            <div class="lbl"><?= e($s[0]) ?></div>
          </div><i class="bi bi-<?= e($s[2]) ?> fs-3 text-muted"></i>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header">Requests by status</div>
      <div class="card-body"><canvas id="statusChart" height="220"></canvas></div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">Recent system activity <a href="<?= e(url('admin/audit-logs/index.php')) ?>" class="small">View all</a></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
          <thead>
            <tr>
              <th>Time</th>
              <th>User</th>
              <th>Activity</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $l): ?><tr>
                <td class="text-nowrap small"><?= e($l['created_at']) ?></td>
                <td><?= e($l['full_name'] ?? 'Guest') ?></td>
                <td><?= e($l['activity']) ?></td>
                <td class="small"><?= e($l['description']) ?></td>
              </tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
  const data = <?= json_encode($byStatus, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const statuses = Object.keys(data);
  const statusColors = {
    pending: '#f0ad4e',
    under_review: '#17a2b8',
    approved_for_simulation: '#198754',
    rejected: '#dc3545',
    cancelled: '#6c757d'
  };
  const statusLabels = {
    pending: 'Pending',
    under_review: 'Under\nreview',
    approved_for_simulation: 'Approved\n(simulation)',
    rejected: 'Rejected',
    cancelled: 'Cancelled'
  };
  const segmentLabels = {
    id: 'statusSegmentLabels',
    afterDatasetsDraw(chart) {
      const { ctx } = chart;
      const arcs = chart.getDatasetMeta(0).data;
      ctx.save();
      ctx.font = '600 11px system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.lineJoin = 'round';
      ctx.lineWidth = 3;
      ctx.strokeStyle = 'rgba(15, 35, 66, .72)';
      ctx.fillStyle = '#fff';

      arcs.forEach((arc, index) => {
        const { x, y, startAngle, endAngle, innerRadius, outerRadius } =
          arc.getProps(['x', 'y', 'startAngle', 'endAngle', 'innerRadius', 'outerRadius'], true);
        const angle = (startAngle + endAngle) / 2;
        const radius = (innerRadius + outerRadius) / 2;
        const lines = (statusLabels[statuses[index]] || statuses[index]).split('\n');
        const lineHeight = 13;
        const centerX = x + Math.cos(angle) * radius;
        const centerY = y + Math.sin(angle) * radius;

        lines.forEach((line, lineIndex) => {
          const textY = centerY + (lineIndex - (lines.length - 1) / 2) * lineHeight;
          ctx.strokeText(line, centerX, textY);
          ctx.fillText(line, centerX, textY);
        });
      });

      ctx.restore();
    }
  };
  new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    plugins: [segmentLabels],
    data: {
      labels: statuses.map(s => s.replace(/_/g, ' ')),
      datasets: [{
        data: Object.values(data),
        backgroundColor: statuses.map(s => statusColors[s] || '#6c757d')
      }]
    },
    options: {
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            generateLabels(chart) {
              const defaults = Chart.overrides.doughnut.plugins.legend.labels.generateLabels;
              return defaults(chart).map(item => ({ ...item, fontColor: item.fillStyle }));
            }
          }
        }
      }
    }
  });
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>