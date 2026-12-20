
<?php
session_start();
require_once "db.php";

$message = "";

// Check whether the user is logged in
$user_id = $_SESSION['user_id'] ?? null;

// Create a new subscription
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['subscribe'])) {

    if (!$user_id) {
        $message = "Please log in before subscribing.";
    } else {
        $plan_type = $_POST['plan_type'] ?? "";
        $start_date = date("Y-m-d");

        if ($plan_type === "Weekly") {
            $end_date = date("Y-m-d", strtotime("+1 week"));
        } elseif ($plan_type === "Monthly") {
            $end_date = date("Y-m-d", strtotime("+1 month"));
        } else {
            $message = "Please select a valid plan.";
        }

        if ($message === "") {
            $sql = "INSERT INTO Subscriptions
                    (user_id, plan_type, start_date, end_date, status)
                    VALUES (?, ?, ?, ?, 'Active')";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "isss",
                $user_id,
                $plan_type,
                $start_date,
                $end_date
            );

            if ($stmt->execute()) {
                $message = "Your subscription was created successfully!";
            } else {
                $message = "Error creating subscription.";
            }

            $stmt->close();
        }
    }
}

// Cancel a subscription
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['cancel'])) {

    if ($user_id) {
        $subscription_id = (int) $_POST['subscription_id'];

        $sql = "UPDATE Subscriptions
                SET status = 'Cancelled'
                WHERE subscription_id = ?
                AND user_id = ?
                AND status = 'Active'";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $subscription_id, $user_id);
        $stmt->execute();

        $message = $stmt->affected_rows > 0
            ? "Subscription cancelled successfully."
            : "Subscription could not be cancelled.";

        $stmt->close();
    }
}

// Get user's subscriptions
$subscriptions = [];

if ($user_id) {
    $sql = "SELECT * FROM Subscriptions
            WHERE user_id = ?
            ORDER BY subscription_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $subscriptions = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NutriSmart - Subscriptions</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f8f3;
            margin: 0;
            padding: 30px;
            color: #333;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        h1, h2 {
            color: #536b45;
        }

        .plans {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            flex: 1;
            min-width: 220px;
            box-shadow: 0 2px 8px #00000012;
        }

        button {
            background: #718957;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background: #536b45;
        }

        .cancel {
            background: #c66b50;
        }

        .message {
            padding: 12px;
            background: #e8f0df;
            border-radius: 6px;
            margin: 15px 0;
        }

        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #718957;
            color: white;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>NutriSmart Subscriptions</h1>
    <p>Choose the meal subscription plan that suits you.</p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="plans">

        <div class="card">
            <h2>Weekly Plan</h2>
            <p>Enjoy your healthy meals for one week.</p>

            <form method="POST">
                <input type="hidden" name="plan_type" value="Weekly">
                <button type="submit" name="subscribe">
                    Subscribe Weekly
                </button>
            </form>
        </div>

        <div class="card">
            <h2>Monthly Plan</h2>
            <p>Enjoy your healthy meals for one month.</p>

            <form method="POST">
                <input type="hidden" name="plan_type" value="Monthly">
                <button type="submit" name="subscribe">
                    Subscribe Monthly
                </button>
            </form>
        </div>

    </div>

    <h2>My Subscriptions</h2>

    <?php if (!$user_id): ?>

        <p>Please log in to manage your subscriptions.</p>

    <?php elseif (count($subscriptions) > 0): ?>

        <table>
            <tr>
                <th>Plan</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php foreach ($subscriptions as $sub): ?>
                <tr>
                    <td><?= htmlspecialchars($sub['plan_type']) ?></td>
                    <td><?= htmlspecialchars($sub['start_date']) ?></td>
                    <td><?= htmlspecialchars($sub['end_date']) ?></td>
                    <td><?= htmlspecialchars($sub['status']) ?></td>
                    <td>
                        <?php if ($sub['status'] === 'Active'): ?>
                            <form method="POST">
                                <input type="hidden"
                                       name="subscription_id"
                                       value="<?= $sub['subscription_id'] ?>">

                                <button class="cancel"
                                        type="submit"
                                        name="cancel">
                                    Cancel
                                </button>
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

</div>

</body>
</html>
