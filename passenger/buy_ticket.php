<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'Buy Ticket';
$page_icon  = 'fas fa-ticket-alt';

$trains      = $pdo->query("SELECT id, name, train_number FROM trains WHERE status='active' ORDER BY name")->fetchAll();
$result      = null;
$searched    = false;
$search_err  = '';

$sel_train   = (int)($_GET['train_id']    ?? 0);
$sel_from    = (int)($_GET['from_id']     ?? 0);
$sel_to      = (int)($_GET['to_id']       ?? 0);
$travel_date = $_GET['travel_date']        ?? date('Y-m-d');

if (isset($_GET['from_id'])) {
    $searched = true;

    if (!$sel_train || !$sel_from || !$sel_to || $sel_from === $sel_to) {
        $search_err = 'Please select a train, different From and To stations.';
    } else {
        // ── 1. Find start segment ─────────────────────────────────────────
        $s1 = $pdo->prepare(
            "SELECT sc.*, tr.name as train_name, tr.train_number, tr.total_seats
             FROM schedules sc
             JOIN trains tr ON tr.id = sc.train_id AND tr.status = 'active'
             WHERE sc.train_id = ? AND sc.from_station_id = ?
               AND sc.status NOT IN ('cancelled','arrived')
             ORDER BY sc.departure_time LIMIT 1"
        );
        $s1->execute([$sel_train, $sel_from]);
        $start_sch = $s1->fetch();

        // ── 2. Find end segment ───────────────────────────────────────────
        if ($start_sch) {
            $s2 = $pdo->prepare(
                "SELECT * FROM schedules
                 WHERE train_id = ? AND to_station_id = ?
                   AND departure_time >= ?
                   AND status NOT IN ('cancelled','arrived')
                 ORDER BY departure_time LIMIT 1"
            );
            $s2->execute([$sel_train, $sel_to, $start_sch['departure_time']]);
            $end_sch = $s2->fetch();
        }

        // ── 3. Aggregate segments between start and end ───────────────────
        if (!empty($start_sch) && !empty($end_sch)) {
            $s3 = $pdo->prepare(
                "SELECT sc.*,
                        (SELECT COUNT(*) FROM tickets t
                         WHERE t.schedule_id = sc.id AND t.payment_status != 'cancelled'
                           AND t.travel_date = ?) as booked
                 FROM schedules sc
                 WHERE sc.train_id = ?
                   AND sc.departure_time >= ? AND sc.departure_time <= ?
                 ORDER BY sc.departure_time"
            );
            $s3->execute([$travel_date, $sel_train, $start_sch['departure_time'], $end_sch['departure_time']]);
            $segments = $s3->fetchAll();

            if ($segments) {
                $total_price   = array_sum(array_column($segments, 'price'));
                $total_seats   = $start_sch['total_seats'];
                $max_booked    = max(array_column($segments, 'booked'));
                $available     = $total_seats - $max_booked;
                $statuses      = array_column($segments, 'status');
                $max_delay     = max(array_column($segments, 'delay_minutes'));
                $journey_status = in_array('delayed', $statuses) ? 'delayed'
                                : (in_array('cancelled', $statuses) ? 'cancelled'
                                : $start_sch['status']);

                // Station names
                $stn = $pdo->prepare("SELECT name FROM stations WHERE id = ?");
                $stn->execute([$sel_from]); $from_name = $stn->fetchColumn();
                $stn->execute([$sel_to]);   $to_name   = $stn->fetchColumn();

                $result = [
                    'schedule_id'    => $start_sch['id'],
                    'train_id'       => $sel_train,
                    'train_name'     => $start_sch['train_name'],
                    'train_number'   => $start_sch['train_number'],
                    'from_station'   => $from_name,
                    'to_station'     => $to_name,
                    'journey_from'   => $sel_from,
                    'journey_to'     => $sel_to,
                    'departure_time' => $start_sch['departure_time'],
                    'arrival_time'   => $end_sch['arrival_time'],
                    'total_price'    => $total_price,
                    'available'      => $available,
                    'total_seats'    => $total_seats,
                    'status'         => $journey_status,
                    'delay_minutes'  => $max_delay,
                    'segment_count'  => count($segments),
                ];
            }
        } else {
            $search_err = 'No schedule found for this route. Please choose a different train or stations.';
        }
    }
}

