<?php
// transaction.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';

// Get machine_id or mesin_id parameter from URL (Default: 1)
$mesin_id = $_GET['machine_id'] ?? $_GET['mesin_id'] ?? 1; 
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_rujukan = 'TXN' . date('YmdHis') . rand(10, 99);
    
    // Flexible values (user pays according to machine LCD instructions)
    $jumlah   = 0.00; 
    $isipadu  = 0.00; 

    try {
        // Record new transaction with status_dispense 'Pending' for ESP32
        $stmt = $pdo->prepare("
            INSERT INTO transaksi (no_rujukan, mesin_id, jumlah, isipadu, kaedah_bayaran, status, status_dispense, tarikh) 
            VALUES (?, ?, ?, ?, 'DuitNow QR', 'Successful', 'Pending', NOW())
        ");
        $stmt->execute([$no_rujukan, $mesin_id, $jumlah, $isipadu]);
        
        $msg = "Payment Confirmed! Instructions sent to the machine. Reference No: <strong>$no_rujukan</strong>";
        $msg_type = "success";
    } catch (PDOException $e) {
        $msg = "Database error: " . $e->getMessage();
        $msg_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay & Dispense Water - Smart Water</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Poppins) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7fe; color: #2b3674; }
        .card-txn { background: #ffffff; border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.05); position: relative; }
        .qr-box { background: #f8fafc; border: 2px dashed #0d6efd; border-radius: 16px; padding: 20px; text-align: center; }
        .qr-img { max-width: 220px; height: auto; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .btn-admin-top { position: absolute; top: 20px; right: 20px; font-size: 0.8rem; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

    <div class="card card-txn p-4 p-md-5" style="width: 100%; max-width: 450px;">
        
        <!-- ADMIN LOGIN LINK (TOP RIGHT CORNER) -->
        <a href="login.php" class="btn btn-outline-secondary btn-sm rounded-pill btn-admin-top">
            <i class="fa-solid fa-user-gear me-1"></i> Admin
        </a>

        <!-- HEADER SECTION -->
        <div class="text-center mb-3 mt-2">
            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;">
                <i class="fa-solid fa-qrcode fs-3"></i>
            </div>
            <h4 class="fw-bold m-0 text-primary">QR Payment</h4>
            <small class="text-muted">Water Dispenser #<?php echo htmlspecialchars($mesin_id); ?></small>
        </div>

        <!-- ALERT MESSAGE -->
        <?php if ($msg): ?>
            <div class="alert alert-<?php echo $msg_type; ?> text-center rounded-3 mb-4">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <!-- TNG QR BOX -->
        <div class="qr-box mb-4">
            <p class="small fw-semibold text-primary mb-2">Scan QR & Enter Amount Shown On Machine LCD Screen:</p>
            <img src="qr_tng.png" alt="Touch n Go QR Code" class="qr-img mb-3 img-fluid" onerror="this.src='https://via.placeholder.com/200x200?text=TNG+QR+Image';">
            <div class="text-muted small">
                Recipient: <strong class="text-dark">Smart Water Dispenser</strong>
            </div>
        </div>

        <!-- PAYMENT CONFIRMATION FORM -->
        <form method="POST">
            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow">
                <i class="fa-solid fa-circle-check me-2"></i> I Have Paid (Start Water Dispensing)
            </button>
        </form>

        <!-- ADMIN LOGIN LINK (BOTTOM) -->
        <div class="text-center mt-4 pt-2 border-top">
            <span class="small text-muted">Admin Management?</span>
            <a href="login.php" class="small text-decoration-none fw-semibold text-primary ms-1">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Admin Login
            </a>
        </div>
    </div>

</body>
</html>