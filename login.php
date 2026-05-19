<?php
// login.php
session_start();

// If the user is already authenticated, take them directly to the workspace
if (isset($_SESSION['user_id'])) {
    header("Location: chat.php");
    exit;
}

// Bring in our relational database connection string 
require_once 'config/db_connect.php';

$error_msg = '';

// Process incoming authentication entries
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error_msg = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email structure.";
    } else {
        try {
            // Find user records matching the entered email address
            $stmt = $pdo->prepare("SELECT id, first_name, last_name, password, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Verify if record exists and decrypt password string matches
            if ($user && password_verify($password, $user['password'])) {
                
                // Set system session variables across pages
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name']  = $user['last_name'];
                $_SESSION['role']       = $user['role'];

                // Direct them straight to the departmental hub
                header("Location: chat.php");
                exit;
            } else {
                $error_msg = "Invalid email address or password configuration.";
            }
        } catch (PDOException $e) {
            $error_msg = "Database connection fault: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTU CS Portal - Sign In</title>
    <!-- Direct Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Direct Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .input-group-text {
            border-right: none;
            background-color: #ffffff !important;
        }
        .form-control {
            border-left: none;
        }
        .form-control:focus {
            border-color: #dee2e6;
            box-shadow: none;
        }
        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control {
            border-color: #0d6efd; /* Theme Primary Blue */
        }
    </style>
</head>
<body>

<div class="container min-vh-100 d-flex flex-column justify-content-center py-5">
    
    <!-- Link back to index landing layout page -->
    <div class="row justify-content-center mb-3">
        <div class="col-12 col-lg-9 col-xl-7">
            <a href="index.php" class="text-decoration-none text-secondary fw-semibold small">
                <i class="bi bi-arrow-left-short fs-5 align-middle"></i> Back to Welcome Portal
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-7">
            <!-- Main visual card splitting logo panel and inputs -->
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="row g-0">
                    
                    <!-- Left Strip Column: Matches Register branding flow -->
                    <div class="col-md-5 bg-primary d-none d-md-flex flex-column justify-content-between p-5 text-white">
                        <div>
                            <div class="d-flex align-items-center mb-4">
                                <i class="bi bi-cpu fs-2 me-2"></i>
                                <span class="fw-bold tracking-wider text-uppercase small text-white-50">MMTU CS System</span>
                            </div>
                            <h3 class="fw-bold lh-sm">Welcome Back</h3>
                            <p class="small text-white-50 mt-2">Sign into your dashboard to catch up on assignments, tech bugs, and community departmental rooms.</p>
                        </div>
                        <div class="small text-white-50">
                            <i class="bi bi-shield-lock me-1"></i> Authorized Personnel Only
                        </div>
                    </div>

                    <!-- Right Strip Column: Form Credentials Area -->
                    <div class="col-md-7 bg-white p-4 p-sm-5 my-auto">
                        
                        <div class="mb-4">
                            <span class="badge bg-primary-subtle text-primary px-2.5 py-1.5 rounded text-uppercase tracking-wider fw-semibold mb-2 d-inline-block d-md-none">MMTU Portal</span>
                            <h2 class="fw-bold text-dark mb-1">Account Login</h2>
                            <p class="text-muted small">Enter your email and security password below.</p>
                        </div>

                        <!-- System Error Output -->
                        <?php if (!empty($error_msg)): ?>
                            <div class="alert alert-danger border-0 bg-danger-subtle text-danger small d-flex align-items-center rounded-3" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <div><?php echo htmlspecialchars($error_msg); ?></div>
                            </div>
                        <?php endif; ?>

                        <form action="login.php" method="POST">
                            
                            <!-- Email Input -->
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 border-light-subtle"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email" name="email" id="email" class="form-control bg-light-subtle" placeholder="name@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                </div>
                            </div>

                            <!-- Password Input -->
                            <div class="mb-4">
                                <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 border-light-subtle"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" name="password" id="password" class="form-control bg-light-subtle" placeholder="Enter security password" required>
                                </div>
                            </div>

                            <!-- Action Trigger Button -->
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary py-2.5 rounded-3 fw-semibold fs-6 shadow-sm">
                                    Log In <i class="bi bi-box-arrow-in-right ms-1"></i>
                                </button>
                            </div>

                            <!-- Bottom Navigation Swap Option -->
                            <div class="text-center mt-4">
                                <p class="small text-muted mb-0">Don't have an account yet? <a href="register.php" class="text-decoration-none fw-semibold">Register here</a></p>
                            </div>

                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Direct Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>