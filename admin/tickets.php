<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_admin();

$page_title = 'Tickets';
$page_icon  = 'fas fa-ticket-alt';

// Cancel ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $tid = (int)($_POST['tid'] ?? 0);
    if ($tid) {
        $pdo->prepare("UPDATE tickets SET payment_status='cancelled' WHERE id=?")->execute([$tid]);
        set_flash('success', 'Ticket cancelled.');
    }
    header('Location: tickets.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? '';

$sql = "SELECT t.*, p.full_name as passenger_name, p.phone,
               se.seat_number,
               COALESCE(sf.name, s1.name) as from_station,
               COALESCE(st.name, s2.name) as to_station,
               COALESCE(t.journey_start_time, sc.departure_time) as dep_time,
               COALESCE(t.journey_end_time, sc.arrival_time) as arr_time,
               tr.name as train_name
        FROM tickets t
        JOIN passengers p  ON p.id  = t.passenger_id
        JOIN schedules sc  ON sc.id = t.schedule_id
        JOIN seats se      ON se.id = t.seat_id
        JOIN stations s1   ON s1.id = sc.from_station_id
        JOIN stations s2   ON s2.id = sc.to_station_id
        JOIN trains tr     ON tr.id = sc.train_id
        LEFT JOIN stations sf ON sf.id = t.journey_from_station_id
        LEFT JOIN stations st ON st.id = t.journey_to_station_id
        WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (t.ticket_code LIKE ? OR p.full_name LIKE ? OR p.phone LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($filter) {
    $sql .= " AND t.payment_status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

include 'includes/header.php';
?>

<?php show_flash(); ?>

<div class="table-card">
  <div class="table-card-header flex-wrap gap-2">
    <h5><i class="fas fa-ticket-alt me-2"></i>All Tickets (<?= count($tickets) ?>)</h5>
    <form class="d-flex gap-2 flex-wrap" method="GET">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search code, passenger..."
             value="<?= e($search) ?>" style="width:200px">
      <select name="status" class="form-select form-select-sm" style="width:140px">
        <option value="">All Statuses</option>
        <option value="confirmed"  <?= $filter==='confirmed'  ?'selected':'' ?>>Confirmed</option>
        <option value="pending"    <?= $filter==='pending'    ?'selected':'' ?>>Pending</option>
        <option value="cancelled"  <?= $filter==='cancelled'  ?'selected':'' ?>>Cancelled</option>
      </select>
      <button class="btn btn-sm btn-primary">Filter</button>
      <?php if ($search || $filter): ?>
        <a href="tickets.php" class="btn btn-sm btn-outline-secondary">Clear</a>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>Ticket Code</th>
          <th>Passenger</th>
          <th>Route</th>
          <th>Train</th>
          <th>Departure</th>
          <th>Seat</th>
          <th>Amount</th>
          <th>Payment</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($tickets): ?>
          <?php foreach ($tickets as $t): ?>
          <tr>
            <td><code style="font-size:11px;background:#f8f9fa;padding:3px 6px;border-radius:4px"><?= e($t['ticket_code']) ?></code></td>
            <td>
              <div class="fw-semibold" style="font-size:13px"><?= e($t['passenger_name']) ?></div>
              <div style="font-size:11px;color:#888"><?= e($t['phone']) ?></div>
            </td>
            <td style="font-size:12px"><?= e($t['from_station']) ?> → <?= e($t['to_station']) ?></td>
            <td style="font-size:12px"><?= e($t['train_name']) ?></td>
            <td style="font-size:12px"><?= format_date($t['travel_date']) ?> <?= format_time($t['dep_time']) ?></td>
            <td><span class="badge bg-secondary"><?= e($t['seat_number']) ?></span></td>
            <td class="fw-bold text-success">Rs. <?= number_format($t['amount'], 0) ?></td>
            <td><?= status_badge($t['payment_method']) ?></td>
            <td><?= status_badge($t['payment_status']) ?></td>
            <td>
              <?php if ($t['payment_status'] !== 'cancelled'): ?>
              <form method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="tid" value="<?= $t['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this ticket?')">
                  <i class="fas fa-times"></i> Cancel
                </button>
              </form>
              <?php else: ?>
                <span class="text-muted" style="font-size:12px">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="10" class="text-center py-4 text-muted">No tickets found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
