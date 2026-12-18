<?php
require_once __DIR__ . '/../config.php';
[$db, $me] = auth_start('anak');
$uid = (int)$me['id'];

function baca_target(array $p, bool $denganTerkumpul)
{
    $nama = trim(ps($p, 'nama'));
    if ($nama === '' || mb_strlen($nama) > 80) {
        return 'Nama target wajib diisi (maksimal 80 karakter).';
    }
    $target = parse_jumlah(ps($p, 'target'));
    if ($target === null) {
        return 'Jumlah target harus berupa angka bulat lebih dari 0.';
    }
    $tenggat = null;
    if (trim(ps($p, 'tenggat')) !== '') {
        $tenggat = valid_date(trim(ps($p, 'tenggat')));
        if ($tenggat === null) {
            return 'Tanggal tenggat tidak valid.';
        }
    }
    $data = ['nama' => $nama, 'target' => $target, 'tenggat' => $tenggat];
    if ($denganTerkumpul) {
        $kum = trim(ps($p, 'terkumpul', '0'));
        if ($kum === '') {
            $kum = '0';
        }
        if (!preg_match('/^\d{1,12}$/', $kum)) {
            return 'Dana terkumpul harus berupa angka bulat 0 atau lebih.';
        }
        $data['terkumpul'] = (int)$kum;
    }
    return $data;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = ps($_POST, 'aksi');
    $id   = (int)ps($_POST, 'id', '0');

    if ($aksi === 'tambah') {
        $d = baca_target($_POST, true);
        if (is_string($d)) {
            flash('danger', $d);
        } elseif ($db->insert('target_tabungan', $d + ['user_id' => $uid])) {
            flash('success', 'Target tabungan berhasil dipasang.');
        } else {
            flash('danger', 'Gagal menyimpan target.');
        }
    } elseif ($aksi === 'edit') {
        $old = $db->get('target_tabungan', ['id' => $id, 'user_id' => $uid]);
        $d   = baca_target($_POST, true);
        if (!$old) {
            flash('danger', 'Target tidak ditemukan.');
        } elseif (is_string($d)) {
            flash('danger', $d);
        } elseif ($db->save('target_tabungan', $d, ['id' => $id, 'user_id' => $uid])) {
            flash('success', 'Target tabungan diperbarui.');
        } else {
            flash('danger', 'Gagal memperbarui target.');
        }
    } elseif ($aksi === 'setor') {
        $old    = $db->get('target_tabungan', ['id' => $id, 'user_id' => $uid]);
        $jumlah = parse_jumlah(ps($_POST, 'jumlah'));
        if (!$old) {
            flash('danger', 'Target tidak ditemukan.');
        } elseif ($jumlah === null) {
            flash('danger', 'Jumlah setoran harus berupa angka bulat lebih dari 0.');
        } elseif ((int)$old['terkumpul'] + $jumlah > JUMLAH_MAKS) {
            flash('danger', 'Jumlah terkumpul melebihi batas yang diizinkan.');
        } elseif ($db->save('target_tabungan', ['terkumpul' => (int)$old['terkumpul'] + $jumlah], ['id' => $id, 'user_id' => $uid])) {
            flash('success', 'Setoran ' . rupiah($jumlah) . ' ditambahkan ke "' . $old['nama'] . '".');
        } else {
            flash('danger', 'Gagal menambahkan setoran.');
        }
    } elseif ($aksi === 'hapus') {
        $old = $db->get('target_tabungan', ['id' => $id, 'user_id' => $uid]);
        if (!$old) {
            flash('danger', 'Target tidak ditemukan.');
        } else {
            $db->del('target_tabungan', ['id' => $id, 'user_id' => $uid]);
            flash('success', 'Target "' . $old['nama'] . '" dihapus.');
        }
    }
    header('Location: target_tabungan.php');
    exit;
}

