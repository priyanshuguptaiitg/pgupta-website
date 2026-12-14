<?php
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();
$page_title = 'Dashboard';
include 'partials/header.php';
?>

<!-- Main Dashboard Content -->
<main class="main-content">
  <!-- Welcome Banner -->
  <section class="welcome-banner">
    <div class="container">
      <div class="welcome-content">
        <div class="welcome-text">
          <h1 class="welcome-title">
            Welcome back, <span class="username-highlight"><?php echo htmlspecialchars($_SESSION['username']); ?></span>!
          </h1>
          <p class="welcome-subtitle">Manage your Bitcoin portfolio with confidence</p>
          <div class="welcome-time">
            <i class="fas fa-clock"></i>
            <span id="current-time"></span>
          </div>
        </div>
        <div class="welcome-illustration">
          <div class="crypto-animation">
            <i class="fab fa-bitcoin bitcoin-icon"></i>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- Dashboard Stats -->
  <section class="dashboard-stats">
    <div class="container">
      <div class="stats-grid">
        <?php
        // Helper function to format BTC amounts appropriately
        function formatBTC($amount) {
          if ($amount == 0) return '0.00000000';
          if ($amount >= 1000000) {
            return number_format($amount / 1000000, 2) . 'M';
          } elseif ($amount >= 1000) {
            return number_format($amount / 1000, 3) . 'K';
          } elseif ($amount >= 1) {
            return number_format($amount, 4);
          } else {
            return number_format($amount, 8);
          }
        }
        
        // Helper function to format INR amounts appropriately
        function formatINRAmount($amount) {
          if ($amount == 0) return '₹0.00';
          if ($amount >= 10000000000000) { // 10 trillion+
            return '₹' . number_format($amount / 1000000000000, 1) . 'T';
          } elseif ($amount >= 10000000000) { // 10 billion+
            return '₹' . number_format($amount / 1000000000, 1) . 'B';
          } elseif ($amount >= 10000000) { // 10 million+
            return '₹' . number_format($amount / 1000000, 1) . 'M';
          } elseif ($amount >= 100000) { // 1 lakh+
            return '₹' . number_format($amount / 100000, 1) . 'L';
          } else {
            return '₹' . number_format($amount, 2);
          }
        }
        
        // Get user balance and recent transaction data
        $user_balance = 0;
        $total_received = 0;
        $total_sent = 0;
        $transaction_count = 0;
        
        if ($db && isset($_SESSION['username'])) {
          // Get current balance
          $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
          $stmt->bind_param("s", $_SESSION['username']);
          $stmt->execute();
          $result = $stmt->get_result()->fetch_assoc();
          $user_balance = $result ? $result['balance'] : 0;
          
          // Get transaction stats
          $stmt = $db->prepare("SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN receiver = ? THEN amount ELSE 0 END) as total_received,
            SUM(CASE WHEN sender = ? THEN amount ELSE 0 END) as total_sent
            FROM `transaction` WHERE sender = ? OR receiver = ?");
          $stmt->bind_param("ssss", $_SESSION['username'], $_SESSION['username'], $_SESSION['username'], $_SESSION['username']);
          $stmt->execute();
          $result = $stmt->get_result()->fetch_assoc();
          
          if ($result) {
            $transaction_count = $result['total_transactions'];
            $total_received = $result['total_received'];
            $total_sent = $result['total_sent'];
          }
        }
        
        // Get user's recharge requests data
        if ($db) {
          $stmt = $db->prepare("SELECT id, amount_inr, amount_btc, request_date, status, admin_notes, processed_date 
                                FROM recharge_requests 
                                WHERE username = ? 
                                ORDER BY request_date DESC 
                                LIMIT 5");
          $stmt->bind_param("s", $_SESSION['username']);
          $stmt->execute();
          $recharge_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
          
          // Get recharge request statistics
          $stmt = $db->prepare("SELECT 
                                COUNT(*) as total_requests,
                                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
                                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_requests,
                                COALESCE(SUM(CASE WHEN status = 'approved' THEN amount_inr END), 0) as total_approved_inr
                                FROM recharge_requests WHERE username = ?");
          $stmt->bind_param("s", $_SESSION['username']);
          $stmt->execute();
          $recharge_stats = $stmt->get_result()->fetch_assoc();
        } else {
          $recharge_requests = [];
          $recharge_stats = ['total_requests' => 0, 'pending_requests' => 0, 'approved_requests' => 0, 'rejected_requests' => 0, 'total_approved_inr' => 0];
        }
        ?>
        
        <!-- Balance Overview -->
        <div class="balance-overview">
          <div class="balance-main">
            <div class="balance-header">
              <h2 class="balance-title">Current Balance</h2>
              <div class="balance-trend positive">
                <i class="fas fa-trending-up"></i>
                <span>+2.4%</span>
              </div>
            </div>
            
            <div class="balance-amounts">
              <div class="primary-balance">
                <span class="btc-value"><?php echo formatBTC($user_balance); ?> BTC</span>
              </div>
              <div class="secondary-balance">
                <span class="inr-equivalent">≈ <?php echo isset($user_balance) ? formatINRAmount(CryptoAPI::BTCtoINR($user_balance)) : '₹0.00'; ?></span>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Transaction Statistics -->
        <div class="transaction-stats">
          <div class="stats-header">
            <h3 class="stats-title">Transaction Overview</h3>
            <a href="transactions.php" class="stats-link">
              <span>View Details</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          </div>
          
          <div class="stats-grid">
            <div class="stat-item">
              <div class="stat-info">
                <div class="stat-icon total">
                  <i class="fas fa-exchange-alt"></i>
                </div>
                <div class="stat-content">
                  <div class="stat-label">Total Transactions</div>
                  <div class="stat-description">All time activity</div>
                </div>
              </div>
              <div class="stat-value"><?php echo number_format($transaction_count); ?></div>
            </div>
            
            <div class="stat-item">
              <div class="stat-info">
                <div class="stat-icon received">
                  <i class="fas fa-arrow-down"></i>
                </div>
                <div class="stat-content">
                  <div class="stat-label">Total Received</div>
                  <div class="stat-description">Incoming transfers</div>
                </div>
              </div>
              <div class="stat-value received-value"><?php echo formatBTC($total_received); ?> BTC</div>
            </div>
            
            <div class="stat-item">
              <div class="stat-info">
                <div class="stat-icon sent">
                  <i class="fas fa-arrow-up"></i>
                </div>
                <div class="stat-content">
                  <div class="stat-label">Total Sent</div>
                  <div class="stat-description">Outgoing transfers</div>
                </div>
              </div>
              <div class="stat-value sent-value"><?php echo formatBTC($total_sent); ?> BTC</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Recharge Requests Status -->
  <section class="recharge-status-section">
    <div class="container">
      <div class="recharge-status-header">
        <h2 class="section-title">
          <i class="fas fa-wallet"></i>
          Recharge Requests
        </h2>
        <a href="recharge.php" class="new-request-btn">
          <i class="fas fa-plus"></i>
          New Request
        </a>
      </div>
      
      <!-- Recharge Statistics -->
      <div class="recharge-stats-grid">
        <div class="recharge-stat-card">
          <div class="stat-icon pending">
            <i class="fas fa-clock"></i>
          </div>
          <div class="stat-content">
            <div class="stat-number"><?php echo $recharge_stats['pending_requests']; ?></div>
            <div class="stat-label">Pending</div>
          </div>
        </div>
        <div class="recharge-stat-card">
          <div class="stat-icon approved">
            <i class="fas fa-check-circle"></i>
          </div>
          <div class="stat-content">
            <div class="stat-number"><?php echo $recharge_stats['approved_requests']; ?></div>
            <div class="stat-label">Approved</div>
          </div>
        </div>
        <div class="recharge-stat-card">
          <div class="stat-icon rejected">
            <i class="fas fa-times-circle"></i>
          </div>
          <div class="stat-content">
            <div class="stat-number"><?php echo $recharge_stats['rejected_requests']; ?></div>
            <div class="stat-label">Rejected</div>
          </div>
        </div>
        <div class="recharge-stat-card">
          <div class="stat-icon total">
            <i class="fas fa-rupee-sign"></i>
          </div>
          <div class="stat-content">
            <div class="stat-number">₹<?php echo number_format($recharge_stats['total_approved_inr']); ?></div>
            <div class="stat-label">Total Approved</div>
          </div>
        </div>
      </div>
      
      <!-- Recent Recharge Requests -->
      <div class="recharge-requests-table">
        <h3 class="table-title">Recent Requests</h3>
        
        <?php if (!empty($recharge_requests)): ?>
          <div class="requests-table">
            <div class="table-header">
              <div class="col-id">ID</div>
              <div class="col-amount">Amount</div>
              <div class="col-date">Date</div>
              <div class="col-status">Status</div>
              <div class="col-actions">Actions</div>
            </div>
            
            <?php foreach ($recharge_requests as $request): ?>
              <div class="table-row">
                <div class="col-id">
                  <span class="request-id">#<?php echo $request['id']; ?></span>
                </div>
                <div class="col-amount">
                  <div class="amount-display">
                    <span class="amount-inr">₹<?php echo number_format($request['amount_inr']); ?></span>
                    <span class="amount-btc"><?php echo number_format($request['amount_btc'], 8); ?> BTC</span>
                  </div>
                </div>
                <div class="col-date">
                  <span class="date-display"><?php echo date('M j, Y', strtotime($request['request_date'])); ?></span>
                  <span class="time-display"><?php echo date('g:i A', strtotime($request['request_date'])); ?></span>
                </div>
                <div class="col-status">
                  <span class="status-badge status-<?php echo $request['status']; ?>">
                    <?php
                    $status_icons = [
                      'pending' => 'fa-clock',
                      'approved' => 'fa-check-circle',
                      'rejected' => 'fa-times-circle',
                      'cancelled' => 'fa-ban'
                    ];
                    ?>
                    <i class="fas <?php echo $status_icons[$request['status']] ?? 'fa-question'; ?>"></i>
                    <?php echo ucfirst($request['status']); ?>
                  </span>
                </div>
                <div class="col-actions">
                  <?php if ($request['status'] === 'pending'): ?>
                    <button class="action-btn cancel-btn" onclick="cancelRequest(<?php echo $request['id']; ?>)" title="Cancel Request">
                      <i class="fas fa-times"></i>
                    </button>
                  <?php endif; ?>
                  <button class="action-btn details-btn" onclick="showRequestDetails(<?php echo htmlspecialchars(json_encode($request)); ?>)" title="View Details">
                    <i class="fas fa-eye"></i>
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="no-requests">
            <div class="no-requests-icon">
              <i class="fas fa-inbox"></i>
            </div>
            <h4>No Recharge Requests Yet</h4>
            <p>You haven't submitted any recharge requests. Start by creating your first request.</p>
            <a href="recharge.php" class="get-started-btn">
              <i class="fas fa-plus"></i>
              Create First Request
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Quick Actions -->
  <section class="quick-actions">
    <div class="container">
      <h2 class="section-title">Quick Actions</h2>
      <div class="actions-grid">
        <a href="recharge.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-plus-circle"></i>
          </div>
          <div class="action-content">
            <h3>Recharge Wallet</h3>
            <p>Add Bitcoin to your account instantly</p>
          </div>
          <div class="action-arrow">
            <i class="fas fa-chevron-right"></i>
          </div>
        </a>
        
        <a href="transfer.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-paper-plane"></i>
          </div>
          <div class="action-content">
            <h3>Send Bitcoin</h3>
            <p>Transfer Bitcoin to other users</p>
          </div>
          <div class="action-arrow">
            <i class="fas fa-chevron-right"></i>
          </div>
        </a>
        
        <a href="market.php" class="action-card">
          <div class="action-icon">
            <i class="fab fa-bitcoin"></i>
          </div>
          <div class="action-content">
            <h3>Trading</h3>
            <p>Buy and sell cryptocurrency</p>
          </div>
          <div class="action-arrow">
            <i class="fas fa-chevron-right"></i>
          </div>
        </a>
        
        <a href="shop.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-shopping-cart"></i>
          </div>
          <div class="action-content">
            <h3>Shopping</h3>
            <p>Purchase items with Bitcoin</p>
          </div>
          <div class="action-arrow">
            <i class="fas fa-chevron-right"></i>
          </div>
        </a>
        
        <a href="transactions.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-history"></i>
          </div>
          <div class="action-content">
            <h3>Transaction History</h3>
            <p>View your complete activity</p>
          </div>
          <div class="action-arrow">
            <i class="fas fa-chevron-right"></i>
          </div>
        </a>
        
        <a href="about.php" class="action-card">
          <div class="action-icon">
            <i class="fas fa-info-circle"></i>
          </div>
          <div class="action-content">
            <h3>About BitPe</h3>
            <p>Learn more about our platform</p>
          </div>
          <div class="action-arrow">
            <i class="fas fa-chevron-right"></i>
          </div>
        </a>
      </div>
    </div>
  </section>

  <!-- Recent Activity -->
  <section class="recent-activity">
    <div class="container">
      <div class="activity-header">
        <h2 class="section-title">Recent Activity</h2>
        <a href="transactions.php" class="view-all-btn">View All <i class="fas fa-arrow-right"></i></a>
      </div>
      
      <div class="activity-list">
        <?php
        if ($db && isset($_SESSION['username'])) {
          $stmt = $db->prepare("SELECT * FROM `transaction` WHERE sender = ? OR receiver = ? ORDER BY datetime DESC LIMIT 5");
          $stmt->bind_param("ss", $_SESSION['username'], $_SESSION['username']);
          $stmt->execute();
          $recent_transactions = $stmt->get_result();
          
          if ($recent_transactions->num_rows > 0) {
            while ($transaction = $recent_transactions->fetch_assoc()) {
              $is_received = $transaction['receiver'] == $_SESSION['username'];
              $other_party = $is_received ? $transaction['sender'] : $transaction['receiver'];
              ?>
              <div class="activity-item">
                <div class="activity-icon <?php echo $is_received ? 'received' : 'sent'; ?>">
                  <i class="fas <?php echo $is_received ? 'fa-arrow-down' : 'fa-arrow-up'; ?>"></i>
                </div>
                <div class="activity-details">
                  <h4><?php echo $is_received ? 'Received from' : 'Sent to'; ?> <?php echo htmlspecialchars($other_party); ?></h4>
                  <p class="activity-purpose"><?php echo htmlspecialchars($transaction['purpose']); ?></p>
                  <span class="activity-time"><?php echo date('M d, Y \a\t g:i A', strtotime($transaction['datetime'])); ?></span>
                </div>
                <div class="activity-amount <?php echo $is_received ? 'positive' : 'negative'; ?>">
                  <span class="amount-sign"><?php echo $is_received ? '+' : '-'; ?></span>
                  <span class="amount-value"><?php echo number_format($transaction['amount'], 6); ?> BTC</span>
                </div>
              </div>
              <?php
            }
          } else {
            ?>
            <div class="no-activity">
              <div class="no-activity-icon">
                <i class="fas fa-inbox"></i>
              </div>
              <h3>No Recent Activity</h3>
              <p>Your recent transactions will appear here</p>
              <a href="recharge.php" class="btn btn-primary">Make Your First Transaction</a>
            </div>
            <?php
          }
        }
        ?>
      </div>
    </div>
  </section>
</main>
<!-- Dashboard Styles -->
<style>
.welcome-banner {
  background: var(--gradient-primary);
  padding: 2rem 0;
  margin-top: -80px;
  padding-top: calc(80px + 2rem);
  color: white;
  overflow: hidden;
  position: relative;
}

.welcome-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 200px;
}

.welcome-text {
  flex: 1;
  max-width: 600px;
}

.welcome-title {
  font-size: 2.5rem;
  font-weight: 800;
  margin-bottom: 1rem;
  line-height: 1.2;
}

.username-highlight {
  color: var(--accent-color);
  text-shadow: 0 0 20px rgba(247, 147, 26, 0.3);
}

.welcome-subtitle {
  font-size: 1.2rem;
  opacity: 0.9;
  margin-bottom: 1.5rem;
}

.welcome-time {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.95rem;
  opacity: 0.8;
}

.welcome-illustration {
  flex-shrink: 0;
  margin-left: 2rem;
}

.crypto-animation {
  width: 120px;
  height: 120px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  backdrop-filter: blur(10px);
  border: 3px solid rgba(255, 255, 255, 0.2);
  animation: float 3s ease-in-out infinite;
}

.bitcoin-icon {
  font-size: 3rem;
  color: var(--accent-color);
  animation: rotate 10s linear infinite;
}

.dashboard-stats {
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
  flex-direction: column;
  gap: 1.5rem;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: var(--gradient-accent);
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
}

.balance-card {
  background: var(--gradient-primary);
  color: white;
  flex-direction: column;
  gap: 1.5rem;
}

.balance-card::before {
  background: var(--accent-color);
}

.balance-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
}

.balance-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex: 1;
  margin-left: 1rem;
}

