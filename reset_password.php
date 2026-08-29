<?php
// reset_password.php
session_start();
require_once 'config.php';

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username     = trim($_POST['username'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');

    if (!empty($username) && !empty($new_password)) {
        try {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmtUpdate = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = ?");
                $stmtUpdate->execute([$hash, $username]);
                $msg = "Kata laluan berjaya dikemaskini.";
            } else {
                $err = "Username tidak dijumpai.";
            }
        } catch (PDOException $e) {
            $err = "Ralat: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Set Semula Kata Laluan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card p-4 shadow-sm rounded-4" style="width: 100%; max-width: 400px;">
        <h4 class="fw-bold text-center mb-3">Tukar Kata Laluan</h4>
        <?php if ($msg): ?><div class="alert alert-success small"><?php echo $msg; ?> <a href="login.php">Log Masuk</a></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger small"><?php echo $err; ?></div><?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold">Nama Pengguna</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">Kata Laluan Baharu</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-warning w-100 fw-bold">Kemas Kini</button>
        </form>
    </div>
</body>
</html>