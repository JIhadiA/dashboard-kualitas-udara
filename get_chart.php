<?php
include 'auth.php';
include 'koneksi.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$allowed = ['pm25','mq2','suhu','kelembaban'];
$sensor  = $_GET['sensor'] ?? 'all';
$dari    = $_GET['dari']   ?? date('Y-m-d', strtotime('-7 days'));
$sampai  = $_GET['sampai'] ?? date('Y-m-d');

if ($sensor !== 'all' && !in_array($sensor, $allowed, true)) {
    echo json_encode(['error' => 'sensor tidak valid']);
    exit;
}

$cols   = $sensor === 'all' ? $allowed : [$sensor];
$colSql = implode(', ', $cols);

$stmt = $conn->prepare(
  "SELECT waktu, $colSql FROM sensor_data
   WHERE DATE(waktu) BETWEEN ? AND ?
   ORDER BY waktu ASC"
);
$stmt->bind_param('ss', $dari, $sampai);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) {
    $item = ['waktu' => $row['waktu']];
    foreach ($cols as $c) $item[$c] = (float)$row[$c];
    $data[] = $item;
}

echo json_encode([
    'sensor' => $sensor,
    'dari'   => $dari,
    'sampai' => $sampai,
    'total'  => count($data),
    'data'   => $data
]);