// Pre-load stations if train was previously selected (for repopulating dropdowns)
$preload_stations = [];
if ($sel_train) {
    $ps = $pdo->prepare("
        SELECT s.id, s.name FROM stations s
        WHERE s.id IN (
            SELECT from_station_id FROM schedules WHERE train_id = ?
            UNION
            SELECT to_station_id   FROM schedules WHERE train_id = ?
        )
        ORDER BY (
            SELECT COALESCE(MIN(departure_time),'23:59:59')
            FROM schedules WHERE train_id = ? AND from_station_id = s.id
        ) ASC
    ");
    $ps->execute([$sel_train, $sel_train, $sel_train]);
    $preload_stations = $ps->fetchAll();
}

include 'includes/header.php';
?>

<?php show_flash(); ?>

<!-- Search Bar -->
<div class="search-bar mb-4">
  <h5 class="fw-bold mb-3"><i class="fas fa-search me-2 text-primary"></i>Search Available Trains</h5>
  <form method="GET" id="searchForm" class="row g-3 align-items-end">

    <!-- Train -->
    <div class="col-md-3">
      <label class="form-label fw-semibold">
        <span class="badge bg-primary me-1" style="font-size:10px">1</span> Select Train
      </label>
      <select name="train_id" id="trainSelect" class="form-select" required>
        <option value="">-- Choose Train --</option>
        <?php foreach ($trains as $tr): ?>
          <option value="<?= $tr['id'] ?>" <?= $sel_train == $tr['id'] ? 'selected' : '' ?>>
            <?= e($tr['name']) ?> (<?= e($tr['train_number']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- From Station -->
    <div class="col-md-2">
      <label class="form-label fw-semibold">
        <span class="badge bg-success me-1" style="font-size:10px">2</span> From
      </label>
      <select name="from_id" id="fromSelect" class="form-select" required <?= !$sel_train ? 'disabled' : '' ?>>
        <option value="">-- Select --</option>
        <?php foreach ($preload_stations as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $sel_from == $s['id'] ? 'selected' : '' ?>>
            <?= e($s['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- To Station -->
    <div class="col-md-2">
      <label class="form-label fw-semibold">
        <span class="badge bg-success me-1" style="font-size:10px">3</span> To
      </label>
      <select name="to_id" id="toSelect" class="form-select" required <?= !$sel_train ? 'disabled' : '' ?>>
        <option value="">-- Select --</option>
        <?php foreach ($preload_stations as $s): ?>
          <?php if ($s['id'] != $sel_from): ?>
          <option value="<?= $s['id'] ?>" <?= $sel_to == $s['id'] ? 'selected' : '' ?>>
            <?= e($s['name']) ?>
          </option>
          <?php endif; ?>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Date -->
    <div class="col-md-3">
      <label class="form-label fw-semibold">
        <span class="badge bg-secondary me-1" style="font-size:10px">4</span> Travel Date
      </label>
      <input type="date" name="travel_date" class="form-control"
             value="<?= e($travel_date) ?>" min="<?= date('Y-m-d') ?>"
             <?= !$sel_train ? 'disabled' : '' ?>>
    </div>

    <!-- Search -->
    <div class="col-md-2">
      <button type="submit" class="btn btn-metro w-100" id="searchBtn" <?= !$sel_train ? 'disabled' : '' ?>>
        <i class="fas fa-search me-2"></i>Search
      </button>
    </div>

  </form>
</div>

<!-- Error -->
<?php if ($searched && $search_err): ?>
  <div class="text-center py-5">
    <i class="fas fa-exclamation-circle fa-3x text-danger mb-3"></i>
    <h5 class="text-muted"><?= e($search_err) ?></h5>
    <p class="text-muted">Try changing the date or a different route.</p>
  </div>

<!-- Result -->
<?php elseif ($result): ?>
  <h6 class="mb-3 text-muted fw-semibold">
    Journey found &bull; <?= $result['segment_count'] ?> segment(s)
  </h6>

  <div class="card border-0 shadow-sm" style="border-radius:14px">
    <div class="card-body p-4">
      <div class="row align-items-center g-3">

        <!-- Route -->
        <div class="col-lg-5">
          <div class="d-flex align-items-center gap-3">
            <div class="text-center" style="min-width:110px">
              <div class="fw-bold" style="font-size:15px"><?= e($result['from_station']) ?></div>
              <div style="font-size:22px;font-weight:800;color:#1a3c5e"><?= format_time($result['departure_time']) ?></div>
              <div style="font-size:11px;color:#888"><?= date('d M Y', strtotime($travel_date)) ?></div>
            </div>
            <div class="flex-grow-1 text-center px-2">
              <div style="position:relative;border-top:2px dashed #27ae60">
                <i class="fas fa-train" style="position:absolute;top:-11px;left:50%;transform:translateX(-50%);background:#fff;padding:0 6px;color:#27ae60;font-size:16px"></i>
              </div>
              <div style="font-size:11px;color:#888;margin-top:8px"><?= $result['segment_count'] ?> stop(s)</div>
            </div>
            <div class="text-center" style="min-width:110px">
              <div class="fw-bold" style="font-size:15px"><?= e($result['to_station']) ?></div>
              <div style="font-size:22px;font-weight:800;color:#1a3c5e"><?= format_time($result['arrival_time']) ?></div>
              <div style="font-size:11px;color:#888"><?= date('d M Y', strtotime($travel_date)) ?></div>
            </div>
          </div>
        </div>

        <!-- Train + Status -->
        <div class="col-lg-3 text-center">
          <div class="fw-semibold"><?= e($result['train_name']) ?></div>
          <div style="font-size:12px;color:#888"><code><?= e($result['train_number']) ?></code></div>
          <div class="mt-2">
            <?= status_badge($result['status']) ?>
            <?php if ($result['delay_minutes'] > 0): ?>
              <span class="badge bg-warning text-dark"><?= $result['delay_minutes'] ?>min late</span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Price + Seats + Action -->
        <div class="col-lg-4 text-center text-lg-end">
          <div style="font-size:30px;font-weight:800;color:#27ae60">
            Rs. <?= number_format($result['total_price'], 0) ?>
          </div>
          <div style="font-size:12px;color:#888" class="mb-1">
            <?= $result['segment_count'] ?> × Rs. <?= number_format($result['total_price'] / $result['segment_count'], 0) ?>/segment
          </div>
          <div style="font-size:12px" class="mb-3">
            <i class="fas fa-chair me-1"></i>
            <?php if ($result['available'] > 0): ?>
              <span class="text-success fw-semibold"><?= $result['available'] ?> of <?= $result['total_seats'] ?> seats available</span>
            <?php else: ?>
              <span class="text-danger fw-semibold">Fully booked</span>
            <?php endif; ?>
          </div>
          <?php if ($result['available'] > 0): ?>
            <a href="select_seat.php?schedule_id=<?= $result['schedule_id'] ?>&journey_from=<?= $result['journey_from'] ?>&journey_to=<?= $result['journey_to'] ?>&price=<?= $result['total_price'] ?>&travel_date=<?= urlencode($travel_date) ?>"
               class="btn btn-metro-green">
              <i class="fas fa-chair me-2"></i>Select Seat
            </a>
          <?php else: ?>
            <button class="btn btn-secondary" disabled>Fully Booked</button>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>

<!-- Empty state -->
<?php else: ?>
  <div class="text-center py-5">
    <i class="fas fa-train fa-3x text-muted mb-3" style="opacity:0.3"></i>
    <h5 class="text-muted">Select a train to get started</h5>
    <p class="text-muted">Choose a train, then pick your boarding and alighting stations.</p>
  </div>
<?php endif; ?>

<script>
(function () {
  var trainSel  = document.getElementById('trainSelect');
  var fromSel   = document.getElementById('fromSelect');
  var toSel     = document.getElementById('toSelect');
  var dateInput = document.querySelector('input[name="travel_date"]');
  var searchBtn = document.getElementById('searchBtn');

  function setDisabled(state) {
    fromSel.disabled   = state;
    toSel.disabled     = state;
    dateInput.disabled = state;
    searchBtn.disabled = state;
  }

  function fillStations(stations, selFrom, selTo) {
    fromSel.innerHTML = '<option value="">-- Select --</option>';
    toSel.innerHTML   = '<option value="">-- Select --</option>';
    stations.forEach(function(s) {
      var o1 = new Option(s.name, s.id);
      if (s.id == selFrom) o1.selected = true;
      fromSel.appendChild(o1);
      if (s.id != selFrom) {
        var o2 = new Option(s.name, s.id);
        if (s.id == selTo) o2.selected = true;
        toSel.appendChild(o2);
      }
    });
    setDisabled(false);
  }

  function fetchStations(trainId, selFrom, selTo) {
    setDisabled(true);
    fromSel.innerHTML = '<option>Loading...</option>';
    toSel.innerHTML   = '<option>Loading...</option>';
    fetch('/OnlineMetroSystem/passenger/get_stations.php?train_id=' + trainId)
      .then(function(r) { return r.json(); })
      .then(function(data) { fillStations(data, selFrom, selTo); })
      .catch(function() {
        fromSel.innerHTML = '<option>Error</option>';
        toSel.innerHTML   = '<option>Error</option>';
      });
  }

  trainSel.addEventListener('change', function() {
    if (!this.value) { setDisabled(true); fromSel.innerHTML='<option value="">-- Select --</option>'; toSel.innerHTML='<option value="">-- Select --</option>'; return; }
    fetchStations(this.value, '', '');
  });

  fromSel.addEventListener('change', function() {
    if (trainSel.value) fetchStations(trainSel.value, this.value, '');
  });
}());
</script>

<?php include 'includes/footer.php'; ?>
