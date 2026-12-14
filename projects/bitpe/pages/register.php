<?php
require_once dirname(__DIR__) . '/core.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

// Get countries list for registration form
$countries = $dataManager ? $dataManager->getCountries() : [];
if (!is_array($countries)) {
    $countries = [];
}

$errors = [];
$success = false;
$step_data = [];

if (isset($_POST['complete_registration'])) {
    if (!Security::rateLimitCheck('register', 3, 600)) {
        $errors[] = 'Too many registration attempts. Please try again later.';
    } elseif (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
        Security::logSecurityEvent('CSRF token validation failed on registration');
    } else {
        $username = Security::sanitizeInput($_POST['username'] ?? '');
        $email = Security::sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $full_name = Security::sanitizeInput($_POST['full_name'] ?? '');
        $phone = Security::sanitizeInput($_POST['phone'] ?? '');
        $country = Security::sanitizeInput($_POST['country'] ?? '');
        $terms_accepted = isset($_POST['terms_accepted']);
        $newsletter = isset($_POST['newsletter']);
        
        if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
            $errors[] = 'All required fields must be filled.';
        } elseif (!Security::validateUsername($username)) {
            $errors[] = 'Username must be 4-21 characters containing only a-z and 0-9.';
        } elseif (!Security::validateEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (!Security::validatePassword($password)) {
            $errors[] = 'Password must be 6-10 characters with uppercase, lowercase, number and special character.';
        } elseif (!$terms_accepted) {
            $errors[] = 'You must accept the terms and conditions.';
        } else {
            if ($db === null) {
                $errors[] = 'Database connection error. Please try again later.';
                error_log('Registration attempt failed - database not available');
            } else {
                try {
                    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
                    $stmt->bind_param("ss", $email, $username);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $errors[] = 'Email or Username already exists.';
                    } else {
                        $hashedPassword = Security::hashPassword($password);
                        
                        $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                        $stmt->bind_param("sss", $username, $email, $hashedPassword);
                        
                        if ($stmt->execute()) {
                            $success = true;
                            $step_data = [
                                'username' => $username,
                                'email' => $email,
                                'full_name' => $full_name,
                                'phone' => $phone,
                                'country' => $country
                            ];
                            Security::logSecurityEvent('User registered successfully', 'Username: ' . $username);
                        } else {
                            $errors[] = 'Registration failed. Please try again.';
                            Security::logSecurityEvent('Registration failed', 'Username: ' . $username);
                        }
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    error_log('Registration error: ' . $e->getMessage());
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="msapplication-TileColor" content="#da532c" />
  <meta name="theme-color" content="#1a365d" />
  <link rel="apple-touch-icon" sizes="180x180" href="../images/apple-touch-icon.png" />
  <link rel="icon" type="image/png" sizes="32x32" href="../images/favicon-32x32.png" />
  <link rel="icon" type="image/png" sizes="16x16" href="../images/favicon-16x16.png" />
  <link rel="manifest" href="../images/site.webmanifest" />
  <link rel="mask-icon" href="../images/safari-pinned-tab.svg" color="#5bbad5" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="../css/modern-style.css">
  <title>Create Your BitPe Wallet - Join the Bitcoin Revolution</title>
</head>

<body>
  <?php if ($success && !empty($step_data)): ?>
  <!-- Registration Success -->
  <div class="registration-success">
    <div class="success-container">
      <div class="success-content">
        <div class="success-animation">
          <div class="success-icon">
            <i class="fas fa-check-circle"></i>
          </div>
          <div class="confetti"></div>
        </div>
        
        <h1 class="success-title">Welcome to BitPe!</h1>
        <p class="success-subtitle">Your Bitcoin wallet has been created successfully</p>
        
        <div class="success-details">
          <div class="detail-item">
            <div class="detail-icon">
              <i class="fas fa-user"></i>
            </div>
            <div class="detail-content">
              <span class="detail-label">Username</span>
              <span class="detail-value"><?php echo htmlspecialchars($step_data['username']); ?></span>
            </div>
          </div>
          
          <div class="detail-item">
            <div class="detail-icon">
              <i class="fas fa-envelope"></i>
            </div>
            <div class="detail-content">
              <span class="detail-label">Email</span>
              <span class="detail-value"><?php echo htmlspecialchars($step_data['email']); ?></span>
            </div>
          </div>
          
          <div class="detail-item">
            <div class="detail-icon">
              <i class="fas fa-wallet"></i>
            </div>
            <div class="detail-content">
              <span class="detail-label">Initial Balance</span>
              <span class="detail-value">0.00000000 BTC</span>
            </div>
          </div>
        </div>
        
        <div class="next-steps">
          <h3>What's Next?</h3>
          <div class="steps-grid">
            <div class="next-step">
              <div class="step-number">1</div>
              <div class="step-content">
                <h4>Secure Your Account</h4>
                <p>Enable two-factor authentication for enhanced security</p>
              </div>
            </div>
            
            <div class="next-step">
              <div class="step-number">2</div>
              <div class="step-content">
                <h4>Add Funds</h4>
                <p>Recharge your wallet to start using Bitcoin</p>
              </div>
            </div>
            
            <div class="next-step">
              <div class="step-number">3</div>
              <div class="step-content">
                <h4>Start Trading</h4>
                <p>Explore our trading features and marketplace</p>
              </div>
            </div>
          </div>
        </div>
        
        <div class="success-actions">
          <a href="../index.php?registered=1" class="btn btn-primary btn-lg">
            <i class="fas fa-sign-in-alt"></i> Login to Your Wallet
          </a>
          <a href="../index.php" class="btn btn-secondary">
            <i class="fas fa-home"></i> Back to Home
          </a>
        </div>
      </div>
    </div>
  </div>
  
  <?php else: ?>
  <!-- Multi-Step Registration -->
  <div class="registration-container">
    <div class="registration-card">
      <!-- Header -->
      <div class="registration-header">
        <div class="brand-logo">
          <div class="logo-icon">
            <i class="fab fa-bitcoin"></i>
          </div>
          <div class="logo-text">
            <h1>BitPe</h1>
            <p>Bitcoin & Beyond</p>
          </div>
        </div>
        <div class="header-text">
          <h2>Create Your Bitcoin Wallet</h2>
          <p>Join thousands of users in the cryptocurrency revolution</p>
        </div>
      </div>
      
      <!-- Progress Steps -->
      <div class="progress-container">
        <div class="progress-bar">
          <div class="progress-fill" id="progressFill"></div>
        </div>
        <div class="progress-steps">
          <div class="step active" id="step-1">
            <div class="step-circle">1</div>
            <span class="step-label">Account</span>
          </div>
          <div class="step" id="step-2">
            <div class="step-circle">2</div>
            <span class="step-label">Personal</span>
          </div>
          <div class="step" id="step-3">
            <div class="step-circle">3</div>
            <span class="step-label">Security</span>
          </div>
          <div class="step" id="step-4">
            <div class="step-circle">4</div>
            <span class="step-label">Complete</span>
          </div>
        </div>
      </div>
      
      <!-- Error Display -->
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
      
      <!-- Registration Form -->
      <form id="registrationForm" action="" method="POST" class="registration-form">
        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
        <input type="hidden" name="complete_registration" value="1">
        
        <!-- Step 1: Account Information -->
        <div class="form-step active" id="form-step-1">
          <div class="step-content">
            <div class="step-header">
              <div class="step-icon">
                <i class="fas fa-user-plus"></i>
              </div>
              <h3>Account Information</h3>
              <p>Choose your username and email address</p>
            </div>
            
            <div class="form-group">
              <label for="username" class="form-label">
                <i class="fas fa-user"></i> Username
              </label>
              <input 
                type="text" 
                id="username"
                name="username" 
                class="form-control"
                placeholder="Choose a unique username"
                pattern="[a-z0-9]{4,21}" 
                title="4-21 characters, lowercase letters and numbers only"
                required
                oninput="validateUsername(this.value)"
              >
              <div class="input-feedback" id="username-feedback"></div>
              <small class="form-help">4-21 characters, lowercase letters and numbers only</small>
            </div>
            
            <div class="form-group">
              <label for="email" class="form-label">
                <i class="fas fa-envelope"></i> Email Address
              </label>
              <input 
                type="email" 
                id="email"
                name="email" 
                class="form-control"
                placeholder="Enter your email address"
                maxlength="100"
                required
                oninput="validateEmail(this.value)"
              >
              <div class="input-feedback" id="email-feedback"></div>
              <small class="form-help">We'll use this to send you important account notifications</small>
            </div>
          </div>
          
          <div class="step-actions">
            <button type="button" class="btn btn-primary" onclick="nextStep(2)" id="step1-next" disabled>
              Next: Personal Info <i class="fas fa-arrow-right"></i>
            </button>
          </div>
        </div>
        
        <!-- Step 2: Personal Information -->
        <div class="form-step" id="form-step-2">
          <div class="step-content">
            <div class="step-header">
              <div class="step-icon">
                <i class="fas fa-id-card"></i>
              </div>
              <h3>Personal Information</h3>
              <p>Tell us a bit about yourself</p>
            </div>
            
            <div class="form-group">
              <label for="full_name" class="form-label">
                <i class="fas fa-user"></i> Full Name
              </label>
              <input 
                type="text" 
                id="full_name"
                name="full_name" 
                class="form-control"
                placeholder="Enter your full name"
                maxlength="100"
                required
              >
              <small class="form-help">Your real name for account verification</small>
            </div>
            
            <div class="form-group">
              <label for="phone" class="form-label">
                <i class="fas fa-phone"></i> Phone Number (Optional)
              </label>
              <input 
                type="tel" 
                id="phone"
                name="phone" 
                class="form-control"
                placeholder="Enter your phone number"
                maxlength="20"
              >
              <small class="form-help">For account recovery and security notifications</small>
            </div>
            
            <div class="form-group">
              <label for="country" class="form-label">
                <i class="fas fa-globe"></i> Country
              </label>
              <select id="country" name="country" class="form-control">
                <option value="">Select your country</option>
                <?php foreach ($countries as $country): ?>
                <option value="<?php echo htmlspecialchars($country['country_code']); ?>">
                  <?php echo htmlspecialchars($country['country_name']); ?>
                </option>
                <?php endforeach; ?>
              </select>
              <small class="form-help">Helps us comply with local regulations</small>
            </div>
          </div>
          
          <div class="step-actions">
            <button type="button" class="btn btn-secondary" onclick="previousStep(1)">
              <i class="fas fa-arrow-left"></i> Back
            </button>
            <button type="button" class="btn btn-primary" onclick="nextStep(3)" id="step2-next">
              Next: Security <i class="fas fa-arrow-right"></i>
            </button>
          </div>
        </div>
        
        <!-- Step 3: Security -->
        <div class="form-step" id="form-step-3">
          <div class="step-content">
            <div class="step-header">
              <div class="step-icon">
                <i class="fas fa-shield-alt"></i>
              </div>
              <h3>Secure Your Account</h3>
              <p>Create a strong password to protect your Bitcoin wallet</p>
            </div>
            
            <div class="form-group">
              <label for="password" class="form-label">
                <i class="fas fa-lock"></i> Password
              </label>
              <div class="password-input-wrapper">
                <input 
                  type="password" 
                  id="password"
                  name="password" 
                  class="form-control"
                  placeholder="Create a strong password"
                  pattern="(?=.*\d)(?=.*[!@#$%^&*+`~=?\|<>/])(?=.*[a-z])(?=.*[A-Z]).{6,10}"
                  title="6-10 characters with uppercase, lowercase, number and special character"
                  required
                  oninput="validatePassword(this.value)"
                >
                <button type="button" class="password-toggle" onclick="togglePasswordVisibility('password')">
                  <i class="fas fa-eye" id="password-eye"></i>
                </button>
              </div>
              <div class="password-strength" id="password-strength">
                <div class="strength-bar">
                  <div class="strength-fill" id="strength-fill"></div>
                </div>
                <span class="strength-text" id="strength-text">Password strength</span>
              </div>
              <div class="password-requirements">
                <div class="requirement" id="req-length">
                  <i class="fas fa-times"></i> At least 6 characters
                </div>
                <div class="requirement" id="req-upper">
                  <i class="fas fa-times"></i> One uppercase letter
                </div>
                <div class="requirement" id="req-lower">
                  <i class="fas fa-times"></i> One lowercase letter
                </div>
                <div class="requirement" id="req-number">
                  <i class="fas fa-times"></i> One number
                </div>
                <div class="requirement" id="req-special">
                  <i class="fas fa-times"></i> One special character
                </div>
              </div>
            </div>
            
            <div class="form-group">
              <label for="confirm_password" class="form-label">
                <i class="fas fa-lock"></i> Confirm Password
              </label>
              <div class="password-input-wrapper">
                <input 
                  type="password" 
                  id="confirm_password"
                  name="confirm_password" 
                  class="form-control"
                  placeholder="Confirm your password"
                  required
                  oninput="validateConfirmPassword()"
                >
                <button type="button" class="password-toggle" onclick="togglePasswordVisibility('confirm_password')">
                  <i class="fas fa-eye" id="confirm_password-eye"></i>
                </button>
              </div>
              <div class="input-feedback" id="confirm-password-feedback"></div>
            </div>
          </div>
          
          <div class="step-actions">
            <button type="button" class="btn btn-secondary" onclick="previousStep(2)">
              <i class="fas fa-arrow-left"></i> Back
            </button>
            <button type="button" class="btn btn-primary" onclick="nextStep(4)" id="step3-next" disabled>
              Next: Complete <i class="fas fa-arrow-right"></i>
            </button>
          </div>
        </div>
        
        <!-- Step 4: Terms & Complete -->
        <div class="form-step" id="form-step-4">
          <div class="step-content">
            <div class="step-header">
              <div class="step-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <h3>Complete Registration</h3>
              <p>Review and accept our terms to create your account</p>
            </div>
            
            <div class="terms-section">
              <div class="terms-box">
                <h4>Terms & Conditions Summary</h4>
                <ul>
                  <li><i class="fas fa-shield-alt"></i> Your Bitcoin wallet is protected by industry-standard encryption</li>
                  <li><i class="fas fa-user-shield"></i> We never store your private keys - you maintain full control</li>
                  <li><i class="fas fa-lock"></i> All transactions are secured using blockchain technology</li>
                  <li><i class="fas fa-eye-slash"></i> We respect your privacy and never share your data</li>
                  <li><i class="fas fa-headset"></i> 24/7 customer support for any issues or questions</li>
                </ul>
              </div>
            </div>
            
            <div class="form-group">
              <label class="checkbox-label">
                <input type="checkbox" id="terms_accepted" name="terms_accepted" required>
                <div class="checkbox-custom">
                  <i class="fas fa-check"></i>
                </div>
                <span>I accept the <a href="#" onclick="showTerms()">Terms & Conditions</a> and <a href="#" onclick="showPrivacy()">Privacy Policy</a></span>
              </label>
            </div>
            
            <div class="form-group">
              <label class="checkbox-label">
                <input type="checkbox" id="newsletter" name="newsletter">
                <div class="checkbox-custom">
                  <i class="fas fa-check"></i>
                </div>
                <span>Send me updates about new features and market insights</span>
              </label>
            </div>
            
            <div class="security-notice">
              <div class="notice-icon">
                <i class="fas fa-info-circle"></i>
              </div>
              <div class="notice-content">
                <h5>Security Reminder</h5>
                <p>Never share your login credentials. BitPe will never ask for your password via email or phone.</p>
              </div>
            </div>
          </div>
          
          <div class="step-actions">
            <button type="button" class="btn btn-secondary" onclick="previousStep(3)">
              <i class="fas fa-arrow-left"></i> Back
            </button>
            <button type="submit" class="btn btn-success btn-lg" id="complete-registration">
              <i class="fas fa-wallet"></i> Create My Bitcoin Wallet
            </button>
          </div>
        </div>
      </form>
      
      <!-- Login Link -->
      <div class="login-link">
        <p>Already have an account? <a href="../index.php">Login here</a></p>
      </div>
    </div>
  </div>
  
  <!-- Background Animation -->
  <div class="bg-animation">
    <div class="crypto-float crypto-1">
      <i class="fab fa-bitcoin"></i>
    </div>
    <div class="crypto-float crypto-2">
      <i class="fab fa-ethereum"></i>
    </div>
    <div class="crypto-float crypto-3">
      <i class="fas fa-coins"></i>
    </div>
  </div>
  <?php endif; ?>
</body>

<!-- Registration Styles -->
<style>
body {
  margin: 0;
  padding: 0;
  min-height: 100vh;
  background: var(--gradient-primary);
  font-family: 'Inter', sans-serif;
  overflow-x: hidden;
}

.registration-container {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
  position: relative;
  z-index: 2;
}

.registration-card {
  background: rgba(255, 255, 255, 0.98);
  backdrop-filter: blur(20px);
  border-radius: 25px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
  width: 100%;
  max-width: 600px;
  overflow: hidden;
  animation: slideUp 0.6s ease;
}

.registration-header {
  background: var(--gradient-primary);
  color: white;
  padding: 3rem 2rem 2rem;
  text-align: center;
  position: relative;
}

.registration-header::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="20" cy="20" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="60" cy="40" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="80" cy="80" r="1" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>') repeat;
  opacity: 0.3;
}

.brand-logo {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1rem;
  margin-bottom: 2rem;
  position: relative;
  z-index: 1;
}

.logo-icon {
  width: 60px;
  height: 60px;
  background: var(--accent-color);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  color: white;
  box-shadow: 0 8px 25px rgba(247, 147, 26, 0.4);
  animation: float 3s ease-in-out infinite;
}

.logo-text h1 {
  font-size: 2rem;
  font-weight: 800;
  margin: 0;
  letter-spacing: -0.5px;
}

.logo-text p {
  font-size: 0.9rem;
  margin: 0;
  opacity: 0.9;
  font-weight: 500;
}

.header-text {
  position: relative;
  z-index: 1;
}

.header-text h2 {
  font-size: 1.8rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
}

.header-text p {
  font-size: 1rem;
  margin: 0;
  opacity: 0.9;
}

.progress-container {
  padding: 1.5rem;
  background: white;
  position: relative;
}

.progress-bar {
  height: 4px;
  background: var(--gray-200);
  border-radius: 2px;
  margin-bottom: 2rem;
  overflow: hidden;
}

.progress-fill {
  height: 100%;
  background: var(--gradient-accent);
  border-radius: 2px;
  width: 25%;
  transition: width 0.4s ease;
}

.progress-steps {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.step {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  flex: 1;
  position: relative;
}

.step-circle {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--gray-300);
  color: var(--gray-600);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.step.active .step-circle {
  background: var(--primary-color);
  color: white;
  transform: scale(1.1);
}

.step.completed .step-circle {
  background: #4CAF50;
  color: white;
}

.step-label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--gray-600);
  transition: color 0.3s ease;
}

.step.active .step-label {
  color: var(--primary-color);
}

.registration-form {
  padding: 1.5rem;
}

.form-step {
  display: none;
  animation: fadeInUp 0.4s ease;
}

.form-step.active {
  display: block;
}

.step-content {
  margin-bottom: 1.5rem;
}

.step-header {
  text-align: center;
  margin-bottom: 2rem;
}

.step-icon {
  width: 60px;
  height: 60px;
  background: var(--gradient-primary);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  margin: 0 auto 1rem;
  box-shadow: 0 8px 25px rgba(26, 54, 93, 0.3);
}

.step-header h3 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: #222222;
}

.step-header p {
  color: #555555;
  margin: 0;
  font-weight: 500;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  color: var(--gray-700);
  margin-bottom: 0.5rem;
  font-size: 0.9rem;
}

.form-control {
  width: 100%;
  padding: 1rem;
  border: 2px solid var(--gray-200);
  border-radius: 12px;
  font-size: 1rem;
  transition: all 0.3s ease;
  background: white;
}

.form-control:focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.1);
}

