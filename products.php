<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security: Check if user is logged in for wishlist functionality
$userLoggedIn = isset($_SESSION['user']) && is_array($_SESSION['user']);

// CSRF Protection: Generate token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize variables
$errors = [];
$successMessage = '';
$wishlistMessage = '';
$cartMessage = '';

// Input sanitization function
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Allowed categories
$allowedCategories = ['all', 'hotdrinks', 'colddrinks', 'pastries', 'beans'];
$selectedCategory = 'all';
if (isset($_GET['category']) && in_array($_GET['category'], $allowedCategories, true)) {
    $selectedCategory = $_GET['category'];
}

// Search functionality
$searchQuery = '';
if (isset($_GET['search'])) {
    $searchQuery = sanitizeInput($_GET['search']);
}

// Initialize cart and wishlist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Handle add to wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_wishlist'])) {
    if (!$userLoggedIn) {
        $errors[] = "Please log in to add items to your wishlist.";
    } else {
        // CSRF Protection
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = "Security error: Invalid request token.";
        } else {
            $id = (int)($_POST['product_id'] ?? 0);
            $name = sanitizeInput($_POST['product_name'] ?? '');
            $price = (float)($_POST['product_price'] ?? 0);
            $image = sanitizeInput($_POST['product_image'] ?? '');

            if ($id <= 0 || empty($name)) {
                $errors[] = "Invalid product information.";
            } else {
                $isInWishlist = false;
                foreach ($_SESSION['wishlist'] as $item) {
                    if (isset($item['id']) && $item['id'] == $id) {
                        $isInWishlist = true;
                        break;
                    }
                }

                if (!$isInWishlist) {
                    $_SESSION['wishlist'][] = [
                        'id' => $id,
                        'name' => $name,
                        'price' => $price,
                        'image' => $image,
                    ];
                    $wishlistMessage = $name . ' added to your wishlist!';
                } else {
                    $wishlistMessage = $name . ' is already in your wishlist!';
                }
            }
        }
    }
}

// Handle remove from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_from_wishlist'])) {
    if (!$userLoggedIn) {
        $errors[] = "Please log in to manage your wishlist.";
    } else {
        // CSRF Protection
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errors[] = "Security error: Invalid request token.";
        } else {
            $id = (int)($_POST['product_id'] ?? 0);

            if ($id > 0) {
                $found = false;
                foreach ($_SESSION['wishlist'] as $key => $item) {
                    if (isset($item['id']) && $item['id'] == $id) {
                        unset($_SESSION['wishlist'][$key]);
                        $found = true;
                        break;
                    }
                }

                if ($found) {
                    $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
                    $wishlistMessage = 'Item removed from wishlist!';
                } else {
                    $errors[] = "Item not found in wishlist.";
                }
            } else {
                $errors[] = "Invalid product ID.";
            }
        }
    }
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id']) && !isset($_POST['add_to_wishlist']) && !isset($_POST['remove_from_wishlist'])) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security error: Invalid request token.";
    } else {
        $id = (int)($_POST['product_id'] ?? 0);
        $name = sanitizeInput($_POST['product_name'] ?? '');
        $price = (float)($_POST['product_price'] ?? 0);
        $image = sanitizeInput($_POST['product_image'] ?? '');
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));

        if ($id <= 0 || empty($name) || $price <= 0) {
            $errors[] = "Invalid product information.";
        } else {
            // Check if item already in cart
            $itemExists = false;
            foreach ($_SESSION['cart'] as &$cartItem) {
                if ($cartItem['id'] == $id) {
                    $cartItem['quantity'] += $quantity;
                    $itemExists = true;
                    break;
                }
            }

            if (!$itemExists) {
                $_SESSION['cart'][] = [
                    'id' => $id,
                    'name' => $name,
                    'price' => $price,
                    'image' => $image,
                    'quantity' => $quantity,
                ];
            }

            $isBuyNow = isset($_POST['buy_now']);
            if ($isBuyNow) {
                header('Location: checkout.php');
                exit();
            }

            $cartMessage = $name . ' added to cart successfully!';
        }
    }
}

include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Coffee Menu | A&M Cafe Shop</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/webp" href="images/favicon.webp">
</head>
<body data-initial-category="<?php echo htmlspecialchars($selectedCategory); ?>">

