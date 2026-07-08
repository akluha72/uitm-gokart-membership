<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// ---- Handle actions (activate / deactivate / delete) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target = (int)($_POST['user_id'] ?? 0);

    if ($target === $_SESSION['user_id']) {
        flash_set('warning', 'You cannot modify your own admin account here.');
    } elseif ($action === 'deactivate') {
        $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ? AND role = 'member'")->execute([$target]);
        flash_set('success', 'Member deactivated.');
    } elseif ($action === 'activate') {
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'member'")->execute([$target]);
        flash_set('success', 'Member activated.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'member'")->execute([$target]);
        flash_set('success', 'Member deleted.');
    }
    // Preserve current filters in the redirect
    redirect('/admin/members.php?' . http_build_query($_GET));
}

// ---- Search + filters ---------------------------------------------------
$search = clean_text($_GET['q'] ?? '');
$tier   = (int)($_GET['tier'] ?? 0);
$status = in_array($_GET['status'] ?? '', ['active', 'inactive'], true) ? $_GET['status'] : '';

$where  = ["u.role = 'member'"];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($tier)          { $where[] = 'u.tier_id = ?'; $params[] = $tier; }
if ($status !== '') { $where[] = 'u.status = ?';  $params[] = $status; }
$whereSql = implode(' AND ', $where);

// ---- Pagination ---------------------------------------------------------
$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $whereSql");
$countStmt->execute($params);
$total     = (int)$countStmt->fetchColumn();
$pages     = max(1, (int)ceil($total / $perPage));
$page      = min($page, $pages);
$offset    = ($page - 1) * $perPage;

$sql = "SELECT u.*, t.name AS tier_name
          FROM users u
     LEFT JOIN membership_tiers t ON t.id = u.tier_id
         WHERE $whereSql
      ORDER BY u.id DESC
         LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

$tiers = $pdo->query('SELECT * FROM membership_tiers ORDER BY annual_fee')->fetchAll();

/** Build a query string for pagination links preserving filters. */
function page_link(int $p): string
{
    return '?' . http_build_query(array_merge($_GET, ['page' => $p]));
}

$page_title = 'Manage Members';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">Manage Members</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<!-- Search / filter form -->
<form method="get" class="row g-2 mb-3">
  <div class="col-md-5">
    <input type="text" name="q" class="form-control" placeholder="Search by name, e-mail or username…" value="<?= e($search) ?>">
  </div>
  <div class="col-md-3">
    <select name="tier" class="form-select">
      <option value="0">All tiers</option>
      <?php foreach ($tiers as $t): ?>
        <option value="<?= (int)$t['id'] ?>" <?= $tier === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <select name="status" class="form-select">
      <option value="">All status</option>
      <option value="active"   <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
    </select>
  </div>
  <div class="col-md-2 d-grid">
    <button class="btn btn-danger"><i class="bi bi-search"></i> Search</button>
  </div>
</form>

<p class="text-secondary small">Found <strong><?= number_format($total) ?></strong> member(s).</p>

<div class="table-responsive">
  <table class="table table-striped table-hover align-middle" id="membersTable">
    <thead class="table-dark">
      <tr>
        <th>ID</th><th>Name</th><th>Username</th><th>E-mail</th><th>Phone</th>
        <th>Tier</th><th>Expiry</th><th>Status</th><th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$members): ?>
        <tr><td colspan="9" class="text-center text-secondary py-4">No members match your search.</td></tr>
      <?php endif; ?>
      <?php foreach ($members as $m): ?>
        <?php $expired = !$m['membership_expiry'] || $m['membership_expiry'] < date('Y-m-d'); ?>
        <tr>
          <td><?= (int)$m['id'] ?></td>
          <td><?= e($m['full_name']) ?></td>
          <td><?= e($m['username']) ?></td>
          <td><?= e($m['email']) ?></td>
          <td><?= e($m['phone']) ?></td>
          <td><?= e($m['tier_name'] ?? '—') ?></td>
          <td class="<?= $expired ? 'text-danger' : '' ?>">
            <?= $m['membership_expiry'] ? e((new DateTime($m['membership_expiry']))->format('d M Y')) : '—' ?>
          </td>
          <td>
            <span class="badge bg-<?= $m['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($m['status']) ?></span>
          </td>
          <td class="text-end text-nowrap">
            <a href="<?= BASE_URL ?>/admin/member_edit.php?id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="post" action="?<?= e(http_build_query($_GET)) ?>" class="d-inline">
              <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
              <?php if ($m['status'] === 'active'): ?>
                <button name="action" value="deactivate" class="btn btn-sm btn-outline-warning" title="Deactivate"
                        data-confirm="Deactivate <?= e($m['full_name']) ?>?"><i class="bi bi-pause-circle"></i></button>
              <?php else: ?>
                <button name="action" value="activate" class="btn btn-sm btn-outline-success" title="Activate"
                        data-confirm="Activate <?= e($m['full_name']) ?>?"><i class="bi bi-play-circle"></i></button>
              <?php endif; ?>
              <button name="action" value="delete" class="btn btn-sm btn-outline-danger" title="Delete"
                      data-confirm="Permanently delete <?= e($m['full_name']) ?>? This cannot be undone."><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
  <nav aria-label="Member pages">
    <ul class="pagination justify-content-center">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= e(page_link($page - 1)) ?>">Previous</a>
      </li>
      <?php
        $start = max(1, $page - 2);
        $end   = min($pages, $page + 2);
        if ($start > 1) echo '<li class="page-item"><a class="page-link" href="' . e(page_link(1)) . '">1</a></li><li class="page-item disabled"><span class="page-link">…</span></li>';
        for ($i = $start; $i <= $end; $i++): ?>
          <li class="page-item <?= $i === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= e(page_link($i)) ?>"><?= $i ?></a>
          </li>
      <?php endfor;
        if ($end < $pages) echo '<li class="page-item disabled"><span class="page-link">…</span></li><li class="page-item"><a class="page-link" href="' . e(page_link($pages)) . '">' . $pages . '</a></li>';
      ?>
      <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= e(page_link($page + 1)) ?>">Next</a>
      </li>
    </ul>
  </nav>
  <p class="text-center text-secondary small">Page <?= $page ?> of <?= $pages ?></p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
