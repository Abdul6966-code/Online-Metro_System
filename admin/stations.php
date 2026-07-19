<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_admin();

$page_title = 'Stations';
$page_icon  = 'fas fa-map-marker-alt';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request.');
        header('Location: stations.php'); exit;
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $loc  = trim($_POST['location'] ?? '');
        if ($name && $code) {
            try {
                $pdo->prepare("INSERT INTO stations (name, code, location) VALUES (?,?,?)")
                    ->execute([$name, $code, $loc]);
                set_flash('success', 'Station added.');
            } catch (PDOException $e) {
                set_flash('error', 'Station code already exists.');
            }
        } else {
            set_flash('error', 'Name and code are required.');
        }
    } elseif ($action === 'edit') {
        $sid  = (int)$_POST['station_id'];
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $loc  = trim($_POST['location'] ?? '');
        $pdo->prepare("UPDATE stations SET name=?, code=?, location=? WHERE id=?")->execute([$name, $code, $loc, $sid]);
        set_flash('success', 'Station updated.');
    } elseif ($action === 'delete') {
        $sid = (int)$_POST['station_id'];
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM schedules WHERE from_station_id=? OR to_station_id=?");
        $cnt->execute([$sid, $sid]);
        if ($cnt->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete: schedules reference this station.');
        } else {
            $pdo->prepare("DELETE FROM stations WHERE id=?")->execute([$sid]);
            set_flash('success', 'Station deleted.');
        }
    }
    header('Location: stations.php'); exit;
}

$edit_st  = null;
if (isset($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM stations WHERE id=?");
    $es->execute([(int)$_GET['edit']]);
    $edit_st = $es->fetch();
}

$stations = $pdo->query(
    "SELECT st.*,
     (SELECT COUNT(*) FROM schedules sc WHERE sc.from_station_id=st.id OR sc.to_station_id=st.id) as schedule_count
     FROM stations st ORDER BY st.name"
)->fetchAll();

include 'includes/header.php';
?>

<?php show_flash(); ?>

<div class="row g-4">
  <!-- Form -->
  <div class="col-lg-4">
    <div class="form-card">
      <h5 class="fw-bold mb-3">
        <i class="fas fa-<?= $edit_st ? 'edit' : 'plus-circle' ?> me-2 text-primary"></i>
        <?= $edit_st ? 'Edit Station' : 'Add Station' ?>
      </h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="<?= $edit_st ? 'edit' : 'add' ?>">
        <?php if ($edit_st): ?>
          <input type="hidden" name="station_id" value="<?= $edit_st['id'] ?>">
        <?php endif; ?>
        <div class="mb-3">
          <label class="form-label">Station Name</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. Lahore Junction" required
                 value="<?= e($edit_st['name'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Station Code</label>
          <input type="text" name="code" class="form-control" maxlength="10" placeholder="e.g. LJN" required
                 value="<?= e($edit_st['code'] ?? '') ?>">
        </div>
        <div class="mb-4">
          <label class="form-label">Location / City</label>
          <input type="text" name="location" class="form-control" placeholder="e.g. Lahore"
                 value="<?= e($edit_st['location'] ?? '') ?>">
        </div>
        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-metro">
            <i class="fas fa-save me-2"></i><?= $edit_st ? 'Update Station' : 'Add Station' ?>
          </button>
          <?php if ($edit_st): ?>
            <a href="stations.php" class="btn btn-outline-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- List -->
  <div class="col-lg-8">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-map-marker-alt me-2"></i>All Stations (<?= count($stations) ?>)</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr><th>Name</th><th>Code</th><th>Location</th><th>Schedules</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php if ($stations): ?>
              <?php foreach ($stations as $s): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div style="background:#27ae60;border-radius:8px;padding:8px;color:#fff;font-size:12px">
                      <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <span class="fw-semibold"><?= e($s['name']) ?></span>
                  </div>
                </td>
                <td><code class="badge bg-dark text-white" style="font-size:12px"><?= e($s['code']) ?></code></td>
                <td style="color:#666"><?= e($s['location'] ?: '—') ?></td>
                <td><span class="badge bg-primary"><?= $s['schedule_count'] ?></span></td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">
                      <i class="fas fa-edit"></i>
                    </a>
                    <form method="POST" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="station_id" value="<?= $s['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete station?')">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="5" class="text-center py-4 text-muted">No stations added yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
