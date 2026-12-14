<?php
$page_title = "About BitPe - Your Bitcoin Gateway";
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();
include 'partials/header.php';
?>

  <!-- Main Content -->
  <main class="main-content">
    <!-- Hero Section -->
    <section class="hero-section">
      <div class="container">
        <div class="hero-content">
          <div class="hero-text">
            <h1 class="hero-title">
              <span class="gradient-text">About BitPe</span>
              <i class="fab fa-bitcoin bitcoin-icon"></i>
            </h1>
            <p class="hero-subtitle">Your trusted gateway to the world of cryptocurrency</p>
            <p class="hero-description">
              BitPe is more than just a cryptocurrency platform - we're your bridge to the future of finance. 
              Built with security, simplicity, and innovation at our core.
            </p>
          </div>
          <div class="hero-visual">
            <div class="bitcoin-animation">
              <i class="fab fa-bitcoin"></i>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Features Grid -->
    <section class="features-section">
      <div class="container">
        <div class="section-header">
          <h2>Why Choose BitPe?</h2>
          <p>Experience the future of cryptocurrency trading with our cutting-edge platform</p>
        </div>
        <div class="features-grid">
          <div class="feature-card hover-scale">
            <div class="feature-icon">
              <i class="fas fa-shield-alt"></i>
            </div>
            <h3>Bank-Level Security</h3>
            <p>Your funds are protected with military-grade encryption, cold storage, and multi-factor authentication.</p>
            <div class="feature-stats">
              <span><i class="fas fa-check"></i> 256-bit SSL</span>
              <span><i class="fas fa-check"></i> Cold Storage</span>
            </div>
          </div>
          
          <div class="feature-card hover-scale">
            <div class="feature-icon">
              <i class="fas fa-bolt"></i>
            </div>
            <h3>Lightning Fast</h3>
            <p>Experience instant transactions and real-time updates with our optimized blockchain infrastructure.</p>
            <div class="feature-stats">
              <span><i class="fas fa-check"></i> Sub-second processing</span>
              <span><i class="fas fa-check"></i> Real-time updates</span>
            </div>
          </div>
          
          <div class="feature-card hover-scale">
            <div class="feature-icon">
              <i class="fas fa-chart-line"></i>
            </div>
            <h3>Smart Analytics</h3>
            <p>Make informed decisions with our comprehensive portfolio tracking and market analysis tools.</p>
            <div class="feature-stats">
              <span><i class="fas fa-check"></i> Live market data</span>
              <span><i class="fas fa-check"></i> Portfolio insights</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- About Bitcoin Section -->
    <section class="bitcoin-section">
      <div class="container">
        <div class="bitcoin-content">
          <div class="bitcoin-text">
            <h2><i class="fab fa-bitcoin"></i> Understanding Bitcoin</h2>
            <p class="lead">
              Bitcoin is the world's first decentralized cryptocurrency – a revolutionary digital asset that uses 
              public-key cryptography to record, sign and send transactions over the Bitcoin blockchain.
            </p>
            <p>
              Launched on January 3, 2009, by the pseudonymous Satoshi Nakamoto, Bitcoin represents a peer-to-peer 
              electronic payment system that enables direct value transfer without intermediaries. Think of it as 
              the email of the financial world – transparent, immutable, and powered by blockchain technology.
            </p>
            
            <div class="bitcoin-benefits">
              <div class="benefit-item">
                <i class="fas fa-globe"></i>
                <span>Global accessibility</span>
              </div>
              <div class="benefit-item">
                <i class="fas fa-clock"></i>
                <span>24/7 trading</span>
              </div>
              <div class="benefit-item">
                <i class="fas fa-lock"></i>
                <span>Decentralized security</span>
              </div>
              <div class="benefit-item">
                <i class="fas fa-chart-line"></i>
                <span>Investment potential</span>
              </div>
            </div>
          </div>
          
          <div class="bitcoin-stats">
            <div class="stats-container">
              <div class="stat-card">
                <div class="stat-icon">
                  <i class="fas fa-coins"></i>
                </div>
                <div class="stat-content">
                  <h3>21M</h3>
                  <p>Maximum Supply</p>
                </div>
              </div>
              
              <div class="stat-card">
                <div class="stat-icon">
                  <i class="fas fa-calendar"></i>
                </div>
                <div class="stat-content">
                  <h3>2009</h3>
                  <p>Founded</p>
                </div>
              </div>
              
              <div class="stat-card">
                <div class="stat-icon">
                  <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                  <h3>100M+</h3>
                  <p>Global Users</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Team Section -->
    <section class="team-section">
      <div class="container">
        <div class="section-header">
          <h2>Meet the Creator</h2>
          <p>Passionate about making cryptocurrency accessible to everyone</p>
        </div>
        
        <div class="team-card">
          <div class="team-member">
            <div class="member-avatar">
              <div class="avatar-container">
                <i class="fas fa-user"></i>
              </div>
              <div class="avatar-status">
                <i class="fas fa-circle"></i>
              </div>
            </div>
            
            <div class="member-info">
              <h3>Priyanshu Gupta</h3>
              <p class="member-title">Founder & Lead Developer</p>
              <p class="member-description">
                A passionate developer dedicated to making cryptocurrency accessible to everyone. 
                With a vision to bridge traditional finance and digital assets, Priyanshu created 
                BitPe to empower users with secure and intuitive Bitcoin transactions.
              </p>
              
              <div class="member-skills">
                <span class="skill-tag">Blockchain</span>
                <span class="skill-tag">Full-Stack Development</span>
                <span class="skill-tag">Cybersecurity</span>
                <span class="skill-tag">UI/UX Design</span>
              </div>
              
              <div class="member-links">
                <a href="https://www.linkedin.com/in/pguptajapan/" target="_blank" rel="noopener noreferrer" class="member-link">
                  <i class="fab fa-linkedin"></i>
                  <span>LinkedIn</span>
                </a>
                <a href="https://github.com/priyanshuguptaiitg" target="_blank" rel="noopener noreferrer" class="member-link">
                  <i class="fab fa-github"></i>
                  <span>GitHub</span>
                </a>
                <a href="mailto:priyanshuguptaiitg@gmail.com" class="member-link">
                  <i class="fas fa-envelope"></i>
                  <span>Contact</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Trust Indicators -->
    <section class="trust-section">
      <div class="container">
        <div class="trust-grid">
          <div class="trust-item">
            <div class="trust-icon">
              <i class="fas fa-check-circle"></i>
            </div>
            <h4>Regulatory Compliance</h4>
            <p>Fully compliant with global financial regulations and standards.</p>
          </div>
          
          <div class="trust-item">
            <div class="trust-icon">
              <i class="fas fa-headset"></i>
            </div>
            <h4>24/7 Support</h4>
            <p>Our expert team is available around the clock to assist you.</p>
          </div>
          
          <div class="trust-item">
            <div class="trust-icon">
              <i class="fas fa-mobile-alt"></i>
            </div>
            <h4>Mobile Optimized</h4>
            <p>Seamless experience across all your devices and platforms.</p>
          </div>
          
          <div class="trust-item">
            <div class="trust-icon">
              <i class="fas fa-graduation-cap"></i>
            </div>
            <h4>Educational Resources</h4>
            <p>Learn about cryptocurrency with our comprehensive guides and tutorials.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Legal Documents Section -->
    <section class="legal-section">
      <div class="container">
        <div class="section-header">
          <h2>Legal Documents</h2>
          <p>Important information about your rights and responsibilities when using BitPe</p>
        </div>
        
        <div class="legal-tabs">
          <button class="tab-btn active" onclick="showTab('privacy')">Privacy Policy</button>
          <button class="tab-btn" onclick="showTab('terms')">Terms of Service</button>
          <button class="tab-btn" onclick="showTab('disclaimer')">Risk Disclaimer</button>
        </div>
        
        <div class="legal-content">
          <!-- Privacy Policy -->
          <div id="privacy" class="tab-content active">
            <div class="legal-document">
              <h3><i class="fas fa-user-shield"></i> Privacy Policy</h3>
              <p class="last-updated">Last updated: January 2025</p>
              
              <div class="document-section">
                <h4>1. Information We Collect</h4>
                <p>BitPe collects information you provide directly to us, such as when you create an account, make transactions, or contact us for support. This includes:</p>
                <ul>
                  <li>Account information (username, email, encrypted password)</li>
                  <li>Transaction data (Bitcoin addresses, amounts, timestamps)</li>
                  <li>Device and usage information for security purposes</li>
                  <li>Communication records with our support team</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>2. How We Use Your Information</h4>
                <p>We use the information we collect to:</p>
                <ul>
                  <li>Provide, maintain, and improve our services</li>
                  <li>Process transactions and send related communications</li>
                  <li>Protect against fraud and ensure platform security</li>
                  <li>Comply with legal obligations and regulatory requirements</li>
                  <li>Provide customer support and respond to inquiries</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>3. Data Security</h4>
                <p>We implement industry-standard security measures including:</p>
                <ul>
                  <li>256-bit SSL encryption for all data transmissions</li>
                  <li>Cold storage for cryptocurrency assets</li>
                  <li>Multi-factor authentication options</li>
                  <li>Regular security audits and monitoring</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>4. Information Sharing</h4>
                <p>BitPe does not sell, trade, or otherwise transfer your personal information to third parties without your consent, except:</p>
                <ul>
                  <li>When required by law or legal process</li>
                  <li>To protect our rights and prevent fraud</li>
                  <li>With your explicit consent</li>
                  <li>To trusted service providers who assist in platform operations</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>5. Your Rights</h4>
                <p>You have the right to:</p>
                <ul>
                  <li>Access and review your personal information</li>
                  <li>Request corrections to inaccurate data</li>
                  <li>Delete your account and associated data</li>
                  <li>Opt-out of non-essential communications</li>
                </ul>
              </div>
            </div>
          </div>
          
          <!-- Terms of Service -->
          <div id="terms" class="tab-content">
            <div class="legal-document">
              <h3><i class="fas fa-file-contract"></i> Terms of Service</h3>
              <p class="last-updated">Last updated: January 2025</p>
              
              <div class="document-section">
                <h4>1. Acceptance of Terms</h4>
                <p>By accessing and using BitPe, you accept and agree to be bound by these Terms of Service. If you do not agree to these terms, please do not use our platform.</p>
              </div>
              
              <div class="document-section">
                <h4>2. Description of Service</h4>
                <p>BitPe provides a platform for:</p>
                <ul>
                  <li>Bitcoin wallet management and transactions</li>
                  <li>Cryptocurrency trading and exchange services</li>
                  <li>Digital asset storage and security</li>
                  <li>Transaction history and portfolio tracking</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>3. User Responsibilities</h4>
                <p>As a BitPe user, you agree to:</p>
                <ul>
                  <li>Provide accurate and complete information</li>
                  <li>Maintain the security of your account credentials</li>
                  <li>Comply with all applicable laws and regulations</li>
                  <li>Not use the platform for illegal activities</li>
                  <li>Not attempt to manipulate or exploit the platform</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>4. Prohibited Activities</h4>
                <p>Users are prohibited from:</p>
                <ul>
                  <li>Money laundering or financing illegal activities</li>
                  <li>Creating multiple accounts to circumvent limits</li>
                  <li>Using automated systems to access the platform</li>
                  <li>Attempting to gain unauthorized access to other accounts</li>
                  <li>Interfering with platform operations or security measures</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>5. Limitation of Liability</h4>
                <p>BitPe shall not be liable for:</p>
                <ul>
                  <li>Market volatility and cryptocurrency price fluctuations</li>
                  <li>Network delays or blockchain congestion</li>
                  <li>User error or loss of access credentials</li>
                  <li>Third-party service interruptions</li>
                  <li>Regulatory changes affecting cryptocurrency use</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>6. Account Termination</h4>
                <p>BitPe reserves the right to suspend or terminate accounts for violations of these terms, suspicious activity, or legal requirements. Users may close their accounts at any time through the platform settings.</p>
              </div>
            </div>
          </div>
          
          <!-- Risk Disclaimer -->
          <div id="disclaimer" class="tab-content">
            <div class="legal-document">
              <h3><i class="fas fa-exclamation-triangle"></i> Risk Disclaimer</h3>
              <p class="last-updated">Last updated: January 2025</p>
              
              <div class="document-section">
                <h4>1. General Investment Risk</h4>
                <p><strong>Cryptocurrency investments carry significant risk and may not be suitable for all investors.</strong> The value of Bitcoin and other cryptocurrencies can be highly volatile and may result in substantial losses.</p>
              </div>
              
              <div class="document-section">
                <h4>2. Market Volatility</h4>
                <p>Cryptocurrency markets are subject to extreme price volatility, which may be caused by:</p>
                <ul>
                  <li>Regulatory announcements and changes</li>
                  <li>Market manipulation and speculation</li>
                  <li>Technical developments and network issues</li>
                  <li>Economic factors and global events</li>
                  <li>Media coverage and public sentiment</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>3. Regulatory Risk</h4>
                <p>Cryptocurrency regulations vary by jurisdiction and are constantly evolving. Changes in regulatory status could:</p>
                <ul>
                  <li>Affect the legal status of cryptocurrencies</li>
                  <li>Impact platform operations and availability</li>
                  <li>Require additional compliance measures</li>
                  <li>Restrict access to certain features or services</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>4. Technical Risks</h4>
                <p>Cryptocurrency transactions involve technical risks including:</p>
                <ul>
                  <li>Irreversible transactions - Bitcoin transactions cannot be reversed</li>
                  <li>Network congestion causing delays or higher fees</li>
                  <li>Smart contract vulnerabilities and bugs</li>
                  <li>Private key loss resulting in permanent asset loss</li>
                  <li>Potential security breaches or hacking attempts</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>5. Platform-Specific Risks</h4>
                <p>Using BitPe involves additional considerations:</p>
                <ul>
                  <li>Platform downtime may temporarily restrict access to funds</li>
                  <li>System updates may cause temporary service interruptions</li>
                  <li>Third-party integrations may affect platform functionality</li>
                  <li>Custodial risks associated with platform-managed wallets</li>
                </ul>
              </div>
              
              <div class="document-section">
                <h4>6. Risk Management Recommendations</h4>
                <p>To minimize risks when using BitPe:</p>
                <ul>
                  <li>Only invest what you can afford to lose completely</li>
                  <li>Diversify your investments across different asset classes</li>
                  <li>Keep your account credentials secure and private</li>
                  <li>Regularly monitor your account for unauthorized activity</li>
                  <li>Stay informed about market conditions and regulatory changes</li>
                  <li>Consider consulting with financial advisors before making large investments</li>
                </ul>
              </div>
              
              <div class="document-section risk-warning">
                <div class="warning-box">
                  <i class="fas fa-exclamation-triangle"></i>
                  <div>
                    <h5>Important Warning</h5>
                    <p>Past performance does not guarantee future results. Cryptocurrency investments can lose value rapidly and completely. BitPe does not provide investment advice and users are solely responsible for their investment decisions.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <style>
    .main-content {
      margin-top: 80px;
    }

    .hero-section {
      background: var(--gradient-primary);
      color: white;
      padding: 5rem 0;
      position: relative;
      overflow: hidden;
    }

    .hero-section::before {
      content: '';
      position: absolute;
      top: 0;
      right: 0;
      width: 50%;
      height: 100%;
      background: rgba(247, 147, 26, 0.1);
      clip-path: polygon(30% 0%, 100% 0%, 100% 100%, 0% 100%);
    }

    .hero-content {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 4rem;
      align-items: center;
      position: relative;
      z-index: 1;
    }

    .hero-title {
      font-size: 3.5rem;
      font-weight: 800;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .gradient-text {
      background: linear-gradient(135deg, #ffffff 0%, #f7931a 100%);
      background-clip: text;
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .bitcoin-icon {
      color: var(--accent-color);
      animation: spin 10s linear infinite;
    }

    .hero-subtitle {
      font-size: 1.25rem;
      margin-bottom: 1.5rem;
      color: rgba(255, 255, 255, 0.9);
    }

    .hero-description {
      font-size: 1.1rem;
      line-height: 1.8;
      color: rgba(255, 255, 255, 0.8);
    }

    .hero-visual {
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .bitcoin-animation {
      width: 300px;
      height: 300px;
      background: rgba(247, 147, 26, 0.2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
    }

    .bitcoin-animation i {
      font-size: 8rem;
      color: var(--accent-color);
      animation: pulse 3s ease-in-out infinite;
    }

    .bitcoin-animation::before {
      content: '';
      position: absolute;
      inset: -20px;
      border: 2px solid rgba(247, 147, 26, 0.3);
      border-radius: 50%;
      animation: rotate 20s linear infinite;
    }

    .features-section {
      padding: 6rem 0;
      background: white;
    }

    .section-header {
      text-align: center;
      margin-bottom: 4rem;
    }

    .section-header h2 {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 1rem;
      color: var(--gray-800);
    }

    .section-header p {
      font-size: 1.1rem;
      color: var(--gray-600);
      max-width: 600px;
      margin: 0 auto;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 2rem;
    }

    .feature-card {
      background: white;
      padding: 2.5rem;
      border-radius: var(--border-radius-xl);
      box-shadow: var(--shadow);
      border: 1px solid var(--gray-200);
      text-align: center;
      transition: var(--transition-base);
    }

    .feature-card:hover {
      box-shadow: var(--shadow-xl);
      transform: translateY(-5px);
    }

    .feature-icon {
      width: 80px;
      height: 80px;
      background: var(--gradient-primary);
      border-radius: var(--border-radius-lg);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 2rem;
      font-size: 2rem;
      color: white;
    }

    .feature-card h3 {
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 1rem;
      color: var(--gray-800);
    }

    .feature-card p {
      color: var(--gray-600);
      line-height: 1.6;
      margin-bottom: 1.5rem;
    }

    .feature-stats {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }

    .feature-stats span {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      font-size: 0.9rem;
      color: var(--success-color);
      font-weight: 500;
    }

    .bitcoin-section {
      padding: 6rem 0;
      background: var(--gray-100);
    }

    .bitcoin-content {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 4rem;
      align-items: center;
    }

    .bitcoin-text h2 {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 2rem;
      color: var(--gray-800);
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .bitcoin-text h2 i {
      color: var(--accent-color);
    }

    .lead {
      font-size: 1.25rem;
      font-weight: 500;
      color: var(--gray-700);
      line-height: 1.7;
      margin-bottom: 2rem;
    }

    .bitcoin-text p {
      line-height: 1.8;
      color: var(--gray-600);
      margin-bottom: 2rem;
    }

    .bitcoin-benefits {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
    }

    .benefit-item {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 1rem;
      background: white;
      border-radius: var(--border-radius);
      box-shadow: var(--shadow-sm);
    }

    .benefit-item i {
      color: var(--accent-color);
      font-size: 1.25rem;
    }

    .benefit-item span {
      font-weight: 500;
      color: var(--gray-700);
    }

    .stats-container {
      display: flex;
      flex-direction: column;
      gap: 1.5rem;
    }

    .stat-card {
      background: white;
      padding: 2rem;
      border-radius: var(--border-radius-lg);
      box-shadow: var(--shadow);
      display: flex;
      align-items: center;
      gap: 1.5rem;
      transition: var(--transition-base);
    }

    .stat-card:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-lg);
    }

    .stat-icon {
      width: 60px;
      height: 60px;
      background: var(--gradient-accent);
      border-radius: var(--border-radius-lg);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      color: white;
    }

    .stat-content h3 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      color: var(--gray-800);
    }

    .stat-content p {
      color: var(--gray-600);
      margin: 0;
    }

    .team-section {
      padding: 6rem 0;
      background: white;
    }

    .team-card {
      max-width: 800px;
      margin: 0 auto;
      background: white;
      border-radius: var(--border-radius-xl);
      box-shadow: var(--shadow-lg);
      overflow: hidden;
      border: 1px solid var(--gray-200);
    }

    .team-member {
      display: flex;
      padding: 3rem;
      gap: 3rem;
    }

    .member-avatar {
      position: relative;
      flex-shrink: 0;
    }

    .avatar-container {
      width: 150px;
      height: 150px;
      background: var(--gradient-primary);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 4rem;
      color: white;
      box-shadow: var(--shadow-lg);
    }

    .avatar-status {
      position: absolute;
      bottom: 10px;
      right: 10px;
      width: 30px;
      height: 30px;
      background: var(--success-color);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 4px solid white;
    }

    .avatar-status i {
      font-size: 0.75rem;
      color: white;
    }

    .member-info h3 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      color: var(--gray-800);
    }

    .member-title {
      font-size: 1.1rem;
      color: var(--accent-color);
      font-weight: 600;
      margin-bottom: 1.5rem;
    }

    .member-description {
      line-height: 1.8;
      color: var(--gray-600);
      margin-bottom: 2rem;
    }

    .member-skills {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      margin-bottom: 2rem;
    }

    .skill-tag {
      background: var(--gray-100);
      color: var(--gray-700);
      padding: 0.5rem 1rem;
      border-radius: var(--border-radius-pill);
      font-size: 0.85rem;
      font-weight: 500;
    }

    .member-links {
      display: flex;
      gap: 1rem;
    }

    .member-link {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.75rem 1.5rem;
      background: var(--gray-100);
      color: var(--gray-700);
      text-decoration: none;
      border-radius: var(--border-radius);
      font-weight: 500;
      transition: var(--transition-base);
    }

    .member-link:hover {
      background: var(--primary-color);
      color: white;
      transform: translateY(-2px);
    }

    .trust-section {
      padding: 6rem 0;
      background: var(--gray-100);
    }

    .trust-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 2rem;
    }

    .trust-item {
      background: white;
      padding: 2rem;
      border-radius: var(--border-radius-lg);
      box-shadow: var(--shadow);
      text-align: center;
      transition: var(--transition-base);
    }

    .trust-item:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-lg);
    }

    .trust-icon {
      width: 60px;
      height: 60px;
      background: var(--gradient-success);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1.5rem;
      font-size: 1.5rem;
      color: white;
    }

    .trust-item h4 {
      font-size: 1.25rem;
      font-weight: 600;
      margin-bottom: 1rem;
      color: var(--gray-800);
    }

    .trust-item p {
      color: var(--gray-600);
      line-height: 1.6;
    }

    .legal-section {
      padding: 6rem 0;
      background: white;
    }

    .legal-tabs {
      display: flex;
      justify-content: center;
      gap: 0.5rem;
      margin-bottom: 3rem;
      background: var(--gray-100);
      padding: 0.5rem;
      border-radius: var(--border-radius-xl);
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
      margin-bottom: 3rem;
    }

    .tab-btn {
      flex: 1;
      padding: 1rem 2rem;
      background: none;
      border: none;
      border-radius: var(--border-radius-lg);
      font-weight: 600;
      color: var(--gray-600);
      cursor: pointer;
      transition: var(--transition-base);
      font-size: 0.9rem;
    }

    .tab-btn:hover {
      color: var(--primary-color);
      background: rgba(26, 54, 93, 0.05);
    }

    .tab-btn.active {
      background: white;
      color: var(--primary-color);
      box-shadow: var(--shadow);
    }

    .legal-content {
      max-width: 900px;
      margin: 0 auto;
    }

    .tab-content {
      display: none;
      animation: fadeIn 0.5s ease-in-out;
    }

    .tab-content.active {
      display: block;
    }

    .legal-document {
      background: white;
      border-radius: var(--border-radius-xl);
      box-shadow: var(--shadow-lg);
      padding: 3rem;
      border: 1px solid var(--gray-200);
    }

    .legal-document h3 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 1rem;
      color: var(--primary-color);
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .last-updated {
      color: var(--gray-500);
      font-size: 0.9rem;
      margin-bottom: 2.5rem;
      font-style: italic;
    }

    .document-section {
      margin-bottom: 2.5rem;
    }

    .document-section:last-child {
      margin-bottom: 0;
    }

    .document-section h4 {
      font-size: 1.25rem;
      font-weight: 600;
      color: var(--gray-800);
      margin-bottom: 1rem;
      padding-bottom: 0.5rem;
      border-bottom: 2px solid var(--gray-200);
    }

    .document-section p {
      line-height: 1.8;
      color: var(--gray-600);
      margin-bottom: 1rem;
    }

    .document-section ul {
      list-style: none;
      padding-left: 0;
    }

    .document-section li {
      position: relative;
      padding-left: 2rem;
      margin-bottom: 0.75rem;
      line-height: 1.6;
      color: var(--gray-600);
    }

    .document-section li::before {
      content: '•';
      position: absolute;
      left: 0.5rem;
      color: var(--accent-color);
      font-weight: bold;
      font-size: 1.2rem;
    }

    .risk-warning {
      margin-top: 2rem;
    }

    .warning-box {
      background: linear-gradient(135deg, rgba(244, 67, 54, 0.1), rgba(255, 152, 0, 0.1));
      border: 2px solid rgba(244, 67, 54, 0.2);
      border-radius: var(--border-radius-lg);
      padding: 2rem;
      display: flex;
      align-items: flex-start;
      gap: 1rem;
    }

    .warning-box i {
      color: #f44336;
      font-size: 1.5rem;
      flex-shrink: 0;
      margin-top: 0.25rem;
    }

    .warning-box h5 {
      font-size: 1.1rem;
      font-weight: 700;
      color: #f44336;
      margin: 0 0 0.75rem 0;
    }

    .warning-box p {
      margin: 0;
      color: var(--gray-700);
      font-weight: 500;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes spin {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }

    @keyframes pulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.1); }
    }

    @keyframes rotate {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }

    /* Responsive Design */
    @media (max-width: 992px) {
      .hero-content,
      .bitcoin-content {
        grid-template-columns: 1fr;
        gap: 3rem;
        text-align: center;
      }
      
      .team-member {
        flex-direction: column;
        text-align: center;
        gap: 2rem;
      }
      
      .bitcoin-benefits {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 768px) {
      .hero-title {
        font-size: 2.5rem;
      }
      
      .bitcoin-animation {
        width: 200px;
        height: 200px;
      }
      
      .bitcoin-animation i {
        font-size: 5rem;
      }
      
      .features-grid {
        grid-template-columns: 1fr;
      }
      
      .trust-grid {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      }
      
      .legal-tabs {
        flex-direction: column;
        gap: 0.5rem;
      }
      
      .tab-btn {
        text-align: center;
      }
      
      .legal-document {
        padding: 2rem;
      }
      
      .legal-document h3 {
        font-size: 1.5rem;
        flex-direction: column;
        gap: 0.5rem;
        text-align: center;
      }
    }
  </style>

<?php include 'partials/footer.php'; ?>

<script>
  // Add entrance animations
  document.addEventListener('DOMContentLoaded', function() {
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
        }
      });
    }, observerOptions);

    // Animate cards on scroll
    document.querySelectorAll('.feature-card, .stat-card, .trust-item').forEach(card => {
      card.style.opacity = '0';
      card.style.transform = 'translateY(30px)';
      card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
      observer.observe(card);
    });
  });

  // Tab switching functionality
  function showTab(tabName) {
    // Hide all tab contents
    const tabContents = document.querySelectorAll('.tab-content');
    tabContents.forEach(content => {
      content.classList.remove('active');
    });

    // Remove active class from all tab buttons
    const tabBtns = document.querySelectorAll('.tab-btn');
    tabBtns.forEach(btn => {
      btn.classList.remove('active');
    });

    // Show the selected tab content
    const selectedTab = document.getElementById(tabName);
    if (selectedTab) {
      selectedTab.classList.add('active');
    }

    // Add active class to the correct button based on onclick attribute
    tabBtns.forEach(btn => {
      const onclick = btn.getAttribute('onclick');
      if (onclick && onclick.includes(`'${tabName}'`)) {
        btn.classList.add('active');
      }
    });

    // Smooth scroll to legal section after a short delay
    setTimeout(() => {
      const legalSection = document.querySelector('.legal-section');
      if (legalSection) {
        legalSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }, 200);

    // Update URL hash if not already set
    if (window.location.hash !== `#${tabName}`) {
      history.replaceState(null, null, `#${tabName}`);
    }
  }

  // Handle URL hash for direct linking to tabs
  function handleHashChange() {
    const hash = window.location.hash;
    console.log('Hash changed to:', hash); // Debug log
    
    if (hash === '#privacy' || hash === '#terms' || hash === '#disclaimer') {
      const tabName = hash.substring(1);
      console.log('Switching to tab:', tabName); // Debug log
      
      // Wait for DOM to be ready and then show tab
      setTimeout(() => {
        showTab(tabName);
      }, 300);
    }
  }

  // Handle both initial load and hash changes
  window.addEventListener('load', function() {
    console.log('Page loaded, checking hash:', window.location.hash);
    handleHashChange();
  });
  
  window.addEventListener('hashchange', function() {
    console.log('Hash change event triggered');
    handleHashChange();
  });

  // Also check hash on DOM content loaded
  document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, checking hash:', window.location.hash);
    handleHashChange();
  });

  // Additional check after a short delay for late-loading content
  setTimeout(() => {
    if (window.location.hash) {
      console.log('Final hash check after delay:', window.location.hash);
      handleHashChange();
    }
  }, 1000);
</script>