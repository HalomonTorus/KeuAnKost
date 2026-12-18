<?php
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
session_start();

require_once("config.php");
$db = new Database();

$daftarRole = ['ortu', 'anak'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION = [];
}

$error = "";

if (isset($_POST['clogin'])) {
    $tuser = trim($_POST['tusers'] ?? '');
    $tpass = md5($_POST['tpass'] ?? '');

    $d = $db->get("users", ['user' => $tuser, 'password' => $tpass]);

    if ($d) {
        $role = strtolower($d['role']);

        if (in_array($role, $daftarRole, true)) {
            session_regenerate_id(true);
            $_SESSION['username']      = $d['user'];
            $_SESSION['role']          = $role;
            $_SESSION[$role]           = true;
            $_SESSION['last_activity'] = time();

            header("location: ./$role/index.php");
            exit;
        } else {
            $error = "Role akun tidak dikenali.";
        }
    } else {
        $error = "Username atau Password Salah!";
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>KeuAnKost | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="./assets/css/adminlte.css" />
  </head>
  <body class="login-page bg-body-secondary">
    <main class="login-box">
      <h1 class="login-logo">
        <a href="./"><b>KeuAn</b>Kost</a>
      </h1>
      <div class="card">
        <div class="card-body login-card-body">
          <p class="login-box-msg">Silakan login untuk memulai sesi</p>

          <?php if ($error !== ""): ?>
            <div class="alert alert-danger py-2" role="alert">
              <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>

          <form action="" method="post">
            <label class="visually-hidden" for="loginUser">Username</label>
            <div class="input-group mb-3">
              <input id="loginUser" name="tusers" type="text" class="form-control" placeholder="Username" value="<?= htmlspecialchars($_POST['tusers'] ?? '') ?>" required autofocus />
              <div class="input-group-text"><span class="bi bi-person"></span></div>
            </div>

            <label class="visually-hidden" for="loginPassword">Password</label>
            <div class="input-group mb-3">
              <input id="loginPassword" name="tpass" type="password" class="form-control" placeholder="Password" required />
              <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
            </div>

            <div class="row">
              <div class="col-5 ms-auto">
                <div class="d-grid gap-2">
                  <button type="submit" name="clogin" class="btn btn-primary">Sign In</button>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="./assets/js/adminlte.js"></script>
  </body>
</html>