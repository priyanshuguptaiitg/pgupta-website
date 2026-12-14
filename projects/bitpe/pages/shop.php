<?php
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();

// Get user balance for payment calculations
$user_balance = 0;
if ($db && isset($_SESSION['username'])) {
  $stmt = $db->prepare("SELECT balance FROM users WHERE username = ?");
  $stmt->bind_param("s", $_SESSION['username']);
  $stmt->execute();
  $result = $stmt->get_result()->fetch_assoc();
  $user_balance = $result ? $result['balance'] : 0;
}

// Get products from database
$products = $dataManager->getProducts();
$categories = $dataManager->getProductCategories();
$featuredProducts = $dataManager->getProducts(null, 6);

// Get current Bitcoin rate for price calculations
$btcRate = $dataManager->getExchangeRate('BTC', 'INR') ?: 4725000;

$page_title = 'Bitcoin Shopping';
include 'partials/header.php';
?>

<!-- Main Shopping Content -->
<main class="main-content">
  <!-- Shopping Hero Section -->
  <section class="shopping-hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-text">
          <h1 class="hero-title">Bitcoin Shopping</h1>
          <p class="hero-subtitle">Shop exclusive products with Bitcoin - Fast, secure, and decentralized</p>
        </div>
        <div class="hero-stats">
          <div class="stat-item">
            <div class="stat-icon">
              <i class="fas fa-wallet"></i>
            </div>
            <div class="stat-content">
              <span class="stat-value"><?php echo number_format($user_balance, 8); ?> BTC</span>
              <span class="stat-label">Your Balance</span>
            </div>
          </div>
          <div class="stat-item">
            <div class="stat-icon">
              <i class="fas fa-shipping-fast"></i>
            </div>
            <div class="stat-content">
              <span class="stat-value">Free</span>
              <span class="stat-label">Shipping</span>
            </div>
          </div>
          <div class="stat-item">
            <div class="stat-icon">
              <i class="fas fa-shield-alt"></i>
            </div>
            <div class="stat-content">
              <span class="stat-value">100%</span>
              <span class="stat-label">Secure</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- Shopping Filters -->
  <section class="shopping-filters">
    <div class="container">
      <div class="filters-bar">
        <div class="search-box">
          <i class="fas fa-search"></i>
          <input type="text" id="searchInput" placeholder="Search products..." oninput="filterProducts()">
        </div>
        <div class="filter-options">
          <select id="categoryFilter" onchange="filterProducts()">
            <option value="all">All Categories</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?php echo htmlspecialchars(strtolower($category)); ?>"><?php echo htmlspecialchars($category); ?></option>
            <?php endforeach; ?>
          </select>
          <select id="priceFilter" onchange="filterProducts()">
            <option value="all">All Prices</option>
            <option value="low">Under ₹50,000</option>
            <option value="medium">₹50,000 - ₹200,000</option>
            <option value="high">Above ₹200,000</option>
          </select>
          <select id="sortFilter" onchange="sortProducts()">
            <option value="name">Sort by Name</option>
            <option value="price-low">Price: Low to High</option>
            <option value="price-high">Price: High to Low</option>
          </select>
        </div>
      </div>
    </div>
  </section>

  <!-- Products Section -->
  <section class="products-section">
    <div class="container">
      <div class="section-header">
        <h2 class="section-title">Featured Products</h2>
        <div class="view-toggle">
          <button class="view-btn active" onclick="toggleView('grid')" id="grid-view-btn">
            <i class="fas fa-th"></i>
          </button>
          <button class="view-btn" onclick="toggleView('list')" id="list-view-btn">
            <i class="fas fa-list"></i>
          </button>
        </div>
      </div>

      <!-- Products Grid -->
      <div id="products-grid" class="products-grid">
        <?php foreach ($products as $product): 
          $btc_price = $product['price_btc'];
          $avg_rating = floatval($product['avg_rating'] ?: $product['rating'] ?: 4.5);
          $review_count = intval($product['review_count'] ?: rand(50, 200));
          ?>
          <div class="product-card" 
               data-category="<?php echo strtolower($product['category']); ?>" 
               data-price="<?php echo $product['price_inr']; ?>" 
               data-name="<?php echo strtolower($product['name']); ?>"
               data-id="<?php echo $product['id']; ?>">
            <div class="product-image">
              <?php
              // Map products to existing images
              $productImages = [
                'tablet' => '../images/mobile.png',
                'smartphone' => '../images/mobile.png',
                'phone' => '../images/mobile.png',
                'laptop' => '../images/mobile.png', // Using mobile as fallback
                'headphones' => '../images/mobile.png',
                'watch' => '../images/watch.png',
                'smart watch' => '../images/watch.png',
                'bike' => '../images/bike.png',
                'bicycle' => '../images/bike.png',
                'painting' => '../images/painting.png',
                'art' => '../images/painting.png'
              ];
              
              $imagePath = '../images/mobile.png'; // Default fallback
              $productNameLower = strtolower($product['name'] ?? $product['prodname'] ?? '');
              
              foreach ($productImages as $keyword => $path) {
                if (strpos($productNameLower, $keyword) !== false) {
                  $imagePath = $path;
                  break;
                }
              }
              ?>
              <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($product['name'] ?? $product['prodname'] ?? 'Product'); ?>" onerror="this.src='../images/mobile.png'">
              <div class="product-overlay">
                <button class="quick-view-btn" onclick="quickView(<?php echo $product['id']; ?>)">
                  <i class="fas fa-eye"></i> Quick View
                </button>
              </div>
              <?php if ($product['is_featured']): ?>
                <div class="product-badge">Featured</div>
              <?php endif; ?>
              <?php if ($product['stock_quantity'] == 0): ?>
                <div class="product-badge out-of-stock">Out of Stock</div>
              <?php endif; ?>
            </div>
            
            <div class="product-info">
              <div class="product-rating">
                <?php for($i = 0; $i < 5; $i++): ?>
                  <i class="fas fa-star <?php echo $i < floor($avg_rating) ? 'active' : ''; ?>"></i>
                <?php endfor; ?>
                <span class="rating-count">(<?php echo $review_count; ?>)</span>
              </div>
              
              <h3 class="product-name"><?php echo htmlspecialchars($product['name'] ?? $product['prodname'] ?? 'Product'); ?></h3>
              <p class="product-description"><?php echo htmlspecialchars($product['description'] ?: 'Premium quality product available for Bitcoin purchase.'); ?></p>
              
              <div class="product-pricing">
                <div class="price-inr">₹<?php echo number_format($product['price_inr'] ?? ($product['price'] * $btcRate) ?? 0); ?></div>
                <div class="price-btc"><?php echo number_format($btc_price, 8); ?> BTC</div>
              </div>
              
              <div class="product-actions">
                <?php if ($product['stock_quantity'] > 0): ?>
                  <div class="quantity-selector">
                    <button type="button" onclick="updateQuantity(<?php echo $product['id']; ?>, -1)">
                      <i class="fas fa-minus"></i>
                    </button>
                    <input type="number" id="qty-<?php echo $product['id']; ?>" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" readonly>
                    <button type="button" onclick="updateQuantity(<?php echo $product['id']; ?>, 1)">
                      <i class="fas fa-plus"></i>
                    </button>
                  </div>
                  
                  <button class="buy-btn" onclick="buyProduct(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name'] ?? $product['prodname'] ?? 'Product'); ?>', <?php echo $product['price_inr'] ?? ($product['price'] * $btcRate) ?? 0; ?>, <?php echo $btc_price; ?>)">
                    <i class="fab fa-bitcoin"></i> Buy Now
                  </button>
                <?php else: ?>
                  <button class="buy-btn disabled" disabled>
                    <i class="fas fa-exclamation-circle"></i> Out of Stock
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Products List View -->
      <div id="products-list" class="products-list" style="display: none;">
        <!-- List view will be populated by JavaScript -->
      </div>
    </div>
  </section>

  <!-- Bitcoin Payment Benefits -->
  <section class="payment-benefits">
    <div class="container">
      <h2 class="section-title">Why Pay with Bitcoin?</h2>
      <div class="benefits-grid">
        <div class="benefit-item">
          <div class="benefit-icon">
            <i class="fas fa-bolt"></i>
          </div>
          <h3>Instant Payments</h3>
          <p>Lightning-fast transactions processed in seconds, not days like traditional payments.</p>
        </div>
        
        <div class="benefit-item">
          <div class="benefit-icon">
            <i class="fas fa-shield-alt"></i>
          </div>
          <h3>Enhanced Security</h3>
          <p>Blockchain technology ensures your transactions are secure and immutable.</p>
        </div>
        
        <div class="benefit-item">
          <div class="benefit-icon">
            <i class="fas fa-globe"></i>
          </div>
          <h3>Global Accessibility</h3>
          <p>Shop from anywhere in the world without worrying about currency conversions.</p>
        </div>
        
        <div class="benefit-item">
          <div class="benefit-icon">
            <i class="fas fa-percent"></i>
          </div>
          <h3>Lower Fees</h3>
          <p>Minimal transaction fees compared to traditional payment methods.</p>
        </div>
      </div>
    </div>
  </section>
