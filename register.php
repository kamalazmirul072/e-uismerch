<?php
require 'database/config.php';
session_start();

if(isset($_POST['register_submit'])){
    $name     = $_POST['register_name'];
    $username = $_POST['register_username'];
    $email    = $_POST['register_email'];
    $password = password_hash($_POST['register_password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? OR email=?");
    $stmt->execute([$username,$email]);
    if($stmt->rowCount()>0) $error="Username or Email already exists!";
    else{
        $stmt=$pdo->prepare("INSERT INTO users (name,username,email,password,role) VALUES (?,?,?,?, 'user')");
        if($stmt->execute([$name,$username,$email,$password])){
            header("Location: index.php"); exit;
        } else $error="Registration failed!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - e-UisMerch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS yang sama dengan login.php untuk konsistensi */
        .login-logo {
            width: 150px;
            height: auto;
            margin-bottom: 20px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        .navbar-logo {
            height: 40px;
            width: auto;
            margin-right: 10px;
        }
        footer {
            background-color: #fff;
        }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="login.php">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="navbar-logo">
            e-UisMerch
        </a>
    </div>
</nav>

<div class="container mt-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <img src="uploads/components/logo_uis.png" alt="UIS Logo" class="login-logo">
            
            <div class="card shadow border-0">
                <div class="card-header bg-success text-white text-center">
                    <h4 class="mb-0">Create Account</h4>
                </div>
                
                <div class="card-body p-4">
                    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <input type="text" name="register_name" class="form-control" placeholder="Enter Full Name" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-id-badge"></i></span>
                                <input type="text" name="register_username" class="form-control" placeholder="Choose a Username" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                                <input type="email" name="register_email" class="form-control" placeholder="Enter Email Address" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                                <input type="password" name="register_password" id="register_password" class="form-control" placeholder="Create Password" required>
                                <span class="input-group-text" id="togglePassword" style="cursor: pointer;">
                                    <i class="fa fa-eye" id="eyeIcon"></i>
                                </span>
                            </div>
                        </div>

                        <button type="submit" name="register_submit" class="btn btn-success w-100 fw-bold">Register</button>
                    </form>
                </div>
                
                <div class="card-footer text-center bg-white">
                    Already have an account? <a href="index.php" class="text-success fw-bold">Login</a>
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
    const passwordInput = document.getElementById('register_password');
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