.balance-amounts {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  width: 100%;
}

.primary-amount {
  text-align: left;
}

.secondary-amount {
  text-align: left;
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

.balance-card .stat-icon {
  background: rgba(255, 255, 255, 0.2);
  color: white;
}

.stat-card:not(.balance-card) .stat-icon {
  background: rgba(26, 54, 93, 0.1);
  color: var(--primary-color);
}

.stat-icon.success {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.stat-icon.warning {
  background: rgba(255, 193, 7, 0.1);
  color: #FFC107;
}

.stat-content {
  flex: 1;
}

.card-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  width: 100%;
}

.card-content {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.stat-value {
  font-size: 1.8rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  line-height: 1.2;
  word-break: break-word;
  overflow-wrap: break-word;
  max-width: 100%;
}

.btc-value {
  font-size: 1.6rem;
  word-break: break-word;
  overflow-wrap: break-word;
}

.inr-equivalent {
  font-size: 0.8rem;
  opacity: 0.7;
  word-break: break-word;
  overflow-wrap: break-word;
  display: block;
  max-width: 100%;
}

.stat-label {
  font-size: 0.9rem;
  margin: 0 0 0.25rem 0;
  opacity: 0.8;
}

.balance-card .stat-label {
  color: rgba(255, 255, 255, 0.9);
}

.stat-sub,
.inr-equivalent {
  font-size: 0.8rem;
  opacity: 0.7;
}

.balance-card .inr-equivalent {
  color: rgba(255, 255, 255, 0.8);
  font-weight: 500;
}

.stat-trend {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.8rem;
  font-weight: 600;
  padding: 0.25rem 0.5rem;
  border-radius: 6px;
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.quick-actions {
  padding: 3rem 0;
}

.section-title {
  font-size: 1.8rem;
  font-weight: 700;
  margin-bottom: 2rem;
  color: var(--gray-800);
}

.actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 1.5rem;
}

.action-card {
  background: white;
  padding: 2rem;
  border-radius: 16px;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
  display: flex;
  align-items: center;
  gap: 1.5rem;
  text-decoration: none;
  color: inherit;
  transition: all 0.3s ease;
  border: 2px solid transparent;
}

.action-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
  border-color: var(--accent-color);
  text-decoration: none;
  color: inherit;
}

.action-icon {
  width: 60px;
  height: 60px;
  background: var(--gradient-accent);
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  flex-shrink: 0;
  box-shadow: 0 8px 25px rgba(247, 147, 26, 0.3);
}

.action-content {
  flex: 1;
}

.action-content h3 {
  font-size: 1.2rem;
  font-weight: 600;
  margin: 0 0 0.5rem 0;
  color: var(--gray-800);
}

.action-content p {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin: 0;
}

.action-arrow {
  color: var(--gray-400);
  font-size: 0.9rem;
  transition: transform 0.3s ease;
}

.action-card:hover .action-arrow {
  transform: translateX(5px);
  color: var(--accent-color);
}

.recent-activity {
  padding: 3rem 0;
  background: var(--gray-50);
}

.activity-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.view-all-btn {
  color: var(--primary-color);
  text-decoration: none;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  transition: all 0.3s ease;
}

.view-all-btn:hover {
  color: var(--accent-color);
  text-decoration: none;
}

.activity-list {
  background: white;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
}

.activity-item {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  padding: 1.5rem 2rem;
  border-bottom: 1px solid var(--gray-200);
  transition: background-color 0.3s ease;
}

.activity-item:last-child {
  border-bottom: none;
}

.activity-item:hover {
  background: var(--gray-50);
}

.activity-icon {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  flex-shrink: 0;
}

.activity-icon.received {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.activity-icon.sent {
  background: rgba(255, 152, 0, 0.1);
  color: #FF9800;
}

.activity-details {
  flex: 1;
}

.activity-details h4 {
  font-size: 1rem;
  font-weight: 600;
  margin: 0 0 0.25rem 0;
  color: var(--gray-800);
}

.activity-purpose {
  font-size: 0.85rem;
  color: var(--gray-600);
  margin: 0 0 0.25rem 0;
}

.activity-time {
  font-size: 0.75rem;
  color: var(--gray-500);
}

.activity-amount {
  text-align: right;
}

.amount-sign {
  font-size: 1.1rem;
  font-weight: 600;
}

.amount-value {
  display: block;
  font-size: 1rem;
  font-weight: 600;
  margin-top: 0.25rem;
}

.activity-amount.positive {
  color: #4CAF50;
}

.activity-amount.negative {
  color: #FF9800;
}

.no-activity {
  text-align: center;
  padding: 4rem 2rem;
}

.no-activity-icon {
  width: 80px;
  height: 80px;
  background: var(--gray-100);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  color: var(--gray-400);
  margin: 0 auto 1.5rem;
}

.no-activity h3 {
  font-size: 1.3rem;
  font-weight: 600;
  margin-bottom: 0.5rem;
  color: var(--gray-700);
}

.no-activity p {
  color: var(--gray-500);
  margin-bottom: 2rem;
}

@keyframes float {
  0%, 100% {
    transform: translateY(0) rotate(0deg);
  }
  50% {
    transform: translateY(-10px) rotate(5deg);
  }
}

@keyframes rotate {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

/* Responsive Design */
@media (max-width: 992px) {
  .welcome-content {
    flex-direction: column;
    text-align: center;
    gap: 2rem;
  }
  
  .welcome-illustration {
    margin-left: 0;
  }
  
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
  }
  
  .actions-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .welcome-title {
    font-size: 2rem;
  }
  
  .activity-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .activity-item {
    padding: 1rem;
    gap: 1rem;
  }
  
  .action-card {
    padding: 1.5rem;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
    gap: 1rem;
  }
  
  .stat-card {
    padding: 1.5rem;
  }
  
  .stat-value {
    font-size: 1.5rem;
  }
  
  .btc-value {
    font-size: 1.3rem;
  }
}

@media (max-width: 480px) {
  .stats-grid {
    gap: 0.75rem;
  }
  
  .stat-card {
    padding: 1rem;
  }
  
  .stat-value {
    font-size: 1.2rem;
  }
  
  .btc-value {
    font-size: 1.1rem;
  }
}

/* New Balance Overview and Transaction Stats Styles */
.balance-overview {
  background: var(--gradient-primary);
  border-radius: 24px;
  padding: 2.5rem;
  margin-bottom: 2rem;
  color: white;
  position: relative;
  overflow: hidden;
}

.balance-overview::before {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: 40%;
  height: 100%;
  background: rgba(247, 147, 26, 0.1);
  border-radius: 50% 0 0 50%;
}

.balance-main {
  position: relative;
  z-index: 1;
}

.balance-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.balance-title {
  font-size: 1.3rem;
  font-weight: 600;
  margin: 0;
  color: rgba(255, 255, 255, 0.9);
}

.balance-trend {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: rgba(76, 175, 80, 0.2);
  color: #4CAF50;
  padding: 0.5rem 1rem;
  border-radius: 20px;
  font-size: 0.9rem;
  font-weight: 600;
  border: 1px solid rgba(76, 175, 80, 0.3);
}

.balance-amounts {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.primary-balance .btc-value {
  font-size: 2.5rem;
  font-weight: 700;
  color: white;
  display: block;
}

.secondary-balance .inr-equivalent {
  font-size: 1.1rem;
  color: rgba(255, 255, 255, 0.8);
  font-weight: 500;
}

.transaction-stats {
  background: white;
  border-radius: 24px;
  padding: 2rem;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
  border: 1px solid var(--gray-100);
}

.stats-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--gray-200);
}

.stats-title {
  font-size: 1.2rem;
  font-weight: 700;
  margin: 0;
  color: var(--gray-800);
}

.stats-link {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--primary-color);
  text-decoration: none;
  font-size: 0.9rem;
  font-weight: 600;
  transition: all 0.3s ease;
}

