<?php
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - OJT Time Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .input-modern { transition: all 0.3s ease; }
        .input-modern:focus { box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
        .btn-modern { transition: all 0.3s ease; }
        .btn-modern:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3); }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-2xl p-8 space-y-6 backdrop-blur-sm">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-600 rounded-xl mb-4">
                    <i class="fas fa-clock text-white text-lg"></i>
                </div>
                <h1 class="text-3xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">Time Tracker</h1>
                <p class="text-gray-500 mt-2 text-sm">Track your OJT hours efficiently</p>
            </div>

            <!-- Error Message -->
            <?php if (isset($_GET['error'])): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg flex items-start space-x-3">
                    <i class="fas fa-exclamation-circle mt-0.5 text-red-500"></i>
                    <span class="text-sm">
                        <?php 
                        if ($_GET['error'] == 'invalid') echo "Invalid username or password.";
                        elseif ($_GET['error'] == 'empty') echo "Please fill in all fields.";
                        elseif ($_GET['error'] == 'session') echo "Session error. Please try again.";
                        ?>
                    </span>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="../actions/login_actions.php" class="space-y-5">
                <!-- Username -->
                <div>
                    <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="input-modern w-full pl-11 pr-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-50 hover:bg-white transition"
                            placeholder="Enter your username"
                            required
                        >
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="input-modern w-full pl-11 pr-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-50 hover:bg-white transition"
                            placeholder="Enter your password"
                            required
                        >
                    </div>
                </div>

                <!-- Login Button -->
                <button 
                    type="submit" 
                    class="btn-modern w-full bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white font-semibold py-3 px-4 rounded-xl transition duration-300 flex items-center justify-center space-x-2"
                >
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Login</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="flex items-center space-x-3">
                <div class="flex-1 h-px bg-gray-200"></div>
                <span class="text-gray-500 text-xs">OR</span>
                <div class="flex-1 h-px bg-gray-200"></div>
            </div>

            <!-- Register Link -->
            <div class="text-center">
                <p class="text-gray-600 text-sm">Don't have an account? 
                    <a href="register.php" class="text-blue-600 hover:text-purple-600 font-semibold transition hover:underline">
                        Register now
                    </a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
