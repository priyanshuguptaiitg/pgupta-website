<?php
// Get footer data from database if not already loaded
if (!isset($dataManager)) {
  require_once dirname(__DIR__, 2) . '/core.php';
}

// Depth-aware base prefix (header.php defines it on pages that include it;
// admin/dashboard.php does not include the header, so define it here too).
if (!isset($base)) {
  $base = (basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin') ? '../' : '';
}

// Get platform statistics
$platformStats = $dataManager ? $dataManager->getPlatformStats() : [];
if (!is_array($platformStats)) {
  $platformStats = [];
}

// Get site settings for footer
$siteSettings = $dataManager ? $dataManager->getSiteSettings() : [];
if (!is_array($siteSettings)) {
  $siteSettings = [];
}
$settingsArray = [];
foreach ($siteSettings as $setting) {
  $settingsArray[$setting['setting_key']] = $setting['setting_value'];
}

// Get social media links
$socialLinks = $dataManager ? $dataManager->getSocialMediaLinks() : [];
if (!is_array($socialLinks)) {
  $socialLinks = [];
}
?>

<footer class="professional-footer" id="main-footer">
  <div class="footer-wave">
    <svg viewBox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg">
      <path d="M0,60 C150,120 350,0 600,60 C850,120 1050,0 1200,60 L1200,120 L0,120 Z" fill="rgba(26, 54, 93, 0.1)"/>
    </svg>
  </div>
  
  <div class="footer-main">
    <div class="container">
      <div class="footer-grid">
        <!-- Brand Section -->
        <div class="footer-brand">
          <div class="footer-logo">
            <div class="footer-logo-icon">
              <i class="fab fa-bitcoin"></i>
            </div>
            <div class="footer-logo-text">
              <h3>BitPe</h3>
              <p>Bitcoin & Beyond</p>
            </div>
          </div>
          <p class="footer-description">
            Your trusted gateway to the world of cryptocurrency. Experience secure, fast, and reliable Bitcoin transactions with cutting-edge security features.
          </p>
          <div class="footer-stats">
            <?php foreach ($platformStats as $stat): ?>
            <div class="stat-item">
              <span class="stat-number"><?php echo htmlspecialchars($stat['stat_value']); ?></span>
              <span class="stat-label"><?php echo htmlspecialchars($stat['stat_label']); ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Services Section -->
        <div class="footer-section">
          <h4><i class="fas fa-cog"></i> Services</h4>
          <ul class="footer-links">
            <li><a href="<?php echo $base; ?>market.php"><i class="fab fa-bitcoin"></i> Cryptocurrency Trading</a></li>
            <li><a href="<?php echo $base; ?>transfer.php"><i class="fas fa-paper-plane"></i> Money Transfer</a></li>
            <li><a href="<?php echo $base; ?>shop.php"><i class="fas fa-shopping-cart"></i> Shopping with Bitcoin</a></li>
            <li><a href="<?php echo $base; ?>transactions.php"><i class="fas fa-history"></i> Transaction History</a></li>
            <li><a href="<?php echo $base; ?>recharge.php"><i class="fas fa-wallet"></i> Wallet Recharge</a></li>
          </ul>
        </div>

        <!-- Legal Section -->
        <div class="footer-section">
          <h4><i class="fas fa-shield-alt"></i> Legal</h4>
          <ul class="footer-links">
            <li><a href="<?php echo $base; ?>about.php"><i class="fas fa-info-circle"></i> About Us</a></li>
            <li><a href="<?php echo $base; ?>about.php#privacy"><i class="fas fa-user-shield"></i> Privacy Policy</a></li>
            <li><a href="<?php echo $base; ?>about.php#terms"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
            <li><a href="<?php echo $base; ?>about.php#disclaimer"><i class="fas fa-exclamation-triangle"></i> Risk Disclaimer</a></li>
          </ul>
        </div>

        <!-- Security & Trust Section -->
        <div class="footer-section">
          <h4><i class="fas fa-shield-alt"></i> Security & Trust</h4>
          <div class="security-features">
            <div class="security-item">
              <div class="security-icon">
                <i class="fas fa-lock"></i>
              </div>
              <div class="security-content">
                <h5>SSL Encrypted</h5>
                <p>Bank-grade encryption</p>
              </div>
            </div>
            <div class="security-item">
              <div class="security-icon">
                <i class="fas fa-user-shield"></i>
              </div>
              <div class="security-content">
                <h5>2FA Protected</h5>
                <p>Multi-factor authentication</p>
              </div>
            </div>
            <div class="security-item">
              <div class="security-icon">
                <i class="fas fa-database"></i>
              </div>
              <div class="security-content">
                <h5>Cold Storage</h5>
                <p>Offline asset protection</p>
              </div>
            </div>
            <div class="security-item">
              <div class="security-icon">
                <i class="fas fa-chart-line"></i>
              </div>
              <div class="security-content">
                <h5>24/7 Monitoring</h5>
                <p>Real-time security</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer Bottom -->
  <div class="footer-bottom">
    <div class="container">
      <div class="footer-bottom-content">
        <div class="footer-bottom-left">
          <p class="copyright">
            <i class="fas fa-copyright"></i>
            <span id="current-year"></span> BitPe - Created by <strong>Priyanshu Gupta</strong>. All rights reserved.
          </p>
        </div>
        
        <div class="footer-bottom-right">
          
          <div class="footer-disclaimer">
            <p><i class="fas fa-info-circle"></i> Bitcoin prices update every 5 minutes</p>
            <p><i class="fas fa-exclamation-triangle"></i> Cryptocurrency investments carry risk</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</footer>

<!-- Footer Styles -->
<style>
.professional-footer {
  background: linear-gradient(135deg, #1a365d 0%, #2d5aa0 100%);
  color: white;
  margin-top: auto;
  position: relative;
  width: 100%;
  z-index: 10;
  clear: both;
}

/* Ensure consistent footer display across all pages */
#main-footer {
  margin-top: 2rem;
  display: block !important;
  visibility: visible !important;
}

/* Global page layout consistency */
body {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  margin: 0;
  padding: 0;
}

.main-content {
  flex: 1;
  padding-top: 80px; /* Account for fixed header */
}

/* Ensure footer sticks to bottom on all pages */
.professional-footer {
  margin-top: auto;
}

.footer-wave {
  position: absolute;
  top: -50px;
  left: 0;
  width: 100%;
  height: 60px;
  overflow: hidden;
}

.footer-wave svg {
  width: 100%;
  height: 100%;
}

.footer-main {
  padding: 2.5rem 0 1.5rem;
  position: relative;
}

.footer-grid {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1.5fr;
  gap: 2rem;
  align-items: start;
}

.footer-brand {
  padding-right: 1rem;
}

.footer-logo {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
}

.footer-logo-icon {
  width: 48px;
  height: 48px;
  background: var(--gradient-accent);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  box-shadow: 0 4px 15px rgba(247, 147, 26, 0.3);
}

.footer-logo-text h3 {
  font-size: 1.5rem;
  font-weight: 800;
  margin: 0;
  color: white;
}

.footer-logo-text p {
  font-size: 0.9rem;
  margin: 0;
  color: rgba(255, 255, 255, 0.7);
  font-weight: 500;
  letter-spacing: 1px;
}

.footer-description {
  color: rgba(255, 255, 255, 0.8);
  line-height: 1.5;
  margin-bottom: 1.5rem;
  font-size: 0.9rem;
}

.footer-stats {
  display: flex;
  gap: 1.5rem;
}

.stat-item {
  text-align: center;
}

.stat-number {
  display: block;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--accent-color);
  margin-bottom: 0.25rem;
}

