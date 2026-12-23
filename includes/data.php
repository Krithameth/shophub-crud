<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * ============================================================
 * หมวดหมู่สินค้า (Categories)
 * ============================================================
 */

/**
 * ดึงข้อมูลหมวดหมู่ทั้งหมด
 */
function getAllCategories(): array
{
    $sql = 'SELECT id, name, description FROM categories ORDER BY id ASC';
    $stmt = getDB()->query($sql);
    return $stmt->fetchAll();
}

/**
 * ============================================================
 * ข้อมูลหลัก: สินค้า (Products) - ครบ CRUD + ค้นหา/กรอง
 * ใช้ Prepared Statement ทุกคำสั่งที่มีข้อมูลจากผู้ใช้
 * ============================================================
 */

/**
 * Read: ดึงรายการสินค้าพร้อมค้นหาและกรองตามหมวดหมู่/สถานะ
 */
function getProducts(string $search = '', ?int $categoryId = null, ?string $status = null): array
{
    $sql = 'SELECT p.id, p.category_id, c.name AS category_name, p.sku, p.name,
                   p.description, p.price, p.stock, p.image_url, p.status,
                   p.created_at, p.updated_at
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            WHERE 1=1';

    $params = [];

    $search = trim($search);
    if ($search !== '') {
        $sql .= ' AND (p.name LIKE :search_name OR p.sku LIKE :search_sku OR p.description LIKE :search_desc)';
        $like = '%' . $search . '%';
        $params[':search_name'] = $like;
        $params[':search_sku']  = $like;
        $params[':search_desc'] = $like;
    }

    if ($categoryId !== null && $categoryId > 0) {
        $sql .= ' AND p.category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }

    if ($status !== null && in_array($status, ['active', 'inactive'], true)) {
        $sql .= ' AND p.status = :status';
        $params[':status'] = $status;
    }

    $sql .= ' ORDER BY p.id DESC';

    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Read (Single): ดึงข้อมูลสินค้าตาม ID
 */
function getProductById(int $id): ?array
{
    $sql = 'SELECT p.id, p.category_id, c.name AS category_name, p.sku, p.name,
                   p.description, p.price, p.stock, p.image_url, p.status,
                   p.created_at, p.updated_at
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            WHERE p.id = :id
            LIMIT 1';

    $stmt = getDB()->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Create: เพิ่มสินค้าใหม่ลงฐานข้อมูล คืนค่า ID ที่เพิ่งสร้าง
 */
function createProduct(array $data): int
{
    $sql = 'INSERT INTO products (category_id, sku, name, description, price, stock, image_url, status)
            VALUES (:category_id, :sku, :name, :description, :price, :stock, :image_url, :status)';

    $stmt = getDB()->prepare($sql);
    $stmt->execute([
        ':category_id' => (int) $data['category_id'],
        ':sku'         => trim((string) $data['sku']),
        ':name'        => trim((string) $data['name']),
        ':description' => trim((string) ($data['description'] ?? '')),
        ':price'       => (float) $data['price'],
        ':stock'       => (int) $data['stock'],
        ':image_url'   => trim((string) ($data['image_url'] ?? '')),
        ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                            ? $data['status']
                            : 'active',
    ]);

    return (int) getDB()->lastInsertId();
}

/**
 * Update: แก้ไขข้อมูลสินค้าตาม ID
 */
function updateProduct(int $id, array $data): bool
{
    $sql = 'UPDATE products
            SET category_id = :category_id,
                sku         = :sku,
                name        = :name,
                description = :description,
                price       = :price,
                stock       = :stock,
                image_url   = :image_url,
                status      = :status
            WHERE id = :id';

    $stmt = getDB()->prepare($sql);
    return $stmt->execute([
        ':id'          => $id,
        ':category_id' => (int) $data['category_id'],
        ':sku'         => trim((string) $data['sku']),
        ':name'        => trim((string) $data['name']),
        ':description' => trim((string) ($data['description'] ?? '')),
        ':price'       => (float) $data['price'],
        ':stock'       => (int) $data['stock'],
        ':image_url'   => trim((string) ($data['image_url'] ?? '')),
        ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                            ? $data['status']
                            : 'active',
    ]);
}

/**
 * Delete: ลบสินค้าตาม ID
 */
function deleteProduct(int $id): bool
{
    $sql = 'DELETE FROM products WHERE id = :id';
    $stmt = getDB()->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}

/**
 * สถิติสินค้าสำหรับหน้า Admin Dashboard
 */
function getProductStats(): array
{
    $sql = "SELECT
                COUNT(*) AS total_products,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_products,
                SUM(CASE WHEN stock <= 5 THEN 1 ELSE 0 END) AS low_stock_products,
                COALESCE(SUM(stock), 0) AS total_stock
            FROM products";

    $row = getDB()->query($sql)->fetch();
    return [
        'total_products'     => (int) ($row['total_products'] ?? 0),
        'active_products'    => (int) ($row['active_products'] ?? 0),
        'low_stock_products' => (int) ($row['low_stock_products'] ?? 0),
        'total_stock'        => (int) ($row['total_stock'] ?? 0),
    ];
}

/**
 * ============================================================
 * ลูกค้าและคำสั่งซื้อ (Customers & Orders) - สำหรับฟอร์มใบงาน 4.1
 * ============================================================
 */

/**
 * บันทึกคำสั่งซื้อจากฟอร์มลงฐานข้อมูล (ใช้ Transaction เพื่อความถูกต้อง)
 */
function createOrderWithCustomer(array $customerData, int $productId, int $quantity, string $note = ''): int
{
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        // 1. ตรวจสอบสินค้าและสต็อก
        $stmtProd = $pdo->prepare('SELECT id, price, stock, status FROM products WHERE id = :id FOR UPDATE');
        $stmtProd->execute([':id' => $productId]);
        $product = $stmtProd->fetch();

        if (!$product || $product['status'] !== 'active') {
            throw new RuntimeException('ไม่พบสินค้าที่เลือก หรือสินค้าปิดการขายแล้ว');
        }
        if ($quantity <= 0) {
            throw new InvalidArgumentException('จำนวนสินค้าต้องมากกว่า 0');
        }
        if ((int) $product['stock'] < $quantity) {
            throw new RuntimeException('สินค้าในสต็อกไม่เพียงพอ (คงเหลือ ' . (int) $product['stock'] . ' ชิ้น)');
        }

        // 2. ค้นหาลูกค้าจากอีเมล ถ้ามีอยู่แล้วให้อัปเดตข้อมูล ถ้ายังไม่มีให้เพิ่มใหม่
        $email = trim((string) $customerData['email']);
        $stmtCust = $pdo->prepare('SELECT id FROM customers WHERE email = :email LIMIT 1');
        $stmtCust->execute([':email' => $email]);
        $existingCustomer = $stmtCust->fetch();

        if ($existingCustomer) {
            $customerId = (int) $existingCustomer['id'];
            $stmtUpdateCust = $pdo->prepare(
                'UPDATE customers SET full_name = :full_name, phone = :phone, address = :address WHERE id = :id'
            );
            $stmtUpdateCust->execute([
                ':full_name' => trim((string) $customerData['full_name']),
                ':phone'     => trim((string) $customerData['phone']),
                ':address'   => trim((string) $customerData['address']),
                ':id'        => $customerId,
            ]);
        } else {
            $stmtInsertCust = $pdo->prepare(
                'INSERT INTO customers (full_name, email, phone, address)
                 VALUES (:full_name, :email, :phone, :address)'
            );
            $stmtInsertCust->execute([
                ':full_name' => trim((string) $customerData['full_name']),
                ':email'     => $email,
                ':phone'     => trim((string) $customerData['phone']),
                ':address'   => trim((string) $customerData['address']),
            ]);
            $customerId = (int) $pdo->lastInsertId();
        }

        // 3. คำนวณราคารวมและบันทึกคำสั่งซื้อ
        $totalPrice = (float) $product['price'] * $quantity;
        $stmtOrder = $pdo->prepare(
            'INSERT INTO orders (customer_id, product_id, quantity, total_price, note, status)
             VALUES (:customer_id, :product_id, :quantity, :total_price, :note, :status)'
        );
        $stmtOrder->execute([
            ':customer_id' => $customerId,
            ':product_id'  => $productId,
            ':quantity'    => $quantity,
            ':total_price' => $totalPrice,
            ':note'        => trim($note) !== '' ? trim($note) : null,
            ':status'      => 'pending',
        ]);
        $orderId = (int) $pdo->lastInsertId();

        // 4. ตัดสต็อกสินค้า
        $stmtStock = $pdo->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id');
        $stmtStock->execute([
            ':qty' => $quantity,
            ':id'  => $productId,
        ]);

        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * ดึงรายการคำสั่งซื้อล่าสุดพร้อมชื่อลูกค้าและชื่อสินค้า
 */
function getRecentOrders(int $limit = 10): array
{
    $sql = 'SELECT o.id, o.quantity, o.total_price, o.note, o.status, o.created_at,
                   c.full_name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
                   p.name AS product_name, p.sku AS product_sku
            FROM orders o
            INNER JOIN customers c ON o.customer_id = c.id
            INNER JOIN products p ON o.product_id = p.id
            ORDER BY o.id DESC
            LIMIT :limit_rows';

    $stmt = getDB()->prepare($sql);
    $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
