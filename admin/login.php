<?php
require_once __DIR__ . '/../includes/config.php';

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$siteName = siteSetting('site_name', SITE_NAME);
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = db()->prepare("SELECT id, username, password, full_name FROM admins WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $admin = $res->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION[ADMIN_SESSION_KEY] = true;
                $_SESSION['admin_id']        = (int)$admin['id'];
                $_SESSION['admin_name']      = $admin['full_name'];
                $_SESSION['admin_username']  = $admin['username'];
                $stmt->close();
                header('Location: index.php');
                exit;
            }
        }
        $stmt->close();
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — <?php echo htmlspecialchars($siteName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <?php echo renderBrandSvg(38) ?>
      <span style="font-family:var(--font-display); font-size:1.35rem; font-weight:800; color:#fff; letter-spacing:-.02em;"><?php echo htmlspecialchars($siteName) ?></span>
    </div>
    <p class="login-subtitle">Operations Console — Authorised Personnel Only</p>

    <?php if ($error): ?>
    <div class="alert alert-error" style="background:rgba(239,68,68,.18); border-color:rgba(239,68,68,.4); color:#FCA5A5;">
      ⚠ <?php echo htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group" style="margin-bottom:16px;">
        <label class="form-label">Username</label>
        <input
          type="text"
          name="username"
          class="form-control"
          placeholder="Enter admin username"
          value="<?php echo htmlspecialchars($_POST['username'] ?? '') ?>"
          autocomplete="username"
          required
        >
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input
          type="password"
          name="password"
          class="form-control"
          placeholder="Enter password"
          autocomplete="current-password"
          required
        >
      </div>
      <button type="submit" class="btn btn-primary login-btn">Sign In to Console</button>
    </form>

    <p style="margin-top:20px; text-align:center; font-size:.78rem; color:rgba(255,255,255,.35);">
      <a href="/" style="color:rgba(255,255,255,.55); text-decoration:underline;">← Return to Public Tracking</a>
    </p>
  </div>
</div>

</body>
</html>
