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
    <title>Register - OJT Time Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Gradient Text */
        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Card Glass Morphism */
        .card-glass {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.15);
        }

        .card-glass:hover {
            box-shadow: 0 20px 40px rgba(31, 38, 135, 0.2);
            border-color: rgba(102, 126, 234, 0.3);
        }

        /* Input Modern */
        .input-modern {
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
        }

        .input-modern:hover {
            background: rgba(255, 255, 255, 0.85);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .input-modern:focus {
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15);
            border-color: rgba(102, 126, 234, 0.5);
        }

        /* Button Modern */
        .btn-modern {
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-modern:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.4);
        }

        .btn-modern:active {
            transform: translateY(-2px);
        }

        /* Button Gradient */
        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-gradient:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.4);
        }

        .btn-gradient:active {
            transform: translateY(-2px);
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.95) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        .animate-slide-up {
            animation: slideUp 0.6s ease-out;
        }

        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }

        /* Focus states */
        input:focus, select:focus, textarea:focus {
            outline: none;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(102, 126, 234, 0.1);
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #764ba2 0%, #667eea 100%);
        }

        /* Icon styling */
        .icon-input {
            color: #9ca3af;
            transition: all 0.3s ease;
        }

        .input-modern:focus ~ .icon-input,
        .input-modern:hover ~ .icon-input {
            color: #667eea;
        }

        /* Alert styling */
        .alert-modern {
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            animation: slideUp 0.5s ease-out;
        }

        /* Icon Visibility */
        i, [class^="fas "], [class*=" fas "] {
            display: inline-block;
            font-style: normal;
            font-weight: 900;
            line-height: 1;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .fa, [class^="fa-"], [class*=" fa-"] {
            display: inline-block;
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }
    </style>
</head>
<body class="flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-lg animate-fade-in">
        <div class="card-glass rounded-3xl p-8 space-y-6">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-14 h-14 bg-gradient-to-br from-blue-500 via-purple-600 to-pink-500 rounded-2xl mb-4 shadow-lg transform hover:scale-110 transition-transform">
                    <i class="fas fa-user-plus text-white text-xl"></i>
                </div>
                <h1 class="text-4xl font-bold gradient-text mb-2">Join Now</h1>
                <p class="text-gray-600 text-sm">Create your account to start tracking your OJT hours</p>
            </div>

            <!-- Error Message -->
            <?php if (isset($_GET['error'])): ?>
                <div class="alert-modern bg-gradient-to-r from-red-400 to-pink-500 text-white px-5 py-4 rounded-xl flex items-start space-x-4 shadow-lg border border-white/20">
                    <div class="w-6 h-6 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-exclamation text-white text-sm font-bold"></i>
                    </div>
                    <span class="text-sm font-medium">
                        <?php 
                        if ($_GET['error'] == 'empty') echo "Please fill in all fields.";
                        elseif ($_GET['error'] == 'username_exists') echo "Username already exists.";
                        elseif ($_GET['error'] == 'password_mismatch') echo "Passwords do not match.";
                        elseif ($_GET['error'] == 'db_error') echo "Database error. Please try again.";
                        ?>
                    </span>
                </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert-modern bg-gradient-to-r from-emerald-400 to-green-500 text-white px-5 py-4 rounded-xl flex items-start space-x-4 shadow-lg border border-white/20">
                    <div class="w-6 h-6 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-check text-white text-sm font-bold"></i>
                    </div>
                    <span class="text-sm font-medium">Account created successfully! <a href="login.php" class="font-bold hover:underline">Login now</a></span>
                </div>
            <?php endif; ?>

            <!-- Register Form -->
            <form method="POST" action="../actions/register_action.php" class="space-y-4">
                <!-- Full Name -->
                <div>
                    <label for="name" class="block text-sm font-bold text-gray-900 mb-2">Full Name</label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="input-modern w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                            placeholder="John Doe"
                            required
                        >
                    </div>
                </div>

                <!-- Username -->
                <div>
                    <label for="username" class="block text-sm font-bold text-gray-900 mb-2">Username</label>
                    <div class="relative">
                        <i class="fas fa-at absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        <input 
                            type="text" 
                            id="username" 
                            name="username"
                            class="input-modern w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                            placeholder="johndoe"
                            required
                        >
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-bold text-gray-900 mb-2">Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="input-modern w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                            placeholder="••••••••"
                            required
                        >
                    </div>
                </div>

                <!-- Confirm Password -->
                <div>
                    <label for="confirm_password" class="block text-sm font-bold text-gray-900 mb-2">Confirm Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="input-modern w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                            placeholder="••••••••"
                            required
                        >
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <!-- Start Date -->
                    <div>
                        <label for="start_date" class="block text-sm font-bold text-gray-900 mb-2">Start Date</label>
                        <div class="relative">
                            <i class="fas fa-calendar absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                            <input 
                                type="date" 
                                id="start_date" 
                                name="start_date" 
                                class="input-modern w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                                required
                            >
                        </div>
                    </div>

                    <!-- Required Hours -->
                    <div>
                        <label for="required_hours" class="block text-sm font-bold text-gray-900 mb-2">Required Hours</label>
                        <div class="relative">
                            <i class="fas fa-hourglass-end absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                            <input 
                                type="number" 
                                id="required_hours" 
                                name="required_hours" 
                                class="input-modern w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                                placeholder="480"
                                min="1"
                                required
                            >
                        </div>
                    </div>
                </div>

                <!-- Register Button -->
                <button 
                    type="submit" 
                    class="btn-gradient w-full text-white font-bold py-3 px-4 rounded-lg transition duration-300 flex items-center justify-center space-x-2 mt-6 shadow-lg hover:shadow-xl"
                >
                    <i class="fas fa-check-circle"></i>
                    <span>Create Account</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="flex items-center space-x-3 pt-2">
                <div class="flex-1 h-px bg-gray-300"></div>
                <span class="text-gray-500 text-xs font-semibold">OR</span>
                <div class="flex-1 h-px bg-gray-300"></div>
            </div>

            <!-- Login Link -->
            <div class="text-center">
                <p class="text-gray-700 text-sm">Already have an account? 
                    <a href="login.php" class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent font-bold hover:underline transition">
                        Sign in
                    </a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
