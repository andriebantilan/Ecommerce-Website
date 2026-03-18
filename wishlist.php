<?php
session_start();

// Security: Check if user is logged in
if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// CSRF Protection: Generate token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize variables
$errors = [];
$successMessage = '';

// Initialize wishlist if not exists
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Handle remove from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_from_wishlist'])) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security error: Invalid request token.";
    } else {
        $id = (int)($_POST['product_id'] ?? 0);

        if ($id > 0) {
            // Find and remove the item
            $found = false;
            foreach ($_SESSION['wishlist'] as $key => $item) {
                if (isset($item['id']) && $item['id'] == $id) {
                    unset($_SESSION['wishlist'][$key]);
                    $found = true;
                    break;
                }
            }

            if ($found) {
                // Reindex array
                $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
                $successMessage = 'Item removed from wishlist successfully!';
            } else {
                $errors[] = "Item not found in wishlist.";
            }
        } else {
            $errors[] = "Invalid product ID.";
        }
    }
}

// Handle add to cart from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart_from_wishlist'])) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security error: Invalid request token.";
    } else {
        $productId = (int)($_POST['product_id'] ?? 0);
        $productName = sanitizeInput($_POST['product_name'] ?? '');
        $productPrice = (float)($_POST['product_price'] ?? 0);
        $productImage = sanitizeInput($_POST['product_image'] ?? '');

        if ($productId > 0 && !empty($productName) && $productPrice > 0) {
            // Initialize cart if not exists
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            // Check if item already in cart
            $itemExists = false;
            foreach ($_SESSION['cart'] as &$cartItem) {
                if ($cartItem['id'] == $productId) {
                    $cartItem['quantity'] += 1;
                    $itemExists = true;
                    break;
                }
            }

            if (!$itemExists) {
                $_SESSION['cart'][] = [
                    'id' => $productId,
                    'name' => $productName,
                    'price' => $productPrice,
                    'image' => $productImage,
                    'quantity' => 1
                ];
            }

            $successMessage = 'Item added to cart successfully!';
        } else {
            $errors[] = "Invalid product information.";
        }
    }
}

// Input sanitization function
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites | A&M Cafe Shop</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/webp" href="images/favicon.webp">
</head>
<body>

<main class="wishlist-page">
    <div class="wishlist-container">
        <div class="wishlist-header">
            <div class="header-content">
                <div class="coffee-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="header-text">
                    <h1>My Favorite Coffees</h1>
                    <p>Your saved coffee selections</p>
                </div>
            </div>
        </div>
        
        <?php if ($successMessage): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (empty($_SESSION['wishlist'])): ?>
            <div class="empty-wishlist">
                <div class="empty-icon">
                    <i class="fas fa-heart-broken"></i>
                </div>
                <h3>No favorites yet</h3>
                <p>Start exploring our coffee selection and save your favorites!</p>
                <a href="products.php" class="btn-browse-coffee">
                    <i class="fas fa-coffee"></i> Browse Coffees
                </a>
            </div>
        <?php else: ?>
            <div class="wishlist-stats">
                <div class="stat-item">
                    <span class="stat-number"><?php echo count($_SESSION['wishlist']); ?></span>
                    <span class="stat-label">Saved Coffees</span>
                </div>
            </div>
            
            <div class="wishlist-grid">
                <?php foreach ($_SESSION['wishlist'] as $product): ?>
                    <div class="wishlist-item">
                        <div class="item-image">
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <div class="item-overlay">
                                <span class="favorite-badge">
                                    <i class="fas fa-heart"></i>
                                </span>
                            </div>
                        </div>
                        <div class="wishlist-item-info">
                            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                            <p class="wishlist-price">₱<?php echo number_format($product['price'], 2); ?></p>
                            <div class="wishlist-actions">
                                <form method="post" action="products.php" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
                                    <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>">
                                    <input type="hidden" name="product_price" value="<?php echo htmlspecialchars($product['price']); ?>">
                                    <input type="hidden" name="product_image" value="<?php echo htmlspecialchars($product['image']); ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn-add-to-cart">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </form>
                                <form method="post" action="wishlist.php" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
                                    <button type="submit" name="remove_from_wishlist" class="btn-remove">
                                        <i class="fas fa-trash-alt"></i> Remove
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>

<script>
// Auto-hide messages after 5 seconds
setTimeout(function() {
    const messages = document.querySelectorAll('.success-message, .error-message');
    messages.forEach(msg => {
        msg.style.transition = 'opacity 0.5s ease';
        msg.style.opacity = '0';
        setTimeout(() => msg.remove(), 500);
    });
}, 5000);
</script>

</body>
</html>

</body>
</html>
