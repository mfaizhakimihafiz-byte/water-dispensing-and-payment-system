<?php
// owner_profile.php
session_start();
require_once 'db.php';

// Semak keselamatan Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Ambil maklumat pengguna dari session
$user_id = $_SESSION['user_id'] ?? null;
$owner = null;

if ($user_id) {
    try {
        // Menerima data terus dari lajur 'username' dan 'email' dalam table 'users'
        $stmt = $pdo->prepare("SELECT username, email FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $owner = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $owner = null;
    }
}

// Ambil data dari MySQL (guna fallback jika rekod belum diisi)
$username = $owner['username'] ?? $_SESSION['username'] ?? 'Admin';
$email = !empty($owner['email']) ? $owner['email'] : 'Tiada E-mel';
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pemilik - Smart Water</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Poppins) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7fe; color: #2b3674; }
        .card-profile { background: #ffffff; border-radius: 24px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.04); }
        .avatar-box { width: 80px; height: 80px; background: #e0f2fe; color: #0284c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; margin: 0 auto; }
        .info-label { font-size: 0.85rem; color: #6c757d; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-weight: 600; color: #2b3674; font-size: 1.05rem; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

    <div class="container" style="max-width: 480px;">
        
        <!-- BUTANG KEMBALI -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="index.php" class="btn btn-white bg-white rounded-3 shadow-sm text-decoration-none fw-semibold text-secondary px-3 py-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Utamakan Mesin
            </a>
            <a href="admin_dashboard.php" class="btn btn-white bg-white rounded-3 shadow-sm text-decoration-none fw-semibold text-primary px-3 py-2">
                <i class="fa-solid fa-gauge me-1"></i> Dashboard
            </a>
        </div>

        <!-- KAD PROFIL -->
        <div class="card card-profile p-4 p-md-5 text-center">
            
            <!-- AVATAR ICON -->
            <div class="avatar-box mb-3">
                <i class="fa-solid fa-user-gear"></i>
            </div>

            <h4 class="fw-bold text-primary mb-1">Profil Pemilik / Admin</h4>
            <p class="text-muted small mb-4">Pengurusan Pentadbir Sistem Smart Water</p>

            <hr class="my-3 opacity-25">

            <!-- MAKLUMAT PENTADBIR -->
            <div class="text-start d-flex flex-column gap-3 my-2">
                
                <div>
                    <span class="info-label text-muted d-block mb-1"><i class="fa-solid fa-user me-1"></i> Nama Pentadbir</span>
                    <span class="info-value"><?php echo htmlspecialchars($username); ?></span>
                </div>

                <div>
                    <span class="info-label text-muted d-block mb-1"><i class="fa-solid fa-envelope me-1"></i> E-mel</span>
                    <span class="info-value"><?php echo htmlspecialchars($email); ?></span>
                </div>

                <div>
                    <span class="info-label text-muted d-block mb-1"><i class="fa-solid fa-shield-halved me-1"></i> Peranan</span>
                    <span class="badge bg-danger rounded-pill px-3 py-2 fw-medium mt-1">ADMINISTRATOR</span>
                </div>

            </div>

            <hr class="my-4 opacity-25">

            <!-- BUTANG LOG KELUAR -->
            <a href="logout.php" class="btn btn-outline-danger w-100 py-2 rounded-3 fw-semibold">
                <i class="fa-solid fa-right-from-bracket me-2"></i> Log Keluar
            </a>

        </div>

    </div>

</body>
</html>