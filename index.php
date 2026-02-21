<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Leave empty for XAMPP default
define('DB_NAME', 'pharmacy_db');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Handle Login
$login_error = '';
if (isset($_POST['login_submit'])) {
    $email = mysqli_real_escape_string($conn, $_POST['login_email']);
    $password = $_POST['login_password'];
    
    if (empty($email) || empty($password)) {
        $login_error = "Please enter email and password";
    } else {
        $query = "SELECT id, username, email, password FROM users WHERE email = '$email' OR username = '$email'";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                
                header("Location: index.php");
                exit();
            } else {
                $login_error = "Invalid password";
            }
        } else {
            $login_error = "User not found";
        }
    }
}

// Handle Registration
$register_error = '';
$register_success = '';
if (isset($_POST['register_submit'])) {
    $username = mysqli_real_escape_string($conn, $_POST['reg_username']);
    $email = mysqli_real_escape_string($conn, $_POST['reg_email']);
    $password = $_POST['reg_password'];
    $confirm_password = $_POST['reg_confirm_password'];
    $full_name = mysqli_real_escape_string($conn, $_POST['reg_full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['reg_phone']);
    
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $register_error = "All fields are required";
    } elseif ($password !== $confirm_password) {
        $register_error = "Passwords do not match";
    } elseif (strlen($password) < 6) {
        $register_error = "Password must be at least 6 characters";
    } else {
        $check_query = "SELECT id FROM users WHERE email = '$email' OR username = '$username'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $register_error = "Username or email already exists";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_query = "INSERT INTO users (username, email, password, full_name, phone) VALUES ('$username', '$email', '$hashed_password', '$full_name', '$phone')";
            
            if (mysqli_query($conn, $insert_query)) {
                $register_success = "Registration successful! You can now login.";
            } else {
                $register_error = "Registration failed: " . mysqli_error($conn);
            }
        }
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Fetch products from database
$products_query = "SELECT * FROM products LIMIT 4";
$products_result = mysqli_query($conn, $products_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediLife Pharmacy - Your Health Our Priority</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f4f7fc;
        }

        /* Header */
        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e50;
        }

        .logo span {
            color: #27ae60;
        }

        .nav a {
            margin: 0 1.5rem;
            text-decoration: none;
            color: #2c3e50;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav a:hover {
            color: #27ae60;
        }

        .nav a.active {
            color: #27ae60;
            border-bottom: 2px solid #27ae60;
        }

        .auth-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: #f0f9f4;
            padding: 0.5rem 1rem;
            border-radius: 30px;
        }

        .user-name {
            color: #27ae60;
            font-weight: 500;
        }

        .user-name i {
            margin-right: 0.5rem;
        }

        .login-btn, .register-btn, .logout-btn {
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
            border: none;
            font-size: 1rem;
        }

        .login-btn {
            background: transparent;
            color: #27ae60;
            border: 2px solid #27ae60;
        }

        .login-btn:hover {
            background: #27ae60;
            color: white;
        }

        .register-btn {
            background: #27ae60;
            color: white;
            border: none;
        }

        .register-btn:hover {
            background: #219a52;
        }

        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
        }

        .logout-btn:hover {
            background: #c0392b;
        }

        .cart-btn {
            background: #27ae60;
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow: auto;
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 400px;
            position: relative;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .close {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            font-weight: bold;
            color: #7f8c8d;
            cursor: pointer;
        }

        .close:hover {
            color: #27ae60;
        }

        .modal h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
        }

        .modal .form-group {
            margin-bottom: 20px;
        }

        .modal label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }

        .modal input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        .modal input:focus {
            outline: none;
            border-color: #27ae60;
        }

        .modal button {
            width: 100%;
            padding: 12px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .modal button:hover {
            background: #219a52;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .switch-modal {
            text-align: center;
            margin-top: 20px;
            color: #7f8c8d;
        }

        .switch-modal a {
            color: #27ae60;
            text-decoration: none;
            cursor: pointer;
        }

        .switch-modal a:hover {
            text-decoration: underline;
        }

        /* Hero Section */
        .hero {
            margin-top: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 4rem 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: white;
        }

        .hero-content h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .shop-now-btn {
            background: white;
            color: #2c3e50;
            border: none;
            padding: 1rem 2.5rem;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .shop-now-btn:hover {
            transform: translateY(-3px);
        }

        .hero-image {
            width: 40%;
            border-radius: 10px;
        }

        /* Features */
        .features {
            padding: 4rem 5%;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
            background: white;
        }

        .feature {
            text-align: center;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .feature i {
            font-size: 2.5rem;
            color: #27ae60;
            margin-bottom: 1rem;
        }

        .feature h3 {
            margin-bottom: 0.5rem;
            color: #2c3e50;
        }

        .feature p {
            color: #7f8c8d;
        }

        /* Categories */
        .categories {
            padding: 4rem 5%;
            background: #f4f7fc;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 3rem;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }

        .category-card {
            background: white;
            padding: 2rem;
            text-align: center;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(39, 174, 96, 0.2);
        }

        .category-card i {
            font-size: 3rem;
            color: #27ae60;
            margin-bottom: 1rem;
        }

        .category-card h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .category-card p {
            color: #7f8c8d;
        }

        /* Products */
        .products {
            padding: 4rem 5%;
            background: white;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }

        .product-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(39, 174, 96, 0.2);
        }

        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .product-info {
            padding: 1.5rem;
        }

        .product-title {
            font-size: 1.2rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .product-price {
            color: #27ae60;
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .add-to-cart {
            background: #27ae60;
            color: white;
            border: none;
            padding: 0.8rem;
            width: 100%;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.3s;
        }

        .add-to-cart:hover {
            background: #219a52;
        }

        /* Newsletter */
        .newsletter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 4rem 5%;
            text-align: center;
            color: white;
        }

        .newsletter h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .newsletter p {
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .newsletter-form {
            max-width: 500px;
            margin: 0 auto;
            display: flex;
            gap: 1rem;
        }

        .newsletter-form input {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 30px;
            outline: none;
        }

        .newsletter-form button {
            background: #2c3e50;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 30px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .newsletter-form button:hover {
            background: #1e2b38;
        }

        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 4rem 5% 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 3rem;
            margin-bottom: 3rem;
        }

        .footer-section h3 {
            margin-bottom: 1.5rem;
            color: #27ae60;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.8rem;
        }

        .footer-section a {
            color: #ecf0f1;
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-section a:hover {
            color: #27ae60;
        }

        .social-links {
            display: flex;
            gap: 1rem;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
        }

        .social-links a:hover {
            background: #27ae60;
        }

        .copyright {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #34495e;
            color: #bdc3c7;
        }

        @media (max-width: 1024px) {
            .features,
            .category-grid,
            .product-grid,
            .footer-content {
                grid-template-columns: repeat(2, 1fr);
            }

            .hero {
                flex-direction: column;
                text-align: center;
            }

            .hero-image {
                width: 80%;
                margin-top: 2rem;
            }
        }

        @media (max-width: 768px) {
            .nav {
                display: none;
            }

            .features,
            .category-grid,
            .product-grid,
            .footer-content {
                grid-template-columns: 1fr;
            }

            .newsletter-form {
                flex-direction: column;
            }

            .auth-section {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">MediLife <span>Pharmacy</span></div>
        <nav class="nav">
            <a href="index.php" class="active">Home</a>
            <a href="#">Medicine</a>
            <a href="#">Health Care</a>
            <a href="#">About Us</a>
        </nav>
        <div class="auth-section">
            <?php if(isset($_SESSION['user_id'])): ?>
                <!-- User is logged in -->
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <a href="?logout=1" class="logout-btn">Logout</a>
            <?php else: ?>
                <!-- User is not logged in -->
                <button onclick="openLoginModal()" class="login-btn">Login</button>
                <button onclick="openRegisterModal()" class="register-btn">Register</button>
            <?php endif; ?>
            <button class="cart-btn"><i class="fas fa-shopping-cart"></i> Cart (0)</button>
        </div>
    </header>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeLoginModal()">&times;</span>
            <h2><i class="fas fa-lock"></i> Login</h2>
            
            <?php if($login_error): ?>
                <div class="error"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="login_email">Email or Username</label>
                    <input type="text" id="login_email" name="login_email" required>
                </div>
                
                <div class="form-group">
                    <label for="login_password">Password</label>
                    <input type="password" id="login_password" name="login_password" required>
                </div>
                
                <button type="submit" name="login_submit">Login</button>
            </form>
            
            <div class="switch-modal">
                Don't have an account? <a onclick="switchToRegister()">Register here</a>
            </div>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeRegisterModal()">&times;</span>
            <h2><i class="fas fa-user-plus"></i> Create Account</h2>
            
            <?php if($register_error): ?>
                <div class="error"><?php echo $register_error; ?></div>
            <?php endif; ?>
            
            <?php if($register_success): ?>
                <div class="success"><?php echo $register_success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="reg_full_name">Full Name</label>
                    <input type="text" id="reg_full_name" name="reg_full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="reg_username">Username</label>
                    <input type="text" id="reg_username" name="reg_username" required>
                </div>
                
                <div class="form-group">
                    <label for="reg_email">Email</label>
                    <input type="email" id="reg_email" name="reg_email" required>
                </div>
                
                <div class="form-group">
                    <label for="reg_phone">Phone Number</label>
                    <input type="tel" id="reg_phone" name="reg_phone">
                </div>
                
                <div class="form-group">
                    <label for="reg_password">Password (min. 6 characters)</label>
                    <input type="password" id="reg_password" name="reg_password" required>
                </div>
                
                <div class="form-group">
                    <label for="reg_confirm_password">Confirm Password</label>
                    <input type="password" id="reg_confirm_password" name="reg_confirm_password" required>
                </div>
                
                <button type="submit" name="register_submit">Register</button>
            </form>
            
            <div class="switch-modal">
                Already have an account? <a onclick="switchToLogin()">Login here</a>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Your Health Is Our Priority</h1>
            <p>Quality medicines and healthcare products delivered to your doorstep</p>
            <a href="#" class="shop-now-btn">Shop Now</a>
        </div>
        <img src="https://images.unsplash.com/photo-1587854692152-cbe660dbde88?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" alt="Pharmacy" class="hero-image">
    </section>

    <!-- Features -->
    <section class="features">
        <div class="feature">
            <i class="fas fa-truck"></i>
            <h3>Free Delivery</h3>
            <p>On orders above $50</p>
        </div>
        <div class="feature">
            <i class="fas fa-clock"></i>
            <h3>24/7 Service</h3>
            <p>Always here for you</p>
        </div>
        <div class="feature">
            <i class="fas fa-shield-alt"></i>
            <h3>100% Genuine</h3>
            <p>Quality assured products</p>
        </div>
        <div class="feature">
            <i class="fas fa-phone-alt"></i>
            <h3>Expert Support</h3>
            <p>Qualified pharmacists</p>
        </div>
    </section>

    <!-- Categories -->
    <section class="categories">
        <h2 class="section-title">Shop by Category</h2>
        <div class="category-grid">
            <div class="category-card">
                <i class="fas fa-pills"></i>
                <h3>Medicines</h3>
                <p>Prescription & OTC</p>
            </div>
            <div class="category-card">
                <i class="fas fa-heartbeat"></i>
                <h3>Healthcare</h3>
                <p>Vitamins & Supplements</p>
            </div>
            <div class="category-card">
                <i class="fas fa-baby"></i>
                <h3>Baby Care</h3>
                <p>Diapers & Foods</p>
            </div>
            <div class="category-card">
                <i class="fas fa-first-aid"></i>
                <h3>First Aid</h3>
                <p>Emergency supplies</p>
            </div>
        </div>
    </section>

    <!-- Products -->
    <section class="products">
        <h2 class="section-title">Popular Products</h2>
        <div class="product-grid">
            <?php if(isset($products_result) && mysqli_num_rows($products_result) > 0): ?>
                <?php while($product = mysqli_fetch_assoc($products_result)): ?>
                <div class="product-card">
                    <img src="<?php echo htmlspecialchars($product['image_url'] ?? 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80'); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="product-image">
                    <div class="product-info">
                        <h3 class="product-title"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                        <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                        <button class="add-to-cart" onclick="handleAddToCart(<?php echo $product['id']; ?>)">Add to Cart</button>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <!-- Static products if no database data -->
                <div class="product-card">
                    <img src="https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" alt="Product" class="product-image">
                    <div class="product-info">
                        <h3 class="product-title">Paracetamol 500mg</h3>
                        <div class="product-price">$9.99</div>
                        <button class="add-to-cart" onclick="handleAddToCart(1)">Add to Cart</button>
                    </div>
                </div>
                <div class="product-card">
                    <img src="https://images.unsplash.com/photo-1471864190281-a93a3070b6de?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" alt="Product" class="product-image">
                    <div class="product-info">
                        <h3 class="product-title">Vitamin C 1000mg</h3>
                        <div class="product-price">$19.99</div>
                        <button class="add-to-cart" onclick="handleAddToCart(2)">Add to Cart</button>
                    </div>
                </div>
                <div class="product-card">
                    <img src="https://images.unsplash.com/photo-1584017911766-d451b3d0e843?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" alt="Product" class="product-image">
                    <div class="product-info">
                        <h3 class="product-title">First Aid Kit</h3>
                        <div class="product-price">$29.99</div>
                        <button class="add-to-cart" onclick="handleAddToCart(3)">Add to Cart</button>
                    </div>
                </div>
                <div class="product-card">
                    <img src="https://images.unsplash.com/photo-1550572017-edd951b55104?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" alt="Product" class="product-image">
                    <div class="product-info">
                        <h3 class="product-title">Amoxicillin 250mg</h3>
                        <div class="product-price">$24.99</div>
                        <button class="add-to-cart" onclick="handleAddToCart(4)">Add to Cart</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Newsletter -->
    <section class="newsletter">
        <h2>Subscribe to Our Newsletter</h2>
        <p>Get health tips and special offers directly in your inbox</p>
        <div class="newsletter-form">
            <input type="email" placeholder="Enter your email" id="newsletter-email">
            <button onclick="subscribeNewsletter()">Subscribe</button>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>About Us</h3>
                <p>MediLife Pharmacy is your trusted healthcare partner, providing quality medicines and healthcare products since 2020.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="#">Medicines</a></li>
                    <li><a href="#">Health Care</a></li>
                    <li><a href="#">About Us</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact Info</h3>
                <ul>
                    <li><i class="fas fa-phone"></i> +1 234 567 890</li>
                    <li><i class="fas fa-envelope"></i> info@medilife.com</li>
                    <li><i class="fas fa-map-marker"></i> 123 Health Street, NY</li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Follow Us</h3>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin"></i></a>
                </div>
            </div>
        </div>
        <div class="copyright">
            <p>&copy; 2024 MediLife Pharmacy. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Get modals
        var loginModal = document.getElementById('loginModal');
        var registerModal = document.getElementById('registerModal');

        // Open Login Modal
        function openLoginModal() {
            loginModal.style.display = "block";
            if(registerModal.style.display === "block") {
                registerModal.style.display = "none";
            }
        }

        // Close Login Modal
        function closeLoginModal() {
            loginModal.style.display = "none";
        }

        // Open Register Modal
        function openRegisterModal() {
            registerModal.style.display = "block";
            if(loginModal.style.display === "block") {
                loginModal.style.display = "none";
            }
        }

        // Close Register Modal
        function closeRegisterModal() {
            registerModal.style.display = "none";
        }

        // Switch from Login to Register
        function switchToRegister() {
            loginModal.style.display = "none";
            registerModal.style.display = "block";
        }

        // Switch from Register to Login
        function switchToLogin() {
            registerModal.style.display = "none";
            loginModal.style.display = "block";
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target == loginModal) {
                loginModal.style.display = "none";
            }
            if (event.target == registerModal) {
                registerModal.style.display = "none";
            }
        }

        // Handle Add to Cart
        function handleAddToCart(productId) {
            <?php if(isset($_SESSION['user_id'])): ?>
                alert('Product added to cart! Product ID: ' + productId);
            <?php else: ?>
                if(confirm('Please login to add items to cart')) {
                    openLoginModal();
                }
            <?php endif; ?>
        }

        // Handle Newsletter Subscription
        function subscribeNewsletter() {
            const email = document.getElementById('newsletter-email').value;
            if(email) {
                alert('Thank you for subscribing to our newsletter!');
                document.getElementById('newsletter-email').value = '';
            } else {
                alert('Please enter your email address');
            }
        }

        // Auto-show modals if there are errors
        <?php if($login_error): ?>
            window.onload = function() {
                openLoginModal();
            }
        <?php endif; ?>

        <?php if($register_error || $register_success): ?>
            window.onload = function() {
                openRegisterModal();
            }
        <?php endif; ?>
    </script>
</body>
</html>