<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$user_id = $_SESSION['user_id'] ?? null;
$role    = $_SESSION['role'] ?? '';
$message = "";

$has_active = false;
if ($user_id) {
    $uid = (int) $user_id;
    $check_res = mysqli_query($conn, "SELECT subscription_id FROM Subscriptions WHERE user_id = $uid AND status = 'Active' LIMIT 1");
    $has_active = ($check_res && mysqli_num_rows($check_res) > 0);
}

if (isset($_POST['subscribe'])) {
    if (!$user_id) {
        $message = "Please log in first.";
    } elseif ($has_active) {
        $message = "You already have an active subscription. Cancel it before choosing another plan.";
    } else {
        $uid = (int) $user_id;
        $plan = $_POST['plan_type'] ?? '';
        $start = date("Y-m-d");

        $end = match ($plan) {
            "Weekly"  => date("Y-m-d", strtotime("+1 week")),
            "Monthly" => date("Y-m-d", strtotime("+1 month")),
            default   => null,
        };

        if ($end === null) {
            $message = "Invalid subscription plan.";
        } else {
            $safe_plan = mysqli_real_escape_string($conn, $plan);
            $sql = "INSERT INTO Subscriptions (user_id, plan_type, start_date, end_date, status)
                    VALUES ($uid, '$safe_plan', '$start', '$end', 'Active')";

            if (mysqli_query($conn, $sql)) {
                $message = "Subscription created successfully!";
                $has_active = true;
            } else {
                $message = "Error creating subscription.";
            }
        }
    }
}

if (isset($_POST['cancel'])) {
    if (!$user_id) {
        $message = "Please log in first.";
    } else {
        $uid = (int) $user_id;
        $id = (int) ($_POST['subscription_id'] ?? 0);

        $sql = "UPDATE Subscriptions
                SET status = 'Cancelled'
                WHERE subscription_id = $id
                  AND user_id = $uid
                  AND status = 'Active'";

        if (mysqli_query($conn, $sql) && mysqli_affected_rows($conn) > 0) {
            $message = "Subscription cancelled successfully!";
            $check_res = mysqli_query($conn, "SELECT subscription_id FROM Subscriptions WHERE user_id = $uid AND status = 'Active' LIMIT 1");
            $has_active = ($check_res && mysqli_num_rows($check_res) > 0);
        } else {
            $message = "Subscription could not be cancelled.";
        }
    }
}

$subscriptions = [];
if ($user_id) {
    $uid = (int) $user_id;
    $result = mysqli_query($conn, "SELECT * FROM Subscriptions WHERE user_id = $uid ORDER BY subscription_id DESC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $subscriptions[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NutriSmart Subscriptions</title>
</head>
<body>
<h1>NutriSmart Subscriptions</h1>
<ul style="list-style:none; padding:10px 14px; margin:0 0 16px 0; display:flex; flex-wrap:wrap; align-items:center; gap:14px; border-bottom:1px solid #ccc;">
    <li><a href="health_profile.php">Health Profile</a></li>
    <li><a href="diet_selection.php">Diet Selection</a></li>
    <li><a href="menu.php">Menu</a></li>
    <li><a href="orders.php">Orders</a></li>
    <li><a href="subscriptions.php">Subscriptions</a></li>

    <?php if ($role === 'Staff' || $role === 'Admin') { ?>
        <li><a href="staff_dashboard.php">Staff Dashboard</a></li>
    <?php } ?>

    <?php if ($role === 'Admin') { ?>
        <li><a href="admin_dashboard.php">Admin Dashboard</a></li>
    <?php } ?>

    <li><a href="logout.php">Logout</a></li>
</ul>

<p>Choose your subscription plan.</p>

<?php if ($message !== ""): ?>
    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<h2>Weekly Plan</h2>
<p>Enjoy healthy meals for one week.</p>
<form method="POST">
    <input type="hidden" name="plan_type" value="Weekly">
    <button type="submit" name="subscribe" <?= $has_active ? 'disabled' : '' ?>>Subscribe Weekly</button>
</form>

<h2>Monthly Plan</h2>
<p>Enjoy healthy meals for one month.</p>
<form method="POST">
    <input type="hidden" name="plan_type" value="Monthly">
    <button type="submit" name="subscribe" <?= $has_active ? 'disabled' : '' ?>>Subscribe Monthly</button>
</form>

<h2>My Subscriptions</h2>
<?php if (!$user_id): ?>
    <p>Please log in to manage your subscriptions.</p>
<?php elseif ($subscriptions): ?>
    <table border="1">
        <tr>
            <th>Plan</th>
            <th>Start Date</th>
            <th>End Date</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php foreach ($subscriptions as $sub): ?>
            <tr>
                <td><?= htmlspecialchars($sub['plan_type'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sub['start_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sub['end_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sub['status'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <?php if ($sub['status'] === "Active"): ?>
                        <form method="POST">
                            <input type="hidden" name="subscription_id" value="<?= (int) $sub['subscription_id'] ?>">
                            <button type="submit" name="cancel">Cancel</button>
                        </form>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p>You do not have any subscriptions yet.</p>
<?php endif; ?>
</body>
</html>
