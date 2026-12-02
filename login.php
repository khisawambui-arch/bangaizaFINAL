<?php
session_start();
require_once __DIR__ . '/db.php';

function resolveLoginBackground(): string
{
    $candidates = [
        'assets/login-bg.png',
        'assets/login-bg.jpg',
        'assets/login-bg.webp',
        'assets/bangaiza-hero.png',
        'assets/bangaiza-hero.jpg',
        'assets/bangaiza-hero.webp',
        'assets/hero-bg.png',
        'assets/hero-bg.jpg',
        'assets/banner.png',
        'assets/banner.jpg',
        'login-bg.png',
        'login-bg.jpg',
    ];

    foreach ($candidates as $relativePath) {
        $fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($fullPath)) {
            return $relativePath;
        }
    }

    return '';
}

$bgImage = resolveLoginBackground();
$selectedRole = $_POST['role'] ?? 'client';
$emailValue = trim($_POST['email'] ?? '');
$errorMessage = '';
$infoMessage = !empty($_GET['logged_out']) ? 'You have been signed out.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roleInput = strtolower(trim($_POST['role'] ?? 'client'));
    $roleMap = [
        'client' => 'client',
        'business owner' => 'business_owner',
        'business_owner' => 'business_owner',
        'administrator' => 'admin',
        'admin' => 'admin',
    ];
    $expectedRole = $roleMap[$roleInput] ?? 'client';
    $selectedRole = $expectedRole;

    $password = $_POST['password'] ?? '';

    if ($emailValue === '' || $password === '') {
        $errorMessage = 'Please enter both your email address and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $emailValue]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errorMessage = 'Invalid email or password.';
        } elseif ((int) $user['is_active'] !== 1) {
            $errorMessage = 'This account is currently inactive. Please contact an administrator.';
        } elseif ($user['role'] !== $expectedRole) {
            $errorMessage = 'Selected account role does not match this account.';
        } else {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'business_owner') {
                header('Location: owners.php');
                exit;
            } elseif ($user['role'] === 'admin') {
                header('Location: admin_dashboard.php');
                exit;
            } else {
                header('Location: my_bookings.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Welcome Back — Bangaiza</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      background-color: #f6f4f0;
      color: #18181b;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* Top Bar */
    .bz-topbar {
      background-color: #ffffff;
      border-bottom: 1px solid #e5e7eb;
      padding: 14px 36px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .bz-brand {
      font-size: 22px;
      font-weight: 800;
      letter-spacing: -0.02em;
      color: #111827;
      text-decoration: none;
    }

    .bz-nav {
      display: flex;
      align-items: center;
      gap: 24px;
      flex-wrap: wrap;
    }

    .bz-nav a {
      color: #374151;
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
    }

    .bz-nav a:hover {
      color: #111827;
    }

    /* Split Layout */
    .bz-split {
      flex: 1;
      display: grid;
      grid-template-columns: 1fr 1fr;
      min-height: calc(100vh - 59px);
    }

    .bz-left {
      position: relative;
      padding: 64px 56px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      overflow: hidden;
      background:
        linear-gradient(135deg, rgba(255, 250, 245, 0.90) 0%, rgba(254, 238, 224, 0.86) 55%, rgba(253, 226, 206, 0.88) 100%)
        <?php if ($bgImage !== ''): ?>, url('<?= htmlspecialchars($bgImage, ENT_QUOTES, 'UTF-8') ?>')<?php endif; ?>;
      background-size: cover;
      background-position: center bottom;
      background-repeat: no-repeat;
    }

    .bz-left-content {
      position: relative;
      z-index: 2;
      max-width: 460px;
    }

    .bz-left h1 {
      font-size: 48px;
      font-weight: 800;
      letter-spacing: -0.025em;
      color: #111827;
      margin-bottom: 12px;
      line-height: 1.08;
    }

    .bz-lead {
      font-size: 22px;
      font-weight: 500;
      color: #1f2937;
      line-height: 1.35;
      margin-bottom: 14px;
    }

    .bz-sub {
      font-size: 15px;
      color: #4b5563;
      line-height: 1.5;
      margin-bottom: 34px;
    }

    .bz-features {
      display: flex;
      flex-direction: column;
      gap: 22px;
    }

    .bz-feature {
      display: flex;
      align-items: flex-start;
      gap: 14px;
    }

    .bz-icon-circle {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background-color: #ffffff;
      border: 1px solid #e5e7eb;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      color: #374151;
      flex-shrink: 0;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
    }

    .bz-feature-title {
      font-size: 15px;
      font-weight: 700;
      color: #111827;
      margin-bottom: 2px;
    }

    .bz-feature-desc {
      font-size: 13.5px;
      color: #4b5563;
    }

    /* Right Form Pane */
    .bz-right {
      background-color: #f4f5f7;
      padding: 40px 28px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .bz-card {
      width: 100%;
      max-width: 440px;
      background-color: #ffffff;
      border: 1px solid #e5e7eb;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 12px 32px rgba(17, 24, 39, 0.06);
    }

    .bz-card h2 {
      font-size: 26px;
      font-weight: 800;
      color: #111827;
      margin-bottom: 4px;
    }

    .bz-card-sub {
      font-size: 13.5px;
      color: #6b7280;
      margin-bottom: 18px;
    }

    .bz-label {
      display: block;
      font-size: 12.5px;
      font-weight: 700;
      color: #374151;
      margin-bottom: 8px;
    }

    .bz-role-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 8px;
      margin-bottom: 16px;
    }

    .bz-role-box {
      border: 1px solid #d1d5db;
      border-radius: 10px;
      padding: 10px 8px;
      cursor: pointer;
      background-color: #ffffff;
      text-align: center;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .bz-role-box input {
      display: none;
    }

    .bz-role-box.active {
      border: 2px solid #111827;
      background-color: #fafafa;
    }

    .bz-role-name {
      display: block;
      font-size: 12.5px;
      font-weight: 700;
      color: #111827;
    }

    .bz-role-hint {
      display: block;
      font-size: 10.5px;
      color: #6b7280;
      margin-top: 2px;
    }

    .bz-field {
      margin-bottom: 14px;
    }

    .bz-field label {
      display: block;
      font-size: 12.5px;
      font-weight: 700;
      color: #111827;
      margin-bottom: 6px;
    }

    .bz-field input {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #d1d5db;
      border-radius: 8px;
      font-size: 14px;
      color: #111827;
      background-color: #ffffff;
    }

    .bz-field input:focus {
      outline: none;
      border-color: #111827;
    }

    .bz-pw-wrap {
      position: relative;
    }

    .bz-pw-wrap input {
      padding-right: 54px;
    }

    .bz-pw-btn {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      font-size: 12px;
      font-weight: 600;
      color: #4b5563;
      cursor: pointer;
    }

    .bz-submit {
      width: 100%;
      background-color: #111827;
      color: #ffffff;
      border: none;
      border-radius: 8px;
      padding: 12px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      margin-top: 4px;
    }

    .bz-submit:hover {
      background-color: #1f2937;
    }

    .bz-alert-err {
      background-color: #fef2f2;
      color: #991b1b;
      border: 1px solid #fecaca;
      border-radius: 8px;
      padding: 10px 12px;
      font-size: 13px;
      margin-bottom: 14px;
    }

    .bz-alert-ok {
      background-color: #f0fdf4;
      color: #166534;
      border: 1px solid #bbf7d0;
      border-radius: 8px;
      padding: 10px 12px;
      font-size: 13px;
      margin-bottom: 14px;
    }

    .bz-footer-link {
      text-align: center;
      margin-top: 16px;
      font-size: 13px;
      color: #4b5563;
    }

    .bz-footer-link a {
      color: #111827;
      font-weight: 700;
      text-decoration: none;
    }

    @media (max-width: 900px) {
      .bz-split {
        grid-template-columns: 1fr;
      }

      .bz-left {
        padding: 40px 24px;
      }

      .bz-left h1 {
        font-size: 36px;
      }
    }
  </style>
</head>
<body>
  <header class="bz-topbar">
    <a href="index.php" class="bz-brand">Bangaiza</a>
    <nav class="bz-nav">
      <a href="index.php">Home</a>
      <a href="games_sports.php">Explore Spaces</a>
      <a href="about.php">About</a>
      <a href="contact.php">Contact</a>
    </nav>
  </header>

  <main class="bz-split">
    <section class="bz-left">
      <div class="bz-left-content">
        <h1>Bangaiza</h1>
        <p class="bz-lead">Discover and book recreational spaces near you.</p>
        <p class="bz-sub">Sports, leisure and event spaces all in one place.<br>For individuals, groups and businesses.</p>

        <div class="bz-features">
          <div class="bz-feature">
            <div class="bz-icon-circle" aria-hidden="true">&#128269;</div>
            <div>
              <div class="bz-feature-title">Find</div>
              <div class="bz-feature-desc">Explore a variety of recreational spaces.</div>
            </div>
          </div>

          <div class="bz-feature">
            <div class="bz-icon-circle" aria-hidden="true">&#128197;</div>
            <div>
              <div class="bz-feature-title">Book</div>
              <div class="bz-feature-desc">Reserve your preferred space easily.</div>
            </div>
          </div>

          <div class="bz-feature">
            <div class="bz-icon-circle" aria-hidden="true">&#128101;</div>
            <div>
              <div class="bz-feature-title">Play</div>
              <div class="bz-feature-desc">Enjoy and make the most of your free time.</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="bz-right">
      <div class="bz-card">
        <h2>Welcome Back</h2>
        <p class="bz-card-sub">Log in to your Bangaiza account</p>

        <?php if ($infoMessage !== ''): ?>
          <div class="bz-alert-ok"><?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
          <div class="bz-alert-err"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
          <span class="bz-label">I am logging in as</span>
          <div class="bz-role-grid" id="bzRoleGrid">
            <label class="bz-role-box <?= $selectedRole === 'client' ? 'active' : '' ?>">
              <input type="radio" name="role" value="client" <?= $selectedRole === 'client' ? 'checked' : '' ?> />
              <span class="bz-role-name">Client</span>
              <span class="bz-role-hint">Find &amp; book</span>
            </label>

            <label class="bz-role-box <?= $selectedRole === 'business_owner' ? 'active' : '' ?>">
              <input type="radio" name="role" value="business_owner" <?= $selectedRole === 'business_owner' ? 'checked' : '' ?> />
              <span class="bz-role-name">Business Owner</span>
              <span class="bz-role-hint">Manage spaces</span>
            </label>

            <label class="bz-role-box <?= $selectedRole === 'admin' ? 'active' : '' ?>">
              <input type="radio" name="role" value="admin" <?= $selectedRole === 'admin' ? 'checked' : '' ?> />
              <span class="bz-role-name">Administrator</span>
              <span class="bz-role-hint">Platform oversight</span>
            </label>
          </div>

          <div class="bz-field">
            <label for="email">Email Address</label>
            <input id="email" type="email" name="email" value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your email address" required />
          </div>

          <div class="bz-field">
            <label for="password">Password</label>
            <div class="bz-pw-wrap">
              <input id="password" type="password" name="password" placeholder="Enter your password" required />
              <button type="button" class="bz-pw-btn" id="bzTogglePw">Show</button>
            </div>
          </div>

          <button type="submit" class="bz-submit">Log In</button>
        </form>

        <div class="bz-footer-link">
          Don't have an account? <a href="register.php">Create an account</a>
        </div>
      </div>
    </section>
  </main>

  <script>
    document.querySelectorAll('#bzRoleGrid .bz-role-box').forEach((box) => {
      box.addEventListener('click', () => {
        document.querySelectorAll('#bzRoleGrid .bz-role-box').forEach((el) => el.classList.remove('active'));
        box.classList.add('active');
        const input = box.querySelector('input[type="radio"]');
        if (input) input.checked = true;
      });
    });

    const togglePwBtn = document.getElementById('bzTogglePw');
    const pwField = document.getElementById('password');
    if (togglePwBtn && pwField) {
      togglePwBtn.addEventListener('click', () => {
        const isPw = pwField.type === 'password';
        pwField.type = isPw ? 'text' : 'password';
        togglePwBtn.textContent = isPw ? 'Hide' : 'Show';
      });
    }
  </script>
</body>
</html>