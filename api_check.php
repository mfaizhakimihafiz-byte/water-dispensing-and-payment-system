<?php
// api_check.php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');

require_once 'db.php';

// Get mesin_id from request (GET or POST)
$mesin_id = $_GET['mesin_id'] ?? $_POST['mesin_id'] ?? null;

if (!$mesin_id) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Please provide mesin_id (e.g., api_check.php?mesin_id=1)'
    ]);
    exit();
}

try {
    // 1. Find the earliest 'Successful' transaction that is still 'Pending' for water dispensing
    $stmt = $pdo->prepare("
        SELECT no_rujukan, isipadu, status_dispense 
        FROM transaksi 
        WHERE mesin_id = ? AND status = 'Successful' AND status_dispense = 'Pending'
        ORDER BY tarikh ASC 
        LIMIT 1
    ");
    $stmt->execute([$mesin_id]);
    $pending_tx = $stmt->fetch();

    if ($pending_tx) {
        // If there is a transaction waiting to dispense water
        echo json_encode([
            'status'          => 'success',
            'action'          => 'DISPENSE_WATER',
            'no_rujukan'      => $pending_tx['no_rujukan'],
            'isipadu_liter'   => (float)$pending_tx['isipadu'],
            'status_dispense' => $pending_tx['status_dispense']
        ]);
    } else {
        // If there are no pending transactions
        echo json_encode([
            'status'  => 'success',
            'action'  => 'STANDBY',
            'message' => 'No new water dispensing commands.'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
}
?>