<main class="products-page">
    <!-- Hero Section -->
    <section class="products-hero">
        <div class="hero-content">
            <div class="hero-text">
                <h1><i class="fas fa-coffee"></i> Our Coffee Menu</h1>
                <p>Discover our carefully crafted selection of premium coffees, specialty drinks, and delicious pastries</p>
            </div>
            <div class="hero-stats">
                <div class="stat-item">
                    <span class="stat-number">9</span>
                    <span class="stat-label">Premium Drinks</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">100%</span>
                    <span class="stat-label">Fresh & Quality</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">24/7</span>
                    <span class="stat-label">Available</span>
                </div>
            </div>
        </div>
        <div class="hero-image">
            <img src="images/coffee_logo.jpg" alt="A&M Cafe Coffee" class="hero-coffee-img">
        </div>
    </section>

    <!-- Search and Filter Section -->
    <section class="products-controls">
        <div class="search-section">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input
                    type="text"
                    id="search-input"
                    placeholder="Search for coffees, pastries..."
                    value="<?php echo htmlspecialchars($searchQuery); ?>"
                >
                <button type="button" id="clear-search" class="clear-btn" style="display: none;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <div class="filters-section">
            <div class="filter-group">
                <label><i class="fas fa-filter"></i> Category</label>
                <div class="filter-chips">
                    <button class="filter-chip <?php echo $selectedCategory === 'all' ? 'active' : ''; ?>" data-category="all">
                        <i class="fas fa-th-large"></i> All Items
                    </button>
                    <button class="filter-chip <?php echo $selectedCategory === 'hotdrinks' ? 'active' : ''; ?>" data-category="hotdrinks">
                        <i class="fas fa-mug-hot"></i> Hot Drinks
                    </button>
                    <button class="filter-chip <?php echo $selectedCategory === 'colddrinks' ? 'active' : ''; ?>" data-category="colddrinks">
                        <i class="fas fa-snowflake"></i> Cold Drinks
                    </button>
                    <button class="filter-chip <?php echo $selectedCategory === 'pastries' ? 'active' : ''; ?>" data-category="pastries">
                        <i class="fas fa-birthday-cake"></i> Pastries
                    </button>
                    <button class="filter-chip <?php echo $selectedCategory === 'beans' ? 'active' : ''; ?>" data-category="beans">
                        <i class="fas fa-seedling"></i> Coffee Beans
                    </button>
                </div>
            </div>

            <div class="filter-group">
                <label><i class="fas fa-tags"></i> Price Range</label>
                <select id="filter-price" class="filter-select">
                    <option value="all">All Prices</option>
                    <option value="0-199">₱0 - ₱199</option>
                    <option value="200-399">₱200 - ₱399</option>
                    <option value="400-plus">₱400+</option>
                </select>
            </div>

            <div class="filter-group">
                <label><i class="fas fa-sort"></i> Sort By</label>
                <select id="sort-by" class="filter-select">
                    <option value="featured">Featured</option>
                    <option value="price-asc">Price: Low to High</option>
                    <option value="price-desc">Price: High to Low</option>
                    <option value="name-asc">Name: A to Z</option>
                    <option value="name-desc">Name: Z to A</option>
                </select>
            </div>
        </div>
    </section>

    <!-- Notifications -->
    <div class="notifications-container">
        <?php if ($cartMessage): ?>
            <div class="notification success-notification" role="status">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($cartMessage); ?></span>
                <a href="cart.php" class="notification-link">View Cart</a>
                <button class="notification-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($wishlistMessage): ?>
            <div class="notification wishlist-notification" role="status">
                <i class="fas fa-heart"></i>
                <span><?php echo htmlspecialchars($wishlistMessage); ?></span>
                <?php if ($userLoggedIn): ?>
                    <a href="profile.php?tab=wishlist" class="notification-link">View Wishlist</a>
                <?php endif; ?>
                <button class="notification-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="notification error-notification" role="alert">
                <i class="fas fa-exclamation-triangle"></i>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button class="notification-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Products Grid -->
    <section class="products-section">
        <div class="products-header">
            <h2><i class="fas fa-mug-hot"></i> Featured Drinks</h2>
            <p class="section-subtitle">Handcrafted with love, served with passion</p>
        </div>

        <div class="product-grid" id="product-grid">
            <!-- Product 1 -->
            <div class="product-card" data-category="hotdrinks" data-price="250" data-name="Chocolate Latte" data-description="Delicious creamy chocolate latte made with premium cocoa and steamed milk. Rich, smooth, and perfectly balanced for chocolate lovers." data-image="images/chocolate.jpg" data-id="1" onclick="openProductModal(this)">
                <div class="product-card-inner">
                    <div class="product-image-container">
                        <img src="images/chocolate.jpg" alt="Chocolate Latte" class="product-image">
                        <div class="product-overlay">
                            <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="product-badge">
                            <span class="badge popular">Popular</span>
                        </div>
                    </div>

                    <div class="product-info">
                        <div class="product-category">
                            <i class="fas fa-mug-hot"></i> Hot Drink
                        </div>

                        <h3 class="product-title">Chocolate Latte</h3>

                        <div class="product-rating">
                            <div class="stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                            </div>
                            <span class="rating-text">(4.5)</span>
                        </div>

                        <p class="product-description">Delicious creamy chocolate latte made with premium cocoa</p>

                        <div class="product-price">
                            <span class="current-price">₱250.00</span>
                        </div>

                        <div class="product-actions">
                            <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="1">
                                <input type="hidden" name="product_name" value="Chocolate Latte">
                                <input type="hidden" name="product_price" value="250">
                                <input type="hidden" name="product_image" value="images/chocolate.jpg">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn-add-to-cart">
                                    <i class="fas fa-cart-plus"></i>
                                    <span>Add to Cart</span>
                                </button>
                            </form>

                            <?php if ($userLoggedIn): ?>
                                <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="product_id" value="1">
                                    <input type="hidden" name="product_name" value="Chocolate Latte">
                                    <input type="hidden" name="product_price" value="250">
                                    <input type="hidden" name="product_image" value="images/chocolate.jpg">
                                    <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                        <i class="far fa-heart"></i>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(1, 'Chocolate Latte', 250, 'images/chocolate.jpg')">
                                <i class="fas fa-bolt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product 2 -->
            <div class="product-card" data-category="hotdrinks" data-price="280" data-name="Dark Chocolate Latte" data-description="Intense dark chocolate latte with rich cocoa notes. Made with high-quality dark chocolate and expertly steamed milk for a bold flavor experience." data-image="images/darkchoco.jpg" data-id="2" onclick="openProductModal(this)">
                <div class="product-card-inner">
                    <div class="product-image-container">
                        <img src="images/darkchoco.jpg" alt="Dark Chocolate Latte" class="product-image">
                        <div class="product-overlay">
                            <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="product-badge">
                            <span class="badge bestseller">Bestseller</span>
                        </div>
                    </div>

                    <div class="product-info">
                        <div class="product-category">
                            <i class="fas fa-mug-hot"></i> Hot Drink
                        </div>

                        <h3 class="product-title">Dark Chocolate Latte</h3>

                        <div class="product-rating">
                            <div class="stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <span class="rating-text">(4.8)</span>
                        </div>

                        <p class="product-description">Rich and intense dark chocolate latte</p>

                        <div class="product-price">
                            <span class="current-price">₱280.00</span>
                        </div>

                        <div class="product-actions">
                            <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="2">
                                <input type="hidden" name="product_name" value="Dark Chocolate Latte">
                                <input type="hidden" name="product_price" value="280">
                                <input type="hidden" name="product_image" value="images/darkchoco.jpg">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn-add-to-cart">
                                    <i class="fas fa-cart-plus"></i>
                                    <span>Add to Cart</span>
                                </button>
                            </form>

                            <?php if ($userLoggedIn): ?>
                                <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="product_id" value="2">
                                    <input type="hidden" name="product_name" value="Dark Chocolate Latte">
                                    <input type="hidden" name="product_price" value="280">
                                    <input type="hidden" name="product_image" value="images/darkchoco.jpg">
                                    <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                        <i class="far fa-heart"></i>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(2, 'Dark Chocolate Latte', 280, 'images/darkchoco.jpg')">
                                <i class="fas fa-bolt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product 3 -->
            <div class="product-card" data-category="hotdrinks" data-price="300" data-name="Matcha Latte" data-description="Smooth and earthy matcha latte made with premium Japanese matcha powder. Creamy texture with authentic green tea flavor and natural sweetness." data-image="images/matcha.jpg" data-id="3" onclick="openProductModal(this)">
                <div class="product-card-inner">
                    <div class="product-image-container">
                        <img src="images/matcha.jpg" alt="Matcha Latte" class="product-image">
                        <div class="product-overlay">
                            <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="product-badge">
                            <span class="badge new">New</span>
                        </div>
                    </div>

                    <div class="product-info">
                        <div class="product-category">
                            <i class="fas fa-mug-hot"></i> Hot Drink
                        </div>

                        <h3 class="product-title">Matcha Latte</h3>

                        <div class="product-rating">
                            <div class="stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="far fa-star"></i>
                            </div>
                            <span class="rating-text">(4.2)</span>
                        </div>

                        <p class="product-description">Smooth and earthy matcha latte</p>

                        <div class="product-price">
                            <span class="current-price">₱300.00</span>
                        </div>

                        <div class="product-actions">
                            <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="3">
                                <input type="hidden" name="product_name" value="Matcha Latte">
                                <input type="hidden" name="product_price" value="300">
                                <input type="hidden" name="product_image" value="images/matcha.jpg">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn-add-to-cart">
                                    <i class="fas fa-cart-plus"></i>
                                    <span>Add to Cart</span>
                                </button>
                            </form>

                            <?php if ($userLoggedIn): ?>
                                <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="product_id" value="3">
                                    <input type="hidden" name="product_name" value="Matcha Latte">
                                    <input type="hidden" name="product_price" value="300">
                                    <input type="hidden" name="product_image" value="images/matcha.jpg">
                                    <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                        <i class="far fa-heart"></i>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(3, 'Matcha Latte', 300, 'images/matcha.jpg')">
                                <i class="fas fa-bolt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        <!-- Product 4 -->
        <div class="product-card" data-category="hotdrinks" data-price="320" data-name="Oreo Latte" data-description="Creamy latte with crushed Oreo cookies. Sweet and crunchy cookie pieces mixed with smooth espresso and milk for the ultimate indulgence." data-image="images/oreo.jpg" data-id="4" onclick="openProductModal(this)">
            <div class="product-card-inner">
                <div class="product-image-container">
                    <img src="images/oreo.jpg" alt="Oreo Latte" class="product-image">
                    <div class="product-overlay">
                        <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="product-badge">
                        <span class="badge popular">Popular</span>
                    </div>
                </div>

                <div class="product-info">
                    <div class="product-category">
                        <i class="fas fa-mug-hot"></i> Hot Drink
                    </div>

                    <h3 class="product-title">Oreo Latte</h3>

                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <span class="rating-text">(4.6)</span>
                    </div>

                    <p class="product-description">Creamy latte with Oreo cookie pieces</p>

                    <div class="product-price">
                        <span class="current-price">₱320.00</span>
                    </div>

                    <div class="product-actions">
                        <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="product_id" value="4">
                            <input type="hidden" name="product_name" value="Oreo Latte">
                            <input type="hidden" name="product_price" value="320">
                            <input type="hidden" name="product_image" value="images/oreo.jpg">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-add-to-cart">
                                <i class="fas fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                        </form>

                        <?php if ($userLoggedIn): ?>
                            <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="4">
                                <input type="hidden" name="product_name" value="Oreo Latte">
                                <input type="hidden" name="product_price" value="320">
                                <input type="hidden" name="product_image" value="images/oreo.jpg">
                                <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(4, 'Oreo Latte', 320, 'images/oreo.jpg')">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product 5 -->
        <div class="product-card" data-category="hotdrinks" data-price="290" data-name="Spanish Latte" data-description="Bold Spanish-style latte with intense espresso and lightly sweetened condensed milk. A strong, caramel-like coffee experience." data-image="images/spanishlatte.jpg" data-id="5" onclick="openProductModal(this)">
            <div class="product-card-inner">
                <div class="product-image-container">
                    <img src="images/spanishlatte.jpg" alt="Spanish Latte" class="product-image">
                    <div class="product-overlay">
                        <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="product-badge">
                        <span class="badge bestseller">Bestseller</span>
                    </div>
                </div>

                <div class="product-info">
                    <div class="product-category">
                        <i class="fas fa-mug-hot"></i> Hot Drink
                    </div>

                    <h3 class="product-title">Spanish Latte</h3>

                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="rating-text">(4.9)</span>
                    </div>

                    <p class="product-description">Bold Spanish-style latte with intense espresso</p>

                    <div class="product-price">
                        <span class="current-price">₱290.00</span>
                    </div>

                    <div class="product-actions">
                        <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="product_id" value="5">
                            <input type="hidden" name="product_name" value="Spanish Latte">
                            <input type="hidden" name="product_price" value="290">
                            <input type="hidden" name="product_image" value="images/spanishlatte.jpg">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-add-to-cart">
                                <i class="fas fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                        </form>

                        <?php if ($userLoggedIn): ?>
                            <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="5">
                                <input type="hidden" name="product_name" value="Spanish Latte">
                                <input type="hidden" name="product_price" value="290">
                                <input type="hidden" name="product_image" value="images/spanishlatte.jpg">
                                <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(5, 'Spanish Latte', 290, 'images/spanishlatte.jpg')">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product 6 -->
        <div class="product-card" data-category="hotdrinks" data-price="310" data-name="Taro Latte" data-description="Creamy taro latte with sweet purple yam flavor. Smooth and velvety texture with authentic Asian-inspired taste." data-image="images/tarolatte.jpg" data-id="6" onclick="openProductModal(this)">
            <div class="product-card-inner">
                <div class="product-image-container">
                    <img src="images/tarolatte.jpg" alt="Taro Latte" class="product-image">
                    <div class="product-overlay">
                        <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="product-badge">
                        <span class="badge new">New</span>
                    </div>
                </div>

                <div class="product-info">
                    <div class="product-category">
                        <i class="fas fa-mug-hot"></i> Hot Drink
                    </div>

                    <h3 class="product-title">Taro Latte</h3>

                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <span class="rating-text">(4.4)</span>
                    </div>

                    <p class="product-description">Creamy taro latte with sweet purple yam flavor</p>

                    <div class="product-price">
                        <span class="current-price">₱310.00</span>
                    </div>

                    <div class="product-actions">
                        <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="product_id" value="6">
                            <input type="hidden" name="product_name" value="Taro Latte">
                            <input type="hidden" name="product_price" value="310">
                            <input type="hidden" name="product_image" value="images/tarolatte.jpg">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-add-to-cart">
                                <i class="fas fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                        </form>

                        <?php if ($userLoggedIn): ?>
                            <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="6">
                                <input type="hidden" name="product_name" value="Taro Latte">
                                <input type="hidden" name="product_price" value="310">
                                <input type="hidden" name="product_image" value="images/tarolatte.jpg">
                                <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(6, 'Taro Latte', 310, 'images/tarolatte.jpg')">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product 7 -->
        <div class="product-card" data-category="hotdrinks" data-price="270" data-name="Ube Latte" data-description="Delicious ube latte with Filipino purple yam. Sweet, creamy, and uniquely flavored with traditional Philippine ingredients." data-image="images/ube.jpg" data-id="7" onclick="openProductModal(this)">
            <div class="product-card-inner">
                <div class="product-image-container">
                    <img src="images/ube.jpg" alt="Ube Latte" class="product-image">
                    <div class="product-overlay">
                        <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="product-badge">
                        <span class="badge popular">Popular</span>
                    </div>
                </div>

                <div class="product-info">
                    <div class="product-category">
                        <i class="fas fa-mug-hot"></i> Hot Drink
                    </div>

                    <h3 class="product-title">Ube Latte</h3>

                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="rating-text">(4.7)</span>
                    </div>

                    <p class="product-description">Delicious ube latte with Filipino purple yam</p>

                    <div class="product-price">
                        <span class="current-price">₱270.00</span>
                    </div>

                    <div class="product-actions">
                        <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="product_id" value="7">
                            <input type="hidden" name="product_name" value="Ube Latte">
                            <input type="hidden" name="product_price" value="270">
                            <input type="hidden" name="product_image" value="images/ube.jpg">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-add-to-cart">
                                <i class="fas fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                        </form>

                        <?php if ($userLoggedIn): ?>
                            <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="7">
                                <input type="hidden" name="product_name" value="Ube Latte">
                                <input type="hidden" name="product_price" value="270">
                                <input type="hidden" name="product_image" value="images/ube.jpg">
                                <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(7, 'Ube Latte', 270, 'images/ube.jpg')">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product 8 -->
        <div class="product-card" data-category="colddrinks" data-price="220" data-name="Iced Coffee" data-description="Refreshing cold brew coffee served over ice. Smooth, bold flavor with a clean finish. Perfect for hot days." data-image="images/strawberry.jpg" data-id="8" onclick="openProductModal(this)">
            <div class="product-card-inner">
                <div class="product-image-container">
                    <img src="images/strawberry.jpg" alt="Iced Coffee" class="product-image">
                    <div class="product-overlay">
                        <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="product-badge">
                        <span class="badge bestseller">Bestseller</span>
                    </div>
                </div>

                <div class="product-info">
                    <div class="product-category">
                        <i class="fas fa-snowflake"></i> Cold Drink
                    </div>

                    <h3 class="product-title">Iced Coffee</h3>

                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <span class="rating-text">(4.3)</span>
                    </div>

                    <p class="product-description">Refreshing cold brew coffee served over ice</p>

                    <div class="product-price">
                        <span class="current-price">₱220.00</span>
                    </div>

                    <div class="product-actions">
                        <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="product_id" value="8">
                            <input type="hidden" name="product_name" value="Iced Coffee">
                            <input type="hidden" name="product_price" value="220">
                            <input type="hidden" name="product_image" value="images/strawberry.jpg">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-add-to-cart">
                                <i class="fas fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                        </form>

                        <?php if ($userLoggedIn): ?>
                            <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="8">
                                <input type="hidden" name="product_name" value="Iced Coffee">
                                <input type="hidden" name="product_price" value="220">
                                <input type="hidden" name="product_image" value="images/strawberry.jpg">
                                <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(8, 'Iced Coffee', 220, 'images/strawberry.jpg')">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product 9 -->
        <div class="product-card" data-category="beans" data-price="500" data-name="Premium Coffee Beans" data-description="Freshly roasted premium coffee beans. Arabica beans sourced from high-altitude farms. Perfect for home brewing your favorite coffee drinks." data-image="images/coffee_logo.jpg" data-id="9" onclick="openProductModal(this)">
            <div class="product-card-inner">
                <div class="product-image-container">
                    <img src="images/coffee_logo.jpg" alt="Premium Coffee Beans" class="product-image">
                    <div class="product-overlay">
                        <button class="quick-view-btn" onclick="event.stopPropagation(); openProductModal(this.closest('.product-card'))">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="product-badge">
                        <span class="badge bestseller">Bestseller</span>
                    </div>
                </div>

                <div class="product-info">
                    <div class="product-category">
                        <i class="fas fa-seedling"></i> Coffee Beans
                    </div>

                    <h3 class="product-title">Premium Coffee Beans</h3>

                    <div class="product-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="rating-text">(4.9)</span>
                    </div>

                    <p class="product-description">Freshly roasted premium coffee beans</p>

                    <div class="product-price">
                        <span class="current-price">₱500.00</span>
                    </div>

                    <div class="product-actions">
                        <form method="post" action="products.php" class="action-form" onclick="event.stopPropagation();">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="product_id" value="9">
                            <input type="hidden" name="product_name" value="Premium Coffee Beans">
                            <input type="hidden" name="product_price" value="500">
                            <input type="hidden" name="product_image" value="images/coffee_logo.jpg">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-add-to-cart">
                                <i class="fas fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                        </form>

                        <?php if ($userLoggedIn): ?>
                            <form method="post" action="products.php" class="wishlist-form" onclick="event.stopPropagation();">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="product_id" value="9">
                                <input type="hidden" name="product_name" value="Premium Coffee Beans">
                                <input type="hidden" name="product_price" value="500">
                                <input type="hidden" name="product_image" value="images/coffee_logo.jpg">
                                <button type="submit" name="add_to_wishlist" class="btn-wishlist" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <button type="button" class="btn-buy-now" onclick="event.stopPropagation(); quickBuy(9, 'Premium Coffee Beans', 500, 'images/coffee_logo.jpg')">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Detail Modal -->
    <div id="productModal" class="product-modal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <button class="modal-close" id="closeModal">
                <i class="fa-solid fa-times"></i>
            </button>
            
            <div class="modal-body">
                <div class="modal-image">
                    <img id="modalImage" src="" alt="Product">
                </div>
                <div class="modal-info">
                    <h2 id="modalTitle"></h2>
                    <p class="modal-price" id="modalPrice"></p>
                    <p class="modal-description" id="modalDescription"></p>
                    
                    <div class="modal-actions">
                        <form id="modalAddToCart" method="post" action="products.php">
                            <input type="hidden" id="modalProductId" name="product_id">
                            <input type="hidden" id="modalProductName" name="product_name">
                            <input type="hidden" id="modalProductPrice" name="product_price">
                            <input type="hidden" id="modalProductImage" name="product_image">
                            <div class="quantity-selector">
                                <label for="modalQuantity">Quantity:</label>
                                <div class="quantity-controls">
                                    <button type="button" id="decreaseQty" class="qty-btn">-</button>
                                    <input type="number" id="modalQuantity" name="quantity" value="1" min="1" max="100">
                                    <button type="button" id="increaseQty" class="qty-btn">+</button>
                                </div>
                            </div>
                            <div class="modal-submit-buttons">
                                <button type="submit" class="btn-modal-cart">
                                    <i class="fa-solid fa-cart-plus"></i> Add to Cart
                                </button>
                                <button type="submit" name="buy_now" value="1" class="btn-modal-buy-now">
                                    <i class="fa-solid fa-bag-shopping"></i> Buy Now
                                </button>
                            </div>
                        </form>
                        <form id="modalAddToWishlist" method="post" action="products.php">
                            <input type="hidden" id="modalWishlistId" name="product_id">
                            <input type="hidden" id="modalWishlistName" name="product_name">
                            <input type="hidden" id="modalWishlistPrice" name="product_price">
                            <input type="hidden" id="modalWishlistImage" name="product_image">
                            <button type="submit" name="add_to_wishlist" class="btn-modal-wishlist">
                                <i class="fa-regular fa-heart"></i> Add to Wishlist
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</main>

