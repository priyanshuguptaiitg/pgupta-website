<?php
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();
$page_title = 'Transaction History';
include 'partials/header.php';

// Get transaction data for analysis
$transactions = [];
$total_sent = 0;
$total_received = 0;
$transaction_count = 0;

if ($db && isset($_SESSION['username'])) {
  $username = $_SESSION['username'];
  
  // Get all transactions
  if ($username == 'admin') {
    $stmt = $db->prepare("SELECT * FROM `transaction` ORDER BY datetime DESC");
    $stmt->execute();
  } else {
    $stmt = $db->prepare("SELECT * FROM `transaction` WHERE sender = ? OR receiver = ? ORDER BY datetime DESC");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
  }
  
  $result = $stmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
    $transaction_count++;
    
    if ($username != 'admin') {
      if ($row['receiver'] == $username) {
        $total_received += $row['amount'];
      } elseif ($row['sender'] == $username) {
        $total_sent += $row['amount'];
      }
    }
  }
}
?>

<!-- Main Transaction History Content -->
<main class="main-content">
  <!-- History Hero Section -->
  <section class="history-hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-text">
          <h1 class="hero-title">Transaction History</h1>
          <p class="hero-subtitle">Complete overview of your Bitcoin transactions</p>
        </div>
        <div class="hero-actions">
          <button class="export-btn" onclick="exportTransactions()">
            <i class="fas fa-download"></i> Export Data
          </button>
          <button class="refresh-btn" onclick="refreshData()">
            <i class="fas fa-sync-alt" id="refresh-icon"></i>
          </button>
        </div>
      </div>
    </div>
  </section>
  <!-- Transaction Analytics -->
  <?php if ($_SESSION['username'] != 'admin'): ?>
  <section class="transaction-analytics">
    <div class="container">
      <div class="analytics-grid">
        <div class="analytics-card total-transactions">
          <div class="card-icon">
            <i class="fas fa-exchange-alt"></i>
          </div>
          <div class="card-content">
            <h3 class="card-value"><?php echo $transaction_count; ?></h3>
            <p class="card-label">Total Transactions</p>
            <span class="card-trend positive"><i class="fas fa-arrow-up"></i> All time</span>
          </div>
        </div>
        
        <div class="analytics-card total-sent">
          <div class="card-icon">
            <i class="fas fa-arrow-up"></i>
          </div>
          <div class="card-content">
            <h3 class="card-value"><?php echo number_format($total_sent, 6); ?> BTC</h3>
            <p class="card-label">Total Sent</p>
            <span class="card-trend neutral">Outgoing transfers</span>
          </div>
        </div>
        
        <div class="analytics-card total-received">
          <div class="card-icon">
            <i class="fas fa-arrow-down"></i>
          </div>
          <div class="card-content">
            <h3 class="card-value"><?php echo number_format($total_received, 6); ?> BTC</h3>
            <p class="card-label">Total Received</p>
            <span class="card-trend positive">Incoming transfers</span>
          </div>
        </div>
        
        <div class="analytics-card net-flow">
          <div class="card-icon">
            <i class="fas fa-chart-line"></i>
          </div>
          <div class="card-content">
            <h3 class="card-value"><?php echo number_format($total_received - $total_sent, 6); ?> BTC</h3>
            <p class="card-label">Net Flow</p>
            <span class="card-trend <?php echo ($total_received - $total_sent) >= 0 ? 'positive' : 'negative'; ?>">
              <i class="fas fa-<?php echo ($total_received - $total_sent) >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
              <?php echo ($total_received - $total_sent) >= 0 ? 'Positive' : 'Negative'; ?>
            </span>
          </div>
        </div>
      </div>
      
      <!-- Transaction Chart -->
      <div class="chart-container">
        <div class="chart-header">
          <h3><i class="fas fa-chart-area"></i> Transaction Activity</h3>
          <div class="chart-controls">
            <select id="chartPeriod" onchange="updateChart()">
              <option value="30">Last 30 Days</option>
              <option value="90">Last 3 Months</option>
              <option value="365">Last Year</option>
              <option value="all">All Time</option>
            </select>
          </div>
        </div>
        <div class="chart-body">
          <canvas id="transactionChart" width="400" height="150"></canvas>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Transaction Filters -->
  <section class="transaction-filters">
    <div class="container">
      <div class="filters-card">
        <div class="filters-header">
          <h3><i class="fas fa-filter"></i> Filter & Search</h3>
          <button class="clear-filters-btn" onclick="clearFilters()">
            <i class="fas fa-times"></i> Clear All
          </button>
        </div>
        
        <div class="filters-content">
          <div class="filter-group">
            <label>Search</label>
            <input type="text" id="searchInput" placeholder="Search by sender, receiver, or purpose..." oninput="filterTransactions()">
          </div>
          
          <div class="filter-group">
            <label>Transaction Type</label>
            <select id="typeFilter" onchange="filterTransactions()">
              <option value="all">All Types</option>
              <option value="sent">Sent</option>
              <option value="received">Received</option>
              <option value="recharge">Recharge</option>
              <option value="transfer">Transfer</option>
            </select>
          </div>
          
          <div class="filter-group">
            <label>Date Range</label>
            <select id="dateFilter" onchange="filterTransactions()">
              <option value="all">All Time</option>
              <option value="today">Today</option>
              <option value="week">This Week</option>
              <option value="month">This Month</option>
              <option value="custom">Custom Range</option>
            </select>
          </div>
          
          <div class="filter-group custom-date" style="display: none;">
            <label>From Date</label>
            <input type="date" id="fromDate" onchange="filterTransactions()">
          </div>
          
          <div class="filter-group custom-date" style="display: none;">
            <label>To Date</label>
            <input type="date" id="toDate" onchange="filterTransactions()">
          </div>
          
          <div class="filter-group">
            <label>Amount Range</label>
            <select id="amountFilter" onchange="filterTransactions()">
              <option value="all">All Amounts</option>
              <option value="small">< 0.01 BTC</option>
              <option value="medium">0.01 - 0.1 BTC</option>
              <option value="large">0.1 - 1 BTC</option>
              <option value="xlarge">> 1 BTC</option>
            </select>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Transaction List -->
  <section class="transaction-list">
    <div class="container">
      <div class="list-header">
        <div class="list-title">
          <h3>Recent Transactions</h3>
          <span class="transaction-count" id="transactionCount"><?php echo count($transactions); ?> transactions</span>
        </div>
        <div class="list-controls">
          <div class="sort-control">
            <label>Sort by:</label>
            <select id="sortBy" onchange="sortTransactions()">
              <option value="date-desc">Newest First</option>
              <option value="date-asc">Oldest First</option>
              <option value="amount-desc">Highest Amount</option>
              <option value="amount-asc">Lowest Amount</option>
              <option value="sender-asc">Sender A-Z</option>
              <option value="receiver-asc">Receiver A-Z</option>
            </select>
          </div>
          <div class="view-toggle">
            <button class="view-btn active" onclick="toggleView('cards')" id="cards-btn">
              <i class="fas fa-th-large"></i>
            </button>
            <button class="view-btn" onclick="toggleView('table')" id="table-btn">
              <i class="fas fa-list"></i>
            </button>
          </div>
        </div>
      </div>
      
      <!-- Cards View -->
      <div id="transactions-cards" class="transactions-container">
        <?php if (empty($transactions)): ?>
          <div class="empty-state">
            <div class="empty-icon">
              <i class="fas fa-receipt"></i>
            </div>
            <h3>No Transactions Found</h3>
            <p>You haven't made any transactions yet.</p>
            <a href="transfer.php" class="btn btn-primary">
              <i class="fas fa-paper-plane"></i> Make Your First Transfer
            </a>
          </div>
        <?php else: ?>
          <?php foreach ($transactions as $index => $transaction): ?>
            <?php 
            $is_received = ($_SESSION['username'] == $transaction['receiver']);
            $is_admin = ($_SESSION['username'] == 'admin');
            $other_party = $is_received ? $transaction['sender'] : $transaction['receiver'];
            ?>
            <div class="transaction-card" 
                 data-type="<?php echo $is_received ? 'received' : 'sent'; ?>" 
                 data-amount="<?php echo $transaction['amount']; ?>"
                 data-date="<?php echo $transaction['datetime']; ?>"
                 data-sender="<?php echo strtolower($transaction['sender']); ?>"
                 data-receiver="<?php echo strtolower($transaction['receiver']); ?>"
                 data-purpose="<?php echo strtolower($transaction['purpose']); ?>">
              
              <div class="card-left">
                <div class="transaction-icon <?php echo $is_admin ? 'admin' : ($is_received ? 'received' : 'sent'); ?>">
                  <?php if ($is_admin): ?>
                    <i class="fas fa-cog"></i>
                  <?php elseif ($is_received): ?>
                    <i class="fas fa-arrow-down"></i>
                  <?php else: ?>
                    <i class="fas fa-arrow-up"></i>
                  <?php endif; ?>
                </div>
                
                <div class="transaction-details">
                  <h4 class="transaction-title">
                    <?php if ($is_admin): ?>
                      <?php echo htmlspecialchars($transaction['sender']); ?> → <?php echo htmlspecialchars($transaction['receiver']); ?>
                    <?php elseif ($is_received): ?>
                      From <?php echo htmlspecialchars($transaction['sender']); ?>
                    <?php else: ?>
                      To <?php echo htmlspecialchars($transaction['receiver']); ?>
                    <?php endif; ?>
                  </h4>
                  <p class="transaction-purpose"><?php echo htmlspecialchars($transaction['purpose']); ?></p>
                  <span class="transaction-date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('M d, Y \a\t g:i A', strtotime($transaction['datetime'])); ?>
                  </span>
                </div>
              </div>
              
              <div class="card-right">
                <div class="transaction-amount <?php echo $is_admin ? 'neutral' : ($is_received ? 'positive' : 'negative'); ?>">
                  <span class="amount-sign"><?php echo $is_admin ? '' : ($is_received ? '+' : '-'); ?></span>
                  <span class="amount-value"><?php echo number_format($transaction['amount'], 6); ?></span>
                  <span class="amount-currency">BTC</span>
                </div>
                <div class="transaction-type">
                  <?php echo ucfirst($transaction['transaction_type'] ?? 'transfer'); ?>
                </div>
              </div>
              
              <div class="card-actions">
                <button class="action-btn" onclick="viewTransactionDetails(<?php echo $transaction['sno']; ?>)" title="View Details">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      
      <!-- Table View -->
      <div id="transactions-table" class="transactions-container" style="display: none;">
        <div class="table-wrapper">
          <table class="transactions-table">
            <thead>
              <tr>
                <th>Type</th>
                <th>From/To</th>
                <th>Amount (BTC)</th>
                <th>Purpose</th>
                <th>Date & Time</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="transactionsTableBody">
              <!-- Table rows will be populated by JavaScript -->
            </tbody>
          </table>
        </div>
      </div>
      
      <!-- Pagination -->
      <?php if (count($transactions) > 20): ?>
      <div class="pagination-container">
        <div class="pagination-info">
          Showing <span id="showingFrom">1</span>-<span id="showingTo">20</span> of <span id="totalTransactions"><?php echo count($transactions); ?></span>
        </div>
        <div class="pagination-controls">
          <button class="pagination-btn" onclick="previousPage()" id="prevBtn">
            <i class="fas fa-chevron-left"></i>
          </button>
          <div class="pagination-numbers" id="paginationNumbers">
            <!-- Page numbers will be generated by JavaScript -->
          </div>
          <button class="pagination-btn" onclick="nextPage()" id="nextBtn">
            <i class="fas fa-chevron-right"></i>
          </button>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<!-- Transaction Details Modal -->
