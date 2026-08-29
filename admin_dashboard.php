<?php
// admin_dashboard.php
session_start();
require_once 'db.php';

// Check Admin security
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

try {
    // 1. Total Collection
    $stmtTotal = $pdo->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM transaksi WHERE status = 'Successful'");
    $totalKutipan = $stmtTotal->fetchColumn();

    // 2. Total Transactions
    $stmtTx = $pdo->query("SELECT COUNT(id) FROM transaksi");
    $totalTransaksi = $stmtTx->fetchColumn();

    // 3. Total Water Volume (L)
    $stmtWater = $pdo->query("SELECT COALESCE(SUM(isipadu), 0) FROM transaksi WHERE status = 'Successful'");
    $totalIsipadu = $stmtWater->fetchColumn();

    // 4. RECENT TRANSACTIONS (5 Transaksi Terkini)
    $stmtRecentTx = $pdo->query("
        SELECT * FROM transaksi 
        ORDER BY id DESC 
        LIMIT 5
    ");
    $recentTransactions = $stmtRecentTx->fetchAll(PDO::FETCH_ASSOC);

    // 5. RECENT WATER FLOW LOGS (7 Log Pengaliran Air Terkini mengikut gambar UI)
    $stmtLogs = $pdo->query("
        SELECT * FROM transaksi 
        WHERE isipadu > 0 
        ORDER BY id DESC 
        LIMIT 7
    ");
    $recentWaterLogs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $totalKutipan = 0;
    $totalTransaksi = 0;
    $totalIsipadu = 0;
    $recentTransactions = [];
    $recentWaterLogs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Water</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Poppins) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: #f4f7fe; 
            color: #2b3674; 
        }
        .card-custom { 
            background: #ffffff; 
            border-radius: 20px; 
            border: none; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.03); 
            transition: all 0.2s ease-in-out; 
        }
        .stat-icon { 
            width: 50px; 
            height: 50px; 
            border-radius: 14px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 1.3rem; 
        }
        
        /* Styling Butang View All Transaksi */
        .btn-view-tx {
            color: #0d6efd;
            border: 1px solid #0d6efd;
            background: transparent;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 5px 14px;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-view-tx:hover {
            background-color: #0d6efd;
            color: #ffffff;
        }

        /* Custom Styling Water Flow Logs (Gambar UI) */
        .title-logs {
            color: #00c0e8;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .table-logs {
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-logs thead th {
            background-color: #f8fafc;
            color: #1e293b;
            font-weight: 700;
            border: none;
            padding: 12px 16px;
        }
        .table-logs tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .badge-volume {
            background-color: #e0f8ff;
            color: #00b4d8;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 8px;
            display: inline-block;
        }
        .text-ref {
            font-weight: 700;
            color: #0f172a;
        }
        .text-payment {
            font-weight: 700;
            color: #0f172a;
        }
        .text-datetime {
            color: #64748b;
            font-size: 0.85rem;
            line-height: 1.2;
        }
        .btn-view-all {
            color: #00c0e8;
            border: 1px solid #00c0e8;
            background: transparent;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 5px 14px;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-view-all:hover {
            background-color: #00c0e8;
            color: #ffffff;
        }
    </style>
</head>
<body class="py-4">

    <div class="container">
        <!-- ADMIN NAVBAR HEADER -->
        <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded-4 shadow-sm mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                    <i class="fa-solid fa-gauge fs-5"></i>
                </div>
                <div>
                    <h5 class="fw-bold m-0 text-primary">Admin Dashboard</h5>
                    <small class="text-muted">Overall system performance overview</small>
                </div>
            </div>
            
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold d-flex align-items-center gap-1">
                    <i class="fa-solid fa-arrow-left"></i> Home (Machine List)
                </a>
                <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-3 d-flex align-items-center gap-1">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </div>
        </div>

        <!-- OVERALL STATISTICS -->
        <div class="row g-3 mb-4">
            <!-- TOTAL COLLECTION -->
            <div class="col-md-4">
                <div class="card card-custom p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon bg-success-subtle text-success">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Collection</small>
                            <h4 class="fw-bold m-0 text-success">RM <?php echo number_format($totalKutipan, 2); ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOTAL TRANSACTIONS -->
            <div class="col-md-4">
                <div class="card card-custom p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon bg-primary-subtle text-primary">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Transactions</small>
                            <h4 class="fw-bold m-0 text-primary"><?php echo number_format($totalTransaksi); ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOTAL WATER VOLUME (Anak panah & click telah dibuang) -->
            <div class="col-md-4">
                <div class="card card-custom p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon bg-info-subtle text-info">
                            <i class="fa-solid fa-droplet"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Water Volume</small>
                            <h4 class="fw-bold m-0 text-info"><?php echo number_format($totalIsipadu, 1); ?> L</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 1. RECENT TRANSACTIONS (DITAMBAH BUTANG VIEW ALL KE KUTIPAN_ADMIN.PHP) -->
        <div class="card card-custom p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-primary m-0">
                    <i class="fa-solid fa-clock-rotate-left me-2"></i>Recent Transactions
                </h6>
                <!-- BUTANG VIEW ALL KE KUTIPAN_ADMIN.PHP -->
                <a href="kutipan_admin.php" class="btn-view-tx">
                    View All <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle m-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Reference No</th>
                            <th>Machine ID</th>
                            <th>Amount (RM)</th>
                            <th>Status</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentTransactions)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">No recent transactions found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentTransactions as $index => $tx): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($tx['no_rujukan']); ?></td>
                                    <td>Machine #<?php echo htmlspecialchars($tx['mesin_id']); ?></td>
                                    <td class="fw-bold text-success">RM <?php echo number_format($tx['jumlah'], 2); ?></td>
                                    <td>
                                        <?php if (strtolower($tx['status']) === 'successful'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Successful</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?php echo htmlspecialchars($tx['status']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?php echo date('d/m/Y h:i A', strtotime($tx['tarikh'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. RECENT WATER FLOW LOGS -->
        <div class="card card-custom p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="title-logs d-flex align-items-center gap-2">
                    <i class="fa-solid fa-droplet fs-5"></i>
                    <span>Recent Water Flow Logs</span>
                </div>
                <!-- BUTANG VIEW ALL KE WATER_USAGE.PHP -->
                <a href="water_usage.php" class="btn-view-all">
                    View All <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-logs align-middle m-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Reference No</th>
                            <th>Volume (Liters)</th>
                            <th>Payment (RM)</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentWaterLogs)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No water flow logs found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentWaterLogs as $i => $l): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td class="text-ref"><?php echo htmlspecialchars($l['no_rujukan']); ?></td>
                                    <td>
                                        <span class="badge-volume">
                                            <?php echo number_format($l['isipadu'], 1); ?> L
                                        </span>
                                    </td>
                                    <td class="text-payment">RM <?php echo number_format($l['jumlah'], 2); ?></td>
                                    <td class="text-datetime">
                                        <?php echo date('d/m/Y h:i A', strtotime($l['tarikh'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>