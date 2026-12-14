<?php
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();
$page_title = 'Recharge Wallet';
include 'partials/header.php';
?>


<!-- Main Content -->
<main class="main-content">
  <!-- Hero Section -->
  <section class="page-hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-icon">
          <i class="fas fa-wallet"></i>
        </div>
        <h1 class="hero-title">Recharge Wallet</h1>
        <p class="hero-subtitle">Add Bitcoin to your wallet instantly and securely</p>
      </div>
    </div>
  </section>

  <?php
  // CryptoAPI is now available from core.php
  
  $errors = [];
  $success = false;
  
  if (isset($_POST['submit'])) {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
      $errors[] = 'Invalid request. Please try again.';
      Security::logSecurityEvent('CSRF token validation failed on recharge request');
    } elseif (Security::isAdmin()) {
      $errors[] = "Admin can't submit recharge requests.";
    } else {
      $amount_inr = Security::sanitizeInput($_POST['balance'] ?? '');
      
      if (!Security::validateAmount($amount_inr)) {
        $errors[] = 'Please enter a valid amount (1-99999999 INR).';
      } else {
        try {
          $amount_btc = INRtoBTC($amount_inr);
          
          if ($amount_btc <= 0) {
            $errors[] = 'Invalid amount calculated.';
          } else {
            if ($db === null) {
                $errors[] = 'Database connection error. Please try again later.';
                error_log('Recharge request failed - database not available');
            } else {
                // Insert recharge request instead of instant recharge
                date_default_timezone_set(TIMEZONE);
                $datetime = date('Y-m-d H:i:s');
                
                $stmt = $db->prepare("INSERT INTO recharge_requests (username, amount_inr, amount_btc, request_date, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->bind_param("sdds", $_SESSION['username'], $amount_inr, $amount_btc, $datetime);
                
                if ($stmt->execute()) {
                  $success = true;
                  $request_id = $db->insert_id;
                  
                  // Create notification for request submission
                  $notification_stmt = $db->prepare("INSERT INTO notifications (username, title, message, type, related_type, related_id) VALUES (?, ?, ?, ?, 'recharge', ?)");
                  $notification_title = 'Recharge Request Submitted';
                  $notification_message = "Your recharge request for ₹{$amount_inr} has been submitted and is awaiting admin approval.";
                  $notification_type = 'info';
                  $notification_stmt->bind_param("ssssi", $_SESSION['username'], $notification_title, $notification_message, $notification_type, $request_id);
                  $notification_stmt->execute();
                  
                  // Send email notifications
                  require_once dirname(__DIR__) . '/src/Emailer.php';
                  try {
                    // Send confirmation email to user
                    $request_data = [
                      'id' => $request_id,
                      'username' => $_SESSION['username'],
                      'amount_inr' => $amount_inr,
                      'amount_btc' => $amount_btc,
                      'request_date' => $datetime,
                      'status' => 'pending'
                    ];
                    
                    $email_sent = sendRechargeEmailNotification($_SESSION['username'], $request_data, 'pending');
                    if ($email_sent) {
                        error_log("Confirmation email sent for request ID: $request_id");
                    }
                    
                    // Send alert email to admins
                    $admin_alert_sent = sendAdminRechargeAlert($request_data);
                    if ($admin_alert_sent) {
                        error_log("Admin alert email sent for request ID: $request_id");
                    }
                    
                  } catch (Exception $e) {
                    error_log("Email notification error for request ID: $request_id - " . $e->getMessage());
                  }
                  
                  Security::logSecurityEvent('Recharge request submitted', 'User: ' . $_SESSION['username'] . ', Amount: ' . $amount_inr . ' INR');
                  ?>
                  <div class="success-modal" id="successModal">
                    <div class="success-modal-content">
                      <div class="success-icon">
                        <i class="fas fa-clock"></i>
                      </div>
                      <h3>Recharge Request Submitted!</h3>
                      <p>Your recharge request has been submitted successfully. An admin will review and approve it soon.</p>
                      <div class="request-details">
                        <div class="detail-item">
                          <span class="detail-label">Amount:</span>
                          <span class="detail-value">₹<?php echo number_format($amount_inr, 2); ?> (≈ <?php echo number_format($amount_btc, 8); ?> BTC)</span>
                        </div>
                        <div class="detail-item">
                          <span class="detail-label">Status:</span>
                          <span class="detail-value pending">Pending Admin Approval</span>
                        </div>
                      </div>
                      <div class="modal-actions">
                        <button onclick="window.location='dashboard.php'" class="btn btn-primary">Back to Dashboard</button>
                        <button onclick="window.location='recharge.php'" class="btn btn-secondary">Submit Another Request</button>
                      </div>
                    </div>
                  </div>
                  <script>
                    document.getElementById('successModal').style.display = 'flex';
                  </script>
                  <?php
                  exit();
                } else {
                  $errors[] = 'Failed to submit recharge request. Please try again.';
                }
            }
          }
        } catch (Exception $e) {
          error_log('Recharge request error: ' . $e->getMessage());
          $errors[] = 'Request submission failed. Please try again.';
        }
      }
    }
  }
  ?>

  <!-- Recharge Section -->
  <section class="recharge-section">
    <div class="container">
      <div class="recharge-grid">
        <!-- Current Balance Card -->
        <div class="balance-card">
          <div class="card-header">
            <div class="card-icon">
              <i class="fab fa-bitcoin"></i>
            </div>
            <div class="card-title">
              <h3>Current Balance</h3>
              <p>Your Bitcoin wallet</p>
            </div>
          </div>
          <div class="card-content">
            <?php if ($db && isset($_SESSION['username'])): ?>
              <?php
              $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
              $stmt->bind_param("s", $_SESSION['username']);
              $stmt->execute();
              $result = $stmt->get_result()->fetch_assoc();
              $current_balance = $result ? $result['balance'] : 0;
              ?>
              <div class="balance-amount">
                <span class="btc-amount"><?php echo number_format($current_balance, 8); ?> BTC</span>
                <span class="inr-amount">≈ <?php echo CryptoAPI::formatINR(CryptoAPI::BTCtoINR($current_balance)); ?></span>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Recharge Form Card -->
        <div class="recharge-card">
          <div class="card-header">
            <div class="card-icon">
              <i class="fas fa-plus-circle"></i>
            </div>
            <div class="card-title">
              <h3>Add Funds</h3>
              <p>Recharge your wallet</p>
            </div>
          </div>
          <div class="card-content">
            <?php if (!empty($errors)): ?>
              <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="alert-content">
                  <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
            
            <div class="recharge-info-banner">
              <div class="info-icon">
                <i class="fas fa-info-circle"></i>
              </div>
              <div class="info-content">
                <h4>Request-Based Recharge</h4>
                <p>Submit a recharge request and wait for admin approval. Your wallet will be credited once approved.</p>
              </div>
            </div>
            
            <form class="recharge-form" method="post" id="rechargeForm">
              <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
              
              <div class="form-group">
                <label for="balance" class="form-label">
                  <i class="fas fa-rupee-sign"></i> Amount in INR
                </label>
                <div class="input-wrapper">
                  <input 
                    type="number" 
                    id="balance"
                    name="balance" 
                    class="form-control amount-input"
                    placeholder="Enter amount"
                    min="1" 
                    max="99999999" 
                    step="0.01" 
                    required
                    oninput="calculateBTC(this.value)"
                  >
                  <span class="input-currency">INR</span>
                </div>
                <div class="conversion-display" id="conversionDisplay">
                  <span class="conversion-text">≈ 0.00000000 BTC</span>
                </div>
              </div>

              <div class="quick-amounts">
                <p class="quick-amounts-label">Quick amounts:</p>
                <div class="quick-buttons">
                  <button type="button" class="btn btn-quick" onclick="setAmount(1000)">₹1,000</button>
                  <button type="button" class="btn btn-quick" onclick="setAmount(5000)">₹5,000</button>
                  <button type="button" class="btn btn-quick" onclick="setAmount(10000)">₹10,000</button>
                  <button type="button" class="btn btn-quick" onclick="setAmount(25000)">₹25,000</button>
                </div>
              </div>

              <div class="form-actions">
                <button type="submit" name="submit" class="btn btn-primary btn-recharge" id="rechargeBtn">
                  <i class="fas fa-paper-plane"></i>
                  <span>Submit Recharge Request</span>
                  <div class="btn-loading" style="display: none;">
                    <i class="fas fa-spinner fa-spin"></i>
                  </div>
                </button>
                <button type="reset" class="btn btn-secondary" onclick="resetForm()">
                  <i class="fas fa-undo"></i> Reset
                </button>
              </div>
            </form>
            
            <!-- Pending Requests Section -->
            <div class="pending-requests-section">
              <div class="section-header">
                <h4><i class="fas fa-clock"></i> Your Pending Requests</h4>
              </div>
              <div class="requests-list">
                <?php
                if ($db && isset($_SESSION['username'])) {
                  $stmt = $db->prepare("SELECT * FROM recharge_requests WHERE username = ? ORDER BY request_date DESC LIMIT 5");
                  $stmt->bind_param("s", $_SESSION['username']);
                  $stmt->execute();
                  $pending_requests = $stmt->get_result();
                  
                  if ($pending_requests->num_rows > 0) {
                    while ($request = $pending_requests->fetch_assoc()) {
                      $status_class = $request['status'];
                      $status_icon = $request['status'] == 'pending' ? 'clock' : ($request['status'] == 'approved' ? 'check-circle' : 'times-circle');
                      ?>
                      <div class="request-item status-<?php echo $status_class; ?>">
                        <div class="request-info">
                          <div class="request-amount">₹<?php echo number_format($request['amount_inr'], 2); ?></div>
                          <div class="request-btc">≈ <?php echo number_format($request['amount_btc'], 8); ?> BTC</div>
                          <div class="request-date"><?php echo date('M d, Y g:i A', strtotime($request['request_date'])); ?></div>
                        </div>
                        <div class="request-status">
                          <i class="fas fa-<?php echo $status_icon; ?>"></i>
                          <span><?php echo ucfirst($request['status']); ?></span>
                        </div>
                      </div>
                      <?php
                    }
                  } else {
                    echo '<p class="no-requests">No recent recharge requests</p>';
                  }
                }
                ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Exchange Rate Card -->
        <div class="rate-card">
          <div class="card-header">
            <div class="card-icon pulse">
              <i class="fas fa-chart-line"></i>
            </div>
            <div class="card-title">
              <h3>Current Rate</h3>
              <p>Live Bitcoin price</p>
            </div>
          </div>
          <div class="card-content">
            <div class="rate-display">
              <?php
              $current_rate = CryptoAPI::formatINR(CryptoAPI::BTCtoINR(1));
              ?>
              <div class="rate-amount">
                <span class="rate-value">1 BTC = <?php echo $current_rate; ?></span>
              </div>
              <div class="rate-info">
                <span class="rate-update"><i class="fas fa-sync-alt"></i> Updates every 5 minutes</span>
                <span class="rate-status"><i class="fas fa-circle text-success"></i> Live</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
