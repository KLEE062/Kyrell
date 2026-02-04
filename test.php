<?php
/**
 * API Test & Documentation Script
 * Run via browser: http://localhost/HELP/api/test.php
 * Shows API endpoints and example requests
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/ApiHelper.php';

$api_key = API_KEY;
$base_url = SITE_URL . '/api';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Test & Documentation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        header {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 8px;
        }
        .section {
            background: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        h1, h2 { margin-bottom: 1rem; }
        h2 { color: #2563eb; border-bottom: 2px solid #2563eb; padding-bottom: 0.5rem; }
        code, pre {
            background: #f1f5f9;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        pre {
            padding: 1rem;
            overflow-x: auto;
        }
        .endpoint {
            background: #f9fafb;
            padding: 1.5rem;
            margin: 1rem 0;
            border-left: 4px solid #3b82f6;
            border-radius: 4px;
        }
        .method {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 4px;
            font-weight: bold;
            color: white;
            font-size: 0.9rem;
            margin-right: 0.5rem;
        }
        .method.get { background: #10b981; }
        .method.post { background: #f59e0b; }
        .method.put { background: #8b5cf6; }
        .method.delete { background: #ef4444; }
        .auth-required {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            padding: 0.2rem 0.6rem;
            border-radius: 3px;
            font-size: 0.85rem;
            margin-left: 0.5rem;
        }
        .warning {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        th, td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th { background: #f3f4f6; font-weight: bold; }
        .status-ok { color: #10b981; font-weight: bold; }
        .status-error { color: #ef4444; font-weight: bold; }
        .copy-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .copy-btn:hover { background: #2563eb; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🔌 Help Us API - Test & Documentation</h1>
            <p>API Version <?php echo API_VERSION; ?> | Enabled: <?php echo API_ENABLED ? 'Yes' : 'No'; ?></p>
        </header>

        <div class="section">
            <h2>Authentication</h2>
            <p><strong>API Key Status:</strong> <span class="<?php echo API_KEY !== 'replace_with_secure_token' ? 'status-ok' : 'status-error'; ?>">
                <?php echo API_KEY === 'replace_with_secure_token' ? '⚠️ Using placeholder (CHANGE THIS!)' : '✓ Configured'; ?>
            </span></p>
            <p>Provide the API key in the request header:</p>
            <pre>X-API-KEY: <?php echo htmlspecialchars($api_key); ?></pre>
            <p>Or as a query parameter: <code>?api_key=<?php echo htmlspecialchars($api_key); ?></code></p>
            <div class="warning">
                <strong>⚠️ Security Notice:</strong> Replace <code>API_KEY</code> in <code>config.php</code> with a secure token before deploying to production. Generate one with: <code>bin2hex(random_bytes(32))</code>
            </div>
        </div>

        <div class="section">
            <h2>Cases Endpoint</h2>
            
            <div class="endpoint">
                <div>
                    <span class="method get">GET</span>
                    <code>/api/cases.php</code>
                </div>
                <p>List all cases (paginated)</p>
                <p><strong>Parameters:</strong> page, limit, status</p>
                <button class="copy-btn" onclick="copyToClipboard('curl \"<?php echo $base_url; ?>/cases.php?page=1&limit=10\"')">Copy curl</button>
            </div>

            <div class="endpoint">
                <div>
                    <span class="method get">GET</span>
                    <code>/api/cases.php?id=1</code>
                </div>
                <p>Get case detail</p>
                <button class="copy-btn" onclick="copyToClipboard('curl \"<?php echo $base_url; ?>/cases.php?id=1\"')">Copy curl</button>
            </div>

            <div class="endpoint">
                <div>
                    <span class="method post">POST</span>
                    <code>/api/cases.php</code>
                    <span class="auth-required">Requires API Key</span>
                </div>
                <p>Create a new case</p>
                <p><strong>Required fields:</strong> title, description, category, goal_amount</p>
                <pre><?php echo htmlspecialchars('curl -X POST "' . $base_url . '/cases.php" \
  -H "Content-Type: application/json" \
  -H "X-API-KEY: ' . $api_key . '" \
  -d \'{
    "title": "Medical Assistance",
    "description": "Help needed for emergency surgery",
    "category": "medical",
    "goal_amount": 500000
  }\''); ?></pre>
                <button class="copy-btn" onclick="copyToClipboard('curl -X POST \"<?php echo $base_url; ?>/cases.php\" -H \"Content-Type: application/json\" -H \"X-API-KEY: <?php echo $api_key; ?>\" -d \\'{ \"title\": \"Test Case\", \"description\": \"Test description for case\", \"category\": \"medical\", \"goal_amount\": 100000 }\\'')">Copy curl</button>
            </div>

            <div class="endpoint">
                <div>
                    <span class="method put">PUT</span>
                    <code>/api/cases.php?id=1</code>
                    <span class="auth-required">Requires API Key</span>
                </div>
                <p>Update case (fields: title, description, status)</p>
                <pre><?php echo htmlspecialchars('curl -X PUT "' . $base_url . '/cases.php?id=1" \
  -H "Content-Type: application/json" \
  -H "X-API-KEY: ' . $api_key . '" \
  -d \'{ "status": "in_progress" }\''); ?></pre>
            </div>
        </div>

        <div class="section">
            <h2>Donations Endpoint</h2>
            
            <div class="endpoint">
                <div>
                    <span class="method get">GET</span>
                    <code>/api/donations.php</code>
                </div>
                <p>List all donations (paginated)</p>
                <p><strong>Parameters:</strong> page, limit, case_id</p>
                <button class="copy-btn" onclick="copyToClipboard('curl \"<?php echo $base_url; ?>/donations.php?page=1&limit=20\"')">Copy curl</button>
            </div>

            <div class="endpoint">
                <div>
                    <span class="method post">POST</span>
                    <code>/api/donations.php</code>
                    <span class="auth-required">Requires API Key</span>
                </div>
                <p>Create a new donation</p>
                <p><strong>Required fields:</strong> case_id, user_id, amount, payment_method</p>
                <pre><?php echo htmlspecialchars('curl -X POST "' . $base_url . '/donations.php" \
  -H "Content-Type: application/json" \
  -H "X-API-KEY: ' . $api_key . '" \
  -d \'{ "case_id": 1, "user_id": 2, "amount": 50000, "payment_method": "mobile_money" }\''); ?></pre>
            </div>
        </div>

        <div class="section">
            <h2>Users Endpoint</h2>
            
            <div class="endpoint">
                <div>
                    <span class="method get">GET</span>
                    <code>/api/users.php</code>
                    <span class="auth-required">Requires API Key</span>
                </div>
                <p>List all users (paginated)</p>
                <p><strong>Parameters:</strong> page, limit, role</p>
                <button class="copy-btn" onclick="copyToClipboard('curl -H \"X-API-KEY: <?php echo $api_key; ?>\" \"<?php echo $base_url; ?>/users.php?page=1&limit=50\"')">Copy curl</button>
            </div>

            <div class="endpoint">
                <div>
                    <span class="method get">GET</span>
                    <code>/api/users.php?id=1</code>
                    <span class="auth-required">Requires API Key</span>
                </div>
                <p>Get user detail</p>
                <button class="copy-btn" onclick="copyToClipboard('curl -H \"X-API-KEY: <?php echo $api_key; ?>\" \"<?php echo $base_url; ?>/users.php?id=1\"')">Copy curl</button>
            </div>
        </div>

        <div class="section">
            <h2>HTTP Status Codes</h2>
            <table>
                <tr><th>Code</th><th>Meaning</th></tr>
                <tr><td>200</td><td>OK - Success</td></tr>
                <tr><td>201</td><td>Created - Resource created</td></tr>
                <tr><td>400</td><td>Bad Request - Invalid input</td></tr>
                <tr><td>401</td><td>Unauthorized - Invalid API key</td></tr>
                <tr><td>404</td><td>Not Found - Resource not found</td></tr>
                <tr><td>405</td><td>Method Not Allowed - Wrong HTTP method</td></tr>
                <tr><td>422</td><td>Unprocessable Entity - Validation failed</td></tr>
                <tr><td>500</td><td>Internal Server Error</td></tr>
                <tr><td>503</td><td>Service Unavailable - API disabled</td></tr>
            </table>
        </div>

        <div class="section">
            <h2>Response Format</h2>
            <p><strong>Success (200/201):</strong></p>
            <pre><?php echo htmlspecialchars('{ "success": true, "data": { ... } }'); ?></pre>
            <p><strong>Error (4xx/5xx):</strong></p>
            <pre><?php echo htmlspecialchars('{ "success": false, "error": "Error message", "details": null }'); ?></pre>
        </div>
    </div>

    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Copied to clipboard!');
            }).catch(() => {
                alert('Failed to copy');
            });
        }
    </script>
</body>
</html>
