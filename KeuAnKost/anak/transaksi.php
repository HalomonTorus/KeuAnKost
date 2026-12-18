<?php
require_once __DIR__ . '/../config.php';
[$db, $me] = auth_start('anak');
$uid = (int)$me['id'];

function baca_transaksi(array $p)
{
    $jenis = ps($p, 'jenis');
    if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
        return 'Jenis transaksi tidak valid.';
    }
    $kategori = trim(ps($p, 'kategori'));
    if ($kategori === '' || mb_strlen($kategori) > 40) {
        return 'Kategori wajib diisi (maksimal 40 karakter).';
    }
    $jumlah = parse_jumlah(ps($p, 'jumlah'));
    if ($jumlah === null) {
        return 'Jumlah harus berupa angka bulat lebih dari 0.';
    }
    $tanggal = valid_date(ps($p, 'tanggal'));
    if ($tanggal === null) {
        return 'Tanggal tidak valid.';
    }
    $catatan = trim(ps($p, 'catatan'));
    if (mb_strlen($catatan) > 255) {
        return 'Catatan maksimal 255 karakter.';
    }
    return [
        'jenis'    => $jenis,
        'kategori' => $kategori,
        'jumlah'   => $jumlah,
        'catatan'  => $catatan === '' ? null : $catatan,
        'tanggal'  => $tanggal,
    ];
}

$f = filter_transaksi($_GET);
$back = 'transaksi.php?' . query_filter($f);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = ps($_POST, 'aksi');

    if ($aksi === 'tambah') {
        $d = baca_transaksi($_POST);
        if (is_string($d)) {
            flash('danger', $d);
        } elseif ($db->insert('transaksi', $d + ['user_id' => $uid])) {
            $row = $db->fetchOne('SELECT * FROM transaksi WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$uid]);
            if ($row) {
                catat_riwayat($db, $uid, (int)$row['id'], 'tambah', ringkas_transaksi($row));
            }
            flash('success', 'Transaksi berhasil ditambahkan.');
        } else {
            flash('danger', 'Gagal menyimpan transaksi.');
        }
    } elseif ($aksi === 'edit') {
        $id  = (int)ps($_POST, 'id', '0');
        $old = $db->get('transaksi', ['id' => $id, 'user_id' => $uid]);
        $d   = baca_transaksi($_POST);
        if (!$old) {
            flash('danger', 'Transaksi tidak ditemukan.');
        } elseif (is_string($d)) {
            flash('danger', $d);
        } else {
            $baru = $d + ['id' => $id];
            if (ringkas_transaksi($old) === ringkas_transaksi($baru)) {
                flash('info', 'Tidak ada perubahan yang disimpan.');
            } elseif ($db->save('transaksi', $d, ['id' => $id, 'user_id' => $uid])) {
                catat_riwayat($db, $uid, $id, 'edit', 'Sebelum: ' . ringkas_transaksi($old) . '  →  Sesudah: ' . ringkas_transaksi($baru));
                flash('success', 'Transaksi berhasil diperbarui.');
            } else {
                flash('danger', 'Gagal memperbarui transaksi.');
            }
        }
    } elseif ($aksi === 'hapus') {
        $id  = (int)ps($_POST, 'id', '0');
        $old = $db->get('transaksi', ['id' => $id, 'user_id' => $uid]);
        if (!$old) {
            flash('danger', 'Transaksi tidak ditemukan.');
        } else {
            $db->del('transaksi', ['id' => $id, 'user_id' => $uid]);
            catat_riwayat($db, $uid, $id, 'hapus', ringkas_transaksi($old));
            flash('success', 'Transaksi dihapus.');
        }
    }
    header('Location: ' . $back);
    exit;
}

