<?php
include 'auth.php';
include 'koneksi.php';
requireLogin();
$user = currentUser();
$current = basename($_SERVER['PHP_SELF']);

// Ambil data terbaru
$latest = $conn->query(
  "SELECT * FROM sensor_data ORDER BY waktu DESC LIMIT 1"
)->fetch_assoc() ?: ['pm25'=>0,'mq2'=>0,'suhu'=>0,'kelembaban'=>0,'status'=>'Aman','waktu'=>null];

// Rata-rata 24 jam terakhir
$avg = $conn->query(
  "SELECT AVG(pm25) AS a_pm25, AVG(mq2) AS a_mq2, AVG(suhu) AS a_suhu, AVG(kelembaban) AS a_hum
   FROM sensor_data WHERE waktu >= NOW() - INTERVAL 1 DAY"
)->fetch_assoc();

// 5 alert terakhir
$alerts = $conn->query(
  "SELECT * FROM alerts ORDER BY waktu DESC LIMIT 5"
);

// Threshold
$th = [];
$r = $conn->query("SELECT nama, nilai FROM pengaturan");
while ($row = $r->fetch_assoc()) $th[$row['nama']] = (float)$row['nilai'];

function statusOf($v, $w, $b) {
    if ($v > $b) return 'Bahaya';
    if ($v > $w) return 'Waspada';
    return 'Aman';
}
$stPm   = statusOf($latest['pm25'],       $th['pm25_waspada'],       $th['pm25_bahaya']);
$stMq   = statusOf($latest['mq2'],        $th['mq2_waspada'],        $th['mq2_bahaya']);
$stSuhu = statusOf($latest['suhu'],       $th['suhu_waspada'],       $th['suhu_bahaya']);
$stHum  = statusOf($latest['kelembaban'], $th['kelembaban_waspada'], $th['kelembaban_bahaya']);

// Status keseluruhan
$overall = 'Aman';
foreach ([$stPm,$stMq,$stSuhu,$stHum] as $s) {
    if ($s === 'Bahaya')  { $overall = 'Bahaya';  break; }
    if ($s === 'Waspada') { $overall = 'Waspada'; }
}

// Cek device online (data < 5 menit)
$lastTs = $latest['waktu'] ? strtotime($latest['waktu']) : 0;
$online = (time() - $lastTs) < 300;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AirGuard - Dashboard</title>
<link rel="stylesheet" href="dashboard.css">
</head>
<body class="dash">

<aside class="sidebar-dash" id="sidebar">
  <div class="logo">
    <div class="logo-icon">🌿</div>
    <div class="logo-text">
      <b>AirGuard</b>
      <span>Air Quality Monitoring</span>
    </div>
  </div>

  <nav>
    <a href="beranda.php"   class="<?= $current==='beranda.php'  ?'active':'' ?>"><span class="ico">🏠 Beranda</span></a>
    <a href="dashboard.php" class="<?= $current==='dashboard.php'?'active':'' ?>"><span class="ico">📊 Dashboard</span></a>
    <a href="chart.php"     class="<?= $current==='chart.php'    ?'active':'' ?>"><span class="ico">📈 Chart</span></a>
    <a href="riwayat.php"   class="<?= $current==='riwayat.php'  ?'active':'' ?>"><span class="ico">📋 Tabel</span></a>
    <?php if (isAdmin()): ?>
    <a href="setting.php"   class="<?= $current==='setting.php'  ?'active':'' ?>"><span class="ico">⚙️ Setting</span></a>
    <?php endif; ?>
  </nav>

  <div style="margin-top:auto; padding-top:20px; border-top:1px solid #1e293b;">
    <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px; padding:4px;">
      <div style="width:36px;height:36px;border-radius:50%;background:#0ea5e9;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;">
        <?= strtoupper(substr($user['nama'],0,1)) ?>
      </div>
      <div style="line-height:1.3;">
        <div style="font-size:13px;color:#fff;font-weight:600;"><?= htmlspecialchars($user['nama']) ?></div>
        <div style="font-size:11px;color:#94a3b8;"><?= htmlspecialchars(ucfirst($user['role'])) ?></div>
      </div>
    </div>
    <a href="#" onclick="openLogoutModal(event)"
       style="display:block;text-align:center;padding:9px;background:#dc2626;color:#fff;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;cursor:pointer;">
      Logout
    </a>
  </div>
