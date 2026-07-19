<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'Payment';
$page_icon  = 'fas fa-credit-card';

$schedule_id   = (int)($_GET['schedule_id']    ?? 0);
$seat_id       = (int)($_GET['seat_id']        ?? 0);
$journey_from  = (int)($_GET['journey_from']   ?? 0);
$journey_to    = (int)($_GET['journey_to']     ?? 0);
$price         = (float)($_GET['price']        ?? 0);
$travel_date   = $_GET['travel_date']           ?? date('Y-m-d');
$journey_start = $_GET['journey_start']         ?? '';
$journey_end   = $_GET['journey_end']           ?? '';

if (!$schedule_id || !$seat_id || !$journey_from || !$journey_to || $price <= 0) {
    header('Location: buy_ticket.php'); exit;
}

// Validate schedule
$stmt = $pdo->prepare(
    "SELECT sc.*, tr.name as train_name, tr.train_number, tr.id as train_id
     FROM schedules sc
     JOIN trains tr ON tr.id = sc.train_id
     WHERE sc.id = ? AND sc.status NOT IN ('cancelled','arrived')"
);
$stmt->execute([$schedule_id]);
$schedule = $stmt->fetch();
if (!$schedule) { set_flash('error', 'Schedule not available.'); header('Location: buy_ticket.php'); exit; }

// Validate seat
$seat_stmt = $pdo->prepare("SELECT * FROM seats WHERE id = ? AND train_id = ?");
$seat_stmt->execute([$seat_id, $schedule['train_id']]);
$seat = $seat_stmt->fetch();
if (!$seat) { set_flash('error', 'Invalid seat.'); header('Location: buy_ticket.php'); exit; }

// Derive journey_start / journey_end from schedules if not passed
if (!$journey_start) $journey_start = $schedule['departure_time'];
if (!$journey_end) {
    $es = $pdo->prepare(
        "SELECT arrival_time FROM schedules
         WHERE train_id = ? AND to_station_id = ?
           AND departure_time >= ?
         ORDER BY departure_time LIMIT 1"
    );
    $es->execute([$schedule['train_id'], $journey_to, $journey_start]);
    $journey_end = $es->fetchColumn() ?: $schedule['arrival_time'];
}

// Station names
$stn = $pdo->prepare("SELECT name FROM stations WHERE id = ?");
$stn->execute([$journey_from]); $from_name = $stn->fetchColumn();
$stn->execute([$journey_to]);   $to_name   = $stn->fetchColumn();

// Double-booking guard
$chk = $pdo->prepare(
    "SELECT COUNT(*) FROM tickets t
     JOIN schedules sc ON sc.id = t.schedule_id
     WHERE sc.train_id = ?
       AND t.seat_id = ?
       AND t.payment_status != 'cancelled'
       AND t.travel_date = ?
       AND t.journey_start_time < ?
       AND t.journey_end_time   > ?"
);
$chk->execute([$schedule['train_id'], $seat_id, $travel_date, $journey_end, $journey_start]);
if ($chk->fetchColumn() > 0) {
    set_flash('error', 'This seat was just taken. Please select another.');
    header('Location: select_seat.php?schedule_id=' . $schedule_id
        . '&journey_from=' . $journey_from . '&journey_to=' . $journey_to
        . '&price=' . $price . '&travel_date=' . urlencode($travel_date));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $method = $_POST['payment_method'] ?? '';
        $ep_num = trim($_POST['easypaisa_number'] ?? '');

        if (!in_array($method, ['cash','easypaisa'])) {
            $error = 'Please select a payment method.';
        } elseif ($method === 'easypaisa' && !preg_match('/^[0-9+\-\s]{10,15}$/', $ep_num)) {
            $error = 'Please enter a valid EasyPaisa mobile number.';
        } else {
            // Race-condition re-check
            $chk2 = $pdo->prepare(
                "SELECT COUNT(*) FROM tickets t
                 JOIN schedules sc ON sc.id = t.schedule_id
                 WHERE sc.train_id = ?
                   AND t.seat_id = ?
                   AND t.payment_status != 'cancelled'
                   AND t.travel_date = ?
                   AND t.journey_start_time < ?
                   AND t.journey_end_time   > ?"
            );
            $chk2->execute([$schedule['train_id'], $seat_id, $travel_date, $journey_end, $journey_start]);
            if ($chk2->fetchColumn() > 0) {
                $error = 'This seat was just taken. Please go back and select another.';
            } else {
                $ticket_code = generate_ticket_code();
                $pdo->prepare(
                    "INSERT INTO tickets
                       (passenger_id, schedule_id, seat_id,
                        journey_from_station_id, journey_to_station_id,
                        journey_start_time, journey_end_time,
                        travel_date,
                        ticket_code, payment_method, payment_status, amount)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?)"
                )->execute([
                    $_SESSION['passenger_id'],
                    $schedule_id,
                    $seat_id,
                    $journey_from,
                    $journey_to,
                    $journey_start,
                    $journey_end,
                    $travel_date,
                    $ticket_code,
                    $method,
                    $price,
                ]);
                $ticket_id = $pdo->lastInsertId();

                // Booking notification
                $depDisplay = format_time($journey_start) . ' on ' . date('d M Y', strtotime($travel_date));
                $msg = "Booking confirmed! Ticket: {$ticket_code}\n"
                     . "From: {$from_name} → To: {$to_name}\n"
                     . "Seat: {$seat['seat_number']} | Departs: {$depDisplay}\n"
                     . "Fare: Rs. " . number_format($price, 0) . " | Payment: " . ucfirst($method);
                $pdo->prepare(
                    "INSERT INTO notifications (passenger_id, title, message, type) VALUES (?,?,?,?)"
                )->execute([$_SESSION['passenger_id'], 'Booking Confirmed!', $msg, 'booking']);

                header('Location: confirm.php?ticket_id=' . $ticket_id);
                exit;
            }
        }
    }
}

