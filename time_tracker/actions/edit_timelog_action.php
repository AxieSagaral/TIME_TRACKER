<?php
session_start();
require_once('../config/database.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if all required fields are provided
if (!isset($_POST['timelog_id'], $_POST['date'], $_POST['time_in'])) {
    header("Location: ../public/dashboard.php?error=Missing required fields");
    exit();
}

$timelog_id = intval($_POST['timelog_id']);
$date = $_POST['date'];
$time_in = $_POST['time_in'];
$break_start = isset($_POST['break_start']) && !empty($_POST['break_start']) ? $_POST['break_start'] : null;
$break_end = isset($_POST['break_end']) && !empty($_POST['break_end']) ? $_POST['break_end'] : null;
$time_out = isset($_POST['time_out']) && !empty($_POST['time_out']) ? $_POST['time_out'] : null;

// Validate date format
if (!strtotime($date)) {
    header("Location: ../public/dashboard.php?error=Invalid date format");
    exit();
}

// Fetch the timelog to verify ownership
$check_stmt = $conn->prepare("SELECT user_id FROM timelog WHERE id = ?");
$check_stmt->bind_param("i", $timelog_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
$timelog = $check_result->fetch_assoc();
$check_stmt->close();

if (!$timelog || $timelog['user_id'] != $_SESSION['user_id']) {
    header("Location: ../public/dashboard.php?error=Unauthorized");
    exit();
}

// Update the timelog
if ($break_start && $break_end) {
    $update_stmt = $conn->prepare("UPDATE timelog SET date = ?, time_in = ?, break_start = ?, break_end = ?, time_out = ? WHERE id = ?");
    $update_stmt->bind_param("sssssi", $date, $time_in, $break_start, $break_end, $time_out, $timelog_id);
} else {
    $update_stmt = $conn->prepare("UPDATE timelog SET date = ?, time_in = ?, break_start = NULL, break_end = NULL, time_out = ? WHERE id = ?");
    $update_stmt->bind_param("ssssi", $date, $time_in, $time_out, $timelog_id);
}

if ($update_stmt->execute()) {
    $update_stmt->close();
    header("Location: ../public/dashboard.php?success=Timelog updated successfully");
    exit();
} else {
    $update_stmt->close();
    header("Location: ../public/dashboard.php?error=Failed to update timelog");
    exit();
}
?>
