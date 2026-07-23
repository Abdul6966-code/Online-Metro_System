<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_admin();

$page_title = 'Schedules';
$page_icon  = 'fas fa-calendar-alt';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request.');
        header('Location: schedules.php'); exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $tid  = (int)$_POST['train_id'];
        $fid  = (int)$_POST['from_station_id'];
        $toid = (int)$_POST['to_station_id'];
        $dep  = $_POST['departure_time'];
        $arr  = $_POST['arrival_time'];
        $price = (float)$_POST['price'];
        if ($tid && $fid && $toid && $dep && $arr && $price > 0) {
            $pdo->prepare(
                "INSERT INTO schedules (train_id, from_station_id, to_station_id, departure_time, arrival_time, price, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'scheduled')"
            )->execute([$tid, $fid, $toid, $dep, $arr, $price]);
            set_flash('success', 'Schedule added.');
        } else {
            set_flash('error', 'All fields are required.');
        }

    } elseif ($action === 'edit') {
        $pdo->prepare(
            "UPDATE schedules SET train_id=?, from_station_id=?, to_station_id=?,
             departure_time=?, arrival_time=?, price=? WHERE id=?"
        )->execute([
            (int)$_POST['train_id'],
            (int)$_POST['from_station_id'],
            (int)$_POST['to_station_id'],
            $_POST['departure_time'],
            $_POST['arrival_time'],
            (float)$_POST['price'],
            (int)$_POST['schedule_id'],
        ]);
        set_flash('success', 'Schedule updated.');

    } elseif ($action === 'delete') {
        $sid = (int)$_POST['schedule_id'];
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE schedule_id=? AND payment_status='confirmed' AND (travel_date IS NULL OR travel_date >= CURDATE())");
        $cnt->execute([$sid]);
        if ($cnt->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete: passengers have upcoming bookings on this schedule.');
        } else {
            try {
                $pdo->prepare("DELETE FROM schedules WHERE id=?")->execute([$sid]);
                set_flash('success', 'Schedule deleted.');
            } catch (PDOException $e) {
                set_flash('error', 'Cannot delete: this schedule has historical bookings or tickets associated with it.');
            }
        }

    } elseif ($action === 'status') {
        $sid    = (int)$_POST['schedule_id'];
        $status = $_POST['new_status'];
        $delay  = (int)($_POST['delay_minutes'] ?? 0);
        $reason = trim($_POST['delay_reason'] ?? '');
        $allowed = ['scheduled','on_time','delayed','cancelled','arrived'];

        if (in_array($status, $allowed)) {
            $pdo->prepare(
                "UPDATE schedules SET status=?, delay_minutes=?, delay_reason=? WHERE id=?"
            )->execute([$status, $delay, $reason, $sid]);

            $sch = $pdo->prepare(
                "SELECT sc.departure_time, sc.arrival_time, s1.name as fn, s2.name as tn
                 FROM schedules sc
                 JOIN stations s1 ON s1.id=sc.from_station_id
                 JOIN stations s2 ON s2.id=sc.to_station_id WHERE sc.id=?"
            );
            $sch->execute([$sid]);
            $s = $sch->fetch();

            $depStr = format_time($s['departure_time']);
            $notifTitle = match($status) {
                'on_time'   => 'Train On Time',
                'delayed'   => 'Train Delayed',
                'cancelled' => 'Train Cancelled',
                'arrived'   => 'Train Arrived',
                default     => 'Schedule Update',
            };
            $notifMsg = match($status) {
                'on_time'   => "Your train from {$s['fn']} to {$s['tn']} (departs {$depStr}) is running on time.",
                'delayed'   => "Your train from {$s['fn']} to {$s['tn']} (departs {$depStr}) is delayed by {$delay} min." . ($reason ? " Reason: $reason" : ''),
                'cancelled' => "Your train from {$s['fn']} to {$s['tn']} (departs {$depStr}) has been cancelled. Please contact support.",
                'arrived'   => "Your train from {$s['fn']} to {$s['tn']} has arrived at the destination.",
                default     => "Status updated to " . ucfirst($status) . " for {$s['fn']} → {$s['tn']} ({$depStr}).",
            };
            $notifType = match($status) { 'arrived'=>'arrival', 'delayed'=>'delay', default=>'departure' };
            notify_passengers_for_schedule($pdo, $sid, $notifTitle, $notifMsg, $notifType);
            set_flash('success', 'Status updated and passengers notified.');
        }
    }

    header('Location: schedules.php'); exit;
}