include 'includes/header.php';
?>

<?php if ($error): ?>
  <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4 justify-content-center">

  <!-- Payment Form -->
  <div class="col-lg-6">
    <div class="form-card">
      <h5 class="fw-bold mb-4"><i class="fas fa-credit-card me-2 text-primary"></i>Choose Payment Method</h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <!-- Cash -->
        <label class="d-flex align-items-start gap-3 border rounded-3 p-3 mb-3" style="cursor:pointer">
          <input type="radio" name="payment_method" value="cash" class="mt-1" onchange="togglePay('cash')">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <div style="background:#f0f4f8;border-radius:8px;padding:8px;font-size:18px">💵</div>
              <span class="fw-bold">Cash Payment</span>
            </div>
            <p class="text-muted mb-0" style="font-size:13px">Pay at the metro station counter before boarding. Show your ticket code.</p>
          </div>
        </label>

        <!-- EasyPaisa -->
        <label class="d-flex align-items-start gap-3 border rounded-3 p-3" style="cursor:pointer">
          <input type="radio" name="payment_method" value="easypaisa" class="mt-1" onchange="togglePay('easypaisa')">
          <div class="w-100">
            <div class="d-flex align-items-center gap-2 mb-1">
              <div style="background:#e8f5e9;border-radius:8px;padding:8px;font-size:18px">📱</div>
              <span class="fw-bold">EasyPaisa Wallet</span>
              <span class="badge bg-success" style="font-size:10px">Instant</span>
            </div>
            <p class="text-muted mb-0" style="font-size:13px">Pay via your EasyPaisa mobile wallet.</p>
            <div id="ep_field" style="display:none;margin-top:12px">
              <label class="form-label" style="font-size:13px">Your EasyPaisa Number</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-mobile-alt"></i></span>
                <input type="text" name="easypaisa_number" class="form-control" placeholder="03XX-XXXXXXX" id="ep_input">
              </div>
            </div>
          </div>
        </label>

        <button type="submit" class="btn btn-metro-green w-100 btn-lg mt-4">
          <i class="fas fa-check-circle me-2"></i>Confirm Booking — Rs. <?= number_format($price, 0) ?>
        </button>
      </form>
    </div>
  </div>

  <!-- Order Summary -->
  <div class="col-lg-4">
    <div class="form-card" style="background:#f8fafc">
      <h6 class="fw-bold mb-3">Journey Summary</h6>
      <div class="ticket-wrap">
        <div class="ticket-header">
          <i class="fas fa-train fa-lg"></i>
          <div>
            <div class="fw-bold"><?= e($schedule['train_name']) ?></div>
            <div style="font-size:11px;opacity:0.75"><?= e($schedule['train_number']) ?></div>
          </div>
        </div>
        <div class="ticket-body">
          <div class="ticket-row">
            <div><div class="label">From</div><div class="value"><?= e($from_name) ?></div></div>
            <div class="text-end"><div class="label">Departs</div><div class="value"><?= format_time($journey_start) ?></div></div>
          </div>
          <div class="ticket-row">
            <div><div class="label">To</div><div class="value"><?= e($to_name) ?></div></div>
            <div class="text-end"><div class="label">Arrives</div><div class="value"><?= format_time($journey_end) ?></div></div>
          </div>
          <div class="ticket-row">
            <div><div class="label">Date</div><div class="value"><?= date('d M Y', strtotime($travel_date)) ?></div></div>
            <div class="text-end"><div class="label">Seat</div><div class="value"><span class="badge bg-primary"><?= e($seat['seat_number']) ?></span></div></div>
          </div>
          <div class="ticket-row" style="border-bottom:none">
            <div class="label">Passenger</div>
            <div class="value"><?= e($_SESSION['passenger_name']) ?></div>
          </div>
        </div>
      </div>
      <div class="d-flex justify-content-between fw-bold mt-3" style="font-size:18px">
        <span>Total Fare</span>
        <span style="color:#27ae60">Rs. <?= number_format($price, 0) ?></span>
      </div>
    </div>
  </div>

</div>

<script>
function togglePay(m) {
  document.getElementById('ep_field').style.display = m === 'easypaisa' ? 'block' : 'none';
  document.getElementById('ep_input').required = m === 'easypaisa';
}
</script>

<?php include 'includes/footer.php'; ?>
