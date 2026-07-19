<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_admin();

$page_title = 'Trains';
$page_icon  = 'fas fa-train';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request.');
        header('Location: trains.php'); exit;
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name   = trim($_POST['name'] ?? '');
        $num    = trim($_POST['train_number'] ?? '');
        $seats  = (int)($_POST['total_seats'] ?? 40);
        if ($name && $num && $seats > 0) {
            try {
                $pdo->prepare("INSERT INTO trains (name, train_number, total_seats) VALUES (?,?,?)")
                    ->execute([$name, $num, $seats]);
                $tid = $pdo->lastInsertId();
                // Generate seats
                $ins = $pdo->prepare("INSERT INTO seats (train_id, seat_number) VALUES (?,?)");
                for ($i = 1; $i <= $seats; $i++) {
                    $ins->execute([$tid, 'S' . str_pad($i, 2, '0', STR_PAD_LEFT)]);
                }
                set_flash('success', "Train added with $seats seats.");
            } catch (PDOException $e) {
                set_flash('error', 'Train number already exists.');
            }
        } else {
            set_flash('error', 'All fields are required.');
        }
    } elseif ($action === 'toggle') {
        $tid = (int)$_POST['train_id'];
        $pdo->prepare("UPDATE trains SET status = IF(status='active','inactive','active') WHERE id=?")->execute([$tid]);
        set_flash('success', 'Train status updated.');
    } elseif ($action === 'delete') {
        $tid = (int)$_POST['train_id'];
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM schedules WHERE train_id=?");
        $cnt->execute([$tid]);
        if ($cnt->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete: schedules exist for this train.');
        } else {
            $pdo->prepare("DELETE FROM trains WHERE id=?")->execute([$tid]);
            set_flash('success', 'Train deleted.');
        }
    }
    header('Location: trains.php'); exit;
}

$trains = $pdo->query(
    "SELECT tr.*,
     (SELECT COUNT(*) FROM seats s WHERE s.train_id=tr.id) as seat_count,
     (SELECT COUNT(*) FROM schedules sc WHERE sc.train_id=tr.id) as schedule_count
     FROM trains tr ORDER BY tr.created_at DESC"
)->fetchAll();

include 'includes/header.php';
?>

<?php show_flash(); ?>

<div class="row g-4">
  <!-- Add Form -->
  <div class="col-lg-4">
    <div class="form-card">
      <h5 class="fw-bold mb-3"><i class="fas fa-plus-circle me-2 text-primary"></i>Add New Train</h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="add">
        <div class="mb-3">
          <label class="form-label">Train Name</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. Metro Green Line" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Train Number</label>
          <input type="text" name="train_number" class="form-control" placeholder="e.g. MGL-001" required>
        </div>
        <div class="mb-4">
          <label class="form-label">Total Seats</label>
          <input type="number" name="total_seats" class="form-control" min="1" max="500" value="40" required>
          <div class="form-text">Seats will be auto-generated (S01, S02, ...)</div>
        </div>
        <button type="submit" class="btn btn-metro w-100">
          <i class="fas fa-plus me-2"></i>Add Train
        </button>
      </form>
    </div>
  </div>

  <!-- List -->
  <div class="col-lg-8">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-train me-2"></i>All Trains (<?= count($trains) ?>)</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr><th>Name</th><th>Number</th><th>Seats</th><th>Schedules</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php if ($trains): ?>
              <?php foreach ($trains as $t): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div style="background:#1a3c5e;border-radius:8px;padding:8px 10px;color:#fff">
                      <i class="fas fa-train"></i>
                    </div>
                    <span class="fw-semibold"><?= e($t['name']) ?></span>
                  </div>
                </td>
                <td><code><?= e($t['train_number']) ?></code></td>
                <td><span class="badge bg-secondary"><?= $t['seat_count'] ?> seats</span></td>
                <td><span class="badge bg-primary"><?= $t['schedule_count'] ?></span></td>
                <td><?= status_badge($t['status']) ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <form method="POST" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="train_id" value="<?= $t['id'] ?>">
                      <button class="btn btn-sm btn-outline-<?= $t['status']==='active'?'warning':'success' ?>">
                        <i class="fas fa-<?= $t['status']==='active'?'pause':'play' ?>"></i>
                        <?= $t['status']==='active'?'Deactivate':'Activate' ?>
                      </button>
                    </form>
                    <form method="POST" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="train_id" value="<?= $t['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger"
                              onclick="return confirm('Delete this train? This will also delete all its seats.')">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="6" class="text-center py-4 text-muted">No trains added yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
