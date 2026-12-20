
<?php
session_start();
require_once "db.php";

$user_id = $_SESSION['user_id'] ?? null;
$message = "";

// Create subscription
if (isset($_POST['subscribe'])) {

    if (!$user_id) {
        $message = "Please log in first.";
    } else {

        $plan = $_POST['plan_type'];
        $start = date("Y-m-d");

        if ($plan == "Weekly") {
            $end = date("Y-m-d", strtotime("+1 week"));
        } elseif ($plan == "Monthly") {
            $end = date("Y-m-d", strtotime("+1 month"));
        }

        $sql = "INSERT INTO Subscriptions
                (user_id, plan_type, start_date, end_date, status)
                VALUES (?, ?, ?, ?, 'Active')";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $user_id, $plan, $start, $end);

        if ($stmt->execute()) {
            $message = "Subscription created successfully!";
        } else {
            $message = "Error creating subscription.";
        }

        $stmt->close();
    }
}

// Cancel subscription
if (isset($_POST['cancel'])) {

    $id = (int) $_POST['subscription_id'];

    $sql = "UPDATE Subscriptions
            SET status = 'Cancelled'
            WHERE subscription_id = ?
            AND user_id = ?
            AND status = 'Active'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $message = "Subscription cancelled successfully!";
    } else {
        $message = "Subscription could not be cancelled.";
    }

    $stmt->close();
}

// Get subscriptions
$subscriptions = [];

if ($user_id) {

    $sql = "SELECT * FROM Subscriptions WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $subscriptions[] = $row;
    }

    $stmt->close();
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

<?php
if ($message != "") {
    echo "<p>" . htmlspecialchars($message) . "</p>";
}
?>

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
            <td><?php echo htmlspecialchars($sub['plan_type']); ?></td>
            <td><?php echo htmlspecialchars($sub['start_date']); ?></td>
            <td><?php echo htmlspecialchars($sub['end_date']); ?></td>
            <td><?php echo htmlspecialchars($sub['status']); ?></td>

            <td>
                <?php if ($sub['status'] == "Active"): ?>

                    <form method="POST">
                        <input type="hidden" name="subscription_id"
                               value="<?php echo $sub['subscription_id']; ?>">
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
