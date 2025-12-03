<?php
session_start();
require_once 'config.php';

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    // redirect back with simple message - but for simplicity we show a note
    $empty = true;
} else {
    $empty = false;
    // fetch cart product details
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $mysqli->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    $cart_items = [];
    $total = 0;
    while ($row = $result->fetch_assoc()) {
        $pid = $row['id'];
        $qty = $cart[$pid];
        $row['qty'] = $qty;
        $row['line_total'] = $row['price'] * $qty;
        $cart_items[] = $row;
        $total += $row['line_total'];
    }
    $stmt->close();
}

// Handle form submission
$errors = [];
$successOrderId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$empty) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || $email === '' || $address === '') {
        $errors[] = "Name, email and address are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    } else {
        // Begin transaction
        $mysqli->begin_transaction();
        try {
            // calculate total again from DB to be safe
            $ids = array_keys($cart);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $types = str_repeat('i', count($ids));
            $stmt = $mysqli->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
            $stmt->bind_param($types, ...$ids);
            $stmt->execute();
            $res = $stmt->get_result();
            $calc_total = 0;
            $prod_map = [];
            while ($r = $res->fetch_assoc()) {
                $prod_map[$r['id']] = $r;
                $calc_total += $r['price'] * $cart[$r['id']];
            }
            $stmt->close();

            // insert order
            $stmt = $mysqli->prepare("INSERT INTO orders (customer_name, customer_email, customer_phone, shipping_address, total_amount) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssd", $name, $email, $phone, $address, $calc_total);
            $stmt->execute();
            $order_id = $stmt->insert_id;
            $stmt->close();

            // insert order items
            $stmt = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, product_name, unit_price, qty, line_total) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($cart as $pid => $qty) {
                $p = $prod_map[$pid];
                $line_total = $p['price'] * $qty;
                $stmt->bind_param("iisdid", $order_id, $pid, $p['name'], $p['price'], $qty, $line_total);
                $stmt->execute();
            }
            $stmt->close();

            $mysqli->commit();
            // clear cart
            $_SESSION['cart'] = [];
            $successOrderId = $order_id;
        } catch (Exception $e) {
            $mysqli->rollback();
            $errors[] = "Failed to place order: " . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Checkout - Simple Shopping App</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Checkout</h1>
      <div>
        <a href="index.php" class="btn btn-secondary">Back to Shop</a>
      </div>
    </div>

    <?php if ($empty && !$successOrderId): ?>
      <p class="small">Your cart is empty. Add items from the shop.</p>
    <?php endif; ?>

    <?php if ($successOrderId): ?>
      <div class="success">
        Thank you! Your order #<?php echo intval($successOrderId); ?> has been placed successfully.
      </div>
      <p class="small"><a href="index.php">Continue shopping</a></p>
    <?php else: ?>

      <?php if (!empty($errors)): ?>
        <div style="background:#fee2e2; padding:10px; border-radius:6px; color:#b91c1c;">
          <?php foreach ($errors as $err) echo "<div>" . htmlspecialchars($err) . "</div>"; ?>
        </div>
      <?php endif; ?>

      <?php if (!$empty): ?>
        <h2>Order Summary</h2>
        <?php foreach ($cart_items as $ci): ?>
          <div class="cart-item">
            <div>
              <strong><?php echo htmlspecialchars($ci['name']); ?></strong><br>
              <span class="small">Qty: <?php echo $ci['qty']; ?> × ₹<?php echo number_format($ci['price'],2); ?></span>
            </div>
            <div>₹<?php echo number_format($ci['line_total'],2); ?></div>
          </div>
        <?php endforeach; ?>
        <div style="display:flex; justify-content:space-between; padding-top:10px;">
          <strong>Total</strong>
          <strong>₹<?php echo number_format($total,2); ?></strong>
        </div>

        <h2 style="margin-top:16px;">Shipping & Payment</h2>
        <form method="post" class="checkout-form">
          <input type="text" name="name" placeholder="Full Name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
          <input type="email" name="email" placeholder="Email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
          <input type="text" name="phone" placeholder="Phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
          <textarea name="address" placeholder="Shipping address" rows="3" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
          <button class="btn btn-primary" type="submit">Place Order</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body>
</html>
