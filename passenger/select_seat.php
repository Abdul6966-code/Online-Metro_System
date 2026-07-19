<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'Select Seat';
$page_icon  = 'fas fa-chair';

$schedule_id  = (int)($_GET['schedule_id']  ?? 0);
$journey_from = (int)($_GET['journey_from'] ?? 0);
$journey_to   = (int)($_GET['journey_to']   ?? 0);
$price        = (float)($_GET['price']      ?? 0);
$travel_date  = $_GET['travel_date']         ?? date('Y-m-d');

if (!$schedule_id || !$journey_from || !$journey_to || $price <= 0) {
    header('Location: buy_ticket.php'); exit;
}

// Validate travel_date is today or future
if ($travel_date < date('Y-m-d')) {
    set_flash('error', 'Travel date cannot be in the past.');
    header('Location: buy_ticket.php'); exit;
}

// Load start schedule (first segment)
$stmt = $pdo->prepare(
    "SELECT sc.*, tr.id as train_id, tr.name as train_name, tr.train_number, tr.total_seats,
            s1.name as from_station, s2.name as to_station
     FROM schedules sc
     JOIN trains tr   ON tr.id = sc.train_id
     JOIN stations s1 ON s1.id = sc.from_station_id
     JOIN stations s2 ON s2.id = sc.to_station_id
     WHERE sc.id = ? AND sc.status NOT IN ('cancelled','arrived')"
);
$stmt->execute([$schedule_id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    set_flash('error', 'Schedule not found or not available.');
    header('Location: buy_ticket.php'); exit;
}

// Load end schedule (last segment) — TIME-only comparison
$end_stmt = $pdo->prepare(
    "SELECT * FROM schedules
     WHERE train_id = ? AND to_station_id = ?
       AND departure_time >= ?
     ORDER BY departure_time LIMIT 1"
);
$end_stmt->execute([
    $schedule['train_id'],
    $journey_to,
    $schedule['departure_time'],
]);
$end_sch = $end_stmt->fetch();

if (!$end_sch) {
    set_flash('error', 'Journey route not found.');
    header('Location: buy_ticket.php'); exit;
}

$journey_start = $schedule['departure_time'];
$journey_end   = $end_sch['arrival_time'];

// Station names
$stn = $pdo->prepare("SELECT name FROM stations WHERE id = ?");
$stn->execute([$journey_from]); $from_name = $stn->fetchColumn();
$stn->execute([$journey_to]);   $to_name   = $stn->fetchColumn();

// All seats for this train
$seats_stmt = $pdo->prepare("SELECT * FROM seats WHERE train_id = ? ORDER BY seat_number");
$seats_stmt->execute([$schedule['train_id']]);
$seats = $seats_stmt->fetchAll();

// ── Booked seats for this travel_date across overlapping journeys ─────────────
// A seat is unavailable if any existing confirmed ticket on the same train
// for the same travel_date has an overlapping time window.
$booked_stmt = $pdo->prepare(
    "SELECT DISTINCT t.seat_id
     FROM tickets t
     JOIN schedules sc ON sc.id = t.schedule_id
     WHERE sc.train_id = ?
       AND t.payment_status != 'cancelled'
       AND t.travel_date = ?
       AND t.journey_start_time < ?
       AND t.journey_end_time   > ?"
);
$booked_stmt->execute([$schedule['train_id'], $travel_date, $journey_end, $journey_start]);
$booked_ids = array_column($booked_stmt->fetchAll(), 'seat_id');

// Count segments for display
$seg_stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM schedules
     WHERE train_id = ?
       AND departure_time >= ? AND departure_time <= ?"
);
$seg_stmt->execute([
    $schedule['train_id'],
    $journey_start,
    $end_sch['departure_time'],
]);
$segment_count = $seg_stmt->fetchColumn();

include 'includes/header.php';
?>

<!-- Journey Banner -->
<div class="mb-4 p-4 rounded-3" style="background:#1a3c5e;color:#fff">
  <div class="row align-items-center">
    <div class="col-md-8">
      <h5 class="fw-bold mb-1">
        <?= e($from_name) ?>
        <i class="fas fa-arrow-right mx-2" style="color:#27ae60"></i>
        <?= e($to_name) ?>
      </h5>
      <div style="font-size:13px;opacity:0.75">
        <i class="fas fa-train me-1"></i><?= e($schedule['train_name']) ?> (<?= e($schedule['train_number']) ?>)
        &bull; <i class="fas fa-calendar ms-2 me-1"></i><?= date('d M Y', strtotime($travel_date)) ?>
        &bull; <i class="fas fa-clock ms-2 me-1"></i><?= format_time($journey_start) ?> – <?= format_time($journey_end) ?>
        &bull; <?= $segment_count ?> segment(s)
      </div>
    </div>
    <div class="col-md-4 text-md-end">
      <div style="font-size:28px;font-weight:800;color:#27ae60">Rs. <?= number_format($price, 0) ?></div>
      <div style="font-size:12px;opacity:0.7">total fare</div>
    </div>
  </div>
