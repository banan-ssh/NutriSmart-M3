<?php
session_start();
require_once "db.php";

$user_id = $_SESSION['user_id'] ?? null;
$message = "";

if (isset($_POST['subscribe'])) {
    if (!$user_id) {
        $message = "Please log in first.";
    } else {
        $uid = (int) $user_id;
        $plan = $_POST['plan_type'] ?? '';
        $start = date("Y-m-d");

        if ($plan === "Weekly") {
            $end = date("Y-m-d", strtotime("+1 week"));
        } elseif ($plan === "Monthly") {
            $end = date("Y-m-d", strtotime("+1 month"));
        } else {
            $end = null;
        }

        if ($end === null) {
            $message = "Invalid subscription plan.";
        } else {
            $safe_plan = mysqli_real_escape_string($conn, $plan);
            $sql = "INSERT INTO Subscriptions (user_id, plan_type, start_date, end_date, status)
                    VALUES ($uid, '$safe_plan', '$start', '$end', 'Active')";

            if (mysqli_query($conn, $sql)) {
                $message = "Subscription created successfully!";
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
        } else {
            $message = "Subscription could not be cancelled.";
        }
    }
}

$subscriptions = [];
if ($user_id) {
    $uid = (int) $user_id;
    $sql = "SELECT * FROM Subscriptions WHERE user_id = $uid ORDER BY subscription_id DESC";
    $result = mysqli_query($conn, $sql);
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
<p>Choose your subscription plan.</p>

<?php if ($message !== ""): ?>
    <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<h2>Weekly Plan</h2>
<p>Enjoy healthy meals for one week.</p>
<form method="POST">
    <input type="hidden" name="plan_type" value="Weekly">
    <button type="submit" name="subscribe">Subscribe Weekly</button>
</form>

<h2>Monthly Plan</h2>
<p>Enjoy healthy meals for one month.</p>
<form method="POST">
    <input type="hidden" name="plan_type" value="Monthly">
    <button type="submit" name="subscribe">Subscribe Monthly</button>
</form>

<h2>My Subscriptions</h2>
<?php if (!$user_id): ?>
    <p>Please log in to manage your subscriptions.</p>
<?php elseif (count($subscriptions) > 0): ?>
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
                <td><?php echo htmlspecialchars($sub['plan_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($sub['start_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($sub['end_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($sub['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <?php if ($sub['status'] === "Active"): ?>
                        <form method="POST">
                            <input type="hidden" name="subscription_id"
                                   value="<?php echo (int) $sub['subscription_id']; ?>">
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
