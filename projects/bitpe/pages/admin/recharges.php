<?php
require_once dirname(__DIR__, 2) . '/core.php';
Security::requireAdmin();

$page_title = 'Recharge Approval';
include '../partials/header.php';

$errors = [];
$success = false;

// Handle approval/rejection actions
if (isset($_POST['action']) && isset($_POST['request_id'])) {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
        Security::logSecurityEvent('CSRF token validation failed on recharge approval');
    } else {
        $request_id = intval($_POST['request_id']);
        $action = $_POST['action'];
        $admin_comment = Security::sanitizeInput($_POST['admin_notes'] ?? '');
        
        if ($action !== 'approve' && $action !== 'reject') {
            $errors[] = 'Invalid action specified.';
        } else {
            try {
                if ($db === null || $conn === null) {
                    $errors[] = 'Database connection error. Please try again later.';
                } else {
                    $conn->begin_transaction();
                    
                    // Get the request details
                    $stmt = $db->prepare("SELECT * FROM recharge_requests WHERE id = ? AND status = 'pending'");
                    $stmt->bind_param("i", $request_id);
                    $stmt->execute();
                    $request = $stmt->get_result()->fetch_assoc();
                    
                    if (!$request) {
                        throw new Exception('Request not found or already processed');
                    }
                    
                    if ($action === 'approve') {
                        // Check admin balance
                        $stmt = $db->prepare("SELECT balance FROM users WHERE username = 'admin'");
                        $stmt->execute();
                        $admin_result = $stmt->get_result()->fetch_assoc();
                        
                        // Check user exists and get current balance
                        $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
                        $stmt->bind_param("s", $request['username']);
                        $stmt->execute();
                        $user_result = $stmt->get_result()->fetch_assoc();
                        
                        if (!$admin_result || !$user_result) {
                            throw new Exception('User data not found');
                        }
                        
                        if ($admin_result['balance'] < $request['amount_btc']) {
                            $errors[] = 'Insufficient admin balance to approve this request.';
                        } else {
                            // Execute the recharge
                            $new_admin_balance = $admin_result['balance'] - $request['amount_btc'];
                            $new_user_balance = $user_result['balance'] + $request['amount_btc'];
                            
                            // Update balances
                            $stmt = $db->prepare("UPDATE users SET balance = ? WHERE username = 'admin'");
                            $stmt->bind_param("d", $new_admin_balance);
                            $stmt->execute();
                            
                            $stmt = $db->prepare("UPDATE users SET balance = ? WHERE username = ?");
                            $stmt->bind_param("ds", $new_user_balance, $request['username']);
                            $stmt->execute();
                            
                            // Record transaction
                            date_default_timezone_set(TIMEZONE);
                            $datetime = date('Y-m-d H:i:s');
                            
                            $stmt = $db->prepare("INSERT INTO `transaction` (sender, receiver, amount, purpose, datetime, transaction_type) VALUES ('admin', ?, ?, 'Recharge Wallet - Admin Approved', ?, 'recharge')");
                            $stmt->bind_param("sds", $request['username'], $request['amount_btc'], $datetime);
                            $stmt->execute();
                        }
                    }
                    
                    if (empty($errors)) {
                        // Update request status
                        $new_status = $action === 'approve' ? 'approved' : 'rejected';
                        $stmt = $db->prepare("UPDATE recharge_requests SET status = ?, admin_notes = ?, processed_by = ?, processed_date = NOW() WHERE id = ?");
                        $stmt->bind_param("sssi", $new_status, $admin_comment, $_SESSION['username'], $request_id);
                        $stmt->execute();
                        
                        // Create notification for user
                        $notification_stmt = $db->prepare("INSERT INTO notifications (username, title, message, type, related_type, related_id) VALUES (?, ?, ?, ?, 'recharge', ?)");
                        
                        if ($action === 'approve') {
                            $notification_title = 'Recharge Request Approved';
                            $notification_message = "Your recharge request for ₹{$request['amount_inr']} has been approved and your wallet has been credited.";
                            $notification_type = 'success';
                        } else {
                            $notification_title = 'Recharge Request Rejected';
                            $notification_message = "Your recharge request for ₹{$request['amount_inr']} has been rejected.";
                            $notification_type = 'error';
                        }
                        
                        if ($admin_comment) {
                            $notification_message .= " " . ($action === 'reject' ? "Reason: " : "Note: ") . $admin_comment;
                        }
                        
                        $notification_stmt->bind_param("ssssi", $request['username'], $notification_title, $notification_message, $notification_type, $request_id);
                        $notification_stmt->execute();
                        
                        // Send email notification
                        require_once dirname(__DIR__, 2) . '/src/Emailer.php';
                        try {
                            $email_sent = sendRechargeEmailNotification($request['username'], $request, $action);
                            if ($email_sent) {
                                error_log("Email notification sent successfully for request ID: $request_id, Status: $action");
                            } else {
                                error_log("Failed to send email notification for request ID: $request_id, Status: $action");
                            }
                        } catch (Exception $e) {
                            error_log("Email notification error for request ID: $request_id - " . $e->getMessage());
                        }
                        
                        $conn->commit();
                        $success = true;
                        
                        Security::logSecurityEvent('Recharge request ' . $action . 'd', 'Request ID: ' . $request_id . ', User: ' . $request['username'] . ', Amount: ' . $request['amount_btc'] . ' BTC');
                    } else {
                        $conn->rollback();
                    }
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log('Recharge approval error: ' . $e->getMessage());
                $errors[] = 'Action failed. Please try again.';
            }
        }
    }
}

