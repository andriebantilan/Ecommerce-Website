<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$cartMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $id = (int)($_POST['product_id'] ?? 0);
    $name = trim($_POST['product_name'] ?? '');
    $price = (float)($_POST['product_price'] ?? 0);
    $image = trim($_POST['product_image'] ?? '');
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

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

    $isBuyNow = isset($_POST['buy_now']);
    if ($isBuyNow) {
        header('Location: checkout.php');
        exit();
    }

    $cartMessage = $name !== '' ? $name . ' added to cart.' : 'Item added to cart.';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>A&M Cafe Shop</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/webp" href="images/favicon.webp">
</head>
<body>

<header class="dashboard-navbar">
    <div class="navbar-container">
        <input type="checkbox" id="menu-toggle" class="menu-toggle">
        <label for="menu-toggle" class="hamburger">
            <span></span>
            <span></span>
            <span></span>
        </label>
        <div class="logo">
            <a href="dashboard.php">
                <img src="images/coffee_logo.jpg" alt="A&M Cafe Shop logo" class="logo-img">             
            </a>
        </div>
        <nav class="nav-links">
            <a href="products.php">Products</a>
            <a href="profile.php">Profile</a>
            <a href="cart.php">Cart</a>
            <a href="checkout.php">Checkout</a>
            <a href="logout.php">Logout</a>
        </nav>
    </div>
</header>

