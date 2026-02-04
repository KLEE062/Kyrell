<?php
/**
 * API: Cases Endpoint (v2 - enhanced)
 * GET /api/cases.php           -> list cases (paginated)
 * GET /api/cases.php?id=123    -> get case detail
 * POST /api/cases.php          -> create case (requires API key)
 * PUT /api/cases.php?id=123    -> update case (requires API key)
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
                ApiHelper::error('Invalid case ID', 400);
            }

            $stmt = $conn->prepare("SELECT * FROM cases WHERE case_id = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                ApiHelper::error('Case not found', 404);
            }

            ApiHelper::success($row);
        }

        // List endpoint (paginated)
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $status = !empty($_GET['status']) ? ApiHelper::sanitize($_GET['status']) : null;

        $where = $status ? "WHERE status = ?" : "";
        $query = "SELECT * FROM cases $where ORDER BY created_at DESC LIMIT ?, ?";
        $params = $status ? [$status, $offset, $limit] : [$offset, $limit];

        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        ApiHelper::success(ApiHelper::paginated($items, $page, $limit));
    }

    if ($method === 'POST') {
        ApiHelper::verifyApiKey(true);

        $payload = ApiHelper::getJsonBody();
        $missing = ApiHelper::validateRequired($payload, ['title', 'description', 'category', 'goal_amount']);

        if (!empty($missing)) {
            ApiHelper::error('Missing required fields: ' . implode(', ', $missing), 422);
        }

        $title = ApiHelper::sanitize($payload['title']);
        $description = ApiHelper::sanitize($payload['description']);
        $category = ApiHelper::sanitize($payload['category']);
        $goal_amount = floatval($payload['goal_amount']);

        if (strlen($title) < 3 || strlen($description) < 10) {
            ApiHelper::error('Title must be at least 3 chars, description at least 10 chars', 422);
        }

        if ($goal_amount <= 0) {
            ApiHelper::error('Goal amount must be greater than 0', 422);
        }

        $stmt = $conn->prepare("INSERT INTO cases (title, description, category, goal_amount, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $ok = $stmt->execute([$title, $description, $category, $goal_amount, 'open']);

        if (!$ok) {
            ApiHelper::error('Failed to create case', 500);
        }

        $id = $conn->lastInsertId();
        ApiHelper::success(['case_id' => $id, 'message' => 'Case created successfully'], 201);
    }

    if ($method === 'PUT') {
        ApiHelper::verifyApiKey(true);

        if (empty($_GET['id'])) {
            ApiHelper::error('Case ID required', 400);
        }

        $id = (int) $_GET['id'];
        $payload = ApiHelper::getJsonBody();

        // Check case exists
        $stmt = $conn->prepare("SELECT case_id FROM cases WHERE case_id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            ApiHelper::error('Case not found', 404);
        }

        $updates = [];
        $params = [];

        if (!empty($payload['title'])) {
            $updates[] = 'title = ?';
            $params[] = ApiHelper::sanitize($payload['title']);
        }
        if (!empty($payload['description'])) {
            $updates[] = 'description = ?';
            $params[] = ApiHelper::sanitize($payload['description']);
        }
        if (!empty($payload['status'])) {
            $updates[] = 'status = ?';
            $params[] = ApiHelper::sanitize($payload['status']);
        }

        if (empty($updates)) {
            ApiHelper::error('No valid fields to update', 422);
        }

        $params[] = $id;
        $query = "UPDATE cases SET " . implode(', ', $updates) . " WHERE case_id = ?";
        $stmt = $conn->prepare($query);
        $ok = $stmt->execute($params);

        if (!$ok) {
            ApiHelper::error('Failed to update case', 500);
        }

        ApiHelper::success(['message' => 'Case updated successfully']);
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
