<?php
/**
 * DataManager compatibility shim.
 *
 * The DataManager class actually lives in core.php alongside Database,
 * Security and CryptoAPI. This one-line shim exists so that legacy code which
 * does `require_once 'DataManager.php'` (for example
 * php/ExchangeRateUpdater.php and the helpers inside
 * php/EmailNotifications.php) keeps working. Because core.php is loaded with
 * require_once, the class is never redeclared and no fatal error occurs.
 */
require_once __DIR__ . '/core.php';
