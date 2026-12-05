<?php include 'koneksi.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AirGuard - Beranda</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="page-beranda">
<input type="checkbox" id="menu-toggle">
<label for="menu-toggle" class="hamburger">≡</label>
<div class="overlay"></div>

<aside class="sidebar">
  <div class="sidebar-header">
    <div class="brand">AIR<span>GUARD🌿<pan></div>
    <label for="menu-toggle" class="close">&times;</label>
  </div>
  
  <p class="menu-title">MENU UTAMA</p>
  <nav>
    <a href="beranda.php" class="active">🏠 Beranda</a> 
    <a href="portofolio.php">🗺️ Portofolio</a>
    <a href="dashboard.php">📊 Dashboard</a> 
  </nav> 
</aside>

<main class="hero">
  <!-- Bungkus konten dengan div hero-card -->
  <div class="hero-card">
    <h1>Pantau Kualitas Udara & Deteksi Gas Berbahaya</h1>
    <p>
      Lindungi diri dan lingkungan Anda dengan sistem pemantauan kualitas udara dan gas yang andal. Pantau kadar PM2.5, gas LPG / butana / metana, suhu, dan kelembaban secara real-time melalui sensor optik, MQ-2, dan DHT22. Solusi terintegrasi ini dirancang untuk memberikan peringatan dini terhadap polusi udara dan kebocoran gas berbahaya, sekaligus memantau kondisi lingkungan secara berkelanjutan.
    </p>
  </div>
</main>

<footer>
  © 2026 AIRGUARD - Smart Air Quality & Gas Monitoring<br>
  Dibangun dengan ❤️ untuk keselamatan
</footer>
</body>
</html>