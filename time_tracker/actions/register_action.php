<?php
require_once('../config/database.php');

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
    $start_date = isset($_POST['start_date']) ? trim($_POST['start_date']) : '';
    $required_hours = isset($_POST['required_hours']) ? intval($_POST['required_hours']) : 0;

    // Validate input
    if (empty($name) || empty($username) || empty($password) || empty($confirm_password) || empty($start_date) || empty($required_hours)) {
        header("Location: ../public/register.php?error=empty");
        exit();
    }

    // Check if passwords match
    if ($password !== $confirm_password) {
        header("Location: ../public/register.php?error=password_mismatch");
        exit();
    }

    // Check if username already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    if (!$stmt) {
        header("Location: ../public/register.php?error=db_error");
        exit();
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Username already exists
        $stmt->close();
        header("Location: ../public/register.php?error=username_exists");
        exit();
    }
    $stmt->close();

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (username, password, name, start_date, required_hours) VALUES (?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        header("Location: ../public/register.php?error=db_error");
        exit();
    }

    $stmt->bind_param("ssssi", $username, $hashed_password, $name, $start_date, $required_hours);
    
    if ($stmt->execute()) {
        $stmt->close();
        header("Location: ../public/register.php?success=true");
        exit();
    } else {
        $stmt->close();
        header("Location: ../public/register.php?error=db_error");
        exit();
    }
} else {
    // Not a POST request
    header("Location: ../public/register.php");
    exit();
}
?>
