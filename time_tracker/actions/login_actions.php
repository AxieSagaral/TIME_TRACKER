<?php
session_start();
require_once('../config/database.php');

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    // Validate input
    if (empty($username) || empty($password)) {
        header("Location: ../public/login.php?error=empty");
        exit();
    }

    // Prepare and execute query
    $stmt = $conn->prepare("SELECT id, username, password, name FROM users WHERE username = ?");
    
    if (!$stmt) {
        header("Location: ../public/login.php?error=session");
        exit();
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $row['password'])) {
            // Password is correct, start session
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['name'] = $row['name'];
            
            $stmt->close();
            header("Location: ../public/dashboard.php");
            exit();
        } else {
            // Password is incorrect
            $stmt->close();
            header("Location: ../public/login.php?error=invalid");
            exit();
        }
    } else {
        // User not found
        $stmt->close();
        header("Location: ../public/login.php?error=invalid");
        exit();
    }
} else {
    // Not a POST request
    header("Location: ../public/login.php");
    exit();
}
?>
