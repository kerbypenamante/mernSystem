<?php
namespace NerfOps\Api\Controllers;

use NerfOps\Api\Models\Inventory;
use NerfOps\Api\Models\Product;
use NerfOps\Api\Support\ApiAuth;
use NerfOps\Api\Support\ApiRequest;
use NerfOps\Api\Support\JsonResponse;
use PDOException;

final class ProductController
{
    private $products;
    private $inventory;

    public function __construct()
    {
        $this->products = new Product();
        $this->inventory = new Inventory();
    }

    public function index(): void
    {
        ApiAuth::requireLogin();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
        $search = trim((string)($_GET['q'] ?? ''));
        JsonResponse::send($this->products->listProducts($search, $page, $perPage));
    }

    public function show(string $id): void
    {
        ApiAuth::requireLogin();
        $product = $this->products->find((int)$id);
        if (!$product) {
            JsonResponse::error(404, 'Product not found.');
        }
        JsonResponse::send(['data' => $product]);
    }

    public function store(): void
    {
        $user = ApiAuth::requireRoles(['admin']);
        ApiRequest::verifyCsrfToken();
        $body = ApiRequest::body();
        $product = $this->productInput($body);
        $categoryId = filter_var($body['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($body['quantity'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        $threshold = filter_var($body['low_stock_threshold'] ?? 5, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        $product['category_id'] = $categoryId === false ? 0 : (int)$categoryId;
        $product['quantity'] = $quantity === false ? 0 : (int)$quantity;
        $product['low_stock_threshold'] = $threshold === false ? 0 : (int)$threshold;

        $errors = $this->validateProduct($product, true);
        if ($quantity === false) $errors[] = 'Quantity must be a whole number between 0 and 100000.';
        if ($threshold === false) $errors[] = 'Low-stock threshold must be a whole number between 0 and 100000.';
        if ($categoryId !== false && !$this->products->categoryExists($product['category_id'])) {
            $errors[] = 'category_id must reference an existing category.';
        }
        if ($errors) {
            JsonResponse::error(422, 'Validation failed.', $errors);
        }

        try {
            $id = $this->products->create($product, (int)$user['id']);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            JsonResponse::error(500, 'The product could not be created.');
        }
        \audit('Product API Created', 'Product #' . $id . ' "' . $product['name'] . '" created through API.');
        JsonResponse::send(['message' => 'Product created.', 'id' => $id], 201);
    }

    public function update(string $id): void
    {
        ApiAuth::requireRoles(['admin']);
        ApiRequest::verifyCsrfToken();
        $body = ApiRequest::body();
        $existing = $this->products->find((int)$id);
        if (!$existing) {
            JsonResponse::error(404, 'Product not found.');
        }

        $product = $this->productInput($body, $existing);
        $categoryId = filter_var($body['category_id'] ?? $existing['category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $threshold = filter_var($body['low_stock_threshold'] ?? $existing['low_stock_threshold'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        $product['category_id'] = $categoryId === false ? 0 : (int)$categoryId;
        $product['low_stock_threshold'] = $threshold === false ? 0 : (int)$threshold;
        $errors = $this->validateProduct($product, false);
        if ($threshold === false) $errors[] = 'Low-stock threshold must be a whole number between 0 and 100000.';
        if ($categoryId !== false && !$this->products->categoryExists($product['category_id'])) {
            $errors[] = 'category_id must reference an existing category.';
        }
        if ($errors) {
            JsonResponse::error(422, 'Validation failed.', $errors);
        }

        $this->products->update((int)$id, $product);
        \audit('Product API Updated', 'Product #' . $id . ' updated through API.');
        JsonResponse::send(['message' => 'Product updated.', 'id' => (int)$id]);
    }

    public function destroy(string $id): void
    {
        ApiAuth::requireRoles(['admin']);
        ApiRequest::verifyCsrfToken();
        $name = $this->products->archive((int)$id);
        if ($name === null) {
            JsonResponse::error(404, 'Product not found.');
        }
        if ($name === '') {
            JsonResponse::error(409, 'Product cannot be deleted while it is in an active order request.');
        }
        \audit('Product API Deleted', 'Product #' . $id . ' "' . $name . '" archived through API.');
        JsonResponse::send(['message' => 'Product archived.', 'id' => (int)$id]);
    }

    public function adjustInventory(string $id): void
    {
        $user = ApiAuth::requireRoles(['admin', 'staff']);
        ApiRequest::verifyCsrfToken();
        $body = ApiRequest::body();
        $quantity = filter_var($body['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        $reason = trim((string)($body['reason'] ?? ''));
        if ($quantity === false) {
            JsonResponse::error(422, 'Quantity must be a whole number between 0 and 1000000.');
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            JsonResponse::error(422, 'Reason must be 3 to 255 characters.');
        }

        try {
            $result = $this->inventory->adjust((int)$id, (int)$quantity, (int)$user['id'], $reason);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            JsonResponse::error(500, 'Inventory could not be adjusted.');
        }
        if (!$result) {
            JsonResponse::error(404, 'Product not found.');
        }
        if (!empty($result['unchanged'])) {
            JsonResponse::error(409, 'The new quantity equals the current quantity.');
        }

        \audit('API Inventory Adjusted', '"' . $result['name'] . '" (#' . $id . ') ' . $result['previous_quantity'] . ' to ' . $result['quantity'] . '. Reason: ' . $reason);
        JsonResponse::send([
            'message' => 'Inventory adjusted.',
            'product_id' => (int)$id,
            'previous_quantity' => $result['previous_quantity'],
            'quantity' => $result['quantity'],
        ]);
    }

    private function productInput(array $body, array $existing = []): array
    {
        return [
            'name' => trim((string)($body['name'] ?? ($existing['name'] ?? ''))),
            'category_id' => (int)($body['category_id'] ?? ($existing['category_id'] ?? 0)),
            'brand' => trim((string)($body['brand'] ?? ($existing['brand'] ?? 'Nerf'))),
            'model' => trim((string)($body['model'] ?? ($existing['model'] ?? ''))) ?: null,
            'description' => trim((string)($body['description'] ?? ($existing['description'] ?? ''))) ?: null,
            'price' => (string)($body['price'] ?? ($existing['price'] ?? '0.00')),
            'quantity' => (int)($body['quantity'] ?? 0),
            'low_stock_threshold' => (int)($body['low_stock_threshold'] ?? ($existing['low_stock_threshold'] ?? 5)),
            'availability' => (string)($body['availability'] ?? ($existing['availability'] ?? 'available')),
        ];
    }

    private function validateProduct(array $product, bool $isNew): array
    {
        $errors = [];
        if (mb_strlen($product['name']) < 2 || mb_strlen($product['name']) > 120) $errors[] = 'Name must be 2 to 120 characters.';
        if ($product['category_id'] < 1) $errors[] = 'A valid category_id is required.';
        if ($product['brand'] === '' || mb_strlen($product['brand']) > 60) $errors[] = 'Brand must be 1 to 60 characters.';
        if (!is_numeric($product['price']) || (float)$product['price'] < 0 || (float)$product['price'] > 9999999) $errors[] = 'Price is invalid.';
        if ($isNew && ($product['quantity'] < 0 || $product['quantity'] > 100000)) $errors[] = 'Quantity is invalid.';
        if ($product['low_stock_threshold'] < 0 || $product['low_stock_threshold'] > 100000) $errors[] = 'Low-stock threshold is invalid.';
        if (!in_array($product['availability'], ['available', 'unavailable', 'discontinued'], true)) $errors[] = 'Availability is invalid.';
        if (mb_strlen((string)$product['model']) > 60) $errors[] = 'Model is too long.';
        if (mb_strlen((string)$product['description']) > 2000) $errors[] = 'Description is too long.';
        return $errors;
    }
}