<div id="transactionModal" class="transaction-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Transaction Details</h3>
      <button class="close-btn" onclick="closeTransactionModal()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body">
      <div class="transaction-detail-card">
        <div class="detail-header">
          <div class="detail-icon" id="modal-icon">
            <i class="fas fa-exchange-alt"></i>
          </div>
          <div class="detail-title">
            <h4 id="modal-title">Bitcoin Transfer</h4>
            <p id="modal-subtitle">Transaction completed successfully</p>
          </div>
        </div>
        
        <div class="detail-content">
          <div class="detail-item">
            <span class="detail-label">Transaction ID:</span>
            <span class="detail-value" id="modal-id">#TXN001</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">From:</span>
            <span class="detail-value" id="modal-from">sender123</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">To:</span>
            <span class="detail-value" id="modal-to">receiver456</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">Amount:</span>
            <span class="detail-value" id="modal-amount">0.001000 BTC</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">Purpose:</span>
            <span class="detail-value" id="modal-purpose">Bitcoin Transfer</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">Date & Time:</span>
            <span class="detail-value" id="modal-datetime">Jan 15, 2024 at 2:30 PM</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">Status:</span>
            <span class="detail-value status-confirmed"><i class="fas fa-check-circle"></i> Confirmed</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- Transaction History Styles -->
