<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';
require_role(['Staff', 'Admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: staff_dashboard.php');
    exit();
}

verify_csrf($_POST['csrf_token'] ?? null);

$orderId = (int) ($_POST['order_id'] ?? 0);
$newStatus = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
$allowedStatuses = ['Pending', 'Preparing', 'Delivered', 'Cancelled'];

if ($orderId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
    header('Location: staff_dashboard.php?error=invalid_input');
    exit();
}

$stmt = mysqli_prepare($conn, 'UPDATE Orders SET status = ? WHERE order_id = ?');
if (!$stmt) {
    header('Location: staff_dashboard.php?error=db');
    exit();
}

mysqli_stmt_bind_param($stmt, 'si', $newStatus, $orderId);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: staff_dashboard.php?' . ($ok ? 'updated=1' : 'error=db'));
exit();