// Get all recharge requests
$pending_requests = [];
$processed_requests = [];

if ($db) {
    // Pending requests
    $stmt = $db->prepare("SELECT * FROM recharge_requests WHERE status = 'pending' ORDER BY request_date ASC");
    $stmt->execute();
    $pending_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Recent processed requests
    $stmt = $db->prepare("SELECT * FROM recharge_requests WHERE status IN ('approved', 'rejected') ORDER BY processed_date DESC LIMIT 20");
    $stmt->execute();
    $processed_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<!-- Main Content -->
<main class="main-content">
  <!-- Admin Hero Section -->
  <section class="admin-hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-text">
          <div class="hero-icon">
            <i class="fas fa-user-shield"></i>
          </div>
          <h1 class="hero-title">Recharge Approval Center</h1>
          <p class="hero-subtitle">Review and approve user recharge requests</p>
        </div>
        <div class="hero-actions">
          <a href="admin_dashboard.php" class="dashboard-btn">
            <i class="fas fa-chart-line"></i>
            View Dashboard
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Statistics Section -->
  <section class="admin-stats">
    <div class="container">
      <div class="stats-grid">
        <div class="stat-card pending">
          <div class="stat-icon">
            <i class="fas fa-clock"></i>
          </div>
          <div class="stat-content">
            <h3><?php echo count($pending_requests); ?></h3>
            <p>Pending Requests</p>
          </div>
        </div>
        <div class="stat-card approved">
          <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
          </div>
          <div class="stat-content">
            <h3><?php echo count(array_filter($processed_requests, function($r) { return $r['status'] === 'approved'; })); ?></h3>
            <p>Approved Today</p>
          </div>
        </div>
        <div class="stat-card rejected">
          <div class="stat-icon">
            <i class="fas fa-times-circle"></i>
          </div>
          <div class="stat-content">
            <h3><?php echo count(array_filter($processed_requests, function($r) { return $r['status'] === 'rejected'; })); ?></h3>
            <p>Rejected Today</p>
          </div>
        </div>
        <div class="stat-card total">
          <div class="stat-icon">
            <i class="fas fa-calculator"></i>
          </div>
          <div class="stat-content">
            <h3><?php 
            $total_pending_btc = array_sum(array_column($pending_requests, 'amount_btc'));
            echo number_format($total_pending_btc, 8); 
            ?> BTC</h3>
            <p>Total Pending Value</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php if (!empty($errors)): ?>
    <section class="alerts">
      <div class="container">
        <div class="alert alert-error">
          <i class="fas fa-exclamation-triangle"></i>
          <div class="alert-content">
            <?php foreach ($errors as $error): ?>
              <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($success): ?>
    <section class="alerts">
      <div class="container">
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i>
          <div class="alert-content">
            <p>Request has been processed successfully.</p>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- Pending Requests Section -->
  <section class="pending-requests">
    <div class="container">
      <div class="section-header">
        <h2>Pending Requests</h2>
        <div class="header-actions">
          <div class="bulk-actions" id="bulkActions" style="display: none;">
            <button class="btn btn-success" onclick="bulkApprove()">
              <i class="fas fa-check-double"></i> Approve Selected
            </button>
            <button class="btn btn-danger" onclick="bulkReject()">
              <i class="fas fa-times-circle"></i> Reject Selected
            </button>
          </div>
          <button class="btn btn-secondary" onclick="refreshPage()">
            <i class="fas fa-sync-alt"></i> Refresh
          </button>
        </div>
      </div>
      
      <?php if (!empty($pending_requests)): ?>
      <!-- Search and Filter Controls -->
      <div class="search-filter-controls">
        <div class="search-section">
          <div class="search-input-group">
            <input type="text" id="searchInput" placeholder="Search by username or request ID..." class="search-input">
            <button class="search-btn" onclick="performSearch()">
              <i class="fas fa-search"></i>
            </button>
          </div>
        </div>
        <div class="filter-section">
          <div class="filter-group">
            <label for="amountFilter">Amount Range:</label>
            <select id="amountFilter" onchange="applyFilters()">
              <option value="">All Amounts</option>
              <option value="0-1000">₹0 - ₹1,000</option>
              <option value="1000-5000">₹1,000 - ₹5,000</option>
              <option value="5000-10000">₹5,000 - ₹10,000</option>
              <option value="10000-50000">₹10,000 - ₹50,000</option>
              <option value="50000+">₹50,000+</option>
            </select>
          </div>
          <div class="filter-group">
            <label for="dateFilter">Date Range:</label>
            <select id="dateFilter" onchange="applyFilters()">
              <option value="">All Dates</option>
              <option value="today">Today</option>
              <option value="yesterday">Yesterday</option>
              <option value="week">This Week</option>
              <option value="month">This Month</option>
              <option value="older">Older</option>
            </select>
          </div>
          <button class="filter-reset-btn" onclick="resetFilters()">
            <i class="fas fa-undo"></i> Reset Filters
          </button>
        </div>
      </div>
      
      <div class="bulk-controls">
        <label class="bulk-select-all">
          <input type="checkbox" class="select-all-checkbox" onchange="toggleAllCheckboxes()">
          Select All (<span id="selectedCount">0</span> selected)
        </label>
        <div class="bulk-info">
          <span id="bulkInfo">Select requests to perform bulk actions</span>
          <span id="filterResults" class="filter-results"></span>
        </div>
      </div>
      <?php endif; ?>
      
      <?php if (empty($pending_requests)): ?>
        <div class="no-requests">
          <div class="no-requests-icon">
            <i class="fas fa-inbox"></i>
          </div>
          <h3>No Pending Requests</h3>
          <p>All recharge requests have been processed.</p>
        </div>
      <?php else: ?>
        <div class="requests-table">
          <?php foreach ($pending_requests as $request): ?>
            <div class="request-card" data-request-id="<?php echo $request['id']; ?>">
              <div class="request-checkbox">
                <input type="checkbox" class="request-select" 
                       value="<?php echo $request['id']; ?>" 
                       onchange="updateSelectedCount()">
              </div>
              <div class="request-content">
                <div class="request-header">
                <div class="user-info">
                  <div class="user-avatar">
                    <i class="fas fa-user"></i>
                  </div>
                  <div class="user-details">
                    <h4><?php echo htmlspecialchars($request['username']); ?></h4>
                    <span class="request-time"><?php echo date('M d, Y \a\t g:i A', strtotime($request['request_date'])); ?></span>
                  </div>
                </div>
                <div class="request-amount">
                  <div class="amount-inr">₹<?php echo number_format($request['amount_inr'], 2); ?></div>
                  <div class="amount-btc"><?php echo number_format($request['amount_btc'], 8); ?> BTC</div>
                </div>
              </div>
              
              <div class="request-actions">
                <form method="post" class="action-form" id="form-<?php echo $request['id']; ?>">
                  <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                  <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                  
                  <div class="comment-section">
                    <label for="comment-<?php echo $request['id']; ?>">Admin Comment (Optional):</label>
                    <textarea 
                      name="admin_notes" 
                      id="comment-<?php echo $request['id']; ?>"
                      class="form-control comment-input"
                      placeholder="Add a note for this decision..."
                      rows="2"
                    ></textarea>
                  </div>
                  
                  <div class="action-buttons">
                    <button type="submit" name="action" value="approve" class="btn btn-success" onclick="return confirm('Are you sure you want to approve this recharge request?')">
                      <i class="fas fa-check"></i> Approve
                    </button>
                    <button type="submit" name="action" value="reject" class="btn btn-danger" onclick="return confirm('Are you sure you want to reject this recharge request?')">
                      <i class="fas fa-times"></i> Reject
                    </button>
                  </div>
                </form>
              </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Recent Activity Section -->
  <section class="recent-activity">
    <div class="container">
      <div class="section-header">
        <h2>Recent Activity</h2>
      </div>
      
      <?php if (empty($processed_requests)): ?>
        <div class="no-activity">
          <p>No recent activity to display.</p>
        </div>
      <?php else: ?>
        <div class="activity-list">
          <?php foreach ($processed_requests as $request): ?>
            <div class="activity-item status-<?php echo $request['status']; ?>">
              <div class="activity-icon">
                <i class="fas <?php echo $request['status'] === 'approved' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
              </div>
              <div class="activity-details">
                <div class="activity-main">
                  <span class="activity-action"><?php echo ucfirst($request['status']); ?></span>
                  <span class="activity-user"><?php echo htmlspecialchars($request['username']); ?></span>
                  <span class="activity-amount">₹<?php echo number_format($request['amount_inr'], 2); ?></span>
                </div>
                <div class="activity-meta">
                  <span class="activity-time"><?php echo date('M d, Y \a\t g:i A', strtotime($request['processed_date'])); ?></span>
                  <?php if ($request['admin_notes']): ?>
                    <span class="activity-comment"><?php echo htmlspecialchars($request['admin_notes']); ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<!-- Admin Approval Styles -->
<style>
.admin-hero {
  background: var(--gradient-primary);
  padding: 2rem 0;
  margin-top: -80px;
  padding-top: calc(80px + 2rem);
  color: white;
}

.hero-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  max-width: 1000px;
  margin: 0 auto;
}

