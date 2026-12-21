<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? '';

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';
require_role(['Staff', 'Admin']);

$counts = [
    'pending_cnt'   => 0,
    'preparing_cnt' => 0,
    'delivered_cnt' => 0,
    'cancelled_cnt' => 0,
    'total_cnt'     => 0,
];

$counts_sql = "
    SELECT
        COALESCE(SUM(status = 'Pending'), 0) AS pending_cnt,
        COALESCE(SUM(status = 'Preparing'), 0) AS preparing_cnt,
        COALESCE(SUM(status = 'Delivered'), 0) AS delivered_cnt,
        COALESCE(SUM(status = 'Cancelled'), 0) AS cancelled_cnt,
        COUNT(*) AS total_cnt
    FROM Orders
";
$counts_res = mysqli_query($conn, $counts_sql);
if ($counts_res && ($row = mysqli_fetch_assoc($counts_res))) {
    $counts = array_map('intval', $row);
}

$sql = "
    SELECT
        o.order_id,
        o.order_date,
        o.total_amount,
        o.status,
        o.delivery_address,
        u.name AS customer_name,
        COALESCE(items.items_summary, '-') AS items_summary
    FROM Orders AS o
    INNER JOIN Users AS u ON u.user_id = o.user_id
    LEFT JOIN (
        SELECT
            oi.order_id,
            GROUP_CONCAT(
                CONCAT(
                    oi.quantity, ' x ', m.name,
                    CASE
                        WHEN oi.customizations IS NOT NULL AND oi.customizations <> ''
                        THEN CONCAT(' (', oi.customizations, ')')
                        ELSE ''
                    END
                )
                ORDER BY oi.order_item_id
                SEPARATOR ' | '
            ) AS items_summary
        FROM Order_Items AS oi
        LEFT JOIN Meals AS m ON m.meal_id = oi.meal_id
        GROUP BY oi.order_id
    ) AS items ON items.order_id = o.order_id
    ORDER BY
        CASE o.status
            WHEN 'Pending' THEN 1
            WHEN 'Preparing' THEN 2
            WHEN 'Delivered' THEN 3
            WHEN 'Cancelled' THEN 4
            ELSE 5
        END,
        o.order_date DESC
";

$orders = [];
$orders_res = mysqli_query($conn, $sql);
if ($orders_res) {
    while ($row = mysqli_fetch_assoc($orders_res)) {
        $orders[] = $row;
    }
}

$token = csrf_token();
$allowedStatuses = ['Pending', 'Preparing', 'Delivered', 'Cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NutriSmart | Staff Dashboard</title>
</head>
<body>
<header>
    <div><strong>NutriSmart — Staff Dashboard</strong><div>Order management (FR-08)</div></div>
    <div><?= h($_SESSION['name'] ?? 'Staff') ?> | <a href="logout.php">Logout</a></div>
</header>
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

<main>
    <section>
        <div>All orders: <strong><?= $counts['total_cnt'] ?></strong></div>
        <div>Pending: <strong><?= $counts['pending_cnt'] ?></strong></div>
        <div>Preparing: <strong><?= $counts['preparing_cnt'] ?></strong></div>
        <div>Delivered: <strong><?= $counts['delivered_cnt'] ?></strong></div>
        <div>Cancelled: <strong><?= $counts['cancelled_cnt'] ?></strong></div>
    </section>
    <section>
        <h2>Customer orders</h2>
        <?php if (isset($_GET['updated'])): ?>
            <p>Order status updated successfully.</p>
        <?php elseif (isset($_GET['error'])): ?>
            <p>Could not update the order. Please check the submitted information.</p>
        <?php endif; ?>
        <?php if (!$orders): ?>
            <p>There are no orders yet.</p>
        <?php else: ?>
        <table border="1">
            <thead>
                <tr>
                    <th>Order</th><th>Customer</th><th>Meals / customizations</th>
                    <th>Delivery address</th><th>Total</th><th>Status</th><th>Update</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td>#<?= (int) $order['order_id'] ?><br><small><?= h($order['order_date']) ?></small></td>
                    <td><?= h($order['customer_name']) ?></td>
                    <td><?= h($order['items_summary']) ?></td>
                    <td><?= h($order['delivery_address']) ?></td>
                    <td><?= number_format((float) $order['total_amount'], 2) ?> JOD</td>
                    <td><?= h($order['status']) ?></td>
                    <td>
                        <form method="post" action="update_order_status.php">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                            <select name="status">
                                <?php foreach ($allowedStatuses as $status): ?>
                                    <option value="<?= h($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>>
                                        <?= h($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
