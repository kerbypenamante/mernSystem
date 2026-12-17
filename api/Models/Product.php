<?php
namespace NerfOps\Api\Models;

use PDO;

final class Product
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = \db();
    }

    public function listProducts(string $search, int $page, int $perPage): array
    {
        $where = 'p.is_deleted = 0';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (p.name LIKE ? OR p.model LIKE ? OR p.brand LIKE ?)';
            $params = ["%$search%", "%$search%", "%$search%"];
        }
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $st = $this->pdo->prepare("SELECT p.*, c.name AS category
                                   FROM products p JOIN categories c ON c.id = p.category_id
                                   WHERE $where ORDER BY p.name LIMIT $perPage OFFSET $offset");
        $st->execute($params);
        return [
            'data' => $st->fetchAll(),
            'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total],
        ];
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.is_deleted = 0');
        $st->execute([$id]);
        $product = $st->fetch();
        return $product ?: null;
    }

    public function categoryExists(int $categoryId): bool
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
        $st->execute([$categoryId]);
        return (int)$st->fetchColumn() > 0;
    }

    public function create(array $product, int $userId): int
    {
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare('INSERT INTO products (category_id, name, brand, model, description, price, quantity, low_stock_threshold, availability) VALUES (?,?,?,?,?,?,?,?,?)');
            $st->execute([
                $product['category_id'], $product['name'], $product['brand'], $product['model'],
                $product['description'], $product['price'], $product['quantity'],
                $product['low_stock_threshold'], $product['availability'],
            ]);
            $id = (int)$this->pdo->lastInsertId();
            if ($product['quantity'] > 0) {
                $this->pdo->prepare('INSERT INTO inventory_logs (product_id, previous_quantity, new_quantity, user_id, reason) VALUES (?,0,?,?,?)')
                    ->execute([$id, $product['quantity'], $userId, 'Initial stock when product was created']);
            }
            $this->pdo->commit();
            return $id;
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $product): void
    {
        $this->pdo->prepare('UPDATE products SET category_id=?, name=?, brand=?, model=?, description=?, price=?, low_stock_threshold=?, availability=? WHERE id=?')
            ->execute([
                $product['category_id'], $product['name'], $product['brand'], $product['model'],
                $product['description'], $product['price'], $product['low_stock_threshold'],
                $product['availability'], $id,
            ]);
    }

    public function archive(int $id): ?string
    {
        $st = $this->pdo->prepare('SELECT name FROM products WHERE id = ? AND is_deleted = 0');
        $st->execute([$id]);
        $name = $st->fetchColumn();
        if ($name === false) {
            return null;
        }
        $activeOrders = $this->pdo->prepare("SELECT COUNT(*) FROM order_details od JOIN orders o ON o.id=od.order_id WHERE od.product_id=? AND o.status IN ('pending','under_review','approved_for_simulation')");
        $activeOrders->execute([$id]);
        if ((int)$activeOrders->fetchColumn() > 0) {
            return '';
        }
        $this->pdo->prepare('UPDATE products SET is_deleted=1, deleted_at=NOW(), availability="discontinued" WHERE id=?')->execute([$id]);
        return (string)$name;
    }
}