<!-- Recharge Page Styles -->
<style>
.page-hero {
  background: var(--gradient-primary);
  padding: 2rem 0;
  margin-top: -80px;
  padding-top: calc(80px + 2rem);
  color: white;
}

.hero-content {
  text-align: center;
  max-width: 600px;
  margin: 0 auto;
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

.recharge-section {
  padding: 4rem 0;
  background: var(--gray-50);
}

.recharge-grid {
  display: grid;
  grid-template-columns: 1fr 2fr 1fr;
  gap: 2rem;
  align-items: start;
}

.balance-card,
.recharge-card,
.rate-card {
  background: white;
  border-radius: 20px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.balance-card:hover,
.rate-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
}

.card-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 2rem 2rem 1rem;
}

.card-icon {
  width: 60px;
  height: 60px;
  background: var(--gradient-accent);
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  box-shadow: 0 8px 25px rgba(247, 147, 26, 0.3);
}

.card-icon.pulse {
  animation: pulse 2s infinite;
}

.card-title h3 {
  font-size: 1.3rem;
  font-weight: 700;
  margin: 0 0 0.25rem 0;
  color: var(--gray-800);
}

.card-title p {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin: 0;
}

.card-content {
  padding: 0 2rem 2rem;
}

.balance-amount {
  text-align: center;
  padding: 1.5rem 0;
}

