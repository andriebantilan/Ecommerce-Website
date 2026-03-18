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
$activeTab = $_GET['tab'] ?? 'settings';

// Input sanitization function
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Email validation function
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Phone validation function (Philippine format)
function isValidPhone($phone) {
    // Remove all non-digit characters
    $phone = preg_replace('/\D/', '', $phone);

    // Check if it's a valid Philippine mobile number
    if (preg_match('/^(09|\+639|9)[0-9]{9}$/', $phone)) {
        return true;
    }

    // Check if it's a valid Philippine landline
    if (preg_match('/^(02|\+632|2)[0-9]{7,8}$/', $phone)) {
        return true;
    }

    return false;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security error: Invalid request token.";
    } else {
        // Sanitize and validate inputs
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');

        // Validation
        if (empty($fullname)) {
            $errors[] = "Full name is required.";
        } elseif (strlen($fullname) < 2) {
            $errors[] = "Full name must be at least 2 characters long.";
        } elseif (strlen($fullname) > 100) {
            $errors[] = "Full name must not exceed 100 characters.";
        }

        if (empty($email)) {
            $errors[] = "Email address is required.";
        } elseif (!isValidEmail($email)) {
            $errors[] = "Please enter a valid email address.";
        }

        if (empty($phone)) {
            $errors[] = "Phone number is required.";
        } elseif (!isValidPhone($phone)) {
            $errors[] = "Please enter a valid Philippine phone number.";
        }

        if (strlen($address) > 500) {
            $errors[] = "Address must not exceed 500 characters.";
        }

        // If no errors, update profile
        if (empty($errors)) {
            try {
                $_SESSION['user']['fullname'] = $fullname;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['phone'] = $phone;
                $_SESSION['user']['address'] = $address;

                // Regenerate CSRF token for security
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $successMessage = 'Profile updated successfully!';

                // Log the update (in a real app, this would go to a database)
                error_log("Profile updated for user: " . $email . " at " . date('Y-m-d H:i:s'));

            } catch (Exception $e) {
                $errors[] = "An error occurred while updating your profile. Please try again.";
                error_log("Profile update error: " . $e->getMessage());
            }
        }
    }
}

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