.stats-link:hover {
  color: var(--accent-color);
  transform: translateX(2px);
}

.stats-grid {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.stat-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  background: var(--gray-50);
  border-radius: 16px;
  border-left: 4px solid var(--gray-300);
  transition: all 0.3s ease;
}

.stat-item:hover {
  background: var(--gray-100);
  transform: translateX(4px);
}

.stat-item:nth-child(1) {
  border-left-color: var(--primary-color);
}

.stat-item:nth-child(2) {
  border-left-color: #4CAF50;
}

.stat-item:nth-child(3) {
  border-left-color: #FF9800;
}

.stat-info {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex: 1;
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  flex-shrink: 0;
}

.stat-icon.total {
  background: rgba(26, 54, 93, 0.1);
  color: var(--primary-color);
}

.stat-icon.received {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.stat-icon.sent {
  background: rgba(255, 152, 0, 0.1);
  color: #FF9800;
}

.stat-content {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.stat-label {
  font-size: 1rem;
  font-weight: 600;
  color: var(--gray-800);
  margin: 0;
}

.stat-description {
  font-size: 0.85rem;
  color: var(--gray-500);
  margin: 0;
}

.stat-value {
  font-size: 1.4rem;
  font-weight: 700;
  color: var(--gray-800);
  text-align: right;
}

.received-value {
  color: #4CAF50;
}

.sent-value {
  color: #FF9800;
}

/* Responsive Updates */
@media (max-width: 768px) {
  .balance-overview {
    padding: 1.5rem;
  }
  
  .balance-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .primary-balance .btc-value {
    font-size: 2rem;
  }
  
  .transaction-stats {
    padding: 1.5rem;
  }
  
  .stats-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .stat-item {
    padding: 1rem;
  }
  
  .stat-value {
    font-size: 1.2rem;
  }
}

@media (max-width: 480px) {
  .balance-overview {
    padding: 1rem;
  }
  
  .primary-balance .btc-value {
    font-size: 1.8rem;
  }
  
  .stat-item {
    flex-direction: column;
    gap: 1rem;
    text-align: center;
  }
  
  .stat-value {
    font-size: 1.1rem;
    text-align: center;
  }
}
</style>

<script>
// Update current time
function updateTime() {
  const now = new Date();
  const options = {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  };
  
  document.getElementById('current-time').textContent = now.toLocaleDateString('en-US', options);
}

// Update time immediately and then every minute
updateTime();
setInterval(updateTime, 60000);

// Add loading animation to stat cards
window.addEventListener('load', function() {
  const statCards = document.querySelectorAll('.stat-card');
  statCards.forEach((card, index) => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
      card.style.transition = 'all 0.6s ease';
      card.style.opacity = '1';
      card.style.transform = 'translateY(0)';
    }, 100 * index);
  });
});