$ringkasan = ringkasan_transaksi($db, $uid, $f['bulan']);
[$rows, $total, $page, $pages] = cari_transaksi($db, $uid, $f);
$riwayat = ambil_riwayat($db, $uid, 30);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>KeuAnKost | Transaksi</title>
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
            <li class="nav-item d-none d-md-block"><span class="nav-link fw-semibold">Transaksi</span></li>
          </ul>
          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <span class="nav-link text-body-secondary"><i class="bi bi-person-circle me-1"></i><?= e($me['user']) ?> (ANAK)</span>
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
          <a href="index.php" class="brand-link">
            <i class="bi bi-wallet2 brand-image opacity-75"></i>
            <span class="brand-text fw-light"><b>KeuAn</b>Kost</span>
          </a>
        </div>
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
              <li class="nav-item">
                <a href="index.php" class="nav-link">
                  <i class="nav-icon bi bi-speedometer2"></i>
                  <p>Dashboard</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="target_tabungan.php" class="nav-link">
                  <i class="nav-icon bi bi-piggy-bank"></i>
                  <p>Target Tabungan</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="transaksi.php" class="nav-link active">
                  <i class="nav-icon bi bi-cash-stack"></i>
                  <p>Transaksi</p>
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
              <div class="col-sm-6"><h3 class="mb-0">Transaksi</h3></div>
            </div>
          </div>
        </div>

        <div class="app-content">
          <div class="container-fluid">
            <?php show_flash(); ?>

            <!-- Ringkasan Periode -->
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

            <!-- Form Tambah & Daftar Transaksi -->
            <div class="row g-3">
              <div class="col-lg-4">
                <div class="card mb-3">
                  <div class="card-header"><h3 class="card-title"><i class="bi bi-plus-circle me-1"></i>Tambah transaksi</h3></div>
                  <form method="post" action="<?= e($back) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="card-body">
                      <div class="mb-3">
                        <label class="form-label" for="tJenis">Jenis</label>
                        <select class="form-select" id="tJenis" name="jenis" required>
                          <option value="pengeluaran">Pengeluaran</option>
                          <option value="pemasukan">Pemasukan</option>
                        </select>
                      </div>
                      <div class="mb-3">
                        <label class="form-label" for="tJumlah">Jumlah</label>
                        <div class="input-group">
                          <span class="input-group-text">Rp</span>
                          <input type="number" class="form-control" id="tJumlah" name="jumlah" min="1" max="<?= JUMLAH_MAKS ?>" step="1" required>
                        </div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label" for="tKategori">Kategori</label>
                        <input type="text" class="form-control" id="tKategori" name="kategori" list="listKategori" maxlength="40" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label" for="tTanggal">Tanggal</label>
                        <input type="date" class="form-control" id="tTanggal" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                      </div>
                      <div class="mb-0">
                        <label class="form-label" for="tCatatan">Catatan <span class="text-body-secondary">(opsional)</span></label>
                        <textarea class="form-control" id="tCatatan" name="catatan" rows="2" maxlength="255"></textarea>
                      </div>
                    </div>
                    <div class="card-footer text-end"><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Simpan</button></div>
                  </form>
                </div>
              </div>

              <div class="col-lg-8">
                <div class="card mb-3">
                  <div class="card-header"><h3 class="card-title"><i class="bi bi-list-ul me-1"></i>Daftar transaksi <span class="text-body-secondary">(<?= (int)$total ?>)</span></h3></div>
                  <div class="card-body">
                    <!-- Filter -->
                    <form method="get" class="row g-2 mb-3">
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

                    <!-- Tabel Transaksi -->
                    <div class="table-responsive">
                      <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                          <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                            <th>Catatan</th>
                            <th class="text-end">Aksi</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php if (!$rows): ?>
                            <tr><td colspan="6" class="text-center text-body-secondary py-4">Tidak ada data transaksi pada periode ini.</td></tr>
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
                                <td class="text-end text-nowrap">
                                  <button type="button" class="btn btn-sm btn-outline-primary btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit"
                                    data-id="<?= (int)$t['id'] ?>" data-jenis="<?= e($t['jenis']) ?>" data-kategori="<?= e($t['kategori']) ?>"
                                    data-jumlah="<?= (int)$t['jumlah'] ?>" data-tanggal="<?= e($t['tanggal']) ?>" data-catatan="<?= e($t['catatan'] ?? '') ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                  </button>
                                  <form method="post" class="d-inline" onsubmit="return confirm('Hapus transaksi ini? Tindakan ini tidak bisa dibatalkan.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
                                  </form>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          <?php endif; ?>
                        </tbody>
                      </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pages > 1): ?>
                      <nav class="mt-3">
                        <ul class="pagination pagination-sm justify-content-end mb-0">
                          <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                              <a class="page-link" href="?<?= e(query_filter(array_merge($f, ['page' => $i]))) ?>"><?= $i ?></a>
                            </li>
                          <?php endfor; ?>
                        </ul>
                      </nav>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Riwayat Aktivitas -->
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

          </div>
        </div>
      </main>

      <!-- Footer -->
      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">Hitam bergetar</div>
        <strong>Copyright &copy; 2026 KeuAnKost.</strong>
      </footer>
    </div>

    <datalist id="listKategori">
      <?php foreach (daftar_kategori() as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?>
    </datalist>

    <!-- Modal edit -->
    <div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= e($back) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" id="eId">
          <div class="modal-header">
            <h5 class="modal-title" id="modalEditLabel">Edit transaksi</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label" for="eJenis">Jenis</label>
              <select class="form-select" id="eJenis" name="jenis" required>
                <option value="pengeluaran">Pengeluaran</option>
                <option value="pemasukan">Pemasukan</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label" for="eJumlah">Jumlah</label>
              <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="number" class="form-control" id="eJumlah" name="jumlah" min="1" max="<?= JUMLAH_MAKS ?>" step="1" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="eKategori">Kategori</label>
              <input type="text" class="form-control" id="eKategori" name="kategori" list="listKategori" maxlength="40" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="eTanggal">Tanggal</label>
              <input type="date" class="form-control" id="eTanggal" name="tanggal" required>
            </div>
            <div class="mb-0">
              <label class="form-label" for="eCatatan">Catatan</label>
              <textarea class="form-control" id="eCatatan" name="catatan" rows="2" maxlength="255"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
          </div>
        </form>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="../assets/js/adminlte.js"></script>
    <script>
      document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var d = btn.dataset;
          document.getElementById('eId').value = d.id;
          document.getElementById('eJenis').value = d.jenis;
          document.getElementById('eJumlah').value = d.jumlah;
          document.getElementById('eKategori').value = d.kategori;
          document.getElementById('eTanggal').value = d.tanggal;
          document.getElementById('eCatatan').value = d.catatan;
        });
      });
    </script>
  </body>
</html>