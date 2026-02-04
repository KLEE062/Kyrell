<?php
/**
 * API Helper Class
 * Provides common utilities for API endpoints: validation, response formatting, authentication
 */

class ApiHelper {
    /**
     * Send a JSON response and exit
     */
    public static function response($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: X-API-KEY, Content-Type');
        echo json_encode($data);
        exit;
    }

    /**
     * Send a success response with data
     */
    public static function success($data, $statusCode = 200) {
        self::response(['success' => true, 'data' => $data], $statusCode);
    }

    /**
     * Send an error response
     */
    public static function error($message, $statusCode = 400, $details = null) {
        $response = [
            'success' => false,
            'error' => $message,
        ];
        if ($details) {
            $response['details'] = $details;
        }
        self::response($response, $statusCode);
    }

    /**
     * Get API key from request (header or query param)
     */
    public static function getApiKey() {
        // Try X-API-KEY header first
        if (!empty($_SERVER['HTTP_X_API_KEY'])) {
            return $_SERVER['HTTP_X_API_KEY'];
        }
        // Try query parameter
        if (!empty($_GET['api_key'])) {
            return $_GET['api_key'];
        }
        // Try apache_request_headers (if available)
        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (!empty($headers['X-API-KEY'])) {
                return $headers['X-API-KEY'];
            }
        }
        return null;
    }

    /**
     * Verify API key (requires API_ENABLED and API_KEY)
     * Returns true if valid, false otherwise. If die is true, exits with error.
     */
    public static function verifyApiKey($die = true) {
        if (!defined('API_ENABLED') || !API_ENABLED) {
            if ($die) self::error('API is disabled', 503);
            return false;
        }

        $provided = self::getApiKey();
        if (empty($provided) || !defined('API_KEY') || API_KEY === '' || API_KEY === 'replace_with_secure_token') {
            if ($die) self::error('Unauthorized - invalid or missing API key', 401);
            return false;
        }

        if (!hash_equals(API_KEY, $provided)) {
            if ($die) self::error('Unauthorized - invalid API key', 401);
            return false;
        }

        return true;
    }

    /**
     * Get JSON body from request
     */
    public static function getJsonBody() {
        $body = file_get_contents('php://input');
        return json_decode($body, true) ?? [];
    }

    /**
     * Validate required fields in an array
     * Returns array of missing fields, or empty if all present
     */
    public static function validateRequired($data, $required) {
        $missing = [];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        return $missing;
    }

    /**
     * Sanitize string input
     */
    public static function sanitize($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Format response with pagination info
     */
    public static function paginated($items, $page, $limit, $total = null) {
        return [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
            ]
        ];
    }
}
?>
