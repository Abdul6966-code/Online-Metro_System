<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'Dashboard';
$page_icon  = 'fas fa-home';

$pid = $_SESSION['passenger_id'];

// Stats
$total_tickets  = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE passenger_id=? AND payment_status='confirmed'");
$total_tickets->execute([$pid]);
$total_tickets = $total_tickets->fetchColumn();

$unread_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE passenger_id=? AND is_read=0");
$unread_notif->execute([$pid]);
$unread_notif = $unread_notif->fetchColumn();

// Upcoming journeys — travel_date > today OR (travel_date = today AND journey_start_time >= now)
$upcoming = $pdo->prepare(
    "SELECT t.*, t.travel_date,
            COALESCE(sf.name, s1.name) as from_station,
            COALESCE(st.name, s2.name) as to_station,
            COALESCE(t.journey_start_time, sc.departure_time) as dep_time,
            COALESCE(t.journey_end_time,   sc.arrival_time)   as arr_time,
            sc.status as sch_status, sc.delay_minutes,
            tr.name as train_name, se.seat_number
     FROM tickets t
     JOIN schedules sc ON sc.id = t.schedule_id
     JOIN stations s1  ON s1.id = sc.from_station_id
     JOIN stations s2  ON s2.id = sc.to_station_id
     JOIN trains tr    ON tr.id = sc.train_id
     JOIN seats se     ON se.id = t.seat_id
     LEFT JOIN stations sf ON sf.id = t.journey_from_station_id
     LEFT JOIN stations st ON st.id = t.journey_to_station_id
     WHERE t.passenger_id=? AND t.payment_status='confirmed'
       AND (t.travel_date > CURDATE()
            OR (t.travel_date = CURDATE() AND COALESCE(t.journey_start_time, sc.departure_time) >= CURTIME()))
     ORDER BY t.travel_date ASC, dep_time ASC
     LIMIT 3"
);
$upcoming->execute([$pid]);
$upcoming = $upcoming->fetchAll();

// Latest notifications
$notifications = $pdo->prepare(
    "SELECT * FROM notifications WHERE passenger_id=?
     ORDER BY created_at DESC LIMIT 5"
);
$notifications->execute([$pid]);
$notifications = $notifications->fetchAll();

include 'includes/header.php';
?>

<?php show_flash(); ?>

<!-- Welcome Banner -->
<div class="mb-4 p-4 rounded-3" style="background:linear-gradient(135deg,#1a3c5e,#27ae60);color:#fff">
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
    <div>
      <h4 class="fw-bold mb-1">Welcome, <?= e(explode(' ', $_SESSION['passenger_name'])[0]) ?>!</h4>
      <p class="mb-0" style="opacity:0.8;font-size:14px">
        <i class="fas fa-calendar me-1"></i><?= date('l, d F Y') ?>
      </p>
    </div>
    <a href="buy_ticket.php" class="btn btn-light fw-bold">
      <i class="fas fa-plus me-2"></i>Book New Ticket
    </a>
  </div>
</div>

<!-- Quick Stats -->
<div class="row g-3 mb-4">
  <div class="col-4">
    <div class="card stat-card border-0 text-center">
      <div class="card-body py-3">
        <div class="fw-bold" style="font-size:28px;color:#1a3c5e"><?= $total_tickets ?></div>
        <div style="font-size:12px;color:#888">My Tickets</div>
      </div>
    </div>
  </div>
  <div class="col-4">
    <div class="card stat-card border-0 text-center">
      <div class="card-body py-3">
        <div class="fw-bold" style="font-size:28px;color:#27ae60"><?= count($upcoming) ?></div>
        <div style="font-size:12px;color:#888">Upcoming</div>
      </div>
    </div>
  </div>
  <div class="col-4">
    <div class="card stat-card border-0 text-center">
      <div class="card-body py-3">
        <div class="fw-bold" style="font-size:28px;color:#e74c3c"><?= $unread_notif ?></div>
        <div style="font-size:12px;color:#888">Unread Alerts</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">

  <!-- Upcoming Journeys -->
  <div class="col-lg-7">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-route me-2 text-success"></i>Upcoming Journeys</h5>
        <a href="my_tickets.php" class="btn btn-sm btn-outline-primary">All Tickets</a>
      </div>
      <?php if ($upcoming): ?>
        <div style="padding:12px">
          <?php foreach ($upcoming as $t): ?>
          <div class="mb-3 p-3 border rounded-3" style="background:#f8fafc">
            <div class="d-flex align-items-start justify-content-between mb-2">
              <div>
                <div class="fw-bold" style="font-size:15px">
                  <?= e($t['from_station']) ?> <i class="fas fa-arrow-right mx-2 text-success" style="font-size:12px"></i> <?= e($t['to_station']) ?>
                </div>
                <div style="font-size:12px;color:#888"><?= e($t['train_name']) ?></div>
              </div>
              <div class="text-end">
                <?= status_badge($t['sch_status']) ?>
                <?php if ($t['delay_minutes'] > 0): ?>
                  <div style="font-size:10px;color:#e67e22">+<?= $t['delay_minutes'] ?>min delay</div>
                <?php endif; ?>
              </div>
            </div>
            <div class="row g-2" style="font-size:12px">
              <div class="col-auto">
                <span style="color:#888">Date:</span>
                <span class="fw-semibold ms-1"><?= $t['travel_date'] ? date('d M Y', strtotime($t['travel_date'])) : '—' ?></span>
              </div>
              <div class="col-auto">
                <span style="color:#888">Departs:</span>
                <span class="fw-semibold ms-1"><?= format_time($t['dep_time']) ?></span>
              </div>
              <div class="col-auto">
                <span style="color:#888">Seat:</span>
                <span class="badge bg-secondary ms-1"><?= e($t['seat_number']) ?></span>
              </div>
              <div class="col-auto">
                <span style="color:#888">Code:</span>
                <code class="ms-1" style="font-size:11px"><?= e($t['ticket_code']) ?></code>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="text-center py-5">
          <i class="fas fa-train fa-3x text-muted mb-3"></i>
          <p class="text-muted">No upcoming journeys.</p>
          <a href="buy_ticket.php" class="btn btn-metro-green btn-sm">
            <i class="fas fa-plus me-1"></i>Book a Ticket
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Notifications -->
  <div class="col-lg-5">
    <div class="table-card">
      <div class="table-card-header">
        <h5><i class="fas fa-bell me-2 text-warning"></i>Latest Updates
          <?php if ($unread_notif > 0): ?><span class="badge bg-danger ms-1"><?= $unread_notif ?></span><?php endif; ?>
        </h5>
        <a href="notifications.php" class="btn btn-sm btn-outline-warning">View All</a>
      </div>
      <div style="padding:12px">
        <?php if ($notifications): ?>
          <?php foreach ($notifications as $n): ?>
          <div class="notif-item <?= e($n['type']) ?> <?= $n['is_read'] ? '' : 'unread' ?> mb-2">
            <div class="notif-title">
              <?php if (!$n['is_read']): ?><span class="badge bg-danger me-1" style="font-size:8px">NEW</span><?php endif; ?>
              <?= e($n['title']) ?>
            </div>
            <div class="notif-msg"><?= e(mb_strimwidth($n['message'], 0, 80, '...')) ?></div>
            <div class="notif-time"><?= format_dt($n['created_at']) ?></div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="text-center py-4 text-muted">
            <i class="fas fa-bell-slash fa-2x mb-2"></i><br>No notifications yet.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<?php include 'includes/footer.php'; ?>
