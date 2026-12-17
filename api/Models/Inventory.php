<?php
namespace NerfOps\Api\Models;

final class Inventory
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = \db();
    }

    public function adjust(int $productId, int $quantity, int $userId, string $reason): ?array
    {
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare('SELECT name, quantity, low_stock_threshold FROM products WHERE id=? AND is_deleted=0 FOR UPDATE');
            $st->execute([$productId]);
            $product = $st->fetch();
            if (!$product) {
                $this->pdo->rollBack();
                return null;
            }

            $previous = (int)$product['quantity'];
            if ($previous === $quantity) {
                $this->pdo->rollBack();
                return ['unchanged' => true];
            }
            $this->pdo->prepare('UPDATE products SET quantity=? WHERE id=?')->execute([$quantity, $productId]);
            $this->pdo->prepare('INSERT INTO inventory_logs (product_id, previous_quantity, new_quantity, user_id, reason) VALUES (?,?,?,?,?)')
                ->execute([$productId, $previous, $quantity, $userId, $reason]);
            if ($previous > (int)$product['low_stock_threshold'] && $quantity <= (int)$product['low_stock_threshold']) {
                \notify_roles(
                    ['admin', 'staff'],
                    'Low-stock alert',
                    $product['name'] . ' is now at ' . $quantity . ' units, at or below its alert level of ' . (int)$product['low_stock_threshold'] . '.',
                    'admin/inventory/index.php?low=1'
                );
            }
            $this->pdo->commit();

            return [
                'name' => $product['name'],
                'previous_quantity' => $previous,
                'quantity' => $quantity,
                'low_stock_threshold' => (int)$product['low_stock_threshold'],
            ];
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