</main>

<!-- Purchase Modal -->
<div id="purchaseModal" class="purchase-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="modal-product-name">Product Purchase</h3>
      <button class="close-btn" onclick="closePurchaseModal()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    
    <div class="modal-body">
      <div class="purchase-summary">
        <div class="summary-item">
          <span class="summary-label">Product:</span>
          <span class="summary-value" id="summary-product">-</span>
        </div>
        <div class="summary-item">
          <span class="summary-label">Quantity:</span>
          <span class="summary-value" id="summary-quantity">1</span>
        </div>
        <div class="summary-item">
          <span class="summary-label">Price per item:</span>
          <span class="summary-value" id="summary-unit-price">-</span>
        </div>
        <div class="summary-item total">
          <span class="summary-label">Total (BTC):</span>
          <span class="summary-value" id="summary-total-btc">-</span>
        </div>
        <div class="summary-item">
          <span class="summary-label">Total (INR):</span>
          <span class="summary-value" id="summary-total-inr">-</span>
        </div>
      </div>
      
      <div class="payment-info">
        <div class="balance-check">
          <span class="balance-label">Your Balance:</span>
          <span class="balance-value"><?php echo number_format($user_balance, 8); ?> BTC</span>
        </div>
        <div class="balance-after" id="balance-after">
          <span class="balance-label">Balance After Purchase:</span>
          <span class="balance-value" id="remaining-balance">-</span>
        </div>
      </div>
      
      <div class="modal-actions">
        <button class="btn btn-secondary" onclick="closePurchaseModal()">Cancel</button>
        <button class="btn btn-success" id="confirm-purchase" onclick="confirmPurchase()">
          <i class="fab fa-bitcoin"></i> Confirm Purchase
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="quick-view-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Product Details</h3>
      <button class="close-btn" onclick="closeQuickView()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    
    <div class="modal-body">
      <div class="quick-view-content">
        <div class="quick-view-image">
          <img id="quick-view-img" src="" alt="Product">
        </div>
        <div class="quick-view-details">
          <h4 id="quick-view-name">Product Name</h4>
          <div class="quick-view-rating" id="quick-view-rating">
            <!-- Stars will be populated by JS -->
          </div>
          <p id="quick-view-description">Product description...</p>
          <div class="quick-view-price">
            <span class="price-inr" id="quick-view-price-inr">₹0</span>
            <span class="price-btc" id="quick-view-price-btc">0 BTC</span>
          </div>
          <button class="btn btn-primary" onclick="closeQuickView()">Add to Cart</button>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- Shopping Page Styles -->
