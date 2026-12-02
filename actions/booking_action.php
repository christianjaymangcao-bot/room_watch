<?php

session_start();

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request.'
    ]);
    exit;
}

$roomId = trim($_POST['room_id'] ?? '');
$date = trim($_POST['date'] ?? '');
$start = trim($_POST['start'] ?? '');
$end = trim($_POST['end'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$bookedBy = trim($_POST['booked_by'] ?? '');

if (
    $roomId === '' ||
    $date === '' ||
    $start === '' ||
    $end === '' ||
    $subject === '' ||
    $bookedBy === ''
) {
    echo json_encode([
        'success' => false,
        'message' => 'Please fill in every field.'
    ]);
    exit;
}

if ($end <= $start) {
    echo json_encode([
        'success' => false,
        'message' => 'End time must be after the start time.'
    ]);
    exit;
}

try {

    $stmt = $pdo->prepare(
        'SELECT id
         FROM rooms
         WHERE room_code = :room_code'
    );

    $stmt->execute([
        ':room_code' => $roomId
    ]);

    $room = $stmt->fetch();

    if (!$room) {
        echo json_encode([
            'success' => false,
            'message' => 'Selected room does not exist.'
        ]);
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT id
         FROM bookings
         WHERE room_id = :room_id
         AND booking_date = :booking_date
         AND start_time < :end_time
         AND end_time > :start_time'
    );

    $stmt->execute([
        ':room_id' => $room['id'],
        ':booking_date' => $date,
        ':start_time' => $start,
        ':end_time' => $end
    ]);

    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'That room is already booked during part of this time slot.'
        ]);
        exit;
    }

    $userId = $_SESSION['user_id'] ?? null;

    $stmt = $pdo->prepare(
        'INSERT INTO bookings
        (room_id, booking_date, start_time, end_time, subject, booked_by, user_id)
        VALUES
        (:room_id, :booking_date, :start_time, :end_time, :subject, :booked_by, :user_id)'
    );

    $stmt->execute([
        ':room_id' => $room['id'],
        ':booking_date' => $date,
        ':start_time' => $start,
        ':end_time' => $end,
        ':subject' => $subject,
        ':booked_by' => $bookedBy,
        ':user_id' => $userId
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Room reserved successfully.'
    ]);

} catch (PDOException $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Database error. Please try again.'
    ]);
}