<?php
session_start();
require_once('../config/database.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$stmt = $conn->prepare("SELECT id, username, name, start_date, required_hours FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Get time logs for the user
$timelog_stmt = $conn->prepare("SELECT id, date, time_in, break_start, break_end, time_out FROM timelog WHERE user_id = ? ORDER BY date DESC");
$timelog_stmt->bind_param("i", $_SESSION['user_id']);
$timelog_stmt->execute();
$timelogs_result = $timelog_stmt->get_result();
$all_timelogs = $timelogs_result->fetch_all(MYSQLI_ASSOC);
$timelog_stmt->close();

// Get month filter from URL parameter or default to current month
$selected_month = isset($_GET['month']) ? $_GET['month'] : '';

// Filter timelogs by selected month (if a month is selected)
if (!empty($selected_month)) {
    $filtered_timelogs = array_filter($all_timelogs, function($log) use ($selected_month) {
        return strpos($log['date'], $selected_month) === 0;
    });
} else {
    $filtered_timelogs = $all_timelogs;
}

// Re-index array after filtering
$filtered_timelogs = array_values($filtered_timelogs);

// Pagination settings
$items_per_page = 10;
$total_items = count($filtered_timelogs);
$total_pages = ceil($total_items / $items_per_page);
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$current_page = min($current_page, max(1, $total_pages));
$offset = ($current_page - 1) * $items_per_page;

// Get paginated timelogs
$timelogs = array_slice($filtered_timelogs, $offset, $items_per_page);

// Function to calculate total hours for a single entry (with minutes for table display)
function calculateTotalHours($time_in, $time_out, $break_start = null, $break_end = null) {
    if (!$time_in || !$time_out) return '0h 0m';

    $time_in_obj = DateTime::createFromFormat('H:i:s', $time_in);
    $time_out_obj = DateTime::createFromFormat('H:i:s', $time_out);

    if (!$time_in_obj || !$time_out_obj) return '0h 0m';

    $interval = $time_in_obj->diff($time_out_obj);
    $total_minutes = ($interval->h * 60) + $interval->i;

    if ($break_start && $break_end) {
        $break_start_obj = DateTime::createFromFormat('H:i:s', $break_start);
        $break_end_obj = DateTime::createFromFormat('H:i:s', $break_end);

        if ($break_start_obj && $break_end_obj) {
            $break_interval = $break_start_obj->diff($break_end_obj);
            $break_minutes = ($break_interval->h * 60) + $break_interval->i;
            $total_minutes -= $break_minutes;
        }
    }

    $total_minutes = max(0, $total_minutes);
    $hours = floor($total_minutes / 60);
    $minutes = $total_minutes % 60;

    return "{$hours}h {$minutes}m";
}

// Function to calculate total tracked hours — floor per entry, then sum
function calculateTotalTrackedHours($timelogs) {
    $total_hours = 0;

    foreach ($timelogs as $log) {
        if (!$log['time_in'] || !$log['time_out']) continue;

        $time_in_obj = DateTime::createFromFormat('H:i:s', $log['time_in']);
        $time_out_obj = DateTime::createFromFormat('H:i:s', $log['time_out']);

        if (!$time_in_obj || !$time_out_obj) continue;

        $interval = $time_in_obj->diff($time_out_obj);
        $minutes = ($interval->h * 60) + $interval->i;

        if ($log['break_start'] && $log['break_end']) {
            $break_start_obj = DateTime::createFromFormat('H:i:s', $log['break_start']);
            $break_end_obj = DateTime::createFromFormat('H:i:s', $log['break_end']);

            if ($break_start_obj && $break_end_obj) {
                $break_interval = $break_start_obj->diff($break_end_obj);
                $break_minutes = ($break_interval->h * 60) + $break_interval->i;
                $minutes -= $break_minutes;
            }
        }

        $minutes = max(0, $minutes);

        // Floor per entry — drop the minutes of each day before adding
        $total_hours += floor($minutes / 60);
    }

    return array('hours' => $total_hours, 'total' => "{$total_hours}h");
}

$total_tracked = calculateTotalTrackedHours($all_timelogs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - OJT Time Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <link rel="stylesheet" href="../assets/css/toast.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card-modern {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.07);
        }

        .card-modern:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 40px rgba(31, 38, 135, 0.15);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .gradient-card {
            background: linear-gradient(135deg, var(--from) 0%, var(--to) 100%);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(31, 38, 135, 0.12);
            border: none;
        }

        .gradient-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            pointer-events: none;
        }

        .gradient-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 25px 50px rgba(31, 38, 135, 0.2);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-in { animation: fadeIn 0.5s ease-out; }
        .animate-slide-in { animation: slideIn 0.5s ease-out; }
        .animate-slide-up { animation: slideUp 0.5s ease-out; }

        html { scroll-behavior: smooth; }
        input:focus, select:focus, textarea:focus { outline: none; }

        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .btn-gradient:active { transform: translateY(-1px); }

        .table-modern tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(229, 231, 235, 0.8);
        }

        .table-modern tbody tr:hover {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.05) 0%, transparent 100%);
        }

        .badge-modern {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .modal-backdrop {
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(5px);
        }

        .stat-card { position: relative; overflow: hidden; }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: right 0.5s ease;
        }

        .stat-card:hover::after { right: 100%; }

        a, button, input, select, textarea {
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(167, 139, 250, 0.1); }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #764ba2 0%, #667eea 100%);
        }
    </style>
