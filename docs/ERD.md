# Database ERD and relationships (`nerfgun_management_db`)

```mermaid
erDiagram
    users ||--o| customers : "has profile (1:1)"
    users ||--o{ orders : "submits"
    users ||--o{ verification_records : "owns"
    users ||--o{ inventory_logs : "performs"
    users ||--o{ audit_logs : "generates"
    categories ||--o{ products : "groups"
    orders ||--|{ order_details : "contains"
    products ||--o{ order_details : "requested in"
    products ||--o{ inventory_logs : "adjusted in"
    users { int id PK  enum role  string email UK  string password_hash  enum status }
    customers { int id PK  int user_id FK_UK  string phone  string address }
    categories { int id PK  string name UK  string description }
    products { int id PK  int category_id FK  string name  decimal price  int quantity  enum availability  bool is_deleted }
    orders { int id PK  string order_number UK  int user_id FK  enum status  int reviewed_by FK }
    order_details { int id PK  int order_id FK  int product_id FK  int quantity  decimal unit_price }
    verification_records { int id PK  int user_id FK  enum status  int reviewer_id FK }
    inventory_logs { int id PK  int product_id FK  int previous_quantity  int new_quantity  int user_id FK  string reason }
    audit_logs { int id PK  int user_id FK  string activity  string ip_address }
    login_attempts { int id PK  string email  string ip_address  bool success }
```

## Relationship explanation

| Relationship | Rule | Why |
|---|---|---|
| users 1:1 customers | `customers.user_id` UNIQUE, ON DELETE CASCADE | Only customers need phone/address; staff and admins don't. |
| users 1:N orders | ON DELETE RESTRICT | A user with order history cannot be erased. |
| categories 1:N products | ON DELETE RESTRICT | A category in use cannot be deleted. |
| orders 1:N order_details | ON DELETE CASCADE | Line items belong to their order. |
| products 1:N order_details | ON DELETE RESTRICT | Products are soft-deleted (`is_deleted`) so history stays valid. |
| products 1:N inventory_logs | ON DELETE RESTRICT | Adjustment history is permanent. |
| users 1:N audit_logs | ON DELETE SET NULL | Logs survive even if an account is removed. |
| orders.reviewed_by / verification_records.reviewer_id -> users | ON DELETE SET NULL | Keeps the record if the reviewer is removed. |

Design notes:
- `order_details.unit_price` copies the price at request time, so later price edits don't change history.
- A customer's verification status is **derived** from the latest `verification_records` row (no duplicated column).
- `login_attempts` is standalone on purpose: attempts for unknown emails must also be recorded.
- Triggers `trg_audit_no_update` / `trg_audit_no_delete` make `audit_logs` append-only at database level.
