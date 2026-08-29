<?php
// index.php
session_start();
require_once 'db.php';

// Admin security check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch list of all machines dynamically from database along with transaction statistics
try {
    // Fetch machine list (Or combined query with transaction table)
    $stmt = $pdo->query("
        SELECT 
            m.id AS mesin_id,
            m.nama_mesin,
            m.kod_peranti,
            m.status,
            COALESCE(SUM(CASE WHEN t.status IN ('Successful', 'Completed') THEN t.jumlah ELSE 0 END), 0) AS total_kutipan,
            COUNT(CASE WHEN t.status IN ('Successful', 'Completed') THEN t.id END) AS total_transaksi,
            COALESCE(SUM(CASE WHEN t.status IN ('Successful', 'Completed') THEN t.isipadu ELSE 0 END), 0) AS total_isipadu
        FROM mesin m
        LEFT JOIN transaksi t ON m.id = t.mesin_id
        GROUP BY m.id
    ");
    $senarai_mesin = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If 'mesin' table does not exist yet, use fallback data for machine 1 & 2 manually
    $senarai_mesin = [];
}

// Fallback if database does not have 'mesin' table yet
if (empty($senarai_mesin)) {
    function getMachineStats($pdo, $mesin_id) {
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    COALESCE(SUM(jumlah), 0) as total_kutipan,
                    COUNT(id) as total_transaksi,
                    COALESCE(SUM(isipadu), 0) as total_isipadu
                FROM transaksi 
                WHERE mesin_id = ? AND status IN ('Successful', 'Completed')
            ");
            $stmt->execute([$mesin_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return ['total_kutipan' => 0, 'total_transaksi' => 0, 'total_isipadu' => 0];
        }
    }

    $senarai_mesin = [
        array_merge(['mesin_id' => 1, 'nama_mesin' => 'Dispenser Machine #1', 'kod_peranti' => 'ESP32_M01', 'status' => 'Active'], getMachineStats($pdo, 1)),
        array_merge(['mesin_id' => 2, 'nama_mesin' => 'Dispenser Machine #2', 'kod_peranti' => 'ESP32_M02', 'status' => 'Active'], getMachineStats($pdo, 2)),
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Water Dispensing and Payment System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7fe; color: #2b3674; }
        .card-custom { background: #ffffff; border-radius: 24px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.04); transition: transform 0.2s ease; }
        .card-custom:hover { transform: translateY(-3px); }
        .icon-box { width: 64px; height: 64px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; }
        .stat-bg { background-color: #f8fafc; border-radius: 16px; padding: 12px; }
    </style>
</head>
<body class="py-4">

    <div class="container">
        <!-- HEADER NAVBAR -->
        <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded-4 shadow-sm mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="fa-solid fa-droplet fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold m-0 text-primary">Smart Water Dispensing and Payment System</h4>
                    <small class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?> (Admin Portal)</small>
                </div>
            </div>
            
            <div class="d-flex gap-2 flex-wrap">
                <a href="admin_dashboard.php" class="btn btn-primary rounded-3 fw-semibold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-gauge"></i> Main Dashboard
                </a>
                
                <a href="owner_profile.php" class="btn btn-outline-primary rounded-3 fw-semibold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-user-gear"></i> Owner Profile
                </a>

                <a href="logout.php" class="btn btn-outline-danger rounded-3 d-flex align-items-center gap-2">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </div>
        </div>

        <!-- MAIN TITLE -->
        <div class="mb-4">
            <h3 class="fw-bold text-primary m-0">Dispenser Machine Monitoring</h3>
            <p class="text-muted m-0">Select a machine below to view status, analytics, and transactions</p>
        </div>

        <!-- MACHINE LIST (DYNAMIC FOREACH) -->
        <div class="row g-4">
            <?php foreach ($senarai_mesin as $mesin): ?>
            <div class="col-md-6">
                <div class="card card-custom p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-box bg-info-subtle text-info">
                                    <i class="fa-solid fa-faucet-drip"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold m-0 text-dark"><?php echo htmlspecialchars($mesin['nama_mesin']); ?></h5>
                                    <small class="text-muted">Device ID: <?php echo htmlspecialchars($mesin['kod_peranti']); ?></small>
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
                                <i class="fa-solid fa-circle me-1 small"></i> <?php echo htmlspecialchars($mesin['status'] ?? 'Active'); ?>
                            </span>
                        </div>

                        <!-- MACHINE STATS SUMMARY -->
                        <div class="row g-2 text-center mb-4">
                            <div class="col-4">
                                <div class="stat-bg">
                                    <small class="text-muted d-block mb-1">Collection</small>
                                    <span class="fw-bold text-success">RM <?php echo number_format($mesin['total_kutipan'], 2); ?></span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat-bg">
                                    <small class="text-muted d-block mb-1">Transactions</small>
                                    <span class="fw-bold text-primary"><?php echo number_format($mesin['total_transaksi']); ?></span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat-bg">
                                    <small class="text-muted d-block mb-1">Volume</small>
                                    <span class="fw-bold text-info"><?php echo number_format($mesin['total_isipadu'], 1); ?> L</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SINGLE ACTION BUTTON TO DASHBOARD -->
                    <div class="mt-auto">
                        <a href="dashboard.php?mesin_id=<?php echo $mesin['mesin_id']; ?>" class="btn btn-primary w-100 py-2 rounded-3 fw-semibold">
                            <i class="fa-solid fa-chart-line me-2"></i> Open Machine Dashboard
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</body>
</html>