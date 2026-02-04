API for Help Us (v2 - Enhanced)
================================

Base URL: `http://localhost/HELP/api/`

Authentication
---------------
- Simple shared `API_KEY` defined in `config.php`.
- Provide via header `X-API-KEY: <key>` or query param `?api_key=<key>`.
- Some endpoints (like case listing) are public; others require authentication.

Endpoints
---------

### Cases
- `GET /api/cases.php` — List cases (paginated, public)
  - Query: `page=1`, `limit=20`, `status=open` (optional)
  - Response: paginated list with total count
  
- `GET /api/cases.php?id=123` — Get case detail (public)
  
- `POST /api/cases.php` — Create case (requires API key)
  - Body: JSON with `title`, `description`, `category`, `goal_amount`
  - Returns: newly created case ID
  
- `PUT /api/cases.php?id=123` — Update case (requires API key)
  - Body: JSON with fields to update (title, description, status)

### Donations
- `GET /api/donations.php` — List donations (paginated, public)
  - Query: `page=1`, `limit=20`, `case_id=123` (optional)
  
- `GET /api/donations.php?id=123` — Get donation detail (public)
  
- `POST /api/donations.php` — Create donation (requires API key)
  - Body: JSON with `case_id`, `user_id`, `amount`, `payment_method`
  - Returns: newly created donation ID

### Users
- `GET /api/users.php` — List users (requires API key)
  - Query: `page=1`, `limit=50`, `role=donor` (optional)
  
- `GET /api/users.php?id=123` — Get user detail (requires API key)

Response Format
---------------

Success (with data):
```json
{
  "success": true,
  "data": { /* resource data */ }
}
```

Paginated response:
```json
{
  "success": true,
  "data": {
    "items": [ /* array of resources */ ],
    "pagination": {
      "page": 1,
      "limit": 20,
      "total": null
    }
  }
}
```

Error response:
```json
{
  "success": false,
  "error": "Error message",
  "details": null
}
```

HTTP Status Codes
-----------------
- 200 OK — Success
- 201 Created — Resource created
- 400 Bad Request — Invalid input
- 401 Unauthorized — Missing/invalid API key
- 404 Not Found — Resource not found
- 405 Method Not Allowed — Wrong HTTP method
- 422 Unprocessable Entity — Validation failed
- 500 Internal Server Error — Server error
- 503 Service Unavailable — API disabled

Example Usage (curl)
--------------------

List cases:
```bash
curl 'http://localhost/HELP/api/cases.php?page=1&limit=10'
```

Get case detail:
```bash
curl 'http://localhost/HELP/api/cases.php?id=1'
```

Create case (requires API key):
```bash
curl -X POST 'http://localhost/HELP/api/cases.php' \
  -H 'Content-Type: application/json' \
  -H 'X-API-KEY: your_api_key' \
  -d '{
    "title": "Medical Assistance",
    "description": "Help needed for emergency surgery",
    "category": "medical",
    "goal_amount": 500000
  }'
```

Create donation (requires API key):
```bash
curl -X POST 'http://localhost/HELP/api/donations.php' \
  -H 'Content-Type: application/json' \
  -H 'X-API-KEY: your_api_key' \
  -d '{
    "case_id": 1,
    "user_id": 2,
    "amount": 50000,
    "payment_method": "mobile_money"
  }'
```

List users (requires API key):
```bash
curl -H 'X-API-KEY: your_api_key' 'http://localhost/HELP/api/users.php?limit=20&role=donor'
```

Security Notes
--------------
- Replace `API_KEY` in `config.php` with a secure random token.
- Use HTTPS in production — API keys are sent in headers.
- Input validation and sanitization are applied to all inputs.
- Consider adding rate limiting for production.
- Add JWT or OAuth2 if integrating with external applications.
- Log all API usage and monitor for suspicious patterns.

Architecture
-----------
- `ApiHelper.php` — Centralized utility class for JSON responses, validation, auth
- All endpoints use `ApiHelper::response()`, `ApiHelper::error()`, `ApiHelper::success()`
- Common auth check via `ApiHelper::verifyApiKey()`
- Input sanitized via `ApiHelper::sanitize()`
- CORS headers enabled for cross-origin requests

