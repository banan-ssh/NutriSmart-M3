
<?php
session_start();
require_once "db.php";

$user_id = $_SESSION['user_id'] ?? null;
$message = "";

// Get available meals
$meals = [];

$sql = "SELECT * FROM Meals";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $meals[] = $row;
}

// Place order
if (isset($_POST['place_order'])) {

    if (!$user_id) {
        $message = "Please log in first.";
    } else {

        $address = trim($_POST['delivery_address']);
        $total = 0;
        $selected_items = [];

        if ($address == "") {
            $message = "Please enter your delivery address.";
        } else {

            foreach ($meals as $meal) {

                $meal_id = $meal['meal_id'];
                $quantity = (int) ($_POST['quantity'][$meal_id] ?? 0);

                if ($quantity > 0) {

                    $selected_items[] = [
                        'meal_id' => $meal_id,
                        'quantity' => $quantity
                    ];

                    $total += $meal['price'] * $quantity;
                }
            }

            if (count($selected_items) == 0) {
                $message = "Please select at least one meal.";
            } else {

                $conn->begin_transaction();

                try {

                    // Save order
                    $sql = "INSERT INTO Orders
                            (user_id, total_amount, status, delivery_address)
                            VALUES (?, ?, 'Pending', ?)";

                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ids", $user_id, $total, $address);
                    $stmt->execute();

                    $order_id = $conn->insert_id;
                    $stmt->close();

                    // Save order items
                    $sql = "INSERT INTO Order_Items
                            (order_id, meal_id, quantity)
                            VALUES (?, ?, ?)";

                    $stmt = $conn->prepare($sql);

                    foreach ($selected_items as $item) {

                        $meal_id = $item['meal_id'];
                        $quantity = $item['quantity'];

                        $stmt->bind_param("iii", $order_id, $meal_id, $quantity);
                        $stmt->execute();
                    }

                    $stmt->close();

                    $conn->commit();

                    $message = "Order placed successfully! Order number: " . $order_id;

                } catch (Exception $e) {

                    $conn->rollback();
                    $message = "Error placing your order.";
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
    <title>NutriSmart Orders</title>
</head>

<body>

<h1>NutriSmart - Place Your Order</h1>

<p>Choose your healthy meals.</p>

<?php
if ($message != "") {
    echo "<p>" . htmlspecialchars($message) . "</p>";
}
?>

<form method="POST">

    <h2>Available Meals</h2>

    <?php foreach ($meals as $meal): ?>

        <h3><?php echo htmlspecialchars($meal['name']); ?></h3>

        <p><?php echo htmlspecialchars($meal['description'] ?? ''); ?></p>

        <p>Price: <?php echo number_format($meal['price'], 2); ?></p>

        <label>Quantity:</label>

        <input type="number"
               name="quantity[<?php echo $meal['meal_id']; ?>]"
               min="0"
               value="0">

        <hr>

    <?php endforeach; ?>

    <h2>Delivery Information</h2>

    <label>Delivery Address:</label>

    <textarea name="delivery_address" required></textarea>

    <br><br>

    <button type="submit" name="place_order">Place Order</button>

</form>

</body>
</html>
