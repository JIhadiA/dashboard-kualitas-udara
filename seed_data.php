<?php
include 'koneksi.php';

$stmt = $conn->prepare(
  "INSERT INTO sensor_data (waktu, pm25, mq2, suhu, kelembaban, status)
   VALUES (?,?,?,?,?,?)"
);

$start = strtotime('-7 days');
$total = 0;

for ($i = 0; $i < 168; $i++) {
    $ts   = $start + $i * 3600;
    $t    = date('Y-m-d H:i:s', $ts);
    $hour = (int)date('H', $ts);

    $pm25 = round(max(5, 20 + 25 * sin(($hour - 6) / 24 * 2 * M_PI) + rand(-8, 12)), 2);
    $mq2  = round(rand(80, 900), 2);
    $suhu = round(27 + 4 * sin(($hour - 6) / 24 * 2 * M_PI) + rand(-1, 1), 1);
    $hum  = round(65 + 10 * cos(($hour - 6) / 24 * 2 * M_PI) + rand(-3, 3), 1);

    if ($pm25 > 55.4 || $mq2 > 1000 || $suhu > 40 || $hum > 90)      $status = 'Bahaya';
    elseif ($pm25 > 35 || $mq2 > 400 || $suhu > 35 || $hum > 80)      $status = 'Waspada';
    else                                                              $status = 'Aman';

    $stmt->bind_param('sdddds', $t, $pm25, $mq2, $suhu, $hum, $status);
    $stmt->execute();
    $total++;
}
echo "✔ Seeded $total baris sensor_data.";