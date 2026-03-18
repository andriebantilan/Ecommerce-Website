<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle add, increment, decrement, remove in one place
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $id = (int)($_POST['product_id'] ?? 0);
    $action = $_POST['action'] ?? 'add';

    // Debug logging
    error_log("Cart action: $action, Product ID: $id");

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if ($action === 'increment' && isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity'] += 1;
        error_log("Incremented item $id, new quantity: " . $_SESSION['cart'][$id]['quantity']);
    } elseif ($action === 'decrement' && isset($_SESSION['cart'][$id])) {
        $newQty = $_SESSION['cart'][$id]['quantity'] - 1;
        if ($newQty < 1) {
            unset($_SESSION['cart'][$id]);
            error_log("Removed item $id due to quantity 0");
        } else {
            $_SESSION['cart'][$id]['quantity'] = $newQty;
            error_log("Decremented item $id, new quantity: $newQty");
        }
    } elseif ($action === 'remove' && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
        error_log("Removed item $id from cart");
    } elseif ($action === 'remove') {
        error_log("Remove action failed: item $id not found in cart");
    } else {
        // Default add-to-cart submission
        $name = trim($_POST['product_name'] ?? '');
        $price = (float)($_POST['product_price'] ?? 0);
        $image = trim($_POST['product_image'] ?? '');
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));

        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$id] = [
                'id' => $id,
                'name' => $name,
                'price' => $price,
                'image' => $image,
                'quantity' => $quantity,
            ];
        }
        error_log("Added item $id to cart, quantity: $quantity");
    }

    error_log("Cart after action: " . json_encode($_SESSION['cart'] ?? []));
    header('Location: cart.php');
    exit();
}

$cartItems = $_SESSION['cart'] ?? [];
$cartHasItems = !empty($cartItems);
$cartTotal = 0;

// Debug: Show current cart state
if (isset($_GET['debug'])) {
    echo "<pre>Session ID: " . session_id() . "</pre>";
    echo "<pre>Cart contents: " . json_encode($cartItems, JSON_PRETTY_PRINT) . "</pre>";
    echo "<pre>POST data: " . json_encode($_POST, JSON_PRETTY_PRINT) . "</pre>";
}

