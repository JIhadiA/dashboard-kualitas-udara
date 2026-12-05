<?php
include 'koneksi.php';

$username = 'admin';
$password = 'admin123';
$nama     = 'Administrator';
$role     = 'admin';
$hash     = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
  "INSERT INTO users (username, password, nama, role)
   VALUES (?,?,?,?)
   ON DUPLICATE KEY UPDATE password = VALUES(password), nama = VALUES(nama), role = VALUES(role)"
);
$stmt->bind_param('ssss', $username, $hash, $nama, $role);

if ($stmt->execute()) {
    echo "✔ Admin siap → username: <b>admin</b> | password: <b>admin123</b><br>";
    echo "<b style='color:red'>Hapus file ini setelah dipakai!</b>";
} else {
    echo "✘ Gagal: " . $conn->error;
}