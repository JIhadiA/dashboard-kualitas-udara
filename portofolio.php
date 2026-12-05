<?php
include 'auth.php';
// requireLogin(); // Buka komentar ini jika halaman ini hanya boleh diakses setelah login
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AirGuard - Peta Lokasi Alat</title>
  
  <!-- Library Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body, html { height: 100%; font-family: 'Segoe UI', system-ui, sans-serif; overflow: hidden; }

    /* --- NAVBAR ATAS --- */
    .navbar {
      position: fixed;
      top: 0; left: 0; right: 0;
      height: 64px;
      background: #0f172a;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 24px;
      z-index: 1000;
      box-shadow: 0 4px 12px rgba(0,0,0,0.3);
      color: #fff;
    }
    .nav-left { display: flex; align-items: center; gap: 16px; }
    .brand { display: flex; align-items: center; gap: 8px; font-size: 18px; font-weight: 800; letter-spacing: 1px; }
    .brand-icon { background: #10b981; width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
    .brand span { color: #10b981; }
    
    .nav-title { border-left: 1px solid #334155; padding-left: 16px; display: flex; flex-direction: column; }
    .nav-title b { font-size: 14px; }
    .nav-title span { font-size: 11px; color: #94a3b8; }
    
    .nav-right { display: flex; align-items: center; gap: 12px; }
    /* Status pill dihilangkan karena belum ada alat */
    
    .btn-nav { text-decoration: none; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; transition: 0.2s; }
    .btn-beranda { background: #1e293b; color: #e2e8f0; border: 1px solid #334155; }
    .btn-beranda:hover { background: #334155; }
    .btn-login { background: #10b981; color: #fff; }
    .btn-login:hover { background: #059669; }

    /* --- PETA FULL SCREEN --- */
    #map { width: 100%; height: 100vh; z-index: 1; }

    /* --- SEARCH BOX (Kiri Atas) --- */
    .search-box {
      position: fixed;
      top: 84px;
      left: 24px;
      z-index: 1000;
      background: #fff;
      padding: 10px 16px;
      border-radius: 50px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      display: flex;
      align-items: center;
      gap: 10px;
      width: 300px;
    }
    .search-box input {
      border: none;
      outline: none;
      font-size: 14px;
      width: 100%;
      color: #334155;
    }
    .search-box input::placeholder { color: #94a3b8; }

    /* --- STATS CARDS (Kiri Bawah) --- */
    .stats-container {
      position: fixed;
      bottom: 24px;
      left: 24px;
      z-index: 1000;
      display: flex;
      gap: 12px;
    }
    .stat-card {
      background: #fff;
      padding: 16px 24px;
      border-radius: 16px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.15);
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .stat-icon { font-size: 24px; }
    .stat-info { display: flex; flex-direction: column; }
    .stat-value { font-size: 22px; font-weight: 800; color: #0f172a; line-height: 1; margin-bottom: 4px; }
    .stat-label { font-size: 11px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }

    /* --- CUSTOM MAP MARKER --- */
    .custom-marker {
      background: #10b981;
      width: 36px;
      height: 36px;
      border-radius: 50% 50% 50% 0;
      transform: rotate(-45deg);
      display: flex;
      align-items: center;
      justify-content: center;
      border: 3px solid #fff;
      box-shadow: 0 4px 10px rgba(16, 185, 129, 0.5);
    }
    .custom-marker span {
      transform: rotate(45deg);
      font-size: 18px;
      color: #fff;
    }
  </style>
</head>
<body>

  <!-- NAVBAR -->
  <nav class="navbar">
    <div class="nav-left">
      <div class="brand">
        <div class="brand-icon">🌿</div>
        AIR<span>GUARD</span>
      </div>
      <div class="nav-title">
        <b>Air Quality Monitoring</b>
        <span>Portofolio & Peta Lokasi</span>
      </div>
    </div>
    <div class="nav-right">
      <!-- Status "2 Alat Online" dihapus -->
      <a href="beranda.php" class="btn-nav btn-beranda">← Beranda</a>
      <a href="login.php" class="btn-nav btn-login">Login</a>
    </div>
  </nav>

  <!-- SEARCH BOX -->
  <div class="search-box">
    <span style="color: #94a3b8;">🔍</span>
    <input type="text" placeholder="Cari lokasi atau kode alat...">
  </div>

  <!-- MAP CONTAINER -->
  <div id="map"></div>

  <!-- STATS CARDS (Diubah menjadi 0) -->
  <div class="stats-container">
    <div class="stat-card">
      <div class="stat-icon">📡</div>
      <div class="stat-info">
        <div class="stat-value">0</div>
        <div class="stat-label">Total Alat</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">✅</div>
      <div class="stat-info">
        <div class="stat-value" style="color: #10b981;">0</div>
        <div class="stat-label">Aktif</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📍</div>
      <div class="stat-info">
        <div class="stat-value" style="color: #ef4444;">0</div>
        <div class="stat-label">Lokasi</div>
      </div>
    </div>
  </div>

  <!-- Library Leaflet JS -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  
  <script>
    // 1. Inisialisasi Peta (Titik tengah di Balikpapan)
    const map = L.map('map', { zoomControl: false }).setView([-1.265, 116.831], 12);

    // 2. Tambahkan Tile Layer OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '© OpenStreetMap'
    }).addTo(map);

    // Pindahkan tombol Zoom (+/-) ke kanan bawah
    L.control.zoom({ position: 'bottomright' }).addTo(map);

    // 3. Buat Custom Icon (Pin berwarna Hijau) - Disimpan untuk nanti saat alat sudah jadi
    const greenIcon = L.divIcon({
      className: 'custom-div-icon',
      html: `<div class="custom-marker"><span>💨</span></div>`,
      iconSize: [36, 36],
      iconAnchor: [18, 36],
      popupAnchor: [0, -36]
    });

    // 4. Data Lokasi Alat DIKOSONGKAN karena alat belum dibuat
    const locations = [
      // Nanti jika alat sudah jadi, isi datanya di sini seperti contoh di bawah:
      // {
      //   lat: -1.2379, 
      //   lng: 116.8528, 
      //   nama: "Sensor AQ-01",
      //   lokasi: "Universitas Balikpapan",
      //   status: "Online"
      // }
    ];

    // 5. Looping data (Tidak akan berjalan karena data kosong)
    locations.forEach(alat => {
      const marker = L.marker([alat.lat, alat.lng], { icon: greenIcon }).addTo(map);
      
      marker.bindPopup(`
        <div style="font-family: 'Segoe UI', sans-serif; text-align: center;">
          <h4 style="margin: 0 0 4px 0; color: #0f172a;">${alat.nama}</h4>
          <p style="margin: 0 0 8px 0; font-size: 12px; color: #64748b;">${alat.lokasi}</p>
          <span style="background: #dcfce7; color: #166534; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;">
            ${alat.status}
          </span>
        </div>
      `);
    });

  </script>
</body>
</html>