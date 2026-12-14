<?php
/**
 * BitPe Notifications API
 *
 * Consumer: php/notification_widget.php (fetch calls, relative URL api/notifications.php)
 *
 * Request / response contract:
 *   POST ?action=mark_read
 *        JSON body: {"notification_id": <int>, "csrf_token": "<token>"}
 *        -> {"success": true} | {"success": false, "error": "<message>"}
 *
 *   POST ?action=mark_all_read
 *        JSON body: {"csrf_token": "<token>"}
 *        -> {"success": true} | {"success": false, "error": "<message>"}
 *
 *   GET  ?action=unread_count
 *        -> {"unread_count": <int>}
 *
 * JSON bodies are read from php://input (the widget always sends Content-Type: application/json),
 * never from $_POST. CSRF failures respond with HTTP 403. A logged-in user is required.
 */

require_once dirname(__DIR__, 2) . '/core.php';

header('Content-Type: application/json');

if (!function_exists('bitpe_api_read_json_body')) {
    /**
     * Decode the raw JSON request body. Sends a JSON 400 response on malformed input.
     *
     * @return array<string, mixed>
     */
    function bitpe_api_read_json_body() {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            sendJSONResponse(['success' => false, 'error' => 'Invalid JSON body'], 400);
        }
        return $decoded;
    }
}

try {
    if (!isLoggedIn()) {
        sendJSONResponse([
            'success'      => false,
            'error'        => 'Authentication required',
            'unread_count' => 0,
        ], 401);
    }

    $username = getCurrentUser();
    $method   = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
    $action   = isset($_GET['action']) ? strtolower(trim((string) $_GET['action'])) : '';

    if ($action === '') {
        sendJSONResponse(['success' => false, 'error' => 'Invalid or missing action'], 400);
    }

    if (!$db) {
        sendJSONResponse(['success' => false, 'error' => 'Database connection unavailable'], 500);
    }

    switch ($action) {
        case 'unread_count':
            if ($method !== 'GET') {
                sendJSONResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $stmt = $db->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE username = ? AND is_read = FALSE");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            sendJSONResponse(['unread_count' => (int) ($row['unread_count'] ?? 0)]);
            break;

        case 'mark_read':
            if ($method !== 'POST') {
                sendJSONResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $payload = bitpe_api_read_json_body();

            $token = '';
            if (isset($payload['csrf_token']) && is_scalar($payload['csrf_token'])) {
                $token = (string) $payload['csrf_token'];
            } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
            }

            if (!Security::verifyCSRFToken($token)) {
                Security::logSecurityEvent('CSRF token validation failed on notifications mark_read');
                sendJSONResponse(['success' => false, 'error' => 'Invalid CSRF token'], 403);
            }

            $notificationId = filter_var(
                isset($payload['notification_id']) ? $payload['notification_id'] : null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($notificationId === false) {
                sendJSONResponse(['success' => false, 'error' => 'Invalid notification_id'], 400);
            }

            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE id = ? AND username = ?");
            $stmt->bind_param('is', $notificationId, $username);
            $stmt->execute();
            $stmt->close();

            // If the row was already read, affected_rows is 0; the update is still a success.
            sendJSONResponse(['success' => true]);
            break;

        case 'mark_all_read':
            if ($method !== 'POST') {
                sendJSONResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $payload = bitpe_api_read_json_body();

            $token = '';
            if (isset($payload['csrf_token']) && is_scalar($payload['csrf_token'])) {
                $token = (string) $payload['csrf_token'];
            } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
            }

            if (!Security::verifyCSRFToken($token)) {
                Security::logSecurityEvent('CSRF token validation failed on notifications mark_all_read');
                sendJSONResponse(['success' => false, 'error' => 'Invalid CSRF token'], 403);
            }

            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE username = ? AND is_read = FALSE");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $updated = $stmt->affected_rows;
            $stmt->close();

            sendJSONResponse(['success' => true, 'updated' => (int) $updated]);
            break;

        default:
            sendJSONResponse(['success' => false, 'error' => 'Invalid or missing action'], 400);
    }
} catch (Throwable $e) {
    error_log('Notifications API error: ' . $e->getMessage());
    sendJSONResponse(['success' => false, 'error' => 'Server error'], 500);
}
