# NerfOps: Nerf Gun Ordering & Inventory Management System

An academic Information Security project (PHP 8 + PDO + MySQL + Bootstrap 5) running on **WampServer**.
It simulates a Nerf blaster catalog, customer accounts, order requests, inventory, mock verification and an audit trail.

> **Academic simulation only.** Sample data, display-only prices, no payments, no shipping, no automatic fulfillment or stock deduction.
> "Approved for Simulation" is a workflow label, not legal authorization. Verification records are mock; never enter real IDs.

## 1. Setup with WampServer

1. Install and start **WampServer** (tray icon must be **green**). Use PHP 8.0+ (Wamp tray > PHP > Version). Make sure `pdo_mysql`, `mbstring` and `fileinfo` are ticked under PHP > PHP extensions (default on).
2. Copy the `nerfgun-management-system` folder to `C:\wamp64\www\`.
3. Open phpMyAdmin: <http://localhost/phpmyadmin> (user `root`, empty password by default).
4. Click **Import**, choose `database/nerfgun_management_db.sql`, click **Import**. (It creates the database, tables, triggers and sample data. It also runs `DROP DATABASE IF EXISTS`, so re-import resets everything.)
5. If your MySQL root has a password, or the folder name differs, edit `config/config.php` (`DB_PASS`, `BASE_URL`).
6. Open <http://localhost/nerfgun-management-system/>.
7. Pages load Bootstrap, Bootstrap Icons and Chart.js from a CDN, so you need an internet connection for the styling.
8. Open VS Code on the folder for editing. Make sure `uploads/products/` is writable (default on Windows).

For an existing database, import `database/migrations/001_notifications.sql` once after updating the application. New database imports already include the notifications table.

## REST API

The application also exposes JSON REST endpoints under `/nerfgun-management-system/api`, organized into Models, Controllers, and a Router.
See [api/README.md](api/README.md) for the architecture, endpoints, and request examples.

### Sample accounts
| Role | Email | Password |
|---|---|---|
| Administrator | admin@nerfshop.test | Admin@123 |
| Staff | staff@nerfshop.test | Staff@123 |
| Customer | customer@nerfshop.test | Customer@123 |
| Customer | maria@nerfshop.test | Customer@123 |

Change these passwords for anything beyond classroom use.

## 2. Structure
```
config/      config.php (settings), database.php (PDO)     [web access denied]
includes/    bootstrap, auth (RBAC/session), functions, header/sidebar/footer, menu
auth/        login, register, logout
admin/       dashboard, products, categories, customers, orders, inventory,
             verification, users, audit-logs, reports
