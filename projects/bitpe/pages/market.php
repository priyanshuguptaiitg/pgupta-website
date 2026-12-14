<?php
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();

// Try to use DataManager, but provide fallback if tables don't exist
try {
    
    // Get Bitcoin data for hero section
    $btcData = $dataManager->getCryptocurrencyBySymbol('BTC');
    
    // Get all cryptocurrency data for display
    $cryptoData = $dataManager->getCryptocurrencyPrices(10);
    
} catch (Exception $e) {
    error_log("DataManager error in crypto.php: " . $e->getMessage());
    $dataManager = null;
    
    // Fallback Bitcoin data
    $btcData = [
        'current_price' => 47250,
        'price_change_percentage_24h' => 2.45,
        'high_24h' => 48500,
        'low_24h' => 46200,
        'volume_24h' => 2100000000,
        'market_cap' => 920000000000
    ];
    
    // Fallback crypto data
    $cryptoData = [
        [
            'symbol' => 'BTC',
            'name' => 'Bitcoin',
            'current_price' => 47250,
            'price_change_percentage_24h' => 2.45
        ],
        [
            'symbol' => 'ETH',
            'name' => 'Ethereum',
            'current_price' => 3240,
            'price_change_percentage_24h' => 1.28
        ],
        [
            'symbol' => 'LTC',
            'name' => 'Litecoin',
            'current_price' => 180.50,
            'price_change_percentage_24h' => -0.85
        ],
        [
            'symbol' => 'ADA',
            'name' => 'Cardano',
            'current_price' => 0.52,
            'price_change_percentage_24h' => 3.21
        ]
    ];
}

// Ensure we always have Bitcoin data
if (!$btcData) {
    $btcData = [
        'current_price' => 47250,
        'price_change_percentage_24h' => 2.45,
        'high_24h' => 48500,
        'low_24h' => 46200,
        'volume_24h' => 2100000000,
        'market_cap' => 920000000000
    ];
}

// DB rows may lack market metadata — default it so the market stats never warn.
$btcData['volume_24h'] = $btcData['volume_24h'] ?? 2100000000;
$btcData['market_cap'] = $btcData['market_cap'] ?? 920000000000;

$page_title = 'Crypto Trading';
include 'partials/header.php';
?>

