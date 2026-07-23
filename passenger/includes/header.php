<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Passenger') ?> — Metro System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/OnlineMetroSystem/assets/css/style.css">
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar">
  <a href="/OnlineMetroSystem/passenger/dashboard.php" class="sidebar-brand text-decoration-none">
    <span class="brand-icon"><i class="fas fa-train"></i></span>
    <div>
      <div class="brand-text">Metro System</div>
      <div class="brand-sub">Passenger Portal</div>
    </div>
  </a>

  <ul class="sidebar-nav">
    <li class="nav-section">My Journey</li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/passenger/dashboard.php" class="<?= (basename($_SERVER['PHP_SELF'])=='dashboard.php')?'active':'' ?>">
        <i class="fas fa-home"></i> Dashboard
      </a>
    </li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/passenger/buy_ticket.php" class="<?= (basename($_SERVER['PHP_SELF'])=='buy_ticket.php')?'active':'' ?>">
        <i class="fas fa-ticket-alt"></i> Buy Ticket
      </a>
    </li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/passenger/my_tickets.php" class="<?= (basename($_SERVER['PHP_SELF'])=='my_tickets.php')?'active':'' ?>">
        <i class="fas fa-list"></i> My Tickets
      </a>
    </li>

    <li class="nav-section">Updates</li>
    <li class="nav-item">
      <?php
      $unread = 0;
      if (isset($_SESSION['passenger_id'])) {
          global $pdo;
          $uq = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE passenger_id=? AND is_read=0");
          $uq->execute([$_SESSION['passenger_id']]);
          $unread = $uq->fetchColumn();
      }
      ?>
      <a href="/OnlineMetroSystem/passenger/notifications.php" class="<?= (basename($_SERVER['PHP_SELF'])=='notifications.php')?'active':'' ?>">
        <i class="fas fa-bell"></i> Notifications
        <?php if ($unread > 0): ?>
          <span class="badge bg-danger ms-auto" style="font-size:10px"><?= $unread ?></span>
        <?php endif; ?>
      </a>
    </li>

    <li class="nav-section">Account</li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/passenger/profile.php" class="<?= (basename($_SERVER['PHP_SELF'])=='profile.php')?'active':'' ?>">
        <i class="fas fa-user-cog"></i> Profile Settings
      </a>
    </li>
    <li class="nav-item">
      <a href="/OnlineMetroSystem/passenger/logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </li>
  </ul>

  <div class="sidebar-footer">
    <i class="fas fa-user-circle me-1"></i> <?= e($_SESSION['passenger_name'] ?? 'Passenger') ?>
  </div>
</nav>

<!-- Main content -->
<div class="main-content">
  <div class="topbar">
    <h1 class="page-title"><i class="<?= $page_icon ?? 'fas fa-circle' ?> me-2" style="font-size:16px;color:#27ae60"></i><?= e($page_title ?? '') ?></h1>
    <div class="user-info">
      <div class="avatar" style="background:#27ae60"><?= strtoupper(substr($_SESSION['passenger_name'] ?? 'P', 0, 1)) ?></div>
      <span style="font-size:13px"><?= e($_SESSION['passenger_name'] ?? '') ?></span>
      <a href="/OnlineMetroSystem/passenger/logout.php" class="btn btn-sm btn-outline-danger ms-2">
        <i class="fas fa-sign-out-alt"></i>
      </a>
    </div>
  </div>
  <div class="content-area">
