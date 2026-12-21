<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';
require_role(['Admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit();
}

verify_csrf($_POST['csrf_token'] ?? null);

$userId = (int) ($_POST['user_id'] ?? 0);
$newRole = $_POST['role'] ?? '';
$allowedRoles = ['Customer', 'Staff', 'Admin'];

if ($userId <= 0 || !in_array($newRole, $allowedRoles, true)) {
    header('Location: admin_dashboard.php?error=role_input');
    exit();
}

if ($userId === (int) ($_SESSION['user_id'] ?? 0) && $newRole !== 'Admin') {
    header('Location: admin_dashboard.php?error=self_role');
    exit();
}

$stmt = mysqli_prepare($conn, 'UPDATE Users SET role = ? WHERE user_id = ?');
mysqli_stmt_bind_param($stmt, 'si', $newRole, $userId);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: admin_dashboard.php?' . ($ok ? 'role_updated=1' : 'error=db'));
exit();
