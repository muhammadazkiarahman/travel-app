<?php
session_start();
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Sistem Travel</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        html, body {
            height: 100%;
        }
        body.login-page {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .login-container {
            width: 100%;
            max-width: 400px;
        }
        .password-wrapper {
            position: relative;
        }
        .password-wrapper input {
            padding-right: 45px !important; 
        }
        .toggle-password-btn {
            position: absolute;
            right: 1px;
            top: 1px;
            bottom: 1px;
            width: 40px;
            background-color: transparent;
            border: none;
            cursor: pointer;
            background-image: url('assets/eye-open.png');
            background-repeat: no-repeat;
            background-position: center;
            background-size: 20px;
            font-size: 0; 
            color: transparent;
        }
        .toggle-password-btn.visible {
            background-image: url('assets/eye-close.png');
        }
    </style>
</head>
<body class="login-page" blur background="assets/login_bg.jpg" style="background-size: cover; background-position: center;">
    <div class="form-container login-container">
        <h2>Employee Request</h2>
        <?php 
        if(isset($_GET['error'])){
            echo '<p class="error-message">Username atau password salah!</p>';
        }
        ?>
        <form action="auth.php" method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required>
                    <button type="button" id="togglePassword" class="toggle-password-btn"></button>
                </div>
            </div>            
            <button type="submit" class="submit-btn">Login</button>
        </form>
    </div>
</body>
</html>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('visible');
        });
    }
});
</script>