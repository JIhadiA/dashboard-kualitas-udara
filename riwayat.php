<?php
include 'auth.php';
include 'koneksi.php';
requireLogin();
$user = currentUser();
$current = basename($_SERVER['PHP_SELF']);

$dari   = $_GET['dari']   ?? date('Y-m-d', strtotime('-7 days'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$status = $_GET['status'] ?? 'all';
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$where = "DATE(waktu) BETWEEN ? AND ?";
$params = [$dari, $sampai];
$types  = 'ss';
if (in_array($status, ['Aman','Waspada','Bahaya'], true)) {
    $where .= " AND status = ?";
    $params[] = $status;
    $types   .= 's';
}

$stmtCount = $conn->prepare("SELECT COUNT(*) AS total FROM sensor_data WHERE $where");
$stmtCount->bind_param($types, ...$params);
$stmtCount->execute();
$total = (int)$stmtCount->get_result()->fetch_assoc()['total'];
$totalPages = max(1, ceil($total / $limit));

$stmt = $conn->prepare(
  "SELECT * FROM sensor_data WHERE $where ORDER BY waktu DESC LIMIT $limit OFFSET $offset"
);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AirGuard - Riwayat</title>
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
  <div style="margin-top:auto;padding-top:20px;border-top:1px solid #1e293b;">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;padding:4px;">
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
      <h1>Riwayat Data Sensor</h1>
      <p>Semua data pembacaan sensor dengan filter tanggal dan status</p>
    </div>
  </div>

  <div class="card-panel" style="margin-bottom:22px;">
    <h3>🔎 Filter</h3>
    <p class="sub">Saring data berdasarkan tanggal dan status</p>
    <form method="get" class="filter-chart">
      <div class="field">
        <label>Dari Tanggal</label>
        <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>" required>
      </div>
      <div class="field">
        <label>Sampai Tanggal</label>
        <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>" required>
      </div>
      <div class="field">
        <label>Status</label>
        <select name="status">
          <option value="all"     <?= $status==='all'    ?'selected':'' ?>>Semua</option>
          <option value="Aman"    <?= $status==='Aman'   ?'selected':'' ?>>Aman</option>
          <option value="Waspada" <?= $status==='Waspada'?'selected':'' ?>>Waspada</option>
          <option value="Bahaya"  <?= $status==='Bahaya' ?'selected':'' ?>>Bahaya</option>
        </select>
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn-add">Terapkan</button>
        <a href="riwayat.php" class="btn-reset">Reset</a>
      </div>
    </form>
  </div>

  <div class="card-panel">
    <div class="table-head">
      <div>
        <h3>📋 Data Riwayat</h3>
        <p class="sub" style="margin-bottom:0;">
          Menampilkan <?= $res->num_rows ?> dari <?= $total ?> baris · halaman <?= $page ?> / <?= $totalPages ?>
        </p>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Waktu</th>
            <th>PM2.5 (µg/m³)</th>
            <th>Gas MQ-2 (ppm)</th>
            <th>Suhu (°C)</th>
            <th>Kelembaban (%)</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($res->num_rows === 0): ?>
            <tr><td colspan="7" style="text-align:center;padding:30px;color:#94a3b8;">Tidak ada data.</td></tr>
          <?php else: $i = $offset + 1; while ($row = $res->fetch_assoc()): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><?= date('d M Y H:i', strtotime($row['waktu'])) ?></td>
              <td><?= number_format($row['pm25'],1) ?></td>
              <td><?= number_format($row['mq2'],1) ?></td>
              <td><?= number_format($row['suhu'],1) ?></td>
              <td><?= number_format($row['kelembaban'],1) ?></td>
              <td><span class="badge status-<?= strtolower($row['status']) ?>"><?= $row['status'] ?></span></td>
            </tr>
          <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php
      $qs = $_GET;
      for ($p = 1; $p <= $totalPages; $p++):
        if ($p > 1 && $p < $totalPages && abs($p - $page) > 2) {
            if ($p === 2 || $p === $totalPages - 1) echo '<span>…</span>';
            continue;
        }
        $qs['page'] = $p;
      ?>
        <a href="?<?= http_build_query($qs) ?>" class="<?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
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
document.getElementById('tanggal').textContent =
  new Date().toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
function openLogoutModal(e){ if(e) e.preventDefault(); document.getElementById('logoutModal').classList.add('show'); }
function closeLogoutModal(){ document.getElementById('logoutModal').classList.remove('show'); }
function confirmLogout(){ window.location.href='logout.php'; }
document.getElementById('logoutModal').addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });
document.addEventListener('keydown', e => { if(e.key==='Escape') closeLogoutModal(); });
</script>
</body>
</html>