<style>
.history-hero {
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
  gap: 2rem;
}

.hero-text {
  flex: 1;
}

.hero-title {
  font-size: 2.5rem;
  font-weight: 800;
  margin-bottom: 0.5rem;
}

.hero-subtitle {
  font-size: 1.1rem;
  opacity: 0.9;
}

.hero-actions {
  display: flex;
  gap: 1rem;
}

.export-btn,
.refresh-btn {
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border: 2px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 0.75rem 1.5rem;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.export-btn:hover,
.refresh-btn:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: translateY(-2px);
}

.refresh-btn {
  padding: 0.75rem;
  width: 50px;
  justify-content: center;
}

.transaction-analytics {
  padding: 3rem 0 2rem;
  background: var(--gray-50);
}

.analytics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 2rem;
  margin-bottom: 3rem;
}

.analytics-card {
  background: white;
  border-radius: 20px;
  padding: 2rem;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
  display: flex;
  align-items: center;
  gap: 1.5rem;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.analytics-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
}

.analytics-card.total-transactions::before {
  background: var(--primary-color);
}

.analytics-card.total-sent::before {
  background: #FF9800;
}

.analytics-card.total-received::before {
  background: #4CAF50;
}

.analytics-card.net-flow::before {
  background: var(--accent-color);
}

