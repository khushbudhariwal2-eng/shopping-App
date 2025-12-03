<?php
// index.php - list categories & products, handle add-to-cart
session_start();
require_once 'config.php';

// init cart in session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // product_id => qty
}

// handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $product_id = intval($_POST['product_id']);
    $qty = max(1, intval($_POST['qty'] ?? 1));
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $qty;
    } else {
        $_SESSION['cart'][$product_id] = $qty;
    }
    header("Location: index.php");
    exit;
}

// fetch categories
$cats = [];
$res = $mysqli->query("SELECT id, name FROM categories ORDER BY name");
while ($r = $res->fetch_assoc()) $cats[] = $r;

// selected category
$selected_cat = isset($_GET['cat']) ? intval($_GET['cat']) : 0;

// fetch products
$products = [];
if ($selected_cat > 0) {
    $stmt = $mysqli->prepare("SELECT id, name, description, price FROM products WHERE category_id = ? ORDER BY name");
    $stmt->bind_param("i", $selected_cat);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($p = $result->fetch_assoc()) $products[] = $p;
    $stmt->close();
} else {
    $res = $mysqli->query("SELECT id, name, description, price FROM products ORDER BY name");
    while ($p = $res->fetch_assoc()) $products[] = $p;
}

// Fetch cart details for display
$cart_items = [];
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $mysqli->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $pid = $row['id'];
        $qty = $_SESSION['cart'][$pid];
        $row['qty'] = $qty;
        $row['line_total'] = $row['price'] * $qty;
        $cart_items[] = $row;
    }
    $stmt->close();
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Simple Shopping App</title>
 <style>
    /* General Page */
body {
    margin: 0;
    padding: 0;
    background: #f5f7fa;
    font-family: Arial, sans-serif;
}

.container {
    width: 95%;
    max-width: 1100px;
    margin: auto;
    padding: 20px;
}

/* Header */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
    padding: 15px 20px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    margin-bottom: 20px;
}

.header h1 {
    margin: 0;
    color: #333;
}

/* Buttons */
.btn {
    padding: 10px 16px;
    border-radius: 6px;
    text-decoration: none;
    color: white;
    display: inline-block;
}

.btn-primary {
    background: #007bff;
}

.btn-primary:hover {
    background: #0064d0;
}

.btn-secondary {
    background: #6c757d;
}

.btn-secondary:hover {
    background: #555f66;
}

/* Categories */
.categories {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.cat-btn {
    padding: 10px 14px;
    background: white;
    border-radius: 6px;
    border: 1px solid #ccc;
    color: #333;
    text-decoration: none;
}

.cat-btn.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.cat-btn:hover {
    background: #007bff;
    color: white;
}

/* Product Grid */
.products {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 20px;
}

/* Product Card */
.product {
    background: white;
    padding: 15px;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    transition: 0.2s;
}

.product:hover {
    transform: translateY(-3px);
}

/* Product Image */
.product img {
    width: 100%;
    height: 180px;
    object-fit: cover;
    border-radius: 10px;
    margin-bottom: 10px;
}

/* Price */
.price {
    font-size: 18px;
    font-weight: bold;
    color: #007bff;
    margin-top: 8px;
}

/* Cart Section */
.cart {
    margin-top: 35px;
    padding: 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}

/* Cart Items */
.cart-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.cart-item:last-child {
    border-bottom: none;
}

.small {
    font-size: 13px;
    color: #666;
}

 </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>🛒 Simple Shopping App</h1>
      <div>
        <a href="checkout.php" class="btn btn-secondary">Go to Checkout (<?php echo array_sum($_SESSION['cart']); ?> items)</a>
      </div>
    </div>

    <div class="categories">
      <a href="index.php" class="cat-btn <?php echo $selected_cat==0 ? 'active' : ''; ?>">All</a>
      <?php foreach ($cats as $c): ?>
        <a href="index.php?cat=<?php echo $c['id']; ?>" class="cat-btn <?php echo $selected_cat==$c['id'] ? 'active' : ''; ?>"><?php echo htmlspecialchars($c['name']); ?></a>
      <?php endforeach; ?>
    </div>

    <div class="products">
      <?php foreach ($products as $p): ?>
        <div class="product">
          <h3><?php echo htmlspecialchars($p['name']); ?></h3>
          <p class="small"><?php echo htmlspecialchars($p['description']); ?></p>
          <div class="price">₹<?php echo number_format($p['price'],2); ?></div>
          <div class="actions">
            <form method="post" style="display:flex; gap:8px; align-items:center;">
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
              <input type="number" name="qty" value="1" min="1" style="width:70px; padding:6px;">
              <button class="btn btn-primary" type="submit">Add to Cart</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="cart">
      <h2>🧾 Cart</h2>
      <?php if (empty($cart_items)): ?>
        <p class="small">Your cart is empty.</p>
      <?php else: 
        $total = 0;
        foreach ($cart_items as $ci) { $total += $ci['line_total']; ?>
        <div class="cart-item">
          <div>
            <strong><?php echo htmlspecialchars($ci['name']); ?></strong>
            <div class="small">Qty: <?php echo $ci['qty']; ?> × ₹<?php echo number_format($ci['price'],2); ?></div>
          </div>
          <div class="cart-right">
            ₹<?php echo number_format($ci['line_total'],2); ?>
          </div>
        </div>
      <?php } ?>
      <div style="display:flex; justify-content:space-between; padding-top:10px;">
        <strong>Total</strong>
        <strong>₹<?php echo number_format($total,2); ?></strong>
      </div>
      <div style="margin-top:12px;">
        <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
        <a href="cart.php?action=clear" class="btn btn-secondary" style="margin-left:8px;">Clear Cart</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