include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | A&M Cafe Shop</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<main class="profile-page">
    <div class="profile-container">
        <!-- Profile Header with Coffee Theme -->
        <div class="profile-header">
            <div class="header-content">
                <div class="coffee-icon">
                    <i class="fas fa-mug-hot"></i>
                </div>
                <div class="header-text">
                    <h1>My Coffee Profile</h1>
                    <p>Manage your account and favorite brews</p>
                </div>
            </div>
        </div>

        <!-- Profile Navigation Tabs -->
        <div class="profile-tabs">
            <button class="profile-tab-btn active" data-tab="settings">
                <i class="fas fa-user-edit"></i> Account Settings
            </button>
            <button class="profile-tab-btn" data-tab="wishlist">
                <i class="fas fa-heart"></i> My Favorites
            </button>
        </div>

        <!-- Profile Settings Section -->
        <section class="profile-tab-content active" id="settings-tab">
            <div class="profile-settings">
                <div class="settings-header">
                    <h2><i class="fas fa-user-cog"></i> Account Information</h2>
                    <div class="header-actions">
                        <button id="editToggleBtn" class="btn-edit-toggle">
                            <i class="fas fa-edit"></i>
                            <span>Edit Profile</span>
                        </button>
                    </div>
                </div>

                <!-- Status Messages -->
                <?php if ($successMessage): ?>
                    <div class="status-message success-message">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($successMessage); ?></span>
                        <button class="message-close" onclick="this.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="status-message error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <span><?php echo htmlspecialchars($error); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <button class="message-close" onclick="this.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Profile Overview Card -->
                <div class="profile-overview">
                    <div class="overview-header">
                        <div class="user-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="user-summary">
                            <h3><?php echo htmlspecialchars($_SESSION['user']['fullname'] ?? 'User'); ?></h3>
                            <p><?php echo htmlspecialchars($_SESSION['user']['email'] ?? 'No email set'); ?></p>
                            <div class="user-status">
                                <span class="status-badge">
                                    <i class="fas fa-check-circle"></i> Active Member
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Information Cards -->
                <div class="account-info-grid">
                    <!-- Personal Information -->
                    <div class="info-section-card">
                        <div class="section-header">
                            <i class="fas fa-user"></i>
                            <h3>Personal Information</h3>
                        </div>
                        <div class="info-items">
                            <div class="info-item">
                                <label>Full Name</label>
                                <p id="displayFullname"><?php echo htmlspecialchars($_SESSION['user']['fullname'] ?? 'Not set'); ?></p>
                            </div>
                            <div class="info-item">
                                <label>Email Address</label>
                                <p id="displayEmail"><?php echo htmlspecialchars($_SESSION['user']['email'] ?? 'Not set'); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="info-section-card">
                        <div class="section-header">
                            <i class="fas fa-address-book"></i>
                            <h3>Contact Details</h3>
                        </div>
                        <div class="info-items">
                            <div class="info-item">
                                <label>Phone Number</label>
                                <p id="displayPhone"><?php echo htmlspecialchars($_SESSION['user']['phone'] ?? 'Not set'); ?></p>
                            </div>
                            <div class="info-item">
                                <label>Delivery Address</label>
                                <p id="displayAddress"><?php echo htmlspecialchars($_SESSION['user']['address'] ?? 'Not set'); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Account Statistics -->
                    <div class="info-section-card">
                        <div class="section-header">
                            <i class="fas fa-chart-bar"></i>
                            <h3>Account Activity</h3>
                        </div>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo count($_SESSION['wishlist'] ?? []); ?></div>
                                <div class="stat-label">Favorites</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo count($_SESSION['cart'] ?? []); ?></div>
                                <div class="stat-label">In Cart</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">0</div>
                                <div class="stat-label">Orders</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile Modal -->
                <div id="editModal" class="edit-modal-overlay" style="display: none;">
                    <div class="edit-modal">
                        <div class="modal-header">
                            <h3><i class="fas fa-edit"></i> Edit Profile</h3>
                            <button id="closeEditModal" class="modal-close-btn">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <form method="post" action="profile.php" class="profile-edit-form" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="fullname">
                                        <i class="fas fa-user"></i> Full Name *
                                    </label>
                                    <input
                                        type="text"
                                        id="fullname"
                                        name="fullname"
                                        value="<?php echo htmlspecialchars($_SESSION['user']['fullname'] ?? ''); ?>"
                                        required
                                        minlength="2"
                                        maxlength="100"
                                        placeholder="Enter your full name"
                                    >
                                    <div class="field-hint">Enter your complete name (2-100 characters)</div>
                                </div>

                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i> Email Address *
                                    </label>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        value="<?php echo htmlspecialchars($_SESSION['user']['email'] ?? ''); ?>"
                                        required
                                        placeholder="your.email@example.com"
                                    >
                                    <div class="field-hint">We'll use this for order confirmations</div>
                                </div>

                                <div class="form-group">
                                    <label for="phone">
                                        <i class="fas fa-phone"></i> Phone Number *
                                    </label>
                                    <input
                                        type="tel"
                                        id="phone"
                                        name="phone"
                                        value="<?php echo htmlspecialchars($_SESSION['user']['phone'] ?? ''); ?>"
                                        required
                                        pattern="^(09|\+639|9)[0-9]{9}$|^(02|\+632|2)[0-9]{7,8}$"
                                        placeholder="09123456789 or 02-1234567"
                                    >
                                    <div class="field-hint">Philippine mobile (09xxxxxxxxx) or landline</div>
                                </div>

                                <div class="form-group full-width">
                                    <label for="address">
                                        <i class="fas fa-map-marker-alt"></i> Delivery Address
                                    </label>
                                    <textarea
                                        id="address"
                                        name="address"
                                        rows="3"
                                        maxlength="500"
                                        placeholder="Enter your complete delivery address for coffee orders"
                                    ><?php echo htmlspecialchars($_SESSION['user']['address'] ?? ''); ?></textarea>
                                    <div class="field-hint">Maximum 500 characters</div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="button" id="cancelEditBtn" class="btn-cancel">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                                <button type="submit" name="update_profile" class="btn-save">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- Wishlist Section -->
        <section class="profile-tab-content" id="wishlist-tab">
            <div class="profile-wishlist">
                <div class="wishlist-header">
                    <h2><i class="fas fa-heart"></i> My Favorite Coffees</h2>
                    <p>Items you've saved for later</p>
                </div>
                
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
                            <span class="stat-label">Saved Items</span>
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
                                        <form method="post" action="profile.php" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
                                            <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>">
                                            <input type="hidden" name="product_price" value="<?php echo htmlspecialchars($product['price']); ?>">
                                            <input type="hidden" name="product_image" value="<?php echo htmlspecialchars($product['image']); ?>">
                                            <button type="submit" name="add_to_cart_from_wishlist" class="btn-add-to-cart">
                                                <i class="fas fa-cart-plus"></i> Add to Cart
                                            </button>
                                        </form>
                                        <form method="post" action="profile.php" style="display: inline;">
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
        </section>
    </div>
</main>

<?php include 'footer.php'; ?>

