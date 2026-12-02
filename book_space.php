<?php
session_start();
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: games_sports.php');
    exit;
}

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'client') {
    exit('Only client accounts can make bookings.');
}

$clientId = (int) $_SESSION['user_id'];
$spaceId = (int) ($_POST['space_id'] ?? 0);
$bookingDate = trim($_POST['booking_date'] ?? '');
$startTime = trim($_POST['start_time'] ?? '');
$endTime = trim($_POST['end_time'] ?? '');
$guestCount = max(1, (int) ($_POST['guest_count'] ?? 1));

if ($spaceId <= 0 || $bookingDate === '' || $startTime === '' || $endTime === '') {
    exit('Please fill in all booking fields.');
}

$spaceStmt = $pdo->prepare('SELECT id, budget_per_person FROM spaces WHERE id = :id AND is_active = 1 LIMIT 1');
$spaceStmt->execute(['id' => $spaceId]);
$space = $spaceStmt->fetch();

if (!$space) {
    exit('Selected space does not exist.');
}

$totalAmount = round((float) $space['budget_per_person'] * $guestCount, 2);

$insert = $pdo->prepare(
    'INSERT INTO bookings (
        client_id, space_id, booking_date, start_time, end_time,
        guest_count, total_amount, status
     ) VALUES (
        :client_id, :space_id, :booking_date, :start_time, :end_time,
        :guest_count, :total_amount, :status
     )'
);
$insert->execute([
    'client_id' => $clientId,
    'space_id' => $spaceId,
    'booking_date' => $bookingDate,
    'start_time' => $startTime,
    'end_time' => $endTime,
    'guest_count' => $guestCount,
    'total_amount' => $totalAmount,
    'status' => 'pending',
]);

header('Location: my_bookings.php?booked=1');
exit;