<?php
/**
 * BitPe Optimized API
 *
 * Currency conversion endpoint used by php/createuser.php's recharge form.
 *
 * Request:
 *   GET APIOptimized.php?action=convert&amount=<number>&from=<inr|btc>&to=<btc|inr>
 *
 * Response (200):
 *   {"amount": <float>}
 *
 * Error response (400/405/500):
 *   {"error": "<message>"}
 */

require_once dirname(__DIR__) . '/core.php';

header('Content-Type: application/json');

try {
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';

    if ($method !== 'GET') {
        sendJSONResponse(['error' => 'Method not allowed'], 405);
    }

    $action = isset($_GET['action']) ? strtolower(trim((string) $_GET['action'])) : '';

    if ($action !== 'convert') {
        sendJSONResponse(['error' => 'Invalid or missing action'], 400);
    }

    // Normalize the amount (tolerate thousands separators and stray whitespace).
    $rawAmount = isset($_GET['amount']) ? $_GET['amount'] : '';
    if (!is_scalar($rawAmount)) {
        sendJSONResponse(['error' => 'Invalid amount'], 400);
    }
    $amount = str_replace([',', ' '], '', trim((string) $rawAmount));

    if ($amount === '' || !is_numeric($amount)) {
        sendJSONResponse(['error' => 'Invalid amount'], 400);
    }

    $amount = (float) $amount;
    if (!is_finite($amount) || $amount <= 0 || $amount > 99999999) {
        sendJSONResponse(['error' => 'Amount out of range'], 400);
    }

    // Normalize currencies case-insensitively.
    $from = isset($_GET['from']) ? strtolower(trim((string) $_GET['from'])) : 'inr';
    $to = isset($_GET['to']) ? strtolower(trim((string) $_GET['to'])) : 'btc';

    if (!in_array($from, ['inr', 'btc'], true) || !in_array($to, ['inr', 'btc'], true)) {
        sendJSONResponse(['error' => 'Unsupported currency pair'], 400);
    }

    if ($from === $to) {
        $converted = round($amount, 8);
    } elseif ($from === 'inr' && $to === 'btc') {
        $converted = CryptoAPI::INRtoBTC($amount);
    } else {
        // btc -> inr
        $converted = CryptoAPI::BTCtoINR($amount);
    }

    sendJSONResponse(['amount' => (float) $converted]);
} catch (Throwable $e) {
    error_log('APIOptimized convert error: ' . $e->getMessage());
    sendJSONResponse(['error' => 'Conversion failed'], 500);
}
