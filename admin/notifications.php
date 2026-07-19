<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_admin();

$page_title = 'Notifications';
$page_icon  = 'fas fa-bell';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request.');
        header('Location: notifications.php'); exit;
    }

    $title      = trim($_POST['title'] ?? '');
    $message    = trim($_POST['message'] ?? '');
    $type       = $_POST['type'] ?? 'general';
    $target     = $_POST['target'] ?? 'all';
    $passenger_id = ($target === 'specific') ? (int)($_POST['passenger_id'] ?? 0) : null;
    $schedule_id  = ($target === 'schedule')  ? (int)($_POST['schedule_id']  ?? 0) : null;

    $validTypes = ['arrival','departure','delay','general','booking'];
    if (!in_array($type, $validTypes)) $type = 'general';

    if ($title && $message) {
        if ($target === 'all') {
            // Send to all passengers
            $passengers = $pdo->query("SELECT id FROM passengers WHERE status='active'")->fetchAll();
            $ins = $pdo->prepare("INSERT INTO notifications (passenger_id, title, message, type) VALUES (?,?,?,?)");
            foreach ($passengers as $p) {
                $ins->execute([$p['id'], $title, $message, $type]);
            }
            set_flash('success', 'Notification sent to all passengers (' . count($passengers) . ').');
        } elseif ($target === 'specific' && $passenger_id) {
            $pdo->prepare("INSERT INTO notifications (passenger_id, title, message, type) VALUES (?,?,?,?)")
                ->execute([$passenger_id, $title, $message, $type]);
            set_flash('success', 'Notification sent to passenger.');
        } elseif ($target === 'schedule' && $schedule_id) {
            notify_passengers_for_schedule($pdo, $schedule_id, $title, $message, $type);
            set_flash('success', 'Notifications sent to passengers on this schedule.');
        } else {
            set_flash('error', 'Please select a valid target.');
        }
    } else {
        set_flash('error', 'Title and message are required.');
    }
    header('Location: notifications.php'); exit;
}

$passengers = $pdo->query("SELECT id, full_name, phone FROM passengers WHERE status='active' ORDER BY full_name")->fetchAll();
$schedules  = $pdo->query(
    "SELECT sc.id, tr.name as train_name, s1.name as from_st, s2.name as to_st, sc.departure_time
     FROM schedules sc
     JOIN trains tr   ON tr.id=sc.train_id
     JOIN stations s1 ON s1.id=sc.from_station_id
     JOIN stations s2 ON s2.id=sc.to_station_id
     WHERE sc.departure_time >= CURDATE()
     ORDER BY sc.departure_time LIMIT 30"
)->fetchAll();

// Recent sent notifications
$recent = $pdo->query(
    "SELECT n.*, p.full_name as passenger_name
     FROM notifications n
     LEFT JOIN passengers p ON p.id=n.passenger_id
     ORDER BY n.created_at DESC LIMIT 20"
)->fetchAll();

include 'includes/header.php';
?>

<?php show_flash(); ?>

<div class="row g-4">

  <!-- Send Form -->
  <div class="col-lg-5">
    <div class="form-card">
      <h5 class="fw-bold mb-4"><i class="fas fa-paper-plane me-2 text-warning"></i>Send Notification</h5>
      <form method="POST" id="notifForm">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="mb-3">
          <label class="form-label">Title</label>
          <input type="text" name="title" class="form-control" placeholder="e.g. Train Delayed" required maxlength="200">
        </div>

        <div class="mb-3">
          <label class="form-label">Message</label>
          <textarea name="message" class="form-control" rows="3" required
                    placeholder="Notification message to passengers..."></textarea>
        </div>

        <div class="mb-3">
          <label class="form-label">Type</label>
          <select name="type" class="form-select">
            <option value="general">General</option>
            <option value="departure">Departure</option>
            <option value="arrival">Arrival</option>
            <option value="delay">Delay</option>
            <option value="booking">Booking</option>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">Send To</label>
          <div class="d-flex flex-column gap-2">
            <label class="d-flex align-items-center gap-2 border rounded p-2" style="cursor:pointer">
              <input type="radio" name="target" value="all" checked onchange="toggleTarget(this.value)">
              <i class="fas fa-users text-success"></i>
              <span>All Active Passengers</span>
            </label>
            <label class="d-flex align-items-center gap-2 border rounded p-2" style="cursor:pointer">
              <input type="radio" name="target" value="specific" onchange="toggleTarget(this.value)">
              <i class="fas fa-user text-primary"></i>
              <span>Specific Passenger</span>
            </label>
            <label class="d-flex align-items-center gap-2 border rounded p-2" style="cursor:pointer">
              <input type="radio" name="target" value="schedule" onchange="toggleTarget(this.value)">
              <i class="fas fa-calendar text-warning"></i>
              <span>Passengers on a Schedule</span>
            </label>
          </div>
        </div>

        <div id="target_specific" style="display:none" class="mb-3">
          <label class="form-label">Select Passenger</label>
          <select name="passenger_id" class="form-select">
            <option value="">-- Select Passenger --</option>
            <?php foreach ($passengers as $p): ?>
              <option value="<?= $p['id'] ?>"><?= e($p['full_name']) ?> (<?= e($p['phone']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div id="target_schedule" style="display:none" class="mb-3">
          <label class="form-label">Select Schedule</label>
          <select name="schedule_id" class="form-select">
            <option value="">-- Select Schedule --</option>
            <?php foreach ($schedules as $sc): ?>
              <option value="<?= $sc['id'] ?>">
                <?= e($sc['train_name']) ?> | <?= e($sc['from_st']) ?>→<?= e($sc['to_st']) ?> | <?= format_dt($sc['departure_time']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-warning text-white fw-bold w-100">
          <i class="fas fa-paper-plane me-2"></i>Send Notification
        </button>
      </form>
    </div>
  </div>

  <!-- Recent Notifications -->
  <div class="col-lg-7">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-history me-2"></i>Recent Notifications</h5>
      </div>
      <div style="max-height:620px;overflow-y:auto;padding:12px">
        <?php if ($recent): ?>
          <?php foreach ($recent as $n): ?>
          <div class="notif-item <?= e($n['type']) ?>">
            <div class="d-flex justify-content-between">
              <div class="notif-title"><?= e($n['title']) ?></div>
              <span class="badge bg-secondary" style="font-size:10px"><?= e($n['type']) ?></span>
            </div>
            <div class="notif-msg"><?= e($n['message']) ?></div>
            <div class="notif-time">
              <?php if ($n['passenger_name']): ?>
                <i class="fas fa-user me-1"></i><?= e($n['passenger_name']) ?> &bull;
              <?php else: ?>
                <i class="fas fa-users me-1"></i>All Passengers &bull;
              <?php endif; ?>
              <?= format_dt($n['created_at']) ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="text-center py-4 text-muted">
            <i class="fas fa-bell-slash fa-2x mb-2"></i><br>No notifications sent yet.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<script>
function toggleTarget(val) {
    document.getElementById('target_specific').style.display = val === 'specific' ? 'block' : 'none';
    document.getElementById('target_schedule').style.display = val === 'schedule' ? 'block' : 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
