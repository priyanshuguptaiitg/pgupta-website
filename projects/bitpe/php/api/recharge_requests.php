<?php
/**
 * BitPe Recharge Requests API
 *
 * Consumers:
 *   php/admin_recharge_approval.php (bulkApprove / bulkReject)
 *   php/welcome.php (cancelRequest)
 *
 * Contract:
 *   POST api/recharge_requests.php
 *        JSON body: {"action": "bulk_approve"|"bulk_reject", "request_ids": [<int>, ...], "admin_notes": "<text>"}
 *        Admin only.
 *        -> {"success": true, "processed": <int>} | {"success": false, "error": "<message>"}
 *
 *   DELETE api/recharge_requests.php?action=cancel_request&id=<int>
 *        JSON body: {"csrf_token": "<token>"}
 *        Request owner only.
 *        -> {"success": true} | {"success": false, "error": "<message>"}
 *
 * JSON bodies are read from php://input (both consumers send Content-Type: application/json).
 * CSRF is always enforced for every action (cancel_request and the bulk handlers);
 * admin-only session authorization is always required for bulk actions.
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
        sendJSONResponse(['success' => false, 'error' => 'Authentication required'], 401);
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';

    // The bulk_* actions arrive in the JSON body; cancel_request arrives in the query string.
    $payload = in_array($method, ['POST', 'DELETE'], true) ? bitpe_api_read_json_body() : [];

    $action = '';
    if (isset($_GET['action']) && is_scalar($_GET['action'])) {
        $action = strtolower(trim((string) $_GET['action']));
    }
    if ($action === '' && isset($payload['action']) && is_scalar($payload['action'])) {
        $action = strtolower(trim((string) $payload['action']));
    }

    if ($action === '') {
        sendJSONResponse(['success' => false, 'error' => 'Invalid or missing action'], 400);
    }

    switch ($action) {
        case 'bulk_approve':
        case 'bulk_reject':
            if ($method !== 'POST') {
                sendJSONResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            if (!isAdmin()) {
                Security::logSecurityEvent('Unauthorized recharge bulk action attempt', $action . ' by ' . getCurrentUser());
                sendJSONResponse(['success' => false, 'error' => 'Admin access required'], 403);
            }

            // CSRF is always required for bulk actions (the admin page sends the session token).
            if (!isset($payload['csrf_token']) || !is_scalar($payload['csrf_token']) || !Security::verifyCSRFToken((string) $payload['csrf_token'])) {
                Security::logSecurityEvent('CSRF token validation failed on recharge bulk action', $action);
                sendJSONResponse(['success' => false, 'error' => 'Invalid CSRF token'], 403);
            }

            $requestIds = isset($payload['request_ids']) ? $payload['request_ids'] : null;
            if (!is_array($requestIds) || empty($requestIds)) {
                sendJSONResponse(['success' => false, 'error' => 'request_ids must be a non-empty array'], 400);
            }

            $ids = [];
            foreach ($requestIds as $rawId) {
                $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false) {
                    sendJSONResponse(['success' => false, 'error' => 'Invalid request id in request_ids'], 400);
                }
                $ids[$id] = $id;
            }
            $ids = array_values($ids);

            if (count($ids) > 500) {
                sendJSONResponse(['success' => false, 'error' => 'Too many requests selected (max 500)'], 400);
            }

            $adminNotes = '';
            if (isset($payload['admin_notes']) && is_scalar($payload['admin_notes'])) {
                $adminNotes = Security::sanitizeInput(trim((string) $payload['admin_notes']));
                if (strlen($adminNotes) > 1000) {
                    $adminNotes = substr($adminNotes, 0, 1000);
                }
            }

            $status = ($action === 'bulk_approve') ? 'approved' : 'rejected';
            $admin  = getCurrentUser();

            if (!$dataManager) {
                sendJSONResponse(['success' => false, 'error' => 'Data service unavailable'], 500);
            }

            $processed = 0;
            $failed    = 0;

            foreach ($ids as $id) {
                // Reuses the existing DataManager workflow: validates the request is still
                // pending, updates status/processed_by/processed_date/admin_notes and, for
                // approved requests, credits the user balance and logs the transaction.
                if ($dataManager->processRechargeRequest($id, $admin, $status, $adminNotes)) {
                    $processed++;
                } else {
                    $failed++;
                }
            }

            if ($processed === 0) {
                sendJSONResponse([
                    'success'   => false,
                    'error'     => 'No pending recharge requests were processed',
                    'processed' => 0,
                    'failed'    => $failed,
                ], 400);
            }

            sendJSONResponse([
                'success'   => true,
                'processed' => $processed,
                'failed'    => $failed,
            ]);
            break;

        case 'cancel_request':
            if ($method !== 'DELETE') {
                sendJSONResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $token = '';
            if (isset($payload['csrf_token']) && is_scalar($payload['csrf_token'])) {
                $token = (string) $payload['csrf_token'];
            } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
            }

            if (!Security::verifyCSRFToken($token)) {
                Security::logSecurityEvent('CSRF token validation failed on recharge cancel_request');
                sendJSONResponse(['success' => false, 'error' => 'Invalid CSRF token'], 403);
            }

            $requestId = filter_var(
                isset($_GET['id']) ? $_GET['id'] : null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($requestId === false) {
                sendJSONResponse(['success' => false, 'error' => 'Invalid request id'], 400);
            }

            if (!$db) {
                sendJSONResponse(['success' => false, 'error' => 'Database connection unavailable'], 500);
            }

            $username = getCurrentUser();

            // Only the owner may cancel, and only while the request is still pending.
            // processed_by/processed_date stay NULL: an admin did not process it.
            $stmt = $db->prepare("
                UPDATE recharge_requests
                SET status = 'cancelled', processed_by = NULL, processed_date = NULL
                WHERE id = ? AND username = ? AND status = 'pending'
            ");
            $stmt->bind_param('is', $requestId, $username);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            if ($affected < 1) {
                sendJSONResponse([
                    'success' => false,
                    'error'   => 'Request not found, not owned by you, or no longer pending',
                ], 404);
            }

            sendJSONResponse(['success' => true]);
            break;

        default:
            sendJSONResponse(['success' => false, 'error' => 'Invalid or missing action'], 400);
    }
} catch (Throwable $e) {
    error_log('Recharge requests API error: ' . $e->getMessage());
    sendJSONResponse(['success' => false, 'error' => 'Server error'], 500);
}