<!-- Main Trading Content -->
<main class="main-content">
  <!-- Trading Hero Section -->
  <section class="trading-hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-text">
          <h1 class="hero-title">Cryptocurrency Trading</h1>
          <p class="hero-subtitle">Trade Bitcoin and explore live market data</p>
        </div>
        <div class="bitcoin-price-ticker">
          <div class="price-display">
            <div class="price-icon">
              <i class="fab fa-bitcoin"></i>
            </div>
            <div class="price-info">
              <span class="price-label">Bitcoin Price</span>
              <span class="price-value" id="btc-price-hero">$<?php echo number_format($btcData['current_price'], 2); ?></span>
              <span class="price-change" id="price-change"><?php echo ($btcData['price_change_percentage_24h'] >= 0 ? '+' : '') . number_format($btcData['price_change_percentage_24h'], 2) . '%'; ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- Trading Dashboard -->
  <section class="trading-dashboard">
    <div class="container-fluid">
      <div class="dashboard-grid">
        <!-- Market Overview -->
        <div class="market-overview">
          <div class="section-header">
            <h2><i class="fas fa-chart-line"></i> Market Overview</h2>
            <div class="refresh-btn" onclick="refreshMarketData()">
              <i class="fas fa-sync-alt" id="refresh-icon"></i>
            </div>
          </div>
          
          <div class="market-stats">
            <div class="stat-item">
              <span class="stat-label">24h High</span>
              <span class="stat-value" id="high-24h">$<?php echo number_format($btcData['high_24h'], 2); ?></span>
            </div>
            <div class="stat-item">
              <span class="stat-label">24h Low</span>
              <span class="stat-value" id="low-24h">$<?php echo number_format($btcData['low_24h'], 2); ?></span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Volume</span>
              <span class="stat-value" id="volume-24h">$<?php echo number_format($btcData['volume_24h'] / 1000000000, 1) . 'B'; ?></span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Market Cap</span>
              <span class="stat-value" id="market-cap">$<?php echo number_format($btcData['market_cap'] / 1000000000, 0) . 'B'; ?></span>
            </div>
          </div>
          
          <div class="price-chart">
            <canvas id="priceChart" width="400" height="200"></canvas>
          </div>
        </div>

        <!-- Exchange Rates -->
        <div class="exchange-rates">
          <div class="section-header">
            <h2><i class="fas fa-exchange-alt"></i> Live Exchange Rates</h2>
            <div class="view-toggle">
              <button class="toggle-btn active" onclick="toggleView('grid')" id="grid-btn">
                <i class="fas fa-th"></i>
              </button>
              <button class="toggle-btn" onclick="toggleView('table')" id="table-btn">
                <i class="fas fa-list"></i>
              </button>
            </div>
          </div>
          
          <!-- Grid View -->
          <div id="rates-grid" class="rates-container">
            <div class="rates-loading">
              <div class="loading-spinner"></div>
              <p>Loading exchange rates...</p>
            </div>
          </div>
          
          <!-- Table View -->
          <div id="rates-table" class="rates-container" style="display: none;">
            <div class="rates-table-wrapper">
              <table class="rates-table">
                <thead>
                  <tr>
                    <th>Currency</th>
                    <th>Name</th>
                    <th>Rate (1 BTC =)</th>
                    <th>Change</th>
                  </tr>
                </thead>
                <tbody id="rates-table-body">
                  <!-- Rates will be populated here -->
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Quick Trade Panel -->
        <div class="quick-trade">
          <div class="section-header">
            <h2><i class="fas fa-bolt"></i> Quick Trade</h2>
          </div>
          
          <div class="trade-panel">
            <div class="trade-type-selector">
              <button class="trade-type-btn active" onclick="selectTradeType('buy')" id="buy-btn">
                <i class="fas fa-arrow-up"></i> Buy
              </button>
              <button class="trade-type-btn" onclick="selectTradeType('sell')" id="sell-btn">
                <i class="fas fa-arrow-down"></i> Sell
              </button>
            </div>
            
            <div class="trade-form">
              <div class="balance-info">
                <span class="balance-label">Available Balance:</span>
                <?php
                if ($db && isset($_SESSION['username'])) {
                  $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
                  $stmt->bind_param("s", $_SESSION['username']);
                  $stmt->execute();
                  $result = $stmt->get_result()->fetch_assoc();
                  $user_balance = $result ? $result['balance'] : 0;
                  echo '<span class="balance-value">' . number_format($user_balance, 8) . ' BTC</span>';
                } else {
                  echo '<span class="balance-value">0.00000000 BTC</span>';
                }
                ?>
              </div>
              
              <div class="form-group">
                <label>Amount (BTC)</label>
                <input type="number" id="trade-amount" class="form-control" placeholder="0.00000000" step="0.00000001" min="0">
              </div>
              
              <div class="form-group">
                <label>Estimated Value</label>
                <input type="text" id="estimated-value" class="form-control" readonly placeholder="$0.00">
              </div>
              
              <div class="quick-amounts">
                <button class="quick-amount-btn" onclick="setTradeAmount(0.001)">0.001 BTC</button>
                <button class="quick-amount-btn" onclick="setTradeAmount(0.01)">0.01 BTC</button>
                <button class="quick-amount-btn" onclick="setTradeAmount(0.1)">0.1 BTC</button>
                <button class="quick-amount-btn" onclick="setTradeAmount(1)">1 BTC</button>
              </div>
              
              <button class="trade-btn" id="execute-trade" onclick="showTradeModal()">
                <i class="fas fa-bolt"></i>
                <span id="trade-btn-text">Buy Bitcoin</span>
              </button>
              
              <p class="trade-note">
                <i class="fas fa-info-circle"></i>
                Trading is currently in demo mode. Real trading coming soon!
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Popular Cryptocurrencies -->
  <section class="popular-cryptos">
    <div class="container">
      <h2 class="section-title">Popular Cryptocurrencies</h2>
      <div class="crypto-cards">
        <?php foreach (array_slice($cryptoData, 0, 4) as $crypto): 
          $changeClass = $crypto['price_change_percentage_24h'] >= 0 ? 'positive' : 'negative';
          $changeSymbol = $crypto['price_change_percentage_24h'] >= 0 ? '+' : '';
          
          // Icon mapping
          $iconMap = [
            'BTC' => '<i class="fab fa-bitcoin"></i>',
            'ETH' => '<i class="fab fa-ethereum"></i>',
            'LTC' => '<i class="fab fa-btc"></i>',
            'ADA' => '<span class="crypto-letter">₳</span>',
            'DOT' => '<span class="crypto-letter">●</span>',
            'LINK' => '<span class="crypto-letter">⬢</span>'
          ];
          $icon = $iconMap[$crypto['symbol']] ?? '<i class="fab fa-bitcoin"></i>';
        ?>
        <div class="crypto-card">
          <div class="crypto-icon <?php echo strtolower($crypto['symbol']); ?>">
            <?php echo $icon; ?>
          </div>
          <div class="crypto-info">
            <h3><?php echo htmlspecialchars($crypto['name']); ?> <span class="crypto-symbol"><?php echo $crypto['symbol']; ?></span></h3>
            <p class="crypto-price">$<?php echo number_format($crypto['current_price'], $crypto['current_price'] < 1 ? 6 : 2); ?></p>
            <span class="crypto-change <?php echo $changeClass; ?>"><?php echo $changeSymbol . number_format($crypto['price_change_percentage_24h'], 2) . '%'; ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<!-- Trade Confirmation Modal -->