<script>
// Product Modal Functions
function openProductModal(element) {
    const modal = document.getElementById('productModal');
    const productId = element.dataset.id;
    const productName = element.dataset.name;
    const productPrice = element.dataset.price;
    const productImage = element.dataset.image;
    const productDescription = element.dataset.description;

    // Populate modal
    document.getElementById('modalImage').src = productImage;
    document.getElementById('modalImage').alt = productName;
    document.getElementById('modalTitle').textContent = productName;
    document.getElementById('modalPrice').textContent = '₱' + parseFloat(productPrice).toFixed(2);
    document.getElementById('modalDescription').textContent = productDescription;

    // Set form fields
    document.getElementById('modalProductId').value = productId;
    document.getElementById('modalProductName').value = productName;
    document.getElementById('modalProductPrice').value = productPrice;
    document.getElementById('modalProductImage').value = productImage;

    document.getElementById('modalWishlistId').value = productId;
    document.getElementById('modalWishlistName').value = productName;
    document.getElementById('modalWishlistPrice').value = productPrice;
    document.getElementById('modalWishlistImage').value = productImage;

    // Reset quantity
    document.getElementById('modalQuantity').value = 1;

    // Show modal
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';

    // Highlight the product card
    document.querySelectorAll('.product-card').forEach(card => {
        card.classList.remove('highlighted');
    });
    element.classList.add('highlighted');
}

