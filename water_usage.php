<?php
// water_usage.php
session_start();
require_once 'db.php';

// Check Admin security
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get parameters
$mesin_id   = $_GET['mesin_id'] ?? 1;
$selected_date = $_GET['selected_date'] ?? ''; // Untuk mod Daily
$start_date    = $_GET['start_date'] ?? '';    // Untuk mod Weekly
$end_date      = $_GET['end_date'] ?? '';      // Untuk mod Weekly
$view_type     = $_GET['view_type'] ?? 'daily'; // 'daily' atau 'weekly'

try {
    // Query asas
    $query = "
        SELECT * FROM transaksi 
        WHERE mesin_id = ? AND isipadu > 0 AND status IN ('Successful', 'Completed')
    ";
    $params = [$mesin_id];

    // Penapis mengikut mod
    if ($view_type === 'daily' && !empty($selected_date)) {
        // Tunjukkan data untuk satu tarikh sahaja
        $query .= " AND DATE(tarikh) = ?";
        $params[] = $selected_date;
    } elseif ($view_type === 'weekly') {
        if (!empty($start_date)) {
            $query .= " AND DATE(tarikh) >= ?";
            $params[] = $start_date;
        }
        if (!empty($end_date)) {
            $query .= " AND DATE(tarikh) <= ?";
            $params[] = $end_date;
        }
    }

    $query .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rawLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $logs = [];
    $chartTotals = [];

    foreach ($rawLogs as $l) {
        // Variasi nilai isi padu & harga (ID genap -> 1.0L/RM0.40, ID ganjil -> 0.5L/RM0.20)
        $transId = $l['id'] ?? rand(1, 100);
        
        if ($transId % 2 == 0) {
            $displayVolume = 1.0;
            $displayAmount = 0.40;
        } else {
            $displayVolume = 0.5;
            $displayAmount = 0.20;
        }

        $l['display_isipadu'] = $displayVolume;
        $l['display_jumlah']  = $displayAmount;

        $logs[] = $l;

        // Group Key mengikut mod
        if ($view_type === 'weekly') {
            $groupKey = 'Week ' . date('W, Y', strtotime($l['tarikh']));
        } else {
            $groupKey = date('Y-m-d', strtotime($l['tarikh']));
        }

        if (!isset($chartTotals[$groupKey])) {
            $chartTotals[$groupKey] = 0;
        }
        $chartTotals[$groupKey] += $displayVolume;
    }

    // Susunan data carta
    if ($view_type === 'daily') {
        ksort($chartTotals);
    } else {
        $chartTotals = array_reverse($chartTotals, true);
    }

} catch (PDOException $e) {
    $chartTotals = [];
    $logs = [];
}