</aside>

<main class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-toggle-mobile" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="chip"><span class="dot <?= $online?'online':'offline' ?>"></span> AQ-01 · <?= $online?'Online':'Offline' ?></span>
      <span class="chip" id="tanggal">—</span>
    </div>
    <div class="topbar-right">
      <div class="avatar"><?= strtoupper(substr($user['nama'],0,1)) ?></div>
    </div>
  </div>

  <div class="title-row">
    <div>
      <h1>Dashboard Kualitas Udara</h1>
      <p>Ringkasan kondisi udara & gas saat ini</p>
    </div>
    <span class="badge-big status-<?= strtolower($overall) ?>"><?= $overall ?></span>
  </div>

  <!-- KPI CARDS -->
  <div class="kpi-grid">
    <div class="kpi-card kpi-pm25">
      <div class="kpi-head"><span class="kpi-icon">🌫️</span><span class="kpi-label">PM2.5</span></div>
      <div class="kpi-value"><?= number_format($latest['pm25'], 1) ?> <small>µg/m³</small></div>
      <div class="kpi-foot">
        <span class="badge status-<?= strtolower($stPm) ?>"><?= $stPm ?></span>
        <span>avg 24h: <?= number_format($avg['a_pm25'] ?? 0, 1) ?></span>
      </div>
    </div>

    <div class="kpi-card kpi-mq2">
      <div class="kpi-head"><span class="kpi-icon">🔥</span><span class="kpi-label">Gas MQ-2</span></div>
      <div class="kpi-value"><?= number_format($latest['mq2'], 1) ?> <small>ppm</small></div>
      <div class="kpi-foot">
        <span class="badge status-<?= strtolower($stMq) ?>"><?= $stMq ?></span>
        <span>avg 24h: <?= number_format($avg['a_mq2'] ?? 0, 1) ?></span>
      </div>
    </div>

    <div class="kpi-card kpi-suhu">
      <div class="kpi-head"><span class="kpi-icon">🌡️</span><span class="kpi-label">Suhu</span></div>
      <div class="kpi-value"><?= number_format($latest['suhu'], 1) ?> <small>°C</small></div>
      <div class="kpi-foot">
        <span class="badge status-<?= strtolower($stSuhu) ?>"><?= $stSuhu ?></span>
        <span>avg 24h: <?= number_format($avg['a_suhu'] ?? 0, 1) ?></span>
      </div>
    </div>

    <div class="kpi-card kpi-hum">
      <div class="kpi-head"><span class="kpi-icon">💧</span><span class="kpi-label">Kelembaban</span></div>
      <div class="kpi-value"><?= number_format($latest['kelembaban'], 1) ?> <small>%</small></div>
      <div class="kpi-foot">
        <span class="badge status-<?= strtolower($stHum) ?>"><?= $stHum ?></span>
        <span>avg 24h: <?= number_format($avg['a_hum'] ?? 0, 1) ?></span>
      </div>
    </div>
  </div>

  <!-- MINI CHART + ALERTS -->
  <div class="dashboard-grid">
    <div class="card-panel">
      <div class="table-head">
        <div>
          <h3>📈 Tren 24 Jam Terakhir</h3>
          <p class="sub" style="margin-bottom:0;">PM2.5 dan Gas MQ-2</p>
        </div>
      </div>
      <div style="position:relative;height:300px;">
        <canvas id="miniChart"></canvas>
      </div>
    </div>

    <div class="card-panel">
      <div class="table-head">
        <div>
          <h3>⚠️ Alert Terbaru</h3>
          <p class="sub" style="margin-bottom:0;">5 kejadian terakhir</p>
        </div>
      </div>
      <div class="alert-list">
        <?php if ($alerts->num_rows === 0): ?>
          <p style="color:#94a3b8; font-size:14px; padding:20px; text-align:center;">
            ✔ Tidak ada alert. Semua parameter aman.
          </p>
        <?php else: while ($a = $alerts->fetch_assoc()): ?>
          <div class="alert-item alert-<?= strtolower($a['status']) ?>">
            <div class="alert-icon"><?= $a['status']==='Bahaya' ? '🚨' : '⚠️' ?></div>
            <div class="alert-body">
              <div class="alert-title"><?= htmlspecialchars(ucfirst($a['parameter'])) ?> · <?= number_format($a['nilai'],1) ?></div>
              <div class="alert-time"><?= date('d M H:i', strtotime($a['waktu'])) ?></div>
            </div>
            <span class="badge status-<?= strtolower($a['status']) ?>"><?= $a['status'] ?></span>
          </div>
        <?php endwhile; endif; ?>
      </div>
    </div>
  </div>

  <div class="last-update">
    Data terakhir: <b><?= $latest['waktu'] ? date('d M Y H:i:s', strtotime($latest['waktu'])) : '—' ?></b>
    · <a href="dashboard.php">↻ Refresh</a>
    · <a href="riwayat.php">Lihat semua riwayat →</a>
  </div>