.form-control:invalid {
  border-color: #f44336;
}

.form-control:valid {
  border-color: #4CAF50;
}

.form-help {
  font-size: 0.8rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
  display: block;
}

.input-feedback {
  font-size: 0.85rem;
  margin-top: 0.5rem;
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.input-feedback.valid {
  color: #4CAF50;
}

.input-feedback.invalid {
  color: #f44336;
}

.password-input-wrapper {
  position: relative;
}

.password-toggle {
  position: absolute;
  right: 1rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--gray-500);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 4px;
  transition: color 0.3s ease;
}

.password-toggle:hover {
  color: var(--primary-color);
}

.password-strength {
  margin-top: 0.75rem;
}

.strength-bar {
  height: 4px;
  background: var(--gray-200);
  border-radius: 2px;
  overflow: hidden;
  margin-bottom: 0.5rem;
}

.strength-fill {
  height: 100%;
  border-radius: 2px;
  transition: all 0.3s ease;
  width: 0%;
}

.strength-text {
  font-size: 0.8rem;
  font-weight: 500;
}

.password-requirements {
  margin-top: 1rem;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 0.5rem;
}

.requirement {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8rem;
  color: var(--gray-500);
  transition: color 0.3s ease;
}

.requirement.valid {
  color: #4CAF50;
}

