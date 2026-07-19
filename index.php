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
    display: flex;
    align-items: center;
  }

  .hero-wrap {
    width: 100%;
    padding: 50px 0;
  }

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

        </div>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
