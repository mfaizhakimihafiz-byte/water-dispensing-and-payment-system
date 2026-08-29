<?php
// 1. Sambungan ke pangkalan data
require_once 'db.php';

// 2. Dapatkan Machine ID daripada URL (Default = 1)
$mesin_id = isset($_GET['mesin_id']) ? intval($_GET['mesin_id']) : 1;
$nama_mesin = "Machine " . $mesin_id;

// ------------------------------------------------------------------
// 3. AMBIL DATA KUTIPAN SEBENAR DARI DATABASE MENGIKUT MESIN_ID
// ------------------------------------------------------------------
$sales_today = 0.00;
$sales_chart_labels = ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00'];
$sales_chart_data = [0, 0, 0, 0, 0, 0, 0];

try {
    // A. Kira Jumlah Kutipan Hari Ini khusus untuk Mesin yang dipilih
    $stmtToday = $pdo->prepare("
        SELECT SUM(jumlah) as total_today 
        FROM transaksi 
        WHERE mesin_id = ? AND status = 'Successful' AND DATE(tarikh) = CURDATE()
    ");
    $stmtToday->execute([$mesin_id]);
    $rowToday = $stmtToday->fetch(PDO::FETCH_ASSOC);
    if ($rowToday && $rowToday['total_today']) {
        $sales_today = (float)$rowToday['total_today'];
    }

    // B. Ambil Trend Kutipan RM Mengikut Jam / Masa Hari Ini bagi Mesin Tersebut
    $stmtChart = $pdo->prepare("
        SELECT DATE_FORMAT(tarikh, '%H:00') as jam_label, SUM(jumlah) as total_kutipan 
        FROM transaksi 
        WHERE mesin_id = ? AND status = 'Successful' AND DATE(tarikh) = CURDATE()
        GROUP BY HOUR(tarikh) 
        ORDER BY HOUR(tarikh) ASC
    ");
    $stmtChart->execute([$mesin_id]);
    $chartRows = $stmtChart->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($chartRows)) {
        $sales_chart_labels = [];
        $sales_chart_data = [];
        foreach ($chartRows as $row) {
            $sales_chart_labels[] = $row['jam_label'];
            $sales_chart_data[] = (float)$row['total_kutipan'];
        }
    }
} catch (PDOException $e) {
    // Jika berlaku error database, kekalkan nilai asas
}

// ------------------------------------------------------------------
// 4. Data Air & Lokasi mengikut Mesin ID
// ------------------------------------------------------------------
$machines_data = [
    1 => [
        'location' => 'Zone A - Main Garden',
        'water_today' => 22.5,
        'water_chart' => [5, 7.5, 4, 6, 10, 12.5, 22.5]
    ],
    2 => [
        'location' => 'Zone B - Green House',
        'water_today' => 14.2,
        'water_chart' => [2.5, 5, 6, 7.5, 9, 11, 14.2],
    ],
    3 => [
        'location' => 'Zone C - Plant Nursery',
        'water_today' => 0.0,
        'water_chart' => [0, 0, 0, 0, 0, 0, 0],
    ],
];

// Tetapkan data mesin semasa mengikut $mesin_id
$current_data = isset($machines_data[$mesin_id]) ? $machines_data[$mesin_id] : [
    'location' => 'Unknown Zone',
    'water_today' => 0.0,
    'water_chart' => [0, 0, 0, 0, 0, 0, 0]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard <?php echo htmlspecialchars($nama_mesin); ?> - Smart Water Dispensing</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar-custom {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }

        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            transition: all 0.2s ease-in-out;
        }

        .card-clickable {
            cursor: pointer;
        }

        .card-clickable:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }

        .chart-container {
            position: relative;
            height: 230px;
            width: 100%;
        }
    </style>