.requirement.valid i {
  color: #4CAF50;
}

.requirement i {
  width: 12px;
  color: #f44336;
}

.terms-section {
  margin: 1.5rem 0;
}

.terms-box {
  background: #ffffff;
  border: 2px solid #e0e0e0;
  border-radius: 12px;
  padding: 1.5rem;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.terms-box h4 {
  font-size: 1.1rem;
  font-weight: 700;
  margin: 0 0 1rem 0;
  color: #222222;
}

.terms-box ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

.terms-box li {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  margin-bottom: 0.75rem;
  font-size: 0.9rem;
  color: #333333;
  line-height: 1.5;
  font-weight: 500;
}

.terms-box li:last-child {
  margin-bottom: 0;
}

.terms-box li i {
  color: var(--primary-color);
  margin-top: 0.1rem;
  flex-shrink: 0;
}

.checkbox-label {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  cursor: pointer;
  font-size: 0.9rem;
  color: #333333;
  line-height: 1.5;
  font-weight: 500;
}

.checkbox-label a {
  color: #1a365d;
  text-decoration: underline;
  font-weight: 600;
}

.checkbox-label a:hover {
  color: #2d5a87;
}

.checkbox-label input[type="checkbox"] {
  display: none;
}

.checkbox-custom {
  width: 20px;
  height: 20px;
  border: 2px solid var(--gray-300);
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: white;
  transition: all 0.3s ease;
  flex-shrink: 0;
  margin-top: 0.1rem;
}

.checkbox-custom i {
  font-size: 0.7rem;
  color: white;
  opacity: 0;
  transition: opacity 0.2s ease;
}

.checkbox-label input:checked + .checkbox-custom {
  background: var(--primary-color);
  border-color: var(--primary-color);
}

.checkbox-label input:checked + .checkbox-custom i {
  opacity: 1;
}

.security-notice {
  display: flex;
  gap: 1rem;
  background: rgba(76, 175, 80, 0.1);
  border: 1px solid rgba(76, 175, 80, 0.3);
  border-radius: 12px;
  padding: 1rem;
  margin-top: 1.5rem;
}

.notice-icon {
  flex-shrink: 0;
  width: 40px;
  height: 40px;
  background: #4CAF50;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.notice-content h5 {
  font-size: 0.95rem;
  font-weight: 700;
  margin: 0 0 0.25rem 0;
  color: #2E7D32;
}

.notice-content p {
  font-size: 0.85rem;
  color: #2E7D32;
  margin: 0;
  line-height: 1.4;
}

.step-actions {
  display: flex;
  gap: 1rem;
  justify-content: space-between;
  margin-top: 2rem;
}

.step-actions .btn {
  flex: 1;
  padding: 1rem 2rem;
  font-weight: 600;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  transition: all 0.3s ease;
}

.btn:hover {
  transform: translateY(-2px);
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none !important;
}

.login-link {
  text-align: center;
  padding: 1.5rem 2rem 2rem;
  background: var(--gray-50);
  color: var(--gray-600);
  font-size: 0.9rem;
}

.login-link a {
  color: var(--primary-color);
  text-decoration: none;
  font-weight: 600;
  transition: color 0.3s ease;
}

.login-link a:hover {
  color: var(--accent-color);
}

.registration-success {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
}

.success-container {
  background: rgba(255, 255, 255, 0.98);
  backdrop-filter: blur(20px);
  border-radius: 25px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
  width: 100%;
  max-width: 700px;
  padding: 3rem;
  text-align: center;
  animation: slideUp 0.6s ease;
}

.success-animation {
  position: relative;
  margin-bottom: 2rem;
}

.success-icon {
  width: 120px;
  height: 120px;
  background: #4CAF50;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 4rem;
  margin: 0 auto;
  animation: scaleIn 0.6s ease 0.3s both;
  box-shadow: 0 10px 40px rgba(76, 175, 80, 0.4);
}

.success-title {
  font-size: 2.5rem;
  font-weight: 800;
  margin: 0 0 1rem 0;
  color: var(--gray-800);
  animation: fadeInUp 0.6s ease 0.5s both;
}

.success-subtitle {
  font-size: 1.2rem;
  color: var(--gray-600);
  margin: 0 0 2rem 0;
  animation: fadeInUp 0.6s ease 0.6s both;
}

.success-details {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin: 2rem 0;
  animation: fadeInUp 0.6s ease 0.7s both;
}

.detail-item {
  background: var(--gray-50);
  border: 2px solid var(--gray-200);
  border-radius: 15px;
  padding: 1.5rem;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.detail-icon {
  width: 50px;
  height: 50px;
  background: var(--gradient-primary);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
  flex-shrink: 0;
}

.detail-content {
  text-align: left;
  flex: 1;
}

.detail-label {
  font-size: 0.8rem;
  color: var(--gray-500);
  font-weight: 600;
  display: block;
  margin-bottom: 0.25rem;
}

.detail-value {
  font-size: 1rem;
  color: var(--gray-800);
  font-weight: 700;
}

.next-steps {
  margin: 3rem 0;
  animation: fadeInUp 0.6s ease 0.8s both;
}

.next-steps h3 {
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0 0 1.5rem 0;
  color: var(--gray-800);
}

.steps-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
}

.next-step {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  text-align: left;
}

.step-number {
  width: 30px;
  height: 30px;
  background: var(--accent-color);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.9rem;
  flex-shrink: 0;
}

.step-content h4 {
  font-size: 1rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  color: var(--gray-800);
}

.step-content p {
  font-size: 0.85rem;
  color: var(--gray-600);
  margin: 0;
  line-height: 1.4;
}

.success-actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
  flex-wrap: wrap;
  animation: fadeInUp 0.6s ease 0.9s both;
}

