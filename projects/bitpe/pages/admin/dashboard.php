<?php
require_once dirname(__DIR__, 2) . '/core.php';
Security::requireAdmin();

try {
    $dataManager = new DataManager();
    $db = $dataManager->getConnection();
    
    // Test database connection
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    // Get current date for filtering
    $current_date = date('Y-m-d');
    $current_month = date('Y-m');
    $current_year = date('Y');

    // Get overall statistics
    $stmt = $db->prepare("SELECT 
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
                        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_requests,
                        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_requests,
                        COALESCE(SUM(amount_inr), 0) as total_requested_inr,
                        COALESCE(SUM(CASE WHEN status = 'approved' THEN amount_inr END), 0) as total_approved_inr,
                        COALESCE(SUM(CASE WHEN status = 'approved' THEN amount_btc END), 0) as total_approved_btc,
                        COALESCE(AVG(amount_inr), 0) as avg_request_amount,
                        COUNT(CASE WHEN DATE(request_date) = CURDATE() THEN 1 END) as today_requests,
                        COUNT(CASE WHEN DATE(request_date) = CURDATE() AND status = 'pending' THEN 1 END) as today_pending
                      FROM recharge_requests");
$stmt->execute();
$overall_stats = $stmt->get_result()->fetch_assoc();

// Calculate approval rate
$approval_rate = $overall_stats['approved_requests'] > 0 
                 ? ($overall_stats['approved_requests'] / max($overall_stats['total_requests'], 1)) * 100 
                 : 0;

// Get daily statistics for the last 30 days
$stmt = $db->prepare("SELECT 
                        DATE(request_date) as date,
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_requests,
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
                        COALESCE(SUM(amount_inr), 0) as total_amount,
                        COALESCE(SUM(CASE WHEN status = 'approved' THEN amount_inr END), 0) as approved_amount
                      FROM recharge_requests 
                      WHERE request_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                      GROUP BY DATE(request_date)
                      ORDER BY date DESC");
$stmt->execute();
$daily_stats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get monthly statistics for the last 12 months
$stmt = $db->prepare("SELECT 
                        DATE_FORMAT(request_date, '%Y-%m') as month,
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                        COALESCE(SUM(CASE WHEN status = 'approved' THEN amount_inr END), 0) as approved_amount
                      FROM recharge_requests 
                      WHERE request_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                      GROUP BY DATE_FORMAT(request_date, '%Y-%m')
                      ORDER BY month DESC");
$stmt->execute();
$monthly_stats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get top users by request volume
$stmt = $db->prepare("SELECT 
                        username,
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                        COALESCE(SUM(CASE WHEN status = 'approved' THEN amount_inr END), 0) as approved_amount
                      FROM recharge_requests 
                      GROUP BY username
                      ORDER BY approved_amount DESC
                      LIMIT 10");
$stmt->execute();
$top_users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get recent activity
$stmt = $db->prepare("SELECT 
                        r.*,
                        u.email
                      FROM recharge_requests r
                      LEFT JOIN users u ON r.username = u.username
                      ORDER BY r.request_date DESC 
                      LIMIT 20");
$stmt->execute();
$recent_activity = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get admin performance statistics
$stmt = $db->prepare("SELECT 
                        processed_by,
                        COUNT(*) as processed_count,
                        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count,
                        COALESCE(SUM(CASE WHEN status = 'approved' THEN amount_inr END), 0) as approved_amount
                      FROM recharge_requests 
                      WHERE processed_by IS NOT NULL
                      GROUP BY processed_by
                      ORDER BY processed_count DESC");
$stmt->execute();
$admin_performance = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Generate CSRF token
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
} catch (Exception $e) {
    error_log("Admin Dashboard DB Error: " . $e->getMessage());
    // Set default values if database fails
    $overall_stats = [
        'total_requests' => 0,
        'pending_requests' => 0,
        'approved_requests' => 0,
        'rejected_requests' => 0,
        'total_approved_inr' => 0,
        'total_approved_btc' => 0,
        'today_requests' => 0,
        'today_pending' => 0
    ];
    $approval_rate = 0;
    $daily_stats = [];
    $top_users = [];
    $recent_activity = [];
    $admin_performance = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Recharge Statistics | BitPe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- Debug Info (remove in production) -->
    <div style="position: fixed; top: 100px; right: 10px; background: rgba(255,255,255,0.9); padding: 10px; border-radius: 5px; font-size: 12px; z-index: 9999;">
        User: <?php echo htmlspecialchars($_SESSION['username'] ?? 'Not set'); ?><br>
        Role: <?php echo htmlspecialchars($_SESSION['role'] ?? 'Not set'); ?><br>
        Requests: <?php echo isset($overall_stats) ? $overall_stats['total_requests'] : 'No data'; ?>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Modern Dashboard Layout -->
    <div class="dashboard-wrapper" style="background: rgba(255,255,255,0.1); min-height: 500px;">
        <!-- Sidebar Navigation -->
        <div class="dashboard-sidebar" style="background: white; border: 2px solid red;">
            <div class="sidebar-header">
                <div class="logo-container">
                    <div class="logo-icon">
                        <i class="fab fa-bitcoin"></i>
                    </div>
                    <div class="logo-text">
                        <h3>BitPe</h3>
                        <span>Admin Panel</span>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul class="nav-menu">
                    <li class="nav-item active">
                        <a href="#overview" class="nav-link" data-section="overview">
                            <i class="fas fa-chart-pie"></i>
                            <span>Overview</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#analytics" class="nav-link" data-section="analytics">
                            <i class="fas fa-chart-line"></i>
                            <span>Analytics</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#users" class="nav-link" data-section="users">
                            <i class="fas fa-users"></i>
                            <span>Top Users</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#activity" class="nav-link" data-section="activity">
                            <i class="fas fa-history"></i>
                            <span>Recent Activity</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="recharges.php" class="nav-link external">
                            <i class="fas fa-tasks"></i>
                            <span>Manage Requests</span>
                            <i class="fas fa-external-link-alt nav-external"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <div class="admin-profile">
                    <div class="profile-avatar">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="profile-info">
                        <div class="profile-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                        <div class="profile-role">Administrator</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Dashboard Content -->
        <main class="dashboard-main">
            <!-- Dashboard Header -->
            <header class="dashboard-header">
                <div class="header-content">
                    <h1 class="dashboard-title">Dashboard Overview</h1>
                    <p class="dashboard-subtitle">Real-time insights and system performance</p>
                </div>
                <div class="header-actions">
                    <button class="action-btn refresh-btn" onclick="refreshDashboard()">
                        <i class="fas fa-sync-alt"></i>
                        <span>Refresh</span>
                    </button>
                    <div class="header-time">
                        <i class="fas fa-clock"></i>
                        <span id="currentTime"></span>
                    </div>
                </div>
            </header>
            
            <div class="dashboard-content">
                <!-- Overview Section -->
                <section id="overview" class="dashboard-section active">
                    <!-- Modern Stats Grid -->
                    <div class="modern-stats-grid">
                        <div class="stat-card primary">
                            <div class="stat-icon">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?php echo number_format($overall_stats['total_requests']); ?></div>
                                <div class="stat-label">Total Requests</div>
                                <div class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    <?php echo $overall_stats['today_requests']; ?> today
                                </div>
                            </div>
                            <div class="stat-chart">
                                <canvas id="totalRequestsSparkline"></canvas>
                            </div>
                        </div>

                        <div class="stat-card warning">
                            <div class="stat-icon">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?php echo number_format($overall_stats['pending_requests']); ?></div>
                                <div class="stat-label">Pending Approval</div>
                                <div class="stat-change <?php echo $overall_stats['today_pending'] > 0 ? 'warning' : 'neutral'; ?>">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $overall_stats['today_pending']; ?> today
                                </div>
                            </div>
                            <div class="stat-progress">
                                <?php $pending_percentage = $overall_stats['total_requests'] > 0 ? ($overall_stats['pending_requests'] / $overall_stats['total_requests']) * 100 : 0; ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $pending_percentage; ?>%"></div>
                                </div>
                                <span class="progress-text"><?php echo number_format($pending_percentage, 1); ?>%</span>
                            </div>
                        </div>

                        <div class="stat-card success">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?php echo number_format($overall_stats['approved_requests']); ?></div>
                                <div class="stat-label">Approved</div>
                                <div class="stat-change positive">
                                    <i class="fas fa-percentage"></i>
                                    <?php echo number_format($approval_rate, 1); ?>% rate
                                </div>
                            </div>
                            <div class="stat-circle">
                                <svg width="60" height="60">
                                    <circle cx="30" cy="30" r="25" stroke="#e0e0e0" stroke-width="5" fill="none"></circle>
                                    <circle cx="30" cy="30" r="25" stroke="#28a745" stroke-width="5" fill="none" 
                                            stroke-dasharray="<?php echo $approval_rate * 1.57; ?> 157" 
                                            transform="rotate(-90 30 30)"></circle>
                                </svg>
                            </div>
                        </div>

                        <div class="stat-card info">
                            <div class="stat-icon">
                                <i class="fas fa-rupee-sign"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value">₹<?php echo number_format($overall_stats['total_approved_inr'] / 1000, 0); ?>K</div>
                                <div class="stat-label">Approved Amount</div>
                                <div class="stat-change info">
                                    <i class="fab fa-bitcoin"></i>
                                    <?php echo number_format($overall_stats['total_approved_btc'], 4); ?> BTC
                                </div>
                            </div>
                            <div class="stat-trend">
                                <div class="trend-line">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions Panel -->
                    <div class="quick-actions-panel">
                        <h3 class="panel-title">
                            <i class="fas fa-bolt"></i>
                            Quick Actions
                        </h3>
                        <div class="action-cards">
                            <a href="recharges.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-tasks"></i>
                                </div>
                                <div class="action-content">
                                    <h4>Manage Requests</h4>
                                    <p><?php echo $overall_stats['pending_requests']; ?> pending approval</p>
                                </div>
                                <div class="action-arrow">
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                            </a>
                            
                            <div class="action-card" onclick="exportData()">
                                <div class="action-icon">
                                    <i class="fas fa-download"></i>
                                </div>
                                <div class="action-content">
                                    <h4>Export Data</h4>
                                    <p>Download reports</p>
                                </div>
                                <div class="action-arrow">
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                            </div>
                            
                            <div class="action-card" onclick="refreshDashboard()">
                                <div class="action-icon">
                                    <i class="fas fa-sync-alt"></i>
                                </div>
                                <div class="action-content">
                                    <h4>Refresh Data</h4>
                                    <p>Update statistics</p>
                                </div>
                                <div class="action-arrow">
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Analytics Section -->
                <section id="analytics" class="dashboard-section">
                    <div class="analytics-grid">
                        <div class="chart-container large">
                            <div class="chart-header">
                                <h3>Request Trends</h3>
                                <div class="chart-controls">
                                    <button class="chart-btn active" data-period="daily">Daily</button>
                                    <button class="chart-btn" data-period="monthly">Monthly</button>
                                </div>
                            </div>
                            <div class="chart-wrapper">
                                <canvas id="trendsChart"></canvas>
                            </div>
                        </div>
                        
                        <div class="chart-container">
                            <div class="chart-header">
                                <h3>Status Distribution</h3>
                            </div>
                            <div class="chart-wrapper">
                                <canvas id="statusPieChart"></canvas>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Users Section -->
                <section id="users" class="dashboard-section">
                    <div class="users-container">
                        <div class="section-header">
                            <h3>Top Performing Users</h3>
                            <div class="header-actions">
                                <button class="filter-btn" data-filter="amount">By Amount</button>
                                <button class="filter-btn active" data-filter="requests">By Requests</button>
                            </div>
                        </div>
                        
                        <div class="users-grid">
                            <?php foreach (array_slice($top_users, 0, 6) as $index => $user): ?>
                                <div class="user-card" data-rank="<?php echo $index + 1; ?>">
                                    <div class="user-rank">#<?php echo $index + 1; ?></div>
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                    </div>
                                    <div class="user-info">
                                        <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                                        <p><?php echo $user['total_requests']; ?> requests</p>
                                    </div>
                                    <div class="user-stats">
                                        <div class="stat">
                                            <span class="stat-value">₹<?php echo number_format($user['approved_amount'] / 1000, 0); ?>K</span>
                                            <span class="stat-label">Approved</span>
                                        </div>
                                        <?php 
                                        $success_rate = $user['total_requests'] > 0 ? ($user['approved_requests'] / $user['total_requests']) * 100 : 0;
                                        $rate_class = $success_rate >= 80 ? 'excellent' : ($success_rate >= 60 ? 'good' : 'average');
                                        ?>
                                        <div class="success-badge <?php echo $rate_class; ?>">
                                            <?php echo number_format($success_rate, 0); ?>%
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <!-- Activity Section -->
                <section id="activity" class="dashboard-section">
                    <div class="activity-container">
                        <div class="section-header">
                            <h3>Recent Activity</h3>
                            <div class="activity-filters">
                                <button class="activity-filter active" data-status="all">All</button>
                                <button class="activity-filter" data-status="approved">Approved</button>
                                <button class="activity-filter" data-status="rejected">Rejected</button>
                                <button class="activity-filter" data-status="pending">Pending</button>
                            </div>
                        </div>
                        
                        <div class="activity-timeline">
                            <?php foreach (array_slice($recent_activity, 0, 10) as $activity): ?>
                                <div class="activity-item" data-status="<?php echo $activity['status']; ?>">
                                    <div class="activity-marker <?php echo $activity['status']; ?>"></div>
                                    <div class="activity-content">
                                        <div class="activity-header">
                                            <h4><?php echo htmlspecialchars($activity['username']); ?></h4>
                                            <span class="activity-amount">₹<?php echo number_format($activity['amount_inr']); ?></span>
                                        </div>
                                        <p class="activity-description">
                                            Request <?php echo $activity['status']; ?>
                                            <?php if ($activity['status'] !== 'pending'): ?>
                                                by <?php echo htmlspecialchars($activity['processed_by'] ?: 'System'); ?>
                                            <?php endif; ?>
                                        </p>
                                        <div class="activity-time">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('M d, Y H:i', strtotime($activity['request_date'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <?php include '../partials/footer.php'; ?>

    <style>
        /* Modern Dashboard Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #6c63ff;
            --primary-dark: #5a52d5;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --dark-color: #343a40;
            --light-color: #f8f9fa;
            --white: #ffffff;
            --border-color: #e9ecef;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 8px 25px rgba(0, 0, 0, 0.15);
            --border-radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-top: 90px; /* Increased padding for header */
            margin: 0;
            overflow-x: hidden;
        }

        .dashboard-wrapper {
            display: flex !important;
            min-height: calc(100vh - 90px);
            position: relative;
            z-index: 1;
            width: 100%;
            background: transparent;
        }

        /* Sidebar Styles */
        .dashboard-sidebar {
            width: 280px;
            background: var(--white);
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            display: flex !important;
            flex-direction: column;
            position: fixed;
            height: calc(100vh - 90px);
            top: 90px;
            left: 0;
            z-index: 998;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .logo-text h3 {
            color: var(--dark-color);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .logo-text span {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .sidebar-nav {
            flex: 1;
            padding: 1.5rem 0;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            color: #6c757d;
            text-decoration: none;
            border-radius: 0 25px 25px 0;
            margin-right: 1rem;
            transition: var(--transition);
            position: relative;
        }

        .nav-link:hover, .nav-item.active .nav-link {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            transform: translateX(5px);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
        }

        .nav-external {
            margin-left: auto;
            font-size: 0.8rem;
        }

        .sidebar-footer {
            padding: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .profile-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--success-color), #20c997);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .profile-name {
            font-weight: 600;
            color: var(--dark-color);
        }

        .profile-role {
            font-size: 0.85rem;
            color: #6c757d;
        }

        /* Main Content Styles */
        .dashboard-main {
            flex: 1;
            margin-left: 280px;
            background: var(--light-color);
            min-height: calc(100vh - 90px);
            width: calc(100% - 280px);
            display: block !important;
        }
        
        .mobile-menu-toggle {
            display: none;
        }

        .dashboard-header {
            background: var(--white);
            padding: 2rem;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .dashboard-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .dashboard-subtitle {
            color: #6c757d;
            font-size: 1.1rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .header-time {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6c757d;
            font-size: 0.9rem;
        }

        /* Dashboard Content */
        .dashboard-content {
            padding: 0 2rem 2rem 2rem;
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }

        .dashboard-section {
            display: none !important;
        }

        .dashboard-section.active {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }

        /* Modern Stats Grid */
        .modern-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .stat-card.primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
        }

        .stat-card.warning::before {
            background: linear-gradient(135deg, var(--warning-color), #e0a800);
        }

        .stat-card.success::before {
            background: linear-gradient(135deg, var(--success-color), #218838);
        }

        .stat-card.info::before {
            background: linear-gradient(135deg, var(--info-color), #138496);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-card.primary .stat-icon {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
        }

        .stat-card.warning .stat-icon {
            background: linear-gradient(135deg, var(--warning-color), #e0a800);
            color: white;
        }

        .stat-card.success .stat-icon {
            background: linear-gradient(135deg, var(--success-color), #218838);
            color: white;
        }

        .stat-card.info .stat-icon {
            background: linear-gradient(135deg, var(--info-color), #138496);
            color: white;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            color: #6c757d;
            margin-bottom: 1rem;
        }

        .stat-change {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .stat-change.positive {
            color: var(--success-color);
        }

        .stat-change.warning {
            color: var(--warning-color);
        }

        .stat-change.info {
            color: var(--info-color);
        }

        .stat-progress {
            margin-top: 1rem;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, var(--warning-color), #e0a800);
            border-radius: 4px;
            transition: var(--transition);
        }

        .progress-text {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .stat-circle {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
        }

        .stat-trend {
            position: absolute;
            bottom: 1rem;
            right: 1rem;
            opacity: 0.3;
        }

        /* Quick Actions Panel */
        .quick-actions-panel {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .panel-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 1.5rem;
        }

        .action-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }

        .action-card {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: var(--light-color);
            border-radius: 12px;
            transition: var(--transition);
            text-decoration: none;
            color: inherit;
            cursor: pointer;
        }

        .action-card:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .action-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .action-content h4 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .action-content p {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .action-arrow {
            margin-left: auto;
            color: #6c757d;
            transition: var(--transition);
        }

        .action-card:hover .action-arrow {
            color: var(--primary-color);
            transform: translateX(3px);
        }

        /* Analytics Section */
        .analytics-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .chart-container {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .chart-container.large {
            min-height: 400px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .chart-controls, .chart-btn {
            display: flex;
            gap: 0.5rem;
        }

        .chart-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            background: var(--white);
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .chart-btn.active, .chart-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        /* Users Section */
        .users-container {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .header-actions {
            display: flex;
            gap: 0.5rem;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            background: var(--white);
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .filter-btn.active, .filter-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .user-card {
            background: var(--light-color);
            border-radius: 12px;
            padding: 1.5rem;
            transition: var(--transition);
            position: relative;
        }

        .user-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .user-rank {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
            margin-bottom: 1rem;
        }

        .user-info h4 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .user-info p {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .user-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
        }

        .stat-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .stat-label {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .success-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .success-badge.excellent {
            background: var(--success-color);
            color: white;
        }

        .success-badge.good {
            background: var(--warning-color);
            color: white;
        }

        .success-badge.average {
            background: #6c757d;
            color: white;
        }

        /* Activity Section */
        .activity-container {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .activity-filters {
            display: flex;
            gap: 0.5rem;
        }

        .activity-filter {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            background: var(--white);
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .activity-filter.active, .activity-filter:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .activity-timeline {
            margin-top: 2rem;
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #f0f0f0;
        }

        .activity-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .activity-marker {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-top: 0.5rem;
        }

        .activity-marker.approved {
            background: var(--success-color);
        }

        .activity-marker.rejected {
            background: var(--danger-color);
        }

        .activity-marker.pending {
            background: var(--warning-color);
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .activity-header h4 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .activity-amount {
            font-weight: 600;
            color: var(--primary-color);
        }

        .activity-description {
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .activity-time {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #adb5bd;
            font-size: 0.8rem;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .analytics-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 80px; /* Consistent header spacing on mobile */
            }
            
            .dashboard-wrapper {
                min-height: calc(100vh - 80px);
            }
            
            .dashboard-sidebar {
                transform: translateX(-100%);
                transition: var(--transition);
                height: calc(100vh - 80px);
                top: 80px;
            }
            
            .dashboard-main {
                margin-left: 0;
            }
            
            .dashboard-header {
                padding: 1rem;
            }
            
            .dashboard-title {
                font-size: 1.5rem;
            }
            
            .modern-stats-grid {
                grid-template-columns: 1fr;
            }
            
            .action-cards {
                grid-template-columns: 1fr;
            }
            
            .users-grid {
                grid-template-columns: 1fr;
            }
            
            .header-actions {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .dashboard-content {
                padding: 0 1rem 1rem 1rem;
            }
            
            .mobile-menu-toggle {
                display: block;
                position: fixed;
                top: 100px;
                left: 10px;
                z-index: 1001;
                background: var(--primary-color);
                color: white;
                border: none;
                padding: 10px;
                border-radius: 5px;
                cursor: pointer;
            }
            
            .dashboard-sidebar.mobile-show {
                transform: translateX(0);
            }
        }
    </style>

    <script>
        // Modern Dashboard JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            initializeDashboard();
            setupEventListeners();
            updateTime();
            setInterval(updateTime, 1000);
        });

        function initializeDashboard() {
            // Show overview section by default
            showSection('overview');
            
            // Initialize charts if Chart.js is available
            if (typeof Chart !== 'undefined') {
                initializeCharts();
            } else {
                // Load Chart.js dynamically
                loadChartJS().then(() => {
                    initializeCharts();
                });
            }
        }

        function setupEventListeners() {
            // Navigation links
            document.querySelectorAll('.nav-link[data-section]').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const section = this.getAttribute('data-section');
                    showSection(section);
                    updateActiveNav(this);
                });
            });

            // Chart controls
            document.querySelectorAll('.chart-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const period = this.getAttribute('data-period');
                    if (period) {
                        updateChart(period);
                        updateActiveButton(this, '.chart-btn');
                    }
                });
            });

            // Filter buttons
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const filter = this.getAttribute('data-filter');
                    if (filter) {
                        filterUsers(filter);
                        updateActiveButton(this, '.filter-btn');
                    }
                });
            });

            // Activity filters
            document.querySelectorAll('.activity-filter').forEach(btn => {
                btn.addEventListener('click', function() {
                    const status = this.getAttribute('data-status');
                    if (status) {
                        filterActivity(status);
                        updateActiveButton(this, '.activity-filter');
                    }
                });
            });
        }

        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.dashboard-section').forEach(section => {
                section.classList.remove('active');
            });

            // Show target section
            const targetSection = document.getElementById(sectionId);
            if (targetSection) {
                targetSection.classList.add('active');
            }

            // Update header title
            updateHeaderTitle(sectionId);
        }

        function updateActiveNav(activeLink) {
            // Remove active class from all nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });

            // Add active class to parent nav item
            activeLink.closest('.nav-item').classList.add('active');
        }

        function updateActiveButton(activeBtn, selector) {
            // Remove active class from all buttons of this type
            activeBtn.closest('.section-header, .chart-header').querySelectorAll(selector).forEach(btn => {
                btn.classList.remove('active');
            });

            // Add active class to clicked button
            activeBtn.classList.add('active');
        }

        function updateHeaderTitle(sectionId) {
            const titles = {
                'overview': 'Dashboard Overview',
                'analytics': 'Analytics & Charts',
                'users': 'Top Users',
                'activity': 'Recent Activity'
            };

            const titleElement = document.querySelector('.dashboard-title');
            if (titleElement && titles[sectionId]) {
                titleElement.textContent = titles[sectionId];
            }
        }

        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', {
                hour12: true,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            
            const timeElement = document.getElementById('currentTime');
            if (timeElement) {
                timeElement.textContent = timeString;
            }
        }

        function refreshDashboard() {
            const refreshBtn = document.querySelector('.refresh-btn');
            const icon = refreshBtn.querySelector('i');
            
            // Add spinning animation
            icon.classList.add('fa-spin');
            
            // Simulate refresh (in real app, this would reload data)
            setTimeout(() => {
                icon.classList.remove('fa-spin');
                window.location.reload();
            }, 1000);
        }

        function exportData() {
            // Simulate export functionality
            const exportBtn = event.target.closest('.action-card');
            const originalContent = exportBtn.innerHTML;
            
            exportBtn.innerHTML = `
                <div class="action-icon">
                    <i class="fas fa-spinner fa-spin"></i>
                </div>
                <div class="action-content">
                    <h4>Preparing Export...</h4>
                    <p>Please wait</p>
                </div>
            `;
            
            setTimeout(() => {
                exportBtn.innerHTML = originalContent;
                alert('Export functionality would be implemented here');
            }, 2000);
        }

        function filterUsers(filterType) {
            // In a real application, this would filter the users based on the selected criteria
            console.log('Filtering users by:', filterType);
        }

        function filterActivity(status) {
            const activities = document.querySelectorAll('.activity-item');
            
            activities.forEach(activity => {
                const activityStatus = activity.getAttribute('data-status');
                if (status === 'all' || activityStatus === status) {
                    activity.style.display = 'flex';
                } else {
                    activity.style.display = 'none';
                }
            });
        }

        function updateChart(period) {
            // In a real application, this would update the chart with new data
            console.log('Updating chart for period:', period);
        }

        function loadChartJS() {
            return new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
                script.onload = resolve;
                script.onerror = reject;
                document.head.appendChild(script);
            });
        }

        function toggleMobileMenu() {
            const sidebar = document.querySelector('.dashboard-sidebar');
            sidebar.classList.toggle('mobile-show');
        }

        function initializeCharts() {
            // Status Pie Chart
            const statusCtx = document.getElementById('statusPieChart');
            if (statusCtx) {
                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Approved', 'Pending', 'Rejected'],
                        datasets: [{
                            data: [<?php echo $overall_stats['approved_requests']; ?>, 
                                   <?php echo $overall_stats['pending_requests']; ?>, 
                                   <?php echo $overall_stats['rejected_requests']; ?>],
                            backgroundColor: ['#28a745', '#ffc107', '#dc3545'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }

            // Trends Chart
            const trendsCtx = document.getElementById('trendsChart');
            if (trendsCtx) {
                const dailyData = <?php echo json_encode($daily_stats); ?>;
                const labels = dailyData.map(item => new Date(item.date).toLocaleDateString());
                const approvedData = dailyData.map(item => parseInt(item.approved_requests));
                const totalData = dailyData.map(item => parseInt(item.total_requests));

                new Chart(trendsCtx, {
                    type: 'line',
                    data: {
                        labels: labels.reverse(),
                        datasets: [{
                            label: 'Total Requests',
                            data: totalData.reverse(),
                            borderColor: '#6c63ff',
                            backgroundColor: 'rgba(108, 99, 255, 0.1)',
                            fill: true
                        }, {
                            label: 'Approved',
                            data: approvedData.reverse(),
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top'
                            }
                        }
                    }
                });
            }
        }
    </script>

</body>
</html>