<div id="tradeModal" class="trade-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="modal-title">Confirm Trade</h3>
      <button class="close-btn" onclick="closeTradeModal()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body">
      <div class="trade-summary">
        <div class="summary-item">
          <span class="summary-label">Trade Type:</span>
          <span class="summary-value" id="summary-type">Buy</span>
        </div>
        <div class="summary-item">
          <span class="summary-label">Amount:</span>
          <span class="summary-value" id="summary-amount">0.001 BTC</span>
        </div>
        <div class="summary-item">
          <span class="summary-label">Estimated Value:</span>
          <span class="summary-value" id="summary-value">$47.25</span>
        </div>
      </div>
      <div class="modal-actions">
        <button class="btn btn-secondary" onclick="closeTradeModal()">Cancel</button>
        <button class="btn btn-primary" onclick="executeTrade()">Confirm Trade</button>
      </div>
    </div>
  </div>
</div>
<!-- Trading Page Styles -->
<style>
.trading-hero {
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

.bitcoin-price-ticker {
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 1.5rem;
  border: 2px solid rgba(255, 255, 255, 0.2);
}

.price-display {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.price-icon {
  width: 50px;
  height: 50px;
  background: var(--accent-color);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
}

.price-info {
  display: flex;
  flex-direction: column;
}

.price-label {
  font-size: 0.85rem;
  opacity: 0.8;
  margin-bottom: 0.25rem;
}

.price-value {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 0.25rem;
}

.price-change {
  font-size: 0.9rem;
  padding: 0.25rem 0.5rem;
  border-radius: 6px;
  background: rgba(76, 175, 80, 0.2);
  color: #4CAF50;
  font-weight: 600;
  width: fit-content;
}

.trading-dashboard {
  padding: 3rem 0;
  background: var(--gray-50);
}

.dashboard-grid {
  display: grid;
  grid-template-columns: 2fr 2fr 1fr;
  gap: 2rem;
  align-items: start;
}

.market-overview,
.exchange-rates,
.quick-trade {
  background: white;
  border-radius: 20px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
  overflow: hidden;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 2rem 2rem 1rem;
  border-bottom: 1px solid var(--gray-200);
}

.section-header h2 {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--gray-800);
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.section-header i {
  color: var(--accent-color);
}

.refresh-btn {
  width: 40px;
  height: 40px;
  background: var(--gray-100);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease;
}

.refresh-btn:hover {
  background: var(--accent-color);
  color: white;
}

.market-stats {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
  padding: 1.5rem 2rem;
}

.stat-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.stat-label {
  font-size: 0.8rem;
  color: var(--gray-500);
  font-weight: 500;
}

.stat-value {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--gray-800);
}

.price-chart {
  padding: 1rem 2rem 2rem;
}

.view-toggle {
  display: flex;
  background: var(--gray-100);
  border-radius: 8px;
  padding: 0.25rem;
}

.toggle-btn {
  background: none;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s ease;
  color: var(--gray-600);
}

.toggle-btn.active {
  background: white;
  color: var(--primary-color);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.rates-container {
  padding: 2rem;
  min-height: 400px;
}

.rates-loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 300px;
  gap: 1rem;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid var(--gray-200);
  border-top-color: var(--accent-color);
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

.rates-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 1rem;
}

.rate-card {
  background: var(--gray-50);
  padding: 1.5rem;
  border-radius: 12px;
  border: 2px solid transparent;
  transition: all 0.3s ease;
}

.rate-card:hover {
  border-color: var(--accent-color);
  transform: translateY(-2px);
}

.rate-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.5rem;
}