staff/       dashboard + products/inventory/orders (reuse the admin pages, restricted by role)
customer/    dashboard, catalog, product (order form), orders, order_view
profile.php  profile + password change + mock verification (all roles)
database/    nerfgun_management_db.sql, migrations/      docs/ERD.md
uploads/products/   validated images (script execution blocked by .htaccess)
```

## 3. Module checklist
| Module | Where |
|---|---|
| Auth and accounts | `auth/*`, `profile.php`, `includes/auth.php` |
| Dashboards (3 roles, chart + tables) | `admin|staff|customer/dashboard.php` |
| Product CRUD, search/filter/sort/pagination, soft delete | `admin/products/` |
| Category CRUD (delete blocked if in use) | `admin/categories/` |
| Customer management | `admin/customers/` |
| Order requests and status workflow | `customer/product.php`, `admin/orders/` |
| Inventory + adjustment history + low-stock | `admin/inventory/` (staff via `staff/inventory.php`) |
| Verification records (mock) | `admin/verification/`, `profile.php` |
| Audit logs (read-only) | `admin/audit-logs/` |
| Reports (6 types, search, date filter, print) | `admin/reports/` |
| Staff/admin accounts | `admin/users/` |

## 4. Security implementation
| Principle | How it is done |
|---|---|
| Password hashing | `password_hash()` / `password_verify()`, `password_needs_rehash()` on login; policy: 12+ chars, upper, lower, digit, special character |
| Session security | HttpOnly + SameSite=Strict cookies, strict mode, `session_regenerate_id(true)` at login and password change, 20-minute idle timeout, user-agent fingerprint check, full session destroy on logout |
| RBAC | `require_role()` on every protected page; role and status are re-read from the database each request; customer queries always include `user_id = ?` |
| SQL injection | PDO with `ATTR_EMULATE_PREPARES = false`; every query is prepared; sort columns are whitelisted |
| XSS | All output goes through `e()` (`htmlspecialchars`); JSON for the chart uses `JSON_HEX_*` |
| CSRF | Per-session token on every POST form, checked with `hash_equals()`; logout is POST-only |
| Brute force | `login_attempts` table: 5 failures per email or 20 per IP in 15 minutes locks login; generic error messages; constant-time hash check even for unknown emails |
| Upload safety | Real MIME check with `finfo` + `getimagesize`, JPG/PNG/WEBP only, 2 MB max, random server-chosen filename, `.htaccess` blocks script execution |
| Data exposure | Password hashes are never selected for display; `config/`, `includes/`, `database/` return 403 from the web |
| Error handling | `display_errors` off, exceptions logged with `error_log`, users see generic messages |
| Audit trail | Login, logout, failed logins, lockouts, access denied, product/category/order/inventory/account changes. DB triggers make `audit_logs` append-only; no edit/delete UI exists |
| Transactions | Registration, order submission, product create + initial stock log, inventory adjustment (row lock `FOR UPDATE`), profile updates |

## 5. Testing procedures
| # | Test | Expected result |
|---|---|---|
| 1 | Register with weak password `abc` | Rejected with a list of rules |
| 2 | Register an existing email | "already registered" |
| 3 | Log in with a wrong password 5 times, then the right one | Lockout message for 15 minutes; audit log shows `Failed Login` and `Login Locked` |
| 4 | Log in as customer, open `/admin/dashboard.php` | 403 Access denied; `Access Denied` is logged |
| 5 | As customer, open `/customer/order_view.php?id=3` (another user's request) | Redirected, "Request not found" |
| 6 | As staff, open `/admin/audit-logs/index.php`, `/admin/users/index.php` | 403 |
| 7 | Remove the `csrf` field in browser dev tools and submit any form | 403 "Invalid or expired security token" |
| 8 | Enter `<script>alert(1)</script>` in request notes | Shown as plain text, no popup |
| 9 | Enter `' OR 1=1 --` as login email or search text | No error, no bypass |
| 10 | Upload `shell.php` renamed to `.jpg` as a product image | Rejected (content is not an image) |
| 11 | Submit a customer order request | Status Pending; product stock **unchanged** |
| 12 | Admin rejects a request without a reason | Validation error; with a reason it saves |
| 13 | Staff adjusts stock | New row in Inventory > Adjustment history with before/after, user, reason |
| 14 | Delete a product that is in a pending request | Blocked. Otherwise it is archived (soft delete) and can be restored |
| 15 | Delete a category that has products | Blocked |
| 16 | In phpMyAdmin run `UPDATE audit_logs SET activity='x'` | Error: audit_logs is append-only |
| 17 | Idle for 20 minutes (or lower `SESSION_TIMEOUT`) | Redirected to login |
| 18 | Log out, then press Back | Login page, not cached content |
| 19 | Reports: choose a type, set dates, click Print | Printable page without sidebar |

## 6. Troubleshooting
- **Blank page or "temporarily unavailable"**: MySQL is not running or credentials in `config/config.php` are wrong. Check `C:\wamp64\logs\php_error.log`.
- **Styles missing**: no internet (CDN). Download Bootstrap locally and change the links in `includes/header.php` and `includes/auth_layout.php`.
- **404 or redirect loop**: `BASE_URL` in `config/config.php` must match the folder name under `www`.
- **Trigger errors when importing**: use phpMyAdmin's Import tab (it understands `DELIMITER`), not the SQL tab.
- **Image upload fails**: enable `extension=fileinfo` and check `upload_max_filesize`.

## 7. Production notes (out of scope for class)
Serve over HTTPS (the session cookie then turns `Secure` automatically), create a limited MySQL user instead of `root`, and add 2FA and rate limiting at the web server level.
