<?php
require_once __DIR__ . '/core.php';

if (isLoggedIn()) {
            header("Location: pages/dashboard.php");
  exit();
}

$errors = [];
$registration_success = isset($_GET['registered']) && $_GET['registered'] == '1';

if (isset($_POST['submit'])) {
  if (!Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $errors[] = 'Invalid request. Please try again.';
  } else {
    $username = Security::sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
      $errors[] = 'Please enter both username and password.';
    } else {
      if ($conn === null) {
        $errors[] = 'Database connection error. Please try again later.';
        error_log('Login attempt failed - database not available');
      } else {
        try {
          $user = $dataManager->getUser($username);

          if ($user && Security::verifyPassword($password, $user['password'])) {
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();

  header("Location: pages/dashboard.php");
            exit();
          } else {
            $errors[] = 'Invalid credentials.';
          }
        } catch (Exception $e) {
          error_log('Login error: ' . $e->getMessage());
          $errors[] = 'Login failed. Please try again.';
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
  <link rel="apple-touch-icon" sizes="180x180" href="images/apple-touch-icon.png" />
  <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png" />
  <link rel="icon" type="image/png" sizes="16x16" href="images/favicon-16x16.png" />
  <link rel="manifest" href="images/site.webmanifest" />
  <link rel="mask-icon" href="images/safari-pinned-tab.svg" color="#5bbad5" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="assets/style.css">
  <title>BitPe - Your Gateway to Bitcoin & Beyond</title>
</head>

<body style="background: #ffffff !important; color: #000000 !important;">
  <div class="auth-container">
    <div class="auth-card fade-in" style="background: #ffffff !important; color: #000000 !important; border: 1px solid #e9ecef !important;">
      <div class="auth-header">
        <h1 class="auth-title">Welcome to BitPe</h1>
        <p class="auth-subtitle">Your gateway to bitcoin & beyond</p>
      </div>

      <form action="" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
        
        <?php if ($registration_success): ?>
          <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            Registration successful! Please login with your credentials.
          </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php foreach ($errors as $error): ?>
              <div><?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        
        <div class="form-group">
          <label for="username" class="form-label">
            <i class="fas fa-user"></i> Username
          </label>
          <input 
            type="text" 
            id="username"
            name="username" 
            class="form-control"
            placeholder="Enter your username" 
            pattern="[a-z0-9]{4,21}" 
            title="4-21 characters, lowercase letters and numbers only" 
            value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
            required
            autocomplete="username"
          >
        </div>

        <div class="form-group">
          <label for="password" class="form-label">
            <i class="fas fa-lock"></i> Password
          </label>
          <input 
            type="password" 
            id="password"
            name="password" 
            class="form-control"
            placeholder="Enter your password" 
            minlength="6" 
            maxlength="10" 
            title="6 to 10 characters - Alphanumeric with special symbols" 
            required
            autocomplete="current-password"
          >
        </div>

        <div class="form-group">
          <button type="submit" name="submit" class="btn btn-primary btn-lg" style="width: 100%;">
            <i class="fas fa-wallet"></i> Access Wallet
          </button>
        </div>

        <div class="text-center mt-4">
          <p class="text-muted">New to BitPe?</p>
          <a href="pages/register.php" class="btn btn-outline-primary">
            <i class="fas fa-user-plus"></i> Create Wallet
          </a>
        </div>
      </form>

      <div class="mt-4 text-center">
        <div class="text-muted mb-3">
          <small>Trusted by thousands of users worldwide</small>
        </div>
        <div class="d-flex justify-content-center align-items-center" style="gap: 2rem; font-size: 0.8rem; color: var(--gray-500);">
          <div><i class="fas fa-shield-alt text-success"></i> Secure</div>
          <div><i class="fas fa-bolt text-warning"></i> Fast</div>
          <div><i class="fas fa-chart-line text-info"></i> Analytics</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Background Animation -->
  <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; overflow: hidden;">
    <div style="position: absolute; width: 200px; height: 200px; background: rgba(26, 54, 93, 0.05); border-radius: 50%; top: 10%; left: -5%; animation: float 6s ease-in-out infinite;"></div>
    <div style="position: absolute; width: 150px; height: 150px; background: rgba(247, 147, 26, 0.05); border-radius: 50%; top: 70%; right: -5%; animation: float 8s ease-in-out infinite reverse;"></div>
    <div style="position: absolute; width: 100px; height: 100px; background: rgba(45, 90, 160, 0.05); border-radius: 50%; top: 40%; right: 20%; animation: float 10s ease-in-out infinite;"></div>
  </div>

  <style>
    @keyframes float {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-20px) rotate(180deg); }
    }
    
    /* Override for maximum readability on login page */
    body {
      background: #ffffff !important;
      color: #000000 !important;
    }
    
    .auth-container {
      background: #ffffff !important;
    }
    
    .auth-card {
      background: #ffffff !important;
      color: #000000 !important;
      border: 1px solid #e9ecef !important;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1) !important;
    }
    
    .auth-title {
      color: #000000 !important;
    }
    
    .auth-subtitle {
      color: #6c757d !important;
    }
    
    .form-label {
      color: #000000 !important;
    }
    
    .form-control {
      background: #ffffff !important;
      color: #000000 !important;
      border: 2px solid #dee2e6 !important;
    }
    
    .form-control:focus {
      border-color: #1a365d !important;
      box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.1) !important;
    }
    
    .alert {
      background: #ffffff !important;
      color: #000000 !important;
      border: 1px solid #dee2e6 !important;
    }
    
    .alert-success {
      background: #d4edda !important;
      color: #155724 !important;
      border-color: #28a745 !important;
    }
    
    .alert-error {
      background: #f8d7da !important;
      color: #721c24 !important;
      border-color: #dc3545 !important;
    }
    
    .btn-primary {
      background: #1a365d !important;
      border-color: #1a365d !important;
      color: #ffffff !important;
    }
    
    .btn-primary:hover {
      background: #2d5aa0 !important;
      border-color: #2d5aa0 !important;
    }
    
    .d-flex a {
      color: #1a365d !important;
    }
    
    .d-flex a:hover {
      color: #2d5aa0 !important;
    }
  </style>
</body>

</html>