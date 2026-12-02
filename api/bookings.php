<?php

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $stmt = $pdo->query(
        'SELECT
            b.id,
            r.room_code AS roomId,
            b.booking_date AS date,
            b.start_time AS start,
            b.end_time AS end,
            b.subject,
            b.booked_by AS bookedBy,
            b.created_at AS createdAt
         FROM bookings b
         INNER JOIN rooms r ON r.id = b.room_id
         ORDER BY b.booking_date, b.start_time'
    );

    $bookings = $stmt->fetchAll();

    foreach ($bookings as &$booking) {
        $booking['id'] = (int) $booking['id'];
        $booking['start'] = substr($booking['start'], 0, 5);
        $booking['end'] = substr($booking['end'], 0, 5);
    }

    echo json_encode($bookings);

} catch (PDOException $e) {

    echo json_encode([]);
}