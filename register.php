<?php
// register.php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: chat.php");
    exit;
}

require_once 'config/db_connect.php';

$error_msg = '';
$success_msg = '';

try {
    $dept_stmt = $pdo->query("SELECT id, dept_name FROM departments ORDER BY id ASC");
    $departments = $dept_stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching departments: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_number     = trim($_POST['id_number']);
    $first_name    = trim($_POST['first_name']);
    $last_name     = trim($_POST['last_name']);
    $email         = trim($_POST['email']);
    $password      = $_POST['password'];
    $confirm_pass  = $_POST['confirm_password'];
    $department_id = $_POST['department_id'];

    if (empty($id_number) || empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($department_id)) {
        $error_msg = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } elseif ($password !== $confirm_pass) {
        $error_msg = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_msg = "Password must be at least 6 characters long.";
    } else {
        try {
            $check_id = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
            $check_id->execute([$id_number]);
            
            $check_email = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check_email->execute([$email]);

            if ($check_id->rowCount() > 0) {
                $error_msg = "This ID Number is already registered.";
            } elseif ($check_email->rowCount() > 0) {
                $error_msg = "This Email address is already registered.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $insert_sql = "INSERT INTO users (id_number, first_name, last_name, email, password, department_id, role) 
                               VALUES (?, ?, ?, ?, ?, ?, 'student')";
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->execute([$id_number, $first_name, $last_name, $email, $hashed_password, $department_id]);

                $success_msg = "Registration successful! You can now log in.";
            }
        } catch (PDOException $e) {
            $error_msg = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTU CS Portal - Register</title>
    <!-- Direct Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Direct Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        /* Smooth subtle background to match the clean index style */
        body {
            background-color: #f8f9fa;
        }
        /* Custom adjustment to blend input groups with the clean card borders */
        .input-group-text {
            border-right: none;
            background-color: #ffffff !important;
        }
        .form-control, .form-select {
            border-left: none;
        }
        .form-control:focus, .form-select:focus {
            border-color: #dee2e6;
            box-shadow: none;
        }
        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control,
        .input-group:focus-within .form-select {
            border-color: #0d6efd; /* Bootstrap Primary Blue */
        }
    </style>
</head>
<body>

<div class="container min-vh-100 d-flex flex-column justify-content-center py-5">
    
    <!-- Navigation row back to the index page -->
    <div class="row justify-content-center mb-3">
        <div class="col-12 col-lg-10 col-xl-8">
            <a href="index.php" class="text-decoration-none text-secondary fw-semibold small">
                <i class="bi bi-arrow-left-short fs-5 align-middle"></i> Back to Welcome Portal
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-10 col-xl-8">
            <!-- Main Content Container splitting branding and form cleanly -->
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="row g-0">
                    
                    <!-- Left Column: Visual Brand Strip matching the entry page -->
                    <div class="col-md-5 bg-primary d-none d-md-flex flex-column justify-content-between p-5 text-white">
                        <div>
                            <div class="d-flex align-items-center mb-4">
                                <i class="bi bi-cpu fs-2 me-2"></i>
                                <span class="fw-bold tracking-wider text-uppercase small text-white-50">MMTU CS System</span>
                            </div>
                            <h3 class="fw-bold lh-sm">Join Our Digital Campus</h3>
                            <p class="small text-white-50 mt-2">Create an account to gain access to exclusive departmental group chats and real-time community channels.</p>
                        </div>
                        <div class="small text-white-50">
                            <i class="bi bi-shield-lock me-1"></i> Secure Internal Network
                        </div>
                    </div>

                    <!-- Right Column: Registration Input Interface -->
                    <div class="col-md-7 bg-white p-4 p-sm-5">
                        
                        <div class="mb-4">
                            <span class="badge bg-primary-subtle text-primary px-2.5 py-1.5 rounded text-uppercase tracking-wider fw-semibold mb-2 d-inline-block d-md-none">MMTU Portal</span>
                            <h2 class="fw-bold text-dark mb-1">Create Account</h2>
                            <p class="text-muted small">Fill out your profile details to register.</p>
                        </div>

                        <!-- Error Banner -->
                        <?php if (!empty($error_msg)): ?>
                            <div class="alert alert-danger border-0 bg-danger-subtle text-danger small d-flex align-items-center rounded-3" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <div><?php echo htmlspecialchars($error_msg); ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Success Banner -->
                        <?php if (!empty($success_msg)): ?>
                            <div class="alert alert-success border-0 bg-success-subtle text-success small d-flex align-items-center rounded-3" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i>
                                <div>
                                    <?php echo htmlspecialchars($success_msg); ?> 
                                    <a href="login.php" class="alert-link fw-bold">Login here</a>.
                                </div>
                            </div>
                        <?php endif; ?>

                        <form action="register.php" method="POST">
                            
                            <!-- First Name & Last Name Split Row -->
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <label for="first_name" class="form-label small fw-semibold text-secondary">First Name</label>
                                    <input type="text" name="first_name" id="first_name" class="form-control bg-light-subtle rounded-3" placeholder="John" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" required>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label for="last_name" class="form-label small fw-semibold text-secondary">Last Name</label>
                                    <input type="text" name="last_name" id="last_name" class="form-control bg-light-subtle rounded-3" placeholder="Kamara" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" required>
                                </div>
                            </div>

                            <!-- University ID String -->
                            <div class="mb-3">
                                <label for="id_number" class="form-label small fw-semibold text-secondary">Student / Staff ID Number</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 border-light-subtle"><i class="bi bi-card-text text-muted"></i></span>
                                    <input type="text" name="id_number" id="id_number" class="form-control bg-light-subtle" placeholder="e.g. MMTU-CS-2026-01" value="<?php echo isset($_POST['id_number']) ? htmlspecialchars($_POST['id_number']) : ''; ?>" required>
                                </div>
                            </div>

                            <!-- Email Endpoint -->
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 border-light-subtle"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email" name="email" id="email" class="form-control bg-light-subtle" placeholder="username@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                </div>
                            </div>

                            <!-- Department Dropdown Selection Menu -->
                            <div class="mb-3">
                                <label for="department_id" class="form-label small fw-semibold text-secondary">Department Track</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 border-light-subtle"><i class="bi bi-building text-muted"></i></span>
                                    <select name="department_id" id="department_id" class="form-select bg-light-subtle" required>
                                        <option value="" disabled selected>Choose your computer track...</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>" <?php echo (isset($_POST['department_id']) && $_POST['department_id'] == $dept['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($dept['dept_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Security Password -->
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 border-light-subtle"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" name="password" id="password" class="form-control bg-light-subtle" placeholder="At least 6 characters" required>
                                </div>
                            </div>

                            <!-- Confirm Security Password Match Verification -->
                            <div class="mb-4">
                                <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm Password</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 border-light-subtle"><i class="bi bi-shield-lock text-muted"></i></span>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control bg-light-subtle" placeholder="Repeat password" required>
                                </div>
                            </div>

                            <!-- Form Action Button -->
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary py-2.5 rounded-3 fw-semibold fs-6 shadow-sm">
                                    Create Account<i class="bi bi-arrow-right-short fs-5 align-middle ms-1"></i>
                                </button>
                            </div>

                            <!-- Bottom Action Footnote -->
                            <div class="text-center mt-4">
                                <p class="small text-muted mb-0">Already registered? <a href="login.php" class="text-decoration-none fw-semibold">Log In here</a></p>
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