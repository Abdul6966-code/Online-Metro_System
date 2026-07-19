<?php
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

function is_passenger_logged_in() {
    return isset($_SESSION['passenger_id']);
}

function require_admin() {
    if (!is_admin_logged_in()) {
        header('Location: /OnlineMetroSystem/admin/login.php');
        exit;
    }
}

function require_passenger() {
    if (!is_passenger_logged_in()) {
        header('Location: /OnlineMetroSystem/passenger/login.php');
        exit;
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function show_flash() {
    $f = get_flash();
    if ($f) {
        $cls = match($f['type']) {
            'success' => 'alert-success',
            'error'   => 'alert-danger',
            'warning' => 'alert-warning',
            default   => 'alert-info',
        };
        echo '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert">'
           . htmlspecialchars($f['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function generate_ticket_code() {
    return 'MT-' . strtoupper(substr(uniqid(), -6)) . '-' . rand(10, 99);
}

function format_dt($dt) {
    return date('d M Y, h:i A', strtotime($dt));
}

function format_date($dt) {
    return date('d M Y', strtotime($dt));
}

// Format a TIME string (HH:MM:SS) → "06:00 AM"
function format_time($t) {
    return date('h:i A', strtotime('1970-01-01 ' . $t));
}

function status_badge($status) {
    $map = [
        'scheduled'  => ['secondary', 'Scheduled'],
        'on_time'    => ['success',   'On Time'],
        'delayed'    => ['warning',   'Delayed'],
        'cancelled'  => ['danger',    'Cancelled'],
        'arrived'    => ['info',      'Arrived'],
        'pending'    => ['warning',   'Pending'],
        'confirmed'  => ['success',   'Confirmed'],
        'active'     => ['success',   'Active'],
        'blocked'    => ['danger',    'Blocked'],
        'inactive'   => ['secondary', 'Inactive'],
        'cash'       => ['dark',      'Cash'],
        'easypaisa'  => ['success',   'EasyPaisa'],
    ];
    [$cls, $label] = $map[$status] ?? ['secondary', ucfirst($status)];
    return '<span class="badge bg-' . $cls . '">' . $label . '</span>';
}

function notify_passengers_for_schedule($pdo, $schedule_id, $title, $message, $type) {
    // Only notify passengers travelling today or in the future
    $stmt = $pdo->prepare(
        "SELECT DISTINCT passenger_id FROM tickets
         WHERE schedule_id = ? AND payment_status = 'confirmed'
           AND (travel_date IS NULL OR travel_date >= CURDATE())"
    );
    $stmt->execute([$schedule_id]);
    $passengers = $stmt->fetchAll();
    $ins = $pdo->prepare(
        "INSERT INTO notifications (passenger_id, title, message, type) VALUES (?, ?, ?, ?)"
    );
    foreach ($passengers as $p) {
        $ins->execute([$p['passenger_id'], $title, $message, $type]);
    }
}
