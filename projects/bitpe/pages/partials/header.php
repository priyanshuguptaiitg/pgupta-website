<?php
// Depth-aware base prefix: this partial is included from /pages/ (e.g.
// pages/dashboard.php) and from /pages/admin/ (e.g. pages/admin/recharges.php).
$base = (basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin') ? '../' : '';
// Link to the admin recharges page works from both depths.
$adminRechargesHref = ($base === '../') ? 'recharges.php' : 'admin/recharges.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="msapplication-TileColor" content="#da532c" />
  <meta name="theme-color" content="#1a365d" />
  <link rel="apple-touch-icon" sizes="180x180" href="<?php echo $base; ?>../images/apple-touch-icon.png" />
  <link rel="icon" type="image/png" sizes="32x32" href="<?php echo $base; ?>../images/favicon-32x32.png" />
  <link rel="icon" type="image/png" sizes="16x16" href="<?php echo $base; ?>../images/favicon-16x16.png" />
  <link rel="manifest" href="<?php echo $base; ?>../images/site.webmanifest" />
  <link rel="mask-icon" href="<?php echo $base; ?>../images/safari-pinned-tab.svg" color="#5bbad5" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="<?php echo $base; ?>../assets/style.css">
  
  <!-- JavaScript Files -->
  <script src="<?php echo $base; ?>../assets/script.js" defer></script>
  
  <!-- Additional Header Styles -->
  <style>
    .professional-header {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid rgba(26, 54, 93, 0.1);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .header-scrolled {
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
    }
    
    .header-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 2rem;
      max-width: 1400px;
      margin: 0 auto;
    }
    
    .brand-section {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    
    .brand-logo {
      display: flex;
      align-items: center;
      text-decoration: none;
      gap: 0.75rem;
      transition: transform 0.3s ease;
    }
    
    .brand-logo:hover {
      transform: scale(1.05);
    }
    
    .brand-icon {
      width: 48px;
      height: 48px;
      background: var(--gradient-accent);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      color: white;
      box-shadow: 0 4px 12px rgba(247, 147, 26, 0.3);
    }
    
    .brand-text {
      display: flex;
      flex-direction: column;
    }
    
    .brand-name {
      font-size: 1.5rem;
      font-weight: 800;
      color: var(--primary-color);
      line-height: 1.2;
      margin: 0;
    }
    
    .brand-tagline {
      font-size: 0.75rem;
      color: var(--gray-500);
      font-weight: 500;
      margin: 0;
      letter-spacing: 0.5px;
    }
    
    .nav-section {
      display: flex;
      align-items: center;
      gap: 2rem;
    }
    
    .main-nav {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      list-style: none;
      margin: 0;
      padding: 0;
    }
    
    .nav-item {
      position: relative;
    }
    
    .nav-link {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.75rem 1rem;
      text-decoration: none;
      color: #000000;
      font-weight: 500;
      font-size: 0.9rem;
      border-radius: 8px;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      overflow: hidden;
    }
    
    .nav-link::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: var(--gradient-primary);
      transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      z-index: -1;
    }
    
    .nav-link:hover::before,
    .nav-link.active::before {
      left: 0;
    }
    
    .nav-link:hover,
    .nav-link.active {
      color: #ffffff;
      background: var(--primary-color);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(26, 54, 93, 0.3);
    }
    
    .nav-link i {
      font-size: 0.85rem;
      opacity: 0.8;
    }
    
    .user-section {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    
    .user-info {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.5rem 1rem;
      background: var(--gray-100);
      border-radius: 12px;
      border: 1px solid var(--gray-200);
    }
    
    .user-avatar {
      width: 36px;
      height: 36px;
      background: var(--gradient-primary);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 0.9rem;
    }
    
    .user-details {
      display: flex;
      flex-direction: column;
    }
    
    .user-name {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--gray-800);
      line-height: 1.2;
      margin: 0;
    }
    
    .user-role {
      font-size: 0.7rem;
      color: var(--gray-500);
      margin: 0;
    }
    
    .mobile-menu-toggle {
      display: none;
      background: none;
      border: none;
      font-size: 1.25rem;
      color: var(--primary-color);
      cursor: pointer;
      padding: 0.5rem;
      border-radius: 8px;
      transition: all 0.3s ease;
    }
    
    .mobile-menu-toggle:hover {
      background: var(--gray-100);
    }
    
    .mobile-nav {
      display: none;
      position: absolute;
      top: 100%;
      left: 0;
      right: 0;
      background: white;
      border-top: 1px solid var(--gray-200);
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
      padding: 1rem;
    }
    
    .mobile-nav.active {
      display: block;
      animation: slideDown 0.3s ease;
    }
    
    .mobile-nav-list {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
      list-style: none;
      margin: 0;
      padding: 0;
    }
    
    .bitcoin-ticker {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.5rem 1rem;
      background: var(--gradient-accent);
      color: white;
      border-radius: 8px;
      font-size: 0.85rem;
      font-weight: 600;
      box-shadow: 0 2px 8px rgba(247, 147, 26, 0.3);
    }
    
    .ticker-icon {
      animation: pulse 2s infinite;
    }
    
    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    @keyframes pulse {
      0%, 100% {
        transform: scale(1);
      }
      50% {
        transform: scale(1.1);
      }
    }
    
    /* Responsive Design */
    @media (max-width: 992px) {
      .main-nav {
        display: none;
      }
      
      .mobile-menu-toggle {
        display: block;
      }
      
      .user-info {
        padding: 0.5rem;
      }
      
      .user-details {
        display: none;
      }
      
      .bitcoin-ticker {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
      }
    }
    
    @media (max-width: 768px) {
      .header-container {
        padding: 0.75rem 1rem;
      }
      
      .brand-icon {
        width: 40px;
        height: 40px;
        font-size: 1.25rem;
      }
      
      .brand-name {
        font-size: 1.25rem;
      }
      
      .brand-tagline {
        font-size: 0.7rem;
      }
      
      .nav-section {
        gap: 1rem;
      }
      
      .bitcoin-ticker {
        display: none;
      }
    }
    
    /* Body margin to account for fixed header */
    body {
      margin-top: 80px;
    }
  </style>
  
  <title><?php echo isset($page_title) ? $page_title . ' - BitPe' : 'BitPe - Your Gateway to Bitcoin & Beyond'; ?></title>
</head>
<body>
  <header class="professional-header" id="header">
    <div class="header-container">
      <!-- Brand Section -->
      <div class="brand-section">
        <a href="<?php echo $base; ?>../index.php" class="brand-logo">
          <div class="brand-icon">
            <i class="fab fa-bitcoin"></i>
          </div>
          <div class="brand-text">
            <h1 class="brand-name">BitPe</h1>
            <p class="brand-tagline">BITCOIN & BEYOND</p>
          </div>
        </a>
      </div>
      
      <!-- Navigation Section -->
      <div class="nav-section">
        <!-- Bitcoin Price Ticker -->
        <div class="bitcoin-ticker">
          <i class="fab fa-bitcoin ticker-icon"></i>
          <span id="btc-price">Loading...</span>
        </div>
        
        <!-- Main Navigation -->
        <nav class="main-nav" id="mainNav">
          <a href="<?php echo $base; ?>dashboard.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
          </a>
          <a href="<?php echo $base; ?>market.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'market.php') ? 'active' : ''; ?>">
            <i class="fab fa-bitcoin"></i>
            <span>Crypto</span>
          </a>
          <a href="<?php echo $base; ?>recharge.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'recharge.php') ? 'active' : ''; ?>">
            <i class="fas fa-wallet"></i>
            <span>Recharge</span>
          </a>
          <a href="<?php echo $base; ?>transfer.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'transfer.php') ? 'active' : ''; ?>">
            <i class="fas fa-paper-plane"></i>
            <span>Transfer</span>
          </a>
          <a href="<?php echo $base; ?>shop.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'shop.php') ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Shopping</span>
          </a>
          <a href="<?php echo $base; ?>transactions.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'transactions.php') ? 'active' : ''; ?>">
            <i class="fas fa-history"></i>
            <span>History</span>
          </a>
          <?php if (Security::isAdmin()): ?>
          <a href="<?php echo $adminRechargesHref; ?>" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'recharges.php') ? 'active' : ''; ?>">
            <i class="fas fa-user-check"></i>
            <span>Recharge Approval</span>
          </a>
          <?php endif; ?>
          <a href="<?php echo $base; ?>about.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'about.php') ? 'active' : ''; ?>">
            <i class="fas fa-info-circle"></i>
            <span>About</span>
          </a>
        </nav>
        
        <!-- User Section -->
        <div class="user-section">
          <?php if (isset($_SESSION['username'])): ?>
          <div class="user-info">
            <div class="user-avatar">
              <?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?>
            </div>
            <div class="user-details">
              <p class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
              <p class="user-role"><?php echo Security::isAdmin() ? 'Administrator' : 'Member'; ?></p>
            </div>
          </div>
          <a href="<?php echo $base; ?>logout.php" class="nav-link" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
          </a>
          <?php endif; ?>
        </div>
        
        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
          <i class="fas fa-bars"></i>
        </button>
      </div>
    </div>
    
    <!-- Mobile Navigation -->
    <nav class="mobile-nav" id="mobileNav">
      <ul class="mobile-nav-list">
        <li><a href="<?php echo $base; ?>dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="<?php echo $base; ?>market.php" class="nav-link"><i class="fab fa-bitcoin"></i> Crypto</a></li>
        <li><a href="<?php echo $base; ?>recharge.php" class="nav-link"><i class="fas fa-wallet"></i> Recharge</a></li>
        <li><a href="<?php echo $base; ?>transfer.php" class="nav-link"><i class="fas fa-paper-plane"></i> Transfer</a></li>
        <li><a href="<?php echo $base; ?>shop.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Shopping</a></li>
        <li><a href="<?php echo $base; ?>transactions.php" class="nav-link"><i class="fas fa-history"></i> History</a></li>
        <?php if (Security::isAdmin()): ?>
        <li><a href="<?php echo $adminRechargesHref; ?>" class="nav-link"><i class="fas fa-user-check"></i> Recharge Approval</a></li>
        <?php endif; ?>
        <li><a href="<?php echo $base; ?>about.php" class="nav-link"><i class="fas fa-info-circle"></i> About</a></li>
        <li><a href="<?php echo $base; ?>logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      </ul>
    </nav>
  </header>

  <?php include __DIR__ . '/notifications.php'; ?>

  <script>
    // Header scroll effect
    window.addEventListener('scroll', function() {
      const header = document.getElementById('header');
      if (window.scrollY > 50) {
        header.classList.add('header-scrolled');
      } else {
        header.classList.remove('header-scrolled');
      }
    });

    // Mobile menu toggle
    document.getElementById('mobileMenuToggle').addEventListener('click', function() {
      const mobileNav = document.getElementById('mobileNav');
      const icon = this.querySelector('i');
      
      mobileNav.classList.toggle('active');
      
      if (mobileNav.classList.contains('active')) {
        icon.className = 'fas fa-times';
      } else {
        icon.className = 'fas fa-bars';
      }
    });

    // Bitcoin price ticker (mock data for demo)
    function updateBitcoinPrice() {
      // In a real application, you would fetch this from an API
      const mockPrice = '$' + (45000 + Math.random() * 5000).toFixed(0);
      const priceElement = document.getElementById('btc-price');
      if (priceElement) {
        priceElement.textContent = '1 BTC = ' + mockPrice;
      }
    }

    // Update price every 30 seconds
    updateBitcoinPrice();
    setInterval(updateBitcoinPrice, 30000);

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
      const mobileNav = document.getElementById('mobileNav');
      const mobileMenuToggle = document.getElementById('mobileMenuToggle');
      
      if (!mobileNav.contains(event.target) && !mobileMenuToggle.contains(event.target)) {
        mobileNav.classList.remove('active');
        mobileMenuToggle.querySelector('i').className = 'fas fa-bars';
      }
    });
  </script>