<style>
.shopping-hero {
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

.hero-stats {
  display: flex;
  gap: 2rem;
}

.stat-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  background: rgba(255, 255, 255, 0.1);
  padding: 1rem;
  border-radius: 15px;
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.stat-icon {
  width: 50px;
  height: 50px;
  background: var(--accent-color);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
}

.stat-content {
  display: flex;
  flex-direction: column;
}

.stat-value {
  font-size: 1.1rem;
  font-weight: 700;
  margin-bottom: 0.25rem;
}

.stat-label {
  font-size: 0.8rem;
  opacity: 0.8;
}

.shopping-filters {
  padding: 2rem 0;
  background: white;
  border-bottom: 1px solid var(--gray-200);
  position: sticky;
  top: 80px;
  z-index: 100;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.filters-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 2rem;
}

.search-box {
  position: relative;
  flex: 1;
  max-width: 400px;
}

.search-box i {
  position: absolute;
  left: 1rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--gray-500);
}

.search-box input {
  width: 100%;
  padding: 1rem 1rem 1rem 3rem;
  border: 2px solid var(--gray-200);
  border-radius: 25px;
  font-size: 0.95rem;
  transition: all 0.3s ease;
}

.search-box input:focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.1);
}

.filter-options {
  display: flex;
  gap: 1rem;
}