// Add hover effects to action cards
document.querySelectorAll('.action-card').forEach(card => {
  card.addEventListener('mouseenter', function() {
    this.style.transform = 'translateY(-3px) scale(1.02)';
  });
  
  card.addEventListener('mouseleave', function() {
    this.style.transform = 'translateY(0) scale(1)';
  });
});
</script>

<style>
/* Recharge Requests Status Section */
.recharge-status-section {
  padding: 3rem 0;
  background: #f8f9fa;
}

.recharge-status-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.recharge-status-header .section-title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--primary-color);
  margin: 0;
}

.recharge-status-header .section-title i {
  color: var(--accent-color);
}

.new-request-btn {
  background: var(--gradient-accent);
  color: white;
  padding: 12px 20px;
  border-radius: 8px;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(247, 147, 26, 0.3);
}

.new-request-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(247, 147, 26, 0.4);
  color: white;
}

/* Recharge Statistics Grid */
.recharge-stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.recharge-stat-card {
  background: white;
  padding: 1.5rem;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  border: 1px solid var(--gray-100);
  display: flex;
  align-items: center;
  gap: 1rem;
  transition: all 0.3s ease;
}

.recharge-stat-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.recharge-stat-card .stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  flex-shrink: 0;
}

.recharge-stat-card .stat-icon.pending {
  background: rgba(255, 152, 0, 0.1);
  color: #FF9800;
}