.success-actions .btn {
  padding: 1rem 2rem;
  font-weight: 600;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  text-decoration: none;
  transition: all 0.3s ease;
  min-width: 200px;
  justify-content: center;
}

.bg-animation {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  z-index: 1;
}

.crypto-float {
  position: absolute;
  color: rgba(255, 255, 255, 0.1);
  font-size: 3rem;
  animation: cryptoFloat 20s infinite linear;
}

.crypto-1 {
  top: 20%;
  left: 10%;
  animation-delay: 0s;
}

.crypto-2 {
  top: 60%;
  right: 10%;
  animation-delay: -7s;
}

.crypto-3 {
  bottom: 20%;
  left: 20%;
  animation-delay: -14s;
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(50px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes scaleIn {
  from {
    opacity: 0;
    transform: scale(0);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes float {
  0%, 100% {
    transform: translateY(0) rotate(0deg);
  }
  50% {
    transform: translateY(-10px) rotate(10deg);
  }
}

@keyframes cryptoFloat {
  from {
    transform: translateY(100vh) rotate(0deg);
  }
  to {
    transform: translateY(-100px) rotate(360deg);
  }
}

/* Responsive Design */
@media (max-width: 768px) {
  .registration-container,
  .success-container {
    padding: 1rem;
  }
  
  .registration-header {
    padding: 2rem 1.5rem 1.5rem;
  }
  
  .brand-logo {
    flex-direction: column;
    gap: 0.5rem;
  }
  
  .logo-text {
    text-align: center;
  }
  
  .header-text h2 {
    font-size: 1.5rem;
  }
  
  .progress-container,
  .registration-form {
    padding: 1.5rem;
  }
  
  .progress-steps {
    gap: 0.5rem;
  }
  
  .step-label {
    font-size: 0.7rem;
  }
  
  .step-actions {
    flex-direction: column;
  }
  
  .success-details,
  .steps-grid {
    grid-template-columns: 1fr;
  }
  
  .success-actions {
    flex-direction: column;
    align-items: center;
  }
  
  .success-actions .btn {
    width: 100%;
    max-width: 300px;
  }
  
  .detail-item {
    flex-direction: column;
    text-align: center;
  }
  
  .detail-content {
    text-align: center;
  }
}

@media (max-width: 480px) {
  .registration-container {
    padding: 0.5rem;
    min-height: 100vh;
    align-items: flex-start;
  }
  
  .registration-card {
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
    max-height: 98vh;
    overflow-y: auto;
  }
  
  .password-requirements {
    grid-template-columns: 1fr;
    gap: 0.5rem;
    margin-top: 0.75rem;
  }
  
  .requirement-item {
    font-size: 0.75rem;
    padding: 0.25rem 0;
  }
  
  .registration-header {
    padding: 1rem 1rem 0.5rem;
  }
  
  .brand-logo {
    margin-bottom: 1rem;
  }
  
  .logo-icon {
    width: 40px;
    height: 40px;
    font-size: 1.5rem;
  }
  
  .logo-text h1 {
    font-size: 1.5rem;
  }
  
  .logo-text p {
    font-size: 0.8rem;
  }
  
  .header-text {
    margin-bottom: 0.5rem;
  }
  
  .header-text h2 {
    font-size: 1.2rem;
    margin-bottom: 0.25rem;
  }
  
  .header-text p {
    font-size: 0.85rem;
  }
  
  .progress-container {
    padding: 1rem 1rem 0.5rem;
  }
  
  .registration-form {
    padding: 1rem;
  }
  
  .form-group {
    margin-bottom: 1rem;
  }
  
  .form-control {
    padding: 0.75rem;
    font-size: 0.95rem;
  }
  
  .btn {
    padding: 0.75rem 1.5rem;
    font-size: 0.9rem;
  }
  
  .success-title {
    font-size: 1.8rem;
  }
  
  .success-icon {
    width: 80px;
    height: 80px;
    font-size: 2.5rem;
  }
  
  .step-content h3 {
    font-size: 1.1rem;
    margin-bottom: 0.5rem;
  }
  
  .step-content p {
    font-size: 0.85rem;
    margin-bottom: 1rem;
  }
  
  .terms-box h4 {
    font-size: 1rem;
    color: #111111;
  }
  
  .terms-box li {
    font-size: 0.85rem;
    color: #222222;
    font-weight: 600;
  }
  
  .checkbox-label {
    font-size: 0.85rem;
    color: #222222;
    font-weight: 600;
  }
}

/* Ultra compact for very small screens */
@media (max-width: 360px) {
  .registration-container {
    padding: 0.25rem;
  }
  
  .registration-card {
    margin: 0.25rem 0;
    max-height: 99vh;
  }
  
  .registration-header {
    padding: 0.75rem 0.75rem 0.25rem;
  }
  
  .progress-container,
  .registration-form {
    padding: 0.75rem;
  }
  
  .form-group {
    margin-bottom: 0.75rem;
  }
  
  .form-control {
    padding: 0.6rem;
    font-size: 0.9rem;
  }
  
  .btn {
    padding: 0.6rem 1.2rem;
    font-size: 0.85rem;
  }
}

/* Landscape orientation optimization */
@media (max-height: 600px) and (orientation: landscape) {
  .registration-container {
    align-items: flex-start;
    padding: 0.5rem;
  }
  
  .registration-card {
    max-height: 95vh;
    overflow-y: auto;
    margin: 0.5rem 0;
  }
  
  .registration-header {
    padding: 0.75rem 1.5rem 0.5rem;
  }
  
  .brand-logo {
    margin-bottom: 0.5rem;
  }
  
  .header-text {
    margin-bottom: 0.25rem;
  }
  
  .progress-container {
    padding: 0.75rem 1.5rem 0.5rem;
  }
  
  .registration-form {
    padding: 1rem 1.5rem;
  }
}
</style>

<script>
let currentStep = 1;
let formData = {
  username: '',
  email: '',
  full_name: '',
  phone: '',
  country: '',
  password: ''
};

// Step navigation
function nextStep(step) {
  if (validateCurrentStep()) {
    // Update progress
    const progressFill = document.getElementById('progressFill');
    progressFill.style.width = (step * 25) + '%';
    
    // Update step indicators
    document.getElementById(`step-${currentStep}`).classList.remove('active');
    document.getElementById(`step-${currentStep}`).classList.add('completed');
    document.getElementById(`step-${step}`).classList.add('active');
    
    // Update form steps
    document.getElementById(`form-step-${currentStep}`).classList.remove('active');
    document.getElementById(`form-step-${step}`).classList.add('active');
    
    currentStep = step;
    
    // Store form data
    saveCurrentStepData();
  }
}

function previousStep(step) {
  // Update progress
  const progressFill = document.getElementById('progressFill');
  progressFill.style.width = (step * 25) + '%';
  
  // Update step indicators
  document.getElementById(`step-${currentStep}`).classList.remove('active');
  document.getElementById(`step-${step}`).classList.remove('completed');
  document.getElementById(`step-${step}`).classList.add('active');
  
  // Update form steps
  document.getElementById(`form-step-${currentStep}`).classList.remove('active');
  document.getElementById(`form-step-${step}`).classList.add('active');
  
  currentStep = step;
}

// Form validation functions
function validateCurrentStep() {
  switch (currentStep) {
    case 1:
      return validateStep1();
    case 2:
      return validateStep2();
    case 3:
      return validateStep3();
    case 4:
      return validateStep4();
    default:
      return true;
  }
}

function validateStep1() {
  const username = document.getElementById('username').value;
  const email = document.getElementById('email').value;
  return username.length >= 4 && isValidEmail(email);
}

function validateStep2() {
  const fullName = document.getElementById('full_name').value;
  return fullName.trim().length >= 2;
}

function validateStep3() {
  const password = document.getElementById('password').value;
  const confirmPassword = document.getElementById('confirm_password').value;
  return isValidPassword(password) && password === confirmPassword;
}

function validateStep4() {
  const termsAccepted = document.getElementById('terms_accepted').checked;
  return termsAccepted;
}

function saveCurrentStepData() {
  if (currentStep >= 1) {
    formData.username = document.getElementById('username').value;
    formData.email = document.getElementById('email').value;
  }
  if (currentStep >= 2) {
    formData.full_name = document.getElementById('full_name').value;
    formData.phone = document.getElementById('phone').value;
    formData.country = document.getElementById('country').value;
  }
  if (currentStep >= 3) {
    formData.password = document.getElementById('password').value;
  }
}

// Username validation
function validateUsername(username) {
  const feedback = document.getElementById('username-feedback');
  const nextBtn = document.getElementById('step1-next');
  
  if (!username) {
    feedback.innerHTML = '';
    feedback.className = 'input-feedback';
    updateStep1Button();
    return;
  }
  
  const isValid = /^[a-z0-9]{4,21}$/.test(username);
  
  if (isValid) {
    feedback.innerHTML = '<i class="fas fa-check"></i> Username is available';
    feedback.className = 'input-feedback valid';
  } else {
    feedback.innerHTML = '<i class="fas fa-times"></i> 4-21 characters, lowercase letters and numbers only';
    feedback.className = 'input-feedback invalid';
  }
  
  updateStep1Button();
}

// Email validation
function validateEmail(email) {
  const feedback = document.getElementById('email-feedback');
  
  if (!email) {
    feedback.innerHTML = '';
    feedback.className = 'input-feedback';
    updateStep1Button();
    return;
  }
  
  const isValid = isValidEmail(email);
  
  if (isValid) {
    feedback.innerHTML = '<i class="fas fa-check"></i> Email format is valid';
    feedback.className = 'input-feedback valid';
  } else {
    feedback.innerHTML = '<i class="fas fa-times"></i> Please enter a valid email address';
    feedback.className = 'input-feedback invalid';
  }
  
  updateStep1Button();
}

function updateStep1Button() {
  const username = document.getElementById('username').value;
  const email = document.getElementById('email').value;
  const nextBtn = document.getElementById('step1-next');
  
  const usernameValid = /^[a-z0-9]{4,21}$/.test(username);
  const emailValid = isValidEmail(email);
  
  nextBtn.disabled = !(usernameValid && emailValid);
}

// Password validation
function validatePassword(password) {
  const requirements = {
    length: password.length >= 6 && password.length <= 10,
    upper: /[A-Z]/.test(password),
    lower: /[a-z]/.test(password),
    number: /\d/.test(password),
    special: /[!@#$%^&*+`~=?\|<>/]/.test(password)
  };
  
  // Update requirement indicators
  Object.keys(requirements).forEach(req => {
    const element = document.getElementById(`req-${req}`);
    const icon = element.querySelector('i');
    
    if (requirements[req]) {
      element.classList.add('valid');
      icon.className = 'fas fa-check';
    } else {
      element.classList.remove('valid');
      icon.className = 'fas fa-times';
    }
  });
  
  // Update strength bar
  const validCount = Object.values(requirements).filter(Boolean).length;
  const strengthFill = document.getElementById('strength-fill');
  const strengthText = document.getElementById('strength-text');
  
  const strength = Math.min(validCount * 20, 100);
  strengthFill.style.width = strength + '%';
  
  if (strength < 40) {
    strengthFill.style.background = '#f44336';
    strengthText.textContent = 'Weak';
    strengthText.style.color = '#f44336';
  } else if (strength < 80) {
    strengthFill.style.background = '#ff9800';
    strengthText.textContent = 'Medium';
    strengthText.style.color = '#ff9800';
  } else {
    strengthFill.style.background = '#4CAF50';
    strengthText.textContent = 'Strong';
    strengthText.style.color = '#4CAF50';
  }
  
  updateStep3Button();
}

// Confirm password validation
function validateConfirmPassword() {
  const password = document.getElementById('password').value;
  const confirmPassword = document.getElementById('confirm_password').value;
  const feedback = document.getElementById('confirm-password-feedback');
  
  if (!confirmPassword) {
    feedback.innerHTML = '';
    feedback.className = 'input-feedback';
    updateStep3Button();
    return;
  }
  
  if (password === confirmPassword) {
    feedback.innerHTML = '<i class="fas fa-check"></i> Passwords match';
    feedback.className = 'input-feedback valid';
  } else {
    feedback.innerHTML = '<i class="fas fa-times"></i> Passwords do not match';
    feedback.className = 'input-feedback invalid';
  }
  
  updateStep3Button();
}

function updateStep3Button() {
  const password = document.getElementById('password').value;
  const confirmPassword = document.getElementById('confirm_password').value;
  const nextBtn = document.getElementById('step3-next');
  
  const passwordValid = isValidPassword(password);
  const passwordsMatch = password === confirmPassword && confirmPassword.length > 0;
  
  nextBtn.disabled = !(passwordValid && passwordsMatch);
}

// Toggle password visibility
function togglePasswordVisibility(fieldId) {
  const field = document.getElementById(fieldId);
  const icon = document.getElementById(fieldId + '-eye');
  
  if (field.type === 'password') {
    field.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    field.type = 'password';
    icon.className = 'fas fa-eye';
  }
}

// Utility functions
function isValidEmail(email) {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email);
}

function isValidPassword(password) {
  const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*+`~=?\|<>/]).{6,10}$/;
  return passwordRegex.test(password);
}

// Show terms modal (placeholder)
function showTerms() {
  alert('Terms & Conditions would be displayed in a modal here.');
}

// Show privacy modal (placeholder)
function showPrivacy() {
  alert('Privacy Policy would be displayed in a modal here.');
}

// Form submission handling
document.getElementById('registrationForm').addEventListener('submit', function(e) {
  const submitBtn = document.getElementById('complete-registration');
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Your Wallet...';
  submitBtn.disabled = true;
});

// Initialize form validation
document.addEventListener('DOMContentLoaded', function() {
  // Set up real-time validation
  document.getElementById('username').addEventListener('input', function() {
    validateUsername(this.value);
  });
  
  document.getElementById('email').addEventListener('input', function() {
    validateEmail(this.value);
  });
  
  document.getElementById('password').addEventListener('input', function() {
    validatePassword(this.value);
  });
  
  document.getElementById('confirm_password').addEventListener('input', function() {
    validateConfirmPassword();
  });
  
  document.getElementById('full_name').addEventListener('input', function() {
    const nextBtn = document.getElementById('step2-next');
    nextBtn.disabled = this.value.trim().length < 2;
  });
  
  document.getElementById('terms_accepted').addEventListener('change', function() {
    const submitBtn = document.getElementById('complete-registration');
    submitBtn.disabled = !this.checked;
  });
});
</script>

</html>