.stat-label {
  font-size: 0.8rem;
  color: rgba(255, 255, 255, 0.7);
  font-weight: 500;
}

.footer-section h4 {
  font-size: 1rem;
  font-weight: 600;
  margin-bottom: 1rem;
  color: white;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.footer-section h4 i {
  color: var(--accent-color);
}

.footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
}

.footer-links li {
  margin-bottom: 0.5rem;
}

.footer-links a {
  color: rgba(255, 255, 255, 0.8);
  text-decoration: none;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  transition: all 0.3s ease;
  padding: 0.25rem 0;
}

.footer-links a:hover {
  color: var(--accent-color);
  transform: translateX(5px);
}

.footer-links a i {
  width: 16px;
  font-size: 0.85rem;
  opacity: 0.7;
}

.security-features {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.security-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  transition: all 0.3s ease;
}

.security-item:hover {
  background: rgba(255, 255, 255, 0.1);
  transform: translateY(-2px);
}

.security-icon {
  width: 40px;
  height: 40px;
  background: var(--gradient-accent);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 0.9rem;
}

.security-content h5 {
  font-size: 0.9rem;
  font-weight: 600;
  margin: 0 0 0.25rem 0;
  color: white;
}

.security-content p {
  font-size: 0.75rem;
  margin: 0;
  color: rgba(255, 255, 255, 0.7);
}