$targets = target_list($db, $uid);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>KeuAnKost | Target Tabungan</title>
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
            <li class="nav-item d-none d-md-block"><span class="nav-link fw-semibold">Target Tabungan</span></li>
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
                <a href="target_tabungan.php" class="nav-link active">
                  <i class="nav-icon bi bi-piggy-bank"></i>
                  <p>Target Tabungan</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="transaksi.php" class="nav-link">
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
              <div class="col-sm-6"><h3 class="mb-0">Target Tabungan</h3></div>
            </div>
          </div>
        </div>

        <div class="app-content">
          <div class="container-fluid">
            <?php show_flash(); ?>

            <div class="row g-3">
              <!-- Form Tambah Target -->
              <div class="col-lg-4">
                <div class="card mb-3">
                  <div class="card-header"><h3 class="card-title"><i class="bi bi-flag me-1"></i>Pasang target baru</h3></div>
                  <form method="post" action="target_tabungan.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="card-body">
                      <div class="mb-3">
                        <label class="form-label" for="nNama">Nama anak</label>
                        <input type="text" class="form-control" id="nNama" name="nama" maxlength="80" placeholder="Contoh=Ali" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label" for="nTarget">Jumlah target</label>
                        <div class="input-group">
                          <span class="input-group-text">Rp</span>
                          <input type="number" class="form-control" id="nTarget" name="target" min="1" max="<?= JUMLAH_MAKS ?>" step="1" required>
                        </div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label" for="nKum">Sudah terkumpul <span class="text-body-secondary">(opsional)</span></label>
                        <div class="input-group">
                          <span class="input-group-text">Rp</span>
                          <input type="number" class="form-control" id="nKum" name="terkumpul" min="0" max="<?= JUMLAH_MAKS ?>" step="1" value="0">
                        </div>
                      </div>
                      <div class="mb-0">
                        <label class="form-label" for="nTenggat">Tenggat <span class="text-body-secondary">(opsional)</span></label>
                        <input type="date" class="form-control" id="nTenggat" name="tenggat" min="<?= date('Y-m-d') ?>">
                      </div>
                    </div>
                    <div class="card-footer text-end"><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Pasang target</button></div>
                  </form>
                </div>
              </div>

              <!-- Daftar Target Tabungan -->
              <div class="col-lg-8">
                <?php if (!$targets): ?>
                  <div class="card">
                    <div class="card-body text-center text-body-secondary py-5">
                      <i class="bi bi-piggy-bank fs-1 d-block mb-2"></i>Belum ada target tabungan. Pasang target pertama Anda di samping.
                    </div>
                  </div>
                <?php else: ?>
                  <div class="row g-3">
                    <?php foreach ($targets as $t): $i = target_info($t); ?>
                      <div class="col-md-6">
                        <div class="card h-100 shadow-sm">
                          <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0 fw-bold"><?= e($t['nama']) ?></h5>
                            <?php if ($i['tercapai']): ?>
                              <span class="badge bg-success">Tercapai</span>
                            <?php else: ?>
                              <span class="badge bg-primary"><?= $i['persen'] ?>%</span>
                            <?php endif; ?>
                          </div>
                          <div class="card-body">
                            <div class="d-flex justify-content-between small mb-1">
                              <span>Terkumpul: <strong><?= rupiah($t['terkumpul']) ?></strong></span>
                              <span>Target: <strong><?= rupiah($t['target']) ?></strong></span>
                            </div>
                            <div class="progress mb-2" style="height: 10px;">
                              <div class="progress-bar <?= $i['tercapai'] ? 'bg-success' : 'bg-primary' ?>" style="width: <?= $i['persen'] ?>%"></div>
                            </div>
                            <div class="text-body-secondary small">
                              <i class="bi bi-calendar-event me-1"></i>Tenggat: <?= !empty($t['tenggat']) ? e(date('d M Y', strtotime($t['tenggat']))) : 'Tanpa tenggat' ?>
                              <?= !$i['tercapai'] ? ' &bull; Kurang ' . rupiah($i['sisa']) : '' ?>
                            </div>
                          </div>
                          <div class="card-footer bg-transparent text-end">
                            <?php if (!$i['tercapai']): ?>
                              <button type="button" class="btn btn-sm btn-success btn-setor" data-bs-toggle="modal" data-bs-target="#modalSetor"
                                data-id="<?= (int)$t['id'] ?>" data-nama="<?= e($t['nama']) ?>"><i class="bi bi-plus-lg"></i> Setor</button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit"
                              data-id="<?= (int)$t['id'] ?>" data-nama="<?= e($t['nama']) ?>" data-target="<?= (int)$t['target'] ?>"
                              data-terkumpul="<?= (int)$t['terkumpul'] ?>" data-tenggat="<?= e($t['tenggat'] ?? '') ?>"><i class="bi bi-pencil-square"></i> Edit</button>
                            <form method="post" action="target_tabungan.php" class="d-inline" onsubmit="return confirm('Hapus target ini?');">
                              <?= csrf_field() ?>
                              <input type="hidden" name="aksi" value="hapus">
                              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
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

    <!-- Modal setor -->
    <div class="modal fade" id="modalSetor" tabindex="-1" aria-labelledby="modalSetorLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post" action="target_tabungan.php">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="setor">
          <input type="hidden" name="id" id="sId">
          <div class="modal-header">
            <h5 class="modal-title" id="modalSetorLabel">Tambah setoran: <span id="sNama"></span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <label class="form-label" for="sJumlah">Jumlah setoran</label>
            <div class="input-group">
              <span class="input-group-text">Rp</span>
              <input type="number" class="form-control" id="sJumlah" name="jumlah" min="1" max="<?= JUMLAH_MAKS ?>" step="1" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success">Setor</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal edit -->
    <div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post" action="target_tabungan.php">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" id="eId">
          <div class="modal-header">
            <h5 class="modal-title" id="modalEditLabel">Edit target tabungan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label" for="eNama">Nama target</label>
              <input type="text" class="form-control" id="eNama" name="nama" maxlength="80" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="eTarget">Jumlah target</label>
              <div class="input-group"><span class="input-group-text">Rp</span>
                <input type="number" class="form-control" id="eTarget" name="target" min="1" max="<?= JUMLAH_MAKS ?>" step="1" required></div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="eKum">Dana terkumpul</label>
              <div class="input-group"><span class="input-group-text">Rp</span>
                <input type="number" class="form-control" id="eKum" name="terkumpul" min="0" max="<?= JUMLAH_MAKS ?>" step="1" required></div>
            </div>
            <div class="mb-0">
              <label class="form-label" for="eTenggat">Tenggat</label>
              <input type="date" class="form-control" id="eTenggat" name="tenggat">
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
      document.querySelectorAll('.btn-setor').forEach(function (b) {
        b.addEventListener('click', function () {
          document.getElementById('sId').value = b.dataset.id;
          document.getElementById('sNama').textContent = b.dataset.nama;
          document.getElementById('sJumlah').value = '';
        });
      });
      document.querySelectorAll('.btn-edit').forEach(function (b) {
        b.addEventListener('click', function () {
          var d = b.dataset;
          document.getElementById('eId').value = d.id;
          document.getElementById('eNama').value = d.nama;
          document.getElementById('eTarget').value = d.target;
          document.getElementById('eKum').value = d.terkumpul;
          document.getElementById('eTenggat').value = d.tenggat;
        });
      });
    </script>
  </body>
</html>