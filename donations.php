<?php
/**
 * API: Donations Endpoint
 * GET /api/donations.php           -> list donations (paginated, public)
 * GET /api/donations.php?id=123    -> get donation detail
 * POST /api/donations.php          -> create donation (requires API key)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/ApiHelper.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // Detail endpoint
        if (!empty($_GET['id'])) {
            $id = (int) $_GET['id'];
            if ($id <= 0) {
                ApiHelper::error('Invalid donation ID', 400);
            }

            $stmt = $conn->prepare("SELECT * FROM donations WHERE donation_id = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                ApiHelper::error('Donation not found', 404);
            }

            ApiHelper::success($row);
        }

        // List endpoint (paginated, public)
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $case_id = !empty($_GET['case_id']) ? (int) $_GET['case_id'] : null;

        $where = $case_id ? "WHERE case_id = ?" : "";
        $query = "SELECT * FROM donations $where ORDER BY created_at DESC LIMIT ?, ?";
        $params = $case_id ? [$case_id, $offset, $limit] : [$offset, $limit];

        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        ApiHelper::success(ApiHelper::paginated($items, $page, $limit));
    }

    if ($method === 'POST') {
        ApiHelper::verifyApiKey(true);

        $payload = ApiHelper::getJsonBody();
        $missing = ApiHelper::validateRequired($payload, ['case_id', 'user_id', 'amount', 'payment_method']);

        if (!empty($missing)) {
            ApiHelper::error('Missing required fields: ' . implode(', ', $missing), 422);
        }

        $case_id = (int) $payload['case_id'];
        $user_id = (int) $payload['user_id'];
        $amount = floatval($payload['amount']);
        $payment_method = ApiHelper::sanitize($payload['payment_method']);

        if ($case_id <= 0 || $user_id <= 0 || $amount <= 0) {
            ApiHelper::error('Invalid case_id, user_id, or amount', 422);
        }

        // Verify case exists
        $stmt = $conn->prepare("SELECT case_id FROM cases WHERE case_id = ?");
        $stmt->execute([$case_id]);
        if (!$stmt->fetch()) {
            ApiHelper::error('Case not found', 404);
        }

        $stmt = $conn->prepare("INSERT INTO donations (case_id, user_id, amount, payment_method, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $ok = $stmt->execute([$case_id, $user_id, $amount, $payment_method, 'pending']);

        if (!$ok) {
            ApiHelper::error('Failed to create donation', 500);
        }

        $id = $conn->lastInsertId();
        ApiHelper::success(['donation_id' => $id, 'message' => 'Donation created successfully'], 201);
    }

    if ($method === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    ApiHelper::error('Method not allowed', 405);

} catch (Exception $e) {
    ApiHelper::error('Server error', 500, $e->getMessage());
}
?>
