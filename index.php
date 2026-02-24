<?php
require 'database/config.php';
session_start();

if (isset($_POST['login_submit'])) {
    $loginInput = $_POST['login_input'];
    $password   = $_POST['login_password'];

    // Ensure the column names in the DB are correct
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? OR username=?");
    $stmt->execute([$loginInput, $loginInput]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']    = $user['user_id'];
        $_SESSION['user_name']  = $user['name'];
        $_SESSION['user_role']  = $user['role'];

        if ($user['role'] == 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: dashboard.php");
        }
        exit;
    } else {
        $error = "Incorrect Username/Email or Password";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - e-UisMerch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Additional CSS for Logo */
        .login-logo {
            width: 150px; /* Center logo size */
            height: auto;
            margin-bottom: 20px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        .navbar-logo {
            height: 40px; /* Navbar logo size */
            width: auto;
            margin-right: 10px;
        }
        /* Footer adjustments */
        footer {
            background-color: #fff; /* White background for footer */
        }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100"> 
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="#">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="navbar-logo"> 
            e-UisMerch
        </a>
    </div>
</nav>

<div class="container mt-5 flex-grow-1"> <div class="row justify-content-center">
        <div class="col-md-5">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="login-logo">
            <div class="card shadow border-0"> 
                <div class="card-header bg-success text-white text-center"> 
                    <h4 class="mb-0">Login Account</h4>
                </div>
                
                <div class="card-body p-4">
                    <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Username or Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <input type="text" name="login_input" class="form-control" placeholder="Enter Username or Email" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                <input type="password" name="login_password" id="login_password" class="form-control" placeholder="Enter Password" required>
                                <span class="input-group-text" id="togglePassword" style="cursor: pointer;">
                                    <i class="fa fa-eye" id="eyeIcon"></i>
                                </span>
                            </div>
                        </div>
                        <button type="submit" name="login_submit" class="btn btn-success w-100 fw-bold">Login</button> 
                    </form>
                </div>
                
                <div class="card-footer text-center bg-white">
                    Don't have an account? <a href="register.php" class="text-success fw-bold">Register</a>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="text-center mt-5 py-4 text-muted border-top">
    <div class="container">
        <p class="mb-2">
            <a href="#" class="text-decoration-none text-success fw-bold">About Us</a>
            <span class="mx-2">|</span>
            <a href="#" class="text-decoration-none text-success fw-bold">Contact</a>
        </p>
        <p class="mb-0">
            &copy; <?php echo date("Y"); ?> <strong>Universiti Islam Selangor</strong>. All rights reserved.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('login_password');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {
        // Toggle the type attribute
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        // Toggle the eye icon
        eyeIcon.classList.toggle('fa-eye');
        eyeIcon.classList.toggle('fa-eye-slash');
    });
</script>
</body>
</html>