.hero-text {
  text-align: center;
  flex: 1;
}

.hero-actions {
  margin-left: 2rem;
}

.hero-icon {
  width: 80px;
  height: 80px;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.5rem;
  font-size: 2rem;
  backdrop-filter: blur(10px);
  border: 2px solid rgba(255, 255, 255, 0.3);
}

.hero-title {
  font-size: 2.5rem;
  font-weight: 800;
  margin-bottom: 0.5rem;
}

.hero-subtitle {
  font-size: 1.1rem;
  opacity: 0.9;
  margin: 0;
}

.dashboard-btn {
  background: rgba(255, 255, 255, 0.2);
  color: white;
  padding: 12px 24px;
  border-radius: 8px;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.dashboard-btn:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
  color: white;
}

.admin-stats {
  padding: 3rem 0;
  background: var(--gray-50);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1.5rem;
}

.stat-card {
  background: white;
  padding: 2rem;
  border-radius: 20px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
  display: flex;
  align-items: center;
  gap: 1.5rem;
  transition: all 0.3s ease;
  border-left: 4px solid var(--gray-300);
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
}

.stat-card.pending {
  border-left-color: #FF9800;
}

.stat-card.approved {
  border-left-color: #4CAF50;
}

.stat-card.rejected {
  border-left-color: #f44336;
}

