<?php
// transaksi_details.php
session_start();
require_once 'db.php';

$id = $_GET['id'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM transaksi WHERE no_rujukan = ? LIMIT 1");
$stmt->execute([$id]);
$txn = $stmt->fetch();

if (!$txn) {
    die("Rekod transaksi tidak dijumpai.");
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Butiran Transaksi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; background-color: #f4f7fe; }</style>
</head>
<body class="py-4">
    <div class="container" style="max-width: 600px;">
        <div class="card p-4 shadow-sm border-0 rounded-4">
            <h5 class="fw-bold text-primary mb-3">Butiran Resit Transaksi</h5>
            <hr>
            <div class="row g-2">
                <div class="col-6 text-muted">No Rujukan:</div>
                <div class="col-6 fw-bold"><?php echo htmlspecialchars($txn['no_rujukan']); ?></div>
                <div class="col-6 text-muted">Mesin ID:</div>
                <div class="col-6 fw-bold">Mesin #<?php echo htmlspecialchars($txn['mesin_id']); ?></div>
                <div class="col-6 text-muted">Jumlah Bayaran:</div>
                <div class="col-6 fw-bold text-success">RM <?php echo number_format($txn['jumlah'], 2); ?></div>
                <div class="col-6 text-muted">Isipadu Air:</div>
                <div class="col-6 fw-bold"><?php echo htmlspecialchars($txn['isipadu'] ?? '0'); ?> Liter</div>
                <div class="col-6 text-muted">Kaedah:</div>
                <div class="col-6 fw-bold"><?php echo htmlspecialchars($txn['kaedah_bayaran']); ?></div>
                <div class="col-6 text-muted">Status:</div>
                <div class="col-6 fw-bold"><span class="badge bg-success"><?php echo htmlspecialchars($txn['status']); ?></span></div>
                <div class="col-6 text-muted">Tarikh:</div>
                <div class="col-6 fw-bold"><?php echo htmlspecialchars($txn['tarikh']); ?></div>
            </div>
            <hr>
            <a href="kutipan_admin.php" class="btn btn-secondary w-100 rounded-3">Kembali</a>
        </div>
    </div>
</body>
</html>