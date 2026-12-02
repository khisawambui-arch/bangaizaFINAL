<?php
session_start();
require_once __DIR__ . '/db.php';

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$accountType = $_POST['account_type'] ?? 'client';
$adminCode = trim($_POST['admin_code'] ?? '');
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $roleMap = [
        'client' => 'client',
        'business_owner' => 'business_owner',
        'admin' => 'admin',
    ];
    $role = $roleMap[$accountType] ?? 'client';

    if ($fullName === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif ($role === 'admin' && $adminCode !== '' && $adminCode !== 'BANGAIZA-ADMIN') {
        $error = 'Invalid administrator code. Leave it blank or enter BANGAIZA-ADMIN.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $check->execute(['email' => $email]);

        if ($check->fetch()) {
            $error = 'An account with that email address already exists.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, is_active)
                 VALUES (:full_name, :email, :password_hash, :role, 1)'
            );
            $stmt->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => $role,
            ]);

            $success = 'Account created! You can now log in as ' . htmlspecialchars(str_replace('_', ' ', $role), ENT_QUOTES, 'UTF-8') . '.';
            $fullName = '';
            $email = '';
            $adminCode = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create an Account — Bangaiza</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      background: #f5f5f5;
      color: #18181b;
      min-height: 100vh;
    }
    .topbar {
      background: #ffffff;
      border-bottom: 1px solid #e5e7eb;
      padding: 14px 36px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }
    .brand { font-size: 22px; font-weight: 800; color: #111827; text-decoration: none; }
    .nav { display: flex; gap: 20px; align-items: center; }
    .nav a { color: #374151; text-decoration: none; font-size: 14px; font-weight: 500; }
    .wrap {
      max-width: 480px;
      margin: 36px auto;
      padding: 0 20px;
    }
    .card {
      background: #ffffff;
      border: 1px solid #e5e7eb;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 12px 30px rgba(17, 24, 39, 0.06);
    }
    h1 { font-size: 26px; font-weight: 800; color: #111827; margin-bottom: 4px; }
    .sub { font-size: 13.5px; color: #6b7280; margin-bottom: 20px; }
    .field { margin-bottom: 14px; }
    label { display: block; font-size: 12.5px; font-weight: 700; color: #111827; margin-bottom: 6px; }
    input, select {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #d1d5db;
      border-radius: 8px;
      font-size: 14px;
      background: #ffffff;
    }
    .hint { font-size: 12px; color: #6b7280; margin-top: 4px; }
    .btn {
      width: 100%;
      background: #111827;
      color: #ffffff;
      border: none;
      padding: 12px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      margin-top: 6px;
    }
    .btn:hover { background: #1f2937; }
    .alert-err {
      background: #fef2f2; color: #991b1b; border: 1px solid #fecaca;
      padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px;
    }
    .alert-ok {
      background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;
      padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px;
    }
    .bottom {
      text-align: center;
      margin-top: 16px;
      font-size: 13px;
      color: #4b5563;
    }
    .bottom a { color: #111827; font-weight: 700; text-decoration: none; }
  </style>
</head>
<body>
  <header class="topbar">
    <a href="index.php" class="brand">Bangaiza</a>
    <nav class="nav">
      <a href="index.php">Home</a>
      <a href="games_sports.php">Explore Spaces</a>
      <a href="login.php">Log In</a>
    </nav>
  </header>

  <main class="wrap">
    <div class="card">
      <h1>Create an Account</h1>
      <p class="sub">Register as a client, business owner, or administrator on Bangaiza.</p>

      <?php if ($error !== ''): ?>
        <div class="alert-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <?php if ($success !== ''): ?>
        <div class="alert-ok">
          <?= $success ?> <a href="login.php" style="color:#166534; font-weight:700; text-decoration:underline;">Go to Log In</a>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php">
        <div class="field">
          <label for="full_name">Full Name</label>
          <input id="full_name" type="text" name="full_name" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your full name" required />
        </div>

        <div class="field">
          <label for="email">Email Address</label>
          <input id="email" type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your email address" required />
        </div>

        <div class="field">
          <label for="account_type">Account Type</label>
          <select id="account_type" name="account_type">
            <option value="client" <?= $accountType === 'client' ? 'selected' : '' ?>>Client (Book spaces)</option>
            <option value="business_owner" <?= $accountType === 'business_owner' ? 'selected' : '' ?>>Business Owner (List spaces)</option>
            <option value="admin" <?= $accountType === 'admin' ? 'selected' : '' ?>>Administrator (Platform oversight)</option>
          </select>
        </div>

        <div class="field" id="adminCodeField" style="<?= $accountType === 'admin' ? '' : 'display:none;' ?>">
          <label for="admin_code">Administrator Setup Code (Optional for testing)</label>
          <input id="admin_code" type="text" name="admin_code" value="<?= htmlspecialchars($adminCode, ENT_QUOTES, 'UTF-8') ?>" placeholder="Leave blank or enter BANGAIZA-ADMIN" />
          <div class="hint">Optional code for testing admin registration: <strong>BANGAIZA-ADMIN</strong>.</div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <input id="password" type="password" name="password" placeholder="Create a password" required />
        </div>

        <div class="field">
          <label for="confirm_password">Confirm Password</label>
          <input id="confirm_password" type="password" name="confirm_password" placeholder="Confirm your password" required />
        </div>

        <button type="submit" class="btn">Create Account</button>
      </form>

      <div class="bottom">
        Already have an account? <a href="login.php">Log in</a>
      </div>
    </div>
  </main>

  <script>
    const typeSelect = document.getElementById('account_type');
    const adminCodeField = document.getElementById('adminCodeField');
    if (typeSelect && adminCodeField) {
      typeSelect.addEventListener('change', () => {
        adminCodeField.style.display = typeSelect.value === 'admin' ? 'block' : 'none';
      });
    }
  </script>
</body>
</html>