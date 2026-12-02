<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'business_owner') {
    header('Location: login.php');
    exit;
}

$ownerId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

$mainCategories = [
    'Games & Sports',
    'Arts & Culture',
    'Nature & Adventure',
    'Food & Chill',
];

$editingSpace = null;
if (!empty($_GET['edit_id'])) {
    $editStmt = $pdo->prepare('SELECT * FROM spaces WHERE id = :id AND owner_id = :owner_id LIMIT 1');
    $editStmt->execute([
        'id' => (int) $_GET['edit_id'],
        'owner_id' => $ownerId,
    ]);
    $editingSpace = $editStmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_space' || $action === 'update_space') {
        $spaceId = (int) ($_POST['space_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Games & Sports');
        $activityType = trim($_POST['activity_type'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $ageRange = trim($_POST['age_range'] ?? 'All Ages');
        $contactDetails = trim($_POST['contact_details'] ?? '');
        $budgetPerPerson = max(0, (float) ($_POST['budget_per_person'] ?? 0));
        $description = trim($_POST['description'] ?? '');
        $imagePath = trim($_POST['existing_image'] ?? 'assets/activities/go-karting.jpg');

        if (!in_array($category, $mainCategories, true)) {
            $category = 'Games & Sports';
        }

        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/assets/activities/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowedExts, true)) {
                $safeName = uniqid('space_', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $safeName)) {
                    $imagePath = 'assets/activities/' . $safeName;
                }
            } else {
                $error = 'Invalid image format. Please upload JPG, PNG, or WEBP.';
            }
        }

        if ($error === '') {
            if ($title === '' || $activityType === '' || $location === '' || $contactDetails === '') {
                $error = 'Title, Activity, Location, and Contact Details are required.';
            } elseif ($action === 'update_space' && $spaceId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE spaces
                     SET title = :title,
                         category = :category,
                         activity_type = :activity_type,
                         location = :location,
                         age_range = :age_range,
                         contact_details = :contact_details,
                         budget_per_person = :budget,
                         description = :description,
                         image_path = :image_path
                     WHERE id = :id AND owner_id = :owner_id'
                );
                $stmt->execute([
                    'title' => $title,
                    'category' => $category,
                    'activity_type' => $activityType,
                    'location' => $location,
                    'age_range' => $ageRange !== '' ? $ageRange : 'All Ages',
                    'contact_details' => $contactDetails,
                    'budget' => $budgetPerPerson,
                    'description' => $description,
                    'image_path' => $imagePath !== '' ? $imagePath : 'assets/activities/go-karting.jpg',
                    'id' => $spaceId,
                    'owner_id' => $ownerId,
                ]);
                $editingSpace = null;
                $message = 'Space updated successfully!';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO spaces (owner_id, title, category, activity_type, location, age_range, contact_details, budget_per_person, description, image_path, is_active)
                     VALUES (:owner_id, :title, :category, :activity_type, :location, :age_range, :contact_details, :budget, :description, :image_path, 1)'
                );
                $stmt->execute([
                    'owner_id' => $ownerId,
                    'title' => $title,
                    'category' => $category,
                    'activity_type' => $activityType,
                    'location' => $location,
                    'age_range' => $ageRange !== '' ? $ageRange : 'All Ages',
                    'contact_details' => $contactDetails,
                    'budget' => $budgetPerPerson,
                    'description' => $description,
                    'image_path' => $imagePath !== '' ? $imagePath : 'assets/activities/go-karting.jpg',
                ]);
                $message = 'Space published! It is now visible on the live spaces page.';
            }
        }
    } elseif ($action === 'request_boost') {
        $spaceId = (int) ($_POST['space_id'] ?? 0);
        $boostPlan = trim($_POST['boost_plan'] ?? '7-Day Featured Boost (KES 1,000)');

        if ($spaceId > 0) {
            $check = $pdo->prepare('SELECT id FROM spaces WHERE id = :id AND owner_id = :owner_id LIMIT 1');
            $check->execute(['id' => $spaceId, 'owner_id' => $ownerId]);
            if ($check->fetch()) {
                $ins = $pdo->prepare(
                    'INSERT INTO visibility_boosts (space_id, owner_id, boost_plan, status)
                     VALUES (:space_id, :owner_id, :boost_plan, :status)'
                );
                $ins->execute([
                    'space_id' => $spaceId,
                    'owner_id' => $ownerId,
                    'boost_plan' => $boostPlan,
                    'status' => 'pending',
                ]);
                $message = 'Visibility boost request submitted for administrator review.';
            }
        }
    } elseif ($action === 'decide_booking') {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $reason = trim($_POST['decision_reason'] ?? '');

        if (in_array($decision, ['confirmed', 'declined'], true) && $bookingId > 0) {
            $stmt = $pdo->prepare(
                'UPDATE bookings b
                 INNER JOIN spaces s ON b.space_id = s.id
                 SET b.status = :status,
                     b.handled_by = :handler_id,
                     b.handled_at = NOW(),
                     b.decision_reason = :reason
                 WHERE b.id = :booking_id AND s.owner_id = :owner_id'
            );
            $stmt->execute([
                'status' => $decision,
                'handler_id' => $ownerId,
                'reason' => $reason !== '' ? $reason : null,
                'booking_id' => $bookingId,
                'owner_id' => $ownerId,
            ]);
            $message = 'Booking marked as ' . htmlspecialchars($decision, ENT_QUOTES, 'UTF-8') . '.';
        }
    }
}