</head>
<body>

    <!-- Header Navigation -->
    <nav class="navbar navbar-dark navbar-custom shadow-sm mb-4">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Home
            </a>
            <span class="navbar-brand mb-0 h1 fw-bold fs-5">
                <i class="fa-solid fa-droplet text-info me-2"></i><?php echo htmlspecialchars($nama_mesin); ?> Dashboard
            </span>
            <div class="text-white small">
                <i class="fa-solid fa-location-dot me-1 text-warning"></i><?php echo htmlspecialchars($current_data['location']); ?>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">Analytics Monitoring - <?php echo htmlspecialchars($nama_mesin); ?></h3>
                <p class="text-muted small m-0">Click any analytics card below to view detailed reports.</p>
            </div>
            <button onclick="location.reload()" class="btn btn-white shadow-sm btn-sm border rounded-pill px-3">
                <i class="fa-solid fa-rotate me-1 text-primary"></i> Refresh Data
            </button>
        </div>

        <div class="row g-4 mb-4">
            
            <!-- 1. TOTAL REVENUE CHART (Kutipan RM Mengikut Mesin) -->
            <div class="col-lg-6">
                <div class="card card-custom card-clickable p-4 h-100" onclick="window.location.href='kutipan_admin.php?mesin_id=<?php echo $mesin_id; ?>'">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="text-muted small text-uppercase fw-semibold">Analytics 1</span>
                            <h5 class="fw-bold mb-0 text-success">
                                <i class="fa-solid fa-wallet me-2"></i>Total Revenue (RM)
                                <i class="fa-solid fa-arrow-up-right-from-square fs-6 text-muted ms-1" title="View Collection Details"></i>
                            </h5>
                        </div>
                        <div class="text-end">
                            <span class="fs-4 fw-bold text-success">RM <?php echo number_format($sales_today, 2); ?></span>
                            <div class="text-muted extra-small" style="font-size: 0.75rem;">Collected Today</div>
                        </div>
                    </div>
                    <div class="chart-container mt-auto">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- 2. WATER VOLUME DISPENSED CHART (Mengikut Mesin) -> TELAH DITUKAR KE WATER_USAGE.PHP -->
            <div class="col-lg-6">
                <div class="card card-custom card-clickable p-4 h-100" onclick="window.location.href='water_usage.php?mesin_id=<?php echo $mesin_id; ?>'">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="text-muted small text-uppercase fw-semibold">Analytics 2</span>
                            <h5 class="fw-bold mb-0 text-info">
                                <i class="fa-solid fa-glass-water me-2"></i>Water Usage (Litres)
                                <i class="fa-solid fa-arrow-up-right-from-square fs-6 text-muted ms-1" title="View Water Report"></i>
                            </h5>
                        </div>
                        <div class="text-end">
                            <span class="fs-4 fw-bold text-info"><?php echo number_format($current_data['water_today'], 1); ?> Litres</span>
                            <div class="text-muted extra-small" style="font-size: 0.75rem;">Total Dispensed</div>
                        </div>
                    </div>
                    <div class="chart-container mt-auto">
                        <canvas id="waterChart"></canvas>
                    </div>
                </div>
            </div>

        </div>

        <div class="text-center mt-5 text-muted small">
            <p>© <?php echo date('Y'); ?> Smart Water Dispensing — IoT Dashboard Panel</p>
        </div>

    </div>

    <!-- JavaScript Charts -->
    <script>
        // 1. Revenue Chart (Carta Bar Kutipan RM Mengikut Mesin)
        const ctxSales = document.getElementById('salesChart').getContext('2d');
        new Chart(ctxSales, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($sales_chart_labels); ?>,
                datasets: [{
                    label: 'Revenue (RM)',
                    data: <?php echo json_encode($sales_chart_data); ?>,
                    backgroundColor: '#198754',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        ticks: { callback: value => 'RM ' + value } 
                    }
                }
            }
        });

        // 2. Water Usage Chart (Carta Air Litres Mengikut Mesin)
        const ctxWater = document.getElementById('waterChart').getContext('2d');
        new Chart(ctxWater, {
            type: 'bar',
            data: {
                labels: ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00'],
                datasets: [{
                    label: 'Water Dispensed (Litres)',
                    data: <?php echo json_encode($current_data['water_chart']); ?>,
                    backgroundColor: '#0dcaf0',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        ticks: { callback: value => value + ' L' } 
                    }
                }
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>