.footer-bottom {
  background: rgba(0, 0, 0, 0.2);
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding: 1rem 0;
}

.footer-bottom-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
}

.footer-bottom-left .copyright {
  font-size: 0.85rem;
  margin: 0;
  color: rgba(255, 255, 255, 0.8);
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.footer-legal {
  display: flex;
  gap: 1.5rem;
}

.footer-legal a {
  color: rgba(255, 255, 255, 0.6);
  text-decoration: none;
  font-size: 0.8rem;
  transition: color 0.3s ease;
}

.footer-legal a:hover {
  color: var(--accent-color);
}

.footer-bottom-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 1rem;
}

.contact-info {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 1rem;
}

.support-email {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.9rem;
  color: rgba(255, 255, 255, 0.8);
}

.support-email i {
  color: var(--accent-color);
  font-size: 1rem;
}

.support-email span {
  font-weight: 600;
}

.support-email a {
  color: var(--accent-color);
  text-decoration: none;
  font-weight: 600;
  transition: all 0.3s ease;
}

.support-email a:hover {
  color: white;
  text-decoration: underline;
}

.footer-disclaimer {
  text-align: right;
}

.footer-disclaimer p {
  font-size: 0.75rem;
  margin: 0.25rem 0;
  color: rgba(255, 255, 255, 0.6);
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.5rem;
}

.footer-disclaimer i {
  color: var(--accent-color);
}

/* Responsive Design */
@media (max-width: 1200px) {
  .footer-grid {
    grid-template-columns: 1.5fr 1fr 1fr 1fr;
    gap: 2rem;
  }
  
  .footer-stats {
    gap: 1rem;
  }
}

@media (max-width: 992px) {
  .footer-grid {
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
  }
  
  .footer-brand {
    grid-column: 1 / -1;
    padding-right: 0;
    margin-bottom: 1rem;
  }
  
  .footer-stats {
    justify-content: space-around;
  }
  
  .footer-bottom-content {
    flex-direction: column;
    text-align: center;
    gap: 1.5rem;
  }
  
  .footer-bottom-right {
    align-items: center;
  }
  
  .contact-info {
    align-items: center;
  }
  
  .footer-disclaimer {
    text-align: center;
  }
}

@media (max-width: 768px) {
  .footer-main {
    padding: 2rem 0 1rem;
  }
  
  .footer-grid {
    grid-template-columns: 1fr;
    gap: 2rem;
  }
  
  .footer-logo {
    justify-content: center;
    text-align: center;
  }
  
  .footer-description {
    text-align: center;
  }
  
  .footer-stats {
    justify-content: space-around;
  }
  
  .security-features {
    grid-template-columns: 1fr;
  }
  
  .footer-legal {
    justify-content: center;
    flex-wrap: wrap;
  }
  
  .footer-disclaimer p {
    justify-content: center;
  }
  
  .contact-info {
    align-items: center;
  }
}

@media (max-width: 480px) {
  .footer-wave {
    top: -30px;
    height: 40px;
  }
  
  .footer-main {
    padding: 2rem 0 1rem;
  }
  
  .footer-logo-icon {
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
  }
  
  .footer-logo-text h3 {
    font-size: 1.5rem;
  }
  
  .footer-stats {
    flex-direction: column;
    gap: 1rem;
  }
  
  .social-links {
    justify-content: center;
  }
}
</style>

<script>
// Set current year
document.getElementById('current-year').textContent = new Date().getFullYear();

// Add smooth scroll to footer links
document.querySelectorAll('.footer-links a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function (e) {
    e.preventDefault();
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      target.scrollIntoView({
        behavior: 'smooth'
      });
    }
  });
});

// Animate stats on scroll
const observerOptions = {
  threshold: 0.5,
  rootMargin: '0px 0px -100px 0px'
};

const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      const statNumbers = entry.target.querySelectorAll('.stat-number');
      statNumbers.forEach(stat => {
        stat.style.animation = 'none';
        stat.offsetHeight; // Trigger reflow
        stat.style.animation = 'countUp 2s ease-out';
      });
    }
  });
}, observerOptions);

const footerStats = document.querySelector('.footer-stats');
if (footerStats) {
  observer.observe(footerStats);
}
</script>

<style>
@keyframes countUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>