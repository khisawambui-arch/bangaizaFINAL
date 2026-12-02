<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

// Create visibility_boosts table cleanly without foreign key type/engine blockers
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS visibility_boosts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        space_id INT NOT NULL,
        owner_id INT NOT NULL,
        boost_plan VARCHAR(120) NOT NULL DEFAULT \'7-Day Featured Boost\',
        status ENUM(\'pending\', \'approved\', \'rejected\') NOT NULL DEFAULT \'pending\',
        reviewed_by INT NULL,
        review_notes VARCHAR(255) NULL,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed_at TIMESTAMP NULL,
        INDEX idx_boost_space (space_id),
        INDEX idx_boost_owner (owner_id),
        INDEX idx_boost_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$adminId = (int) $_SESSION['user_id'];
$adminName = $_SESSION['user_name'] ?? 'Administrator';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_user') {
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        $newState = (int) ($_POST['is_active'] ?? 1);

        if ($targetUserId > 0 && $targetUserId !== $adminId) {
            $stmt = $pdo->prepare('UPDATE users SET is_active = :active WHERE id = :id');
            $stmt->execute([
                'active' => $newState ? 1 : 0,
                'id' => $targetUserId,
            ]);
            $message = 'User account status updated.';
        } elseif ($targetUserId === $adminId) {
            $error = 'You cannot deactivate your own active administrator session.';
        }
    } elseif ($action === 'decide_boost') {
        $boostId = (int) ($_POST['boost_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $notes = trim($_POST['review_notes'] ?? '');

        if ($boostId > 0 && in_array($decision, ['approved', 'rejected'], true)) {
            $stmt = $pdo->prepare(
                'UPDATE visibility_boosts
                 SET status = :status,
                     reviewed_by = :admin_id,
                     reviewed_at = NOW(),
                     review_notes = :notes
                 WHERE id = :id'
            );
            $stmt->execute([
                'status' => $decision,
                'admin_id' => $adminId,
                'notes' => $notes !== '' ? $notes : null,
                'id' => $boostId,
            ]);
            $message = 'Visibility boost request marked as ' . htmlspecialchars($decision, ENT_QUOTES, 'UTF-8') . '.';
        }
    } elseif ($action === 'toggle_space') {
        $spaceId = (int) ($_POST['space_id'] ?? 0);
        $activeVal = (int) ($_POST['is_active'] ?? 1);
        if ($spaceId > 0) {
            $stmt = $pdo->prepare('UPDATE spaces SET is_active = :active WHERE id = :id');
            $stmt->execute([
                'active' => $activeVal ? 1 : 0,
                'id' => $spaceId,
            ]);
            $message = 'Space listing status updated.';
        }
    }
}

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalSpaces = (int) $pdo->query('SELECT COUNT(*) FROM spaces')->fetchColumn();
$totalBookings = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$pendingBoosts = (int) $pdo->query("SELECT COUNT(*) FROM visibility_boosts WHERE status = 'pending'")->fetchColumn();

$users = $pdo->query('SELECT id, full_name, email, role, is_active, created_at FROM users ORDER BY id DESC')->fetchAll();

$spaces = $pdo->query(
    'SELECT s.id, s.title, s.category, s.location, s.budget_per_person, s.is_active, u.full_name AS owner_name
     FROM spaces s
     LEFT JOIN users u ON s.owner_id = u.id
     ORDER BY s.id DESC'
)->fetchAll();

$boosts = $pdo->query(
    'SELECT vb.*, s.title AS space_title, u.full_name AS owner_name
     FROM visibility_boosts vb
     LEFT JOIN spaces s ON vb.space_id = s.id
     LEFT JOIN users u ON vb.owner_id = u.id
     ORDER BY vb.id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard — Bangaiza</title>
  <style>
    :root {
      --bg: #fbf5ee;
      --maroon: #280a0c;
      --crimson: #9e1b24;
      --crimson-hover: #7f141b;
      --surface: #ffffff;
      --ink: #1f1414;
      --muted: #6b5e5e;
      --border: #e6ddd3;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      background: var(--bg);
      color: var(--ink);
      line-height: 1.5;
    }
    .topbar {
      background: var(--maroon);
      color: #ffffff;
      padding: 14px 32px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }
    .brand { font-size: 22px; font-weight: 800; color: #ffffff; text-decoration: none; }
    .sub-light { font-size: 12.5px; color: rgba(255, 255, 255, 0.82); }
    .nav-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .btn-link {
      text-decoration: none;
      padding: 8px 14px;
      border-radius: 8px;
      border: 1px solid rgba(255, 255, 255, 0.35);
      color: #ffffff;
      font-size: 13px;
      font-weight: 600;
    }
    .btn-link.danger { background: var(--crimson); border-color: var(--crimson); }
    .container { max-width: 1140px; margin: 28px auto 56px; padding: 0 20px; display: grid; gap: 22px; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; }
    .stat {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 16px 18px;
    }
    .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }
    .stat-val { font-size: 26px; font-weight: 800; margin-top: 4px; }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 22px;
      overflow-x: auto;
    }
    h2 { font-size: 18px; margin-bottom: 14px; }
    .alert-ok {
      background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;
      padding: 12px 14px; border-radius: 8px; font-size: 13.5px;
    }
    .alert-err {
      background: #fef2f2; color: #991b1b; border: 1px solid #fecaca;
      padding: 12px 14px; border-radius: 8px; font-size: 13.5px;
    }
    table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    th, td { padding: 10px 12px; border-bottom: 1px solid var(--border); text-align: left; }
    th { background: #fbf5ee; font-size: 12px; text-transform: uppercase; letter-spacing: 0.03em; color: var(--muted); }
    .badge {
      display: inline-block;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      text-transform: capitalize;
    }
    .badge-active { background: #dcfce7; color: #166534; }
    .badge-inactive { background: #fee2e2; color: #991b1b; }
    .badge-pending { background: #fef9c3; color: #854d0e; }
    .btn-sm {
      padding: 6px 10px;
      border-radius: 6px;
      border: 1px solid #d6cdc2;
      background: #ffffff;
      color: var(--ink);
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }
    .btn-approve { background: #166534; color: #ffffff; border-color: #166534; }
    .empty { color: var(--muted); font-size: 13.5px; padding: 6px 0; }
  </style>
</head>
<body>
  <header class="topbar">
    <div>
      <a href="index.php" class="brand">Bangaiza Admin</a>
      <div class="sub-light">Signed in as <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <div class="nav-actions">
      <a href="games_sports.php" class="btn-link">Explore Spaces</a>
      <a href="logout.php" class="btn-link danger">Sign Out</a>
    </div>
  </header>

  <main class="container">
    <?php if ($message !== ''): ?>
      <div class="alert-ok"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="alert-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="stats">
      <div class="stat">
        <div class="stat-label">Registered Users</div>
        <div class="stat-val"><?= $totalUsers ?></div>
      </div>
      <div class="stat">
        <div class="stat-label">Listed Spaces</div>
        <div class="stat-val"><?= $totalSpaces ?></div>
      </div>
      <div class="stat">
        <div class="stat-label">Total Bookings</div>
        <div class="stat-val"><?= $totalBookings ?></div>
      </div>
      <div class="stat">
        <div class="stat-label">Pending Boosts</div>
        <div class="stat-val" style="color:#854d0e;"><?= $pendingBoosts ?></div>
      </div>
    </div>

    <section class="card">
      <h2>Visibility Boost Applications</h2>
      <?php if (empty($boosts)): ?>
        <p class="empty">No visibility boost requests submitted yet. Business owners can submit one from their Owner Dashboard.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Space</th>
              <th>Owner</th>
              <th>Plan</th>
              <th>Status</th>
              <th>Review &amp; Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($boosts as $vb): ?>
              <tr>
                <td>#<?= (int) $vb['id'] ?></td>
                <td><?= htmlspecialchars($vb['space_title'] ?? 'Space #' . (int) $vb['space_id'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($vb['owner_name'] ?? 'Owner #' . (int) $vb['owner_id'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($vb['boost_plan'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <span class="badge <?= $vb['status'] === 'approved' ? 'badge-active' : ($vb['status'] === 'rejected' ? 'badge-inactive' : 'badge-pending') ?>">
                    <?= htmlspecialchars($vb['status'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </td>
                <td>
                  <form method="POST" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                    <input type="hidden" name="action" value="decide_boost" />
                    <input type="hidden" name="boost_id" value="<?= (int) $vb['id'] ?>" />
                    <input type="text" name="review_notes" value="<?= htmlspecialchars($vb['review_notes'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Admin note" style="padding:5px 8px; border:1px solid #d6cdc2; border-radius:6px; width:140px;" />
                    <button type="submit" name="decision" value="approved" class="btn-sm btn-approve">Approve</button>
                    <button type="submit" name="decision" value="rejected" class="btn-sm">Reject</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>User Accounts</h2>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= (int) $u['id'] ?></td>
              <td><?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8') ?></td>
              <td>
                <span class="badge <?= (int) $u['is_active'] === 1 ? 'badge-active' : 'badge-inactive' ?>">
                  <?= (int) $u['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                </span>
              </td>
              <td>
                <?php if ((int) $u['id'] !== $adminId): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_user" />
                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>" />
                    <?php if ((int) $u['is_active'] === 1): ?>
                      <input type="hidden" name="is_active" value="0" />
                      <button type="submit" class="btn-sm">Deactivate</button>
                    <?php else: ?>
                      <input type="hidden" name="is_active" value="1" />
                      <button type="submit" class="btn-sm btn-approve">Activate</button>
                    <?php endif; ?>
                  </form>
                <?php else: ?>
                  <span style="color:#6b5e5e; font-size:12px;">Current Admin</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>

    <section class="card">
      <h2>Listed Spaces Moderation</h2>
      <?php if (empty($spaces)): ?>
        <p class="empty">No spaces listed yet.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Title</th>
              <th>Category</th>
              <th>Location</th>
              <th>Owner</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($spaces as $sp): ?>
              <tr>
                <td>#<?= (int) $sp['id'] ?></td>
                <td><?= htmlspecialchars($sp['title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sp['category'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sp['location'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sp['owner_name'] ?? 'Owner', ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <span class="badge <?= (int) $sp['is_active'] === 1 ? 'badge-active' : 'badge-inactive' ?>">
                    <?= (int) $sp['is_active'] === 1 ? 'Active' : 'Hidden' ?>
                  </span>
                </td>
                <td>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_space" />
                    <input type="hidden" name="space_id" value="<?= (int) $sp['id'] ?>" />
                    <?php if ((int) $sp['is_active'] === 1): ?>
                      <input type="hidden" name="is_active" value="0" />
                      <button type="submit" class="btn-sm">Hide</button>
                    <?php else: ?>
                      <input type="hidden" name="is_active" value="1" />
                      <button type="submit" class="btn-sm btn-approve">Publish</button>
                    <?php endif; ?>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>