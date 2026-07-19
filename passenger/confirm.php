<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'Booking Confirmed';
$page_icon  = 'fas fa-check-circle';

$ticket_id = (int)($_GET['ticket_id'] ?? 0);
if (!$ticket_id) { header('Location: dashboard.php'); exit; }

$stmt = $pdo->prepare(
    "SELECT t.*, p.full_name as passenger_name, p.email, p.phone,
            se.seat_number,
            t.travel_date,
            COALESCE(sf.name, s1.name) as from_station,
            COALESCE(st.name, s2.name) as to_station,
            COALESCE(t.journey_start_time, sc.departure_time) as dep_time,
            COALESCE(t.journey_end_time,   sc.arrival_time)   as arr_time,
            tr.name as train_name, tr.train_number
     FROM tickets t
     JOIN passengers p   ON p.id  = t.passenger_id
     JOIN schedules sc   ON sc.id = t.schedule_id
     JOIN seats se       ON se.id = t.seat_id
     JOIN stations s1    ON s1.id = sc.from_station_id
     JOIN stations s2    ON s2.id = sc.to_station_id
     JOIN trains tr      ON tr.id = sc.train_id
     LEFT JOIN stations sf ON sf.id = t.journey_from_station_id
     LEFT JOIN stations st ON st.id = t.journey_to_station_id
     WHERE t.id=? AND t.passenger_id=?"
);
$stmt->execute([$ticket_id, $_SESSION['passenger_id']]);
$ticket = $stmt->fetch();

if (!$ticket) { header('Location: dashboard.php'); exit; }

include 'includes/header.php';
?>

<!-- Success Banner -->
<div class="text-center mb-4 p-4 rounded-3" style="background:linear-gradient(135deg,#27ae60,#1e8449);color:#fff">
  <div style="background:rgba(255,255,255,0.2);border-radius:50%;width:80px;height:80px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
    <i class="fas fa-check fa-2x"></i>
  </div>
  <h4 class="fw-bold mb-1">Booking Confirmed!</h4>
  <p class="mb-0" style="opacity:0.85">Your ticket has been booked successfully. Safe travels!</p>
</div>

<div class="row justify-content-center">
  <div class="col-lg-6">

    <!-- Ticket -->
    <div class="ticket-wrap mb-4" id="ticketPrint">
      <div class="ticket-header">
        <i class="fas fa-train fa-lg"></i>
        <div>
          <div class="fw-bold"><?= e($ticket['train_name']) ?></div>
          <div style="font-size:11px;opacity:0.75"><?= e($ticket['train_number']) ?></div>
        </div>
        <div class="ms-auto text-end">
          <div style="font-size:10px;opacity:0.7">TICKET CODE</div>
          <div class="fw-bold" style="font-size:13px;letter-spacing:2px"><?= e($ticket['ticket_code']) ?></div>
        </div>
      </div>
      <div class="ticket-body">
        <!-- Route -->
        <div class="d-flex align-items-center justify-content-between mb-3">
          <div class="text-center">
            <div style="font-size:11px;color:#888;text-transform:uppercase;letter-spacing:1px">From</div>
            <div style="font-size:18px;font-weight:800;color:#1a3c5e"><?= e($ticket['from_station']) ?></div>
            <div class="fw-bold text-success"><?= format_time($ticket['dep_time']) ?></div>
          </div>
          <div class="text-center" style="flex:1;padding:0 10px">
            <div style="border-top:2px dashed #dee2e6;margin:0;position:relative">
              <i class="fas fa-train" style="position:absolute;top:-10px;left:50%;transform:translateX(-50%);background:#fff;padding:0 6px;color:#27ae60;font-size:16px"></i>
            </div>
          </div>
          <div class="text-center">
            <div style="font-size:11px;color:#888;text-transform:uppercase;letter-spacing:1px">To</div>
            <div style="font-size:18px;font-weight:800;color:#1a3c5e"><?= e($ticket['to_station']) ?></div>
            <div class="fw-bold text-success"><?= format_time($ticket['arr_time']) ?></div>
          </div>
        </div>

        <hr>

        <div class="row g-2" style="font-size:13px">
          <div class="col-6">
            <div class="text-muted" style="font-size:11px">PASSENGER</div>
            <div class="fw-semibold"><?= e($ticket['passenger_name']) ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted" style="font-size:11px">DATE</div>
            <div class="fw-semibold"><?= $ticket['travel_date'] ? date('d M Y', strtotime($ticket['travel_date'])) : '—' ?></div>
          </div>
          <div class="col-4">
            <div class="text-muted" style="font-size:11px">SEAT</div>
            <div class="fw-bold" style="color:#1a3c5e;font-size:16px"><?= e($ticket['seat_number']) ?></div>
          </div>
          <div class="col-4">
            <div class="text-muted" style="font-size:11px">PAYMENT</div>
            <div class="fw-semibold"><?= ucfirst($ticket['payment_method']) ?></div>
          </div>
          <div class="col-4">
            <div class="text-muted" style="font-size:11px">AMOUNT</div>
            <div class="fw-bold text-success">Rs. <?= number_format($ticket['amount'], 0) ?></div>
          </div>
        </div>

        <hr>

        <div class="text-center">
          <div class="ticket-code"><?= e($ticket['ticket_code']) ?></div>
          <div style="font-size:11px;color:#888;margin-top:4px">Show this code at the metro counter</div>
        </div>
      </div>
    </div>

    <!-- Actions -->
    <div class="d-grid gap-2 no-print">
      <button onclick="window.print()" class="btn btn-outline-primary">
        <i class="fas fa-print me-2"></i>Print Ticket
      </button>
      <a href="my_tickets.php" class="btn btn-metro">
        <i class="fas fa-list me-2"></i>View All My Tickets
      </a>
      <a href="buy_ticket.php" class="btn btn-outline-success">
        <i class="fas fa-plus me-2"></i>Book Another Ticket
      </a>
      <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-home me-2"></i>Back to Dashboard
      </a>
    </div>

  </div>
</div>

<?php include 'includes/footer.php'; ?>
