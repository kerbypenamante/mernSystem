<?php
namespace NerfOps\Api\Models;

use PDO;

final class User
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = \db();
    }

    public function findByEmail(string $email): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch();
        return $user ?: null;
    }

    public function findActiveById(int $id): ?array
    {
        $st = $this->pdo->prepare("SELECT id, role, full_name, email FROM users WHERE id = ? AND status = 'active'");
        $st->execute([$id]);
        $user = $st->fetch();
        return $user ?: null;
    }

    public function recordLogin(int $id): void
    {
        $this->pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$id]);
    }
}