.analytics-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
}

.card-icon {
  width: 60px;
  height: 60px;
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  flex-shrink: 0;
}

.total-transactions .card-icon {
  background: var(--gradient-primary);
}

.total-sent .card-icon {
  background: linear-gradient(135deg, #FF9800, #F57C00);
}

.total-received .card-icon {
  background: linear-gradient(135deg, #4CAF50, #2E7D32);
}

.net-flow .card-icon {
  background: var(--gradient-accent);
}

.card-content {
  flex: 1;
}

.card-value {
  font-size: 1.8rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: var(--gray-800);
  line-height: 1;
}

.card-label {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin: 0 0 0.5rem 0;
}

.card-trend {
  font-size: 0.8rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.card-trend.positive {
  color: #4CAF50;
}

.card-trend.negative {
  color: #f44336;
}

.card-trend.neutral {
  color: var(--gray-500);
}

.chart-container {
  background: white;
  border-radius: 20px;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
  overflow: hidden;
}

.chart-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 2rem 2rem 1rem;
  border-bottom: 1px solid var(--gray-200);
}

.chart-header h3 {
  font-size: 1.3rem;
  font-weight: 700;
  margin: 0;
  color: var(--gray-800);
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.chart-header i {
  color: var(--primary-color);
}

.chart-controls select {
  padding: 0.5rem 1rem;
  border: 2px solid var(--gray-200);
  border-radius: 8px;
  background: white;
  cursor: pointer;
}

.chart-body {
  padding: 2rem;
}

.transaction-filters {
  padding: 2rem 0;
  background: white;
  border-bottom: 1px solid var(--gray-200);
  position: sticky;
  top: 80px;
  z-index: 100;
}

.filters-card {
  background: var(--gray-50);
  border-radius: 15px;
  overflow: hidden;
  border: 1px solid var(--gray-200);
}

.filters-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem 2rem;
  background: white;
  border-bottom: 1px solid var(--gray-200);
}

.filters-header h3 {
  font-size: 1.2rem;
  font-weight: 700;
  margin: 0;
  color: var(--gray-800);
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.clear-filters-btn {
  background: none;
  border: 2px solid var(--gray-300);
  color: var(--gray-600);
  padding: 0.5rem 1rem;
  border-radius: 8px;
  cursor: pointer;
  font-size: 0.85rem;
  font-weight: 500;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.clear-filters-btn:hover {
  border-color: var(--primary-color);
  color: var(--primary-color);
}

.filters-content {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  padding: 2rem;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.filter-group label {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--gray-700);
}

.filter-group input,
.filter-group select {
  padding: 0.75rem;
  border: 2px solid var(--gray-200);
  border-radius: 8px;
  font-size: 0.9rem;
  transition: border-color 0.3s ease;
}

.filter-group input:focus,
.filter-group select:focus {
  outline: none;
  border-color: var(--primary-color);
}

.transaction-list {
  padding: 3rem 0;
  background: var(--gray-50);
}

.list-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.list-title {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.list-title h3 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
  color: var(--gray-800);
}

.transaction-count {
  background: var(--primary-color);
  color: white;
  padding: 0.25rem 0.75rem;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: 600;
}

.list-controls {
  display: flex;
  align-items: center;
  gap: 1.5rem;
}

.sort-control {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.sort-control label {
  font-size: 0.9rem;
  font-weight: 500;
  color: var(--gray-600);
}

.sort-control select {
  padding: 0.5rem 1rem;
  border: 2px solid var(--gray-200);
  border-radius: 8px;
  background: white;
  cursor: pointer;
}

.view-toggle {
  display: flex;
  background: white;
  border: 2px solid var(--gray-200);
  border-radius: 8px;
  overflow: hidden;
}

.view-btn {
  padding: 0.75rem 1rem;
  background: none;
  border: none;
  color: var(--gray-600);
  cursor: pointer;
  transition: all 0.3s ease;
}

.view-btn.active {
  background: var(--primary-color);
  color: white;
}

.transactions-container {
  margin-bottom: 2rem;
}

.transaction-card {
  background: white;
  border-radius: 15px;
  padding: 2rem;
  margin-bottom: 1rem;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
  transition: all 0.3s ease;
  position: relative;
}

.transaction-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
}

.card-left {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  flex: 1;
}

.transaction-icon {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  flex-shrink: 0;
}

.transaction-icon.sent {
  background: linear-gradient(135deg, #FF9800, #F57C00);
}

.transaction-icon.received {
  background: linear-gradient(135deg, #4CAF50, #2E7D32);
}

.transaction-icon.admin {
  background: var(--gradient-primary);
}

.transaction-details {
  flex: 1;
}

.transaction-title {
  font-size: 1.1rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: var(--gray-800);
}

.transaction-purpose {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin: 0 0 0.5rem 0;
}

.transaction-date {
  font-size: 0.8rem;
  color: var(--gray-500);
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.card-right {
  text-align: right;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.5rem;
}

.transaction-amount {
  font-size: 1.3rem;
  font-weight: 700;
  display: flex;
  align-items: baseline;
  gap: 0.25rem;
}

.transaction-amount.positive {
  color: #4CAF50;
}

.transaction-amount.negative {
  color: #FF9800;
}

.transaction-amount.neutral {
  color: var(--gray-700);
}

.amount-currency {
  font-size: 0.9rem;
  font-weight: 500;
  opacity: 0.8;
}

.transaction-type {
  background: var(--gray-100);
  padding: 0.25rem 0.75rem;
  border-radius: 15px;
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--gray-700);
  text-transform: uppercase;
}

.card-actions {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.action-btn {
  width: 40px;
  height: 40px;
  background: var(--gray-100);
  border: none;
  border-radius: 50%;
  color: var(--gray-600);
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.action-btn:hover {
  background: var(--primary-color);
  color: white;
  transform: scale(1.1);
}

.table-wrapper {
  background: white;
  border-radius: 15px;
  overflow: hidden;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.transactions-table {
  width: 100%;
  border-collapse: collapse;
}

.transactions-table th {
  background: var(--gray-100);
  padding: 1.5rem 1rem;
  text-align: left;
  font-weight: 700;
  color: var(--gray-700);
  border-bottom: 2px solid var(--gray-200);
}

.transactions-table td {
  padding: 1.5rem 1rem;
  border-bottom: 1px solid var(--gray-200);
  vertical-align: middle;
}

.transactions-table tbody tr:hover {
  background: var(--gray-50);
}

.empty-state {
  text-align: center;
  padding: 4rem 2rem;
  background: white;
  border-radius: 15px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.empty-icon {
  width: 100px;
  height: 100px;
  background: var(--gray-100);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3rem;
  color: var(--gray-400);
  margin: 0 auto 2rem;
}

.empty-state h3 {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 1rem;
  color: var(--gray-700);
}

.empty-state p {
  color: var(--gray-500);
  margin-bottom: 2rem;
}

.pagination-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 2rem;
  background: white;
  padding: 1.5rem 2rem;
  border-radius: 15px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.pagination-info {
  color: var(--gray-600);
  font-size: 0.9rem;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.pagination-btn {
  width: 40px;
  height: 40px;
  background: var(--gray-100);
  border: none;
  border-radius: 8px;
  color: var(--gray-600);
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.pagination-btn:hover {
  background: var(--primary-color);
  color: white;
}

.pagination-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.pagination-numbers {
  display: flex;
  gap: 0.5rem;
}

.transaction-modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.8);
  z-index: 10000;
  align-items: center;
  justify-content: center;
  backdrop-filter: blur(10px);
}

.modal-content {
  background: white;
  border-radius: 20px;
  width: 90%;
  max-width: 600px;
  max-height: 80vh;
  overflow-y: auto;
  animation: modalSlideIn 0.3s ease;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 2rem 2rem 1rem;
  border-bottom: 1px solid var(--gray-200);
}

.modal-header h3 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
  color: var(--gray-800);
}

.close-btn {
  width: 40px;
  height: 40px;
  background: var(--gray-100);
  border: none;
  border-radius: 50%;
  color: var(--gray-600);
  cursor: pointer;
  transition: all 0.3s ease;
}

.close-btn:hover {
  background: var(--gray-200);
}

.modal-body {
  padding: 2rem;
}

.transaction-detail-card {
  background: var(--gray-50);
  border-radius: 15px;
  overflow: hidden;
}

.detail-header {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  padding: 2rem;
  background: white;
  border-bottom: 1px solid var(--gray-200);
}

.detail-icon {
  width: 60px;
  height: 60px;
  background: var(--gradient-primary);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
}

.detail-title h4 {
  font-size: 1.3rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: var(--gray-800);
}

.detail-title p {
  margin: 0;
  color: var(--gray-600);
}

.detail-content {
  padding: 2rem;
}

.detail-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 0;
  border-bottom: 1px solid var(--gray-200);
}

.detail-item:last-child {
  border-bottom: none;
}

.detail-label {
  font-weight: 600;
  color: var(--gray-700);
}

.detail-value {
  font-weight: 600;
  color: var(--gray-800);
}

.status-confirmed {
  color: #4CAF50 !important;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: translateY(50px) scale(0.9);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

/* Responsive Design */
@media (max-width: 992px) {
  .hero-content {
    flex-direction: column;
    text-align: center;
  }
  
  .analytics-grid {
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  }
  
  .filters-content {
    grid-template-columns: 1fr;
  }
  
  .list-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .transaction-card {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .card-right {
    align-items: flex-start;
    width: 100%;
  }
}

@media (max-width: 768px) {
  .hero-title {
    font-size: 2rem;
  }
  
  .hero-actions {
    flex-direction: column;
    width: 100%;
  }
  
  .export-btn {
    width: 100%;
    justify-content: center;
  }
  
  .analytics-grid {
    grid-template-columns: 1fr;
  }
  
  .card-left {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .transactions-table {
    font-size: 0.85rem;
  }
  
  .transactions-table th,
  .transactions-table td {
    padding: 1rem 0.5rem;
  }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Global variables
let allTransactions = [];
let filteredTransactions = [];
let currentPage = 1;
const transactionsPerPage = 20;
let currentView = 'cards';
const isAdmin = <?php echo ($_SESSION['username'] == 'admin') ? 'true' : 'false'; ?>;
const username = '<?php echo $_SESSION['username']; ?>';

// Initialize transactions from PHP data
const transactionsData = <?php echo json_encode($transactions); ?>;

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
  allTransactions = transactionsData.map((transaction, index) => ({
    ...transaction,
    displayIndex: index + 1
  }));
  
  filteredTransactions = [...allTransactions];
  
  updateTransactionDisplay();
  <?php if ($_SESSION['username'] != 'admin'): ?>
  initializeChart();
  <?php endif; ?>
  
  // Setup date filter change handler
  document.getElementById('dateFilter').addEventListener('change', function() {
    const customDateInputs = document.querySelectorAll('.custom-date');
    if (this.value === 'custom') {
      customDateInputs.forEach(input => input.style.display = 'block');
    } else {
      customDateInputs.forEach(input => input.style.display = 'none');
    }
    filterTransactions();
  });
});

// Initialize transaction chart
function initializeChart() {
  const ctx = document.getElementById('transactionChart');
  if (!ctx) return;
  
  // Generate data for the last 30 days
  const last30Days = [];
  const transactionCounts = [];
  const today = new Date();
  
  for (let i = 29; i >= 0; i--) {
    const date = new Date(today);
    date.setDate(today.getDate() - i);
    last30Days.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
    
    // Count transactions for this day
    const dayStart = new Date(date);
    dayStart.setHours(0, 0, 0, 0);
    const dayEnd = new Date(date);
    dayEnd.setHours(23, 59, 59, 999);
    
    const dayTransactions = allTransactions.filter(t => {
      const transactionDate = new Date(t.datetime);
      return transactionDate >= dayStart && transactionDate <= dayEnd;
    }).length;
    
    transactionCounts.push(dayTransactions);
  }
  
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: last30Days,
      datasets: [{
        label: 'Daily Transactions',
        data: transactionCounts,
        borderColor: '#1a365d',
        backgroundColor: 'rgba(26, 54, 93, 0.1)',
        borderWidth: 3,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#f7931a',
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
        pointRadius: 6,
        pointHoverRadius: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            stepSize: 1
          },
          grid: {
            color: '#f0f0f0'
          }
        },
        x: {
          grid: {
            color: '#f0f0f0'
          }
        }
      },
      interaction: {
        intersect: false,
        mode: 'index'
      }
    }
  });
}

// Filter transactions
function filterTransactions() {
  const searchTerm = document.getElementById('searchInput').value.toLowerCase();
  const typeFilter = document.getElementById('typeFilter').value;
  const dateFilter = document.getElementById('dateFilter').value;
  const amountFilter = document.getElementById('amountFilter').value;
  const fromDate = document.getElementById('fromDate')?.value;
  const toDate = document.getElementById('toDate')?.value;
  
  filteredTransactions = allTransactions.filter(transaction => {
    // Search filter
    if (searchTerm) {
      const matchesSearch = 
        transaction.sender.toLowerCase().includes(searchTerm) ||
        transaction.receiver.toLowerCase().includes(searchTerm) ||
        transaction.purpose.toLowerCase().includes(searchTerm);
      
      if (!matchesSearch) return false;
    }
    
    // Type filter
    if (typeFilter !== 'all') {
      if (!isAdmin) {
        if (typeFilter === 'sent' && transaction.sender !== username) return false;
        if (typeFilter === 'received' && transaction.receiver !== username) return false;
      }
      if (typeFilter === 'recharge' && transaction.transaction_type !== 'recharge') return false;
      if (typeFilter === 'transfer' && transaction.transaction_type !== 'transfer') return false;
    }
    
    // Date filter
    const transactionDate = new Date(transaction.datetime);
    const today = new Date();
    
    if (dateFilter === 'today') {
      const todayStart = new Date(today);
      todayStart.setHours(0, 0, 0, 0);
      if (transactionDate < todayStart) return false;
    } else if (dateFilter === 'week') {
      const weekAgo = new Date(today);
      weekAgo.setDate(today.getDate() - 7);
      if (transactionDate < weekAgo) return false;
    } else if (dateFilter === 'month') {
      const monthAgo = new Date(today);
      monthAgo.setMonth(today.getMonth() - 1);
      if (transactionDate < monthAgo) return false;
    } else if (dateFilter === 'custom' && fromDate && toDate) {
      const from = new Date(fromDate);
      const to = new Date(toDate);
      to.setHours(23, 59, 59, 999);
      if (transactionDate < from || transactionDate > to) return false;
    }
    
    // Amount filter
    const amount = parseFloat(transaction.amount);
    if (amountFilter === 'small' && amount >= 0.01) return false;
    if (amountFilter === 'medium' && (amount < 0.01 || amount > 0.1)) return false;
    if (amountFilter === 'large' && (amount < 0.1 || amount > 1)) return false;
    if (amountFilter === 'xlarge' && amount <= 1) return false;
    
    return true;
  });
  
  currentPage = 1;
  updateTransactionDisplay();
}

// Clear all filters
function clearFilters() {
  document.getElementById('searchInput').value = '';
  document.getElementById('typeFilter').value = 'all';
  document.getElementById('dateFilter').value = 'all';
  document.getElementById('amountFilter').value = 'all';
  document.getElementById('fromDate').value = '';
  document.getElementById('toDate').value = '';
  
  document.querySelectorAll('.custom-date').forEach(input => {
    input.style.display = 'none';
  });
  
  filteredTransactions = [...allTransactions];
  currentPage = 1;
  updateTransactionDisplay();
}

// Sort transactions
function sortTransactions() {
  const sortBy = document.getElementById('sortBy').value;
  
  filteredTransactions.sort((a, b) => {
    switch (sortBy) {
      case 'date-desc':
        return new Date(b.datetime) - new Date(a.datetime);
      case 'date-asc':
        return new Date(a.datetime) - new Date(b.datetime);
      case 'amount-desc':
        return parseFloat(b.amount) - parseFloat(a.amount);
      case 'amount-asc':
        return parseFloat(a.amount) - parseFloat(b.amount);
      case 'sender-asc':
        return a.sender.localeCompare(b.sender);
      case 'receiver-asc':
        return a.receiver.localeCompare(b.receiver);
      default:
        return 0;
    }
  });
  
  updateTransactionDisplay();
}

// Toggle view between cards and table
function toggleView(view) {
  const cardsView = document.getElementById('transactions-cards');
  const tableView = document.getElementById('transactions-table');
  const cardsBtn = document.getElementById('cards-btn');
  const tableBtn = document.getElementById('table-btn');
  
  currentView = view;
  
  if (view === 'cards') {
    cardsView.style.display = 'block';
    tableView.style.display = 'none';
    cardsBtn.classList.add('active');
    tableBtn.classList.remove('active');
  } else {
    cardsView.style.display = 'none';
    tableView.style.display = 'block';
    cardsBtn.classList.remove('active');
    tableBtn.classList.add('active');
    
    populateTableView();
  }
}

// Populate table view
function populateTableView() {
  const tableBody = document.getElementById('transactionsTableBody');
  tableBody.innerHTML = '';
  
  const startIndex = (currentPage - 1) * transactionsPerPage;
  const endIndex = Math.min(startIndex + transactionsPerPage, filteredTransactions.length);
  const pageTransactions = filteredTransactions.slice(startIndex, endIndex);
  
  pageTransactions.forEach(transaction => {
    const isReceived = transaction.receiver === username;
    const row = document.createElement('tr');
    row.innerHTML = `
      <td>
        <span class="transaction-type">${isAdmin ? 'Admin' : (isReceived ? 'Received' : 'Sent')}</span>
      </td>
      <td>${isAdmin ? `${transaction.sender} → ${transaction.receiver}` : (isReceived ? transaction.sender : transaction.receiver)}</td>
      <td>
        <span class="transaction-amount ${isAdmin ? 'neutral' : (isReceived ? 'positive' : 'negative')}">
          ${isAdmin ? '' : (isReceived ? '+' : '-')}${parseFloat(transaction.amount).toFixed(6)} BTC
        </span>
      </td>
      <td>${transaction.purpose}</td>
      <td>${new Date(transaction.datetime).toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })}</td>
      <td>
        <button class="action-btn" onclick="viewTransactionDetails(${transaction.sno})" title="View Details">
          <i class="fas fa-eye"></i>
        </button>
      </td>
    `;
    
    tableBody.appendChild(row);
  });
}

// Update transaction display
function updateTransactionDisplay() {
  // Update transaction count
  document.getElementById('transactionCount').textContent = `${filteredTransactions.length} transactions`;
  
  if (currentView === 'cards') {
    updateCardsView();
  } else {
    populateTableView();
  }
  
  updatePagination();
}

// Update cards view with pagination
function updateCardsView() {
  const cardsContainer = document.getElementById('transactions-cards');
  const startIndex = (currentPage - 1) * transactionsPerPage;
  const endIndex = Math.min(startIndex + transactionsPerPage, filteredTransactions.length);
  const pageTransactions = filteredTransactions.slice(startIndex, endIndex);
  
  // Hide/show existing cards based on current page
  const allCards = cardsContainer.querySelectorAll('.transaction-card');
  allCards.forEach((card, index) => {
    card.style.display = 'none';
  });
  
  pageTransactions.forEach((transaction, index) => {
    const globalIndex = allTransactions.findIndex(t => t.sno === transaction.sno);
    const card = allCards[globalIndex];
    if (card) {
      card.style.display = 'flex';
    }
  });
}

// Update pagination
function updatePagination() {
  const totalPages = Math.ceil(filteredTransactions.length / transactionsPerPage);
  const paginationContainer = document.querySelector('.pagination-container');
  
  if (totalPages <= 1) {
    if (paginationContainer) {
      paginationContainer.style.display = 'none';
    }
    return;
  }
  
  if (paginationContainer) {
    paginationContainer.style.display = 'flex';
    
    // Update pagination info
    const startIndex = (currentPage - 1) * transactionsPerPage + 1;
    const endIndex = Math.min(currentPage * transactionsPerPage, filteredTransactions.length);
    
    document.getElementById('showingFrom').textContent = startIndex;
    document.getElementById('showingTo').textContent = endIndex;
    document.getElementById('totalTransactions').textContent = filteredTransactions.length;
    
    // Update pagination buttons
    document.getElementById('prevBtn').disabled = currentPage === 1;
    document.getElementById('nextBtn').disabled = currentPage === totalPages;
  }
}

// Pagination functions
function previousPage() {
  if (currentPage > 1) {
    currentPage--;
    updateTransactionDisplay();
  }
}

function nextPage() {
  const totalPages = Math.ceil(filteredTransactions.length / transactionsPerPage);
  if (currentPage < totalPages) {
    currentPage++;
    updateTransactionDisplay();
  }
}

// View transaction details
function viewTransactionDetails(transactionId) {
  const transaction = allTransactions.find(t => t.sno == transactionId);
  if (!transaction) return;
  
  // Populate modal with transaction details
  document.getElementById('modal-id').textContent = `#TXN${String(transaction.sno).padStart(3, '0')}`;
  document.getElementById('modal-from').textContent = transaction.sender;
  document.getElementById('modal-to').textContent = transaction.receiver;
  document.getElementById('modal-amount').textContent = `${parseFloat(transaction.amount).toFixed(6)} BTC`;
  document.getElementById('modal-purpose').textContent = transaction.purpose;
  document.getElementById('modal-datetime').textContent = new Date(transaction.datetime).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  });
  
  document.getElementById('transactionModal').style.display = 'flex';
}

// Close transaction modal
function closeTransactionModal() {
  document.getElementById('transactionModal').style.display = 'none';
}

// Export transactions
function exportTransactions() {
  const csvContent = generateCSV(filteredTransactions);
  const blob = new Blob([csvContent], { type: 'text/csv' });
  const url = window.URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.style.display = 'none';
  a.href = url;
  a.download = `bitpe-transactions-${new Date().toISOString().split('T')[0]}.csv`;
  document.body.appendChild(a);
  a.click();
  window.URL.revokeObjectURL(url);
  document.body.removeChild(a);
}

// Generate CSV content
function generateCSV(transactions) {
  const headers = ['Transaction ID', 'From', 'To', 'Amount (BTC)', 'Purpose', 'Date & Time', 'Type'];
  const csvRows = [headers.join(',')];
  
  transactions.forEach(transaction => {
    const row = [
      `TXN${String(transaction.sno).padStart(3, '0')}`,
      transaction.sender,
      transaction.receiver,
      parseFloat(transaction.amount).toFixed(8),
      `"${transaction.purpose}"`,
      new Date(transaction.datetime).toISOString(),
      transaction.transaction_type || 'transfer'
    ];
    csvRows.push(row.join(','));
  });
  
  return csvRows.join('\n');
}

// Refresh data
function refreshData() {
  const icon = document.getElementById('refresh-icon');
  icon.style.animation = 'spin 1s linear';
  
  setTimeout(() => {
    icon.style.animation = '';
    // In a real application, you would fetch new data from the server
    console.log('Data refreshed');
  }, 1000);
}

// Close modal when clicking outside
window.addEventListener('click', function(event) {
  const modal = document.getElementById('transactionModal');
  if (event.target === modal) {
    closeTransactionModal();
  }
});
</script>

<?php include 'partials/footer.php'; ?>
</body>
</html>