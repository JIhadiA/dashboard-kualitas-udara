<?php
include 'auth.php';
include 'koneksi.php';
requireLogin();
$user = currentUser();
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AirGuard - Grafik Sensor</title>
<link rel="stylesheet" href="dashboard.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
      <span class="chip"><span class="dot online"></span> AQ-01 · Online</span>
      <span class="chip" id="tanggal">—</span>
    </div>
    <div class="topbar-right">
      <div class="avatar"><?= strtoupper(substr($user['nama'],0,1)) ?></div>
    </div>
  </div>

  <div class="title-row">
    <div>
      <h1>Grafik Sensor</h1>
      <p>Analisis data kualitas udara & gas berdasarkan parameter dan rentang tanggal</p>
    </div>
  </div>

  <div class="card-panel" style="margin-bottom:22px;">
    <h3>🔎 Filter Data</h3>
    <p class="sub">Pilih sensor dan rentang tanggal yang ingin ditampilkan</p>
    <form id="filterForm" class="filter-chart">
      <div class="field">
        <label>Sensor</label>
        <select id="filterSensor">
          <option value="all">Semua Sensor</option>
          <option value="pm25">PM2.5 (µg/m³)</option>
          <option value="mq2">Gas MQ-2 (ppm)</option>
          <option value="suhu">Suhu (°C)</option>
          <option value="kelembaban">Kelembaban (%)</option>
        </select>
      </div>
      <div class="field">
        <label>Dari Tanggal</label>
        <input type="date" id="filterDari" required>
      </div>
      <div class="field">
        <label>Sampai Tanggal</label>
        <input type="date" id="filterSampai" required>
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn-add">Tampilkan</button>
        <button type="button" class="btn-reset" onclick="resetFilter()">Reset</button>
      </div>
    </form>
  </div>

  <div class="card-panel">
    <div class="table-head">
      <div>
        <h3>📈 Grafik Data Sensor</h3>
        <p class="sub" style="margin-bottom:0;" id="chartInfo">Memuat data...</p>
      </div>
      <span style="font-size:13px;color:#64748b;" id="last-update">—</span>
    </div>
    <div style="position:relative;height:420px;">
      <canvas id="mainChart"></canvas>
    </div>
    <div id="legendInfo" style="margin-top:18px;display:flex;gap:14px;flex-wrap:wrap;font-size:13px;color:#64748b;"></div>
  </div>
</main>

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

<script>
const SENSOR_CONFIG = {
  pm25:       { label:'PM2.5 (µg/m³)', color:'#0ea5e9', fill:'rgba(14,165,233,.15)', yAxis:'y', max:150 },
  mq2:        { label:'Gas MQ-2 (ppm)', color:'#dc2626', fill:'rgba(220,38,38,.12)', yAxis:'y1', max:2000 },
  suhu:       { label:'Suhu (°C)',      color:'#f59e0b', fill:'rgba(245,158,11,.15)', yAxis:'y2', max:50 },
  kelembaban: { label:'Kelembaban (%)', color:'#16a34a', fill:'rgba(22,163,74,.12)',  yAxis:'y3', max:100 }
};

let chart = null;

function buildDatasets(sensor, data) {
  const sensors = sensor === 'all' ? ['pm25','mq2','suhu','kelembaban'] : [sensor];
  return sensors.map(key => {
    const cfg = SENSOR_CONFIG[key];
    return {
      label: cfg.label,
      data: data.map(d => d[key]),
      borderColor: cfg.color,
      backgroundColor: cfg.fill,
      fill: sensor !== 'all',
      tension: 0.4,
      borderWidth: sensor === 'all' ? 2 : 2.5,
      pointRadius: 0,
      pointHoverRadius: 6,
      yAxisID: sensor === 'all' ? 'y' : cfg.yAxis
    };
  });
}

