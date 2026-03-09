<?php
session_start();
require_once('../config/database.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $date = $_POST['date'] ?? '';
    $time_in = $_POST['time_in'] ?? '';
    $break_start = !empty($_POST['break_start']) ? $_POST['break_start'] : null;
    $break_end = !empty($_POST['break_end']) ? $_POST['break_end'] : null;
    $time_out = !empty($_POST['time_out']) ? $_POST['time_out'] : null;

    // Validate required fields
    if (empty($date) || empty($time_in)) {
        header("Location: ../public/dashboard.php?error=empty");
        exit();
    }

    try {
        // Check if entry already exists for this date
        $check_stmt = $conn->prepare("SELECT id FROM timelog WHERE user_id = ? AND date = ?");
        $check_stmt->bind_param("is", $user_id, $date);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        if ($result->num_rows > 0) {
            // Update existing entry
            $entry_id = $result->fetch_assoc()['id'];
            $update_stmt = $conn->prepare("UPDATE timelog SET time_in = ?, break_start = ?, break_end = ?, time_out = ? WHERE id = ?");
            $update_stmt->bind_param("ssssi", $time_in, $break_start, $break_end, $time_out, $entry_id);
            
            if ($update_stmt->execute()) {
                header("Location: ../public/dashboard.php?success=updated");
            } else {
                header("Location: ../public/dashboard.php?error=db_error");
            }
            $update_stmt->close();
        } else {
            // Insert new entry
            $insert_stmt = $conn->prepare("INSERT INTO timelog (user_id, date, time_in, break_start, break_end, time_out) VALUES (?, ?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("issss" . ($time_out !== null ? "s" : "s"), $user_id, $date, $time_in, $break_start, $break_end, $time_out);
            
            if ($insert_stmt->execute()) {
                header("Location: ../public/dashboard.php?success=added");
            } else {
                header("Location: ../public/dashboard.php?error=db_error");
            }
            $insert_stmt->close();
        }

        $check_stmt->close();
    } catch (Exception $e) {
        error_log("Error in add_timelog_action.php: " . $e->getMessage());
        header("Location: ../public/dashboard.php?error=exception");
    }
} else {
    header("Location: ../public/dashboard.php");
    exit();
}
?>
