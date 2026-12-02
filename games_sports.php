<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/db.php';

$search = trim($_GET['q'] ?? '');
$categoryParam = trim($_GET['category'] ?? '');

$categoryMap = [
    'Games and Sports'   => 'Games & Sports',
    'Games & Sports'     => 'Games & Sports',
    'Music and Art'      => 'Arts & Culture',
    'Arts & Culture'     => 'Arts & Culture',
    'Food and Drink'     => 'Food & Chill',
    'Food & Chill'       => 'Food & Chill',
    'Grounds'            => 'Nature & Adventure',
    'Nature & Adventure' => 'Nature & Adventure',
];

$dbCategory = $categoryMap[$categoryParam] ?? '';
$headingTitle = $categoryParam !== '' ? $categoryParam : 'Games and Sports';

$sql = 'SELECT s.*, u.full_name AS owner_name
        FROM spaces s
        INNER JOIN users u ON s.owner_id = u.id
        WHERE s.is_active = 1';
$params = [];

if ($dbCategory !== '') {
    $sql .= ' AND s.category = :category';
    $params['category'] = $dbCategory;
}

if ($search !== '') {
    $sql .= ' AND (s.title LIKE :q OR s.activity_type LIKE :q OR s.location LIKE :q OR u.full_name LIKE :q)';
    $params['q'] = '%' . $search . '%';
}

$sql .= ' ORDER BY s.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$spaces = $stmt->fetchAll();