.btc-amount {
  display: block;
  font-size: 2rem;
  font-weight: 700;
  color: var(--accent-color);
  margin-bottom: 0.5rem;
}

.inr-amount {
  font-size: 1.1rem;
  color: var(--gray-600);
}

.recharge-form {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.input-wrapper {
  position: relative;
}

.amount-input {
  padding-right: 4rem;
  font-size: 1.2rem;
  font-weight: 600;
  text-align: right;
}

.input-currency {
  position: absolute;
  right: 1rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--gray-500);
  font-weight: 600;
  pointer-events: none;
}

.conversion-display {
  margin-top: 0.5rem;
  padding: 0.75rem;
  background: var(--gray-100);
  border-radius: 8px;
  text-align: center;
}

.conversion-text {
  font-size: 0.9rem;
  color: var(--gray-600);
  font-weight: 500;
}

.quick-amounts {
  margin: 1rem 0;
}

.quick-amounts-label {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin-bottom: 0.75rem;
}

.quick-buttons {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.5rem;
}

.btn-quick {
  padding: 0.5rem 1rem;
  border: 2px solid var(--gray-200);
  background: white;
  color: var(--gray-700);
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 500;
  transition: all 0.3s ease;
  cursor: pointer;
}

.btn-quick:hover {
  border-color: var(--accent-color);
  color: var(--accent-color);
  background: rgba(247, 147, 26, 0.05);
}