<script>
// Tab switching and modal handling
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching
    document.querySelectorAll('.profile-tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');

            // Remove active class from all buttons and contents
            document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.profile-tab-content').forEach(c => c.classList.remove('active'));

            // Add active class to clicked button and corresponding content
            this.classList.add('active');
            document.getElementById(tabName + '-tab').classList.add('active');

            // Update URL without page reload
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);
        });
    });

    // Profile Edit Modal Handling
    const editModal = document.getElementById('editModal');
    const editToggleBtn = document.getElementById('editToggleBtn');
    const closeEditModal = document.getElementById('closeEditModal');
    const cancelEditBtn = document.getElementById('cancelEditBtn');

    if (editToggleBtn) {
        editToggleBtn.addEventListener('click', function() {
            editModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        });
    }

    if (closeEditModal) {
        closeEditModal.addEventListener('click', function() {
            editModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }

    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', function() {
            editModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }

    // Close modal when clicking outside
    if (editModal) {
        editModal.addEventListener('click', function(e) {
            if (e.target === editModal) {
                editModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    }
    const editModal = document.getElementById('editModal');
    const editToggleBtn = document.getElementById('editToggleBtn');
    const closeEditModal = document.getElementById('closeEditModal');
    const cancelEditBtn = document.getElementById('cancelEditBtn');

    if (editToggleBtn) {
        editToggleBtn.addEventListener('click', function() {
            editModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        });
    }

    if (closeEditModal) {
        closeEditModal.addEventListener('click', function() {
            editModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }

    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', function() {
            editModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }

    // Close modal when clicking outside
    if (editModal) {
        editModal.addEventListener('click', function(e) {
            if (e.target === editModal) {
                editModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    }

    // Enhanced form validation with real-time feedback
    const form = document.querySelector('.profile-edit-form');
    if (form) {
        const inputs = form.querySelectorAll('input, textarea');

        // Real-time validation
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });

            input.addEventListener('input', function() {
                clearFieldError(this);
            });
        });

        form.addEventListener('submit', function(e) {
            let isValid = true;

            inputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });

            if (!isValid) {
                e.preventDefault();
                return false;
            }

            // Show loading state
            const submitBtn = form.querySelector('.btn-save');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                submitBtn.disabled = true;
            }
        });
    }
});

function validateField(field) {
    const value = field.value.trim();
    const fieldName = field.name;
    let isValid = true;
    let errorMessage = '';

    // Clear previous error
    clearFieldError(field);

    switch (fieldName) {
        case 'fullname':
            if (value.length < 2) {
                errorMessage = 'Full name must be at least 2 characters long.';
                isValid = false;
            } else if (value.length > 100) {
                errorMessage = 'Full name must not exceed 100 characters.';
                isValid = false;
            }
            break;

        case 'email':
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                errorMessage = 'Please enter a valid email address.';
                isValid = false;
            }
            break;

        case 'phone':
            const phoneRegex = /^(09|\+639|9)[0-9]{9}$|^(02|\+632|2)[0-9]{7,8}$/;
            if (!phoneRegex.test(value.replace(/[-\s]/g, ''))) {
                errorMessage = 'Please enter a valid Philippine phone number.';
                isValid = false;
            }
            break;

        case 'address':
            if (value.length > 500) {
                errorMessage = 'Address must not exceed 500 characters.';
                isValid = false;
            }
            break;
    }

    if (!isValid) {
        showFieldError(field, errorMessage);
    }

    return isValid;
}

function showFieldError(field, message) {
    field.classList.add('field-error');

    // Create or update error message
    let errorElement = field.parentElement.querySelector('.field-error-message');
    if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.className = 'field-error-message';
        field.parentElement.appendChild(errorElement);
    }
    errorElement.textContent = message;
}

function clearFieldError(field) {
    field.classList.remove('field-error');
    const errorElement = field.parentElement.querySelector('.field-error-message');
    if (errorElement) {
        errorElement.remove();
    }
}
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                submitBtn.disabled = true;
            }
        });
    // Real-time phone number formatting
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');

            if (value.startsWith('09') && value.length >= 11) {
                value = value.substring(0, 11);
                e.target.value = value.replace(/(\d{4})(\d{3})(\d{4})/, '$1-$2-$3');
            } else if (value.startsWith('02') && value.length >= 10) {
                value = value.substring(0, 10);
                e.target.value = value.replace(/(\d{2})(\d{3})(\d{4})/, '($1) $2-$3');
            }
        });
    }

    // Auto-hide messages after 5 seconds
    setTimeout(function() {
        const messages = document.querySelectorAll('.success-message, .error-message');
        messages.forEach(msg => {
            msg.style.transition = 'opacity 0.5s ease';
            msg.style.opacity = '0';
            setTimeout(() => msg.remove(), 500);
        });
    }, 5000);
});

</body>
</html>
