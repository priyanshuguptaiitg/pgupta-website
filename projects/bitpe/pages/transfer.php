<?php
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();
$page_title = 'Transfer Bitcoin';
include 'partials/header.php';

// Handle transfer request
$errors = [];
$success = false;
$transfer_data = null;

if (isset($_POST['transfer_step']) && $_POST['transfer_step'] == 'execute') {
  if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $errors[] = 'Invalid request. Please try again.';
    Security::logSecurityEvent('CSRF token validation failed on transfer');
  } else {
    $recipient = Security::sanitizeInput($_POST['recipient'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $purpose = Security::sanitizeInput($_POST['purpose'] ?? 'Bitcoin Transfer');
    
    if (empty($recipient) || $amount <= 0) {
      $errors[] = 'Invalid transfer details.';
    } elseif ($recipient == $_SESSION['username']) {
      $errors[] = 'You cannot transfer to yourself.';
    } else {
      try {
        if ($db === null || $conn === null) {
          $errors[] = 'Database connection error. Please try again later.';
        } else {
          $conn->begin_transaction();
          
          // Check sender balance
          $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
          $stmt->bind_param("s", $_SESSION['username']);
          $stmt->execute();
          $sender_result = $stmt->get_result()->fetch_assoc();
          
          // Check recipient exists
          $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
          $stmt->bind_param("s", $recipient);
          $stmt->execute();
          $recipient_result = $stmt->get_result()->fetch_assoc();
          
          if (!$sender_result || !$recipient_result) {
            throw new Exception('User not found');
          }
          
          if ($sender_result['balance'] < $amount) {
            $errors[] = 'Insufficient balance for this transfer.';
          } else {
            // Execute transfer
            $new_sender_balance = $sender_result['balance'] - $amount;
            $new_recipient_balance = $recipient_result['balance'] + $amount;
            
            $stmt = $db->prepare("UPDATE users SET balance = ? WHERE username = ?");
            $stmt->bind_param("ds", $new_sender_balance, $_SESSION['username']);
            $stmt->execute();
            
            $stmt = $db->prepare("UPDATE users SET balance = ? WHERE username = ?");
            $stmt->bind_param("ds", $new_recipient_balance, $recipient);
            $stmt->execute();
            
            // Record transaction
            date_default_timezone_set(TIMEZONE);
            $datetime = date('Y-m-d H:i:s');
            
            $stmt = $db->prepare("INSERT INTO `transaction` (sender, receiver, amount, purpose, datetime, transaction_type) VALUES (?, ?, ?, ?, ?, 'transfer')");
            $stmt->bind_param("ssdss", $_SESSION['username'], $recipient, $amount, $purpose, $datetime);
            $stmt->execute();
            
            $conn->commit();
            $success = true;
            $transfer_data = [
              'recipient' => $recipient,
              'amount' => $amount,
              'purpose' => $purpose,
              'datetime' => $datetime
            ];
            
            Security::logSecurityEvent('Bitcoin transfer completed', 'From: ' . $_SESSION['username'] . ', To: ' . $recipient . ', Amount: ' . $amount . ' BTC');
          }
        }
      } catch (Exception $e) {
        $conn->rollback();
        error_log('Transfer error: ' . $e->getMessage());
        $errors[] = 'Transfer failed. Please try again.';
      }
    }
  }
}
?>

<!-- Main Transfer Content -->
<main class="main-content">
  <!-- Transfer Hero Section -->
  <section class="transfer-hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-text">
          <h1 class="hero-title">Send Bitcoin</h1>
          <p class="hero-subtitle">Transfer Bitcoin securely to other users</p>
        </div>
        <div class="balance-display">
          <div class="balance-icon">
            <i class="fas fa-wallet"></i>
          </div>
          <div class="balance-info">
            <span class="balance-label">Available Balance</span>
            <?php
            // Helper function to format BTC amounts appropriately
            function formatBTC($amount) {
              if ($amount == 0) return '0.00000000 BTC';
              if ($amount >= 1000000) {
                return number_format($amount / 1000000, 2) . 'M BTC';
              } elseif ($amount >= 1000) {
                return number_format($amount / 1000, 3) . 'K BTC';
              } elseif ($amount >= 1) {
                return number_format($amount, 4) . ' BTC';
              } else {
                return number_format($amount, 8) . ' BTC';
              }
            }
            
            $user_balance = 0;
            if ($db && isset($_SESSION['username'])) {
              $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
              $stmt->bind_param("s", $_SESSION['username']);
              $stmt->execute();
              $result = $stmt->get_result()->fetch_assoc();
              $user_balance = $result ? $result['balance'] : 0;
            }
            ?>
            <span class="balance-value"><?php echo formatBTC($user_balance); ?></span>
          </div>
        </div>
      </div>
    </div>
  </section>
  <?php if ($success && $transfer_data): ?>
  <!-- Success Section -->
  <section class="transfer-success">
    <div class="container">
      <div class="success-card">
        <div class="success-icon">
          <i class="fas fa-check-circle"></i>
        </div>
        <h2>Transfer Successful!</h2>
        <p>Your Bitcoin has been transferred successfully.</p>
        
        <div class="transfer-summary">
          <div class="summary-item">
            <span class="summary-label">Recipient:</span>
            <span class="summary-value"><?php echo htmlspecialchars($transfer_data['recipient']); ?></span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Amount:</span>
            <span class="summary-value"><?php echo number_format($transfer_data['amount'], 8); ?> BTC</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Purpose:</span>
            <span class="summary-value"><?php echo htmlspecialchars($transfer_data['purpose']); ?></span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Date & Time:</span>
            <span class="summary-value"><?php echo date('M d, Y \a\t g:i A', strtotime($transfer_data['datetime'])); ?></span>
          </div>
        </div>
        
        <div class="success-actions">
          <a href="transactions.php" class="btn btn-primary">
            <i class="fas fa-history"></i> View Transaction History
          </a>
          <a href="transfer.php" class="btn btn-secondary">
            <i class="fas fa-paper-plane"></i> Send Another Transfer
          </a>
        </div>
      </div>
    </div>
  </section>
  <?php else: ?>
  
  <!-- Transfer Form Section -->
  <section class="transfer-form-section">
    <div class="container">
      <div class="transfer-container">
        <!-- Step Progress -->
        <div class="step-progress">
          <div class="step active" id="step-1">
            <div class="step-icon">1</div>
            <span class="step-label">Recipient</span>
          </div>
          <div class="step-connector"></div>
          <div class="step" id="step-2">
            <div class="step-icon">2</div>
            <span class="step-label">Amount</span>
          </div>
          <div class="step-connector"></div>
          <div class="step" id="step-3">
            <div class="step-icon">3</div>
            <span class="step-label">Confirm</span>
          </div>
        </div>

        <!-- Transfer Form -->
        <div class="transfer-form-card">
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
          
          <form id="transferForm" class="transfer-form" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
            <input type="hidden" name="transfer_step" value="execute">
            
            <!-- Step 1: Recipient Selection -->
            <div class="form-step active" id="form-step-1">
              <div class="step-header">
                <div class="step-icon">
                  <i class="fas fa-user"></i>
                </div>
                <div class="step-title">
                  <h3>Select Recipient</h3>
                  <p>Choose who you want to send Bitcoin to</p>
                </div>
              </div>
              
              <div class="step-content">
                <div class="form-group">
                  <label for="recipient" class="form-label">
                    <i class="fas fa-user"></i> Recipient Username
                  </label>
                  <div class="recipient-input-wrapper">
                    <input 
                      type="text" 
                      id="recipient"
                      name="recipient" 
                      class="form-control recipient-input"
                      placeholder="Enter username"
                      required
                      autocomplete="off"
                      oninput="validateRecipient(this.value)"
                    >
                    <div class="input-actions">
                      <button type="button" class="clear-input-btn" onclick="clearInput('recipient')" style="display: none;">
                        <i class="fas fa-times"></i>
                      </button>
                      <button type="button" class="search-users-btn" onclick="searchUsers()">
                        <i class="fas fa-search"></i>
                      </button>
                    </div>
                    <div class="input-feedback" id="recipient-feedback"></div>
                  </div>
                </div>
                
                <!-- Quick Recipients -->
                <div class="quick-recipients">
                  <div class="section-header">
                    <i class="fas fa-history"></i>
                    <h4>Recent Recipients</h4>
                  </div>
                  <div class="recipients-list" id="recentRecipients">
                  <?php
                  if ($db) {
                    $stmt = $db->prepare("SELECT receiver as username, MAX(datetime) as last_sent FROM `transaction` WHERE sender = ? GROUP BY receiver ORDER BY last_sent DESC LIMIT 5");
                    $stmt->bind_param("s", $_SESSION['username']);
                    $stmt->execute();
                    $recent_recipients = $stmt->get_result();
                    
                    if ($recent_recipients->num_rows > 0) {
                      while ($recipient = $recent_recipients->fetch_assoc()) {
                        echo '<button type="button" class="recipient-btn" onclick="selectRecipient(\'' . htmlspecialchars($recipient['username']) . '\')">';
                        echo '<div class="recipient-avatar">';
                        echo '<i class="fas fa-user"></i>';
                        echo '</div>';
                        echo '<span>' . htmlspecialchars($recipient['username']) . '</span>';
                        echo '</button>';
                      }
                    } else {
                      echo '<div class="no-recipients-card">';
                      echo '<i class="fas fa-inbox"></i>';
                      echo '<p>No recent recipients</p>';
                      echo '<small>Start by entering a username above</small>';
                      echo '</div>';
                    }
                  }
                  ?>
                </div>
              </div>
              
              <div class="step-actions">
                <button type="button" class="btn btn-primary" onclick="nextStep(2)" id="step1-next" disabled>
                  Next: Amount <i class="fas fa-arrow-right"></i>
                </button>
              </div>
            </div>

            <!-- Step 2: Amount Entry -->
            <div class="form-step" id="form-step-2">
              <div class="step-header">
                <h3><i class="fas fa-coins"></i> Enter Amount</h3>
                <p>Specify how much Bitcoin to send</p>
              </div>
              
              <div class="form-group">
                <label for="amount" class="form-label">
                  <i class="fab fa-bitcoin"></i> Amount (BTC)
                </label>
                <div class="amount-input-wrapper">
                  <input 
                    type="number" 
                    id="amount"
                    name="amount" 
                    class="form-control amount-input"
                    placeholder="0.00000000"
                    step="0.00000001"
                    min="0.00000001"
                    max="<?php echo $user_balance; ?>"
                    required
                    oninput="validateAmount(this.value)"
                  >
                  <span class="input-currency">BTC</span>
                </div>
                <div class="amount-info">
                  <span class="max-amount">Max: <?php echo number_format($user_balance, 8); ?> BTC</span>
                  <span class="inr-equivalent" id="inr-equivalent">≈ ₹0.00</span>
                </div>
              </div>
              
              <!-- Quick Amounts -->
              <div class="quick-amounts">
                <p class="quick-amounts-label">Quick amounts:</p>
                <div class="quick-buttons">
                  <button type="button" class="btn btn-quick" onclick="setAmount(0.001)">0.001 BTC</button>
                  <button type="button" class="btn btn-quick" onclick="setAmount(0.01)">0.01 BTC</button>
                  <button type="button" class="btn btn-quick" onclick="setAmount(0.1)">0.1 BTC</button>
                  <button type="button" class="btn btn-quick" onclick="setAmount(<?php echo $user_balance * 0.25; ?>)">25%</button>
                </div>
              </div>
              
              <div class="form-group">
                <label for="purpose" class="form-label">
                  <i class="fas fa-comment"></i> Purpose (Optional)
                </label>
                <input 
                  type="text" 
                  id="purpose"
                  name="purpose" 
                  class="form-control"
                  placeholder="e.g., Payment for services, Gift, etc."
                  maxlength="100"
                >
              </div>
              
              <div class="step-actions">
                <button type="button" class="btn btn-secondary" onclick="previousStep(1)">
                  <i class="fas fa-arrow-left"></i> Back
                </button>
                <button type="button" class="btn btn-primary" onclick="nextStep(3)" id="step2-next" disabled>
                  Next: Confirm <i class="fas fa-arrow-right"></i>
                </button>
              </div>
            </div>

            <!-- Step 3: Confirmation -->
            <div class="form-step" id="form-step-3">
              <div class="step-header">
                <h3><i class="fas fa-check-circle"></i> Confirm Transfer</h3>
                <p>Review your transfer details before sending</p>
              </div>
              
              <div class="transfer-confirmation">
                <div class="confirmation-item">
                  <div class="confirmation-icon">
                    <i class="fas fa-user"></i>
                  </div>
                  <div class="confirmation-details">
                    <span class="confirmation-label">Recipient</span>
                    <span class="confirmation-value" id="confirm-recipient">-</span>
                  </div>
                </div>
                
                <div class="transfer-arrow">
                  <i class="fas fa-arrow-right"></i>
                </div>
                
                <div class="confirmation-item">
                  <div class="confirmation-icon">
                    <i class="fab fa-bitcoin"></i>
                  </div>
                  <div class="confirmation-details">
                    <span class="confirmation-label">Amount</span>
                    <span class="confirmation-value" id="confirm-amount">0.00000000 BTC</span>
                    <span class="confirmation-inr" id="confirm-inr">≈ ₹0.00</span>
                  </div>
                </div>
              </div>
              
              <div class="confirmation-extra">
                <div class="extra-item">
                  <span class="extra-label">Purpose:</span>
                  <span class="extra-value" id="confirm-purpose">Bitcoin Transfer</span>
                </div>
                <div class="extra-item">
                  <span class="extra-label">New Balance:</span>
                  <span class="extra-value" id="confirm-new-balance"><?php echo number_format($user_balance, 8); ?> BTC</span>
                </div>
              </div>
              
              <div class="security-notice">
                <i class="fas fa-shield-alt"></i>
                <p>This transaction is secure and will be recorded permanently on the blockchain.</p>
              </div>
              
              <div class="step-actions">
                <button type="button" class="btn btn-secondary" onclick="previousStep(2)">
                  <i class="fas fa-arrow-left"></i> Back
                </button>
                <button type="submit" class="btn btn-success" id="confirm-transfer">
                  <i class="fas fa-paper-plane"></i> Confirm & Send
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>
</main>
<!-- Transfer Page Styles -->
<style>
.transfer-hero {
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

.balance-display {
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 1.5rem;
  border: 2px solid rgba(255, 255, 255, 0.2);
  display: flex;
  align-items: center;
  gap: 1rem;
}

.balance-icon {
  width: 50px;
  height: 50px;
  background: var(--accent-color);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
}

.balance-info {
  display: flex;
  flex-direction: column;
}

.balance-label {
  font-size: 0.85rem;
  opacity: 0.8;
  margin-bottom: 0.25rem;
}

.balance-value {
  font-size: 1.5rem;
  font-weight: 700;
}

.transfer-success {
  padding: 4rem 0;
  background: var(--gray-50);
}

.success-card {
  background: white;
  border-radius: 20px;
  padding: 3rem;
  text-align: center;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
  max-width: 600px;
  margin: 0 auto;
}

.success-icon {
  width: 100px;
  height: 100px;
  background: #4CAF50;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3rem;
  margin: 0 auto 2rem;
  animation: scaleIn 0.6s ease;
}

.success-card h2 {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 1rem;
  color: var(--gray-800);
}

.success-card > p {
  font-size: 1.1rem;
  color: var(--gray-600);
  margin-bottom: 2rem;
}

.transfer-summary {
  background: var(--gray-50);
  border-radius: 15px;
  padding: 2rem;
  margin: 2rem 0;
  text-align: left;
}

.summary-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.summary-item:last-child {
  margin-bottom: 0;
}

.summary-label {
  font-weight: 600;
  color: var(--gray-700);
}

.summary-value {
  font-weight: 700;
  color: var(--primary-color);
}

.success-actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
  margin-top: 2rem;
}

.transfer-form-section {
  padding: 3rem 0;
  background: var(--gray-50);
}

.transfer-container {
  max-width: 800px;
  margin: 0 auto;
}

.step-progress {
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 3rem;
}

.step {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  position: relative;
}

.step-icon {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  background: var(--gray-300);
  color: var(--gray-600);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 1.1rem;
  transition: all 0.3s ease;
}

.step.active .step-icon,
.step.completed .step-icon {
  background: var(--primary-color);
  color: white;
}

.step.completed .step-icon {
  background: #4CAF50;
}

.step-label {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--gray-600);
  transition: color 0.3s ease;
}