.recharge-stat-card .stat-icon.approved {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.recharge-stat-card .stat-icon.rejected {
  background: rgba(244, 67, 54, 0.1);
  color: #f44336;
}

.recharge-stat-card .stat-icon.total {
  background: rgba(26, 54, 93, 0.1);
  color: var(--primary-color);
}

.recharge-stat-card .stat-content {
  flex: 1;
}

.recharge-stat-card .stat-number {
  font-size: 1.5rem;
  font-weight: 700;
  color: #333;
  margin-bottom: 0.25rem;
}

.recharge-stat-card .stat-label {
  font-size: 0.9rem;
  color: #666;
  font-weight: 500;
}

/* Recharge Requests Table */
.recharge-requests-table {
  background: white;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  border: 1px solid var(--gray-100);
  overflow: hidden;
}

.table-title {
  padding: 1.5rem 1.5rem 1rem;
  margin: 0;
  font-size: 1.1rem;
  font-weight: 600;
  color: var(--primary-color);
  border-bottom: 1px solid var(--gray-100);
}

.requests-table {
  overflow-x: auto;
}

.table-header, .table-row {
  display: grid;
  grid-template-columns: 80px 1fr 120px 120px 100px;
  gap: 1rem;
  padding: 1rem 1.5rem;
  align-items: center;
}

.table-header {
  background: #f8f9fa;
  font-weight: 600;
  color: #666;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.table-row {
  border-bottom: 1px solid #f0f0f0;
  transition: all 0.3s ease;
}

.table-row:hover {
  background: #f8f9fa;
}

.table-row:last-child {
  border-bottom: none;
}

.request-id {
  font-weight: 600;
  color: var(--primary-color);
}

.amount-display {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.amount-inr {
  font-weight: 600;
  color: #333;
}

.amount-btc {
  font-size: 0.8rem;
  color: #666;
}

.date-display {
  font-weight: 500;
  color: #333;
}

.time-display {
  font-size: 0.8rem;
  color: #666;
  display: block;
  margin-top: 0.25rem;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 0.75rem;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-badge.status-pending {
  background: rgba(255, 152, 0, 0.1);
  color: #FF9800;
  border: 1px solid rgba(255, 152, 0, 0.2);
}

.status-badge.status-approved {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
  border: 1px solid rgba(76, 175, 80, 0.2);
}

.status-badge.status-rejected {
  background: rgba(244, 67, 54, 0.1);
  color: #f44336;
  border: 1px solid rgba(244, 67, 54, 0.2);
}

.status-badge.status-cancelled {
  background: rgba(158, 158, 158, 0.1);
  color: #9E9E9E;
  border: 1px solid rgba(158, 158, 158, 0.2);
}

.col-actions {
  display: flex;
  gap: 0.5rem;
}

.action-btn {
  background: none;
  border: 1px solid #ddd;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease;
  color: #666;
}

.action-btn:hover {
  transform: scale(1.1);
  border-color: var(--primary-color);
  color: var(--primary-color);
}

.cancel-btn:hover {
  border-color: #f44336;
  color: #f44336;
  background: rgba(244, 67, 54, 0.05);
}

.details-btn:hover {
  border-color: var(--accent-color);
  color: var(--accent-color);
  background: rgba(247, 147, 26, 0.05);
}

/* No Requests State */
.no-requests {
  text-align: center;
  padding: 3rem 2rem;
  color: #666;
}

.no-requests-icon {
  font-size: 3rem;
  margin-bottom: 1rem;
  color: #ddd;
}

.no-requests h4 {
  margin: 0 0 0.5rem 0;
  color: #333;
  font-weight: 600;
}

.no-requests p {
  margin: 0 0 1.5rem 0;
  line-height: 1.5;
}

.get-started-btn {
  background: var(--gradient-primary);
  color: white;
  padding: 12px 24px;
  border-radius: 8px;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  transition: all 0.3s ease;
}

.get-started-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(26, 54, 93, 0.3);
  color: white;
}

/* Responsive Design */
@media (max-width: 992px) {
  .recharge-status-header {
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
  }
  
  .recharge-stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .table-header, .table-row {
    grid-template-columns: 60px 1fr 100px 100px 80px;
    padding: 0.75rem 1rem;
    gap: 0.5rem;
  }
}

@media (max-width: 768px) {
  .recharge-stats-grid {
    grid-template-columns: 1fr;
  }
  
  .table-header, .table-row {
    grid-template-columns: 1fr;
    gap: 0.5rem;
  }
  
  .table-header {
    display: none;
  }
  
  .table-row {
    display: block;
    padding: 1rem;
    border: 1px solid #f0f0f0;
    border-radius: 8px;
    margin-bottom: 0.5rem;
  }
  
  .table-row > div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.25rem 0;
  }
  
  .table-row > div::before {
    content: attr(data-label);
    font-weight: 600;
    color: #666;
    font-size: 0.8rem;
    text-transform: uppercase;
  }
  
  .col-id::before { content: 'ID: '; }
  .col-amount::before { content: 'Amount: '; }
  .col-date::before { content: 'Date: '; }
  .col-status::before { content: 'Status: '; }
  .col-actions::before { content: 'Actions: '; }
}

@media (max-width: 480px) {
  .recharge-status-section {
    padding: 2rem 0;
  }
  
  .recharge-stat-card {
    padding: 1rem;
  }
  
  .table-title {
    padding: 1rem;
  }
}
</style>

<script>
// Request Details Modal
function showRequestDetails(request) {
  const modal = document.createElement('div');
  modal.className = 'request-details-modal';
  modal.innerHTML = `
    <div class="modal-backdrop" onclick="closeModal(this)"></div>
    <div class="modal-content">
      <div class="modal-header">
        <h3>Request Details</h3>
        <button onclick="closeModal(this)" class="close-btn">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <div class="modal-body">
        <div class="detail-grid">
          <div class="detail-item">
            <label>Request ID:</label>
            <span>#${request.id}</span>
          </div>
          <div class="detail-item">
            <label>Amount (INR):</label>
            <span>₹${new Intl.NumberFormat().format(request.amount_inr)}</span>
          </div>
          <div class="detail-item">
            <label>Amount (BTC):</label>
            <span>${parseFloat(request.amount_btc).toFixed(8)} BTC</span>
          </div>
          <div class="detail-item">
            <label>Status:</label>
            <span class="status-badge status-${request.status}">
              ${request.status.charAt(0).toUpperCase() + request.status.slice(1)}
            </span>
          </div>
          <div class="detail-item">
            <label>Request Date:</label>
            <span>${new Date(request.request_date).toLocaleDateString('en-US', {
              year: 'numeric',
              month: 'long',
              day: 'numeric',
              hour: '2-digit',
              minute: '2-digit'
            })}</span>
          </div>
          ${request.processed_date ? `
          <div class="detail-item">
            <label>Processed Date:</label>
            <span>${new Date(request.processed_date).toLocaleDateString('en-US', {
              year: 'numeric',
              month: 'long',
              day: 'numeric',
              hour: '2-digit',
              minute: '2-digit'
            })}</span>
          </div>
          ` : ''}
          ${request.admin_notes ? `
          <div class="detail-item full-width">
            <label>Admin Notes:</label>
            <p>${request.admin_notes}</p>
          </div>
          ` : ''}
        </div>
      </div>
    </div>
  `;
  
  document.body.appendChild(modal);
  setTimeout(() => modal.classList.add('show'), 10);
}

function cancelRequest(requestId) {
  if (!confirm('Are you sure you want to cancel this recharge request?')) {
    return;
  }
  
  fetch(`../php/api/recharge_requests.php?action=cancel_request&id=${requestId}`, {
    method: 'DELETE',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      csrf_token: '<?php echo $_SESSION['csrf_token'] ?? ''; ?>'
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert('Request cancelled successfully');
      location.reload();
    } else {
      alert('Error: ' + (data.error || 'Failed to cancel request'));
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('Network error occurred');
  });
}

function closeModal(element) {
  const modal = element.closest('.request-details-modal');
  modal.classList.add('closing');
  setTimeout(() => modal.remove(), 300);
}

// Modal Styles
const modalStyles = `
<style>
.request-details-modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 10000;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.request-details-modal.show {
  opacity: 1;
}

.request-details-modal.closing {
  opacity: 0;
}

.modal-backdrop {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  cursor: pointer;
}

.modal-content {
  background: white;
  border-radius: 12px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  max-width: 500px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
  position: relative;
  transform: translateY(-20px);
  transition: transform 0.3s ease;
}

.request-details-modal.show .modal-content {
  transform: translateY(0);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #eee;
  background: var(--gradient-primary);
  color: white;
  border-radius: 12px 12px 0 0;
}

.modal-header h3 {
  margin: 0;
  font-size: 1.2rem;
  font-weight: 600;
}

.close-btn {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.3s ease;
}

.close-btn:hover {
  background: rgba(255, 255, 255, 0.3);
}

.modal-body {
  padding: 1.5rem;
}

.detail-grid {
  display: grid;
  gap: 1rem;
}

.detail-item {
  display: grid;
  grid-template-columns: 120px 1fr;
  gap: 1rem;
  align-items: center;
}

.detail-item.full-width {
  grid-template-columns: 1fr;
}

.detail-item label {
  font-weight: 600;
  color: #666;
  font-size: 0.9rem;
}

.detail-item span, .detail-item p {
  color: #333;
  margin: 0;
}

.detail-item p {
  background: #f8f9fa;
  padding: 0.75rem;
  border-radius: 6px;
  border-left: 3px solid var(--accent-color);
  line-height: 1.4;
}

@media (max-width: 480px) {
  .detail-item {
    grid-template-columns: 1fr;
    gap: 0.25rem;
  }
  
  .modal-content {
    width: 95%;
  }
  
  .modal-header, .modal-body {
    padding: 1rem;
  }
}
</style>
`;

document.head.insertAdjacentHTML('beforeend', modalStyles);
</script>

<?php 
// CryptoAPI is now available from core.php
include 'partials/footer.php'; 
?>
</body>
</html>