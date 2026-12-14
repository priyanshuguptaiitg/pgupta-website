<?php
// Simple test page to verify the optimized BitPe setup
require_once dirname(__DIR__) . '/core.php';

echo "<h1>BitPe System Test</h1>";

echo "<h2>✅ Core Configuration Test</h2>";
echo "✓ Core.php loaded successfully<br>";
echo "✓ App Name: " . APP_NAME . "<br>";
echo "✓ App Version: " . APP_VERSION . "<br>";
echo "✓ Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . "<br>";

echo "<h2>🔗 Database Connection Test</h2>";
try {
    $db = Database::getInstance();
    if ($db) {
        $conn = $db->getConnection();
        echo "✓ Database connection: <span style='color: green;'>SUCCESS</span><br>";
        
        // Test if database exists
        $result = $conn->query("SELECT DATABASE()");
        $dbName = $result->fetch_row()[0];
        echo "✓ Current database: " . $dbName . "<br>";
        
        // Check if users table exists
        $result = $conn->query("SHOW TABLES LIKE 'users'");
        if ($result->num_rows > 0) {
            echo "✓ Users table: <span style='color: green;'>EXISTS</span><br>";
        } else {
            echo "❌ Users table: <span style='color: red;'>MISSING - Please import database.sql</span><br>";
        }
        
    } else {
        echo "❌ Database connection: <span style='color: red;'>FAILED</span><br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: <span style='color: red;'>" . $e->getMessage() . "</span><br>";
}

echo "<h2>🛡️ Security Functions Test</h2>";
echo "✓ Security class: " . (class_exists('Security') ? 'Available' : 'Missing') . "<br>";
echo "✓ Authentication status: " . (isLoggedIn() ? 'Logged in' : 'Not logged in') . "<br>";

echo "<h2>💰 CryptoAPI Test</h2>";
try {
    $btcPrice = CryptoAPI::getCurrentBTCPrice();
    echo "✓ BTC Price: ₹" . number_format($btcPrice, 2) . "<br>";
    
    $inrAmount = 1000;
    $btcAmount = CryptoAPI::INRtoBTC($inrAmount);
    echo "✓ Convert ₹{$inrAmount} to BTC: " . CryptoAPI::formatBTC($btcAmount) . "<br>";
    
} catch (Exception $e) {
    echo "❌ CryptoAPI error: <span style='color: red;'>" . $e->getMessage() . "</span><br>";
}

echo "<h2>📊 DataManager Test</h2>";
try {
    echo "✓ DataManager class: " . (class_exists('DataManager') ? 'Available' : 'Missing') . "<br>";
    echo "✓ DataManager instance: " . (isset($dataManager) && $dataManager !== null ? 'Created' : 'Failed') . "<br>";
    
    if (isset($dataManager) && $dataManager !== null) {
        $cryptos = $dataManager->getCryptocurrencyPrices(3);
        echo "✓ Cryptocurrency data: " . count($cryptos) . " records found<br>";
        
        $products = $dataManager->getProducts(null, 3);
        echo "✓ Product data: " . count($products) . " records found<br>";
    }
    
} catch (Exception $e) {
    echo "❌ DataManager error: <span style='color: red;'>" . $e->getMessage() . "</span><br>";
}

echo "<h2>🔧 Next Steps</h2>";
echo "<ol>";
echo "<li>If database connection failed: Check MySQL credentials in core.php</li>";
echo "<li>If tables are missing: Import the database.sql file</li>";
echo "<li>If everything looks good: Access <a href='index.php'>index.php</a> to login</li>";
echo "<li>After login, try accessing <a href='pages/market.php'>market.php</a> or <a href='pages/shop.php'>shop.php</a></li>";
echo "</ol>";

echo "<p><strong>System Time:</strong> " . date('Y-m-d H:i:s') . "</p>";
?>