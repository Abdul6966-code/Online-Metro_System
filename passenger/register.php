<?php
session_start();
if (isset($_SESSION['passenger_id'])) { header('Location: dashboard.php'); exit; }

require_once '../config/db.php';
require_once '../includes/functions.php';

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $old = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email'     => trim($_POST['email'] ?? ''),
            'phone'     => trim($_POST['phone'] ?? ''),
            'cnic'      => trim($_POST['cnic'] ?? ''),
        ];
        $password  = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';

        if (!$old['full_name']) $errors[] = 'Full name is required.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (!preg_match('/^[0-9+\-\s]{10,15}$/', $old['phone'])) $errors[] = 'Valid phone number is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $password2) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            // Check email unique
            $chk = $pdo->prepare("SELECT id FROM passengers WHERE email=?");
            $chk->execute([$old['email']]);
            if ($chk->fetch()) {
                $errors[] = 'This email is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare(
                    "INSERT INTO passengers (full_name, email, phone, cnic, password) VALUES (?,?,?,?,?)"
                )->execute([$old['full_name'], $old['email'], $old['phone'], $old['cnic'], $hash]);

                $pid = $pdo->lastInsertId();
                // Welcome notification
                $pdo->prepare(
                    "INSERT INTO notifications (passenger_id, title, message, type) VALUES (?,?,?,?)"
                )->execute([$pid, 'Welcome to Metro System!',
                    'Your account has been created successfully. You can now book tickets and travel with ease.',
                    'booking']);

                session_regenerate_id(true);
                $_SESSION['passenger_id']   = $pid;
                $_SESSION['passenger_name'] = $old['full_name'];
                $_SESSION['passenger_email']= $old['email'];
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register — Metro System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/OnlineMetroSystem/assets/css/style.css">
</head>
<body style="background:linear-gradient(135deg,#0f2540 0%,#27ae60 100%);min-height:100vh;display:flex;align-items:center;padding:30px 0">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6">

      <div class="text-center mb-4">
        <div style="background:rgba(255,255,255,0.1);border-radius:50%;width:70px;height:70px;display:flex;align-items:center;justify-content:center;margin:0 auto 14px">
          <i class="fas fa-user-plus fa-2x text-white"></i>
        </div>
        <h4 class="text-white fw-bold">Create Account</h4>
        <p style="color:rgba(255,255,255,0.6);font-size:13px">Join Metro System to book tickets</p>
      </div>

      <div class="form-card">
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

          <div class="mb-3">
            <label class="form-label">Full Name <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-user"></i></span>
              <input type="text" name="full_name" class="form-control" placeholder="Muhammad Ali"
                     value="<?= e($old['full_name'] ?? '') ?>" required>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Email Address <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-envelope"></i></span>
              <input type="email" name="email" class="form-control" placeholder="you@example.com"
                     value="<?= e($old['email'] ?? '') ?>" required>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Phone Number <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                <input type="text" name="phone" class="form-control" placeholder="03XX-XXXXXXX"
                       value="<?= e($old['phone'] ?? '') ?>" required>
              </div>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">CNIC <span class="text-muted">(optional)</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                <input type="text" name="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X"
                       value="<?= e($old['cnic'] ?? '') ?>">
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
              </div>
            </div>
            <div class="col-md-6 mb-4">
              <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" name="password2" class="form-control" placeholder="Repeat password" required>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-metro-green w-100 mb-3">
            <i class="fas fa-user-plus me-2"></i>Create Account
          </button>

          <div class="text-center" style="font-size:13px">
            Already have an account? <a href="login.php" class="text-success fw-semibold">Login here</a>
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
