<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Admin') ?> — Metro Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/OnlineMetroSystem/assets/css/style.css">
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar">
  <a href="/OnlineMetroSystem/admin/dashboard.php" class="sidebar-brand text-decoration-none">
    <span class="brand-icon"><i class="fas fa-train"></i></span>
    <div>
      <div class="brand-text">Metro System</div>
      <div class="brand-sub">Administration Panel</div>
    </div>
  </a>

  <ul class="sidebar-nav">
    <li class="nav-section">Main</li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/dashboard.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : '' ?>">
        <i class="fas fa-tachometer-alt"></i> Dashboard
      </a>
    </li>

    <li class="nav-section">Management</li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/passengers.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'passengers.php') ? 'active' : '' ?>">
        <i class="fas fa-users"></i> Passengers
      </a>
    </li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/tickets.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'tickets.php') ? 'active' : '' ?>">
        <i class="fas fa-ticket-alt"></i> Tickets
      </a>
    </li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/schedules.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'schedules.php') ? 'active' : '' ?>">
        <i class="fas fa-calendar-alt"></i> Schedules
      </a>
    </li>

    <li class="nav-section">Infrastructure</li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/trains.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'trains.php') ? 'active' : '' ?>">
        <i class="fas fa-train"></i> Trains
      </a>
    </li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/stations.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'stations.php') ? 'active' : '' ?>">
        <i class="fas fa-map-marker-alt"></i> Stations
      </a>
    </li>

    <li class="nav-section">Communication</li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/notifications.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'notifications.php') ? 'active' : '' ?>">
        <i class="fas fa-bell"></i> Notifications
      </a>
    </li>

    <li class="nav-section">Account</li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/admin/logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </li>
  </ul>

  <div class="sidebar-footer">
    <i class="fas fa-user-circle me-1"></i> <?= e($_SESSION['admin_name'] ?? 'Admin') ?>
  </div>
</nav>

<!-- Main content -->
<div class="main-content">
  <div class="topbar">
    <h1 class="page-title"><i class="<?= $page_icon ?? 'fas fa-circle' ?> me-2" style="font-size:16px;color:#27ae60"></i><?= e($page_title ?? '') ?></h1>
    <div class="user-info">
      <div class="avatar"><?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?></div>
      <span><?= e($_SESSION['admin_name'] ?? 'Admin') ?></span>
      <a href="/OnlineMetroSystem/admin/logout.php" class="btn btn-sm btn-outline-danger ms-2">
        <i class="fas fa-sign-out-alt"></i>
      </a>
    </div>
  </div>
  <div class="content-area">