function buildScales(sensor) {
  const base = {
    x: {
      grid: { display: false },
      ticks: { color:'#94a3b8', font:{size:11}, maxRotation:45, autoSkip:true, maxTicksLimit:12 }
    }
  };
  if (sensor === 'all') {
    base.y = {
      position:'left', grid:{color:'#eef2f7'},
      ticks:{color:'#94a3b8',font:{size:11}},
      title:{display:true,text:'Nilai',color:'#94a3b8',font:{size:11}}
    };
  } else {
    const cfg = SENSOR_CONFIG[sensor];
    base[cfg.yAxis] = {
      position:'left', grid:{color:'#eef2f7'},
      ticks:{color:'#94a3b8',font:{size:11}},
      title:{display:true,text:cfg.label,color:cfg.color,font:{size:11,weight:'bold'}},
      suggestedMax: cfg.max
    };
  }
  return base;
}

function renderChart(payload) {
  const { sensor, data } = payload;
  const labels = data.map(d => d.waktu.slice(5,16));
  if (chart) chart.destroy();
  const ctx = document.getElementById('mainChart').getContext('2d');
  chart = new Chart(ctx, {
    type: 'line',
    data: { labels, datasets: buildDatasets(sensor, data) },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode:'index', intersect:false },
      plugins: {
        legend: { position:'top', align:'end', labels:{usePointStyle:true,boxWidth:8,font:{size:12}} },
        tooltip: { backgroundColor:'#0f172a', padding:12, cornerRadius:8, titleFont:{size:13}, bodyFont:{size:12} }
      },
      scales: buildScales(sensor)
    }
  });
  document.getElementById('chartInfo').textContent =
    `${payload.total} data · ${payload.dari} → ${payload.sampai}`;
  document.getElementById('last-update').textContent =
    'Update: ' + new Date().toLocaleTimeString('id-ID');
  const active = sensor === 'all' ? ['pm25','mq2','suhu','kelembaban'] : [sensor];
  document.getElementById('legendInfo').innerHTML = active.map(k => {
    const c = SENSOR_CONFIG[k];
    return `<div style="display:flex;align-items:center;gap:6px;">
              <span style="width:12px;height:12px;border-radius:3px;background:${c.color};"></span>
              ${c.label}
            </div>`;
  }).join('');
}

function loadChart() {
  const sensor = document.getElementById('filterSensor').value;
  const dari   = document.getElementById('filterDari').value;
  const sampai = document.getElementById('filterSampai').value;
  fetch(`get_chart.php?sensor=${sensor}&dari=${dari}&sampai=${sampai}&_=${Date.now()}`)
    .then(r => r.json())
    .then(payload => {
      if (!payload.data || payload.data.length === 0) {
        document.getElementById('chartInfo').textContent = 'Tidak ada data pada rentang tanggal tersebut.';
        if (chart) chart.destroy();
        document.getElementById('legendInfo').innerHTML = '';
        return;
      }
      renderChart(payload);
    })
    .catch(err => {
      console.error('Fetch error:', err);
      document.getElementById('chartInfo').textContent = 'Gagal memuat data.';
    });
}

const fmt = d => {
  const y = d.getFullYear();
  const m = String(d.getMonth()+1).padStart(2,'0');
  const dd = String(d.getDate()).padStart(2,'0');
  return `${y}-${m}-${dd}`;
};

(function init() {
  const today = new Date();
  const weekAgo = new Date();
  weekAgo.setDate(today.getDate() - 7);
  document.getElementById('filterDari').value   = fmt(weekAgo);
  document.getElementById('filterSampai').value = fmt(today);
  document.getElementById('filterForm').addEventListener('submit', e => {
    e.preventDefault();
    loadChart();
  });
  document.getElementById('tanggal').textContent =
    new Date().toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
  loadChart();
})();

function resetFilter() {
  const today = new Date();
  const weekAgo = new Date();
  weekAgo.setDate(today.getDate() - 7);
  document.getElementById('filterSensor').value = 'all';
  document.getElementById('filterDari').value   = fmt(weekAgo);
  document.getElementById('filterSampai').value = fmt(today);
  loadChart();
}

function openLogoutModal(e){ if(e) e.preventDefault(); document.getElementById('logoutModal').classList.add('show'); }
function closeLogoutModal(){ document.getElementById('logoutModal').classList.remove('show'); }
function confirmLogout(){ window.location.href='logout.php'; }
document.getElementById('logoutModal').addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });
document.addEventListener('keydown', e => { if(e.key==='Escape') closeLogoutModal(); });
</script>
</body>
</html>