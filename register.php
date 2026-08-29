<?php
// register.php
session_start();
require_once 'config.php';

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($email) && !empty($password)) {
        try {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->fetch()) {
                $err = "Username atau E-mel telah wujud.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmtInsert = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'user')");
                $stmtInsert->execute([$username, $email, $hash]);
                $msg = "Akaun berjaya didaftarkan! Sila log masuk.";
            }
        } catch (PDOException $e) {
            $err = "Ralat: " . $e->getMessage();
        }
    } else {
        $err = "Sila isi semua borang.";
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Daftar - Smart Water Dispenser</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card p-4 shadow-sm rounded-4" style="width: 100%; max-width: 400px;">
        <h4 class="fw-bold text-center mb-3">Daftar Akaun</h4>
        <?php if ($msg): ?><div class="alert alert-success small"><?php echo $msg; ?> <a href="login.php">Log Masuk</a></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger small"><?php echo $err; ?></div><?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold">Nama Pengguna</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">E-mel</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">Kata Laluan</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Daftar</button>
        </form>
        <div class="text-center mt-3">
            <a href="login.php" class="small text-decoration-none">Sudah ada akaun? Log Masuk</a>
        </div>
    </div>
</body>
</html>