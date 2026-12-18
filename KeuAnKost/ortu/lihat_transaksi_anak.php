<?php
require_once __DIR__ . '/../config.php';
[$db, $me] = auth_start('ortu');
[$daftarAnak, $anak] = pilih_anak($db, $me);

$uid = $anak ? (int)$anak['id'] : 0;
$anakParam = $uid ? '?anak=' . $uid : '';
$f = filter_transaksi($_GET);
$ringkasan = $uid ? ringkasan_transaksi($db, $uid, $f['bulan']) : ['masuk'=>0,'keluar'=>0,'saldo'=>0];
[$rows, $total, $page, $pages] = $uid ? cari_transaksi($db, $uid, $f) : [[], 0, 1, 1];
$riwayat = $uid ? ambil_riwayat($db, $uid, 30) : [];
?>
<!doctype html>
<html lang="id">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>KeuAnKost | Transaksi Anak</title>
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
            <li class="nav-item d-none d-md-block"><span class="nav-link fw-semibold">Transaksi Anak</span></li>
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
                <a href="index.php<?= e($anakParam) ?>" class="nav-link">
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
                <a href="lihat_transaksi_anak.php<?= e($anakParam) ?>" class="nav-link active">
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
              <div class="col-sm-6"><h3 class="mb-0">Transaksi Anak</h3></div>
            </div>
          </div>
        </div>

        <div class="app-content">
          <div class="container-fluid">
            <?php if (!$daftarAnak): ?>
              <div class="alert alert-warning">Belum ada akun anak yang terdaftar.</div>
            <?php else: ?>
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
                <!-- Ringkasan -->
                <div class="row g-3 mb-3">
                  <div class="col-md-4">
                    <div class="small-box text-bg-success">
                      <div class="inner">
                        <h3><?= rupiah($ringkasan['masuk']) ?></h3>
                        <p>Pemasukan (<?= e(label_periode($f['bulan'])) ?>)</p>
                      </div>
                      <i class="small-box-icon bi bi-arrow-down-circle"></i>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="small-box text-bg-danger">
                      <div class="inner">
                        <h3><?= rupiah($ringkasan['keluar']) ?></h3>
                        <p>Pengeluaran (<?= e(label_periode($f['bulan'])) ?>)</p>
                      </div>
                      <i class="small-box-icon bi bi-arrow-up-circle"></i>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="small-box text-bg-primary">
                      <div class="inner">
                        <h3><?= rupiah($ringkasan['saldo']) ?></h3>
                        <p>Selisih / Sisa (<?= e(label_periode($f['bulan'])) ?>)</p>
                      </div>
                      <i class="small-box-icon bi bi-wallet2"></i>
                    </div>
                  </div>
                </div>

                <!-- Daftar Transaksi Anak -->
                <div class="card mb-3">
                  <div class="card-header"><h3 class="card-title"><i class="bi bi-list-ul me-1"></i>Daftar transaksi <span class="text-body-secondary">(<?= (int)$total ?>)</span></h3></div>
                  <div class="card-body">
                    <form method="get" class="row g-2 mb-3">
                      <input type="hidden" name="anak" value="<?= $uid ?>">
                      <div class="col-md-3"><input type="month" name="bulan" class="form-control form-control-sm" value="<?= e($f['bulan']) ?>"></div>
                      <div class="col-md-2">
                        <select name="jenis" class="form-select form-select-sm">
                          <option value="">Semua Jenis</option>
                          <option value="pemasukan" <?= $f['jenis']==='pemasukan'?'selected':'' ?>>Pemasukan</option>
                          <option value="pengeluaran" <?= $f['jenis']==='pengeluaran'?'selected':'' ?>>Pengeluaran</option>
                        </select>
                      </div>
                      <div class="col-md-3"><input type="text" name="kategori" class="form-control form-control-sm" placeholder="Kategori..." value="<?= e($f['kategori']) ?>"></div>
                      <div class="col-md-2"><input type="text" name="q" class="form-control form-control-sm" placeholder="Cari catatan..." value="<?= e($f['q']) ?>"></div>
                      <div class="col-md-2 d-grid"><button type="submit" class="btn btn-sm btn-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
                    </form>

                    <div class="table-responsive">
                      <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                          <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                            <th>Catatan</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php if (!$rows): ?>
                            <tr><td colspan="5" class="text-center text-body-secondary py-4">Tidak ada data transaksi pada periode ini.</td></tr>
                          <?php else: ?>
                            <?php foreach ($rows as $t): ?>
                              <tr>
                                <td><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                                <td>
                                  <?php if ($t['jenis'] === 'pemasukan'): ?>
                                    <span class="badge bg-success">Pemasukan</span>
                                  <?php else: ?>
                                    <span class="badge bg-danger">Pengeluaran</span>
                                  <?php endif; ?>
                                </td>
                                <td><?= e($t['kategori']) ?></td>
                                <td class="fw-semibold"><?= rupiah($t['jumlah']) ?></td>
                                <td class="text-body-secondary small"><?= e($t['catatan'] ?? '-') ?></td>
                              </tr>
                            <?php endforeach; ?>
                          <?php endif; ?>
                        </tbody>
                      </table>
                    </div>

                    <?php if ($pages > 1): ?>
                      <nav class="mt-3">
                        <ul class="pagination pagination-sm justify-content-end mb-0">
                          <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                              <a class="page-link" href="?<?= e(query_filter(array_merge($f, ['page' => $i]), ['anak' => $uid])) ?>"><?= $i ?></a>
                            </li>
                          <?php endfor; ?>
                        </ul>
                      </nav>
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Riwayat Aktivitas Anak -->
                <div class="card">
                  <div class="card-header"><h3 class="card-title"><i class="bi bi-clock-history me-1"></i>Riwayat Aktivitas Terakhir</h3></div>
                  <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                      <?php if (!$riwayat): ?>
                        <li class="list-group-item text-center text-body-secondary py-3">Belum ada riwayat aktivitas.</li>
                      <?php else: ?>
                        <?php foreach ($riwayat as $rw): ?>
                          <li class="list-group-item d-flex justify-content-between align-items-center small">
                            <div><span class="badge bg-secondary me-2 text-uppercase"><?= e($rw['aksi']) ?></span><?= e($rw['keterangan']) ?></div>
                            <span class="text-body-secondary"><?= isset($rw['created_at']) ? e(date('d/m H:i', strtotime($rw['created_at']))) : '' ?></span>
                          </li>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </ul>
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