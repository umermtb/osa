<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_POST) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Check teacher/admin credentials first
    $stmt = $conn->prepare("SELECT * FROM teachers WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        
        if ($user['role'] == 'teacher') {
            header('Location: teacher_dashboard.php');
        } else {
            header('Location: index.php');
        }
        exit;
    }
    
    // Check student credentials from students table
    $stmt = $conn->prepare("SELECT * FROM students WHERE phone = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($student && $student['password'] === $password) {
        $_SESSION['user_id'] = $student['id'];
        $_SESSION['username'] = $student['phone'];
        $_SESSION['name'] = $student['name'];
        $_SESSION['role'] = 'student';
        
        header('Location: student_dashboard.php');
        exit;
    }
    
    $error = 'Invalid credentials';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Orient Science Academy - Sadiqabad</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); 
            min-height: 100vh; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .logo-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        .logo-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }
        .logo-section::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.05) 50%, transparent 70%);
            animation: shimmer 3s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        @keyframes logoGlow {
            0%, 100% { 
                box-shadow: 0 5px 15px rgba(0,0,0,0.2), 0 0 0 0 rgba(255,255,255,0.4);
                transform: scale(1) rotateY(0deg);
            }
            50% { 
                box-shadow: 0 10px 25px rgba(0,0,0,0.3), 0 0 20px 5px rgba(255,255,255,0.2);
                transform: scale(1.05) rotateY(5deg);
            }
        }
        @keyframes logoFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }
        @keyframes textGlow {
            0%, 100% { text-shadow: 0 0 10px rgba(255,255,255,0.3); }
            50% { text-shadow: 0 0 20px rgba(255,255,255,0.6); }
        }
        .form-section {
            padding: 2rem;
        }
        .logo-img {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            animation: logoGlow 3s ease-in-out infinite, logoFloat 4s ease-in-out infinite;
            position: relative;
            z-index: 2;
            transition: all 0.3s ease;
        }
        .logo-img:hover {
            transform: scale(1.1) rotateY(10deg);
        }
        .logo-img img {
            transition: all 0.3s ease;
        }
        .logo-img:hover img {
            transform: rotate(5deg);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .academy-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            animation: textGlow 2s ease-in-out infinite;
            position: relative;
            z-index: 2;
        }
        .academy-subtitle {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
            z-index: 2;
        }
        .logo-section .fas {
            transition: all 0.3s ease;
        }
        .logo-section .text-center:hover .fas {
            transform: scale(1.2) rotateY(15deg);
            text-shadow: 0 0 15px rgba(255,255,255,0.5);
        }
    </style>
</head>
<body class="d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10">
                <div class="login-container">
                    <div class="row g-0">
                        <!-- Logo Section -->
                        <div class="col-md-5 logo-section d-flex flex-column justify-content-center text-center">
                            <div class="logo-img">
                                <img src="images/orientLogo.png" alt="Orient Science Academy" style="width: 120px; height:120px; object-fit: contain;">
                            </div>
                            <h2 class="academy-title">Orient Science Academy</h2>
                            <p class="academy-subtitle">MTB Schools & Colleges, Sadiqabad</p>
             
                        </div>
                        
                        <!-- Form Section -->
                        <div class="col-md-7 form-section">
                            <div class="mb-4">
                                <h3 class="text-dark mb-2">Welcome Back!</h3>                             
                            </div>



                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Username / Phone Number</label>
                                    <input type="text" class="form-control" name="username" placeholder="Enter your username or phone" required>
                                    
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Password</label>
                                    <input type="password" class="form-control" name="password" placeholder="Enter your password" required>
                                </div>
                                
                                <button type="submit" class="btn btn-login text-white w-100 mb-3">
                                    <i class="fas fa-sign-in-alt me-2"></i>Sign In to Academy
                                </button>
                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Add some interactive effects
        document.querySelector('.btn-login').addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        document.querySelector('.btn-login').addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
        
        <?php if ($error): ?>
        Swal.fire({
            icon: 'error',
            title: 'Login Failed',
            text: '<?= htmlspecialchars($error) ?>',
            confirmButtonColor: '#667eea'
        });
        <?php endif; ?>
    </script>
</body>
</html>