<main class="product-container">

    <!-- Hero Section -->
    <section class="hero fade-in-up">
        <div class="hero-container">
            <div class="hero-left">
                <h1>Savor the perfect cup, brewed with passion.</h1>
                <p>Indulge in premium coffee blends, artisanal lattes, and fresh pastries crafted to delight your senses.</p>
                <a href="products.php" class="btn-hero">Shop Now <span>→</span></a>
            </div>
            <div class="hero-right">
                <img src="images/hero.jpg" alt="Fresh Coffee">
            </div>
        </div>
    </section>

    <!-- Popular Categories Section -->
    <section class="category-section fade-in-up" aria-label="Popular categories">
        <div class="category-container">
            <div class="category-header">
                <h2>Popular categories</h2>
                <p class="category-subtitle">Fresh brews and treats updated daily for your perfect coffee experience.</p>
            </div>
            <div class="category-grid">
                <a class="category-card" href="products.php?category=hotdrinks">
                    <span class="category-icon soft-green"><i class="fa-solid fa-mug-hot" aria-hidden="true"></i></span>
                    <div class="category-copy">
                        <h3>Hot Drinks</h3>
                        <p>Steaming coffees and comforting lattes.</p>
                    </div>
                </a>
                <a class="category-card" href="products.php?category=colddrinks">
                    <span class="category-icon soft-orange"><i class="fa-solid fa-glass-water" aria-hidden="true"></i></span>
                    <div class="category-copy">
                        <h3>Cold Drinks</h3>
                        <p>Refreshing iced coffees and frappes.</p>
                    </div>
                </a>
                <a class="category-card" href="products.php?category=pastries">
                    <span class="category-icon soft-pink"><i class="fa-solid fa-cookie-bite" aria-hidden="true"></i></span>
                    <div class="category-copy">
                        <h3>Pastries</h3>
                        <p>Freshly baked goods to pair with your coffee.</p>
                    </div>
                </a>
                <a class="category-card" href="products.php?category=beans">
                    <span class="category-icon soft-lime"><i class="fa-solid fa-seedling" aria-hidden="true"></i></span>
                    <div class="category-copy">
                        <h3>Coffee Beans</h3>
                        <p>Premium beans for home brewing.</p>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- Value Props Section -->
    <section class="value-props fade-in-up" aria-label="Cafe benefits">
        <div class="value-props-container">
            <h2>Quality Coffee, Exceptional Experience</h2>
            <div class="value-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-seedling" aria-hidden="true"></i>
                    </div>
                    <h3>Premium Beans</h3>
                    <p>Coffee beans sourced from the finest farms around the world, ensuring rich flavor and aroma.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-mug-hot" aria-hidden="true"></i>
                    </div>
                    <h3>Expertly Brewed</h3>
                    <p>Each cup is masterfully prepared by our skilled baristas using traditional brewing methods.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-clock" aria-hidden="true"></i>
                    </div>
                    <h3>Fresh Daily</h3>
                    <p>Our pastries and breads are baked fresh every morning for the ultimate freshness.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fa-solid fa-heart" aria-hidden="true"></i>
                    </div>
                    <h3>Community Favorite</h3>
                    <p>Loved by coffee enthusiasts and casual drinkers alike, creating a welcoming atmosphere.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section class="browse-products-section fade-in-up">
        <div class="browse-products-header">
            <h2><i class="fa-solid fa-shopping-bag"></i> Browse Products</h2>
            <p>Explore our featured coffee collections</p>
            <?php if ($cartMessage): ?>
                <div class="cart-toast" role="status">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($cartMessage); ?></span>
                    <a href="cart.php" class="toast-link">View cart</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="product-grid">
            <!-- Product 1 - Chocolate Latte -->
            <div class="product-card" data-category="hotdrinks" data-price="250" data-name="Chocolate Latte">
                <img src="images/chocolate.jpg" alt="Chocolate Latte">
                <h3>Chocolate Latte</h3>
                <p class="price">₱250.00</p>
                <p class="description">Delicious creamy chocolate latte</p>
                <form method="post" action="dashboard.php">
                    <input type="hidden" name="product_id" value="1">
                    <input type="hidden" name="product_name" value="Chocolate Latte">
                    <input type="hidden" name="product_price" value="250">
                    <input type="hidden" name="product_image" value="images/chocolate.jpg">
                    <input type="hidden" name="quantity" value="1">
                    <div class="product-actions">
                        <button type="submit" class="btn-cart"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                        <button type="submit" name="buy_now" value="1" class="btn-buy-now"><i class="fa-solid fa-bag-shopping"></i> Buy Now</button>
                    </div>
                </form>
            </div>

            <!-- Product 2 - Dark Chocolate Latte -->
            <div class="product-card" data-category="hotdrinks" data-price="280" data-name="Dark Chocolate Latte">
                <img src="images/darkchoco.jpg" alt="Dark Chocolate Latte">
                <h3>Dark Chocolate Latte</h3>
                <p class="price">₱280.00</p>
                <p class="description">Rich and intense dark chocolate latte</p>
                <form method="post" action="dashboard.php">
                    <input type="hidden" name="product_id" value="2">
                    <input type="hidden" name="product_name" value="Dark Chocolate Latte">
                    <input type="hidden" name="product_price" value="280">
                    <input type="hidden" name="product_image" value="images/darkchoco.jpg">
                    <input type="hidden" name="quantity" value="1">
                    <div class="product-actions">
                        <button type="submit" class="btn-cart"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                        <button type="submit" name="buy_now" value="1" class="btn-buy-now"><i class="fa-solid fa-bag-shopping"></i> Buy Now</button>
                    </div>
                </form>
            </div>

            <!-- Product 3 - Matcha Latte -->
            <div class="product-card" data-category="hotdrinks" data-price="300" data-name="Matcha Latte">
                <img src="images/matcha.jpg" alt="Matcha Latte">
                <h3>Matcha Latte</h3>
                <p class="price">₱300.00</p>
                <p class="description">Smooth and earthy matcha latte</p>
                <form method="post" action="dashboard.php">
                    <input type="hidden" name="product_id" value="3">
                    <input type="hidden" name="product_name" value="Matcha Latte">
                    <input type="hidden" name="product_price" value="300">
                    <input type="hidden" name="product_image" value="images/matcha.jpg">
                    <input type="hidden" name="quantity" value="1">
                    <div class="product-actions">
                        <button type="submit" class="btn-cart"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                        <button type="submit" name="buy_now" value="1" class="btn-buy-now"><i class="fa-solid fa-bag-shopping"></i> Buy Now</button>
                    </div>
                </form>
            </div>
                
            <!-- Product 4 - Oreo Latte -->
            <div class="product-card" data-category="hotdrinks" data-price="320" data-name="Oreo Latte">
                <img src="images/oreo.jpg" alt="Oreo Latte">
                <h3>Oreo Latte</h3>
                <p class="price">₱320.00</p>
                <p class="description">Creamy latte with Oreo cookie pieces</p>
                <form method="post" action="dashboard.php">
                    <input type="hidden" name="product_id" value="4">
                    <input type="hidden" name="product_name" value="Oreo Latte">
                    <input type="hidden" name="product_price" value="320">
                    <input type="hidden" name="product_image" value="images/oreo.jpg">
                    <input type="hidden" name="quantity" value="1">
                    <div class="product-actions">
                        <button type="submit" class="btn-cart"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                        <button type="submit" name="buy_now" value="1" class="btn-buy-now"><i class="fa-solid fa-bag-shopping"></i> Buy Now</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="browse-all-btn">
            <a href="products.php" class="btn-primary">View All Products <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section fade-in-up">
        <div class="testimonials-header">
            <h2><i class="fa-solid fa-quote-left"></i> What Our Customers Say</h2>
            <p>Join thousands of satisfied customers enjoying our premium coffee and treats</p>
        </div>

        <div class="testimonials-grid">
            <!-- Testimonial 1 -->
            <div class="testimonial-card">
                <div class="stars">
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                </div>
                <p class="testimonial-text">"The coffee here is exceptional! Every cup is perfectly brewed and the atmosphere is so welcoming. I've never been happier with my morning routine."</p>
                <div class="testimonial-author">
                    <img src="images/raffy.jpg" alt="Maria Santos" class="author-profile">
                    <div class="author-info">
                        <h4>Charlito Serenio</h4>
                        <p>Brgy. Santa Cruz Hilongos, Leyte</p>
                    </div>
                </div>
            </div>

            <!-- Testimonial 2 -->
            <div class="testimonial-card">
                <div class="stars">
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                </div>
                <p class="testimonial-text">"Excellent selection and friendly service. The lattes taste amazing, and the pastries are always fresh. Highly recommended for coffee lovers!"</p>
                <div class="testimonial-author">
                    <img src="images/bebe.jpg" alt="Juan Cruz" class="author-profile">
                    <div class="author-info">
                        <h4>Joshua Variacion</h4>
                        <p>Brgy. San Roque Hilongos, Leyte</p>
                    </div>
                </div>
            </div>

            <!-- Testimonial 3 -->
            <div class="testimonial-card">
                <div class="stars">
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                </div>
                <p class="testimonial-text">"I love the quality of the beans and the care put into each drink. The premium coffee experience gives me peace of mind for my daily indulgence."</p>
                <div class="testimonial-author">
                    <img src="images/papart.jpg" alt="Raffy Agravante" class="author-profile">
                    <div class="author-info">
                        <h4>Raffy Agravante</h4>
                        <p>Brgy. San Juan Hilongos, Leyte</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="newsletter-section fade-in-up">
        <div class="newsletter-container">
            <div class="newsletter-content">
                <h2><i class="fa-solid fa-envelope"></i> Stay Updated</h2>
                <p>Subscribe to our newsletter and get exclusive deals, brewing tips, and special offers delivered straight to your inbox.</p>
            </div>
            <form class="newsletter-form" onsubmit="handleNewsletterSubmit(event)">
                <div class="form-group-newsletter">
                    <input 
                        type="email" 
                        placeholder="Enter your email address" 
                        required 
                        class="newsletter-input"
                        aria-label="Email address for newsletter"
                    >
                    <button type="submit" class="newsletter-btn">
                        Subscribe <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
                <div class="newsletter-message" id="newsletterMessage"></div>
                <p class="newsletter-privacy">
                    <i class="fa-solid fa-shield"></i>
                    We respect your privacy. Unsubscribe at any time.
                </p>
            </form>
        </div>
    </section>

</main>

<?php include 'footer.php'; ?>

<script>
function handleNewsletterSubmit(event) {
    event.preventDefault();
    const form = event.target;
    const email = form.querySelector('.newsletter-input').value;
    const messageDiv = document.getElementById('newsletterMessage');
    
    // Simulate subscription
    messageDiv.textContent = '✓ Thank you for subscribing! Check your email for a special welcome offer.';
    messageDiv.classList.add('success');
    
    // Reset form after 2 seconds
    setTimeout(() => {
        form.reset();
        messageDiv.textContent = '';
        messageDiv.classList.remove('success');
    }, 3000);
}
</script>

</body>
</html>