$role = $_SESSION['role'] ?? '';
$isClient = ($role === 'client');
$isLoggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($headingTitle, ENT_QUOTES, 'UTF-8') ?> — Bangaiza</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="games-sports.css" />
  <style>
    :root {
      --bg-cream: #fbf5ee;
      --maroon-dark: #280a0c;
      --maroon-mid: #4a1216;
      --crimson-btn: #9e1b24;
      --crimson-hover: #7f141b;
      --ink-main: #1f1414;
      --ink-muted: #6b5e5e;
      --border-soft: #e6ddd3;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      background-color: var(--bg-cream);
      color: var(--ink-main);
      min-height: 100vh;
    }

    .bz-topbar {
      background-color: var(--maroon-dark);
      color: #ffffff;
      padding: 12px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 18px;
      flex-wrap: wrap;
      position: relative;
      z-index: 30;
    }

    .bz-brand {
      font-size: 22px;
      font-weight: 800;
      letter-spacing: -0.02em;
      color: #ffffff;
      text-decoration: none;
    }

    .bz-nav {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .bz-nav-link,
    .bz-drop-btn,
    .bz-login-btn {
      color: #ffffff;
      text-decoration: none;
      font-size: 13.5px;
      font-weight: 600;
      padding: 8px 14px;
      border-radius: 999px;
      border: 1px solid transparent;
      background: transparent;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .bz-nav-link.active {
      background-color: var(--crimson-btn);
    }

    .bz-drop-btn {
      border-color: rgba(255, 255, 255, 0.35);
    }

    .bz-login-btn {
      border-color: rgba(255, 255, 255, 0.45);
      border-radius: 10px;
    }

    .bz-signout-btn {
      background-color: var(--crimson-btn);
      border-color: var(--crimson-btn);
      border-radius: 10px;
      color: #ffffff;
      text-decoration: none;
      font-size: 13.5px;
      font-weight: 600;
      padding: 8px 14px;
      display: inline-flex;
      align-items: center;
    }

    .bz-signout-btn:hover {
      background-color: var(--crimson-hover);
    }

    .bz-dropdown {
      position: relative;
    }

    .bz-dropdown-menu {
      display: none;
      position: absolute;
      top: calc(100% + 8px);
      left: 0;
      min-width: 195px;
      background: #ffffff;
      color: var(--ink-main);
      border-radius: 10px;
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.18);
      padding: 6px 0;
      z-index: 60;
    }

    .bz-dropdown.open .bz-dropdown-menu {
      display: block;
    }

    .bz-dropdown-menu a {
      display: block;
      padding: 10px 16px;
      color: var(--ink-main);
      text-decoration: none;
      font-size: 13.5px;
      font-weight: 500;
    }

    .bz-dropdown-menu a:hover {
      background: #f7efe6;
    }

    .bz-search-box {
      display: flex;
      align-items: center;
      background: #ffffff;
      border-radius: 999px;
      padding: 4px 4px 4px 14px;
      gap: 8px;
    }

    .bz-search-box input {
      border: none;
      outline: none;
      font-size: 13px;
      width: 185px;
      color: var(--ink-main);
      background: transparent;
    }

    .bz-search-btn {
      background: var(--crimson-btn);
      color: #ffffff;
      border: none;
      border-radius: 999px;
      padding: 7px 15px;
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
    }

    .bz-search-btn:hover {
      background: var(--crimson-hover);
    }

    .bz-banner {
      position: relative;
      background-image: url('assets/bangaiza-hero.png');
      background-size: cover;
      background-position: center;
      padding: 36px 36px;
      overflow: hidden;
    }

    .bz-banner::before {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(90deg, rgba(44, 10, 12, 0.88) 0%, rgba(74, 18, 22, 0.72) 55%, rgba(44, 10, 12, 0.55) 100%);
    }

    .bz-banner-inner {
      position: relative;
      z-index: 1;
      max-width: 1180px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      gap: 18px;
      color: #ffffff;
    }

    .bz-banner-badge {
      width: 52px;
      height: 52px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.14);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      flex-shrink: 0;
    }

    .bz-banner-divider {
      width: 2px;
      height: 46px;
      background: rgba(255, 255, 255, 0.35);
      flex-shrink: 0;
    }

    .bz-banner h1 {
      font-size: 32px;
      font-weight: 800;
      line-height: 1.15;
      margin-bottom: 4px;
    }

    .bz-banner p {
      font-size: 14px;
      color: rgba(255, 255, 255, 0.92);
    }

    .bz-main {
      max-width: 1180px;
      margin: 32px auto 56px;
      padding: 0 24px;
    }

    .bz-section-top {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 22px;
      flex-wrap: wrap;
    }

    .bz-eyebrow {
      font-size: 11.5px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--crimson-btn);
      margin-bottom: 4px;
    }

    .bz-section-top h2 {
      font-size: 28px;
      font-weight: 800;
      color: var(--ink-main);
      margin-bottom: 4px;
    }

    .bz-section-top p {
      font-size: 13.5px;
      color: var(--ink-muted);
    }

    .bz-count-pill {
      background: #ffffff;
      border: 1px solid var(--border-soft);
      border-radius: 999px;
      padding: 6px 14px;
      font-size: 12.5px;
      font-weight: 600;
      color: var(--ink-muted);
    }

    .bz-alert-ok {
      background: #f0fdf4;
      color: #166534;
      border: 1px solid #bbf7d0;
      padding: 12px 16px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-size: 13.5px;
      font-weight: 500;
    }

    .bz-empty {
      background: #ffffff;
      border: 1px solid var(--border-soft);
      border-radius: 14px;
      padding: 36px 24px;
      text-align: center;
    }

    .bz-empty h3 {
      font-size: 19px;
      margin-bottom: 6px;
    }

    .bz-empty p {
      font-size: 13.5px;
      color: var(--ink-muted);
      margin-bottom: 16px;
    }

    .bz-empty a {
      display: inline-block;
      background: var(--crimson-btn);
      color: #ffffff;
      text-decoration: none;
      padding: 9px 18px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
    }

    .bz-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
      gap: 18px;
    }

    .bz-card {
      position: relative;
      height: 225px;
      border-radius: 14px;
      overflow: hidden;
      cursor: pointer;
      background: #2b0d0e;
      box-shadow: 0 6px 18px rgba(31, 20, 20, 0.08);
      transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .bz-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 24px rgba(31, 20, 20, 0.14);
    }

    .bz-card img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .bz-card::after {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, rgba(0, 0, 0, 0.05) 35%, rgba(28, 7, 9, 0.9) 100%);
    }

    .bz-card-overlay {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 2;
      padding: 14px 16px;
      color: #ffffff;
    }

    .bz-card-title {
      font-size: 17px;
      font-weight: 800;
      line-height: 1.2;
      margin-bottom: 3px;
    }

    .bz-card-sub {
      font-size: 12.5px;
      color: rgba(255, 255, 255, 0.88);
    }

    .bz-modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(20, 10, 11, 0.55);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      z-index: 100;
    }

    .bz-modal-backdrop.open {
      display: flex;
    }

    .bz-modal {
      width: 100%;
      max-width: 460px;
      background: #ffffff;
      border-radius: 14px;
      padding: 24px;
      box-shadow: 0 20px 44px rgba(0, 0, 0, 0.25);
    }

    .bz-modal-eyebrow {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--crimson-btn);
      margin-bottom: 4px;
    }

    .bz-modal h3 {
      font-size: 22px;
      margin-bottom: 4px;
    }

    .bz-modal-owner {
      font-size: 14px;
      font-weight: 600;
      color: var(--crimson-btn);
      margin-bottom: 10px;
    }

    .bz-modal-details {
      font-size: 13px;
      color: var(--ink-muted);
      background: #fbf5ee;
      border: 1px solid var(--border-soft);
      border-radius: 10px;
      padding: 10px 12px;
      margin-bottom: 14px;
      line-height: 1.5;
    }

    .bz-modal-note {
      font-size: 13px;
      color: var(--ink-muted);
      margin-bottom: 14px;
      line-height: 1.5;
    }

    .bz-field {
      margin-bottom: 11px;
    }

    .bz-field label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 4px;
      color: var(--ink-main);
    }

    .bz-field input {
      width: 100%;
      padding: 8px 11px;
      border: 1px solid #d6cdc2;
      border-radius: 8px;
      font-size: 13px;
    }

    .bz-modal-actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 14px;
    }

    .bz-btn-cancel {
      background: #f4efe8;
      color: var(--ink-main);
      border: 1px solid #dfd5c8;
      border-radius: 8px;
      padding: 9px 15px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
    }

    .bz-btn-book {
      background: var(--crimson-btn);
      color: #ffffff;
      border: none;
      border-radius: 8px;
      padding: 9px 16px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
    }

    .bz-btn-book:hover {
      background: var(--crimson-hover);
    }
  </style>
