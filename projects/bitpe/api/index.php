<?php
/**
 * BitPe Consolidated API Endpoints
 * All API functionality consolidated into a single file
 */

require_once dirname(__DIR__) . '/core.php';

// Set JSON response headers
header('Content-Type: application/json');

// Get request method and endpoint
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = $_GET['action'] ?? '';

// CSRF verification for non-GET requests
if ($method !== 'GET' && !Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    sendJSONResponse(['error' => 'Invalid CSRF token'], 403);
}

try {
    switch ($endpoint) {
        
        // ================================================================================
        // AUTHENTICATION ENDPOINTS
        // ================================================================================
        
        case 'login':
            if ($method !== 'POST') {
                sendJSONResponse(['error' => 'Method not allowed'], 405);
            }
            
            $username = Security::sanitizeInput($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                sendJSONResponse(['error' => 'Username and password required'], 400);
            }
            
            $user = $dataManager->getUser($username);
            if ($user && Security::verifyPassword($password, $user['password'])) {
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_id'] = $user['id'];
                
                sendJSONResponse([
                    'success' => true,
                    'user' => [
                        'username' => $user['username'],
                        'role' => $user['role'],
                        'balance' => $user['balance']
                    ]
                ]);
            } else {
                sendJSONResponse(['error' => 'Invalid credentials'], 401);
            }
            break;
            
        case 'logout':
            session_destroy();
            sendJSONResponse(['success' => true]);
            break;
            
        case 'register':
            if ($method !== 'POST') {
                sendJSONResponse(['error' => 'Method not allowed'], 405);
            }
            
            $username = Security::sanitizeInput($_POST['username'] ?? '');
            $email = Security::sanitizeInput($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($username) || empty($email) || empty($password)) {
                sendJSONResponse(['error' => 'All fields required'], 400);
            }
            
            if (!Security::validateEmail($email)) {
                sendJSONResponse(['error' => 'Invalid email address'], 400);
            }
            
            // Check if user already exists
            if ($dataManager->getUser($username)) {
                sendJSONResponse(['error' => 'Username already exists'], 409);
            }
            
            // Create new user
            $hashedPassword = Security::hashPassword($password);
            $stmt = $db->getConnection()->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashedPassword);
            
            if ($stmt->execute()) {
                sendJSONResponse(['success' => true, 'message' => 'User registered successfully']);
            } else {
                sendJSONResponse(['error' => 'Registration failed'], 500);
            }
            break;
            
        // ================================================================================
        // USER ACCOUNT ENDPOINTS
        // ================================================================================
        
        case 'profile':
            Security::requireAuth();
            
            if ($method === 'GET') {
                $user = $dataManager->getUser($_SESSION['username']);
                sendJSONResponse([
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'balance' => $user['balance'],
                    'role' => $user['role'],
                    'created_at' => $user['created_at']
                ]);
            }
            break;
            
        case 'balance':
            Security::requireAuth();
            
            $user = $dataManager->getUser($_SESSION['username']);
            sendJSONResponse([
                'balance' => $user['balance'],
                'formatted' => CryptoAPI::formatBTC($user['balance'])
            ]);
            break;
            
        // ================================================================================
        // TRANSACTION ENDPOINTS
        // ================================================================================
        
        case 'transactions':
            Security::requireAuth();
            
            $limit = intval($_GET['limit'] ?? 10);
            $transactions = $dataManager->getUserTransactions($_SESSION['username'], $limit);
            
            sendJSONResponse(['transactions' => $transactions]);
            break;
            
        case 'transfer':
            Security::requireAuth();
            
            if ($method !== 'POST') {
                sendJSONResponse(['error' => 'Method not allowed'], 405);
            }
            
            $receiver = Security::sanitizeInput($_POST['receiver'] ?? '');
            $amount = floatval($_POST['amount'] ?? 0);
            $purpose = Security::sanitizeInput($_POST['purpose'] ?? '');
            
            if (empty($receiver) || $amount <= 0) {
                sendJSONResponse(['error' => 'Invalid transfer details'], 400);
            }
            
            if ($receiver === $_SESSION['username']) {
                sendJSONResponse(['error' => 'Cannot transfer to yourself'], 400);
            }
            
            // Check if receiver exists
            if (!$dataManager->getUser($receiver)) {
                sendJSONResponse(['error' => 'Receiver not found'], 404);
            }
            
            if ($dataManager->transferMoney($_SESSION['username'], $receiver, $amount, $purpose)) {
                sendJSONResponse(['success' => true, 'message' => 'Transfer completed successfully']);
            } else {
                sendJSONResponse(['error' => 'Transfer failed'], 500);
            }
            break;
            
        // ================================================================================
        // RECHARGE ENDPOINTS
        // ================================================================================
        
        case 'recharge_request':
            Security::requireAuth();
            
            if ($method === 'POST') {
                $amountINR = floatval($_POST['amount_inr'] ?? 0);
                
                if ($amountINR <= 0) {
                    sendJSONResponse(['error' => 'Invalid amount'], 400);
                }
                
                $amountBTC = CryptoAPI::INRtoBTC($amountINR);
                $requestId = $dataManager->createRechargeRequest($_SESSION['username'], $amountINR, $amountBTC);
                
                if ($requestId) {
                    sendJSONResponse([
                        'success' => true, 
                        'request_id' => $requestId,
                        'amount_inr' => $amountINR,
                        'amount_btc' => $amountBTC
                    ]);
                } else {
                    sendJSONResponse(['error' => 'Failed to create recharge request'], 500);
                }
            } else {
                // Get user's recharge requests
                $requests = $dataManager->getRechargeRequests();
                $userRequests = array_filter($requests, function($req) {
                    return $req['username'] === $_SESSION['username'];
                });
                sendJSONResponse(['requests' => array_values($userRequests)]);
            }
            break;
            
        case 'admin_recharge_requests':
            Security::requireAdmin();
            
            if ($method === 'GET') {
                $status = $_GET['status'] ?? null;
                $requests = $dataManager->getRechargeRequests($status);
                sendJSONResponse(['requests' => $requests]);
            } elseif ($method === 'POST') {
                $requestId = intval($_POST['request_id'] ?? 0);
                $action = $_POST['action'] ?? '';
                $notes = Security::sanitizeInput($_POST['notes'] ?? '');
                
                if (!$requestId || !in_array($action, ['approved', 'rejected'])) {
                    sendJSONResponse(['error' => 'Invalid request'], 400);
                }
                
                if ($dataManager->processRechargeRequest($requestId, $_SESSION['username'], $action, $notes)) {
                    sendJSONResponse(['success' => true, 'message' => 'Request processed successfully']);
                } else {
                    sendJSONResponse(['error' => 'Failed to process request'], 500);
                }
            }
            break;
            
        // ================================================================================
        // CRYPTOCURRENCY ENDPOINTS
        // ================================================================================
        
        case 'crypto_prices':
            $limit = intval($_GET['limit'] ?? 8);
            $prices = $dataManager->getCryptocurrencyPrices($limit);
            sendJSONResponse(['prices' => $prices]);
            break;
            
        case 'btc_rate':
            $btcPrice = CryptoAPI::getCurrentBTCPrice();
            sendJSONResponse([
                'btc_price' => $btcPrice,
                'formatted' => CryptoAPI::formatINR($btcPrice)
            ]);
            break;
            
        case 'convert':
            $amount = floatval($_GET['amount'] ?? 0);
            $from = $_GET['from'] ?? 'INR';
            $to = $_GET['to'] ?? 'BTC';
            
            if ($amount <= 0) {
                sendJSONResponse(['error' => 'Invalid amount'], 400);
            }
            
            if ($from === 'INR' && $to === 'BTC') {
                $converted = CryptoAPI::INRtoBTC($amount);
            } elseif ($from === 'BTC' && $to === 'INR') {
                $converted = CryptoAPI::BTCtoINR($amount);
            } else {
                sendJSONResponse(['error' => 'Conversion not supported'], 400);
            }
            
            sendJSONResponse([
                'original' => $amount,
                'converted' => $converted,
                'from' => $from,
                'to' => $to
            ]);
            break;
            
        // ================================================================================
        // PRODUCT ENDPOINTS
        // ================================================================================
        
        case 'products':
            $category = $_GET['category'] ?? null;
            $limit = intval($_GET['limit'] ?? 20);
            
            $products = $dataManager->getProducts($category, $limit);
            sendJSONResponse(['products' => $products]);
            break;
            
        case 'product':
            $productId = $_GET['id'] ?? '';
            
            if (empty($productId)) {
                sendJSONResponse(['error' => 'Product ID required'], 400);
            }
            
            $product = $dataManager->getProduct($productId);
            
            if ($product) {
                sendJSONResponse(['product' => $product]);
            } else {
                sendJSONResponse(['error' => 'Product not found'], 404);
            }
            break;
            
        case 'purchase':
            Security::requireAuth();
            
            if ($method !== 'POST') {
                sendJSONResponse(['error' => 'Method not allowed'], 405);
            }
            
            $productId = $_POST['product_id'] ?? '';
            $quantity = intval($_POST['quantity'] ?? 1);
            
            $product = $dataManager->getProduct($productId);
            if (!$product) {
                sendJSONResponse(['error' => 'Product not found'], 404);
            }
            
            $totalPrice = $product['price'] * $quantity;
            $user = $dataManager->getUser($_SESSION['username']);
            
            // Convert INR price to BTC
            $totalPriceBTC = CryptoAPI::INRtoBTC($totalPrice);
            
            if ($user['balance'] < $totalPriceBTC) {
                sendJSONResponse(['error' => 'Insufficient balance'], 400);
            }
            
            // Process purchase (deduct balance and record transaction)
            if ($dataManager->transferMoney($_SESSION['username'], 'system', $totalPriceBTC, 
                "Purchase: {$product['prodname']} (Qty: {$quantity})")) {
                sendJSONResponse([
                    'success' => true, 
                    'message' => 'Purchase completed successfully',
                    'total_paid' => $totalPriceBTC,
                    'product' => $product['prodname']
                ]);
            } else {
                sendJSONResponse(['error' => 'Purchase failed'], 500);
            }
            break;
            
        // ================================================================================
        // ADMIN ENDPOINTS
        // ================================================================================
        
        case 'admin_stats':
            Security::requireAdmin();
            
            $stats = [];
            
            // Get user count
            $result = $db->getConnection()->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
            $stats['total_users'] = $result->fetch_assoc()['count'];
            
            // Get admin count
            $result = $db->getConnection()->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
            $stats['total_admins'] = $result->fetch_assoc()['count'];
            
            // Get pending recharge requests
            $result = $db->getConnection()->query("SELECT COUNT(*) as count FROM recharge_requests WHERE status = 'pending'");
            $stats['pending_requests'] = $result->fetch_assoc()['count'];
            
            // Get total transactions
            $result = $db->getConnection()->query("SELECT COUNT(*) as count FROM `transaction`");
            $stats['total_transactions'] = $result->fetch_assoc()['count'];
            
            sendJSONResponse(['stats' => $stats]);
            break;
            
        case 'admin_users':
            Security::requireAdmin();
            
            $result = $db->getConnection()->query("
                SELECT username, email, balance, role, created_at, is_active 
                FROM users 
                ORDER BY created_at DESC 
                LIMIT 100
            ");
            
            $users = $result->fetch_all(MYSQLI_ASSOC);
            sendJSONResponse(['users' => $users]);
            break;
            
        // ================================================================================
        // DEFAULT CASE
        // ================================================================================
        
        default:
            sendJSONResponse(['error' => 'Endpoint not found'], 404);
            break;
    }
    
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendJSONResponse(['error' => 'Internal server error'], 500);
}
?>