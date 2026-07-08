<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// ---- Search filters: by member name AND payment status ------------------
$search = clean_text($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['paid', 'pending', 'failed'], true) ? $_GET['status'] : '';

$where  = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR p.reference_no LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($status !== '') {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);

// ---- Pagination ---------------------------------------------------------
$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM payments p JOIN users u ON u.id = p.user_id WHERE $whereSql"
);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$pages  = max(1, (int)ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.*, u.full_name, u.username, t.name AS tier_name
          FROM payments p
          JOIN users u ON u.id = p.user_id
          JOIN membership_tiers t ON t.id = p.tier_id
         WHERE $whereSql
      ORDER BY p.paid_at DESC
         LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Totals for the current filter
$sumStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount),0) FROM payments p JOIN users u ON u.id = p.user_id
      WHERE $whereSql AND p.status = 'paid'"
);
$sumStmt->execute($params);
$sumPaid = (float)$sumStmt->fetchColumn();

function page_link(int $p): string
{
    return '?' . http_build_query(array_merge($_GET, ['page' => $p]));
}

$page_title = 'Membership Payments';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">Membership Payments</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<!-- Search: member name + payment status (required feature #6) -->
<form method="get" class="row g-2 mb-3">
  <div class="col-md-6">
    <input type="text" name="q" class="form-control" placeholder="Search by member name, username or reference no…" value="<?= e($search) ?>">
  </div>
  <div class="col-md-3">
    <select name="status" class="form-select">
      <option value="">All statuses</option>
      <option value="paid"    <?= $status === 'paid' ? 'selected' : '' ?>>Paid</option>
      <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="failed"  <?= $status === 'failed' ? 'selected' : '' ?>>Failed</option>
    </select>
  </div>
  <div class="col-md-3 d-grid">
    <button class="btn btn-danger"><i class="bi bi-search"></i> Search Payments</button>
  </div>
</form>

<div class="row g-2 mb-3">
  <div class="col-auto"><span class="badge bg-secondary fs-6">Records: <?= number_format($total) ?></span></div>
  <div class="col-auto"><span class="badge bg-success fs-6">Total Paid (filtered): <?= e(money($sumPaid)) ?></span></div>
</div>

<div class="table-responsive">
  <table class="table table-striped table-hover align-middle">
    <thead class="table-dark">
      <tr><th>Reference</th><th>Member</th><th>Tier</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th><th></th></tr>
    </thead>
    <tbody>
      <?php if (!$payments): ?>
        <tr><td colspan="8" class="text-center text-secondary py-4">No payments match your search.</td></tr>
      <?php endif; ?>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td class="small"><?= e($p['reference_no']) ?></td>
          <td><?= e($p['full_name']) ?><br><span class="text-secondary small"><?= e($p['username']) ?></span></td>
          <td><?= e($p['tier_name']) ?></td>
          <td><?= e(money((float)$p['amount'])) ?></td>
          <td class="text-uppercase small"><?= e($p['method']) ?></td>
          <td><span class="badge bg-<?= $p['status'] === 'paid' ? 'success' : ($p['status'] === 'pending' ? 'warning text-dark' : 'danger') ?>"><?= e($p['status']) ?></span></td>
          <td class="small"><?= e((new DateTime($p['paid_at']))->format('d M Y')) ?></td>
          <td><a href="<?= BASE_URL ?>/member/receipt.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-receipt"></i></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($pages > 1): ?>
  <nav>
    <ul class="pagination justify-content-center">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_link($page - 1)) ?>">Previous</a></li>
      <?php
        $start = max(1, $page - 2); $end = min($pages, $page + 2);
        for ($i = $start; $i <= $end; $i++): ?>
          <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(page_link($i)) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
      <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_link($page + 1)) ?>">Next</a></li>
    </ul>
  </nav>
  <p class="text-center text-secondary small">Page <?= $page ?> of <?= $pages ?> · <?= number_format($total) ?> records</p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
