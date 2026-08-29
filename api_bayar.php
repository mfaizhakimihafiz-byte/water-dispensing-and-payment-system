<?php
// api_bayar.php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');

require_once 'db.php';

$action     = $_POST['action'] ?? $_GET['action'] ?? '';
$no_rujukan = $_POST['no_rujukan'] ?? $_GET['no_rujukan'] ?? '';

// 1. ACTION: UPDATE STATUS WHEN WATER DISPENSING IS COMPLETE (Called by ESP32 after dispensing)
if ($action === 'complete' && !empty($no_rujukan)) {
    try {
        $stmt = $pdo->prepare("UPDATE transaksi SET status_dispense = 'Completed' WHERE no_rujukan = ?");
        $stmt->execute([$no_rujukan]);

        echo json_encode([
            'status'  => 'success',
            'message' => 'Dispense status successfully updated to Completed'
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Database Error: ' . $e->getMessage()
        ]);
    }
    exit();
}

// 2. ACTION: RECORD NEW TRANSACTION (Payment Gateway / Admin / Scan QR)
$mesin_id = $_POST['mesin_id'] ?? $_GET['mesin_id'] ?? null;
$jumlah   = (float)($_POST['jumlah'] ?? $_GET['jumlah'] ?? 1.00);

// Automatically calculate volume based on amount (Example: RM 1.00 = 1.5 L, RM 2.00 = 3.0 L)
// Adjust the formula according to your machine rates:
$isipadu  = (float)($_POST['isipadu'] ?? $_GET['isipadu'] ?? ($jumlah * 1.5)); 

if ($mesin_id) {
    $new_rujukan = 'TXN' . date('YmdHis') . rand(100, 999);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO transaksi (no_rujukan, mesin_id, jumlah, isipadu, kaedah_bayaran, status, status_dispense, tarikh) 
            VALUES (?, ?, ?, ?, 'DuitNow QR', 'Successful', 'Pending', NOW())
        ");
        $stmt->execute([$new_rujukan, $mesin_id, $jumlah, $isipadu]);

        echo json_encode([
            'status'     => 'success',
            'message'    => 'Transaction successfully recorded',
            'no_rujukan' => $new_rujukan,
            'isipadu'    => $isipadu
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Database Error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Invalid mesin_id parameter'
    ]);
}
?>