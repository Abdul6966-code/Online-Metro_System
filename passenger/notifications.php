<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'Notifications';
$page_icon  = 'fas fa-bell';

$pid = $_SESSION['passenger_id'];

// Mark all as read when viewing
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE passenger_id=?")->execute([$pid]);

$filter = $_GET['type'] ?? '';
$sql = "SELECT * FROM notifications WHERE passenger_id=?";
$params = [$pid];
if ($filter) { $sql .= " AND type=?"; $params[] = $filter; }
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- Filter -->
<div class="d-flex gap-2 mb-4 flex-wrap">
  <a href="notifications.php" class="btn btn-sm <?= !$filter?'btn-primary':'btn-outline-secondary' ?>">All</a>
  <a href="?type=booking" class="btn btn-sm <?= $filter==='booking'?'btn-dark':'btn-outline-dark' ?>">
    <i class="fas fa-ticket-alt me-1"></i>Booking
  </a>
  <a href="?type=departure" class="btn btn-sm <?= $filter==='departure'?'btn-info text-white':'btn-outline-info' ?>">
    <i class="fas fa-train me-1"></i>Departure
  </a>
  <a href="?type=arrival" class="btn btn-sm <?= $filter==='arrival'?'btn-success':'btn-outline-success' ?>">
    <i class="fas fa-check-circle me-1"></i>Arrival
  </a>
  <a href="?type=delay" class="btn btn-sm <?= $filter==='delay'?'btn-warning':'btn-outline-warning' ?>">
    <i class="fas fa-clock me-1"></i>Delay
  </a>
  <a href="?type=general" class="btn btn-sm <?= $filter==='general'?'btn-secondary':'btn-outline-secondary' ?>">
    <i class="fas fa-info-circle me-1"></i>General
  </a>
</div>

<?php if ($notifications): ?>
  <?php
  $type_icons = [
    'arrival'   => ['fas fa-map-marker-alt', '#27ae60'],
    'departure' => ['fas fa-train',          '#3498db'],
    'delay'     => ['fas fa-clock',          '#f39c12'],
    'booking'   => ['fas fa-ticket-alt',     '#9b59b6'],
    'general'   => ['fas fa-info-circle',    '#6c757d'],
  ];
  ?>
  <?php foreach ($notifications as $n): ?>
    <?php [$icon, $color] = $type_icons[$n['type']] ?? ['fas fa-bell', '#6c757d']; ?>
    <div class="notif-item <?= e($n['type']) ?> mb-2 d-flex gap-3">
      <div style="width:38px;height:38px;background:<?= $color ?>22;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <i class="<?= $icon ?>" style="color:<?= $color ?>;font-size:14px"></i>
      </div>
      <div class="flex-grow-1">
        <div class="notif-title"><?= e($n['title']) ?></div>
        <div class="notif-msg" style="white-space:pre-line"><?= e($n['message']) ?></div>
        <div class="notif-time"><i class="fas fa-clock me-1"></i><?= format_dt($n['created_at']) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
<?php else: ?>
  <div class="text-center py-5">
    <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
    <h5 class="text-muted"><?= $filter ? 'No ' . $filter . ' notifications' : 'No notifications yet' ?></h5>
    <p class="text-muted">You'll receive updates about your journeys here.</p>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
