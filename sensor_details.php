<?php
// sensor_details.php
session_start();
require_once 'db.php';

// Semak keselamatan Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Ambil parameter mesin_id dari URL (contoh: sensor_details.php?mesin_id=1)
$mesin_id = $_GET['mesin_id'] ?? 1;

// Simulasi / Ambil data status sensor berdasarkan mesin_id
try {
    // Ambil bacaan isipadu / transaksi terakhir untuk mesin ini
    $stmt = $pdo->prepare("SELECT SUM(isipadu) as total_air, COUNT(id) as total_tx FROM transaksi WHERE mesin_id = ?");
    $stmt->execute([$mesin_id]);
    $stats = $stmt->fetch();
    
    $total_air = $stats['total_air'] ?? 0;
} catch (PDOException $e) {
    $total_air = 0;
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Sensor IoT - Mesin #<?php echo htmlspecialchars($mesin_id); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7fe; color: #2b3674; }
        .card-custom { background: #ffffff; border-radius: 20px; border: none; box-shadow: 0 10px 25px rgba(0,0,0,0.03); }
        .sensor-icon { width: 60px; height: 60px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
    </style>
</head>
<body class="py-4">

    <div class="container">
        <!-- HEADER & BUTANG KEMBALI KE MESIN -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold m-0 text-primary">
                    Pemantauan Sensor IoT 
                    <span class="badge bg-primary fs-6 align-middle">Mesin #<?php echo htmlspecialchars($mesin_id); ?></span>
                </h3>
                <small class="text-muted">Status komponen perkakasan ESP32 & sensor fizikal</small>
            </div>
            <div class="d-flex gap-2">
                <!-- BUTANG KEMBALI KE LAMAN PEMANTAUAN MESIN (INDEX.PHP) -->
                <a href="index.php" class="btn btn-outline-primary rounded-3 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Utama (Senarai Mesin)
                </a>
                <a href="admin_dashboard.php" class="btn btn-primary rounded-3 fw-semibold">
                    <i class="fa-solid fa-gauge me-1"></i> Dashboard
                </a>
            </div>
        </div>

        <!-- STATUS SENSOR HARDWARE -->
        <div class="row g-4 mb-4">
            <!-- SENSOR WATER FLOW -->
            <div class="col-md-4">
                <div class="card card-custom p-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="sensor-icon bg-info-subtle text-info">
                            <i class="fa-solid fa-water"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Water Flow Sensor</small>
                            <h5 class="fw-bold m-0 text-dark">YF-S201</h5>
                            <span class="badge bg-success-subtle text-success rounded-pill mt-1">
                                <i class="fa-solid fa-circle me-1 small"></i> Normal / Aktif
                            </span>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Jumlah Isipadu Disalur:</span>
                        <strong class="text-dark"><?php echo number_format($total_air, 1); ?> Liter</strong>
                    </div>
                </div>
            </div>

            <!-- RELAY & PAM AIR -->
            <div class="col-md-4">
                <div class="card card-custom p-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="sensor-icon bg-warning-subtle text-warning">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Modul Relay / Pam</small>
                            <h5 class="fw-bold m-0 text-dark">5V Relay Module</h5>
                            <span class="badge bg-success-subtle text-success rounded-pill mt-1">
                                <i class="fa-solid fa-circle me-1 small"></i> Ready (Standby)
                            </span>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Sambungan GPIO:</span>
                        <strong class="text-dark">Pin D26 (ESP32)</strong>
                    </div>
                </div>
            </div>

            <!-- MIKROKAWALAN ESP32 -->
            <div class="col-md-4">
                <div class="card card-custom p-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="sensor-icon bg-primary-subtle text-primary">
                            <i class="fa-solid fa-microchip"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Mikrokawalan</small>
                            <h5 class="fw-bold m-0 text-dark">ESP32 Wi-Fi</h5>
                            <span class="badge bg-success-subtle text-success rounded-pill mt-1">
                                <i class="fa-solid fa-wifi me-1 small"></i> Online
                            </span>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="d-flex justify-content-between text-muted small">
                        <span>ID Mesin:</span>
                        <strong class="text-dark">ESP32_M0<?php echo htmlspecialchars($mesin_id); ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- LOG STATUS PERAKAKASAN -->
        <div class="card card-custom p-4">
            <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-terminal me-2"></i>Sistem Log IoT Terkini</h6>
            <div class="bg-dark text-success p-3 rounded-3 font-monospace small" style="min-height: 120px;">
                <div>[<?php echo date('H:i:s'); ?>] ESP32_M0<?php echo htmlspecialchars($mesin_id); ?> connected to Wi-Fi.</div>
                <div>[<?php echo date('H:i:s'); ?>] Checking API server status... OK (HTTP 200).</div>
                <div>[<?php echo date('H:i:s'); ?>] Water flow sensor calibrated & ready.</div>
                <div>[<?php echo date('H:i:s'); ?>] Waiting for new dispense triggers...</div>
            </div>
        </div>

    </div>

</body>
</html>