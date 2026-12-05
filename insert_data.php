<?php
include 'koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$TOKEN = 'airguard-secret-2026';
if (($_GET['token'] ?? '') !== $TOKEN) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

$pm25       = (float)($_GET['pm25']       ?? 0);
$mq2        = (float)($_GET['mq2']        ?? 0);
$suhu       = (float)($_GET['suhu']       ?? 0);
$kelembaban = (float)($_GET['kelembaban'] ?? 0);

$th = [];
$r = $conn->query("SELECT nama, nilai FROM pengaturan");
while ($row = $r->fetch_assoc()) $th[$row['nama']] = (float)$row['nilai'];

$status = 'Aman';
foreach (['pm25'=>$pm25,'mq2'=>$mq2,'suhu'=>$suhu,'kelembaban'=>$kelembaban] as $p => $v) {
    if ($v > ($th[$p.'_bahaya'] ?? PHP_FLOAT_MAX)) { $status = 'Bahaya'; break; }
    if ($v > ($th[$p.'_waspada'] ?? PHP_FLOAT_MAX)) { $status = 'Waspada'; }
}

$stmt = $conn->prepare(
  "INSERT INTO sensor_data (pm25, mq2, suhu, kelembaban, status) VALUES (?,?,?,?,?)"
);
$stmt->bind_param('dddds', $pm25, $mq2, $suhu, $kelembaban, $status);
$stmt->execute();

if ($status !== 'Aman') {
    $a = $conn->prepare(
      "INSERT INTO alerts (parameter, nilai, status, pesan) VALUES (?,?,?,?)"
    );
    foreach (['pm25'=>$pm25,'mq2'=>$mq2,'suhu'=>$suhu,'kelembaban'=>$kelembaban] as $p => $v) {
        if ($v > ($th[$p.'_bahaya'] ?? PHP_FLOAT_MAX)) {
            $pesan = "Nilai $p melewati ambang bahaya";
            $st = 'Bahaya';
            $a->bind_param('sdss', $p, $v, $st, $pesan); $a->execute();
        } elseif ($v > ($th[$p.'_waspada'] ?? PHP_FLOAT_MAX)) {
            $pesan = "Nilai $p melewati ambang waspada";
            $st = 'Waspada';
            $a->bind_param('sdss', $p, $v, $st, $pesan); $a->execute();
        }
    }
}

echo json_encode([
    'ok'     => true,
    'status' => $status,
    'data'   => compact('pm25','mq2','suhu','kelembaban')
]);