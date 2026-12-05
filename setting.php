<?php
include 'auth.php';
include 'koneksi.php';
requireAdmin();
$user = currentUser();
$current = basename($_SERVER['PHP_SELF']);

$msg = '';
$msgType = 'success';

// Update threshold
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['thresholds'])) {
    $stmt = $conn->prepare("UPDATE pengaturan SET nilai = ? WHERE nama = ?");
    foreach ($_POST['thresholds'] as $nama => $val) {
        $v = (float)$val;
        $stmt->bind_param('ds', $v, $nama);
        $stmt->execute();
    }
    $msg = '✔ Threshold berhasil diperbarui.';
}

// Tambah user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $nama     = trim($_POST['nama'] ?? '');
    $role     = in_array($_POST['role'] ?? '', ['admin','user'], true) ? $_POST['role'] : 'user';
    if ($username === '' || $password === '' || $nama === '') {
        $msg = '✘ Semua field user wajib diisi.'; $msgType = 'error';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
          "INSERT INTO users (username, password, nama, role) VALUES (?,?,?,?)"
        );
        $stmt->bind_param('ssss', $username, $hash, $nama, $role);
        if ($stmt->execute()) $msg = '✔ User berhasil ditambahkan.';
        else { $msg = '✘ Gagal: username mungkin sudah dipakai.'; $msgType = 'error'; }
    }
}

// Hapus user
if (isset($_GET['delete_user'])) {
    $id = (int)$_GET['delete_user'];
    if ($id === (int)$user['id']) {
        $msg = '✘ Tidak bisa menghapus akun sendiri.'; $msgType = 'error';
    } else {
        $conn->query("DELETE FROM users WHERE id = $id");
        $msg = '✔ User dihapus.';
    }
}

// Ambil data
$thresholds = [];
$r = $conn->query("SELECT * FROM pengaturan ORDER BY nama");
while ($row = $r->fetch_assoc()) $thresholds[$row['nama']] = $row;

$users = $conn->query("SELECT * FROM users ORDER BY id");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AirGuard - Setting</title>
<link rel="stylesheet" href="dashboard.css">
</head>
<body class="dash">

<aside class="sidebar-dash" id="sidebar">
  <div class="logo">
    <div class="logo-icon">🌿</div>
    <div class="logo-text"><b>AirGuard</b><span>Air Quality Monitoring</span></div>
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
        <div style="font-size:11px;color:#94a3b8;">Admin</div>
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
      <h1>Pengaturan Sistem</h1>
      <p>Atur ambang batas sensor dan kelola user</p>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="form-msg <?= $msgType ?>"><?= $msg ?></div>
  <?php endif; ?>

  <!-- THRESHOLDS -->
  <div class="card-panel" style="margin-bottom:22px;">
    <h3>🎚️ Ambang Batas Sensor</h3>
    <p class="sub">Nilai ini dipakai untuk menentukan status Aman / Waspada / Bahaya</p>
    <form method="post" class="threshold-form">
      <div class="threshold-grid">
        <?php foreach ($thresholds as $k => $t): ?>
          <div class="threshold-item">
            <label><?= htmlspecialchars($k) ?></label>
            <div class="input-with-unit">
              <input type="number" step="0.01" min="0"
                     name="thresholds[<?= htmlspecialchars($k) ?>]"
                     value="<?= $t['nilai'] ?>">
              <span><?= htmlspecialchars($t['satuan']) ?></span>
            </div>
            <small><?= htmlspecialchars($t['keterangan']) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:20px;">
        <button type="submit" class="btn-add">💾 Simpan Threshold</button>
      </div>
    </form>
  </div>

  <!-- USER MANAGEMENT -->
  <div class="card-panel" style="margin-bottom:22px;">
    <h3>👥 Manajemen User</h3>
    <p class="sub">Tambah atau hapus akun pengguna</p>

    <form method="post" class="user-add-form">
      <input type="hidden" name="add_user" value="1">
      <div class="filter-chart">
        <div class="field"><label>Username</label><input type="text" name="username" required></div>
        <div class="field"><label>Password</label><input type="password" name="password" required></div>
        <div class="field"><label>Nama Lengkap</label><input type="text" name="nama" required></div>
        <div class="field">
          <label>Role</label>
          <select name="role">
            <option value="user">User</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="filter-actions">
          <button type="submit" class="btn-add">➕ Tambah User</button>
        </div>
      </div>
    </form>

    <div class="table-wrap" style="margin-top:20px;">
      <table class="data-table">
        <thead>
          <tr><th>#</th><th>Username</th><th>Nama</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php $i = 1; while ($u = $users->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['nama']) ?></td>
            <td><span class="badge status-<?= $u['role']==='admin'?'bahaya':'aman' ?>"><?= ucfirst($u['role']) ?></span></td>
            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                <a href="?delete_user=<?= $u['id'] ?>" class="btn-delete"
                   onclick="return confirm('Hapus user <?= htmlspecialchars($u['username']) ?>?')">🗑️ Hapus</a>
              <?php else: ?>
                <span style="color:#94a3b8;font-size:13px;">(Anda)</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- DEVICE INFO -->
  <div class="card-panel">
    <h3>📡 Info Perangkat</h3>
    <p class="sub">Konfigurasi endpoint untuk ESP32</p>
    <div class="code-block">
      <b>Endpoint data:</b><br>
      <?= (isset($_SERVER['HTTPS']) ? 'https' : 'http') ?>://<?= $_SERVER['HTTP_HOST'] ?>/airguard/insert_data.php<br>
      <b>Parameter:</b> token, pm25, mq2, suhu, kelembaban<br>
      <b>Contoh:</b><br>
      insert_data.php?token=airguard-secret-2026&amp;pm25=22.5&amp;mq2=180&amp;suhu=29.1&amp;kelembaban=68.3
    </div>
    <p style="margin-top:14px;font-size:13px;color:#64748b;">
      <b>Komponen:</b> PM2.5 Optical · MQ-2 · DHT22 · OLED 1.3" · Buzzer · LED
    </p>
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