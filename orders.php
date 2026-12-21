<?php
session_start();
require_once "db.php";

$user_id = $_SESSION['user_id'] ?? null;
$role    = $_SESSION['role'] ?? '';
$message = "";

if (isset($_POST['clear_cart'])) {
    unset($_SESSION['cart']);
    header("Location: orders.php");
    exit();
}

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart)) {
    $cart = [];
}
$has_cart = count($cart) > 0;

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
        $items_to_insert = [];

        if ($address === "") {
            $message = "Please enter your delivery address.";
        } else {
            if ($has_cart) {
                // سلة مخصّصة فقط: تجاهل الكميات اليدوية بالكامل
                foreach ($cart as $c) {
                    $m_id = (int) ($c['meal_id'] ?? 0);
                    $qty  = max(1, (int) ($c['qty'] ?? 1));
                    $addons_arr = is_array($c['addons'] ?? null) ? $c['addons'] : [];
                    $custom_text = count($addons_arr) > 0 ? implode(', ', $addons_arr) : null;

                    $line_total = isset($c['subtotal'])
                        ? (float) $c['subtotal']
                        : ((float) ($c['unit_price'] ?? 0)) * $qty;

                    if ($m_id > 0) {
                        $items_to_insert[] = [
                            'meal_id'        => $m_id,
                            'quantity'       => $qty,
                            'customizations' => $custom_text,
                            'line_total'     => $line_total,
                        ];
                        $total += $line_total;
                    }
                }
            } else {
                // طلبات يدوية عادية فقط عند خلو السلة
                foreach ($meals as $meal) {
                    $meal_id  = (int) $meal['meal_id'];
                    $quantity = (int) ($_POST['quantity'][$meal_id] ?? 0);

                    if ($quantity > 0) {
                        $line_total = (float) $meal['price'] * $quantity;
                        $items_to_insert[] = [
                            'meal_id'        => $meal_id,
                            'quantity'       => $quantity,
                            'customizations' => null,
                            'line_total'     => $line_total,
                        ];
                        $total += $line_total;
                    }
                }
            }

            if (count($items_to_insert) === 0) {
                $message = "Please select at least one meal or add a customized meal.";
            } else {
                $safe_address = mysqli_real_escape_string($conn, $address);
                $total_val    = round($total, 2);

                mysqli_begin_transaction($conn);

                $order_sql = "INSERT INTO Orders (user_id, total_amount, status, delivery_address)
                              VALUES ($uid, $total_val, 'Pending', '$safe_address')";
                $ok_order = mysqli_query($conn, $order_sql);
                $order_id = (int) mysqli_insert_id($conn);

                $ok_items = $ok_order && $order_id > 0;
                if ($ok_items) {
                    foreach ($items_to_insert as $item) {
                        $m_id = (int) $item['meal_id'];
                        $qty  = (int) $item['quantity'];

                        if ($item['customizations'] !== null && $item['customizations'] !== '') {
                            $safe_custom = mysqli_real_escape_string($conn, $item['customizations']);
                            $item_sql = "INSERT INTO Order_Items (order_id, meal_id, quantity, customizations)
                                         VALUES ($order_id, $m_id, $qty, '$safe_custom')";
                        } else {
                            $item_sql = "INSERT INTO Order_Items (order_id, meal_id, quantity, customizations)
                                         VALUES ($order_id, $m_id, $qty, NULL)";
                        }

                        if (!mysqli_query($conn, $item_sql)) {
                            $ok_items = false;
                            break;
                        }
                    }
                }

                if ($ok_items) {
                    mysqli_commit($conn);
                    unset($_SESSION['cart']);
                    $cart = [];
                    $has_cart = false;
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

<p>Choose your healthy meals.</p>

<?php if ($message !== ""): ?>
    <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<?php if ($has_cart): ?>
    <h2>Customized Cart Items</h2>
    <ul>
        <?php foreach ($cart as $c): ?>
            <li>
                <?php echo htmlspecialchars($c['name'] ?? 'Meal', ENT_QUOTES, 'UTF-8'); ?>
                × <?php echo (int) ($c['qty'] ?? 1); ?>
                <?php if (!empty($c['addons']) && is_array($c['addons'])): ?>
                    (Addons: <?php echo htmlspecialchars(implode(', ', $c['addons']), ENT_QUOTES, 'UTF-8'); ?>)
                <?php endif; ?>
                - <?php echo number_format((float) ($c['subtotal'] ?? 0), 2); ?> JOD
            </li>
        <?php endforeach; ?>
    </ul>
    <form method="POST" style="margin-bottom:15px;">
        <button type="submit" name="clear_cart">Clear Cart</button>
    </form>
    <p><strong>Note:</strong> You have customized items in your cart. Manual meal quantities are disabled; clear the cart to order standard meals separately.</p>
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
               value="0"
               <?php echo $has_cart ? 'disabled' : ''; ?>>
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