</head>
<body class="min-h-screen">

    <!-- Navigation -->
    <nav class="sticky top-0 z-50 backdrop-filter backdrop-blur-lg bg-white/80 border-b border-white/20 shadow-lg">
        <div class="container mx-auto px-8 py-5 flex justify-between items-center animate-slide-in">
            <div class="flex items-center space-x-4">
                <div class="inline-flex items-center justify-center w-12 h-12 bg-gradient-to-br from-blue-500 via-purple-600 to-pink-500 rounded-xl shadow-lg transform hover:scale-110 transition-transform">
                    <i class="fas fa-clock text-white text-lg"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold gradient-text">TimeTracker</h1>
                    <p class="text-xs text-gray-500">OJT Progress Monitor</p>
                </div>
            </div>
            <div class="flex items-center space-x-8">
                <a href="logout.php" class="inline-flex items-center space-x-2 bg-gradient-to-r from-red-500 to-pink-600 hover:from-red-600 hover:to-pink-700 text-white px-6 py-3 rounded-xl transition duration-300 font-semibold shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                    <i class="fas fa-sign-out-alt text-sm"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="min-h-screen">
        <div class="container mx-auto px-8 py-12">

            <!-- Welcome Section -->
            <div class="mb-8 animate-slide-up">
                <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 rounded-2xl p-8 text-white shadow-2xl relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-96 h-96 bg-white opacity-5 rounded-full -mr-48 -mt-24"></div>
                    <div class="relative z-10">
                        <h2 class="text-4xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($user['name']); ?>! 👋</h2>
                        <p class="text-lg text-white/90">Track your daily progress and stay on top of your OJT hours</p>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">

                <!-- Profile Card -->
                <div class="card-modern rounded-2xl p-6 stat-card animate-slide-up" style="animation-delay: 0.1s;">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-gray-900">User Profile</h3>
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-blue-200 rounded-xl flex items-center justify-center">
                            <i class="fas fa-user-circle text-blue-600 text-lg"></i>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <div class="pb-3 border-b border-gray-100">
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Full Name</p>
                            <p class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($user['name']); ?></p>
                        </div>
                        <div class="pb-3 border-b border-gray-100">
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Username</p>
                            <p class="text-base font-bold text-blue-600">@<?php echo htmlspecialchars($user['username']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Start Date</p>
                            <p class="text-base font-bold text-purple-600 flex items-center space-x-2">
                                <i class="fas fa-calendar-alt"></i>
                                <span><?php echo date('M d, Y', strtotime($user['start_date'])); ?></span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Required Hours Card -->
                <div class="gradient-card rounded-2xl p-6 text-white stat-card animate-slide-up" style="--from: #3b82f6; --to: #8b5cf6; animation-delay: 0.2s;">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold">Required Hours</h3>
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                            <i class="fas fa-clock text-white text-lg"></i>
                        </div>
                    </div>
                    <div class="py-2 mb-4">
                        <p class="text-5xl font-bold mb-2"><?php echo $user['required_hours']; ?></p>
                        <p class="text-blue-100 text-sm font-semibold">Total hours you need to complete</p>
                    </div>
                    <div class="pt-4 border-t border-white/20 flex items-center space-x-2 text-sm">
                        <i class="fas fa-check-circle"></i>
                        <span class="text-blue-100">Your target</span>
                    </div>
                </div>

                <!-- Total Hours Tracked Card -->
                <div class="gradient-card rounded-2xl p-6 text-white stat-card animate-slide-up" style="--from: #10b981; --to: #059669; animation-delay: 0.3s;">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold">Hours Tracked</h3>
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                            <i class="fas fa-chart-pie text-lg"></i>
                        </div>
                    </div>
                    <div class="py-2 mb-4">
                        <!-- Displays whole hours only — minutes dropped via floor() -->
                        <p class="text-6xl font-bold mb-2"><?php echo $total_tracked['hours']; ?></p>
                        <p class="text-emerald-100 text-sm font-semibold">Hours</p>
                    </div>
                    <div class="pt-4 border-t border-white/20 flex items-center space-x-2 text-sm">
                        <i class="fas fa-check-circle"></i>
                        <span class="text-emerald-100">Total hours logged</span>
                    </div>
                </div>

                <!-- Progress Card -->
                <div class="gradient-card rounded-2xl p-6 text-white stat-card animate-slide-up" style="--from: #f59e0b; --to: #d97706; animation-delay: 0.4s;">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold">Progress</h3>
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                            <i class="fas fa-tachometer-alt text-lg"></i>
                        </div>
                    </div>
                    <?php
                        $total_hours_numeric = $total_tracked['hours'];
                        $required_numeric = intval($user['required_hours']);
                        $progress_percent = $required_numeric > 0 ? min(($total_hours_numeric / $required_numeric) * 100, 100) : 0;
                    ?>
                    <div class="py-2 mb-4">
                        <p class="text-5xl font-bold mb-1"><?php echo round($progress_percent); ?>%</p>
                        <p class="text-amber-100 text-sm font-semibold">Completion Rate</p>
                    </div>
                    <div class="w-full bg-white/20 rounded-full h-2 backdrop-blur-sm">
                        <div class="bg-white rounded-full h-2" style="width: <?php echo $progress_percent; ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Add Time Entry Button and Month Filter -->
            <div class="mb-8 flex justify-between items-center gap-6 animate-slide-up" style="animation-delay: 0.5s;">
                <div class="flex items-center gap-4 flex-1">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Time Log</h2>
                        <p class="text-gray-600 text-sm mt-1">Your daily attendance history</p>
                    </div>
                </div>

                <!-- Month Filter -->
                <div class="flex items-center gap-3">
                    <label for="monthFilter" class="text-sm font-semibold text-gray-700 flex items-center gap-2 whitespace-nowrap">
                        <i class="fas fa-filter text-purple-600"></i>
                        Filter by Month:
                    </label>
                    <select id="monthFilter" onchange="filterByMonth(this.value)" class="px-4 py-2.5 rounded-lg border-2 border-gray-300 bg-white text-gray-900 font-medium focus:border-purple-500 focus:ring-2 focus:ring-purple-200 transition cursor-pointer shadow-sm hover:border-gray-400">
                        <option value="">Select month</option>
                        <?php
                        $months = array();
                        foreach ($all_timelogs as $log) {
                            $month_key = date('Y-m', strtotime($log['date']));
                            $months[$month_key] = date('F Y', strtotime($log['date']));
                        }
                        ksort($months);
                        foreach ($months as $key => $label):
                        ?>
                            <option value="<?php echo $key; ?>" <?php echo ($selected_month === $key) ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button onclick="openTimeModal()" class="btn-gradient inline-flex items-center space-x-2 text-white px-7 py-3 rounded-xl font-bold shadow-lg hover:shadow-xl transform hover:-translate-y-1 whitespace-nowrap">
                    <i class="fas fa-plus text-sm"></i>
                    <span>Add New Entry</span>
                </button>
            </div>

            <!-- Time Log Table -->
            <div class="card-modern rounded-2xl overflow-hidden shadow-xl animate-slide-up" style="animation-delay: 0.6s;">
                <div class="overflow-x-auto">
                    <table class="w-full table-modern">
                        <thead>
                            <tr class="bg-gradient-to-r from-blue-50 to-purple-50 border-b border-gray-200">
                                <th class="px-6 py-4 text-left text-sm font-bold text-gray-900 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-4 text-left text-sm font-bold text-gray-900 uppercase tracking-wider">Time In</th>
                                <th class="px-6 py-4 text-left text-sm font-bold text-gray-900 uppercase tracking-wider">Break Start</th>
                                <th class="px-6 py-4 text-left text-sm font-bold text-gray-900 uppercase tracking-wider">Break End</th>
                                <th class="px-6 py-4 text-left text-sm font-bold text-gray-900 uppercase tracking-wider">Time Out</th>
                                <th class="px-6 py-4 text-left text-sm font-bold text-gray-900 uppercase tracking-wider">Total Hours</th>
                                <th class="px-6 py-4 text-left text-sm font-bold text-gray-900 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($timelogs) > 0): ?>
                                <?php foreach ($timelogs as $log): ?>
                                    <tr class="hover:bg-blue-50">
                                        <td class="px-6 py-4 text-sm font-semibold text-gray-900"><?php echo date('M d, Y', strtotime($log['date'])); ?></td>
                                        <td class="px-6 py-4">
                                            <?php if ($log['time_in']): ?>
                                                <span class="badge-modern bg-gradient-to-r from-green-100 to-green-50 text-green-800 border border-green-200">
                                                    <i class="fas fa-sign-in-alt"></i>
                                                    <span><?php echo date('g:i A', strtotime($log['time_in'])); ?></span>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-400 font-medium">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($log['break_start']): ?>
                                                <span class="badge-modern bg-gradient-to-r from-yellow-100 to-yellow-50 text-yellow-800 border border-yellow-200">
                                                    <i class="fas fa-pause"></i>
                                                    <span><?php echo date('g:i A', strtotime($log['break_start'])); ?></span>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-400 font-medium">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($log['break_end']): ?>
                                                <span class="badge-modern bg-gradient-to-r from-yellow-100 to-yellow-50 text-yellow-800 border border-yellow-200">
                                                    <i class="fas fa-play"></i>
                                                    <span><?php echo date('g:i A', strtotime($log['break_end'])); ?></span>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-400 font-medium">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($log['time_out']): ?>
                                                <span class="badge-modern bg-gradient-to-r from-red-100 to-red-50 text-red-800 border border-red-200">
                                                    <i class="fas fa-sign-out-alt"></i>
                                                    <span><?php echo date('g:i A', strtotime($log['time_out'])); ?></span>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-400 font-medium">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="badge-modern bg-gradient-to-r from-blue-100 to-blue-50 text-blue-800 border border-blue-200 font-bold">
                                                <i class="fas fa-hourglass-end"></i>
                                                <span><?php echo calculateTotalHours($log['time_in'], $log['time_out'], $log['break_start'], $log['break_end']); ?></span>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <button onclick="openEditModal(<?php echo $log['id']; ?>)" class="inline-flex items-center space-x-1 px-3 py-2 bg-blue-100 hover:bg-blue-200 text-blue-700 rounded-lg transition font-semibold text-xs border border-blue-300">
                                                    <i class="fas fa-edit"></i>
                                                    <span>Edit</span>
                                                </button>
                                                <button onclick="confirmDelete(<?php echo $log['id']; ?>)" class="inline-flex items-center space-x-1 px-3 py-2 bg-red-100 hover:bg-red-200 text-red-700 rounded-lg transition font-semibold text-xs border border-red-300">
                                                    <i class="fas fa-trash"></i>
                                                    <span>Delete</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-16 text-center">
                                        <div class="flex flex-col items-center space-y-3">
                                            <div class="w-16 h-16 bg-gradient-to-br from-gray-200 to-gray-300 rounded-full flex items-center justify-center">
                                                <i class="fas fa-inbox text-gray-400 text-3xl"></i>
                                            </div>
                                            <div>
                                                <p class="text-gray-900 font-bold text-lg">No time logs yet</p>
                                                <p class="text-gray-600 text-sm mt-1">Start tracking by clicking "Add New Entry"</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="bg-gradient-to-r from-blue-50 to-purple-50 px-6 py-5 border-t border-gray-200 flex items-center justify-between">
                    <div class="text-sm text-gray-600 font-medium">
                        Showing <span class="font-bold text-gray-900"><?php echo $offset + 1; ?></span> to
                        <span class="font-bold text-gray-900"><?php echo min($offset + $items_per_page, $total_items); ?></span>
                        of <span class="font-bold text-gray-900"><?php echo $total_items; ?></span> entries
                    </div>

                    <div class="flex items-center space-x-2">
                        <!-- Previous Button -->
                        <?php if ($current_page > 1): ?>
                            <a href="?month=<?php echo $selected_month; ?>&page=<?php echo $current_page - 1; ?>" class="inline-flex items-center space-x-1 px-4 py-2 bg-white border-2 border-gray-200 text-gray-700 rounded-lg hover:bg-blue-50 hover:border-blue-500 transition font-semibold text-sm">
                                <i class="fas fa-chevron-left text-xs"></i>
                                <span>Previous</span>
                            </a>
                        <?php else: ?>
                            <button disabled class="inline-flex items-center space-x-1 px-4 py-2 bg-gray-100 border-2 border-gray-200 text-gray-400 rounded-lg cursor-not-allowed text-sm">
                                <i class="fas fa-chevron-left text-xs"></i>
                                <span>Previous</span>
                            </button>
                        <?php endif; ?>

                        <!-- Page Numbers -->
                        <div class="flex items-center space-x-1">
                            <?php
                            $start_page = max(1, $current_page - 2);
                            $end_page = min($total_pages, $current_page + 2);

                            if ($start_page > 1): ?>
                                <a href="?month=<?php echo $selected_month; ?>&page=1" class="px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-blue-50 transition">1</a>
                                <?php if ($start_page > 2): ?>
                                    <span class="px-2 py-2 text-gray-400">...</span>
                                <?php endif;
                            endif;

                            for ($page = $start_page; $page <= $end_page; $page++): ?>
                                <?php if ($page == $current_page): ?>
                                    <button class="px-4 py-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white rounded-lg font-bold text-sm shadow-md">
                                        <?php echo $page; ?>
                                    </button>
                                <?php else: ?>
                                    <a href="?month=<?php echo $selected_month; ?>&page=<?php echo $page; ?>" class="px-4 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-blue-50 transition">
                                        <?php echo $page; ?>
                                    </a>
                                <?php endif;
                            endfor;

                            if ($end_page < $total_pages):
                                if ($end_page < $total_pages - 1): ?>
                                    <span class="px-2 py-2 text-gray-400">...</span>
                                <?php endif; ?>
                                <a href="?month=<?php echo $selected_month; ?>&page=<?php echo $total_pages; ?>" class="px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-blue-50 transition"><?php echo $total_pages; ?></a>
                            <?php endif; ?>
                        </div>

                        <!-- Next Button -->
                        <?php if ($current_page < $total_pages): ?>
                            <a href="?month=<?php echo $selected_month; ?>&page=<?php echo $current_page + 1; ?>" class="inline-flex items-center space-x-1 px-4 py-2 bg-white border-2 border-gray-200 text-gray-700 rounded-lg hover:bg-blue-50 hover:border-blue-500 transition font-semibold text-sm">
                                <span>Next</span>
                                <i class="fas fa-chevron-right text-xs"></i>
                            </a>
                        <?php else: ?>
                            <button disabled class="inline-flex items-center space-x-1 px-4 py-2 bg-gray-100 border-2 border-gray-200 text-gray-400 rounded-lg cursor-not-allowed text-sm">
                                <span>Next</span>
                                <i class="fas fa-chevron-right text-xs"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Add Time Entry Modal -->
    <div id="timeModal" class="hidden fixed inset-0 modal-backdrop z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md animate-fade-in max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="sticky top-0 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 px-8 py-6 flex items-center justify-between border-b border-gray-200">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                        <i class="fas fa-clock text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white">Add Time Entry</h2>
                        <p class="text-white/80 text-xs mt-0.5">Record your daily work hours</p>
                    </div>
                </div>
                <button onclick="closeTimeModal()" class="text-white hover:bg-white/20 p-2 rounded-lg transition">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-8">
                <form method="POST" action="../actions/add_timelog_action.php" class="space-y-5">
                    <!-- Date -->
                    <div class="form-group">
                        <label for="modal_date" class="block text-sm font-bold text-gray-900 mb-2">Date <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i class="fas fa-calendar absolute left-4 top-1/2 transform -translate-y-1/2 text-blue-500 pointer-events-none"></i>
                            <input
                                type="date"
                                id="modal_date"
                                name="date"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                                required
                            >
                        </div>
                    </div>

                    <!-- Time In -->
                    <div class="form-group">
                        <label for="modal_time_in" class="block text-sm font-bold text-gray-900 mb-2">Time In <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i class="fas fa-sign-in-alt absolute left-4 top-1/2 transform -translate-y-1/2 text-green-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="modal_time_in"
                                name="time_in"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                                required
                            >
                        </div>
                    </div>

                    <!-- Break Start -->
                    <div class="form-group">
                        <label for="modal_break_start" class="block text-sm font-bold text-gray-900 mb-2">Break Start <span class="text-gray-500 text-xs font-normal">(Optional)</span></label>
                        <div class="relative">
                            <i class="fas fa-pause absolute left-4 top-1/2 transform -translate-y-1/2 text-yellow-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="modal_break_start"
                                name="break_start"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                            >
                        </div>
                    </div>

                    <!-- Break End -->
                    <div class="form-group">
                        <label for="modal_break_end" class="block text-sm font-bold text-gray-900 mb-2">Break End <span class="text-gray-500 text-xs font-normal">(Optional)</span></label>
                        <div class="relative">
                            <i class="fas fa-play absolute left-4 top-1/2 transform -translate-y-1/2 text-yellow-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="modal_break_end"
                                name="break_end"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                            >
                        </div>
                    </div>

                    <!-- Time Out -->
                    <div class="form-group">
                        <label for="modal_time_out" class="block text-sm font-bold text-gray-900 mb-2">Time Out <span class="text-gray-500 text-xs font-normal">(Optional)</span></label>
                        <div class="relative">
                            <i class="fas fa-sign-out-alt absolute left-4 top-1/2 transform -translate-y-1/2 text-red-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="modal_time_out"
                                name="time_out"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                            >
                        </div>
                    </div>

                    <!-- Button Group -->
                    <div class="flex gap-3 pt-6 border-t border-gray-100">
                        <button
                            type="button"
                            onclick="closeTimeModal()"
                            class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold py-3 px-4 rounded-lg text-sm transition duration-300 flex items-center justify-center space-x-2"
                        >
                            <i class="fas fa-times"></i>
                            <span>Cancel</span>
                        </button>
                        <button
                            type="submit"
                            class="flex-1 btn-gradient text-white font-bold py-3 px-4 rounded-lg text-sm flex items-center justify-center space-x-2 shadow-lg hover:shadow-xl"
                        >
                            <i class="fas fa-check"></i>
                            <span>Save Entry</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Time Entry Modal -->
    <div id="editModal" class="hidden fixed inset-0 modal-backdrop z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md animate-fade-in max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="sticky top-0 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 px-8 py-6 flex items-center justify-between border-b border-gray-200">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                        <i class="fas fa-edit text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white">Edit Time Entry</h2>
                        <p class="text-white/80 text-xs mt-0.5">Update your work hours</p>
                    </div>
                </div>
                <button onclick="closeEditModal()" class="text-white hover:bg-white/20 p-2 rounded-lg transition">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-8">
                <form method="POST" action="../actions/edit_timelog_action.php" class="space-y-5" id="editForm">
                    <input type="hidden" name="timelog_id" id="edit_timelog_id">

                    <!-- Date -->
                    <div class="form-group">
                        <label for="edit_date" class="block text-sm font-bold text-gray-900 mb-2">Date <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i class="fas fa-calendar absolute left-4 top-1/2 transform -translate-y-1/2 text-blue-500 pointer-events-none"></i>
                            <input
                                type="date"
                                id="edit_date"
                                name="date"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                                required
                            >
                        </div>
                    </div>

                    <!-- Time In -->
                    <div class="form-group">
                        <label for="edit_time_in" class="block text-sm font-bold text-gray-900 mb-2">Time In <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i class="fas fa-sign-in-alt absolute left-4 top-1/2 transform -translate-y-1/2 text-green-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="edit_time_in"
                                name="time_in"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                                required
                            >
                        </div>
                    </div>

                    <!-- Break Start -->
                    <div class="form-group">
                        <label for="edit_break_start" class="block text-sm font-bold text-gray-900 mb-2">Break Start <span class="text-gray-500 text-xs font-normal">(Optional)</span></label>
                        <div class="relative">
                            <i class="fas fa-pause absolute left-4 top-1/2 transform -translate-y-1/2 text-yellow-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="edit_break_start"
                                name="break_start"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                            >
                        </div>
                    </div>

                    <!-- Break End -->
                    <div class="form-group">
                        <label for="edit_break_end" class="block text-sm font-bold text-gray-900 mb-2">Break End <span class="text-gray-500 text-xs font-normal">(Optional)</span></label>
                        <div class="relative">
                            <i class="fas fa-play absolute left-4 top-1/2 transform -translate-y-1/2 text-yellow-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="edit_break_end"
                                name="break_end"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                            >
                        </div>
                    </div>

                    <!-- Time Out -->
                    <div class="form-group">
                        <label for="edit_time_out" class="block text-sm font-bold text-gray-900 mb-2">Time Out <span class="text-gray-500 text-xs font-normal"></span></label>
                        <div class="relative">
                            <i class="fas fa-sign-out-alt absolute left-4 top-1/2 transform -translate-y-1/2 text-red-500 pointer-events-none"></i>
                            <input
                                type="time"
                                id="edit_time_out"
                                name="time_out"
                                class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent bg-gray-50 hover:bg-white transition font-semibold"
                            >
                        </div>
                    </div>

                    <!-- Button Group -->
                    <div class="flex gap-3 pt-6 border-t border-gray-100">
                        <button
                            type="button"
                            onclick="closeEditModal()"
                            class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold py-3 px-4 rounded-lg text-sm transition duration-300 flex items-center justify-center space-x-2"
                        >
                            <i class="fas fa-times"></i>
                            <span>Cancel</span>
                        </button>
                        <button
                            type="submit"
                            class="flex-1 btn-gradient text-white font-bold py-3 px-4 rounded-lg text-sm flex items-center justify-center space-x-2 shadow-lg hover:shadow-xl"
                        >
                            <i class="fas fa-save"></i>
                            <span>Update Entry</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="hidden fixed inset-0 modal-backdrop z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm animate-fade-in">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-red-600 to-pink-600 px-8 py-6 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                        <i class="fas fa-exclamation-triangle text-white text-lg"></i>
                    </div>
                    <h2 class="text-lg font-bold text-white">Confirm Delete</h2>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="p-8">
                <p class="text-gray-700 font-medium mb-6">Are you sure you want to delete this time entry? This action cannot be undone.</p>

                <div class="flex gap-3">
                    <button
                        type="button"
                        onclick="closeDeleteModal()"
                        class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold py-3 px-4 rounded-lg text-sm transition duration-300"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        onclick="deleteTimelog()"
                        class="flex-1 bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-4 rounded-lg text-sm transition duration-300"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/toast.js"></script>
    <script>
        let deleteTimelogId = null;

        function openTimeModal() {
            // Clear the form
            document.getElementById('modal_date').value = '';
            document.getElementById('modal_time_in').value = '';
            document.getElementById('modal_break_start').value = '';
            document.getElementById('modal_break_end').value = '';
            document.getElementById('modal_time_out').value = '';
            
            const modal = document.getElementById('timeModal');
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeTimeModal() {
            const modal = document.getElementById('timeModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function openEditModal(timelogId) {
            // Fetch the timelog data via AJAX
            fetch(`../actions/get_timelog.php?id=${timelogId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_timelog_id').value = data.timelog.id;
                        document.getElementById('edit_date').value = data.timelog.date;
                        document.getElementById('edit_time_in').value = data.timelog.time_in;
                        document.getElementById('edit_break_start').value = data.timelog.break_start || '';
                        document.getElementById('edit_break_end').value = data.timelog.break_end || '';
                        document.getElementById('edit_time_out').value = data.timelog.time_out || '';

                        const modal = document.getElementById('editModal');
                        modal.classList.remove('hidden');
                        document.body.style.overflow = 'hidden';
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function confirmDelete(timelogId) {
            deleteTimelogId = timelogId;
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
            deleteTimelogId = null;
        }

        function deleteTimelog() {
            if (deleteTimelogId) {
                window.location.href = `../actions/delete_timelog_action.php?id=${deleteTimelogId}`;
            }
        }

        document.getElementById('timeModal').addEventListener('click', function(e) {
            if (e.target === this) closeTimeModal();
        });

        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeTimeModal();
                closeEditModal();
                closeDeleteModal();
            }
        });

        function filterByMonth(month) {
            window.location.href = '?month=' + month + '&page=1';
        }
    </script>
</body>
</html>