</head>
<body>
  <header class="bz-topbar">
    <a href="index.php" class="bz-brand">Bangaiza</a>

    <nav class="bz-nav" aria-label="Main Navigation">
      <a href="index.php" class="bz-nav-link">Home</a>
      <a href="about.php" class="bz-nav-link">About Us</a>

      <div class="bz-dropdown" id="categoriesDropdown">
        <button type="button" class="bz-drop-btn active" id="categoriesBtn">
          Categories <span>&#9662;</span>
        </button>
        <div class="bz-dropdown-menu">
          <a href="games_sports.php?category=Games+and+Sports">Games and Sports</a>
          <a href="games_sports.php?category=Music+and+Art">Music and Art</a>
          <a href="games_sports.php?category=Food+and+Drink">Food and Drink</a>
          <a href="games_sports.php?category=Grounds">Grounds</a>
        </div>
      </div>

      <?php if ($role === 'business_owner'): ?>
        <a href="owners.php" class="bz-login-btn">Owner Dashboard</a>
      <?php elseif ($role === 'client'): ?>
        <a href="my_bookings.php" class="bz-login-btn">My Bookings</a>
      <?php elseif ($role === 'admin'): ?>
        <a href="admin_dashboard.php" class="bz-login-btn">Admin Dashboard</a>
      <?php endif; ?>

      <?php if ($isLoggedIn): ?>
        <span class="bz-login-btn" style="cursor:default;">
          <?= htmlspecialchars($_SESSION['user_name'] ?? 'Account', ENT_QUOTES, 'UTF-8') ?>
        </span>
        <a href="logout.php" class="bz-signout-btn">Sign Out</a>
      <?php else: ?>
        <a href="login.php" class="bz-login-btn">Log In</a>
      <?php endif; ?>
    </nav>

    <form class="bz-search-box" method="GET" action="games_sports.php">
      <?php if ($categoryParam !== ''): ?>
        <input type="hidden" name="category" value="<?= htmlspecialchars($categoryParam, ENT_QUOTES, 'UTF-8') ?>" />
      <?php endif; ?>
      <input type="text" name="q" placeholder="Search activities, venues.." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" />
      <button type="submit" class="bz-search-btn">Search</button>
    </form>
  </header>

  <section class="bz-banner">
    <div class="bz-banner-inner">
      <div class="bz-banner-badge" aria-hidden="true">&#9917;</div>
      <div class="bz-banner-divider"></div>
      <div>
        <h1><?= htmlspecialchars($headingTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Get active, have fun and explore exciting games and sports activities near you!</p>
      </div>
    </div>
  </section>

  <main class="bz-main">
    <?php if (!empty($_GET['booked'])): ?>
      <div class="bz-alert-ok">Booking request submitted! Waiting for business owner approval.</div>
    <?php endif; ?>

    <div class="bz-section-top">
      <div>
        <div class="bz-eyebrow">Explore Activities</div>
        <h2>Find your kind of fun</h2>
        <p>Choose an activity and discover the businesses offering it.</p>
      </div>
      <div class="bz-count-pill"><?= count($spaces) ?> <?= count($spaces) === 1 ? 'activity' : 'activities' ?></div>
    </div>

    <?php if (empty($spaces)): ?>
      <div class="bz-empty">
        <h3>No Activities Listed Yet</h3>
        <p>Publish a space from the Business Owner dashboard to see it appear here automatically.</p>
        <a href="owners.php">Go to Owner Dashboard</a>
      </div>
    <?php else: ?>
      <div class="bz-grid">
        <?php foreach ($spaces as $space): ?>
          <article class="bz-card"
                   data-space-id="<?= (int) $space['id'] ?>"
                   data-title="<?= htmlspecialchars($space['title'], ENT_QUOTES, 'UTF-8') ?>"
                   data-owner="<?= htmlspecialchars($space['owner_name'], ENT_QUOTES, 'UTF-8') ?>"
                   data-activity="<?= htmlspecialchars($space['activity_type'], ENT_QUOTES, 'UTF-8') ?>"
                   data-location="<?= htmlspecialchars($space['location'], ENT_QUOTES, 'UTF-8') ?>"
                   data-age="<?= htmlspecialchars($space['age_range'], ENT_QUOTES, 'UTF-8') ?>"
                   data-contact="<?= htmlspecialchars($space['contact_details'], ENT_QUOTES, 'UTF-8') ?>"
                   data-budget="<?= htmlspecialchars($space['budget_per_person'], ENT_QUOTES, 'UTF-8') ?>"
                   data-desc="<?= htmlspecialchars($space['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <img src="<?= htmlspecialchars($space['image_path'] ?: 'assets/activities/go-karting.jpg', ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= htmlspecialchars($space['title'], ENT_QUOTES, 'UTF-8') ?>" />
            <div class="bz-card-overlay">
              <div class="bz-card-title"><?= htmlspecialchars($space['activity_type'] ?: $space['title'], ENT_QUOTES, 'UTF-8') ?></div>
              <div class="bz-card-sub"><?= htmlspecialchars($space['title'], ENT_QUOTES, 'UTF-8') ?> &bull; KES <?= number_format((float) $space['budget_per_person'], 0) ?>/person</div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <div id="bzBookingModal" class="bz-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="bzModalTitle">
    <div class="bz-modal">
      <div class="bz-modal-eyebrow">Bangaiza Booking</div>
      <h3 id="bzModalTitle">Activity</h3>
      <div id="bzModalOwner" class="bz-modal-owner"></div>
      <div id="bzModalDetails" class="bz-modal-details"></div>

      <?php if ($isClient): ?>
        <form method="POST" action="book_space.php">
          <input type="hidden" name="space_id" id="bzModalSpaceId" value="" />

          <div class="bz-field">
            <label for="bz_date">Booking Date</label>
            <input id="bz_date" type="date" name="booking_date" required />
          </div>

          <div class="bz-field">
            <label for="bz_start">Start Time</label>
            <input id="bz_start" type="time" name="start_time" required />
          </div>

          <div class="bz-field">
            <label for="bz_end">End Time</label>
            <input id="bz_end" type="time" name="end_time" required />
          </div>

          <div class="bz-field">
            <label for="bz_guests">Number of People</label>
            <input id="bz_guests" type="number" name="guest_count" min="1" value="2" required />
          </div>

          <div class="bz-modal-actions">
            <button type="button" id="bzCloseModal" class="bz-btn-cancel">Cancel</button>
            <button type="submit" class="bz-btn-book">Book Now</button>
          </div>
        </form>
      <?php elseif ($isLoggedIn): ?>
        <p class="bz-modal-note">
          You are signed in as a <strong><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></strong>. Only client accounts can submit bookings—switch to a client account to book this space.
        </p>
        <div class="bz-modal-actions">
          <button type="button" id="bzCloseModal" class="bz-btn-cancel">Cancel</button>
          <a href="logout.php" class="bz-btn-book">Switch Account</a>
        </div>
      <?php else: ?>
        <p class="bz-modal-note">
          Please log in with a client account to book this space.
        </p>
        <div class="bz-modal-actions">
          <button type="button" id="bzCloseModal" class="bz-btn-cancel">Cancel</button>
          <a href="login.php" class="bz-btn-book">Log In to Book</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script src="script.js"></script>
  <script src="games-sports.js"></script>
  <script>
    (function () {
      const dropdown = document.getElementById('categoriesDropdown');
      const dropBtn = document.getElementById('categoriesBtn');
      if (dropdown && dropBtn) {
        dropBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          dropdown.classList.toggle('open');
        });
        document.addEventListener('click', () => dropdown.classList.remove('open'));
      }

      const modal = document.getElementById('bzBookingModal');
      const closeBtn = document.getElementById('bzCloseModal');
      const spaceIdInput = document.getElementById('bzModalSpaceId');

      document.querySelectorAll('.bz-card').forEach((card) => {
        card.addEventListener('click', () => {
          const d = card.dataset;
          if (spaceIdInput) {
            spaceIdInput.value = d.spaceId;
          }
          document.getElementById('bzModalTitle').textContent = d.activity || d.title;
          document.getElementById('bzModalOwner').textContent = 'Offered by ' + d.title + ' (' + d.owner + ')';
          document.getElementById('bzModalDetails').innerHTML =
            '<strong>Location:</strong> ' + d.location + '<br>' +
            '<strong>Age Range:</strong> ' + d.age + '<br>' +
            '<strong>Budget Per Person:</strong> KES ' + Number(d.budget).toLocaleString() + '<br>' +
            '<strong>Contact:</strong> ' + d.contact +
            (d.desc ? '<br><strong>Details:</strong> ' + d.desc : '');
          modal.classList.add('open');
        });
      });

      if (closeBtn) {
        closeBtn.addEventListener('click', () => modal.classList.remove('open'));
      }
      modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.remove('open');
      });
    })();
  </script>
</body>
</html>