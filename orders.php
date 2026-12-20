
<?php
session_start();
require_once "db.php";

$message = "";

// Get logged-in user's ID
$user_id = $_SESSION['user_id'] ?? null;

// Get available meals
$meals = [];
$result = $conn->query("SELECT meal_id, name, description, price
                       FROM Meals
                       ORDER BY meal_id");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $meals[] = $row;
    }
}

// Process order
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['place_order'])) {

    if (!$user_id) {
        $message = "Please log in before placing an order.";
    } else {

        $address = trim($_POST['delivery_address'] ?? '');
        $quantities = $_POST['quantity'] ?? [];

        if ($address === "") {
            $message = "Please enter your delivery address.";
        } else {

            $selected_items = [];
            $total_amount = 0;

            foreach ($meals as $meal) {
                $meal_id = (int)$meal['meal_id'];
                $quantity = (int)($quantities[$meal_id] ?? 0);

                if ($quantity > 0) {
                    $selected_items[] = [
                        'meal_id' => $meal_id,
                        'quantity' => $quantity
                    ];

                    $total_amount += (float)$meal['price'] * $quantity;
                }
            }

            if (count($selected_items) === 0) {
                $message = "Please select at least one meal.";
            } else {

                try {
                    $conn->begin_transaction();

                    // Save the main order
                    $sql = "INSERT INTO Orders
                            (user_id, total_amount, status, delivery_address)
                            VALUES (?, ?, 'Pending', ?)";

                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ids", $user_id, $total_amount, $address);
                    $stmt->execute();

                    $order_id = $conn->insert_id;
                    $stmt->close();

                    // Save each meal in Order_Items
                    $sql = "INSERT INTO Order_Items
                            (order_id, meal_id, quantity)
                            VALUES (?, ?, ?)";

                    $stmt = $conn->prepare($sql);

                    foreach ($selected_items as $item) {
                        $meal_id = $item['meal_id'];
                        $quantity = $item['quantity'];

                        $stmt->bind_param(
                            "iii",
                            $order_id,
                            $meal_id,
                            $quantity
                        );

                        $stmt->execute();
                    }

                    $stmt->close();

                    $conn->commit();

                    $message = "Your order was placed successfully! Order number: " . $order_id;

                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Something went wrong while placing your order.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>NutriSmart - Orders</title>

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

.meal {
    background: white;
    padding: 18px;
    margin: 15px 0;
    border-radius: 10px;
    box-shadow: 0 2px 8px #00000012;
}

.meal h3 {
    color: #536b45;
}

input[type="number"], textarea {
    padding: 9px;
    border: 1px solid #ccc;
    border-radius: 6px;
}

textarea {
    width: 100%;
    box-sizing: border-box;
    margin: 10px 0;
}

button {
    background: #718957;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #536b45;
}

.message {
    padding: 12px;
    background: #e8f0df;
    border-radius: 6px;
    margin: 15px 0;
}
</style>
</head>

<body>
<div class="container">

<h1>NutriSmart - Place Your Order</h1>
<p>Choose your healthy meals and enter your delivery address.</p>

<?php if ($message !== ""): ?>
    <div class="message">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php if (count($meals) > 0): ?>

<form method="POST">

    <h2>Available Meals</h2>

    <?php foreach ($meals as $meal): ?>
        <div class="meal">

            <h3><?= htmlspecialchars($meal['name']) ?></h3>

            <p><?= htmlspecialchars($meal['description'] ?? '') ?></p>

            <p>
                Price:
                <?= number_format((float)$meal['price'], 2) ?>
            </p>

            <label>
                Quantity:
                <input
                    type="number"
                    name="quantity[<?= (int)$meal['meal_id'] ?>]"
                    min="0"
                    value="0"
                >
            </label>

        </div>
    <?php endforeach; ?>

    <h2>Delivery Information</h2>

    <label>Delivery Address:</label>

    <textarea
        name="delivery_address"
        rows="3"
        required
        placeholder="Enter your delivery address"
    ></textarea>

    <button type="submit" name="place_order">
        Place Order
    </button>

</form>

<?php else: ?>

    <p>No meals are currently available.</p>

<?php endif; ?>

</div>
</body>
</html>