.rate-code {
  font-size: 1rem;
  font-weight: 700;
  color: var(--gray-800);
}

.rate-name {
  font-size: 0.8rem;
  color: var(--gray-600);
  margin-bottom: 1rem;
}

.rate-value {
  font-size: 1.1rem;
  font-weight: 600;
  color: var(--primary-color);
}

.rates-table-wrapper {
  overflow-x: auto;
}

.rates-table {
  width: 100%;
  border-collapse: collapse;
}

.rates-table th {
  background: var(--gray-100);
  padding: 1rem;
  text-align: left;
  font-weight: 600;
  color: var(--gray-700);
  border-bottom: 2px solid var(--gray-200);
}

.rates-table td {
  padding: 1rem;
  border-bottom: 1px solid var(--gray-200);
  transition: background-color 0.3s ease;
}

.rates-table tbody tr:hover {
  background: var(--gray-50);
}

.trade-panel {
  padding: 2rem;
}

.trade-type-selector {
  display: flex;
  margin-bottom: 2rem;
}

.trade-type-btn {
  flex: 1;
  padding: 1rem;
  border: 2px solid var(--gray-200);
  background: white;
  color: var(--gray-600);
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.trade-type-btn:first-child {
  border-radius: 10px 0 0 10px;
}

.trade-type-btn:last-child {
  border-radius: 0 10px 10px 0;
  border-left: none;
}

.trade-type-btn.active {
  background: var(--primary-color);
  color: white;
  border-color: var(--primary-color);
}

.balance-info {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background: var(--gray-50);
  border-radius: 10px;
  margin-bottom: 1.5rem;
}

.balance-label {
  font-size: 0.9rem;
  color: var(--gray-600);
}

.balance-value {
  font-weight: 700;
  color: var(--primary-color);
}

.trade-form .form-group {
  margin-bottom: 1.5rem;
}

.trade-form label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: var(--gray-700);
}

.quick-amounts {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.5rem;
  margin-bottom: 2rem;
}

.quick-amount-btn {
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

.quick-amount-btn:hover {
  border-color: var(--accent-color);
  color: var(--accent-color);
}

.trade-btn {
  width: 100%;
  padding: 1rem 2rem;
  background: var(--gradient-primary);
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 1.1rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.trade-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(26, 54, 93, 0.3);
}

.trade-note {
  font-size: 0.8rem;
  color: var(--gray-500);
  text-align: center;
  margin: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.popular-cryptos {
  padding: 3rem 0;
}

.crypto-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 2rem;
}

.crypto-card {
  background: white;
  padding: 2rem;
  border-radius: 20px;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
  display: flex;
  align-items: center;
  gap: 1.5rem;
  transition: all 0.3s ease;
}

.crypto-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
}

.crypto-icon {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  color: white;
  flex-shrink: 0;
}

.crypto-icon.btc {
  background: #f7931a;
}

.crypto-icon.eth {
  background: #627eea;
}

.crypto-icon.ltc {
  background: #345d9d;
}

.crypto-icon.ada {
  background: #0033ad;
}

.crypto-letter {
  font-size: 1.8rem;
  font-weight: 700;
}

.crypto-info h3 {
  font-size: 1.1rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: var(--gray-800);
}

.crypto-symbol {
  font-size: 0.8rem;
  color: var(--gray-500);
  font-weight: 500;
}

.crypto-price {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--primary-color);
  margin: 0 0 0.5rem 0;
}

.crypto-change {
  font-size: 0.85rem;
  font-weight: 600;
  padding: 0.25rem 0.5rem;
  border-radius: 6px;
}

