<?php
// Start a session to check if the user is already logged in
session_start();
if (isset($_SESSION['user_id'])) {
    // If they're already logged in, skip this page and go straight to the chat
    header("Location: chat.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTU - Computer Science Chat Hub</title>
    <!-- Direct Bootstrap 5 CSS Link -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Direct Bootstrap Icons Link -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container d-flex align-items-center justify-content-center min-vh-100">
    <div class="row align-items-center g-5 justify-content-center w-100">
        
        <!-- Left Side: Welcome Text and Branding -->
        <div class="col-12 col-lg-6 text-center text-lg-start">
            <div class="d-flex align-items-center justify-content-center justify-content-lg-start mb-3">
                <i class="bi bi-cpu text-primary fs-1 me-3"></i>
                <span class="badge bg-primary px-3 py-2 fs-6 fw-semibold text-uppercase">MMTU Portal</span>
            </div>
            
            <h1 class="display-4 fw-bold lh-1 mb-3 text-dark">
                Computer Science <br><span class="text-primary">Chat Hub</span>
            </h1>
            
            <p class="lead text-secondary mb-4">
                The official internal communication space for Milton Margai Technical University's computing divisions. Connect, collaborate on projects, and share knowledge across departments seamlessly.
            </p>
            
            <div class="d-grid gap-3 d-sm-flex justify-content-sm-center justify-content-lg-start">
                <a href="login.php" class="btn btn-primary btn-lg px-4 me-sm-2">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Log In
                </a>
                <a href="register.php" class="btn btn-outline-secondary btn-lg px-4">
                    <i class="bi bi-person-plus me-2"></i>Create Account
                </a>
            </div>
        </div>

        <!-- Right Side: Visual Sub-Department Feature Cards -->
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card shadow-lg border-0 rounded-4 p-2">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 text-muted text-uppercase small">Supported Programs</h5>
                    
                    <!-- CS Card -->
                    <div class="d-flex align-items-start mb-3 p-3 bg-light rounded-3">
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 me-3">
                            <i class="bi bi-code-square fs-4"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Computer Science</h6>
                            <small class="text-muted">Algorithms, data architecture, and computing theory.</small>
                        </div>
                    </div>

                    <!-- Software Eng Card -->
                    <div class="d-flex align-items-start mb-3 p-3 bg-light rounded-3">
                        <div class="p-2 bg-success-subtle text-success rounded-3 me-3">
                            <i class="bi bi-terminal fs-4"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Software Engineering</h6>
                            <small class="text-muted">Systems design, full-stack application creation, and testing.</small>
                        </div>
                    </div>

                    <!-- BIT Card -->
                    <div class="d-flex align-items-start p-3 bg-light rounded-3">
                        <div class="p-2 bg-warning-subtle text-warning rounded-3 me-3">
                            <i class="bi bi-graph-up-arrow fs-4"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Business Information Technology (BIT)</h6>
                            <small class="text-muted">Enterprise management systems, tech infrastructure, and workflows.</small>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>

<!-- Direct Bootstrap 5 JavaScript Link -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>