.form-actions {
  display: flex;
  gap: 1rem;
}

.btn-recharge {
  flex: 1;
  padding: 1rem 2rem;
  font-size: 1.1rem;
  font-weight: 600;
  position: relative;
  overflow: hidden;
}

.btn-recharge:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.btn-loading {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
}

.rate-display {
  text-align: center;
  padding: 1rem 0;
}

.rate-amount {
  margin-bottom: 1rem;
}

.rate-value {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--primary-color);
}

.rate-info {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.8rem;
  color: var(--gray-500);
}

.rate-status .fas {
  font-size: 0.6rem;
  margin-right: 0.25rem;
}

.success-modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.8);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 10000;
  backdrop-filter: blur(10px);
}

.success-modal-content {
  background: white;
  padding: 3rem;
  border-radius: 20px;
  text-align: center;
  max-width: 400px;
  width: 90%;
  animation: modalSlideIn 0.5s ease;
}

.success-icon {
  width: 80px;
  height: 80px;
  background: #FF9800;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  margin: 0 auto 1.5rem;
  animation: scaleIn 0.6s ease 0.3s both;
}

.request-details {
  background: var(--gray-50);
  border-radius: 15px;
  padding: 1.5rem;
  margin: 1.5rem 0;
  text-align: left;
}

.detail-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.75rem;
}

.detail-item:last-child {
  margin-bottom: 0;
}

.detail-label {
  font-weight: 600;
  color: var(--gray-700);
}

.detail-value {
  font-weight: 700;
  color: var(--primary-color);
}

.detail-value.pending {
  color: #FF9800;
}

.modal-actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
  margin-top: 2rem;
}