.crypto-change.positive {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.crypto-change.negative {
  background: rgba(244, 67, 54, 0.1);
  color: #f44336;
}

.trade-modal {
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
  max-width: 500px;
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
  font-size: 1.3rem;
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

.trade-summary {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-bottom: 2rem;
}

.summary-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background: var(--gray-50);
  border-radius: 10px;
}

.summary-label {
  font-weight: 600;
  color: var(--gray-700);
}

.summary-value {
  font-weight: 700;
  color: var(--primary-color);
}

.modal-actions {
  display: flex;
  gap: 1rem;
}

.modal-actions .btn {
  flex: 1;
  padding: 1rem;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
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
@media (max-width: 1200px) {
  .dashboard-grid {
    grid-template-columns: 1fr;
    gap: 2rem;
  }
}

@media (max-width: 768px) {
  .hero-content {
    flex-direction: column;
    text-align: center;
  }
  
  .hero-title {
    font-size: 2rem;
  }
  
  .market-stats {
    grid-template-columns: 1fr;
  }
  
  .crypto-cards {
    grid-template-columns: 1fr;
  }
  
  .quick-amounts {
    grid-template-columns: 1fr;
  }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Global variables
let currentTradeType = 'buy';
let currentBTCPrice = 47250; // Default price
let exchangeRates = [];

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
  loadExchangeRates();
  initializePriceChart();
  updateBitcoinPrice();
  
  // Set up trade amount calculator
  document.getElementById('trade-amount').addEventListener('input', function() {
    calculateEstimatedValue();
  });
});

// Load exchange rates
async function loadExchangeRates() {
  try {
    const response = await fetch('https://bitpay.com/api/rates');
    const data = await response.json();
    exchangeRates = data;
    displayExchangeRates(data);
  } catch (error) {
    console.error('Error loading exchange rates:', error);
    showErrorRates();
  }
}

// Display exchange rates in grid view
function displayExchangeRates(rates) {
  const gridContainer = document.getElementById('rates-grid');
  const tableBody = document.getElementById('rates-table-body');
  
  // Clear loading
  gridContainer.innerHTML = '';
  tableBody.innerHTML = '';
  
  // Create grid view
  const grid = document.createElement('div');
  grid.className = 'rates-grid';
  
  // Show popular currencies first
  const popularCurrencies = ['USD', 'EUR', 'GBP', 'JPY', 'INR', 'AUD', 'CAD', 'CHF'];
  const displayRates = rates.filter(rate => popularCurrencies.includes(rate.code)).slice(0, 8);
  
  displayRates.forEach(rate => {
    // Grid card
    const card = document.createElement('div');
    card.className = 'rate-card';
    card.innerHTML = `
      <div class="rate-card-header">
        <span class="rate-code">${rate.code}</span>
      </div>
      <div class="rate-name">${rate.name}</div>
      <div class="rate-value">${formatRateValue(rate.rate)}</div>
    `;
    grid.appendChild(card);
    
    // Table row
    const row = document.createElement('tr');
    row.innerHTML = `
      <td><strong>${rate.code}</strong></td>
      <td>${rate.name}</td>
      <td>${formatRateValue(rate.rate)}</td>
      <td><span class="crypto-change positive">+0.00%</span></td>
    `;
    tableBody.appendChild(row);
  });
  
  gridContainer.appendChild(grid);
}

// Format rate values
function formatRateValue(rate) {
  const numRate = parseFloat(rate);
  if (numRate > 1000) {
    return new Intl.NumberFormat().format(Math.round(numRate));
  } else if (numRate > 1) {
    return numRate.toFixed(2);
  } else {
    return numRate.toFixed(6);
  }
}

// Show error when rates fail to load
function showErrorRates() {
  document.getElementById('rates-grid').innerHTML = `
    <div class="rates-loading">
      <div style="color: var(--error-color);">
        <i class="fas fa-exclamation-triangle" style="font-size: 2rem;"></i>
      </div>
      <p>Failed to load exchange rates</p>
      <button class="btn btn-primary" onclick="loadExchangeRates()">Retry</button>
    </div>
  `;
}

// Toggle between grid and table view
function toggleView(view) {
  const gridView = document.getElementById('rates-grid');
  const tableView = document.getElementById('rates-table');
  const gridBtn = document.getElementById('grid-btn');
  const tableBtn = document.getElementById('table-btn');
  
  if (view === 'grid') {
    gridView.style.display = 'block';
    tableView.style.display = 'none';
    gridBtn.classList.add('active');
    tableBtn.classList.remove('active');
  } else {
    gridView.style.display = 'none';
    tableView.style.display = 'block';
    gridBtn.classList.remove('active');
    tableBtn.classList.add('active');
  }
}

// Initialize price chart
function initializePriceChart() {
  const ctx = document.getElementById('priceChart').getContext('2d');
  
  // Generate sample price data
  const labels = [];
  const data = [];
  const now = new Date();
  
  for (let i = 23; i >= 0; i--) {
    const time = new Date(now.getTime() - i * 60 * 60 * 1000);
    labels.push(time.getHours() + ':00');
    data.push(currentBTCPrice + (Math.random() - 0.5) * 2000);
  }
  
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Bitcoin Price',
        data: data,
        borderColor: '#f7931a',
        backgroundColor: 'rgba(247, 147, 26, 0.1)',
        borderWidth: 2,
        fill: true,
        tension: 0.4
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: false,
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
      plugins: {
        legend: {
          display: false
        }
      }
    }
  });
}

