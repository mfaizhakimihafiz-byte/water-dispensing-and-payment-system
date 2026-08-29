<?php
// login.php
session_start();
require_once 'db.php';

$error = '';

// If already logged in as Admin, redirect directly to index.php
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        try {
            // Check username in users table
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                // Fetch password from 'password_hash' column (or fallback to 'password')
                $db_password = $user['password_hash'] ?? $user['password'] ?? '';

                // Verify plain text or password hash match
                if ($password === $db_password || password_verify($password, $db_password)) {
                    $_SESSION['user_id']  = $user['user_id'] ?? $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role']     = $user['role'] ?? 'admin';

                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Invalid password!";
                }
            } else {
                $error = "Username does not exist!";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all fields!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Smart Water</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #0f172a; color: #2b3674; }
        .card-login { background: #ffffff; border-radius: 24px; border: none; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .form-control { background-color: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; }
        .form-control:focus { background-color: #ffffff; border-color: #3b82f6; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15); }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

    <div class="card card-login p-4 p-md-5" style="width: 100%; max-width: 420px;">
        <!-- HEADER ICON -->
        <div class="text-center mb-4">
            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                <i class="fa-solid fa-user-shield fs-2"></i>
            </div>
            <h4 class="fw-bold text-dark m-0">Admin Login</h4>
            <small class="text-muted">Smart Water Dispenser System</small>
        </div>

        <!-- ERROR MESSAGE -->
        <?php if ($error): ?>
            <div class="alert alert-danger text-center small rounded-3 mb-3 py-2">
                <i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- LOGIN FORM -->
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold text-secondary">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter username" required autofocus>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-semibold text-secondary">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow">
                Log In
            </button>
        </form>

        <!-- BACK LINK -->
        <div class="text-center mt-4 pt-3 border-top">
            <a href="transaction.php" class="small text-decoration-none text-muted fw-semibold">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Water Payment Page
            </a>
        </div>
    </div>

</body>
</html>