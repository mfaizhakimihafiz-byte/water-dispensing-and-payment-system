<?php
// air_keluar_details.php
session_start();
require_once 'config.php';

$mesin_id = intval($_GET['mesin_id'] ?? 1);

$stmtTotal = $pdo->prepare("SELECT COALESCE(SUM(isipadu),0) as total, COUNT(*) as refill_count FROM transaksi WHERE mesin_id = ? AND status = 'Successful'");
$stmtTotal->execute([$mesin_id]);
$stats = $stmtTotal->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Water Output Analysis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
    <div class="container">
        <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-sm mb-3">&laquo; Dashboard</a>
        <h4 class="fw-bold">Water Output Analysis - Machine #<?php echo $mesin_id; ?></h4>
        
        <div class="row g-3 my-3">
            <div class="col-md-6">
                <div class="card p-3 border-primary shadow-sm">
                    <h6>Total Volume Dispensed</h6>
                    <h2 class="text-primary"><?php echo number_format((float)$stats['total'], 2); ?> Liters</h2>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card p-3 border-success shadow-sm">
                    <h6>Dispense Frequency</h6>
                    <h2 class="text-success"><?php echo $stats['refill_count']; ?> Times</h2>
                </div>
            </div>
        </div>
    </div>
</body>
</html>