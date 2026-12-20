<?php
session_start();
require 'db.php';

$meal_id = (int)($_GET['meal_id'] ?? $_POST['meal_id'] ?? 1);
$stmt = $conn->prepare("SELECT m.*, n.calories, n.protein, n.carbs, n.fats
                        FROM Meals m
                        LEFT JOIN Nutritional_Info n ON m.meal_id = n.meal_id
                        WHERE m.meal_id = ?");
$stmt->bind_param("i", $meal_id);
$stmt->execute();
$meal = $stmt->get_result()->fetch_assoc();
if (!$meal) { die('Meal not found'); }

$addons = [
    'Extra Chicken' => ['price' => 2.00, 'cal' => 165, 'pro' => 31,  'carb' => 0,  'fat' => 3.5],
    'Avocado'       => ['price' => 1.25, 'cal' => 120, 'pro' => 1.5, 'carb' => 6,  'fat' => 10.5],
    'Broccoli'      => ['price' => 0.75, 'cal' => 55,  'pro' => 4,   'carb' => 10, 'fat' => 0.5],
];

$basePrice = (float)($meal['price'] ?? 0);
$baseCal   = (int)($meal['calories'] ?? 0);
$basePro   = (float)($meal['protein'] ?? 0);
$baseCarb  = (float)($meal['carbs'] ?? 0);
$baseFat   = (float)($meal['fats'] ?? 0);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    $chosen = is_array($_POST['addons'] ?? null) ? $_POST['addons'] : [];

    $price = $basePrice;
    $cal   = $baseCal;
    $pro   = $basePro;
    $carb  = $baseCarb;
    $fat   = $baseFat;
    $validAddons = [];

    foreach ($chosen as $name) {
        if (isset($addons[$name])) {
            $validAddons[] = $name;
            $price += $addons[$name]['price'];
            $cal   += $addons[$name]['cal'];
            $pro   += $addons[$name]['pro'];
            $carb  += $addons[$name]['carb'];
            $fat   += $addons[$name]['fat'];
        }
    }

    $_SESSION['cart'][] = [
        'meal_id'    => $meal_id,
        'name'       => $meal['name'],
        'qty'        => $qty,
        'addons'     => $validAddons,
        'unit_price' => round($price, 2),
        'subtotal'   => round($price * $qty, 2),
        'calories'   => $cal * $qty,
        'protein'    => round($pro * $qty, 1),
        'carbs'      => round($carb * $qty, 1),
        'fats'       => round($fat * $qty, 1),
    ];
    $msg = 'Added';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customize Meal</title>
</head>
<body>
    <a href="menu.php">Back</a>
    <h2><?= htmlspecialchars($meal['name']) ?></h2>
    <?php if ($msg): ?><p><?= htmlspecialchars($msg) ?></p><?php endif; ?>

    <form method="POST">
        <input type="hidden" name="meal_id" value="<?= $meal_id ?>">
        <?php foreach ($addons as $name => $a): ?>
            <label style="display:block;">
                <input type="checkbox" class="addon" name="addons[]" value="<?= htmlspecialchars($name) ?>"
                       data-price="<?= $a['price'] ?>" data-cal="<?= $a['cal'] ?>"
                       data-pro="<?= $a['pro'] ?>" data-carb="<?= $a['carb'] ?>" data-fat="<?= $a['fat'] ?>">
                <?= htmlspecialchars($name) ?> (+<?= number_format((float)$a['price'], 2) ?> JOD)
            </label>
        <?php endforeach; ?>
        <br>
        <input type="number" id="qty" name="qty" value="1" min="1">

        <p>
            <span id="price"><?= number_format($basePrice, 2) ?></span> JOD |
            <span id="cal"><?= $baseCal ?></span> |
            <span id="pro"><?= $basePro ?></span> |
            <span id="carb"><?= $baseCarb ?></span> |
            <span id="fat"><?= $baseFat ?></span>
        </p>
        <button type="submit">Add to Order</button>
    </form>

    <script>
        const basePrice = <?= $basePrice ?>;
        const baseCal   = <?= $baseCal ?>;
        const basePro   = <?= $basePro ?>;
        const baseCarb  = <?= $baseCarb ?>;
        const baseFat   = <?= $baseFat ?>;

        function calc() {
            let p = basePrice, c = baseCal, pr = basePro, cb = baseCarb, f = baseFat;
            const q = Math.max(1, parseInt(document.getElementById('qty').value || 1, 10));
            document.querySelectorAll('.addon:checked').forEach(x => {
                p += +x.dataset.price; c += +x.dataset.cal; pr += +x.dataset.pro; cb += +x.dataset.carb; f += +x.dataset.fat;
            });
            document.getElementById('price').textContent = (p * q).toFixed(2);
            document.getElementById('cal').textContent   = c * q;
            document.getElementById('pro').textContent   = (pr * q).toFixed(1);
            document.getElementById('carb').textContent  = (cb * q).toFixed(1);
            document.getElementById('fat').textContent   = (f * q).toFixed(1);
        }
        document.querySelectorAll('.addon, #qty').forEach(el => {
            el.addEventListener('input', calc);
            el.addEventListener('change', calc);
        });
    </script>
</body>
</html>
