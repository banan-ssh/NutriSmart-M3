<?php
session_start();
require_once "db.php";

$user_id = $_SESSION['user_id'] ?? null;
$message = "";

$meals = [];
$sql = "SELECT * FROM Meals ORDER BY meal_id ASC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $meals[] = $row;
    }
}

if (isset($_POST['place_order'])) {
    if (!$user_id) {
        $message = "Please log in first.";
    } else {
        $uid = (int) $user_id;
        $address = trim($_POST['delivery_address'] ?? '');
        $total = 0.0;
        $selected_items = [];

        if ($address === "") {
            $message = "Please enter your delivery address.";
        } else {
            foreach ($meals as $meal) {
                $meal_id = (int) $meal['meal_id'];
                $quantity = (int) ($_POST['quantity'][$meal_id] ?? 0);

                if ($quantity > 0) {
                    $selected_items[] = [
                        'meal_id' => $meal_id,
                        'quantity' => $quantity
                    ];
                    $total += (float) $meal['price'] * $quantity;
                }
            }

            if (count($selected_items) === 0) {
                $message = "Please select at least one meal.";
            } else {
                $safe_address = mysqli_real_escape_string($conn, $address);
                $total_val = round($total, 2);

                mysqli_begin_transaction($conn);

                $order_sql = "INSERT INTO Orders (user_id, total_amount, status, delivery_address)
                              VALUES ($uid, $total_val, 'Pending', '$safe_address')";
                $ok_order = mysqli_query($conn, $order_sql);
                $order_id = (int) mysqli_insert_id($conn);

                $ok_items = $ok_order && $order_id > 0;
                if ($ok_items) {
                    foreach ($selected_items as $item) {
                        $m_id = (int) $item['meal_id'];
                        $qty = (int) $item['quantity'];
                        $item_sql = "INSERT INTO Order_Items (order_id, meal_id, quantity)
                                     VALUES ($order_id, $m_id, $qty)";
                        if (!mysqli_query($conn, $item_sql)) {
                            $ok_items = false;
                            break;
                        }
                    }
                }

                if ($ok_items) {
                    mysqli_commit($conn);
                    $message = "Order placed successfully! Order number: " . $order_id;
                } else {
                    mysqli_rollback($conn);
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

<?php if ($message !== ""): ?>
    <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<form method="POST">
    <h2>Available Meals</h2>
    <?php foreach ($meals as $meal): ?>
        <h3><?php echo htmlspecialchars($meal['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
        <p><?php echo htmlspecialchars($meal['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        <p>Price: <?php echo number_format((float) $meal['price'], 2); ?></p>
        <label>Quantity:</label>
        <input type="number"
               name="quantity[<?php echo (int) $meal['meal_id']; ?>]"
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