.stat-card.total {
  border-left-color: var(--primary-color);
}

.stat-icon {
  width: 60px;
  height: 60px;
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  flex-shrink: 0;
}

.stat-card.pending .stat-icon {
  background: rgba(255, 152, 0, 0.1);
  color: #FF9800;
}

.stat-card.approved .stat-icon {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.stat-card.rejected .stat-icon {
  background: rgba(244, 67, 54, 0.1);
  color: #f44336;
}

.stat-card.total .stat-icon {
  background: rgba(26, 54, 93, 0.1);
  color: var(--primary-color);
}

.stat-content h3 {
  font-size: 1.8rem;
  font-weight: 700;
  margin: 0 0 0.25rem 0;
  color: var(--gray-800);
}

.stat-content p {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin: 0;
}

.alerts {
  padding: 1rem 0;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.bulk-actions {
  display: flex;
  gap: 0.5rem;
}

/* Search and Filter Styles */
.search-filter-controls {
  background: #ffffff;
  border: 2px solid #e9ecef;
  border-radius: 12px;
  padding: 1.5rem;
  margin-bottom: 1.5rem;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.search-section {
  margin-bottom: 1.5rem;
}

.search-input-group {
  display: flex;
  max-width: 400px;
  gap: 0.5rem;
}

.search-input {
  flex: 1;
  padding: 0.75rem 1rem;
  border: 2px solid #dee2e6;
  border-radius: 8px;
  font-size: 1rem;
  transition: border-color 0.3s;
}

.search-input:focus {
  outline: none;
  border-color: var(--primary-color);
}

.search-btn {
  padding: 0.75rem 1rem;
  background: var(--primary-color);
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  transition: background-color 0.3s;
}

.search-btn:hover {
  background: var(--primary-dark);
}

.filter-section {
  display: flex;
  gap: 1.5rem;
  align-items: flex-end;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.filter-group label {
  font-weight: 600;
  color: var(--gray-700);
  font-size: 0.9rem;
}

.filter-group select {
  padding: 0.75rem;
  border: 2px solid #dee2e6;
  border-radius: 8px;
  font-size: 0.9rem;
  background: white;
  min-width: 150px;
  cursor: pointer;
}

.filter-group select:focus {
  outline: none;
  border-color: var(--primary-color);
}

.filter-reset-btn {
  padding: 0.75rem 1rem;
  background: #6c757d;
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  transition: background-color 0.3s;
}

.filter-reset-btn:hover {
  background: #5a6268;
}

.filter-results {
  margin-left: 1rem;
  font-style: italic;
  color: #28a745;
  font-weight: 600;
}

.bulk-controls {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #f8f9fa;
  padding: 1rem 1.5rem;
  border-radius: 12px;
  margin-bottom: 2rem;
  border: 2px solid #e9ecef;
}

.bulk-select-all {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  color: var(--primary-color);
  cursor: pointer;
}

.bulk-select-all input[type="checkbox"] {
  width: 18px;
  height: 18px;
  accent-color: var(--primary-color);
}

.bulk-info {
  font-size: 0.9rem;
  color: #666;
}

.section-header h2 {
  font-size: 1.8rem;
  font-weight: 700;
  margin: 0;
  color: var(--gray-800);
}

.header-actions {
  display: flex;
  gap: 1rem;
}

.pending-requests {
  padding: 3rem 0;
  background: white;
}

.no-requests {
  text-align: center;
  padding: 4rem 2rem;
  background: var(--gray-50);
  border-radius: 20px;
}

.no-requests-icon {
  width: 100px;
  height: 100px;
  background: var(--gray-200);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3rem;
  color: var(--gray-400);
  margin: 0 auto 2rem;
}

.no-requests h3 {
  font-size: 1.5rem;
  font-weight: 600;
  margin-bottom: 0.5rem;
  color: var(--gray-700);
}

.no-requests p {
  color: var(--gray-500);
  margin: 0;
}

.requests-table {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.request-card {
  background: white;
  border: 2px solid var(--gray-200);
  border-radius: 20px;
  padding: 2rem;
  transition: all 0.3s ease;
  position: relative;
  display: flex;
  gap: 1rem;
}

.request-checkbox {
  position: absolute;
  top: 1.5rem;
  left: 1.5rem;
  z-index: 10;
}

.request-checkbox input[type="checkbox"] {
  width: 20px;
  height: 20px;
  accent-color: var(--primary-color);
  cursor: pointer;
}

.request-card.selected {
  border-color: var(--primary-color);
  background: rgba(26, 54, 93, 0.02);
}

.request-content {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.request-card:hover {
  border-color: var(--accent-color);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.request-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.user-avatar {
  width: 50px;
  height: 50px;
  background: var(--gradient-accent);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 1.2rem;
}

.user-details h4 {
  font-size: 1.2rem;
  font-weight: 700;
  margin: 0 0 0.25rem 0;
  color: var(--gray-800);
}

.request-time {
  font-size: 0.85rem;
  color: var(--gray-500);
}

.request-amount {
  text-align: right;
}

.amount-inr {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--primary-color);
  margin-bottom: 0.25rem;
}

.amount-btc {
  font-size: 0.9rem;
  color: var(--gray-600);
}

.request-actions {
  border-top: 1px solid var(--gray-200);
  padding-top: 1.5rem;
}

.comment-section {
  margin-bottom: 1.5rem;
}

.comment-section label {
  display: block;
  font-weight: 600;
  color: var(--gray-700);
  margin-bottom: 0.5rem;
}

.comment-input {
  width: 100%;
  min-height: 60px;
  resize: vertical;
}

.action-buttons {
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
}

.action-buttons .btn {
  padding: 0.75rem 2rem;
  font-weight: 600;
  border-radius: 10px;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.recent-activity {
  padding: 3rem 0;
  background: var(--gray-50);
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.activity-item {
  background: white;
  padding: 1.5rem;
  border-radius: 15px;
  border-left: 4px solid var(--gray-300);
  display: flex;
  align-items: center;
  gap: 1rem;
}

.activity-item.status-approved {
  border-left-color: #4CAF50;
}

.activity-item.status-rejected {
  border-left-color: #f44336;
}

.activity-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  flex-shrink: 0;
}

.activity-item.status-approved .activity-icon {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.activity-item.status-rejected .activity-icon {
  background: rgba(244, 67, 54, 0.1);
  color: #f44336;
}

.activity-details {
  flex: 1;
}

.activity-main {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 0.25rem;
}

.activity-action {
  font-weight: 700;
  color: var(--gray-800);
}

.activity-user {
  font-weight: 600;
  color: var(--primary-color);
}

.activity-amount {
  font-weight: 600;
  color: var(--accent-color);
}

.activity-meta {
  font-size: 0.85rem;
  color: var(--gray-500);
}

.activity-comment {
  font-style: italic;
  margin-left: 1rem;
}

/* Responsive Design */
@media (max-width: 1200px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .hero-content {
    flex-direction: column;
    text-align: center;
    gap: 1.5rem;
  }
  
  .hero-actions {
    margin-left: 0;
  }

  .hero-title {
    font-size: 2rem;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .section-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .request-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .request-amount {
    text-align: left;
  }
  
  .action-buttons {
    flex-direction: column;
  }
  
  .activity-main {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.25rem;
  }
  
  /* Mobile responsive for search and filters */
  .search-filter-controls {
    padding: 1rem;
  }
  
  .search-input-group {
    max-width: 100%;
  }
  
  .filter-section {
    flex-direction: column;
    gap: 1rem;
    align-items: stretch;
  }
  
  .filter-group {
    width: 100%;
  }
  
  .filter-group select {
    min-width: 100%;
  }
  
  .filter-reset-btn {
    align-self: center;
    width: fit-content;
  }
  
  .bulk-controls {
    flex-direction: column;
    gap: 1rem;
    text-align: center;
  }
  
  .bulk-info {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
}
</style>

<script>
function refreshPage() {
  window.location.reload();
}

// Auto-refresh every 5 minutes
setInterval(refreshPage, 300000);

// Bulk operations functions
function toggleAllCheckboxes() {
  const selectAllCheckbox = document.querySelector('.select-all-checkbox');
  const requestCheckboxes = document.querySelectorAll('.request-select');
  
  requestCheckboxes.forEach(checkbox => {
    checkbox.checked = selectAllCheckbox.checked;
  });
  
  updateSelectedCount();
}

function updateSelectedCount() {
  const selectedCheckboxes = document.querySelectorAll('.request-select:checked');
  const selectedCount = selectedCheckboxes.length;
  const bulkActions = document.getElementById('bulkActions');
  const selectedCountSpan = document.getElementById('selectedCount');
  
  if (selectedCount > 0) {
    bulkActions.style.display = 'flex';
    selectedCountSpan.textContent = selectedCount;
  } else {
    bulkActions.style.display = 'none';
  }
  
  // Update select all checkbox state
  const selectAllCheckbox = document.querySelector('.select-all-checkbox');
  const totalCheckboxes = document.querySelectorAll('.request-select').length;
  
  if (selectedCount === 0) {
    selectAllCheckbox.indeterminate = false;
    selectAllCheckbox.checked = false;
  } else if (selectedCount === totalCheckboxes) {
    selectAllCheckbox.indeterminate = false;
    selectAllCheckbox.checked = true;
  } else {
    selectAllCheckbox.indeterminate = true;
  }
}

function bulkApprove() {
  const selectedCheckboxes = document.querySelectorAll('.request-select:checked');
  const selectedIds = Array.from(selectedCheckboxes).map(cb => cb.value);
  
  if (selectedIds.length === 0) {
    alert('Please select at least one request to approve.');
    return;
  }
  
  const adminNotes = prompt(`Enter admin notes for the ${selectedIds.length} selected requests (optional):`);
  if (adminNotes === null) return; // User cancelled
  
  if (!confirm(`Are you sure you want to approve ${selectedIds.length} selected requests?`)) {
    return;
  }
  
  // Show loading state
  const approveBtn = document.querySelector('.bulk-actions .btn-success');
  const originalText = approveBtn.innerHTML;
  approveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Approving...';
  approveBtn.disabled = true;
  
  // Make API request
  fetch('../../php/api/recharge_requests.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      action: 'bulk_approve',
      csrf_token: '<?php echo $_SESSION['csrf_token'] ?? ''; ?>',
      request_ids: selectedIds,
      admin_notes: adminNotes || 'Bulk approved by admin'
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert(`Successfully approved ${data.processed} requests.`);
      window.location.reload();
    } else {
      alert('Error: ' + data.error);
      approveBtn.innerHTML = originalText;
      approveBtn.disabled = false;
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('An error occurred while processing the requests.');
    approveBtn.innerHTML = originalText;
    approveBtn.disabled = false;
  });
}

function bulkReject() {
  const selectedCheckboxes = document.querySelectorAll('.request-select:checked');
  const selectedIds = Array.from(selectedCheckboxes).map(cb => cb.value);
  
  if (selectedIds.length === 0) {
    alert('Please select at least one request to reject.');
    return;
  }
  
  const adminNotes = prompt(`Enter rejection reason for the ${selectedIds.length} selected requests:`);
  if (adminNotes === null) return; // User cancelled
  
  if (!adminNotes.trim()) {
    alert('Rejection reason is required.');
    return;
  }
  
  if (!confirm(`Are you sure you want to reject ${selectedIds.length} selected requests?`)) {
    return;
  }
  
  // Show loading state
  const rejectBtn = document.querySelector('.bulk-actions .btn-danger');
  const originalText = rejectBtn.innerHTML;
  rejectBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Rejecting...';
  rejectBtn.disabled = true;
  
  // Make API request
  fetch('../../php/api/recharge_requests.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      action: 'bulk_reject',
      csrf_token: '<?php echo $_SESSION['csrf_token'] ?? ''; ?>',
      request_ids: selectedIds,
      admin_notes: adminNotes
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert(`Successfully rejected ${data.processed} requests.`);
      window.location.reload();
    } else {
      alert('Error: ' + data.error);
      rejectBtn.innerHTML = originalText;
      rejectBtn.disabled = false;
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('An error occurred while processing the requests.');
    rejectBtn.innerHTML = originalText;
    rejectBtn.disabled = false;
  });
}

// Search and Filter Functions
function performSearch() {
  const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
  
  if (searchTerm === '') {
    applyFilters(); // Just apply current filters if search is empty
    return;
  }
  
  filterAndShowResults(searchTerm, getCurrentFilters());
}

function applyFilters() {
  const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
  const filters = getCurrentFilters();
  
  filterAndShowResults(searchTerm, filters);
}

function getCurrentFilters() {
  return {
    amount: document.getElementById('amountFilter').value,
    date: document.getElementById('dateFilter').value
  };
}

function filterAndShowResults(searchTerm, filters) {
  const requestCards = document.querySelectorAll('.request-card');
  let visibleCount = 0;
  let totalCount = requestCards.length;
  
  requestCards.forEach(card => {
    let isVisible = true;
    
    // Search filter
    if (searchTerm) {
      const username = card.querySelector('.user-details h4').textContent.toLowerCase();
      const requestId = card.getAttribute('data-request-id').toLowerCase();
      
      if (!username.includes(searchTerm) && !requestId.includes(searchTerm)) {
        isVisible = false;
      }
    }
    
    // Amount filter
    if (isVisible && filters.amount) {
      const amountText = card.querySelector('.request-amount h4').textContent;
      const amount = parseFloat(amountText.replace(/[₹,]/g, ''));
      
      if (filters.amount === '0-1000' && (amount < 0 || amount > 1000)) {
        isVisible = false;
      } else if (filters.amount === '1000-5000' && (amount < 1000 || amount > 5000)) {
        isVisible = false;
      } else if (filters.amount === '5000-10000' && (amount < 5000 || amount > 10000)) {
        isVisible = false;
      } else if (filters.amount === '10000-50000' && (amount < 10000 || amount > 50000)) {
        isVisible = false;
      } else if (filters.amount === '50000+' && amount < 50000) {
        isVisible = false;
      }
    }
    
    // Date filter
    if (isVisible && filters.date) {
      const dateText = card.querySelector('.request-date').textContent;
      const requestDate = new Date(dateText);
      const now = new Date();
      const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      const yesterday = new Date(today.getTime() - 24 * 60 * 60 * 1000);
      const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
      const monthAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);
      
      if (filters.date === 'today' && requestDate < today) {
        isVisible = false;
      } else if (filters.date === 'yesterday' && (requestDate < yesterday || requestDate >= today)) {
        isVisible = false;
      } else if (filters.date === 'week' && requestDate < weekAgo) {
        isVisible = false;
      } else if (filters.date === 'month' && requestDate < monthAgo) {
        isVisible = false;
      } else if (filters.date === 'older' && requestDate >= monthAgo) {
        isVisible = false;
      }
    }
    
    // Show/hide card
    if (isVisible) {
      card.style.display = 'block';
      visibleCount++;
    } else {
      card.style.display = 'none';
      // Uncheck hidden cards
      const checkbox = card.querySelector('.request-select');
      if (checkbox) checkbox.checked = false;
    }
  });
  
  // Update filter results display
  const filterResults = document.getElementById('filterResults');
  if (visibleCount < totalCount) {
    filterResults.textContent = `Showing ${visibleCount} of ${totalCount} requests`;
  } else {
    filterResults.textContent = '';
  }
  
  // Update selected count
  updateSelectedCount();
}

function resetFilters() {
  // Reset form controls
  document.getElementById('searchInput').value = '';
  document.getElementById('amountFilter').value = '';
  document.getElementById('dateFilter').value = '';
  
  // Show all cards
  const requestCards = document.querySelectorAll('.request-card');
  requestCards.forEach(card => {
    card.style.display = 'block';
  });
  
  // Clear filter results
  document.getElementById('filterResults').textContent = '';
  
  // Update selected count
  updateSelectedCount();
}

// Add Enter key support for search
document.addEventListener('DOMContentLoaded', function() {
  const searchInput = document.getElementById('searchInput');
  if (searchInput) {
    searchInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        performSearch();
      }
    });
  }
});

// Form submission confirmation
document.querySelectorAll('.action-form').forEach(form => {
  form.addEventListener('submit', function(e) {
    const action = e.submitter.value;
    const username = this.closest('.request-card').querySelector('.user-details h4').textContent;
    
    if (!confirm(`Are you sure you want to ${action} the recharge request for ${username}?`)) {
      e.preventDefault();
    }
  });
});
</script>

<?php include '../partials/footer.php'; ?>
</body>
</html>