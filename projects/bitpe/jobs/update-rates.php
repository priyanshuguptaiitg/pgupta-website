<?php
/**
 * ExchangeRateUpdater Class
 * Updates exchange rates and cryptocurrency prices from external APIs
 * This can be run as a cron job for real-time data updates
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../DataManager.php';

class ExchangeRateUpdater {
    private $dataManager;
    private $apiKeys = [
        'coinapi' => '', // Add your CoinAPI key
        'exchangerate' => '', // Add your ExchangeRate-API key
    ];
    
    public function __construct() {
        $this->dataManager = new DataManager();
    }
    
    /**
     * Update all cryptocurrency prices from CoinGecko API (free)
     */
    public function updateCryptoPrices() {
        try {
            // Get list of cryptocurrencies we track
            $cryptos = $this->dataManager->getCryptocurrencyPrices();
            $symbols = array_column($cryptos, 'symbol');
            $symbolsLower = array_map('strtolower', $symbols);
            
            // CoinGecko API endpoint (free tier)
            $url = 'https://api.coingecko.com/api/v3/simple/price?' . http_build_query([
                'ids' => 'bitcoin,ethereum,litecoin,cardano,polkadot,chainlink',
                'vs_currencies' => 'usd,inr',
                'include_24hr_change' => 'true',
                'include_24hr_vol' => 'true',
                'include_market_cap' => 'true'
            ]);
            
            $context = stream_context_create([
                'http' => [
                    'timeout' => 30,
                    'user_agent' => 'BitPe/1.0'
                ]
            ]);
            
            $response = file_get_contents($url, false, $context);
            
            if ($response === false) {
                throw new Exception('Failed to fetch cryptocurrency data');
            }
            
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response from API');
            }
            
            // Mapping of CoinGecko IDs to our symbols
            $idToSymbol = [
                'bitcoin' => 'BTC',
                'ethereum' => 'ETH',
                'litecoin' => 'LTC',
                'cardano' => 'ADA',
                'polkadot' => 'DOT',
                'chainlink' => 'LINK'
            ];
            
            $updated = 0;
            
            foreach ($data as $coinId => $priceData) {
                if (!isset($idToSymbol[$coinId])) continue;
                
                $symbol = $idToSymbol[$coinId];
                $price = $priceData['usd'];
                $change24h = $priceData['usd_24h_change'] ?? 0;
                
                // Update cryptocurrency price
                if ($this->dataManager->updateCryptocurrencyPrice($symbol, $price, null, $change24h)) {
                    $updated++;
                    
                    // Update INR exchange rate
                    if (isset($priceData['inr'])) {
                        $this->dataManager->updateExchangeRate($symbol, 'INR', $priceData['inr']);
                    }
                    
                    echo "Updated $symbol: $price USD (". ($change24h >= 0 ? '+' : '') . number_format($change24h, 2) . "%)\n";
                }
            }
            
            echo "Updated $updated cryptocurrency prices successfully\n";
            return true;
            
        } catch (Exception $e) {
            error_log("Crypto price update failed: " . $e->getMessage());
            echo "Error updating crypto prices: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Update fiat currency exchange rates
     */
    public function updateFiatRates() {
        try {
            // Using a free exchange rate API
            $url = 'https://api.exchangerate-api.com/v4/latest/USD';
            
            $context = stream_context_create([
                'http' => [
                    'timeout' => 30,
                    'user_agent' => 'BitPe/1.0'
                ]
            ]);
            
            $response = file_get_contents($url, false, $context);
            
            if ($response === false) {
                throw new Exception('Failed to fetch exchange rate data');
            }
            
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response from exchange rate API');
            }
            
            // Update USD to INR rate
            if (isset($data['rates']['INR'])) {
                $this->dataManager->updateExchangeRate('USD', 'INR', $data['rates']['INR']);
                echo "Updated USD/INR rate: " . $data['rates']['INR'] . "\n";
            }
            
            // Update EUR to INR rate
            if (isset($data['rates']['EUR']) && isset($data['rates']['INR'])) {
                $eurToInr = $data['rates']['INR'] / $data['rates']['EUR'];
                $this->dataManager->updateExchangeRate('EUR', 'INR', $eurToInr);
                echo "Updated EUR/INR rate: " . number_format($eurToInr, 4) . "\n";
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log("Fiat rate update failed: " . $e->getMessage());
            echo "Error updating fiat rates: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Update product Bitcoin prices based on current BTC/INR rate
     */
    public function updateProductPrices() {
        try {
            $this->dataManager->updateProductPrices();
            echo "Updated product Bitcoin prices\n";
            return true;
        } catch (Exception $e) {
            error_log("Product price update failed: " . $e->getMessage());
            echo "Error updating product prices: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Update platform statistics
     */
    public function updatePlatformStats() {
        try {
            $this->dataManager->calculateRealTimeStats();
            echo "Updated platform statistics\n";
            return true;
        } catch (Exception $e) {
            error_log("Platform stats update failed: " . $e->getMessage());
            echo "Error updating platform stats: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Simulate price movements (for demo purposes)
     * In production, this would be replaced with real API data
     */
    public function simulatePriceMovements() {
        try {
            $cryptos = $this->dataManager->getCryptocurrencyPrices();
            $updated = 0;
            
            foreach ($cryptos as $crypto) {
                // Simulate price changes (-2% to +2%)
                $changePercent = (rand(-200, 200) / 100);
                $newPrice = $crypto['current_price'] * (1 + $changePercent / 100);
                $change24h = $newPrice - $crypto['current_price'];
                
                if ($this->dataManager->updateCryptocurrencyPrice($crypto['symbol'], $newPrice, $change24h, $changePercent)) {
                    $updated++;
                    echo "Simulated update for {$crypto['symbol']}: $" . number_format($newPrice, 2) . " (" . 
                         ($changePercent >= 0 ? '+' : '') . number_format($changePercent, 2) . "%)\n";
                }
                
                // Small delay to prevent overwhelming the database
                usleep(100000); // 0.1 second
            }
            
            echo "Simulated price movements for $updated cryptocurrencies\n";
            return true;
            
        } catch (Exception $e) {
            error_log("Price simulation failed: " . $e->getMessage());
            echo "Error simulating prices: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Run all updates
     */
    public function updateAll($useRealData = true) {
        echo "Starting comprehensive data update...\n";
        echo "Time: " . date('Y-m-d H:i:s') . "\n";
        echo str_repeat('-', 50) . "\n";
        
        $results = [];
        
        if ($useRealData) {
            // Try to get real data from APIs
            echo "Updating cryptocurrency prices from CoinGecko...\n";
            $results['crypto'] = $this->updateCryptoPrices();
            
            echo "\nUpdating fiat exchange rates...\n";
            $results['fiat'] = $this->updateFiatRates();
        } else {
            // Use simulated data for demo
            echo "Simulating cryptocurrency price movements (demo mode)...\n";
            $results['crypto'] = $this->simulatePriceMovements();
            $results['fiat'] = true;
        }
        
        echo "\nUpdating product Bitcoin prices...\n";
        $results['products'] = $this->updateProductPrices();
        
        echo "\nUpdating platform statistics...\n";
        $results['stats'] = $this->updatePlatformStats();
        
        echo str_repeat('-', 50) . "\n";
        echo "Update completed at: " . date('Y-m-d H:i:s') . "\n";
        
        $successCount = array_sum($results);
        $totalCount = count($results);
        
        echo "Results: $successCount/$totalCount updates successful\n\n";
        
        return $successCount === $totalCount;
    }
}

// CLI usage
if (php_sapi_name() === 'cli') {
    $updater = new ExchangeRateUpdater();
    
    // Check command line arguments
    $mode = $argv[1] ?? 'all';
    $useRealData = !in_array('--demo', $argv);
    
    switch ($mode) {
        case 'crypto':
            if ($useRealData) {
                $updater->updateCryptoPrices();
            } else {
                $updater->simulatePriceMovements();
            }
            break;
        case 'fiat':
            $updater->updateFiatRates();
            break;
        case 'products':
            $updater->updateProductPrices();
            break;
        case 'stats':
            $updater->updatePlatformStats();
            break;
        case 'all':
        default:
            $updater->updateAll($useRealData);
            break;
    }
}

?>