<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Fetch active trains
$trains = $pdo->query("SELECT id, name, train_number FROM trains WHERE status='active' ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Online Metro System — Pakistan</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'Segoe UI', sans-serif;
    min-height: 100vh;
    background: linear-gradient(135deg, #0f2540 0%, #1a3c5e 60%, #1e5c3a 100%);
    padding-top: 40px;
    padding-bottom: 80px;
  }

  .hero-wrap {
    width: 100%;
    padding: 40px 0;
  }

  .btn-blue {
    background: #1a3c5e;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: background 0.2s;
  }
  .btn-blue:hover { background: #0f2540; color: #fff; }

  /* ── Left branding ── */
  .brand-badge {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 14px;
    padding: 12px 18px;
    margin-bottom: 32px;
  }
  .brand-badge .icon-box {
    width: 44px; height: 44px;
    background: #27ae60;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; color: #fff;
  }
  .brand-badge .label { font-size: 11px; color: rgba(255,255,255,0.5); letter-spacing: 1.5px; text-transform: uppercase; }
  .brand-badge .name  { font-size: 15px; font-weight: 700; color: #fff; line-height: 1; margin-top: 3px; }

  .hero-title {
    font-size: 52px;
    font-weight: 800;
    color: #fff;
    line-height: 1.1;
    margin-bottom: 16px;
  }
  .hero-title span { color: #27ae60; }

  .hero-sub {
    font-size: 16px;
    color: rgba(255,255,255,0.65);
    margin-bottom: 32px;
    line-height: 1.7;
  }

  .feature-pills {
    display: flex;
    gap: 18px;
    flex-wrap: wrap;
  }
  .feature-pill {
    display: flex;
    align-items: center;
    gap: 7px;
    color: rgba(255,255,255,0.7);
    font-size: 13px;
  }
  .feature-pill i { color: #27ae60; font-size: 14px; }

  /* ── Panel Cards ── */
  .panels-col {
    display: flex;
    flex-direction: column;
    gap: 20px;
  }

  .panel-card {
    background: #fff;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 12px 40px rgba(0,0,0,0.2);
    transition: transform 0.25s, box-shadow 0.25s;
  }
  .panel-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 50px rgba(0,0,0,0.3);
  }

  .panel-card.dark {
    background: #1a3c5e;
  }

  .card-icon-wrap {
    width: 60px; height: 60px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
  }

  .card-title {
    font-size: 19px;
    font-weight: 700;
    color: #1a3c5e;
    margin-bottom: 4px;
  }
  .panel-card.dark .card-title { color: #fff; }

  .card-desc {
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 16px;
    line-height: 1.5;
  }
  .panel-card.dark .card-desc { color: rgba(255,255,255,0.6); }

  .btn-green {
    background: #27ae60;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: background 0.2s;
  }
  .btn-green:hover { background: #219a52; color: #fff; }

  .btn-outline-g {
    background: transparent;
    color: #27ae60;
    border: 1.5px solid #27ae60;
    border-radius: 8px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: all 0.2s;
  }
  .btn-outline-g:hover { background: #27ae60; color: #fff; }

  .btn-white {
    background: #fff;
    color: #1a3c5e;
    border: none;
    border-radius: 8px;
    padding: 8px 20px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    display: inline-block;
    transition: background 0.2s;
  }
  .btn-white:hover { background: #e8f5e9; color: #1a3c5e; }

  @media (max-width: 991px) {
    .hero-title { font-size: 36px; }
    .hero-wrap { padding: 40px 0; }
  }
  @media (max-width: 767px) {
    .panels-col { margin-top: 36px; }
    .hero-title { font-size: 30px; }
  }
</style>
</head>
<body>

<div class="hero-wrap">
  <div class="container">
    <div class="row align-items-center g-5">

      <!-- ── Left: Branding ── -->
      <div class="col-lg-6">

        <div class="brand-badge">
          <div class="icon-box"><i class="fas fa-train"></i></div>
          <div>
            <div class="label">Pakistan</div>
            <div class="name">Metro Train Authority</div>
          </div>
        </div>

        <h1 class="hero-title">
          Smart Metro<br><span>Ticketing</span> System
        </h1>

        <p class="hero-sub">
          Book tickets, track schedules, and travel with ease.<br>
          Real-time updates delivered right to your dashboard.
        </p>

        <div class="feature-pills">
          <div class="feature-pill"><i class="fas fa-shield-alt"></i> Secure Booking</div>
          <div class="feature-pill"><i class="fas fa-bell"></i> Real-Time Alerts</div>
          <div class="feature-pill"><i class="fas fa-wallet"></i> Easy Payment</div>
          <div class="feature-pill"><i class="fas fa-chair"></i> Seat Selection</div>
        </div>

      </div>

      <!-- ── Right: Panel Cards ── -->
      <div class="col-lg-5 offset-lg-1">
        <div class="panels-col">

          <!-- Passenger Card -->
          <div class="panel-card">
            <div class="d-flex align-items-start gap-3">
              <div class="card-icon-wrap" style="background:#e8f5e9">
                <i class="fas fa-users" style="color:#27ae60"></i>
              </div>
              <div class="flex-grow-1">
                <div class="card-title">Passenger Panel</div>
                <div class="card-desc">Book tickets, select seats, and get live journey updates on your personal dashboard.</div>
                <div class="d-flex gap-2 flex-wrap">
                  <a href="/OnlineMetroSystem/passenger/login.php" class="btn-green">
                    <i class="fas fa-sign-in-alt me-1"></i>Login
                  </a>
                  <a href="/OnlineMetroSystem/passenger/register.php" class="btn-outline-g">
                    <i class="fas fa-user-plus me-1"></i>Register
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Admin Card -->
          <div class="panel-card dark">
            <div class="d-flex align-items-start gap-3">
              <div class="card-icon-wrap" style="background:rgba(255,255,255,0.1)">
                <i class="fas fa-user-shield" style="color:#fff"></i>
              </div>
              <div class="flex-grow-1">
                <div class="card-title">Admin Panel</div>
                <div class="card-desc">Manage passengers, trains, schedules, and send real-time notifications to travellers.</div>
                <a href="/OnlineMetroSystem/admin/login.php" class="btn-white">
                  <i class="fas fa-lock me-1"></i>Admin Login
                </a>
              </div>
            </div>
          </div>

          <!-- Schedule Estimator Card -->
          <div class="panel-card" style="background:#e3f2fd">
            <div class="d-flex align-items-start gap-3">
              <div class="card-icon-wrap" style="background:#fff">
                <i class="fas fa-search-location" style="color:#1a3c5e"></i>
              </div>
              <div class="flex-grow-1">
                <div class="card-title" style="color:#1a3c5e">Fare & Schedule Estimator</div>
                <div class="card-desc" style="color:#555">Check train routes, schedules, delays, and calculate exact ticket prices instantly.</div>
                <a href="#estimator-section" class="btn btn-blue btn-sm" style="font-size:12px;padding:6px 14px">
                  <i class="fas fa-calculator me-1"></i>Check Fares
                </a>
              </div>
            </div>
          </div>

        </div>
      </div>

    </div>
  </div>
</div>

<!-- ── Public Schedule & Fare Estimator Section ── -->
<div class="container mt-5" id="estimator-section">
  <div class="row justify-content-center">
    <div class="col-lg-10">
      <div class="panel-card" style="background:#fff;border-radius:20px;padding:36px;box-shadow:0 15px 45px rgba(0,0,0,0.3)">
        <h3 class="fw-bold mb-2 text-center" style="color:#1a3c5e">
          <i class="fas fa-calculator me-2 text-success"></i>Schedule & Fare Estimator
        </h3>
        <p class="text-muted text-center mb-4">
          Select a train and stations to view route stops, schedules, real-time delays, and calculate fares.
        </p>

        <form id="publicSearchForm" class="row g-3 justify-content-center align-items-end">
          <!-- Select Train -->
          <div class="col-md-4">
            <label class="form-label fw-semibold text-dark small">Select Train</label>
            <select name="train_id" id="trainSelect" class="form-select" style="padding:10px 14px;border-radius:8px" required>
              <option value="">-- Choose Train --</option>
              <?php foreach ($trains as $tr): ?>
                <option value="<?= $tr['id'] ?>">
                  <?= e($tr['name']) ?> (<?= e($tr['train_number']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Select From -->
          <div class="col-md-3">
            <label class="form-label fw-semibold text-dark small">Boarding Station</label>
            <select name="from_id" id="fromSelect" class="form-select" style="padding:10px 14px;border-radius:8px" required disabled>
              <option value="">-- Select --</option>
            </select>
          </div>

          <!-- Select To -->
          <div class="col-md-3">
            <label class="form-label fw-semibold text-dark small">Destination Station</label>
            <select name="to_id" id="toSelect" class="form-select" style="padding:10px 14px;border-radius:8px" required disabled>
              <option value="">-- Select --</option>
            </select>
          </div>

          <!-- Submit Button -->
          <div class="col-md-2">
            <button type="submit" class="btn btn-blue w-100" id="searchBtn" style="padding:11px 18px" disabled>
              <i class="fas fa-search me-1"></i>Search
            </button>
          </div>
        </form>

        <!-- Loader -->
        <div id="estimatorLoader" class="text-center my-5" style="display:none">
          <div class="spinner-border text-success" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="text-muted mt-2">Fetching journey route and fares...</p>
        </div>

        <!-- Error Card -->
        <div id="estimatorError" class="alert alert-danger mt-4 text-center" style="display:none;border-radius:12px">
          <i class="fas fa-exclamation-circle me-2"></i><span id="estimatorErrorMsg"></span>
        </div>

        <!-- Result Card -->
        <div id="estimatorResult" class="mt-4 p-4 border rounded-3 bg-light" style="display:none;border-radius:16px">
          <div class="row align-items-center g-3">
            <!-- Route details -->
            <div class="col-lg-5">
              <div class="d-flex align-items-center gap-3">
                <div class="text-center" style="min-width:110px">
                  <div class="small text-muted text-uppercase">Boarding</div>
                  <div class="fw-bold fs-6 text-dark text-truncate" style="max-width:120px" id="resFromStation">—</div>
                  <div class="fw-bold text-success fs-6" id="resDepTime">—</div>
                </div>
                <div class="flex-grow-1 text-center px-2">
                  <div style="position:relative;border-top:2px dashed #27ae60">
                    <i class="fas fa-train" style="position:absolute;top:-11px;left:50%;transform:translateX(-50%);background:#f8f9fa;padding:0 6px;color:#27ae60;font-size:16px"></i>
                  </div>
                  <div class="small text-muted mt-2" id="resStops">— stop(s)</div>
                </div>
                <div class="text-center" style="min-width:110px">
                  <div class="small text-muted text-uppercase">Destination</div>
                  <div class="fw-bold fs-6 text-dark text-truncate" style="max-width:120px" id="resToStation">—</div>
                  <div class="fw-bold text-success fs-6" id="resArrTime">—</div>
                </div>
              </div>
            </div>

            <!-- Train & Delay Info -->
            <div class="col-lg-3 text-center border-start border-end">
              <div class="fw-bold text-dark" id="resTrainName">—</div>
              <div class="small text-muted" id="resTrainNum">—</div>
              <div class="mt-2" id="resStatusBadge">
                <!-- Status Badge -->
              </div>
              <div class="small text-warning fw-bold mt-1" id="resDelayInfo" style="display:none"></div>
            </div>

            <!-- Price & Call to Action -->
            <div class="col-lg-4 text-center text-lg-end">
              <div class="small text-muted mb-1">Estimated Fare</div>
              <div class="fw-extrabold fs-2 text-success mb-1" style="font-weight:900" id="resFare">Rs. 0</div>
              <p class="small text-muted mb-3" style="font-size:11px">All taxes and segment charges included.</p>
              <a href="/OnlineMetroSystem/passenger/register.php" class="btn btn-green w-100">
                <i class="fas fa-user-plus me-1"></i>Register to Book Ticket
              </a>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var trainSel  = document.getElementById('trainSelect');
  var fromSel   = document.getElementById('fromSelect');
  var toSel     = document.getElementById('toSelect');
  var searchBtn = document.getElementById('searchBtn');
  var searchForm = document.getElementById('publicSearchForm');

  var loader     = document.getElementById('estimatorLoader');
  var errorCard  = document.getElementById('estimatorError');
  var errorMsg   = document.getElementById('estimatorErrorMsg');
  var resultCard = document.getElementById('estimatorResult');

  function setDisabled(state) {
    fromSel.disabled   = state;
    toSel.disabled     = state;
    searchBtn.disabled = state;
  }

  function fetchStations(trainId) {
    setDisabled(true);
    fromSel.innerHTML = '<option>Loading...</option>';
    toSel.innerHTML   = '<option>Loading...</option>';
    
    fetch('/OnlineMetroSystem/api/get_stations.php?train_id=' + trainId)
      .then(function(r) { return r.json(); })
      .then(function(data) {
        fromSel.innerHTML = '<option value="">-- Boarding --</option>';
        toSel.innerHTML   = '<option value="">-- Destination --</option>';
        data.forEach(function(s) {
          fromSel.appendChild(new Option(s.name, s.id));
        });
        setDisabled(false);
      })
      .catch(function() {
        fromSel.innerHTML = '<option>Error</option>';
        toSel.innerHTML   = '<option>Error</option>';
      });
  }

  trainSel.addEventListener('change', function() {
    if (!this.value) {
      setDisabled(true);
      fromSel.innerHTML = '<option value="">-- Select --</option>';
      toSel.innerHTML = '<option value="">-- Select --</option>';
      return;
    }
    fetchStations(this.value);
  });

  fromSel.addEventListener('change', function() {
    var selFrom = this.value;
    var trainId = trainSel.value;
    
    if (trainId && selFrom) {
      setDisabled(true);
      fetch('/OnlineMetroSystem/api/get_stations.php?train_id=' + trainId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
          toSel.innerHTML = '<option value="">-- Destination --</option>';
          data.forEach(function(s) {
            if (s.id != selFrom) {
              toSel.appendChild(new Option(s.name, s.id));
            }
          });
          setDisabled(false);
        });
    }
  });

  searchForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    var trainId = trainSel.value;
    var fromId  = fromSel.value;
    var toId    = toSel.value;

    if (!trainId || !fromId || !toId) return;

    loader.style.display = 'block';
    errorCard.style.display = 'none';
    resultCard.style.display = 'none';

    fetch('/OnlineMetroSystem/api/get_route_info.php?train_id=' + trainId + '&from_id=' + fromId + '&to_id=' + toId)
      .then(function(r) { return r.json(); })
      .then(function(data) {
        loader.style.display = 'none';
        if (data.error) {
          errorMsg.textContent = data.error;
          errorCard.style.display = 'block';
        } else {
          document.getElementById('resFromStation').textContent = data.from_station;
          document.getElementById('resToStation').textContent   = data.to_station;
          document.getElementById('resDepTime').textContent     = data.departure_time;
          document.getElementById('resArrTime').textContent     = data.arrival_time;
          document.getElementById('resStops').textContent       = data.segment_count + ' stop(s)';
          
          document.getElementById('resTrainName').textContent   = data.train_name;
          document.getElementById('resTrainNum').textContent    = '(' + data.train_number + ')';
          document.getElementById('resStatusBadge').innerHTML   = data.status_badge;
          
          var delayInfo = document.getElementById('resDelayInfo');
          if (data.delay_minutes > 0) {
            delayInfo.textContent = '+' + data.delay_minutes + ' min delay' + (data.delay_reason ? ' (' + data.delay_reason + ')' : '');
            delayInfo.style.display = 'block';
          } else {
            delayInfo.style.display = 'none';
          }

          document.getElementById('resFare').textContent = 'Rs. ' + Number(data.total_price).toLocaleString();
          resultCard.style.display = 'block';
        }
      })
      .catch(function() {
        loader.style.display = 'none';
        errorMsg.textContent = 'Failed to fetch schedule information. Please try again.';
        errorCard.style.display = 'block';
      });
  });

  // Smooth scroll
  document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
    anchor.addEventListener('click', function(e) {
      e.preventDefault();
      var target = document.querySelector(this.getAttribute('href'));
      if (target) {
        target.scrollIntoView({ behavior: 'smooth' });
      }
    });
  });
});
</script>
</body>
</html>