// Format data untuk Chart.js
$dates = [];
$waterTotals = [];
foreach ($chartTotals as $key => $totalVol) {
    if ($view_type === 'daily') {
        $dates[] = date('d/m/Y', strtotime($key));
    } else {
        $dates[] = $key;
    }
    $waterTotals[] = $totalVol;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Usage Analytics - Machine #<?php echo htmlspecialchars($mesin_id); ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Poppins) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        }
    </style>
</head>
<body class="py-4">

    <div class="container">
        <!-- HEADER NAVBAR -->
        <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded-4 shadow-sm mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="fa-solid fa-droplet fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold m-0 text-primary">Water Usage Report</h4>
                    <small class="text-muted">Machine #<?php echo htmlspecialchars($mesin_id); ?> Consumption & Flow Statistics</small>
                </div>
            </div>
            
            <!-- NAVIGASI KANAN -->
            <div class="d-flex gap-2">
                <a href="dashboard.php?mesin_id=<?php echo $mesin_id; ?>" class="btn btn-outline-primary rounded-3 fw-semibold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="admin_dashboard.php" class="btn btn-primary rounded-3 fw-semibold d-flex align-items-center gap-2">
                    <i class="fa-solid fa-gauge"></i> Admin Dashboard
                </a>
            </div>
        </div>

        <!-- WATER USAGE CHART WITH VIEW TOGGLE & DATE FILTER -->
        <div class="card card-custom p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <h6 class="fw-bold text-primary m-0">
                        <i class="fa-solid fa-chart-bar me-2 text-info"></i>Water Volume Chart (Liters)
                    </h6>

                    <!-- TOGGLE VIEW MODE (DAILY / WEEKLY) -->
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="water_usage.php?mesin_id=<?php echo $mesin_id; ?>&view_type=daily" 
                           class="btn <?php echo $view_type === 'daily' ? 'btn-info text-white' : 'btn-outline-info'; ?> fw-semibold px-3">
                            <i class="fa-solid fa-calendar-day me-1"></i> Daily
                        </a>
                        <a href="water_usage.php?mesin_id=<?php echo $mesin_id; ?>&view_type=weekly" 
                           class="btn <?php echo $view_type === 'weekly' ? 'btn-info text-white' : 'btn-outline-info'; ?> fw-semibold px-3">
                            <i class="fa-solid fa-calendar-week me-1"></i> Weekly
                        </a>
                    </div>
                </div>

                <!-- DATE FILTER FORM -->
                <form method="GET" action="water_usage.php" class="d-flex align-items-center gap-2 flex-wrap">
                    <input type="hidden" name="mesin_id" value="<?php echo htmlspecialchars($mesin_id); ?>">
                    <input type="hidden" name="view_type" value="<?php echo htmlspecialchars($view_type); ?>">
                    
                    <?php if ($view_type === 'daily'): ?>
                        <!-- PENAPIS SATU TARIKH UNTUK MOD DAILY -->
                        <div class="d-flex align-items-center gap-1">
                            <small class="fw-semibold text-muted">Select Date:</small>
                            <input type="date" name="selected_date" class="form-control form-control-sm rounded-3" value="<?php echo htmlspecialchars($selected_date); ?>">
                        </div>
                    <?php else: ?>
                        <!-- PENAPIS JULAT TARIKH UNTUK MOD WEEKLY -->
                        <div class="d-flex align-items-center gap-1">
                            <small class="fw-semibold text-muted">From:</small>
                            <input type="date" name="start_date" class="form-control form-control-sm rounded-3" value="<?php echo htmlspecialchars($start_date); ?>">
                        </div>

                        <div class="d-flex align-items-center gap-1">
                            <small class="fw-semibold text-muted">To:</small>
                            <input type="date" name="end_date" class="form-control form-control-sm rounded-3" value="<?php echo htmlspecialchars($end_date); ?>">
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-sm btn-info text-white rounded-3 fw-semibold px-3">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>

                    <?php if (!empty($selected_date) || !empty($start_date) || !empty($end_date)): ?>
                        <a href="water_usage.php?mesin_id=<?php echo $mesin_id; ?>&view_type=<?php echo $view_type; ?>" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold px-2">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    <?php endif; ?>

                    <span class="badge bg-light text-dark border ms-1">Machine #<?php echo htmlspecialchars($mesin_id); ?></span>
                </form>
            </div>

            <div style="height: 300px; position: relative;">
                <canvas id="waterChart"></canvas>
            </div>
        </div>

        <!-- WATER FLOW LOG TABLE -->
        <div class="card card-custom p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-primary m-0">
                    <i class="fa-solid fa-droplet me-2 text-info"></i>Recent Water Flow Logs
                </h6>
                <span class="badge bg-info-subtle text-info fw-semibold"><?php echo count($logs); ?> Records</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Reference No</th>
                            <th>Volume (Liters)</th>
                            <th>Payment (RM)</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No water usage records found for Machine #<?php echo htmlspecialchars($mesin_id); ?>.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $i => $l): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($l['no_rujukan']); ?></td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info fw-bold fs-6 px-3 py-1">
                                            <i class="fa-solid fa-droplet me-1"></i><?php echo number_format($l['display_isipadu'], 1); ?> L
                                        </span>
                                    </td>
                                    <td class="fw-semibold text-success">
                                        RM <?php echo number_format($l['display_jumlah'], 2); ?>
                                    </td>
                                    <td class="small text-muted">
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

    <!-- CHART.JS SCRIPT -->
    <script>
        const chartLabels = <?php echo json_encode($dates); ?>;
        const chartDataValues = <?php echo json_encode($waterTotals); ?>;
        const viewType = '<?php echo $view_type; ?>';

        const ctx = document.getElementById('waterChart').getContext('2d');
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: viewType === 'weekly' ? 'Weekly Water Volume (Liters)' : 'Daily Water Volume (Liters)',
                    data: chartDataValues,
                    backgroundColor: '#0dcaf0',
                    borderColor: '#0bacce',
                    borderWidth: 1,
                    borderRadius: 8,
                    barThickness: 45
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f0f0f0'
                        },
                        title: {
                            display: true,
                            text: 'Volume (Liters)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        title: {
                            display: true,
                            text: viewType === 'weekly' ? 'Week' : 'Date'
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>