$spacesStmt = $pdo->prepare('SELECT * FROM spaces WHERE owner_id = :owner_id ORDER BY id DESC');
$spacesStmt->execute(['owner_id' => $ownerId]);
$mySpaces = $spacesStmt->fetchAll();

$bookingsStmt = $pdo->prepare(
    'SELECT b.*, s.title AS space_title, u.full_name AS client_name
     FROM bookings b
     INNER JOIN spaces s ON b.space_id = s.id
     INNER JOIN users u ON b.client_id = u.id
     WHERE s.owner_id = :owner_id
     ORDER BY b.created_at DESC'
);
$bookingsStmt->execute(['owner_id' => $ownerId]);
$myBookings = $bookingsStmt->fetchAll();

$boostsStmt = $pdo->prepare(
    'SELECT vb.*, s.title AS space_title
     FROM visibility_boosts vb
     INNER JOIN spaces s ON vb.space_id = s.id
     WHERE vb.owner_id = :owner_id
     ORDER BY vb.id DESC'
);
$boostsStmt->execute(['owner_id' => $ownerId]);
$myBoosts = $boostsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Owner Dashboard — Bangaiza</title>
  <style>
    :root {
      --bg: #fbf5ee;
      --maroon: #280a0c;
      --crimson: #9e1b24;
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
    .brand { font-size: 22px; font-weight: 800; text-decoration: none; color: #ffffff; }
    .sub-light { font-size: 12.5px; color: rgba(255,255,255,0.8); }
    .nav-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .btn-link {
      text-decoration: none;
      padding: 8px 14px;
      border-radius: 8px;
      border: 1px solid rgba(255,255,255,0.35);
      color: #ffffff;
      font-size: 13px;
      font-weight: 600;
    }
    .btn-link.danger { background: var(--crimson); border-color: var(--crimson); }
    .container { max-width: 1120px; margin: 28px auto; padding: 0 20px; display: grid; gap: 24px; }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 24px;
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
    .form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px 18px;
    }
    .full { grid-column: 1 / -1; }
    label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 6px; }
    input, select, textarea {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #d6cdc2;
      border-radius: 8px;
      font-size: 13.5px;
      font-family: inherit;
      background: #fff;
    }
    input[type="file"] { padding: 7px 10px; }
    textarea { min-height: 80px; resize: vertical; }
    .hint { font-size: 11.5px; color: var(--muted); margin-top: 4px; }
    .btn-primary {
      background: var(--crimson);
      color: #fff;
      border: none;
      padding: 10px 18px;
      border-radius: 8px;
      font-size: 13.5px;
      font-weight: 600;
      cursor: pointer;
    }
    .btn-sm {
      padding: 6px 10px;
      border-radius: 6px;
      border: 1px solid #d6cdc2;
      background: #fff;
      color: var(--ink);
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn-approve { background: #166534; color: #fff; border-color: #166534; }
    table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    th, td { padding: 10px 12px; border-bottom: 1px solid var(--border); text-align: left; }
    th { background: #fbf5ee; font-size: 12px; text-transform: uppercase; letter-spacing: 0.03em; color: var(--muted); }
    .empty { color: var(--muted); font-size: 13.5px; padding: 8px 0; }
    @media (max-width: 760px) {
      .form-grid { grid-template-columns: 1fr; }
      table { display: block; overflow-x: auto; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div>
      <a href="index.php" class="brand">Bangaiza</a>
      <div class="sub-light">Owner Dashboard — <?= htmlspecialchars($_SESSION['user_name'] ?? 'Owner', ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <div class="nav-actions">
      <a href="games_sports.php" class="btn-link">Explore Spaces</a>
      <a href="logout.php" class="btn-link danger">Sign Out</a>
    </div>
  </header>

  <main class="container">
    <?php if ($message): ?>
      <div class="alert-ok"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="card">
      <h2><?= $editingSpace ? 'Edit Space Listing' : 'Add New Recreational Space' ?></h2>
      <form method="POST" action="owners.php" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="action" value="<?= $editingSpace ? 'update_space' : 'add_space' ?>" />
        <?php if ($editingSpace): ?>
          <input type="hidden" name="space_id" value="<?= (int) $editingSpace['id'] ?>" />
        <?php endif; ?>

        <div>
          <label for="title">Business / Space Title</label>
          <input id="title" type="text" name="title" value="<?= htmlspecialchars($editingSpace['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g., Furaha Adventure Park" required />
        </div>

        <div>
          <label for="category">Category</label>
          <?php $selCat = $editingSpace['category'] ?? 'Games & Sports'; ?>
          <select id="category" name="category">
            <?php foreach ($mainCategories as $cat): ?>
              <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>" <?= $selCat === $cat ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="activity_type">Activity</label>
          <input id="activity_type" type="text" name="activity_type" value="<?= htmlspecialchars($editingSpace['activity_type'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g., Ziplining, Go Karting, Archery" required />
        </div>

        <div>
          <label for="location">Location</label>
          <input id="location" type="text" name="location" value="<?= htmlspecialchars($editingSpace['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g., Karen, Nairobi" required />
        </div>

        <div>
          <label for="age_range">Age Range</label>
          <?php $selAge = $editingSpace['age_range'] ?? 'All Ages'; ?>
          <select id="age_range" name="age_range">
            <?php foreach (['All Ages', 'Kids (4-12)', 'Teens (13-17)', 'Adults (18+)', 'Family & Groups'] as $ageOpt): ?>
              <option value="<?= $ageOpt ?>" <?= $selAge === $ageOpt ? 'selected' : '' ?>><?= $ageOpt ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="budget_per_person">Budget Per Person (KES)</label>
          <input id="budget_per_person" type="number" step="0.01" min="0" name="budget_per_person" value="<?= htmlspecialchars((string) ($editingSpace['budget_per_person'] ?? '1500'), ENT_QUOTES, 'UTF-8') ?>" required />
        </div>

        <div>
          <label for="contact_details">Contact Details</label>
          <input id="contact_details" type="text" name="contact_details" value="<?= htmlspecialchars($editingSpace['contact_details'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g., +254 712 345 678" required />
        </div>

        <div>
          <label for="image_file">Upload Space Image</label>
          <input id="image_file" type="file" name="image_file" accept="image/*" />
          <div class="hint">Or keep/pick an image path below:</div>
          <input type="text" name="existing_image" value="<?= htmlspecialchars($editingSpace['image_path'] ?? 'assets/activities/go-karting.jpg', ENT_QUOTES, 'UTF-8') ?>" style="margin-top:6px;" />
        </div>

        <div class="full">
          <label for="description">Description</label>
          <textarea id="description" name="description" placeholder="Describe the activity, safety gear, or session details..."><?= htmlspecialchars($editingSpace['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="full" style="display:flex; gap:10px; align-items:center;">
          <button type="submit" class="btn-primary"><?= $editingSpace ? 'Save Changes' : 'Publish Space' ?></button>
          <?php if ($editingSpace): ?>
            <a href="owners.php" class="btn-sm">Cancel Edit</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <section class="card">
      <h2>Your Listed Spaces (<?= count($mySpaces) ?>)</h2>
      <?php if (empty($mySpaces)): ?>
        <p class="empty">No spaces added yet.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Title</th>
              <th>Category</th>
              <th>Activity</th>
              <th>Age Range</th>
              <th>Location</th>
              <th>Budget / Person</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($mySpaces as $sp): ?>
              <tr>
                <td><?= htmlspecialchars($sp['title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sp['category'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sp['activity_type'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sp['age_range'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($sp['location'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>KES <?= number_format((float) $sp['budget_per_person'], 0) ?></td>
                <td style="display:flex; gap:6px; flex-wrap:wrap;">
                  <a href="owners.php?edit_id=<?= (int) $sp['id'] ?>" class="btn-sm">Edit</a>
                  <form method="POST" action="owners.php" style="display:inline;">
                    <input type="hidden" name="action" value="request_boost" />
                    <input type="hidden" name="space_id" value="<?= (int) $sp['id'] ?>" />
                    <input type="hidden" name="boost_plan" value="7-Day Featured Visibility Boost" />
                    <button type="submit" class="btn-sm">Request Boost</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Booking Requests</h2>
      <?php if (empty($myBookings)): ?>
        <p class="empty">No booking requests yet.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Space</th>
              <th>Client</th>
              <th>Date</th>
              <th>Time</th>
              <th>People</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myBookings as $b): ?>
              <tr>
                <td>#<?= (int) $b['id'] ?></td>
                <td><?= htmlspecialchars($b['space_title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($b['client_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($b['booking_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $b['guest_count'] ?></td>
                <td><?= htmlspecialchars($b['status'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <form method="POST" action="owners.php" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="action" value="decide_booking" />
                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>" />
                    <input type="text" name="decision_reason" placeholder="Note" style="width:110px; padding:6px 8px;" />
                    <button type="submit" name="decision" value="confirmed" class="btn-sm btn-approve">Approve</button>
                    <button type="submit" name="decision" value="declined" class="btn-sm">Decline</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <?php if (!empty($myBoosts)): ?>
      <section class="card">
        <h2>Visibility Boost Applications</h2>
        <table>
          <thead>
            <tr>
              <th>Space</th>
              <th>Plan</th>
              <th>Applied</th>
              <th>Status</th>
              <th>Admin Note</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myBoosts as $vb): ?>
              <tr>
                <td><?= htmlspecialchars($vb['space_title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($vb['boost_plan'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($vb['applied_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($vb['status'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($vb['review_notes'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>