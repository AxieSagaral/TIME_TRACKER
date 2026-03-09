<?php
session_start();
require_once('../config/database.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Check if timelog ID is provided
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Timelog ID not provided']);
    exit();
}

$timelog_id = intval($_GET['id']);

// Fetch the timelog data
$stmt = $conn->prepare("SELECT id, user_id, date, time_in, break_start, break_end, time_out FROM timelog WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $timelog_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$timelog = $result->fetch_assoc();
$stmt->close();

if ($timelog) {
    echo json_encode([
        'success' => true,
        'timelog' => $timelog
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Timelog not found']);
}
?>