$trains   = $pdo->query("SELECT id, name, train_number FROM trains WHERE status='active' ORDER BY name")->fetchAll();
$stations = $pdo->query("SELECT id, name FROM stations ORDER BY name")->fetchAll();

$schedules = $pdo->query(
    "SELECT sc.*, tr.name as train_name, tr.train_number,
            s1.name as from_station, s2.name as to_station,
            (SELECT COUNT(*) FROM tickets t WHERE t.schedule_id=sc.id AND t.payment_status='confirmed' AND (t.travel_date IS NULL OR t.travel_date >= CURDATE())) as upcoming_bookings
     FROM schedules sc
     JOIN trains tr   ON tr.id=sc.train_id
     JOIN stations s1 ON s1.id=sc.from_station_id
     JOIN stations s2 ON s2.id=sc.to_station_id
     ORDER BY sc.departure_time ASC"
)->fetchAll();

$edit_sch = null;
if (isset($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM schedules WHERE id=?");
    $es->execute([(int)$_GET['edit']]);
    $edit_sch = $es->fetch();
}

include 'includes/header.php';
?>

<?php show_flash(); ?>

<div class="row g-4">

  <!-- Add / Edit Form -->
  <div class="col-lg-4">
    <div class="form-card">
      <h5 class="fw-bold mb-3">
        <i class="fas fa-<?= $edit_sch ? 'edit' : 'plus-circle' ?> me-2 text-primary"></i>
        <?= $edit_sch ? 'Edit Schedule' : 'Add Schedule' ?>
      </h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action"     value="<?= $edit_sch ? 'edit' : 'add' ?>">
        <?php if ($edit_sch): ?>
          <input type="hidden" name="schedule_id" value="<?= $edit_sch['id'] ?>">
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label">Train</label>
          <select name="train_id" class="form-select" required>
            <option value="">Select Train</option>
            <?php foreach ($trains as $tr): ?>
              <option value="<?= $tr['id'] ?>" <?= ($edit_sch && $edit_sch['train_id']==$tr['id']) ? 'selected' : '' ?>>
                <?= e($tr['name']) ?> (<?= e($tr['train_number']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">From Station</label>
          <select name="from_station_id" class="form-select" required>
            <option value="">Select Station</option>
            <?php foreach ($stations as $s): ?>
              <option value="<?= $s['id'] ?>" <?= ($edit_sch && $edit_sch['from_station_id']==$s['id']) ? 'selected' : '' ?>>
                <?= e($s['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">To Station</label>
          <select name="to_station_id" class="form-select" required>
            <option value="">Select Station</option>
            <?php foreach ($stations as $s): ?>
              <option value="<?= $s['id'] ?>" <?= ($edit_sch && $edit_sch['to_station_id']==$s['id']) ? 'selected' : '' ?>>
                <?= e($s['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row">
          <div class="col-6 mb-3">
            <label class="form-label">Departure Time</label>
            <input type="time" name="departure_time" class="form-control" required
                   value="<?= $edit_sch ? substr($edit_sch['departure_time'], 0, 5) : '' ?>">
          </div>
          <div class="col-6 mb-3">
            <label class="form-label">Arrival Time</label>
            <input type="time" name="arrival_time" class="form-control" required
                   value="<?= $edit_sch ? substr($edit_sch['arrival_time'], 0, 5) : '' ?>">
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label">Ticket Price (Rs.)</label>
          <div class="input-group">
            <span class="input-group-text">Rs.</span>
            <input type="number" name="price" class="form-control" step="0.01" min="1" required
                   value="<?= $edit_sch ? $edit_sch['price'] : '' ?>" placeholder="40.00">
          </div>
          <div class="form-text">This is the per-segment price. Multi-stop fare = segments × this price.</div>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-metro">
            <i class="fas fa-save me-2"></i><?= $edit_sch ? 'Update Schedule' : 'Add Schedule' ?>
          </button>
          <?php if ($edit_sch): ?>
            <a href="schedules.php" class="btn btn-outline-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Info card -->
    <div class="mt-3 p-3 rounded-3" style="background:#e8f5e9;border-left:4px solid #27ae60;font-size:13px">
      <i class="fas fa-info-circle me-1 text-success"></i>
      <strong>Daily Schedule:</strong> Each entry runs every day. Passengers pick their travel date when booking.
      Price shown is per segment — multi-stop journeys are priced automatically.
    </div>
  </div>

  <!-- Schedules List -->
  <div class="col-lg-8">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-list me-2"></i>All Schedules (<?= count($schedules) ?>)</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Train</th>
              <th>Route</th>
              <th>Departs</th>
              <th>Arrives</th>
              <th>Price/seg</th>
              <th>Upcoming</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($schedules): ?>
              <?php foreach ($schedules as $s): ?>
              <tr>
                <td>
                  <div class="fw-semibold" style="font-size:13px"><?= e($s['train_name']) ?></div>
                  <div style="font-size:11px;color:#888"><?= e($s['train_number']) ?></div>
                </td>
                <td style="font-size:13px"><?= e($s['from_station']) ?> → <?= e($s['to_station']) ?></td>
                <td>
                  <span class="fw-bold" style="color:#1a3c5e"><?= format_time($s['departure_time']) ?></span>
                </td>
                <td>
                  <span class="fw-bold" style="color:#27ae60"><?= format_time($s['arrival_time']) ?></span>
                </td>
                <td class="fw-semibold">Rs. <?= number_format($s['price'], 0) ?></td>
                <td>
                  <span class="badge bg-primary"><?= $s['upcoming_bookings'] ?></span>
                </td>
                <td>
                  <?= status_badge($s['status']) ?>
                  <?php if ($s['status']==='delayed' && $s['delay_minutes']): ?>
                    <div style="font-size:10px;color:#e67e22">+<?= $s['delay_minutes'] ?> min</div>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                      <i class="fas fa-edit"></i>
                    </a>
                    <button class="btn btn-sm btn-outline-warning" title="Update Status"
                            data-bs-toggle="modal" data-bs-target="#statusModal"
                            data-sid="<?= $s['id'] ?>"
                            data-current="<?= $s['status'] ?>">
                      <i class="fas fa-sync"></i>
                    </button>
                    <form method="POST" class="d-inline">
                      <input type="hidden" name="csrf_token"   value="<?= csrf_token() ?>">
                      <input type="hidden" name="action"       value="delete">
                      <input type="hidden" name="schedule_id"  value="<?= $s['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this schedule?')">
                        <i class="fas fa-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="8" class="text-center py-4 text-muted">No schedules yet. Add one using the form.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<!-- Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="csrf_token"  value="<?= csrf_token() ?>">
        <input type="hidden" name="action"      value="status">
        <input type="hidden" name="schedule_id" id="modal_sid">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-sync me-2"></i>Update Schedule Status</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">New Status</label>
            <select name="new_status" id="modal_status" class="form-select" required onchange="toggleDelay(this.value)">
              <option value="scheduled">Scheduled</option>
              <option value="on_time">On Time</option>
              <option value="delayed">Delayed</option>
              <option value="cancelled">Cancelled</option>
              <option value="arrived">Arrived</option>
            </select>
          </div>
          <div id="delay_fields" style="display:none">
            <div class="mb-3">
              <label class="form-label">Delay (minutes)</label>
              <input type="number" name="delay_minutes" class="form-control" min="0" placeholder="e.g. 15">
            </div>
            <div class="mb-3">
              <label class="form-label">Reason for Delay</label>
              <input type="text" name="delay_reason" class="form-control" placeholder="e.g. Track maintenance">
            </div>
          </div>
          <div class="alert alert-info" style="font-size:13px">
            <i class="fas fa-info-circle me-1"></i>
            Passengers with upcoming confirmed tickets will be notified automatically.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning text-white fw-bold">
            <i class="fas fa-save me-1"></i>Update & Notify
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('statusModal').addEventListener('show.bs.modal', function(e) {
  var btn = e.relatedTarget;
  document.getElementById('modal_sid').value    = btn.dataset.sid;
  document.getElementById('modal_status').value = btn.dataset.current;
  toggleDelay(btn.dataset.current);
});
function toggleDelay(val) {
  document.getElementById('delay_fields').style.display = val === 'delayed' ? 'block' : 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