</main>

<!-- LOGOUT MODAL -->
<div class="logout-overlay" id="logoutModal">
  <div class="logout-modal">
    <div class="lm-icon">⚠️</div>
    <h3>Konfirmasi Logout</h3>
    <p>Apakah Anda yakin ingin keluar dari sistem?</p>
    <div class="lm-actions">
      <button class="lm-btn-cancel" onclick="closeLogoutModal()">Batal</button>
      <button class="lm-btn-confirm" onclick="confirmLogout()">Ya, Logout</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.getElementById('tanggal').textContent =
  new Date().toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});

fetch('get_chart.php?sensor=all&dari=<?= date('Y-m-d', strtotime('-1 day')) ?>&sampai=<?= date('Y-m-d') ?>')
  .then(r=>r.json())
  .then(p=>{
    const labels = p.data.map(d => d.waktu.slice(11,16));
    new Chart(document.getElementById('miniChart'), {
      type: 'line',
      data: {
        labels,
        datasets: [
          { label:'PM2.5', data: p.data.map(d=>d.pm25),
            borderColor:'#0ea5e9', backgroundColor:'rgba(14,165,233,.15)',
            fill:true, tension:.4, borderWidth:2, pointRadius:0 },
          { label:'Gas MQ-2', data: p.data.map(d=>d.mq2),
            borderColor:'#dc2626', backgroundColor:'rgba(220,38,38,.12)',
            fill:true, tension:.4, borderWidth:2, pointRadius:0, yAxisID:'y1' }
        ]
      },
      options: {
        responsive:true, maintainAspectRatio:false,
        interaction:{mode:'index',intersect:false},
        plugins:{legend:{position:'top',align:'end',labels:{usePointStyle:true,boxWidth:8,font:{size:12}}}},
        scales:{
          x:{grid:{display:false},ticks:{color:'#94a3b8',font:{size:10},maxTicksLimit:8}},
          y:{position:'left',grid:{color:'#eef2f7'},ticks:{color:'#94a3b8',font:{size:10}}},
          y1:{position:'right',grid:{display:false},ticks:{color:'#94a3b8',font:{size:10}}}
        }
      }
    });
  })
  .catch(e => console.error(e));

function openLogoutModal(e){ if(e) e.preventDefault(); document.getElementById('logoutModal').classList.add('show'); }
function closeLogoutModal(){ document.getElementById('logoutModal').classList.remove('show'); }
function confirmLogout(){ window.location.href='logout.php'; }
document.getElementById('logoutModal').addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });
document.addEventListener('keydown', e => { if(e.key==='Escape') closeLogoutModal(); });
</script>
</body>
</html>