.filter-options select {
  padding: 0.75rem 1rem;
  border: 2px solid var(--gray-200);
  border-radius: 8px;
  background: white;
  font-size: 0.9rem;
  cursor: pointer;
  transition: border-color 0.3s ease;
}

.filter-options select:focus {
  outline: none;
  border-color: var(--primary-color);
}

.products-section {
  padding: 3rem 0;
  background: var(--gray-50);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.section-title {
  font-size: 1.8rem;
  font-weight: 700;
  color: var(--gray-800);
  margin: 0;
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

.products-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 2rem;
}

.product-card {
  background: white;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
  transition: all 0.3s ease;
  position: relative;
}

.product-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
}

.product-image {
  position: relative;
  height: 250px;
  overflow: hidden;
}

.product-image img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  transition: transform 0.3s ease;
  background: var(--gray-50);
  padding: 1rem;
}

.product-card:hover .product-image img {
  transform: scale(1.05);
}

.product-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.product-card:hover .product-overlay {
  opacity: 1;
}

.quick-view-btn {
  background: white;
  color: var(--primary-color);
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: 25px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.quick-view-btn:hover {
  background: var(--primary-color);
  color: white;
}

.product-badge {
  position: absolute;
  top: 1rem;
  right: 1rem;
  background: var(--accent-color);
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: 600;
  z-index: 2;
}

.product-info {
  padding: 2rem;
}

.product-rating {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.product-rating .fas {
  color: var(--gray-300);
  font-size: 0.9rem;
}

.product-rating .fas.active {
  color: #ffc107;
}

.rating-count {
  font-size: 0.8rem;
  color: var(--gray-500);
  margin-left: 0.5rem;
}

.product-name {
  font-size: 1.3rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: var(--gray-800);
}

.product-description {
  font-size: 0.9rem;
  color: var(--gray-600);
  margin-bottom: 1.5rem;
  line-height: 1.5;
}

.product-pricing {
  margin-bottom: 1.5rem;
}

.price-inr {
  font-size: 1.4rem;
  font-weight: 700;
  color: var(--primary-color);
  display: block;
  margin-bottom: 0.25rem;
}

.price-btc {
  font-size: 1rem;
  font-weight: 600;
  color: var(--accent-color);
}

.product-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.quantity-selector {
  display: flex;
  align-items: center;
  border: 2px solid var(--gray-200);
  border-radius: 8px;
  overflow: hidden;
}

.quantity-selector button {
  background: none;
  border: none;
  padding: 0.75rem;
  color: var(--gray-600);
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.quantity-selector button:hover {
  background: var(--gray-100);
}

.quantity-selector input {
  border: none;
  padding: 0.75rem;
  width: 60px;
  text-align: center;
  font-weight: 600;
  border-left: 1px solid var(--gray-200);
  border-right: 1px solid var(--gray-200);
}

.buy-btn {
  background: var(--gradient-accent);
  color: white;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex: 1;
  justify-content: center;
}

.buy-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(247, 147, 26, 0.4);
}

.payment-benefits {
  padding: 4rem 0;
  background: white;
}

.benefits-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 2rem;
  margin-top: 2rem;
}

.benefit-item {
  text-align: center;
  padding: 2rem;
}

.benefit-icon {
  width: 80px;
  height: 80px;
  background: var(--gradient-primary);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  margin: 0 auto 1.5rem;
}

.benefit-item h3 {
  font-size: 1.3rem;
  font-weight: 700;
  margin-bottom: 1rem;
  color: var(--gray-800);
}

.benefit-item p {
  color: var(--gray-600);
  line-height: 1.6;
}

.purchase-modal,
.quick-view-modal {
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

.purchase-summary {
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

.summary-item.total {
  background: var(--primary-color);
  color: white;
  font-weight: 700;
}

.payment-info {
  margin: 2rem 0;
  padding: 1.5rem;
  background: var(--gray-50);
  border-radius: 15px;
}

.balance-check,
.balance-after {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.balance-after:last-child {
  margin-bottom: 0;
}

.balance-label {
  font-weight: 600;
  color: var(--gray-700);
}

.balance-value {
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

.quick-view-content {
  display: flex;
  gap: 2rem;
}

.quick-view-image {
  flex-shrink: 0;
  width: 200px;
}

.quick-view-image img {
  width: 100%;
  border-radius: 10px;
}

.quick-view-details {
  flex: 1;
}

.quick-view-details h4 {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 1rem;
  color: var(--gray-800);
}

.quick-view-rating {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  margin-bottom: 1rem;
}

.quick-view-price {
  margin: 1.5rem 0;
}

.quick-view-price .price-inr {
  font-size: 1.8rem;
  font-weight: 700;
  color: var(--primary-color);
  display: block;
  margin-bottom: 0.5rem;
}

.quick-view-price .price-btc {
  font-size: 1.2rem;
  font-weight: 600;
  color: var(--accent-color);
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
  
  .hero-stats {
    justify-content: center;
  }
  
  .filters-bar {
    flex-direction: column;
    gap: 1rem;
  }
  
  .filter-options {
    width: 100%;
    justify-content: space-between;
  }
  
  .products-grid {
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  }
}

@media (max-width: 768px) {
  .hero-title {
    font-size: 2rem;
  }
  
  .hero-stats {
    flex-direction: column;
    width: 100%;
  }
  
  .stat-item {
    justify-content: center;
  }
  
  .products-grid {
    grid-template-columns: 1fr;
  }
  
  .benefits-grid {
    grid-template-columns: 1fr;
  }
  
  .quick-view-content {
    flex-direction: column;
  }
  
  .quick-view-image {
    width: 100%;
  }
}
</style>

<script>
let allProducts = [];
let currentView = 'grid';
const userBalance = <?php echo $user_balance; ?>;
const btcToInr = 4725000; // Current BTC to INR rate

// Initialize products from DOM
document.addEventListener('DOMContentLoaded', function() {
  const productCards = document.querySelectorAll('.product-card');
  allProducts = Array.from(productCards);
  
  // Initialize filter dropdowns
  updateProductCount();
});

// Filter products based on search and filters
function filterProducts() {
  const searchTerm = document.getElementById('searchInput').value.toLowerCase();
  const categoryFilter = document.getElementById('categoryFilter').value;
  const priceFilter = document.getElementById('priceFilter').value;
  
  allProducts.forEach(product => {
    const name = product.dataset.name;
    const category = product.dataset.category;
    const price = parseInt(product.dataset.price);
    
    let showProduct = true;
    
    // Search filter
    if (searchTerm && !name.includes(searchTerm)) {
      showProduct = false;
    }
    
    // Category filter
    if (categoryFilter !== 'all' && category !== categoryFilter) {
      showProduct = false;
    }
    
    // Price filter
    if (priceFilter !== 'all') {
      if (priceFilter === 'low' && price >= 50000) showProduct = false;
      if (priceFilter === 'medium' && (price < 50000 || price > 200000)) showProduct = false;
      if (priceFilter === 'high' && price <= 200000) showProduct = false;
    }
    
    product.style.display = showProduct ? 'block' : 'none';
  });
  
  updateProductCount();
}

// Sort products
function sortProducts() {
  const sortBy = document.getElementById('sortFilter').value;
  const grid = document.getElementById('products-grid');
  
  const sortedProducts = Array.from(allProducts).sort((a, b) => {
    if (sortBy === 'name') {
      return a.dataset.name.localeCompare(b.dataset.name);
    } else if (sortBy === 'price-low') {
      return parseInt(a.dataset.price) - parseInt(b.dataset.price);
    } else if (sortBy === 'price-high') {
      return parseInt(b.dataset.price) - parseInt(a.dataset.price);
    }
    return 0;
  });
  
  // Clear and re-append sorted products
  grid.innerHTML = '';
  sortedProducts.forEach(product => {
    grid.appendChild(product);
  });
}

// Toggle between grid and list view
function toggleView(view) {
  const gridView = document.getElementById('products-grid');
  const listView = document.getElementById('products-list');
  const gridBtn = document.getElementById('grid-view-btn');
  const listBtn = document.getElementById('list-view-btn');
  
  currentView = view;
  
  if (view === 'grid') {
    gridView.style.display = 'grid';
    listView.style.display = 'none';
    gridBtn.classList.add('active');
    listBtn.classList.remove('active');
  } else {
    gridView.style.display = 'none';
    listView.style.display = 'block';
    gridBtn.classList.remove('active');
    listBtn.classList.add('active');
    
    // Populate list view
    populateListView();
  }
}

// Populate list view
function populateListView() {
  const listContainer = document.getElementById('products-list');
  listContainer.innerHTML = '';
  
  allProducts.forEach(product => {
    if (product.style.display !== 'none') {
      // Create simplified list item version
      const listItem = document.createElement('div');
      listItem.className = 'product-list-item';
      listItem.innerHTML = `
        <div class="list-item-image">
          <img src="${product.querySelector('img').src}" alt="Product">
        </div>
        <div class="list-item-details">
          <h4>${product.querySelector('.product-name').textContent}</h4>
          <p>${product.querySelector('.product-description').textContent}</p>
          <div class="list-item-price">
            <span class="price-inr">${product.querySelector('.price-inr').textContent}</span>
            <span class="price-btc">${product.querySelector('.price-btc').textContent}</span>
          </div>
        </div>
        <div class="list-item-actions">
          <button class="btn btn-primary" onclick="${product.querySelector('.buy-btn').getAttribute('onclick')}">
            Buy Now
          </button>
        </div>
      `;
      
      listContainer.appendChild(listItem);
    }
  });
}

// Update quantity
function updateQuantity(productId, change) {
  const qtyInput = document.getElementById(`qty-${productId}`);
  let currentQty = parseInt(qtyInput.value);
  const newQty = Math.max(1, currentQty + change);
  qtyInput.value = newQty;
}

// Buy product
function buyProduct(productId, productName, priceInr, priceBtc) {
  const quantity = parseInt(document.getElementById(`qty-${productId}`).value);
  const totalBtc = priceBtc * quantity;
  const totalInr = priceInr * quantity;
  
  // Populate modal
  document.getElementById('modal-product-name').textContent = `Purchase: ${productName}`;
  document.getElementById('summary-product').textContent = productName;
  document.getElementById('summary-quantity').textContent = quantity;
  document.getElementById('summary-unit-price').textContent = `${priceBtc.toFixed(6)} BTC`;
  document.getElementById('summary-total-btc').textContent = `${totalBtc.toFixed(6)} BTC`;
  document.getElementById('summary-total-inr').textContent = `₹${totalInr.toLocaleString()}`;
  
  const remainingBalance = userBalance - totalBtc;
  document.getElementById('remaining-balance').textContent = `${remainingBalance.toFixed(8)} BTC`;
  
  // Check if user has sufficient balance
  const confirmBtn = document.getElementById('confirm-purchase');
  if (totalBtc > userBalance) {
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Insufficient Balance';
    document.getElementById('balance-after').style.color = '#f44336';
  } else {
    confirmBtn.disabled = false;
    confirmBtn.innerHTML = '<i class="fab fa-bitcoin"></i> Confirm Purchase';
    document.getElementById('balance-after').style.color = '';
  }
  
  // Store purchase data for confirmation
  confirmBtn.dataset.productId = productId;
  confirmBtn.dataset.quantity = quantity;
  confirmBtn.dataset.totalBtc = totalBtc;
  confirmBtn.dataset.productName = productName;
  
  document.getElementById('purchaseModal').style.display = 'flex';
}

// Close purchase modal
function closePurchaseModal() {
  document.getElementById('purchaseModal').style.display = 'none';
}

// Confirm purchase
function confirmPurchase() {
  const confirmBtn = document.getElementById('confirm-purchase');
  const productName = confirmBtn.dataset.productName;
  const quantity = confirmBtn.dataset.quantity;
  const totalBtc = parseFloat(confirmBtn.dataset.totalBtc);
  
  // Simulate purchase process
  confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
  confirmBtn.disabled = true;
  
  setTimeout(() => {
    alert(`Purchase successful!\n\nProduct: ${productName}\nQuantity: ${quantity}\nTotal: ${totalBtc.toFixed(6)} BTC\n\nThank you for your purchase!`);
    closePurchaseModal();
    
    // In a real application, this would redirect to a success page or update the UI
    // For now, we'll just show a success message
  }, 2000);
}

// Quick view functionality
function quickView(productId) {
  // In a real application, you would fetch product details from the server
  // For now, we'll use dummy data
  const products = {
    1: {
      name: 'Premium Smartphone',
      image: '../images/mobile.png',
      description: 'Latest flagship smartphone with advanced features, 5G connectivity, and premium build quality.',
      priceInr: 45000,
      priceBtc: 0.009524,
      rating: 4.8
    },
    2: {
      name: 'Smart Watch Pro',
      image: '../images/watch.png',
      description: 'Premium smartwatch with health tracking, GPS, and long battery life.',
      priceInr: 25000,
      priceBtc: 0.005291,
      rating: 4.6
    },
    3: {
      name: 'Digital Art Collection',
      image: '../images/painting.png',
      description: 'Exclusive digital artwork by renowned artists, perfect for collectors.',
      priceInr: 75000,
      priceBtc: 0.015873,
      rating: 4.9
    },
    4: {
      name: 'Electric Bike',
      image: '../images/bike.png',
      description: 'Eco-friendly electric bike with long-range battery and smart features.',
      priceInr: 180000,
      priceBtc: 0.038095,
      rating: 4.7
    }
  };
  
  const product = products[productId];
  if (product) {
    document.getElementById('quick-view-img').src = product.image;
    document.getElementById('quick-view-name').textContent = product.name;
    document.getElementById('quick-view-description').textContent = product.description;
    document.getElementById('quick-view-price-inr').textContent = `₹${product.priceInr.toLocaleString()}`;
    document.getElementById('quick-view-price-btc').textContent = `${product.priceBtc.toFixed(6)} BTC`;
    
    // Update rating
    const ratingContainer = document.getElementById('quick-view-rating');
    ratingContainer.innerHTML = '';
    for (let i = 0; i < 5; i++) {
      const star = document.createElement('i');
      star.className = `fas fa-star ${i < Math.floor(product.rating) ? 'active' : ''}`;
      ratingContainer.appendChild(star);
    }
    
    document.getElementById('quickViewModal').style.display = 'flex';
  }
}

// Close quick view modal
function closeQuickView() {
  document.getElementById('quickViewModal').style.display = 'none';
}

// Update product count display
function updateProductCount() {
  const visibleProducts = allProducts.filter(p => p.style.display !== 'none').length;
  // Could add a product count indicator here
}

// Close modals when clicking outside
window.addEventListener('click', function(event) {
  const purchaseModal = document.getElementById('purchaseModal');
  const quickViewModal = document.getElementById('quickViewModal');
  
  if (event.target === purchaseModal) {
    closePurchaseModal();
  }
  if (event.target === quickViewModal) {
    closeQuickView();
  }
});
</script>

<?php include 'partials/footer.php'; ?>
</body>
</html>