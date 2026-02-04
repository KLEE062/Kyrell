<?php
/**
 * API: Users Endpoint (read-only, requires API key)
 * GET /api/users.php           -> list users
 * GET /api/users.php?id=123    -> user detail
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/ApiHelper.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // All user endpoints require API key
        ApiHelper::verifyApiKey(true);

        // Detail endpoint
        if (!empty($_GET['id'])) {
            $id = (int) $_GET['id'];
            if ($id <= 0) {
                ApiHelper::error('Invalid user ID', 400);
            }

            $stmt = $conn->prepare("SELECT user_id, email, role, fullname, created_at FROM users WHERE user_id = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                ApiHelper::error('User not found', 404);
            }

            ApiHelper::success($row);
        }

        // List endpoint (paginated)
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;
        $role = !empty($_GET['role']) ? ApiHelper::sanitize($_GET['role']) : null;

        $where = $role ? "WHERE role = ?" : "";
        $query = "SELECT user_id, email, role, fullname, created_at FROM users $where ORDER BY created_at DESC LIMIT ?, ?";
        $params = $role ? [$role, $offset, $limit] : [$offset, $limit];

        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        ApiHelper::success(ApiHelper::paginated($items, $page, $limit));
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
