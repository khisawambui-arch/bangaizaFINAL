<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'client') {
    header('Location: owners.php');
    exit;
}

$clientId = (int) $_SESSION['user_id'];
$clientName = $_SESSION['user_name'] ?? 'Client';

$stmt = $pdo->prepare(
    'SELECT b.*, s.title AS space_title, s.activity_type, s.location, s.contact_details,
            u.full_name AS owner_name
     FROM bookings b
     INNER JOIN spaces s ON b.space_id = s.id
     INNER JOIN users u ON s.owner_id = u.id
     WHERE b.client_id = :client_id
     ORDER BY b.id DESC'
);
$stmt->execute(['client_id' => $clientId]);
$bookings = $stmt->fetchAll();

$totalCount = count($bookings);
$approvedCount = 0;
$pendingCount = 0;
$declinedCount = 0;

foreach ($bookings as $row) {
    $st = strtolower($row['status']);
    if ($st === 'confirmed' || $st === 'accepted' || $st === 'approved') {
        $approvedCount++;
    } elseif ($st === 'declined' || $st === 'rejected' || $st === 'cancelled') {
        $declinedCount++;
    } else {
        $pendingCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Bookings — Bangaiza</title>
  <style>
    :root {
      --bg-cream: #fbf5ee;
      --maroon-dark: #280a0c;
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
    }
    .bz-topbar {
      background-color: var(--maroon-dark);
      color: #ffffff;
      padding: 12px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }
    .bz-brand {
      font-size: 22px;
      font-weight: 800;
      color: #ffffff;
      text-decoration: none;
    }
    .bz-nav {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }
    .bz-nav a {
      color: #ffffff;
      text-decoration: none;
      font-size: 13.5px;
      font-weight: 600;
      padding: 8px 14px;
      border-radius: 999px;
    }
    .bz-nav a.active {
      background: var(--crimson-btn);
    }
    .bz-main {
      max-width: 1040px;
      margin: 32px auto 56px;
      padding: 0 24px;
    }
    .bz-header-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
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
    h1 { font-size: 28px; font-weight: 800; }
    .bz-sub { font-size: 13.5px; color: var(--ink-muted); margin-top: 4px; }
    .bz-primary-btn {
      background: var(--crimson-btn);
      color: #ffffff;
      text-decoration: none;
      padding: 10px 18px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
    }
    .bz-primary-btn:hover { background: var(--crimson-hover); }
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
    .bz-stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 14px;
      margin-bottom: 24px;
    }
    .bz-stat-card {
      background: #ffffff;
      border: 1px solid var(--border-soft);
      border-radius: 12px;
      padding: 16px 18px;
    }
    .bz-stat-label { font-size: 12px; color: var(--ink-muted); font-weight: 600; }
    .bz-stat-val { font-size: 26px; font-weight: 800; margin-top: 4px; }
    .bz-card {
      background: #ffffff;
      border: 1px solid var(--border-soft);
      border-radius: 14px;
      padding: 20px;
      overflow-x: auto;
    }
    table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #f0e8df; }
    th { font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--ink-muted); }
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      text-transform: capitalize;
    }
    .badge-pending { background: #fef9c3; color: #854d0e; }
    .badge-approved { background: #dcfce7; color: #166534; }
    .badge-declined { background: #fee2e2; color: #991b1b; }
    .empty-box { text-align: center; padding: 32px 16px; color: var(--ink-muted); }
  </style>
</head>
<body>
  <header class="bz-topbar">
    <a href="index.php" class="bz-brand">Bangaiza</a>
    <nav class="bz-nav">
      <a href="index.php">Home</a>
      <a href="games_sports.php">Explore Spaces</a>
      <a href="my_bookings.php" class="active">My Bookings</a>
      <a href="login.php"><?= htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') ?></a>
    </nav>
  </header>

  <main class="bz-main">
    <?php if (!empty($_GET['booked'])): ?>
      <div class="bz-alert-ok">Booking request submitted! Track its approval status below.</div>
    <?php endif; ?>

    <div class="bz-header-row">
      <div>
        <div class="bz-eyebrow">Client Dashboard</div>
        <h1>My Booking Requests</h1>
        <p class="bz-sub">Track whether your space requests are pending, approved, or declined by the business owner.</p>
      </div>
      <a href="games_sports.php" class="bz-primary-btn">Explore More Spaces</a>
    </div>

    <div class="bz-stats">
      <div class="bz-stat-card">
        <div class="bz-stat-label">Total Requests</div>
        <div class="bz-stat-val"><?= $totalCount ?></div>
      </div>
      <div class="bz-stat-card">
        <div class="bz-stat-label">Approved / Confirmed</div>
        <div class="bz-stat-val" style="color:#166534;"><?= $approvedCount ?></div>
      </div>
      <div class="bz-stat-card">
        <div class="bz-stat-label">Pending Approval</div>
        <div class="bz-stat-val" style="color:#854d0e;"><?= $pendingCount ?></div>
      </div>
      <div class="bz-stat-card">
        <div class="bz-stat-label">Declined</div>
        <div class="bz-stat-val" style="color:#991b1b;"><?= $declinedCount ?></div>
      </div>
    </div>

    <div class="bz-card">
      <?php if (empty($bookings)): ?>
        <div class="empty-box">
          <p style="margin-bottom:14px;">You haven't submitted any booking requests yet.</p>
          <a href="games_sports.php" class="bz-primary-btn">Browse Activities</a>
        </div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Ref #</th>
              <th>Venue &amp; Activity</th>
              <th>Date &amp; Time</th>
              <th>People</th>
              <th>Estimated Cost</th>
              <th>Provider Contact</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bookings as $b): ?>
              <?php
                $rawStatus = strtolower($b['status']);
                if ($rawStatus === 'confirmed' || $rawStatus === 'accepted' || $rawStatus === 'approved') {
                    $badgeClass = 'badge-approved';
                    $displayStatus = 'Approved';
                } elseif ($rawStatus === 'declined' || $rawStatus === 'rejected' || $rawStatus === 'cancelled') {
                    $badgeClass = 'badge-declined';
                    $displayStatus = 'Declined';
                } else {
                    $badgeClass = 'badge-pending';
                    $displayStatus = 'Pending';
                }
              ?>
              <tr>
                <td>#<?= (int) $b['id'] ?></td>
                <td>
                  <strong><?= htmlspecialchars($b['activity_type'] ?: $b['space_title'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                  <span style="color:#6b5e5e; font-size:12.5px;">
                    <?= htmlspecialchars($b['space_title'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($b['location'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </td>
                <td>
                  <?= htmlspecialchars($b['booking_date'], ENT_QUOTES, 'UTF-8') ?><br>
                  <span style="color:#6b5e5e; font-size:12.5px;">
                    <?= htmlspecialchars(substr($b['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($b['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </td>
                <td><?= (int) $b['guest_count'] ?></td>
                <td>KES <?= number_format((float) $b['total_amount'], 0) ?></td>
                <td><?= htmlspecialchars($b['contact_details'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <span class="badge <?= $badgeClass ?>"><?= $displayStatus ?></span>
                  <?php if (!empty($b['manager_notes'])): ?>
                    <div style="font-size:12px; color:#6b5e5e; margin-top:4px;">Note: <?= htmlspecialchars($b['manager_notes'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>