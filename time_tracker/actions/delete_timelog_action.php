<?php
session_start();
require_once('../config/database.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if timelog ID is provided
if (!isset($_GET['id'])) {
    header("Location: ../public/dashboard.php?error=Timelog ID not provided");
    exit();
}

$timelog_id = intval($_GET['id']);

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

// Delete the timelog
$delete_stmt = $conn->prepare("DELETE FROM timelog WHERE id = ? AND user_id = ?");
$delete_stmt->bind_param("ii", $timelog_id, $_SESSION['user_id']);

if ($delete_stmt->execute()) {
    $delete_stmt->close();
    header("Location: ../public/dashboard.php?success=Timelog deleted successfully");
    exit();
} else {
    $delete_stmt->close();
    header("Location: ../public/dashboard.php?error=Failed to delete timelog");
    exit();
}
?>