include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart | Organic Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<main class="cart-page">
    <div class="cart-container">
        <!-- Cart Header -->
        <div class="cart-header">
            <div class="header-content">
                <div class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="header-text">
                    <h1>Your Shopping Cart</h1>
                    <p><?php echo $cartHasItems ? count($cartItems) . ' item' . (count($cartItems) > 1 ? 's' : '') . ' in your cart' : 'Your cart is empty'; ?></p>
                </div>
            </div>
            <?php if ($cartHasItems): ?>
                <div class="cart-actions">
                    <a href="products.php" class="btn-continue-shopping">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$cartHasItems): ?>
            <!-- Empty Cart State -->
            <div class="empty-cart">
                <div class="empty-cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any coffee to your cart yet.</p>
                <div class="empty-cart-actions">
                    <a href="products.php" class="btn-primary">
                        <i class="fas fa-coffee"></i> Browse Our Coffees
                    </a>
                    <a href="products.php" class="btn-secondary">
                        <i class="fas fa-heart"></i> View Favorites
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Cart Content -->
            <div class="cart-content">
                <!-- Cart Items -->
                <div class="cart-items-section">
                    <div class="section-header">
                        <h2><i class="fas fa-shopping-bag"></i> Cart Items</h2>
                        <span class="item-count"><?php echo count($cartItems); ?> item<?php echo count($cartItems) > 1 ? 's' : ''; ?></span>
                    </div>

                    <div class="cart-items">
                <?php foreach ($cartItems as $item): ?>
                    <?php $lineTotal = $item['price'] * $item['quantity']; $cartTotal += $lineTotal; ?>
                    <div class="cart-item" data-item-id="<?php echo $item['id']; ?>">
                        <div class="item-image">
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        </div>

                        <div class="item-details">
                            <div class="item-info">
                                <h3 class="item-name"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="item-price">₱<?php echo number_format($item['price'], 2); ?> each</p>
                            </div>

                            <div class="item-controls">
                                <div class="quantity-controls">
                                    <button type="button" class="qty-btn qty-decrease" data-action="decrement" data-product-id="<?php echo $item['id']; ?>">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <span class="qty-display"><?php echo $item['quantity']; ?></span>
                                    <button type="button" class="qty-btn qty-increase" data-action="increment" data-product-id="<?php echo $item['id']; ?>">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>

                                <div class="item-total">
                                    <span class="total-label">Total:</span>
                                    <span class="total-amount">₱<?php echo number_format($lineTotal, 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="item-actions">
                            <form method="post" action="cart.php" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="btn-remove" title="Remove item" onclick="return confirm('Are you sure you want to remove this item from your cart?')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>

                <!-- Order Summary Sidebar -->
                <div class="cart-sidebar">
                    <div class="order-summary">
                        <div class="summary-header">
                            <h2><i class="fas fa-receipt"></i> Order Summary</h2>
                        </div>

                        <div class="summary-content">
                            <div class="summary-row">
                                <span class="label">Subtotal (<?php echo count($cartItems); ?> item<?php echo count($cartItems) > 1 ? 's' : ''; ?>)</span>
                                <span class="value">₱<?php echo number_format($cartTotal, 2); ?></span>
                            </div>

                            <div class="summary-row">
                                <span class="label">Shipping</span>
                                <span class="value free">Free</span>
                            </div>

                            <div class="summary-divider"></div>

                            <div class="summary-row total">
                                <span class="label">Total</span>
                                <span class="value">₱<?php echo number_format($cartTotal, 2); ?></span>
                            </div>
                        </div>

                        <!-- Payment Method Selection -->
                        <div class="payment-section">
                            <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                            <div class="payment-options">
                                <label class="payment-option active">
                                    <input type="radio" name="payment_method" value="cod" checked>
                                    <div class="payment-content">
                                        <div class="payment-icon">
                                            <i class="fas fa-truck-fast"></i>
                                        </div>
                                        <div class="payment-details">
                                            <span class="payment-title">Cash on Delivery</span>
                                            <span class="payment-description">Pay when your order arrives</span>
                                        </div>
                                    </div>
                                </label>

                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="gcash">
                                    <div class="payment-content">
                                        <div class="payment-icon">
                                            <i class="fas fa-mobile-alt"></i>
                                        </div>
                                        <div class="payment-details">
                                            <span class="payment-title">GCash</span>
                                            <span class="payment-description">Pay instantly with GCash</span>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Checkout Button -->
                        <div class="checkout-section">
                            <form action="checkout.php" method="get" class="checkout-form">
                                <input type="hidden" name="payment_method" value="cod" id="selected_payment">
                                <button type="submit" class="btn-checkout">
                                    <i class="fas fa-lock"></i>
                                    Proceed to Checkout
                                    <span class="checkout-amount">₱<?php echo number_format($cartTotal, 2); ?></span>
                                </button>
                            </form>

                            <div class="checkout-info">
                                <div class="info-item">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Secure checkout</span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-truck"></i>
                                    <span>Free delivery</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>

<!-- Hidden forms for quantity updates -->
<div id="quantity-forms" style="display: none;">
    <form method="post" action="cart.php" class="qty-form" id="increment-form">
        <input type="hidden" name="product_id" value="">
        <input type="hidden" name="action" value="increment">
    </form>
    <form method="post" action="cart.php" class="qty-form" id="decrement-form">
        <input type="hidden" name="product_id" value="">
        <input type="hidden" name="action" value="decrement">
    </form>
    <form method="post" action="cart.php" class="qty-form" id="remove-form">
        <input type="hidden" name="product_id" value="">
        <input type="hidden" name="action" value="remove">
    </form>
</div>

<script>
// Enhanced cart functionality
document.addEventListener('DOMContentLoaded', function() {
    // Quantity controls
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const action = this.dataset.action;
            const productId = this.dataset.productId;
            const form = document.getElementById(action + '-form');

            if (form) {
                form.querySelector('input[name="product_id"]').value = productId;
                form.submit();
            }
        });
    });

    // Remove item functionality
    document.querySelectorAll('.btn-remove').forEach(btn => {
        btn.addEventListener('click', function() {
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                const productId = this.dataset.productId;
                const form = document.getElementById('remove-form');

                if (form) {
                    form.querySelector('input[name="product_id"]').value = productId;
                    form.submit();
                }
            }
        });
    });

    // Payment method selection
    document.querySelectorAll('.payment-option').forEach(option => {
        option.addEventListener('click', function() {
            document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('active'));
            this.classList.add('active');

            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                document.getElementById('selected_payment').value = radio.value;
            }
        });
    });

    // Add loading state to checkout button
    document.querySelector('.btn-checkout')?.addEventListener('click', function() {
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        this.disabled = true;
    });
});
</script>

</body>
</html>
