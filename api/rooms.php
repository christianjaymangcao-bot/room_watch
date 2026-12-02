<?php

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {

    $stmt = $pdo->query(
        'SELECT
            room_code AS id,
            name,
            building,
            type,
            capacity
         FROM rooms
         ORDER BY room_code'
    );

    $rooms = $stmt->fetchAll();

    foreach ($rooms as &$room) {
        $room['capacity'] = (int) $room['capacity'];
    }

    echo json_encode($rooms);

} catch (PDOException $e) {

    echo json_encode([]);
}