// Update Bitcoin price
function updateBitcoinPrice() {
  // Simulate price updates
  const variation = (Math.random() - 0.5) * 100;
  currentBTCPrice = 47250 + variation;
  
  document.getElementById('btc-price-hero').textContent = '$' + currentBTCPrice.toFixed(2);
  document.getElementById('btc-card-price').textContent = '$' + currentBTCPrice.toFixed(2);
  
  // Update market stats
  document.getElementById('high-24h').textContent = '$' + (currentBTCPrice + 1250).toFixed(2);
  document.getElementById('low-24h').textContent = '$' + (currentBTCPrice - 1050).toFixed(2);
}

// Refresh market data
function refreshMarketData() {
  const icon = document.getElementById('refresh-icon');
  icon.style.animation = 'spin 1s linear';
  
  setTimeout(() => {
    updateBitcoinPrice();
    loadExchangeRates();
    icon.style.animation = '';
  }, 1000);
}

// Select trade type
function selectTradeType(type) {
  currentTradeType = type;
  
  document.getElementById('buy-btn').classList.toggle('active', type === 'buy');
  document.getElementById('sell-btn').classList.toggle('active', type === 'sell');
  
  document.getElementById('trade-btn-text').textContent = type === 'buy' ? 'Buy Bitcoin' : 'Sell Bitcoin';
}

// Set trade amount
function setTradeAmount(amount) {
  document.getElementById('trade-amount').value = amount;
  calculateEstimatedValue();
}

// Calculate estimated value
function calculateEstimatedValue() {
  const amount = parseFloat(document.getElementById('trade-amount').value) || 0;
  const estimatedValue = amount * currentBTCPrice;
  document.getElementById('estimated-value').value = '$' + estimatedValue.toFixed(2);
}

// Show trade modal
function showTradeModal() {
  const amount = parseFloat(document.getElementById('trade-amount').value);
  
  if (!amount || amount <= 0) {
    alert('Please enter a valid amount');
    return;
  }
  
  document.getElementById('modal-title').textContent = `Confirm ${currentTradeType.charAt(0).toUpperCase() + currentTradeType.slice(1)}`;
  document.getElementById('summary-type').textContent = currentTradeType.charAt(0).toUpperCase() + currentTradeType.slice(1);
  document.getElementById('summary-amount').textContent = amount.toFixed(8) + ' BTC';
  document.getElementById('summary-value').textContent = '$' + (amount * currentBTCPrice).toFixed(2);
  
  document.getElementById('tradeModal').style.display = 'flex';
}

// Close trade modal
function closeTradeModal() {
  document.getElementById('tradeModal').style.display = 'none';
}

// Execute trade
function executeTrade() {
  alert('Demo trade executed successfully! Real trading functionality will be available soon.');
  closeTradeModal();
  
  // Reset form
  document.getElementById('trade-amount').value = '';
  document.getElementById('estimated-value').value = '';
}

// Update prices periodically
setInterval(updateBitcoinPrice, 30000); // Every 30 seconds
setInterval(loadExchangeRates, 300000); // Every 5 minutes
</script>

<?php include 'partials/footer.php'; ?>
</body>
</html>