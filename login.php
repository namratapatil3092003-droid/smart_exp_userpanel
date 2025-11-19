<?php
// user_login.php
session_start();

// ---------- CONFIG - change these to match your environment ----------
$db_host = 'localhost';
$db_name = 'smart_expanse_db';      // change if your DB name is different
$db_user = 'root';
$db_pass = 'root';              // your mysql password
// ------------------------------------------------------------------

// Redirect if already logged in (simple)
if (isset($_SESSION['user_id'])) {
    header('Location: user_dashboard.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // get inputs
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($identifier === '') {
        $errors[] = 'Please enter username or email.';
    }
    if ($password === '') {
        $errors[] = 'Please enter password.';
    }

    if (empty($errors)) {
        // connect using PDO
        try {
            $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
        } catch (Exception $e) {
            $errors[] = 'Database connection failed.';
        }
    }

    if (empty($errors)) {
        // Try to find user by username OR email
        $sql = "SELECT id, username, email, password_hash FROM users_panel WHERE username = :ident OR email = :ident LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':ident' => $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            // success - set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];

            // optional "remember me" - simple (set cookie). For production use more secure persistent login.
            if ($remember) {
                setcookie('remember_user', $user['id'], time() + (86400 * 30), "/");
            }

            header('Location: user_dashboard.php');
            exit;
        } else {
            $errors[] = 'Invalid credentials.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>User Login - Smart Expense</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap 5 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    /* page background like your screenshot */
    html,body {height:100%;}
    body{
      background: linear-gradient(120deg, #6d7bef 0%, #7b58c6 100%);
      font-family: "Helvetica Neue", Arial, sans-serif;
    }
    .login-card{
      width:420px;
      margin:40px auto;
      background:#fff;
      border-radius:12px;
      box-shadow:0 10px 30px rgba(0,0,0,0.12);
      padding:36px;
    }
    .logo-space { height: 48px; /* reserved space where BERRY used to be */ }
    h2 { font-weight:700; font-size:32px; margin-top:6px; }
    .sub-text { color:#6c757d; margin-bottom:18px; }
    .form-control{
      border-radius:10px;
      height:52px;
      box-shadow:none;
    }
    .btn-gradient{
      background: linear-gradient(90deg,#5f66f4,#7b4fc6);
      color:#fff;
      border-radius:10px;
      height:48px;
      font-weight:600;
    }
    .separator {
      display:flex; align-items:center; gap:12px; color:#bdbdbd; margin:22px 0;
    }
    .small-link { color:#6c63c9; text-decoration: none; }
    /* responsive */
    @media (max-width:480px){
      .login-card { width:92%; padding:22px; }
    }
  </style>
</head>
<body>
  <div class="d-flex align-items-center justify-content-center" style="min-height:100vh;">
    <div class="login-card">

      <!-- LOGO SPACE intentionally left blank to remove "BERRY" -->
      <div class="logo-space text-center"></div>

      <div class="text-center">
        <h2>Welcome Back</h2>
        <div class="sub-text">Enter your credentials to continue</div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="mb-3">
          <input name="identifier" value="<?php echo isset($identifier) ? htmlspecialchars($identifier) : ''; ?>" class="form-control" placeholder="Username or Email Address" />
        </div>

        <div class="mb-3">
          <input name="password" type="password" class="form-control" placeholder="Password" />
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label" for="remember">Remember me</label>
          </div>
          <div><a href="forgot_password.php" class="small-link">Forgot Password?</a></div>
        </div>

        <div class="d-grid mb-3">
          <button class="btn btn-gradient" type="submit">Sign In</button>
        </div>

        <div class="separator">
          <hr style="flex:1; border-top:1px solid #eee; margin:0;">
          <div>or</div>
          <hr style="flex:1; border-top:1px solid #eee; margin:0;">
        </div>

        <div class="text-center">
          <div>Don't have an account? <a href="register.php" class="small-link">Sign Up here</a></div>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
