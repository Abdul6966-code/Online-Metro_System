<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'My Tickets';
$page_icon  = 'fas fa-list';

$pid    = $_SESSION['passenger_id'];
$filter = $_GET['status'] ?? '';

$sql = "SELECT t.*, se.seat_number,
               t.travel_date,
               COALESCE(sf.name, s1.name) as from_station,
               COALESCE(st.name, s2.name) as to_station,
               COALESCE(t.journey_start_time, sc.departure_time) as dep_time,
               COALESCE(t.journey_end_time,   sc.arrival_time)   as arr_time,
               sc.status as sch_status, sc.delay_minutes,
               tr.name as train_name, tr.train_number
        FROM tickets t
        JOIN schedules sc   ON sc.id = t.schedule_id
        JOIN seats se       ON se.id = t.seat_id
        JOIN stations s1    ON s1.id = sc.from_station_id
        JOIN stations s2    ON s2.id = sc.to_station_id
        JOIN trains tr      ON tr.id = sc.train_id
        LEFT JOIN stations sf ON sf.id = t.journey_from_station_id
        LEFT JOIN stations st ON st.id = t.journey_to_station_id
        WHERE t.passenger_id=?";
$params = [$pid];
if ($filter) { $sql .= " AND t.payment_status=?"; $params[] = $filter; }
$sql .= " ORDER BY t.travel_date DESC, sc.departure_time DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- Filter bar -->
<div class="d-flex gap-2 mb-4 flex-wrap">
  <a href="my_tickets.php" class="btn btn-sm <?= !$filter?'btn-primary':'btn-outline-secondary' ?>">All</a>
  <a href="?status=confirmed" class="btn btn-sm <?= $filter==='confirmed'?'btn-success':'btn-outline-success' ?>">Confirmed</a>
  <a href="?status=pending" class="btn btn-sm <?= $filter==='pending'?'btn-warning':'btn-outline-warning' ?>">Pending</a>
  <a href="?status=cancelled" class="btn btn-sm <?= $filter==='cancelled'?'btn-danger':'btn-outline-danger' ?>">Cancelled</a>
  <div class="ms-auto">
    <a href="buy_ticket.php" class="btn btn-sm btn-metro">
      <i class="fas fa-plus me-1"></i>New Ticket
    </a>
  </div>
</div>

<?php if ($tickets): ?>
  <div class="row g-3">
    <?php foreach ($tickets as $t): ?>
    <div class="col-12">
      <div class="card border-0 shadow-sm" style="border-radius:12px;overflow:hidden">
        <div class="row g-0">
          <!-- Left colour strip by status -->
          <div class="col-auto" style="width:5px;background:<?= $t['payment_status']==='confirmed'?'#27ae60':($t['payment_status']==='cancelled'?'#e74c3c':'#f39c12') ?>"></div>
          <div class="col">
            <div class="card-body p-3">
              <div class="row align-items-center">
                <div class="col-md-5">
                  <div class="d-flex align-items-center gap-3">
                    <div class="text-center" style="min-width:70px">
                      <div style="font-size:13px;color:#888"><?= $t['travel_date'] ? date('d M', strtotime($t['travel_date'])) : '—' ?></div>
                      <div style="font-size:16px;font-weight:800;color:#1a3c5e"><?= format_time($t['dep_time']) ?></div>
                      <div class="fw-semibold" style="font-size:12px"><?= e($t['from_station']) ?></div>
                    </div>
                    <div class="flex-grow-1 text-center" style="font-size:18px;color:#27ae60">
                      <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="text-center" style="min-width:70px">
                      <div style="font-size:13px;color:#888"><?= $t['travel_date'] ? date('d M', strtotime($t['travel_date'])) : '—' ?></div>
                      <div style="font-size:16px;font-weight:800;color:#1a3c5e"><?= format_time($t['arr_time']) ?></div>
                      <div class="fw-semibold" style="font-size:12px"><?= e($t['to_station']) ?></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-4">
                  <div style="font-size:12px">
                    <div><i class="fas fa-train me-1 text-muted"></i><?= e($t['train_name']) ?> <code style="font-size:10px"><?= e($t['train_number']) ?></code></div>
                    <div class="mt-1"><i class="fas fa-chair me-1 text-muted"></i>Seat: <span class="badge bg-secondary"><?= e($t['seat_number']) ?></span></div>
                    <div class="mt-1"><i class="fas fa-wallet me-1 text-muted"></i><?= ucfirst($t['payment_method']) ?> &bull; <strong class="text-success">Rs. <?= number_format($t['amount'], 0) ?></strong></div>
                  </div>
                </div>
                <div class="col-md-3 text-md-end">
                  <div class="mb-1">
                    <?= status_badge($t['payment_status']) ?>
                    <?= status_badge($t['sch_status']) ?>
                    <?php if ($t['delay_minutes'] > 0): ?>
                      <span class="badge bg-warning text-dark">+<?= $t['delay_minutes'] ?>min</span>
                    <?php endif; ?>
                  </div>
                  <code style="font-size:11px;color:#666"><?= e($t['ticket_code']) ?></code>
                  <div class="mt-2">
                    <a href="confirm.php?ticket_id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary">
                      <i class="fas fa-eye me-1"></i>View
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="text-center py-5">
    <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
    <h5 class="text-muted"><?= $filter ? "No $filter tickets" : 'No tickets yet' ?></h5>
    <p class="text-muted">Book your first journey today!</p>
    <a href="buy_ticket.php" class="btn btn-metro-green">
      <i class="fas fa-plus me-2"></i>Buy a Ticket
    </a>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
