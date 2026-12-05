<?php
include 'auth.php';
include 'koneksi.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['role']     = $user['role'];
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — AirGuard</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="page-login">
  <div class="login-wrapper">
    
    <!-- KOTAK PUTIH LOGIN -->
    <div class="login-card">
      
      <!-- Ikon di atas -->
      <div class="login-icon-box">
        <span>💨</span>
      </div>
      
      <div class="login-brand">
        <h1>AIR<span>GUARD</span></h1>
        <p>Masuk untuk mengakses dashboard</p>
      </div>

      <?php if ($error): ?>
        <div class="login-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" class="login-form">
        <div class="input-group">
          <label>Username</label>
          <input type="text" name="username" placeholder="Masukkan username" required autofocus>
        </div>

        <div class="input-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Masukkan password" required>
        </div>

        <button type="submit">🔒 Masuk Dashboard</button>
      </form>

      <!-- LINK KEMBALI (Sekarang di dalam kotak) -->
      <div class="login-footer">
        <a href="beranda.php" class="back-link">← Kembali ke Beranda</a>
      </div>

    </div> <!-- Penutup login-card -->

  </div> <!-- Penutup login-wrapper -->
</body>
</html>