<?php
require_once __DIR__ . '/../config.php';
[$db, $me] = auth_start('ortu');
[$daftarAnak, $anak] = pilih_anak($db, $me);

$uid = $anak ? (int)$anak['id'] : 0;
$anakParam = $uid ? '?anak=' . $uid : '';
$bulanIni = date('Y-m');
$ringkasan = $uid ? ringkasan_transaksi($db, $uid, $bulanIni) : ['masuk'=>0,'keluar'=>0,'saldo'=>0];
$targets = $uid ? target_list($db, $uid) : [];
$transaksiTerbaru = $uid ? $db->queryAll("SELECT * FROM transaksi WHERE user_id = ? ORDER BY tanggal DESC, id DESC LIMIT 5", [$uid]) : [];
?>
<!doctype html>
<html lang="id">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>KeuAnKost | Dashboard Orang Tua</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/source-sans-3@5.3.1/index.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/styles/overlayscrollbars.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="../assets/css/adminlte.css" />
  </head>
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
      <!-- Header -->
      <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a>
            </li>
            <li class="nav-item d-none d-md-block"><span class="nav-link fw-semibold">Dashboard Orang Tua</span></li>
          </ul>
          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <span class="nav-link text-body-secondary"><i class="bi bi-person-circle me-1"></i><?= e($me['user']) ?> (ORTU)</span>
            </li>
            <li class="nav-item">
              <a class="nav-link text-danger" href="../index.php" onclick="return confirm('Keluar dari aplikasi?');">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
              </a>
            </li>
          </ul>
        </div>
      </nav>

      <!-- Sidebar -->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
          <a href="index.php<?= e($anakParam) ?>" class="brand-link">
            <i class="bi bi-wallet2 brand-image opacity-75"></i>
            <span class="brand-text fw-light"><b>KeuAn</b>Kost</span>
          </a>
        </div>
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
              <li class="nav-item">
                <a href="index.php<?= e($anakParam) ?>" class="nav-link active">
                  <i class="nav-icon bi bi-speedometer2"></i>
                  <p>Dashboard</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="lihat_target_tabungan_anak.php<?= e($anakParam) ?>" class="nav-link">
                  <i class="nav-icon bi bi-piggy-bank"></i>
                  <p>Target Tabungan Anak</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="lihat_transaksi_anak.php<?= e($anakParam) ?>" class="nav-link">
                  <i class="nav-icon bi bi-cash-stack"></i>
                  <p>Transaksi Anak</p>
                </a>
              </li>
            </ul>
          </nav>
        </div>
      </aside>

      <!-- Main Content -->
      <main class="app-main">
        <div class="app-content-header">
          <div class="container-fluid">
            <div class="row">
              <div class="col-sm-6"><h3 class="mb-0">Dashboard Orang Tua</h3></div>
            </div>
          </div>
        </div>

        <div class="app-content">
          <div class="container-fluid">
            <?php if (!$daftarAnak): ?>
              <div class="alert alert-warning">Belum ada akun anak yang terdaftar.</div>
            <?php else: ?>
              <!-- Pilih Akun Anak -->
              <div class="card mb-3">
                <div class="card-body py-2">
                  <form method="get" class="row align-items-center g-2">
                    <div class="col-auto"><label class="col-form-label fw-semibold"><i class="bi bi-person-badge me-1"></i>Pilih Akun Anak:</label></div>
                    <div class="col-auto">
                      <select name="anak" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($daftarAnak as $a): ?>
                          <option value="<?= (int)$a['id'] ?>" <?= ($anak && (int)$anak['id'] === (int)$a['id']) ? 'selected' : '' ?>><?= e($a['user']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </form>
                </div>
              </div>

              <?php if ($anak): ?>
                <!-- Info Box Ringkasan -->
                <div class="row g-3 mb-3">
                  <div class="col-md-4">
                    <div class="small-box text-bg-success">
                      <div class="inner">
                        <h3><?= rupiah($ringkasan['masuk']) ?></h3>
                        <p>Pemasukan (<?= e(label_periode($bulanIni)) ?>)</p>
                      </div>
                      <i class="small-box-icon bi bi-arrow-down-circle"></i>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="small-box text-bg-danger">
                      <div class="inner">
                        <h3><?= rupiah($ringkasan['keluar']) ?></h3>
                        <p>Pengeluaran (<?= e(label_periode($bulanIni)) ?>)</p>
                      </div>
                      <i class="small-box-icon bi bi-arrow-up-circle"></i>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="small-box text-bg-primary">
                      <div class="inner">
                        <h3><?= rupiah($ringkasan['saldo']) ?></h3>
                        <p>Sisa Saldo (<?= e(label_periode($bulanIni)) ?>)</p>
                      </div>
                      <i class="small-box-icon bi bi-wallet2"></i>
                    </div>
                  </div>
                </div>

                <!-- Target & Transaksi Terbaru Anak -->
                <div class="row g-3">
                  <div class="col-lg-6">
                    <div class="card h-100">
                      <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="bi bi-piggy-bank me-1"></i>Target Tabungan Anak</h3>
                        <a href="lihat_target_tabungan_anak.php?anak=<?= $uid ?>" class="btn btn-sm btn-primary ms-auto">Detail Target</a>
                      </div>
                      <div class="card-body">
                        <?php if (!$targets): ?>
                          <p class="text-body-secondary text-center py-4 mb-0">Anak belum memasang target tabungan.</p>
                        <?php else: ?>
                          <?php foreach (array_slice($targets, 0, 3) as $t): $info = target_info($t); ?>
                            <div class="mb-3">
                              <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold"><?= e($t['nama']) ?></span>
                                <span><?= rupiah($t['terkumpul']) ?> / <?= rupiah($t['target']) ?> (<?= $info['persen'] ?>%)</span>
                              </div>
                              <div class="progress" style="height: 8px;">
                                <div class="progress-bar <?= $info['tercapai'] ? 'bg-success' : 'bg-primary' ?>" style="width: <?= $info['persen'] ?>%"></div>
                              </div>
                            </div>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>

                  <div class="col-lg-6">
                    <div class="card h-100">
                      <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="bi bi-cash-stack me-1"></i>5 Transaksi Terakhir Anak</h3>
                        <a href="lihat_transaksi_anak.php?anak=<?= $uid ?>" class="btn btn-sm btn-primary ms-auto">Detail Transaksi</a>
                      </div>
                      <div class="card-body p-0">
                        <div class="table-responsive">
                          <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                              <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php if (!$transaksiTerbaru): ?>
                                <tr><td colspan="4" class="text-center text-body-secondary py-4">Belum ada transaksi.</td></tr>
                              <?php else: ?>
                                <?php foreach ($transaksiTerbaru as $r): ?>
                                  <tr>
                                    <td><?= e(date('d/m/Y', strtotime($r['tanggal']))) ?></td>
                                    <td>
                                      <?php if ($r['jenis'] === 'pemasukan'): ?>
                                        <span class="badge bg-success">Pemasukan</span>
                                      <?php else: ?>
                                        <span class="badge bg-danger">Pengeluaran</span>
                                      <?php endif; ?>
                                    </td>
                                    <td><?= e($r['kategori']) ?></td>
                                    <td class="fw-semibold"><?= rupiah($r['jumlah']) ?></td>
                                  </tr>
                                <?php endforeach; ?>
                              <?php endif; ?>
                            </tbody>
                          </table>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </main>

      <!-- Footer -->
      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">Hitam bergetar</div>
        <strong>Copyright &copy; 2026 KeuAnKost.</strong>
      </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="../assets/js/adminlte.js"></script>
  </body>
</html>