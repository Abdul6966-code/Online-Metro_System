<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_passenger();

$page_title = 'Profile Settings';
$page_icon  = 'fas fa-user-cog';

$pid = $_SESSION['passenger_id'];

// Fetch current passenger details
$stmt = $pdo->prepare("SELECT * FROM passengers WHERE id = ?");
$stmt->execute([$pid]);
$passenger = $stmt->fetch();

if (!$passenger) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $full_name = trim($_POST['full_name'] ?? '');
            $phone     = trim($_POST['phone'] ?? '');
            $cnic      = trim($_POST['cnic'] ?? '');

            if (!$full_name) {
                $errors[] = 'Full name is required.';
            }
            if (!preg_match('/^[0-9+\-\s]{10,15}$/', $phone)) {
                $errors[] = 'Valid phone number is required.';
            }

            if (empty($errors)) {
                $upd = $pdo->prepare("UPDATE passengers SET full_name = ?, phone = ?, cnic = ? WHERE id = ?");
                $upd->execute([$full_name, $phone, $cnic, $pid]);
                
                // Update session variables
                $_SESSION['passenger_name'] = $full_name;
                
                // Refresh local details
                $passenger['full_name'] = $full_name;
                $passenger['phone'] = $phone;
                $passenger['cnic'] = $cnic;

                set_flash('success', 'Profile updated successfully.');
                header('Location: profile.php');
                exit;
            }
        } elseif ($action === 'update_password') {
            $current_pass = $_POST['current_password'] ?? '';
            $new_pass     = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';

            if (!$current_pass || !$new_pass || !$confirm_pass) {
                $errors[] = 'All password fields are required.';
            } elseif (!password_verify($current_pass, $passenger['password'])) {
                $errors[] = 'Current password is incorrect.';
            } elseif (strlen($new_pass) < 6) {
                $errors[] = 'New password must be at least 6 characters.';
            } elseif ($new_pass !== $confirm_pass) {
                $errors[] = 'New passwords do not match.';
            }

            if (empty($errors)) {
                $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE passengers SET password = ? WHERE id = ?");
                $upd->execute([$new_hash, $pid]);

                // Update loaded password in memory
                $passenger['password'] = $new_hash;

                set_flash('success', 'Password updated successfully.');
                header('Location: profile.php');
                exit;
            }
        }
    }
}

include 'includes/header.php';
?>

<?php show_flash(); ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
  <!-- Profile Information Card -->
  <div class="col-lg-6">
    <div class="form-card">
      <h5 class="fw-bold mb-4"><i class="fas fa-id-card me-2 text-success"></i>Personal Information</h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="update_profile">

        <div class="mb-3">
          <label class="form-label">Email Address (Read-Only)</label>
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
            <input type="email" class="form-control bg-light" value="<?= e($passenger['email']) ?>" readonly disabled>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Full Name <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-user"></i></span>
            <input type="text" name="full_name" class="form-control" value="<?= e($passenger['full_name']) ?>" required>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Phone Number <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-phone"></i></span>
            <input type="text" name="phone" class="form-control" value="<?= e($passenger['phone']) ?>" required>
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label">CNIC <span class="text-muted">(Optional)</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-id-card"></i></span>
            <input type="text" name="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X" value="<?= e($passenger['cnic'] ?? '') ?>">
          </div>
        </div>

        <button type="submit" class="btn btn-metro-green w-100">
          <i class="fas fa-save me-2"></i>Save Changes
        </button>
      </form>
    </div>
  </div>

  <!-- Change Password Card -->
  <div class="col-lg-6">
    <div class="form-card">
      <h5 class="fw-bold mb-4"><i class="fas fa-lock me-2 text-warning"></i>Change Password</h5>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="update_password">

        <div class="mb-3">
          <label class="form-label">Current Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-key"></i></span>
            <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
          </div>
        </div>

        <hr class="my-4">

        <div class="mb-3">
          <label class="form-label">New Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-lock"></i></span>
            <input type="password" name="new_password" class="form-control" placeholder="At least 6 characters" required>
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label">Confirm New Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-lock"></i></span>
            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
          </div>
        </div>

        <button type="submit" class="btn btn-warning text-white fw-bold w-100">
          <i class="fas fa-shield-alt me-2"></i>Update Password
        </button>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