function closeProductModal() {
    const modal = document.getElementById('productModal');
    modal.classList.remove('active');
    document.body.style.overflow = 'auto';

    // Remove highlight
    document.querySelectorAll('.product-card').forEach(card => {
        card.classList.remove('highlighted');
    });
}

// Event listeners for modal
document.getElementById('closeModal').addEventListener('click', closeProductModal);
document.querySelector('.modal-backdrop').addEventListener('click', closeProductModal);

// Quantity controls
document.getElementById('decreaseQty').addEventListener('click', function(e) {
    e.preventDefault();
    const input = document.getElementById('modalQuantity');
    if (input.value > 1) input.value--;
});

document.getElementById('increaseQty').addEventListener('click', function(e) {
    e.preventDefault();
    const input = document.getElementById('modalQuantity');
    input.value++;
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeProductModal();
    }
});

(() => {
    const toast = document.querySelector('.cart-toast');
    if (toast) {
        setTimeout(() => toast.classList.add('is-hidden'), 2000);
    }

    // Get DOM elements
    const priceSelect = document.getElementById('filter-price');
    const sortSelect = document.getElementById('sort-by');
    const searchInput = document.getElementById('search-input');
    const clearSearchBtn = document.getElementById('clear-search');
    const grid = document.querySelector('.product-grid');
    const cards = Array.from(document.querySelectorAll('.product-card'));
    const filterChips = document.querySelectorAll('.filter-chip');

    // Current filter state
    let currentCategory = document.body.dataset.initialCategory || 'all';
    let currentPriceFilter = 'all';
    let currentSortBy = 'featured';
    let currentSearchQuery = '<?php echo htmlspecialchars($searchQuery); ?>';

    const priceMatch = (price, filter) => {
        if (filter === 'all') return true;
        if (filter === '0-199') return price <= 199;
        if (filter === '200-399') return price >= 200 && price <= 399;
        if (filter === '400-plus') return price >= 400;
        return true;
    };

    const searchMatch = (card, query) => {
        if (!query) return true;
        const searchText = query.toLowerCase();
        const name = card.dataset.name.toLowerCase();
        const description = card.dataset.description.toLowerCase();
        const category = card.dataset.category.toLowerCase();
        return name.includes(searchText) || description.includes(searchText) || category.includes(searchText);
    };

    const applyFilters = () => {
        const filtered = cards.filter(card => {
            const cardCategory = card.dataset.category;
            const cardPrice = parseFloat(card.dataset.price || '0');
            const matchesCategory = currentCategory === 'all' || cardCategory === currentCategory;
            const matchesPrice = priceMatch(cardPrice, currentPriceFilter);
            const matchesSearch = searchMatch(card, currentSearchQuery);
            return matchesCategory && matchesPrice && matchesSearch;
        });

        const sorted = filtered.sort((a, b) => {
            const priceA = parseFloat(a.dataset.price || '0');
            const priceB = parseFloat(b.dataset.price || '0');
            const nameA = a.dataset.name.toLowerCase();
            const nameB = b.dataset.name.toLowerCase();

            if (currentSortBy === 'price-asc') return priceA - priceB;
            if (currentSortBy === 'price-desc') return priceB - priceA;
            if (currentSortBy === 'name-asc') return nameA.localeCompare(nameB);
            if (currentSortBy === 'name-desc') return nameB.localeCompare(nameA);
            return 0;
        });

        grid.innerHTML = '';
        sorted.forEach(card => grid.appendChild(card));

        // Show/hide clear search button
        if (clearSearchBtn) {
            clearSearchBtn.style.display = currentSearchQuery ? 'block' : 'none';
        }
    };

    // Event listeners for filter chips (category)
    filterChips.forEach(chip => {
        chip.addEventListener('click', function() {
            // Remove active class from all chips
            filterChips.forEach(c => c.classList.remove('active'));
            // Add active class to clicked chip
            this.classList.add('active');
            // Update current category
            currentCategory = this.dataset.category;
            // Apply filters
            applyFilters();
        });
    });

    // Event listeners for select elements
    if (priceSelect) {
        priceSelect.addEventListener('change', function() {
            currentPriceFilter = this.value;
            applyFilters();
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            currentSortBy = this.value;
            applyFilters();
        });
    }

    // Search functionality
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentSearchQuery = this.value.trim();
                applyFilters();
            }, 300); // Debounce search
        });
    }

    // Clear search
    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function() {
            if (searchInput) {
                searchInput.value = '';
                currentSearchQuery = '';
                applyFilters();
            }
        });
    }

    // Set initial active category chip
    const initialCategoryChip = document.querySelector(`.filter-chip[data-category="${currentCategory}"]`);
    if (initialCategoryChip) {
        initialCategoryChip.classList.add('active');
    }

    // Apply initial filters
    applyFilters();
})();

// Quick Buy function for instant purchase
function quickBuy(productId, productName, productPrice, productImage) {
    // Create a form to submit buy now request
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'products.php';
    form.style.display = 'none';

    // Add form fields
    const fields = [
        { name: 'csrf_token', value: '<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>' },
        { name: 'product_id', value: productId },
        { name: 'product_name', value: productName },
        { name: 'product_price', value: productPrice },
        { name: 'product_image', value: productImage },
        { name: 'quantity', value: '1' },
        { name: 'buy_now', value: '1' }
    ];

    fields.forEach(field => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = field.name;
        input.value = field.value;
        form.appendChild(input);
    });

    // Add form to body and submit
    document.body.appendChild(form);
    form.submit();
}
</script>

<?php include 'footer.php'; ?>

</body>
</html>
