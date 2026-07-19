<?php
session_start();
if (isset($_SESSION['passenger_id'])) { header('Location: dashboard.php'); exit; }

require_once '../config/db.php';
require_once '../includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email && $password) {
            $stmt = $pdo->prepare("SELECT * FROM passengers WHERE email=?");
            $stmt->execute([$email]);
            $passenger = $stmt->fetch();

            if ($passenger && password_verify($password, $passenger['password'])) {
                if ($passenger['status'] === 'blocked') {
                    $error = 'Your account has been blocked. Please contact support.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['passenger_id']    = $passenger['id'];
                    $_SESSION['passenger_name']  = $passenger['full_name'];
                    $_SESSION['passenger_email'] = $passenger['email'];
                    header('Location: dashboard.php');
                    exit;
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Please fill in all fields.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Passenger Login — Metro System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/OnlineMetroSystem/assets/css/style.css">
</head>
<body style="background:linear-gradient(135deg,#0f2540 0%,#1e5631 100%);min-height:100vh;display:flex;align-items:center">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-4">

      <div class="text-center mb-4">
        <div style="background:rgba(255,255,255,0.1);border-radius:50%;width:80px;height:80px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
          <i class="fas fa-users fa-2x text-white"></i>
        </div>
        <h4 class="text-white fw-bold">Passenger Login</h4>
        <p style="color:rgba(255,255,255,0.5);font-size:13px">Metro Train System</p>
      </div>

      <div class="form-card">
        <?php if ($error): ?>
          <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-envelope"></i></span>
              <input type="email" name="email" class="form-control" placeholder="your@email.com"
                     value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label">Password</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-lock"></i></span>
              <input type="password" name="password" class="form-control" placeholder="Your password" required>
            </div>
          </div>

          <button type="submit" class="btn btn-metro-green w-100 mb-3">
            <i class="fas fa-sign-in-alt me-2"></i>Login
          </button>

          <div class="text-center" style="font-size:13px">
            No account? <a href="register.php" class="text-success fw-semibold">Register here</a>
          </div>
        </form>
      </div>

      <div class="text-center mt-3">
        <a href="/OnlineMetroSystem/" style="color:rgba(255,255,255,0.6);font-size:13px">
          <i class="fas fa-arrow-left me-1"></i>Back to Home
        </a>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