.recharge-info-banner {
  background: linear-gradient(135deg, rgba(26, 54, 93, 0.1), rgba(247, 147, 26, 0.1));
  border: 1px solid rgba(26, 54, 93, 0.2);
  border-radius: 15px;
  padding: 1.5rem;
  margin-bottom: 2rem;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.info-icon {
  width: 50px;
  height: 50px;
  background: var(--primary-color);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  flex-shrink: 0;
}

.info-content h4 {
  font-size: 1.1rem;
  font-weight: 700;
  margin-bottom: 0.25rem;
  color: var(--primary-color);
}

.info-content p {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin: 0;
}

.pending-requests-section {
  margin-top: 3rem;
  padding-top: 2rem;
  border-top: 2px solid var(--gray-200);
}

.section-header h4 {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--gray-800);
  margin-bottom: 1.5rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.section-header h4 i {
  color: #FF9800;
}

.requests-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.request-item {
  background: white;
  border: 2px solid var(--gray-200);
  border-radius: 15px;
  padding: 1.5rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  transition: all 0.3s ease;
}

.request-item.status-pending {
  border-color: #FF9800;
  background: rgba(255, 152, 0, 0.05);
}

.request-item.status-approved {
  border-color: #4CAF50;
  background: rgba(76, 175, 80, 0.05);
}

.request-item.status-rejected {
  border-color: #f44336;
  background: rgba(244, 67, 54, 0.05);
}

.request-info {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.request-amount {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--gray-800);
}

.request-btc {
  font-size: 0.9rem;
  color: var(--gray-600);
}

.request-date {
  font-size: 0.8rem;
  color: var(--gray-500);
}

.request-status {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
}

.request-status i {
  font-size: 1.2rem;
}

.status-pending .request-status {
  color: #FF9800;
}

.status-approved .request-status {
  color: #4CAF50;
}

.status-rejected .request-status {
  color: #f44336;
}

.no-requests {
  text-align: center;
  color: var(--gray-500);
  font-style: italic;
  padding: 2rem;
  margin: 0;
}

.success-modal-content h3 {
  font-size: 1.5rem;
  margin-bottom: 1rem;
  color: var(--gray-800);
}

.success-modal-content p {
  color: var(--gray-600);
  margin-bottom: 2rem;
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

@keyframes scaleIn {
  from {
    transform: scale(0);
  }
  to {
    transform: scale(1);
  }
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

/* Responsive Design */
@media (max-width: 1200px) {
  .recharge-grid {
    grid-template-columns: 1fr;
    gap: 2rem;
  }
  
  .balance-card,
  .rate-card {
    order: -1;
  }
  
  .modal-actions {
    flex-direction: column;
  }
  
  .request-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .request-status {
    align-self: flex-end;
  }
}

@media (max-width: 768px) {
  .hero-title {
    font-size: 2rem;
  }
  
  .recharge-section {
    padding: 2rem 0;
  }
  
  .card-header,
  .card-content {
    padding-left: 1.5rem;
    padding-right: 1.5rem;
  }
  
  .form-actions {
    flex-direction: column;
  }
  
  .quick-buttons {
    grid-template-columns: 1fr;
  }
}
</style>

<script>
function calculateBTC(inrAmount) {
  if (inrAmount && inrAmount > 0) {
    fetch('../php/APIOptimized.php?action=convert&amount=' + inrAmount + '&from=inr&to=btc')
      .then(response => response.json())
      .then(data => {
        const btcAmount = parseFloat(data.amount || 0);
        document.getElementById('conversionDisplay').innerHTML = 
          '<span class="conversion-text">≈ ' + btcAmount.toFixed(8) + ' BTC</span>';
      })
      .catch(error => {
        console.error('Conversion error:', error);
      });
  } else {
    document.getElementById('conversionDisplay').innerHTML = 
      '<span class="conversion-text">≈ 0.00000000 BTC</span>';
  }
}

function setAmount(amount) {
  const input = document.getElementById('balance');
  input.value = amount;
  calculateBTC(amount);
  
  // Add visual feedback
  input.style.background = 'rgba(247, 147, 26, 0.1)';
  setTimeout(() => {
    input.style.background = '';
  }, 300);
}

function resetForm() {
  document.getElementById('conversionDisplay').innerHTML = 
    '<span class="conversion-text">≈ 0.00000000 BTC</span>';
}

// Form submission with loading state
document.getElementById('rechargeForm').addEventListener('submit', function(e) {
  const submitBtn = document.getElementById('rechargeBtn');
  const btnText = submitBtn.querySelector('span');
  const btnLoading = submitBtn.querySelector('.btn-loading');
  
  submitBtn.disabled = true;
  btnText.style.opacity = '0';
  btnLoading.style.display = 'block';
});

// Auto-calculate on page load if amount is preset
window.addEventListener('load', function() {
  const amountInput = document.getElementById('balance');
  if (amountInput.value) {
    calculateBTC(amountInput.value);
  }
});
</script>

<?php include 'partials/footer.php'; ?>
</body>
</html>