<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$orderPlaced = false;

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['place_order'])
    && !empty($_SESSION['cart'])
) {
    $orderPlaced = true;
    $_SESSION['cart'] = [];
}

$cartItems = $_SESSION['cart'] ?? [];
$cartHasItems = !empty($cartItems);
$cartTotal = 0;

include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | A&M Cafe Shop</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<main class="checkout-page">
    <div class="checkout-shell">
        <header class="checkout-hero">
            <div>
                <p class="checkout-kicker">Secure Checkout</p>
                <h1>Complete Your Order</h1>
                <?php if ($cartHasItems): ?>
                    <p class="checkout-subtitle">Review your items, select payment, and place your order in one step.</p>
                <?php else: ?>
                    <p class="checkout-subtitle">Your cart is currently empty. Add coffee products to continue.</p>
                <?php endif; ?>
            </div>
            <div class="checkout-stepper" aria-hidden="true">
                <span class="step done">1. Cart</span>
                <span class="step active">2. Checkout</span>
            </div>
        </header>

        <?php if ($orderPlaced): ?>
            <div class="checkout-success" role="status">
                <div class="success-icon"><i class="fa-solid fa-check"></i></div>
                <div class="success-copy">
                    <h2>Order Placed Successfully</h2>
                    <p>Your order is confirmed and we are preparing it now.</p>
                </div>
                <div class="success-actions">
                    <a class="success-btn" href="products.php">Continue Shopping</a>
                    <a class="success-link" href="profile.php">Go to Profile</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($cartHasItems): ?>
            <div class="checkout-layout">
                <section class="checkout-items-panel">
                    <div class="panel-header">
                        <h2><i class="fas fa-bag-shopping"></i> Order Items</h2>
                        <span class="panel-badge"><?php echo count($cartItems); ?> item<?php echo count($cartItems) > 1 ? 's' : ''; ?></span>
                    </div>

                    <div class="checkout-item-list">
                        <?php foreach ($cartItems as $item): ?>
                            <?php $lineTotal = $item['price'] * $item['quantity']; $cartTotal += $lineTotal; ?>
                            <article class="checkout-item-card">
                                <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="checkout-item-image">
                                <div class="checkout-item-info">
                                    <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                    <p class="item-meta">₱<?php echo number_format($item['price'], 2); ?> each</p>
                                    <div class="item-row">
                                        <span>Qty: <?php echo (int)$item['quantity']; ?></span>
                                        <strong>₱<?php echo number_format($lineTotal, 2); ?></strong>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <aside class="checkout-summary-panel">
                    <form class="checkout-payment-form" action="checkout.php" method="post">
                        <div class="panel-header">
                            <h2><i class="fas fa-receipt"></i> Order Summary</h2>
                            <span class="panel-badge">Step 2/2</span>
                        </div>

                        <div class="checkout-totals">
                            <div class="totals-row">
                                <span>Items Total</span>
                                <span>₱<?php echo number_format($cartTotal, 2); ?></span>
                            </div>
                            <div class="totals-row">
                                <span>Shipping</span>
                                <span class="free">Free</span>
                            </div>
                            <div class="totals-row grand-total">
                                <span>Grand Total</span>
                                <span>₱<?php echo number_format($cartTotal, 2); ?></span>
                            </div>
                        </div>

                        <button class="checkout-place-order" type="submit" name="place_order" value="1">
                            <i class="fas fa-lock"></i>
                            Place Order Securely
                        </button>
                    </form>
                </aside>
            </div>
        <?php else: ?>
            <section class="checkout-empty-state">
                <div class="empty-icon"><i class="fas fa-mug-hot"></i></div>
                <h2>No items to checkout</h2>
                <p>Add products to your cart first, then come back here to complete your order.</p>
                <a class="checkout-back-products" href="products.php">Back to Products</a>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