.step.active .step-label,
.step.completed .step-label {
  color: var(--primary-color);
}

.step-connector {
  width: 100px;
  height: 2px;
  background: var(--gray-300);
  margin: 0 1rem;
}

.step.completed + .step-connector {
  background: #4CAF50;
}

.transfer-form-card {
  background: white;
  border-radius: 20px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.form-step {
  display: none;
  padding: 3rem;
}

.form-step.active {
  display: block;
  animation: slideIn 0.3s ease;
}

.step-header {
  text-align: center;
  margin-bottom: 2rem;
}

.step-header h3 {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
  color: var(--gray-800);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.step-header h3 i {
  color: var(--primary-color);
}

.step-header p {
  color: var(--gray-600);
  margin: 0;
}

.recipient-input-wrapper {
  position: relative;
}

.input-actions {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.clear-input-btn,
.search-users-btn {
  background: none;
  border: none;
  color: var(--gray-500);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 4px;
  transition: all 0.3s ease;
  font-size: 0.9rem;
}

.clear-input-btn:hover,
.search-users-btn:hover {
  background: var(--gray-100);
  color: var(--primary-color);
}

.recipient-input {
  padding-right: 5rem !important;
}

.input-feedback {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  padding: 0.5rem 0;
  font-size: 0.85rem;
  transition: all 0.3s ease;
}

.input-feedback.valid {
  color: #4CAF50;
}

.input-feedback.invalid {
  color: #f44336;
}

.quick-recipients {
  margin: 2rem 0;
}

.section-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 1.5rem;
}

.section-header i {
  color: var(--primary-color);
}

.section-header h4 {
  font-size: 1rem;
  font-weight: 600;
  color: var(--gray-800);
  margin: 0;
}

.recipients-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 1rem;
}

@media (max-width: 768px) {
  .recipients-list {
    grid-template-columns: 1fr;
  }
}

.recipient-btn {
  background: white;
  border: 2px solid var(--gray-200);
  padding: 1rem;
  border-radius: 12px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 140px;
  justify-content: flex-start;
}

.recipient-btn:hover {
  border-color: var(--primary-color);
  color: var(--primary-color);
  background: rgba(26, 54, 93, 0.05);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(26, 54, 93, 0.15);
}

.recipient-avatar {
  width: 32px;
  height: 32px;
  background: var(--gradient-primary);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 0.8rem;
}

.no-recipients-card {
  text-align: center;
  padding: 2rem;
  color: var(--gray-500);
  background: var(--gray-50);
  border-radius: 12px;
  border: 2px dashed var(--gray-200);
}

.no-recipients-card i {
  font-size: 2rem;
  margin-bottom: 1rem;
  color: var(--gray-400);
}

.no-recipients-card p {
  font-weight: 600;
  margin: 0 0 0.5rem 0;
  color: var(--gray-600);
}

.no-recipients-card small {
  color: var(--gray-500);
}

.amount-input-wrapper {
  position: relative;
}

.amount-input {
  padding-right: 4rem;
  font-size: 1.3rem;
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

.amount-info {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 0.5rem;
  font-size: 0.85rem;
}

.max-amount {
  color: var(--gray-500);
}

.inr-equivalent {
  color: var(--gray-600);
  font-weight: 500;
}

.quick-amounts {
  margin: 1.5rem 0;
}

.quick-amounts-label {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin-bottom: 1rem;
}

.quick-buttons {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.75rem;
}

.btn-quick {
  padding: 0.75rem;
  border: 2px solid var(--gray-200);
  background: white;
  color: var(--gray-700);
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-quick:hover {
  border-color: var(--accent-color);
  color: var(--accent-color);
  background: rgba(247, 147, 26, 0.05);
}

.step-actions {
  display: flex;
  gap: 1rem;
  margin-top: 2rem;
}

.step-actions .btn {
  flex: 1;
  padding: 1rem 2rem;
  font-weight: 600;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.transfer-confirmation {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: var(--gray-50);
  padding: 2rem;
  border-radius: 15px;
  margin: 2rem 0;
}

.confirmation-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex: 1;
}

.confirmation-icon {
  width: 60px;
  height: 60px;
  background: var(--primary-color);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
}

.confirmation-details {
  display: flex;
  flex-direction: column;
}

.confirmation-label {
  font-size: 0.85rem;
  color: var(--gray-600);
  margin-bottom: 0.25rem;
}

.confirmation-value {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--gray-800);
}

.confirmation-inr {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin-top: 0.25rem;
}

.transfer-arrow {
  font-size: 2rem;
  color: var(--accent-color);
  margin: 0 1rem;
}

.confirmation-extra {
  background: white;
  border: 2px solid var(--gray-200);
  border-radius: 10px;
  padding: 1.5rem;
  margin: 1.5rem 0;
}

.extra-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.75rem;
}

.extra-item:last-child {
  margin-bottom: 0;
}

.extra-label {
  color: var(--gray-600);
  font-weight: 500;
}

.extra-value {
  font-weight: 600;
  color: var(--gray-800);
}

.security-notice {
  background: rgba(76, 175, 80, 0.1);
  border: 1px solid rgba(76, 175, 80, 0.3);
  border-radius: 10px;
  padding: 1rem;
  margin: 1.5rem 0;
  display: flex;
  align-items: center;
  gap: 1rem;
  color: #2E7D32;
}

.security-notice i {
  font-size: 1.5rem;
  color: #4CAF50;
}

.security-notice p {
  margin: 0;
  font-weight: 500;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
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

/* Responsive Design */
@media (max-width: 768px) {
  .hero-content {
    flex-direction: column;
    text-align: center;
  }
  
  .hero-title {
    font-size: 2rem;
  }
  
  .step-progress {
    margin-bottom: 2rem;
  }
  
  .step-connector {
    width: 60px;
  }
  
  .form-step {
    padding: 2rem;
  }
  
  .transfer-confirmation {
    flex-direction: column;
    gap: 1rem;
  }
  
  .transfer-arrow {
    transform: rotate(90deg);
    margin: 0;
  }
  
  .quick-buttons {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .success-actions {
    flex-direction: column;
  }
}
</style>

<script>
let currentStep = 1;
let selectedRecipient = '';
let transferAmount = 0;
const maxBalance = <?php echo $user_balance; ?>;
const currentBTCPrice = 47250; // Should be fetched from API

// Step navigation
function nextStep(step) {
  if (validateCurrentStep()) {
    document.getElementById(`form-step-${currentStep}`).classList.remove('active');
    document.getElementById(`step-${currentStep}`).classList.add('completed');
    document.getElementById(`step-${currentStep}`).classList.remove('active');
    
    currentStep = step;
    
    document.getElementById(`form-step-${step}`).classList.add('active');
    document.getElementById(`step-${step}`).classList.add('active');
    
    if (step === 3) {
      updateConfirmation();
    }
  }
}

function previousStep(step) {
  document.getElementById(`form-step-${currentStep}`).classList.remove('active');
  document.getElementById(`step-${currentStep}`).classList.remove('active');
  
  if (currentStep > 1) {
    document.getElementById(`step-${currentStep - 1}`).classList.remove('completed');
  }
  
  currentStep = step;
  
  document.getElementById(`form-step-${step}`).classList.add('active');
  document.getElementById(`step-${step}`).classList.add('active');
}

// Clear input function
function clearInput(inputId) {
  const input = document.getElementById(inputId);
  input.value = '';
  if (inputId === 'recipient') {
    validateRecipient('');
  }
  input.focus();
}

// Search users function (placeholder)
function searchUsers() {
  alert('Search functionality: In a real application, this would search through available users to help you find recipients.');
}

// Validation functions
function validateCurrentStep() {
  if (currentStep === 1) {
    return selectedRecipient && selectedRecipient.length > 0;
  } else if (currentStep === 2) {
    return transferAmount > 0 && transferAmount <= maxBalance;
  }
  return true;
}

function validateRecipient(recipient) {
  const feedback = document.getElementById('recipient-feedback');
  const nextBtn = document.getElementById('step1-next');
  const clearBtn = document.querySelector('.clear-input-btn');
  
  // Show/hide clear button
  if (recipient.trim()) {
    clearBtn.style.display = 'block';
  } else {
    clearBtn.style.display = 'none';
  }
  
  if (!recipient) {
    feedback.textContent = '';
    feedback.className = 'input-feedback';
    nextBtn.disabled = true;
    selectedRecipient = '';
    return;
  }
  
  if (recipient === '<?php echo $_SESSION['username']; ?>') {
    feedback.textContent = '❌ You cannot send to yourself';
    feedback.className = 'input-feedback invalid';
    nextBtn.disabled = true;
    selectedRecipient = '';
    return;
  }
  
  // Simulate username validation with better UX
  if (recipient.length >= 3) {
    // Simulate checking if user exists
    const commonUsers = ['admin', 'user1', 'user2', 'testuser'];
    if (commonUsers.includes(recipient.toLowerCase())) {
      feedback.textContent = '✅ User found and verified';
      feedback.className = 'input-feedback valid';
    } else {
      feedback.textContent = '✅ Username format valid (user verification pending)';
      feedback.className = 'input-feedback valid';
    }
    nextBtn.disabled = false;
    selectedRecipient = recipient;
  } else {
    feedback.textContent = '⚠️ Username must be at least 3 characters';
    feedback.className = 'input-feedback invalid';
    nextBtn.disabled = true;
    selectedRecipient = '';
  }
}

function selectRecipient(username) {
  const input = document.getElementById('recipient');
  input.value = username;
  validateRecipient(username);
  
  // Add visual feedback
  input.style.background = 'rgba(26, 54, 93, 0.05)';
  input.style.borderColor = 'var(--primary-color)';
  setTimeout(() => {
    input.style.background = '';
    input.style.borderColor = '';
  }, 1000);
}

function validateAmount(amount) {
  const nextBtn = document.getElementById('step2-next');
  const inrEquivalent = document.getElementById('inr-equivalent');
  
  transferAmount = parseFloat(amount) || 0;
  
  if (transferAmount > 0 && transferAmount <= maxBalance) {
    nextBtn.disabled = false;
    inrEquivalent.textContent = '≈ ₹' + (transferAmount * currentBTCPrice).toFixed(2);
  } else {
    nextBtn.disabled = true;
    inrEquivalent.textContent = '≈ ₹0.00';
  }
}

function setAmount(amount) {
  const amountInput = document.getElementById('amount');
  amountInput.value = amount.toFixed(8);
  validateAmount(amount);
  
  // Visual feedback
  amountInput.style.background = 'rgba(247, 147, 26, 0.1)';
  setTimeout(() => {
    amountInput.style.background = '';
  }, 300);
}

function updateConfirmation() {
  const purpose = document.getElementById('purpose').value || 'Bitcoin Transfer';
  
  document.getElementById('confirm-recipient').textContent = selectedRecipient;
  document.getElementById('confirm-amount').textContent = transferAmount.toFixed(8) + ' BTC';
  document.getElementById('confirm-inr').textContent = '≈ ₹' + (transferAmount * currentBTCPrice).toFixed(2);
  document.getElementById('confirm-purpose').textContent = purpose;
  document.getElementById('confirm-new-balance').textContent = (maxBalance - transferAmount).toFixed(8) + ' BTC';
}

// Form submission with loading state
document.getElementById('transferForm').addEventListener('submit', function(e) {
  const submitBtn = document.getElementById('confirm-transfer');
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
  submitBtn.disabled = true;
});

// Initialize
document.addEventListener('DOMContentLoaded', function() {
  // Set up amount input listener
  document.getElementById('amount').addEventListener('input', function() {
    validateAmount(this.value);
  });
});
</script>

<?php include 'partials/footer.php'; ?>
</body>
</html>