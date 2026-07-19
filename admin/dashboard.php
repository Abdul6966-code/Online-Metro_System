<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_admin();

$page_title = 'Dashboard';
$page_icon  = 'fas fa-tachometer-alt';

// Stats
$stats = [];
$stats['passengers'] = $pdo->query("SELECT COUNT(*) FROM passengers")->fetchColumn();
$stats['tickets']    = $pdo->query("SELECT COUNT(*) FROM tickets WHERE payment_status='confirmed'")->fetchColumn();
$stats['schedules']  = $pdo->query("SELECT COUNT(*) FROM schedules")->fetchColumn();
$stats['revenue']    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM tickets WHERE payment_status='confirmed'")->fetchColumn();

// Recent tickets
$recent = $pdo->query(
    "SELECT t.*, p.full_name as passenger_name, p.phone,
            s1.name as from_station, s2.name as to_station,
            sc.departure_time
     FROM tickets t
     JOIN passengers p  ON p.id = t.passenger_id
     JOIN schedules sc  ON sc.id = t.schedule_id
     JOIN stations s1   ON s1.id = sc.from_station_id
     JOIN stations s2   ON s2.id = sc.to_station_id
     ORDER BY t.created_at DESC LIMIT 8"
)->fetchAll();

// All schedules (daily recurring)
$today_sch = $pdo->query(
    "SELECT sc.*, tr.name as train_name, s1.name as from_station, s2.name as to_station,
            (SELECT COUNT(*) FROM tickets t WHERE t.schedule_id=sc.id AND t.payment_status='confirmed' AND (t.travel_date IS NULL OR t.travel_date >= CURDATE())) as booked
     FROM schedules sc
     JOIN trains tr   ON tr.id = sc.train_id
     JOIN stations s1 ON s1.id = sc.from_station_id
     JOIN stations s2 ON s2.id = sc.to_station_id
     ORDER BY sc.departure_time"
)->fetchAll();

include 'includes/header.php';
?>

<?php show_flash(); ?>

<!-- Stats Row -->
<div class="row g-4 mb-4">
  <?php
  $cards = [
    ['Passengers',   $stats['passengers'], 'fas fa-users',      '#27ae60', '#e8f5e9'],
    ['Tickets Sold', $stats['tickets'],    'fas fa-ticket-alt', '#3498db', '#e3f2fd'],
    ['Schedules',   $stats['schedules'],  'fas fa-calendar',   '#9b59b6', '#f3e5f5'],
    ['Total Revenue','Rs. ' . number_format($stats['revenue']), 'fas fa-money-bill-wave', '#e67e22', '#fff3e0'],
  ];
  foreach ($cards as [$label, $value, $icon, $color, $bg]): ?>
  <div class="col-md-3">
    <div class="card stat-card border-0">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon" style="background:<?= $color ?>;min-width:56px">
          <i class="<?= $icon ?>"></i>
        </div>
        <div>
          <div class="stat-value"><?= e((string)$value) ?></div>
          <div class="stat-label"><?= e($label) ?></div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">

  <!-- Today's Schedules -->
  <div class="col-lg-6">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-calendar-day me-2 text-success"></i>Train Schedules (Daily)</h5>
        <a href="schedules.php" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
      <?php if ($today_sch): ?>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Train</th><th>Route</th><th>Departs</th><th>Status</th><th>Booked</th></tr></thead>
          <tbody>
          <?php foreach ($today_sch as $s): ?>
            <tr>
              <td class="fw-semibold"><?= e($s['train_name']) ?></td>
              <td class="text-muted" style="font-size:12px"><?= e($s['from_station']) ?> → <?= e($s['to_station']) ?></td>
              <td><?= format_time($s['departure_time']) ?></td>
              <td><?= status_badge($s['status']) ?></td>
              <td><span class="badge bg-primary"><?= $s['booked'] ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <div class="text-center py-4 text-muted"><i class="fas fa-calendar-times fa-2x mb-2"></i><br>No schedules yet</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recent Tickets -->
  <div class="col-lg-6">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-ticket-alt me-2 text-primary"></i>Recent Bookings</h5>
        <a href="tickets.php" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
      <?php if ($recent): ?>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead><tr><th>Code</th><th>Passenger</th><th>Route</th><th>Rs.</th><th>Method</th></tr></thead>
          <tbody>
          <?php foreach ($recent as $t): ?>
            <tr>
              <td><code style="font-size:11px"><?= e($t['ticket_code']) ?></code></td>
              <td><?= e($t['passenger_name']) ?></td>
              <td style="font-size:12px;color:#666"><?= e($t['from_station']) ?> → <?= e($t['to_station']) ?></td>
              <td class="fw-semibold"><?= number_format($t['amount'], 0) ?></td>
              <td><?= status_badge($t['payment_method']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <div class="text-center py-4 text-muted"><i class="fas fa-inbox fa-2x mb-2"></i><br>No bookings yet</div>
      <?php endif; ?>
    </div>
  </div>

</div>

<?php include 'includes/footer.php'; ?>