</div>

<div class="row g-4">

  <!-- Seat Grid -->
  <div class="col-lg-8">
    <div class="form-card">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">Choose Your Seat</h5>
        <div style="font-size:13px;color:#666">
          <?= count($booked_ids) ?> / <?= count($seats) ?> booked
        </div>
      </div>

      <!-- Legend -->
      <div class="seat-legend mb-4">
        <span><div class="legend-dot" style="background:#d4edda;border:2px solid #27ae60"></div> Available</span>
        <span><div class="legend-dot" style="background:#f8d7da;border:2px solid #dc3545"></div> Booked</span>
        <span><div class="legend-dot" style="background:#1a3c5e;border:2px solid #1a3c5e"></div> Selected</span>
      </div>

      <!-- Grid -->
      <div class="seat-grid" id="seatGrid">
        <?php foreach ($seats as $seat): ?>
          <?php $taken = in_array($seat['id'], $booked_ids); ?>
          <button type="button"
                  class="seat-btn <?= $taken ? 'taken' : 'available' ?>"
                  <?= $taken ? 'disabled' : '' ?>
                  data-seat-id="<?= $seat['id'] ?>"
                  data-seat-num="<?= e($seat['seat_number']) ?>"
                  onclick="<?= $taken ? '' : 'selectSeat(this)' ?>">
            <?= e($seat['seat_number']) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Summary -->
  <div class="col-lg-4">
    <div class="form-card" style="position:sticky;top:80px">
      <h6 class="fw-bold mb-3">Journey Summary</h6>
      <div class="mb-3 p-3 rounded-2 bg-light">
        <div class="d-flex justify-content-between mb-2" style="font-size:13px">
          <span class="text-muted">From</span>
          <span class="fw-semibold"><?= e($from_name) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-2" style="font-size:13px">
          <span class="text-muted">To</span>
          <span class="fw-semibold"><?= e($to_name) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-2" style="font-size:13px">
          <span class="text-muted">Date</span>
          <span class="fw-semibold"><?= date('d M Y', strtotime($travel_date)) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-2" style="font-size:13px">
          <span class="text-muted">Departs</span>
          <span class="fw-semibold"><?= format_time($journey_start) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-2" style="font-size:13px">
          <span class="text-muted">Arrives</span>
          <span class="fw-semibold"><?= format_time($journey_end) ?></span>
        </div>
        <div class="d-flex justify-content-between" style="font-size:13px">
          <span class="text-muted">Seat</span>
          <span class="fw-bold text-primary" id="selectedSeatDisplay">—</span>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-4">
        <span class="fw-semibold">Total Fare</span>
        <span class="fw-bold" style="font-size:20px;color:#27ae60">Rs. <?= number_format($price, 0) ?></span>
      </div>

      <a href="#" id="proceedBtn" class="btn btn-metro-green w-100 disabled">
        <i class="fas fa-arrow-right me-2"></i>Proceed to Payment
      </a>
      <a href="buy_ticket.php" class="btn btn-outline-secondary w-100 mt-2">
        <i class="fas fa-arrow-left me-2"></i>Back to Search
      </a>
    </div>
  </div>

</div>

<script>
var selectedSeatId = null;
var baseUrl = 'payment.php?schedule_id=<?= $schedule_id ?>'
            + '&journey_from=<?= $journey_from ?>'
            + '&journey_to=<?= $journey_to ?>'
            + '&price=<?= $price ?>'
            + '&travel_date=<?= urlencode($travel_date) ?>'
            + '&journey_start=<?= urlencode($journey_start) ?>'
            + '&journey_end=<?= urlencode($journey_end) ?>';

function selectSeat(btn) {
  document.querySelectorAll('.seat-btn.selected').forEach(function(b) {
    b.classList.remove('selected'); b.classList.add('available');
  });
  btn.classList.remove('available'); btn.classList.add('selected');
  selectedSeatId = btn.dataset.seatId;
  document.getElementById('selectedSeatDisplay').textContent = btn.dataset.seatNum;
  var p = document.getElementById('proceedBtn');
  p.classList.remove('disabled');
  p.href = baseUrl + '&seat_id=' + selectedSeatId;
}
</script>

<?php include 'includes/footer.php'; ?>
