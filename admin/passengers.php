<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_admin();

$page_title = 'Passengers';
$page_icon  = 'fas fa-users';

// Toggle block/unblock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $pid    = (int)($_POST['pid'] ?? 0);
    if ($pid && in_array($action, ['block','unblock'])) {
        $newStatus = $action === 'block' ? 'blocked' : 'active';
        $pdo->prepare("UPDATE passengers SET status=? WHERE id=?")->execute([$newStatus, $pid]);
        set_flash('success', 'Passenger status updated.');
    }
    header('Location: passengers.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT p.*,
        (SELECT COUNT(*) FROM tickets t WHERE t.passenger_id=p.id AND t.payment_status='confirmed') as ticket_count
        FROM passengers p";
$params = [];
if ($search) {
    $sql .= " WHERE p.full_name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$passengers = $stmt->fetchAll();

include 'includes/header.php';
?>

<?php show_flash(); ?>

<div class="table-card">
  <div class="table-card-header">
    <h5><i class="fas fa-users me-2"></i>All Passengers (<?= count($passengers) ?>)</h5>
    <form class="d-flex gap-2" method="GET">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, phone..."
             value="<?= e($search) ?>" style="width:240px">
      <button class="btn btn-sm btn-primary">Search</button>
      <?php if ($search): ?><a href="passengers.php" class="btn btn-sm btn-outline-secondary">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>CNIC</th>
          <th>Tickets</th>
          <th>Status</th>
          <th>Joined</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($passengers): ?>
          <?php foreach ($passengers as $i => $p): ?>
          <tr>
            <td class="text-muted" style="font-size:12px"><?= $i+1 ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;background:#1a3c5e;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:12px;flex-shrink:0">
                  <?= strtoupper(substr($p['full_name'],0,1)) ?>
                </div>
                <?= e($p['full_name']) ?>
              </div>
            </td>
            <td style="font-size:13px"><?= e($p['email']) ?></td>
            <td style="font-size:13px"><?= e($p['phone']) ?></td>
            <td style="font-size:12px;color:#888"><?= e($p['cnic'] ?: '—') ?></td>
            <td><span class="badge bg-primary"><?= $p['ticket_count'] ?></span></td>
            <td><?= status_badge($p['status']) ?></td>
            <td style="font-size:12px;color:#888"><?= format_date($p['created_at']) ?></td>
            <td>
              <form method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="pid" value="<?= $p['id'] ?>">
                <?php if ($p['status'] === 'active'): ?>
                  <input type="hidden" name="action" value="block">
                  <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Block this passenger?')">
                    <i class="fas fa-ban"></i> Block
                  </button>
                <?php else: ?>
                  <input type="hidden" name="action" value="unblock">
                  <button class="btn btn-sm btn-outline-success">
                    <i class="fas fa-check-circle"></i> Unblock
                  </button>
                <?php endif; ?>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="9" class="text-center py-4 text-muted">
            <?= $search ? 'No passengers match your search.' : 'No passengers registered yet.' ?>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
