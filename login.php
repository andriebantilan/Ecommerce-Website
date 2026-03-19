<?php
session_start();

$demo_email = "bantilan@gmail.com";
$demo_password = "bantilan123";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = $_POST['email'];
    $password = $_POST['password'];

    if($email === $demo_email && $password === $demo_password){

        $_SESSION['user'] = [
            'email' => $email,
            'fullname' => 'Andrie Bantilan',
            'phone' => '09123456789',
            'address' => 'Manila, Philippines'
        ];

        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', sans-serif;
}

body {
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: linear-gradient(135deg, #8B4513, #654321);
}

.login-container {
    background: rgba(255, 255, 255, 0.95);
    padding: 40px;
    border-radius: 15px;
    width: 100%;
    max-width: 380px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    text-align: center;
}

.login-logo {
    width: 80px;
    margin-bottom: 10px;
    border-radius: 50%;
}

h2 {
    margin-bottom: 5px;
    color: #8b4513;
}

.subtitle {
    font-size: 14px;
    color: #8b4513;
    margin-bottom: 20px;
}

.error {
    background: #d2b48c;
    color: #8b4513;
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.form-group {
    text-align: left;
    margin-bottom: 15px;
}

label {
    font-size: 14px;
    display: block;
    margin-bottom: 5px;
}

input {
    width: 100%;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #8b4513;
    outline: none;
    transition: 0.3s;
}

input:focus {
    border-color: #a0771f;
    box-shadow: 0 0 5px rgba(160, 119, 31, 0.5);
}

.password-wrapper {
    position: relative;
}

.toggle-password {
    position: absolute;
    right: 10px;
    top: 35px;
    cursor: pointer;
    font-size: 12px;
    color: #8b4513;
}

button {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 8px;
    background: #a0771f;
    color: white;
    font-size: 16px;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    background: #8e5c17;
}

@media(max-width: 400px){
    .login-container {
        padding: 25px;
    }
}
</style>

</head>
<body>

<div class="login-container">

    <img src="images/coffee_logo.jpg" alt="Logo" class="login-logo">

    <h2>Login</h2>
    <p class="subtitle">Login to your account</p>

    <?php if(!empty($error)) { echo "<div class='error'>$error</div>"; } ?>

    <form method="post">

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="username@gmail.com" required>
        </div>

        <div class="form-group password-wrapper">
            <label>Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
            <span class="toggle-password" onclick="togglePassword()">Show</span>
        </div>

        <button type="submit">Login</button>

    </form>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");
    const toggle = document.querySelector(".toggle-password");

    if (password.type === "password") {
        password.type = "text";
        toggle.textContent = "Hide";
    } else {
        password.type = "password";
        toggle.textContent = "Show";
    }
}
</script>

</body>
</html>