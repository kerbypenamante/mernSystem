# REST API

Base URL: `http://localhost/nerfgun-management-system/api`

The API uses a session cookie plus a CSRF token. Login returns the token; keep the session cookie and send `X-CSRF-Token` on every other state-changing request.

## MVC structure

- `index.php` — API entry point and route declarations
- `Router.php` — matches HTTP methods and paths to controller actions
- `Controllers/AuthController.php` — login, current-user, and logout actions
- `Controllers/ProductController.php` — product and inventory API actions
- `Models/User.php` — user database queries
- `Models/Product.php` — product database queries and persistence
- `Models/Inventory.php` — transactional stock adjustment and history logging
- `Support/` — JSON responses, request parsing, and API authorization

## Endpoints

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| GET | `/health` | Public | Server health check |
| POST | `/auth/login` | Public | Login and receive the CSRF token |
| GET | `/auth/me` | Authenticated | Current user |
| POST | `/auth/logout` | Authenticated | Logout |
| GET | `/products` | Authenticated | List/search products |
| GET | `/products/{id}` | Authenticated | Get product |
| POST | `/products` | Admin | Create product |
| PUT | `/products/{id}` | Admin | Update product |
| PATCH | `/products/{id}` | Admin | Update product |
| DELETE | `/products/{id}` | Admin | Archive product |
| POST | `/products/{id}/inventory` | Admin or staff | Adjust stock |
| PATCH | `/products/{id}/inventory` | Admin or staff | Adjust stock |

Example login body:

```json
{
  "email": "admin@nerfshop.test",
  "password": "Admin@123"
}
```

Example inventory body:

```json
{
  "quantity": 25,
  "reason": "Physical count"
}
```
